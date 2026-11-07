<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\Barangay;
use App\Models\Household;
use App\Models\Municipality;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarSectionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_sidebar_destination_opens_for_its_role(): void
    {
        $municipality = Municipality::factory()->create();
        $barangay = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $resident = $this->user($municipality, $barangay, Role::Resident);
        Household::factory()->create(['owner_user_id' => $resident->id, 'barangay_id' => $barangay->id]);
        $barangayAdmin = $this->user($municipality, $barangay, Role::BarangayAdmin);
        $municipalAdmin = $this->user($municipality, null, Role::MunicipalAdmin);

        $destinations = [
            [$resident, ['resident.home', 'resident.centers.index', 'resident.household.show', 'resident.alerts.index', 'resident.concerns.index']],
            [$barangayAdmin, ['barangay.dashboard', 'barangay.centers.index', 'barangay.evacuees.index', 'barangay.resources.index', 'barangay.map.index', 'barangay.alerts.index', 'barangay.reports.index']],
            [$municipalAdmin, ['municipal.dashboard', 'municipal.centers.index', 'municipal.evacuees.index', 'municipal.map.index', 'municipal.alerts.index', 'municipal.reports.index', 'municipal.accounts.index']],
        ];

        foreach ($destinations as [$user, $routes]) {
            $this->actingAs($user);
            foreach ($routes as $routeName) {
                $this->get(route($routeName))->assertOk()->assertSee('href="'.route($routeName).'"', false);
            }
        }
    }

    private function user(Municipality $municipality, ?Barangay $barangay, Role $role): User
    {
        return User::factory()->create([
            'municipality_id' => $municipality->id,
            'barangay_id' => $barangay?->id,
            'role' => $role,
            'status' => AccountStatus::Active,
            'email_verified_at' => now(),
        ]);
    }
}
