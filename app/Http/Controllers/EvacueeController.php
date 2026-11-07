<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CheckinState;
use App\Enums\Role;
use App\Models\CenterTransfer;
use App\Models\Checkin;
use App\Models\EvacuationCenter;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Services\CheckinService;
use App\Services\ReferenceGenerator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EvacueeController extends Controller
{
    public function barangay(Request $request): View
    {
        return $this->index($request, Role::BarangayAdmin);
    }

    public function municipal(Request $request): View
    {
        return $this->index($request, Role::MunicipalAdmin);
    }

    private function index(Request $request, Role $role): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'center' => ['nullable', 'integer'],
            'state' => ['nullable', Rule::in(['all', 'active', 'checked_out', 'transferred'])],
            'selected' => ['nullable', 'string', 'max:26'],
        ]);
        $centerScope = EvacuationCenter::query()->with('barangay');
        if ($role === Role::BarangayAdmin) {
            $centerScope->where('barangay_id', $request->user()->barangay_id);
        } else {
            $centerScope->whereHas('barangay', fn (Builder $query): Builder => $query->where('municipality_id', $request->user()->municipality_id));
        }
        $centers = $centerScope->orderBy('name')->get();
        $centerIds = $centers->pluck('id');
        $query = Checkin::query()->with(['household.barangay', 'household.members', 'center', 'members'])
            ->whereIn('evacuation_center_id', $centerIds);
        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $query->whereHas('household', fn (Builder $households): Builder => $households
                ->where('reference', 'like', '%'.$search.'%')
                ->orWhereHas('members', fn (Builder $members): Builder => $members->where('full_name', 'like', '%'.$search.'%')));
        }
        if (isset($filters['center'])) {
            abort_unless($centerIds->contains((int) $filters['center']), 404);
            $query->where('evacuation_center_id', (int) $filters['center']);
        }
        $state = $filters['state'] ?? 'active';
        if ($state !== 'all') {
            $query->where('state', $state);
        }
        $selected = isset($filters['selected'])
            ? (clone $query)->where('ulid', $filters['selected'])->firstOrFail()
            : null;
        $checkins = $query->latest('checked_in_at')->paginate(config('ligtas.page_size'))->withQueryString();
        $selected ??= $checkins->first();
        $active = Checkin::query()->with(['members.householdMember', 'household.members'])
            ->whereIn('evacuation_center_id', $centerIds)->where('state', CheckinState::Active)->get();
        $people = $active->sum(fn (Checkin $checkin): int => $checkin->members->count());
        $children = $active->sum(fn (Checkin $checkin): int => $checkin->members->filter(fn ($member): bool => $member->householdMember?->age !== null && $member->householdMember->age < 18)->count());
        $support = $active->filter(fn (Checkin $checkin): bool => $checkin->household->members->contains(fn (HouseholdMember $member): bool => ($member->support_flags ?? []) !== []))->count();
        $pendingTransfers = CenterTransfer::query()->with(['household', 'fromCenter', 'toCenter'])
            ->where('status', 'pending_confirmation')
            ->where(fn (Builder $transfers): Builder => $transfers->whereIn('from_center_id', $centerIds)->orWhereIn('to_center_id', $centerIds))
            ->latest()->get();

        return view('pages.auth.evacuees', compact('role', 'centers', 'checkins', 'selected', 'people', 'children', 'support', 'search', 'state', 'pendingTransfers'));
    }

    public function register(Request $request, ReferenceGenerator $references, CheckinService $service): RedirectResponse
    {
        $data = $request->validate([
            'head_name' => ['required', 'string', 'max:150'],
            'age' => ['nullable', 'integer', 'min:0', 'max:125'],
            'address' => ['required', 'string', 'max:500'],
            'purok' => ['nullable', 'string', 'max:100'],
            'center_id' => ['required', 'integer', Rule::exists('evacuation_centers', 'id')],
            'additional_members' => ['nullable', 'array', 'max:19'],
            'additional_members.*.full_name' => ['required', 'string', 'max:150'],
            'additional_members.*.age' => ['nullable', 'integer', 'min:0', 'max:125'],
            'additional_members.*.relation' => ['required', 'string', 'max:100'],
            'additional_members.*.support_flag' => ['nullable', Rule::in(['child_supervision', 'senior', 'mobility_aid', 'medication', 'infant_care'])],
        ]);
        $center = EvacuationCenter::query()->findOrFail($data['center_id']);
        abort_unless($center->barangay_id === $request->user()->barangay_id, 404);
        $municipality = $request->user()->municipality;
        $checkin = DB::transaction(function () use ($request, $data, $center, $municipality, $references, $service): Checkin {
            $household = Household::query()->create([
                'reference' => $references->nextHousehold($municipality),
                'barangay_id' => $request->user()->barangay_id,
                'address' => $data['address'],
                'purok' => $data['purok'] ?? null,
            ]);
            $head = $household->members()->create([
                'full_name' => $data['head_name'],
                'age' => $data['age'] ?? null,
                'relation' => 'Head',
                'is_head' => true,
                'support_flags' => [],
            ]);

            $memberIds = [$head->id];
            foreach ($data['additional_members'] ?? [] as $person) {
                $member = $household->members()->create([
                    'full_name' => $person['full_name'],
                    'age' => $person['age'] ?? null,
                    'relation' => $person['relation'],
                    'is_head' => false,
                    'support_flags' => isset($person['support_flag']) ? [$person['support_flag']] : [],
                ]);
                $memberIds[] = $member->id;
            }

            return $service->checkIn($household, $center, $request->user(), $memberIds);
        });

        return redirect()->route('barangay.evacuees.index', ['selected' => $checkin->ulid])->with('status', 'Household registered and checked in.');
    }

    public function checkIn(Request $request, Household $household, CheckinService $service): RedirectResponse
    {
        abort_unless($household->barangay_id === $request->user()->barangay_id, 404);
        $data = $request->validate([
            'center_id' => ['required', 'integer', Rule::exists('evacuation_centers', 'id')],
            'members' => ['required', 'array', 'min:1'],
            'members.*' => ['required', 'integer', 'distinct'],
        ]);
        $center = EvacuationCenter::query()->findOrFail($data['center_id']);
        abort_unless($center->barangay_id === $request->user()->barangay_id, 404);
        $checkin = $service->checkIn($household, $center, $request->user(), array_map('intval', $data['members']));

        return redirect()->route('barangay.evacuees.index', ['selected' => $checkin->ulid])->with('status', 'Household checked in.');
    }

    public function checkOut(Request $request, Checkin $checkin, CheckinService $service): RedirectResponse
    {
        abort_unless($checkin->center()->where('barangay_id', $request->user()->barangay_id)->exists(), 404);
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
            'destination' => ['nullable', 'string', 'max:200'],
        ]);
        $service->checkOut($checkin, $request->user(), $data['reason'], $data['destination'] ?? null);

        return redirect()->route('barangay.evacuees.index')->with('status', 'Household checked out.');
    }
}
