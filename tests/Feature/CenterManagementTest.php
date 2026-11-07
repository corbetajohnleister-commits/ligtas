<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\CenterOperatingStatus;
use App\Enums\Role;
use App\Models\Barangay;
use App\Models\CenterService;
use App\Models\EvacuationCenter;
use App\Models\Municipality;
use App\Models\User;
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
}
