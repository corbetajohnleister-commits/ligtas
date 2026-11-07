<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Concern;
use App\Models\EvacuationCenter;
use App\Models\Household;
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

        return view('pages.auth.operations-overview', compact('role', 'section', 'centers', 'capacity', 'people', 'households', 'concerns'));
    }
}
