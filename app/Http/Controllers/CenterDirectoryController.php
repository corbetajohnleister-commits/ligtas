<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CenterOperatingStatus;
use App\Enums\Role;
use App\Http\Requests\UpdateCenterRequest;
use App\Models\AuditEvent;
use App\Models\Barangay;
use App\Models\CenterService;
use App\Models\EvacuationCenter;
use App\Services\CapacityCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CenterDirectoryController extends Controller
{
    public function barangay(Request $request, CapacityCalculator $capacity): View
    {
        return $this->index($request, $capacity, Role::BarangayAdmin);
    }

    public function municipal(Request $request, CapacityCalculator $capacity): View
    {
        return $this->index($request, $capacity, Role::MunicipalAdmin);
    }

    private function index(Request $request, CapacityCalculator $capacity, Role $role): View
    {
        Gate::authorize('viewAny', EvacuationCenter::class);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['all', 'active', 'near', 'full', 'closed', 'standby'])],
            'selected' => ['nullable', 'string', 'max:26'],
        ]);

        $scope = EvacuationCenter::query()->with(['barangay', 'services']);
        if ($role === Role::BarangayAdmin) {
            $scope->where('barangay_id', $request->user()->barangay_id);
        } else {
            $scope->whereHas('barangay', fn (Builder $barangay): Builder => $barangay->where('municipality_id', $request->user()->municipality_id));
        }
        $totals = (clone $scope)->toBase()->selectRaw('COUNT(*) as centers, COALESCE(SUM(capacity), 0) as capacity, COALESCE(SUM(occupancy_people), 0) as people, COALESCE(SUM(occupancy_households), 0) as households')->first();
        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $scope->where('name', 'like', '%'.$search.'%');
        }
        $status = $filters['status'] ?? 'all';
        if (in_array($status, ['active', 'closed', 'standby'], true)) {
            $scope->where('operating_status', $status);
        } elseif ($status === 'near') {
            $scope->where('operating_status', CenterOperatingStatus::Active->value)
                ->whereRaw('occupancy_people * 100 >= capacity * ?', [config('ligtas.near_capacity_percent')])
                ->whereColumn('occupancy_people', '<', 'capacity');
        } elseif ($status === 'full') {
            $scope->where('operating_status', CenterOperatingStatus::Active->value)
                ->whereColumn('occupancy_people', '>=', 'capacity');
        }

        $selected = isset($filters['selected'])
            ? (clone $scope)->where('ulid', $filters['selected'])->firstOrFail()
            : null;
        $centers = $scope->orderBy('name')->paginate(config('ligtas.page_size'))->withQueryString();
        $selected ??= $centers->first();

        return view('pages.auth.center-directory', [
            'role' => $role,
            'centers' => $centers,
            'selected' => $selected,
            'totals' => $totals,
            'capacity' => $capacity,
            'services' => CenterService::query()->orderBy('label')->get(),
            'barangays' => $role === Role::MunicipalAdmin
                ? Barangay::query()->where('municipality_id', $request->user()->municipality_id)->orderBy('name')->get()
                : collect(),
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function update(UpdateCenterRequest $request, EvacuationCenter $center): RedirectResponse
    {
        abort_unless($center->barangay_id === $request->user()->barangay_id, 404);
        $data = $request->validated();

        DB::transaction(function () use ($request, $center, $data): void {
            $center = EvacuationCenter::query()->lockForUpdate()->findOrFail($center->id);
            Gate::authorize('update', $center);
            if ($center->version !== (int) $data['version']) {
                throw ValidationException::withMessages(['version' => 'This center was updated by someone else. Reload and review the latest values.']);
            }
            if ((int) $data['capacity'] < $center->occupancy_people) {
                throw ValidationException::withMessages(['capacity' => 'Capacity cannot be below the current number of evacuees.']);
            }

            $before = $center->only(['operating_status', 'capacity', 'access_note']);
            $center->forceFill([
                'operating_status' => $data['operating_status'],
                'capacity' => $data['capacity'],
                'access_note' => $data['access_note'] ?? null,
                'verified_at' => now(),
                'verified_by' => $request->user()->id,
                'version' => $center->version + 1,
            ])->save();
            $center->services()->sync($data['services'] ?? []);

            AuditEvent::query()->create([
                'actor_id' => $request->user()->id,
                'actor_role' => $request->user()->role->value,
                'action' => 'center.updated',
                'subject_type' => EvacuationCenter::class,
                'subject_id' => $center->id,
                'before' => $before,
                'after' => $center->only(['operating_status', 'capacity', 'access_note']),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return redirect()->route('barangay.centers.index', ['selected' => $center->ulid])->with('status', 'Center update saved.');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'address' => ['required', 'string', 'max:255'],
            'purok' => ['nullable', 'string', 'max:100'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100000'],
            'operating_status' => ['required', Rule::enum(CenterOperatingStatus::class)],
            'barangay_id' => ['nullable', 'integer', Rule::exists('barangays', 'id')],
            'services' => ['array'],
            'services.*' => ['integer', 'distinct', Rule::exists('center_services', 'id')],
        ]);
        $user = $request->user();
        $barangayId = $user->role === Role::BarangayAdmin ? $user->barangay_id : ($data['barangay_id'] ?? null);
        if ($barangayId === null) {
            throw ValidationException::withMessages(['barangay_id' => 'Select a barangay.']);
        }
        abort_unless(Barangay::query()->where('municipality_id', $user->municipality_id)->whereKey($barangayId)->exists(), 404);
        if (EvacuationCenter::query()->where('barangay_id', $barangayId)->where('name', $data['name'])->exists()) {
            throw ValidationException::withMessages(['name' => 'A center with this name already exists in the barangay.']);
        }
        $center = DB::transaction(function () use ($request, $data, $barangayId): EvacuationCenter {
            $center = EvacuationCenter::query()->create([
                'reference' => 'EC-'.Str::ulid(),
                'barangay_id' => $barangayId,
                'name' => $data['name'],
                'address' => $data['address'],
                'purok' => $data['purok'] ?? null,
                'capacity' => $data['capacity'],
                'operating_status' => $data['operating_status'],
                'occupancy_people' => 0,
                'occupancy_households' => 0,
                'verified_at' => now(),
                'verified_by' => $request->user()->id,
                'version' => 1,
            ]);
            $center->services()->sync($data['services'] ?? []);
            AuditEvent::query()->create([
                'actor_id' => $request->user()->id,
                'actor_role' => $request->user()->role->value,
                'action' => 'center.created',
                'subject_type' => EvacuationCenter::class,
                'subject_id' => $center->id,
                'ip' => $request->ip(),
            ]);

            return $center;
        });

        $route = $user->role === Role::BarangayAdmin ? 'barangay.centers.index' : 'municipal.centers.index';

        return redirect()->route($route, ['selected' => $center->ulid])->with('status', 'Center created.');
    }

    public function assign(Request $request, EvacuationCenter $center): RedirectResponse
    {
        abort_unless($center->barangay()->where('municipality_id', $request->user()->municipality_id)->exists(), 404);
        $data = $request->validate([
            'barangay_id' => ['required', 'integer', Rule::exists('barangays', 'id')],
            'capacity' => ['required', 'integer', 'min:1', 'max:100000'],
            'operating_status' => ['required', Rule::enum(CenterOperatingStatus::class)],
            'version' => ['required', 'integer', 'min:1'],
        ]);
        abort_unless(Barangay::query()->where('municipality_id', $request->user()->municipality_id)->whereKey($data['barangay_id'])->exists(), 404);
        DB::transaction(function () use ($request, $center, $data): void {
            $center = EvacuationCenter::query()->lockForUpdate()->findOrFail($center->id);
            if ($center->version !== (int) $data['version']) {
                throw ValidationException::withMessages(['version' => 'This center was updated by someone else. Reload and review its values.']);
            }
            if ((int) $data['capacity'] < $center->occupancy_people) {
                throw ValidationException::withMessages(['capacity' => 'Capacity cannot be below current occupancy.']);
            }
            if ($center->barangay_id !== (int) $data['barangay_id'] && $center->checkins()->where('state', 'active')->exists()) {
                throw ValidationException::withMessages(['barangay_id' => 'Move households through the transfer workflow before reassigning this center.']);
            }
            $before = $center->only(['barangay_id', 'capacity', 'operating_status']);
            $center->forceFill([
                'barangay_id' => $data['barangay_id'],
                'capacity' => $data['capacity'],
                'operating_status' => $data['operating_status'],
                'verified_at' => now(),
                'verified_by' => $request->user()->id,
                'version' => $center->version + 1,
            ])->save();
            AuditEvent::query()->create([
                'actor_id' => $request->user()->id,
                'actor_role' => $request->user()->role->value,
                'action' => 'center.assigned',
                'subject_type' => EvacuationCenter::class,
                'subject_id' => $center->id,
                'before' => $before,
                'after' => $center->only(['barangay_id', 'capacity', 'operating_status']),
                'ip' => $request->ip(),
            ]);
        });

        return redirect()->route('municipal.centers.index', ['selected' => $center->ulid])->with('status', 'Center assignment saved.');
    }
}
