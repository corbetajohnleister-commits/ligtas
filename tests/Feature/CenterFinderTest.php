<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\CenterOperatingStatus;
use App\Enums\Role;
use App\Models\Barangay;
use App\Models\EvacuationCenter;
use App\Models\Municipality;
use App\Models\User;
use Database\Seeders\ReferenceCentersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CenterFinderTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_finder_uses_seeded_center_data_and_filters(): void
    {
        $this->seed(ReferenceCentersSeeder::class);

        $this->get(route('centers.index'))->assertOk()
            ->assertSee('5 centers found')
            ->assertSee('Mainit Central School')
            ->assertSee('180 spaces available')
            ->assertDontSee('Demo Resident');
        $central = EvacuationCenter::query()->where('reference', 'EC-P01')->firstOrFail();
        $this->get(route('centers.index', ['selected' => $central->ulid]))
            ->assertOk()->assertSee('+639175550182');
        $this->get(route('centers.index', ['status' => 'near']))->assertOk()
            ->assertSee('2 centers found')
            ->assertSee('Mainit Sports Complex')
            ->assertDontSee('Mainit Central School');
        $this->get(route('centers.index', ['q' => 'Coastal']))->assertOk()
            ->assertSee('1 center found')
            ->assertSee('Coastal Elementary School');
    }

    public function test_resident_finder_defaults_to_own_barangay_and_rejects_remote_selection(): void
    {
        $this->seed(ReferenceCentersSeeder::class);
        $municipality = Municipality::query()->where('code', 'Mainit')->firstOrFail();
        $poblacion = Barangay::query()->where('code', 'P')->firstOrFail();
        $resident = User::factory()->create([
            'role' => Role::Resident,
            'municipality_id' => $municipality->id,
            'barangay_id' => $poblacion->id,
        ]);

        $this->actingAs($resident)->get(route('centers.index'))
            ->assertRedirect(route('resident.centers.index'));
        $this->get(route('resident.centers.index'))->assertOk()
            ->assertSee('2 centers found')
            ->assertSee('Mainit Central School')
            ->assertDontSee('Coastal Elementary School');

        $remoteMunicipality = Municipality::factory()->create();
        $remoteBarangay = Barangay::factory()->create(['municipality_id' => $remoteMunicipality->id]);
        $remoteCenter = EvacuationCenter::factory()->create(['barangay_id' => $remoteBarangay->id]);
        $this->get(route('resident.centers.index', ['barangay' => 'all', 'selected' => $remoteCenter->ulid]))
            ->assertNotFound();
    }

    public function test_center_created_by_admin_appears_on_resident_finder(): void
    {
        $municipality = Municipality::factory()->create();
        $barangay = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $admin = $this->makeUser($municipality, Role::BarangayAdmin, $barangay);
        $resident = $this->makeUser($municipality, Role::Resident, $barangay);

        // The admin creates a new center
        $this->actingAs($admin)->post(route('barangay.centers.store'), [
            'name' => 'Brand New Gym',
            'address' => 'Purok 1',
            'capacity' => 50,
            'operating_status' => 'active',
            'lat' => 9.5400,
            'lng' => 125.5220,
        ])->assertRedirect();

        // The resident should see it right away
        $this->actingAs($resident)
            ->get(route('resident.centers.index'))
            ->assertOk()
            ->assertSee('Brand New Gym');
    }

    public function test_centers_are_sorted_nearest_first_when_location_is_given(): void
    {
        $municipality = Municipality::factory()->create();
        $barangay = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $resident = $this->makeUser($municipality, Role::Resident, $barangay);

        // "Far Hall" is far from the resident, "Near Hall" is very close
        foreach ([['Far Hall', 9.60, 125.60], ['Near Hall', 9.5401, 125.5221]] as [$name, $lat, $lng]) {
            EvacuationCenter::factory()->create([
                'barangay_id' => $barangay->id,
                'name' => $name,
                'lat' => $lat,
                'lng' => $lng,
                'capacity' => 100,
                'occupancy_people' => 0,
                'operating_status' => CenterOperatingStatus::Active,
            ]);
        }

        // The resident is standing at 9.5400, 125.5220
        $this->actingAs($resident)
            ->get(route('resident.centers.index', ['lat' => 9.5400, 'lng' => 125.5220]))
            ->assertOk()
            ->assertSeeInOrder(['Near Hall', 'Far Hall']);
    }

    private function makeUser(Municipality $municipality, Role $role, Barangay $barangay): User
    {
        return User::factory()->create([
            'municipality_id' => $municipality->id,
            'barangay_id' => $barangay->id,
            'role' => $role,
            'status' => AccountStatus::Active,
        ]);
    }
}