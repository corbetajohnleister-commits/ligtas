<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Barangay;
use App\Models\EvacuationCenter;
use App\Models\User;
use App\Services\CapacityCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CenterFinderController extends Controller
{
    public function index(Request $request, CapacityCalculator $capacity): View|RedirectResponse
    {
        if ($request->user()?->role === Role::Resident) {
            return redirect()->route('resident.centers.index');
        }

        return $this->render($request, $capacity, null);
    }

    public function resident(Request $request, CapacityCalculator $capacity): View
    {
        Gate::authorize('viewAny', EvacuationCenter::class);

        return $this->render($request, $capacity, $request->user());
    }

    private function render(Request $request, CapacityCalculator $capacity, ?User $resident): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'barangay' => ['nullable', 'string', 'max:30'],
            'status' => ['nullable', Rule::in(['open', 'near', 'all'])],
            'selected' => ['nullable', 'string', 'max:26'],
        ]);
        $status = $filters['status'] ?? 'open';
        $defaultBarangay = $resident !== null
            ? Barangay::query()->whereKey($resident->barangay_id)->value('ulid') : 'all';
        $barangay = $filters['barangay'] ?? $defaultBarangay;

        $query = EvacuationCenter::query()->with(['barangay', 'services']);
        if ($resident !== null) {
            $query->whereHas('barangay', fn (Builder $scope): Builder => $scope->where('municipality_id', $resident->municipality_id));
        }
        if ($barangay !== 'all') {
            $query->whereHas('barangay', fn (Builder $scope): Builder => $scope->where('ulid', $barangay));
        }
        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $scope) use ($search): void {
                $scope->where('name', 'like', '%'.$search.'%')
                    ->orWhere('address', 'like', '%'.$search.'%')
                    ->orWhere('purok', 'like', '%'.$search.'%')
                    ->orWhereHas('barangay', fn (Builder $barangay): Builder => $barangay->where('name', 'like', '%'.$search.'%'));
            });
        }
        if ($status === 'open') {
            $query->where('operating_status', 'active')->whereColumn('occupancy_people', '<', 'capacity');
        } elseif ($status === 'near') {
            $query->where('operating_status', 'active')
                ->whereRaw('occupancy_people * 100 >= capacity * ?', [config('ligtas.near_capacity_percent')]);
        }

        $selected = isset($filters['selected'])
            ? (clone $query)->where('ulid', $filters['selected'])->firstOrFail()
            : null;
        $centers = $query->orderBy('name')->paginate(9)->withQueryString();
        $selected ??= $centers->first();
        $barangays = Barangay::query()
            ->when($resident !== null, fn (Builder $scope): Builder => $scope->where('municipality_id', $resident->municipality_id))
            ->orderBy('name')->get(['id', 'ulid', 'name']);

        return view($resident ? 'pages.auth.resident-centers' : 'pages.public.centers', [
            'centers' => $centers,
            'selected' => $selected,
            'barangays' => $barangays,
            'selectedBarangay' => $barangay,
            'status' => $status,
            'search' => $search,
            'capacity' => $capacity,
        ]);
    }
}
