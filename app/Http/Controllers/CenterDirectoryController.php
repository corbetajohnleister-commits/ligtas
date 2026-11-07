<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CenterOperatingStatus;
use App\Enums\Role;
use App\Http\Requests\UpdateCenterRequest;
use App\Models\AuditEvent;
use App\Models\CenterService;
use App\Models\EvacuationCenter;
use App\Services\CapacityCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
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
}
