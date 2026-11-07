<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Concern;
use App\Models\EvacuationCenter;
use App\Models\Household;
use App\Models\Incident;
use App\Models\SupplyRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalOverviewController extends Controller
{
    public function resident(Request $request): View
    {
        $household = Household::query()->with(['barangay', 'members', 'checkins.center'])
            ->where('owner_user_id', $request->user()->id)->firstOrFail();
        $centers = EvacuationCenter::query()->where('barangay_id', $request->user()->barangay_id)
            ->orderBy('name')->get();

        return view('pages.auth.resident-home', compact('household', 'centers'));
    }

    public function barangayDashboard(Request $request): View
    {
        return $this->overview($request, Role::BarangayAdmin, 'dashboard');
    }

    public function municipalDashboard(Request $request): View
    {
        return $this->overview($request, Role::MunicipalAdmin, 'dashboard');
    }

    public function barangayMap(Request $request): View
    {
        return $this->overview($request, Role::BarangayAdmin, 'map');
    }

    public function municipalMap(Request $request): View
    {
        return $this->overview($request, Role::MunicipalAdmin, 'map');
    }

    public function barangayReports(Request $request): View
    {
        return $this->overview($request, Role::BarangayAdmin, 'reports');
    }

    public function municipalReports(Request $request): View
    {
        return $this->overview($request, Role::MunicipalAdmin, 'reports');
    }

    private function overview(Request $request, Role $role, string $section): View
    {
        $query = EvacuationCenter::query()->with('barangay');
        if ($role === Role::BarangayAdmin) {
            $query->where('barangay_id', $request->user()->barangay_id);
        } else {
            $query->whereHas('barangay', fn (Builder $barangay): Builder => $barangay->where('municipality_id', $request->user()->municipality_id));
        }
        $centers = $query->orderBy('name')->get();
        $capacity = $centers->sum('capacity');
        $people = $centers->sum('occupancy_people');
        $households = $centers->sum('occupancy_households');
        $supplyRequests = collect();
        if ($section === 'dashboard' && $role === Role::MunicipalAdmin) {
            $supplyRequests = SupplyRequest::query()->with(['barangay', 'item'])
                ->whereHas('barangay', fn (Builder $barangay): Builder => $barangay->where('municipality_id', $request->user()->municipality_id))
                ->whereIn('status', ['pending', 'approved', 'dispatched'])
                ->oldest()->get();
        }
        $mapPoints = collect();
        $selectedCenter = null;
        $incidents = collect();
        if ($section === 'map') {
            $incidentQuery = Incident::query()->with('barangay');
            if ($role === Role::BarangayAdmin) {
                $incidentQuery->where('barangay_id', $request->user()->barangay_id);
            } else {
                $incidentQuery->whereHas('barangay', fn (Builder $barangay): Builder => $barangay->where('municipality_id', $request->user()->municipality_id));
            }
            $incidents = $incidentQuery->latest('reported_at')->get();
            $requested = $request->validate(['selected' => ['nullable', 'string', 'max:26']]);
            $selectedCenter = isset($requested['selected'])
                ? $centers->firstWhere('ulid', $requested['selected'])
                : $centers->first();
            abort_if(isset($requested['selected']) && $selectedCenter === null, 404);
            $mapped = $centers->filter(fn (EvacuationCenter $center): bool => $center->lat !== null && $center->lng !== null);
            if ($mapped->isNotEmpty()) {
                $minLat = $mapped->min(fn (EvacuationCenter $center): float => (float) $center->lat);
                $maxLat = $mapped->max(fn (EvacuationCenter $center): float => (float) $center->lat);
                $minLng = $mapped->min(fn (EvacuationCenter $center): float => (float) $center->lng);
                $maxLng = $mapped->max(fn (EvacuationCenter $center): float => (float) $center->lng);
                $mapPoints = $mapped->map(fn (EvacuationCenter $center): array => [
                    'center' => $center,
                    'x' => round(12 + ((float) $center->lng - $minLng) / max(0.001, $maxLng - $minLng) * 76, 2),
                    'y' => round(12 + ($maxLat - (float) $center->lat) / max(0.001, $maxLat - $minLat) * 76, 2),
                ]);
            }
        }
        $concerns = null;
        if ($section === 'reports') {
            $concerns = Concern::query()->with('barangay');
            if ($role === Role::BarangayAdmin) {
                $concerns->where('barangay_id', $request->user()->barangay_id);
            } else {
                $concerns->whereHas('barangay', fn (Builder $barangay): Builder => $barangay->where('municipality_id', $request->user()->municipality_id))
                    ->whereIn('status', ['escalated', 'under_review', 'resolved']);
            }
            $concerns = $concerns->latest('submitted_at')->paginate(config('ligtas.page_size'));
        }

        return view('pages.auth.operations-overview', compact('role', 'section', 'centers', 'capacity', 'people', 'households', 'concerns', 'mapPoints', 'selectedCenter', 'supplyRequests', 'incidents'));
    }
}
