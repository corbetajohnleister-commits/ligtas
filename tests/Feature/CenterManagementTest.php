<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\CenterOperatingStatus;
use App\Enums\Role;
use App\Models\Barangay;
use App\Models\CenterService;
use App\Models\EvacuationCenter;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\Municipality;
use App\Models\User;
use App\Services\CheckinService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CenterManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_barangay_admin_only_sees_and_updates_centers_in_own_barangay(): void
    {
        $municipality = Municipality::factory()->create();
        $ownBarangay = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $otherBarangay = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $own = EvacuationCenter::factory()->create(['barangay_id' => $ownBarangay->id, 'name' => 'Own School']);
        $other = EvacuationCenter::factory()->create(['barangay_id' => $otherBarangay->id, 'name' => 'Other School']);
        $admin = $this->admin($municipality, Role::BarangayAdmin, $ownBarangay);

        $this->actingAs($admin)->get(route('barangay.centers.index'))
            ->assertOk()->assertSee('Own School')->assertDontSee('Other School');
        $this->get(route('barangay.centers.index', ['selected' => $other->ulid]))->assertNotFound();
        $this->post(route('barangay.centers.update', $other), $this->updateData($other))
            ->assertNotFound();
        $this->assertSame(1, $other->fresh()->version);

        $service = CenterService::query()->create(['slug' => 'water', 'label' => 'Drinking water']);
        $this->post(route('barangay.centers.update', $own), [
            ...$this->updateData($own),
            'capacity' => 120,
            'services' => [$service->id],
        ])->assertRedirect(route('barangay.centers.index', ['selected' => $own->ulid]));
        $own->refresh();
        $this->assertSame(120, $own->capacity);
        $this->assertSame(2, $own->version);
        $this->assertSame('Water available', $own->access_note);
        $this->assertSame($admin->id, $own->verified_by);
        $this->assertNotNull($own->verified_at);
        $this->assertEqualsCanonicalizing([$service->id], $own->services->pluck('id')->all());
        $this->assertDatabaseHas('audit_events', ['action' => 'center.updated', 'subject_id' => $own->id]);
    }

    public function test_municipal_admin_sees_only_own_municipality_and_cannot_update(): void
    {
        $municipality = Municipality::factory()->create();
        $otherMunicipality = Municipality::factory()->create();
        $localBarangay = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $remoteBarangay = Barangay::factory()->create(['municipality_id' => $otherMunicipality->id]);
        $local = EvacuationCenter::factory()->create(['barangay_id' => $localBarangay->id, 'name' => 'Local Gym']);
        $remote = EvacuationCenter::factory()->create(['barangay_id' => $remoteBarangay->id, 'name' => 'Remote Gym']);
        $admin = $this->admin($municipality, Role::MunicipalAdmin);

        $this->actingAs($admin)->get(route('municipal.centers.index'))
            ->assertOk()->assertSee('Local Gym')->assertDontSee('Remote Gym')
            ->assertDontSee('Save local center update');
        $this->get(route('municipal.centers.index', ['selected' => $remote->ulid]))->assertNotFound();
        $this->post(route('barangay.centers.update', $local), $this->updateData($local))->assertForbidden();
    }

    public function test_stale_versions_and_capacity_below_occupancy_are_rejected(): void
    {
        $municipality = Municipality::factory()->create();
        $barangay = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $center = EvacuationCenter::factory()->create([
            'barangay_id' => $barangay->id,
            'capacity' => 100,
            'occupancy_people' => 42,
            'occupancy_households' => 12,
        ]);
        $this->actingAs($this->admin($municipality, Role::BarangayAdmin, $barangay));

        $this->post(route('barangay.centers.update', $center), [
            ...$this->updateData($center), 'version' => 0,
        ])->assertSessionHasErrors('version');
        $this->post(route('barangay.centers.update', $center), [
            ...$this->updateData($center), 'capacity' => 41,
        ])->assertSessionHasErrors('capacity');
        $this->assertSame(100, $center->fresh()->capacity);
        $this->assertSame(1, $center->fresh()->version);
    }

    public function test_admins_can_create_centers_and_municipal_assignment_blocks_active_checkins(): void
    {
        $municipality = Municipality::factory()->create();
        $first = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $second = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $barangayAdmin = $this->admin($municipality, Role::BarangayAdmin, $first);
        $municipalAdmin = $this->admin($municipality, Role::MunicipalAdmin);

        $this->actingAs($barangayAdmin)->post(route('barangay.centers.store'), [
            'name' => 'New Gym', 'address' => 'Purok 1', 'capacity' => 50,
            'operating_status' => 'active', 'barangay_id' => $second->id, 'lat' => 9.5400,
            'lng' => 125.5220,
        ])->assertRedirect();
        $center = EvacuationCenter::query()->where('name', 'New Gym')->firstOrFail();
        $this->assertSame($first->id, $center->barangay_id);

        $this->actingAs($municipalAdmin)->post(route('municipal.centers.assign', $center), [
            'barangay_id' => $second->id, 'capacity' => 70,
            'operating_status' => 'standby', 'version' => $center->version,
        ])->assertRedirect();
        $center->refresh();
        $this->assertSame($second->id, $center->barangay_id);
        $this->assertSame(70, $center->capacity);
        $this->assertSame(2, $center->version);
        $this->assertDatabaseHas('audit_events', ['action' => 'center.assigned', 'subject_id' => $center->id]);

        $center->forceFill(['operating_status' => CenterOperatingStatus::Active])->save();
        $household = Household::factory()->create(['barangay_id' => $second->id]);
        $member = HouseholdMember::factory()->create(['household_id' => $household->id]);
        $secondAdmin = $this->admin($municipality, Role::BarangayAdmin, $second);
        app(CheckinService::class)->checkIn($household, $center, $secondAdmin, [$member->id]);
        $center->refresh();
        $this->post(route('municipal.centers.assign', $center), [
            'barangay_id' => $first->id, 'capacity' => 70,
            'operating_status' => 'active', 'version' => $center->version,
        ])->assertSessionHasErrors('barangay_id');
        $this->assertSame($second->id, $center->fresh()->barangay_id);
    }


        public function test_municipal_admin_can_add_barangays_to_own_municipality(): void
    {
        $municipality = Municipality::factory()->create();
        $admin = $this->admin($municipality, Role::MunicipalAdmin);

        $this->actingAs($admin)->post(route('municipal.barangays.store'), ['name' => 'Hacienda'])
            ->assertRedirect(route('municipal.centers.index'));
        $barangay = Barangay::query()->where('name', 'Hacienda')->firstOrFail();
        $this->assertSame($municipality->id, $barangay->municipality_id);
        $this->assertNotSame('', $barangay->code);
        $this->assertDatabaseHas('audit_events', ['action' => 'barangay.created', 'subject_id' => $barangay->id]);

        $this->post(route('municipal.barangays.store'), ['name' => 'hacienda'])->assertSessionHasErrors('name');

        $barangayAdmin = $this->admin($municipality, Role::BarangayAdmin, $barangay);
        $this->actingAs($barangayAdmin)->post(route('municipal.barangays.store'), ['name' => 'Other'])->assertForbidden();
    }

    private function admin(Municipality $municipality, Role $role, ?Barangay $barangay = null): User
    {
        return User::factory()->create([
            'municipality_id' => $municipality->id,
            'barangay_id' => $barangay?->id,
            'role' => $role,
            'status' => AccountStatus::Active,
        ]);
    }

    /** @return array<string, int|string> */
    private function updateData(EvacuationCenter $center): array
    {
        return [
            'operating_status' => CenterOperatingStatus::Active->value,
            'capacity' => $center->capacity,
            'access_note' => 'Water available',
            'version' => $center->version,
        ];
    }

        public function test_municipal_admin_can_create_a_center_with_a_new_barangay(): void
    {
        $municipality = Municipality::factory()->create();
        $admin = $this->admin($municipality, Role::MunicipalAdmin);

        $this->actingAs($admin)->post(route('municipal.centers.store'), [
            'name' => 'Hacienda Gym', 'address' => 'Purok 1', 'capacity' => 80,
            'operating_status' => 'active', 'new_barangay' => 'Hacienda', 'lat' => 9.5400,
            'lng' => 125.5220,
        ])->assertRedirect();

        $barangay = Barangay::query()->where('name', 'Hacienda')->firstOrFail();
        $this->assertSame($municipality->id, $barangay->municipality_id);
        $this->assertDatabaseHas('evacuation_centers', ['name' => 'Hacienda Gym', 'barangay_id' => $barangay->id]);

        $this->post(route('municipal.centers.store'), [
            'name' => 'Hacienda Hall', 'address' => 'Purok 2', 'capacity' => 50,
            'operating_status' => 'active', 'new_barangay' => 'hacienda',
        ])->assertRedirect();
        $this->assertSame(1, Barangay::query()->where('municipality_id', $municipality->id)->count());
    }   
}
