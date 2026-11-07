<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\Barangay;
use App\Models\Incident;
use App\Models\Municipality;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncidentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_incident_is_visible_and_municipal_update_is_scoped(): void
    {
        $municipality = Municipality::factory()->create();
        $remoteMunicipality = Municipality::factory()->create();
        $barangay = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $local = $this->admin($municipality, $barangay, Role::BarangayAdmin);
        $municipal = $this->admin($municipality, null, Role::MunicipalAdmin);
        $remoteMunicipal = $this->admin($remoteMunicipality, null, Role::MunicipalAdmin);

        $this->actingAs($local)->post(route('barangay.incidents.store'), [
            'type' => 'road_closure', 'title' => 'Bridge closed',
            'location' => 'Riverside road', 'status' => 'road_closed',
            'description' => 'Road is not passable.',
        ])->assertRedirect(route('barangay.map.index'));
        $incident = Incident::query()->firstOrFail();
        $this->get(route('barangay.map.index'))->assertOk()->assertSee('Bridge closed');
        $this->actingAs($remoteMunicipal)->get(route('municipal.map.index'))->assertDontSee('Bridge closed');
        $this->post(route('municipal.incidents.update', $incident), [
            'status' => 'escalated', 'lead_agency' => 'Engineering',
        ])->assertNotFound();
        $this->actingAs($municipal)->post(route('municipal.incidents.update', $incident), [
            'status' => 'escalated', 'lead_agency' => 'Engineering',
        ])->assertRedirect(route('municipal.map.index'));
        $this->assertSame('escalated', $incident->fresh()->status);
        $this->assertDatabaseHas('audit_events', ['action' => 'incident.updated', 'subject_id' => $incident->id]);
    }

    private function admin(Municipality $municipality, ?Barangay $barangay, Role $role): User
    {
        return User::factory()->create([
            'municipality_id' => $municipality->id,
            'barangay_id' => $barangay?->id,
            'role' => $role,
            'status' => AccountStatus::Active,
        ]);
    }
}
