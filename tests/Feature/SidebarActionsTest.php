<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\Alert;
use App\Models\Barangay;
use App\Models\Concern;
use App\Models\Municipality;
use App\Models\StockItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SidebarActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_alerts_are_published_to_the_right_audience_and_can_be_withdrawn(): void
    {
        $municipality = Municipality::factory()->create();
        $first = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $second = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $admin = $this->user($municipality, $first, Role::BarangayAdmin);
        $resident = $this->user($municipality, $first, Role::Resident);
        $remote = $this->user($municipality, $second, Role::Resident);

        $this->actingAs($admin)->post(route('barangay.alerts.publish'), [
            'severity' => 'warning', 'title' => 'River rising', 'body' => 'Move to higher ground.',
        ])->assertRedirect(route('barangay.alerts.index'));
        $alert = Alert::query()->firstOrFail();
        $this->assertSame($first->id, $alert->barangay_id);
        $this->actingAs($resident)->get(route('resident.alerts.index'))->assertOk()->assertSee('River rising');
        $this->get(route('resident.alerts.show', $alert))->assertOk()->assertSee('Acknowledge alert');
        $this->post(route('resident.alerts.acknowledge', $alert))->assertRedirect(route('resident.alerts.show', $alert));
        $this->assertDatabaseHas('alert_receipts', ['alert_id' => $alert->id, 'user_id' => $resident->id]);
        $this->get(route('resident.alerts.show', $alert))->assertSee('Acknowledged');
        $this->actingAs($remote)->get(route('resident.alerts.index'))->assertOk()->assertDontSee('River rising');
        $this->get(route('resident.alerts.show', $alert))->assertNotFound();
        $this->actingAs($admin)->post(route('barangay.alerts.withdraw', $alert))->assertRedirect();
        $this->assertSame('withdrawn', $alert->fresh()->status);
        $this->actingAs($resident)->get(route('resident.alerts.index'))->assertDontSee('River rising');
    }

    public function test_resource_ledger_prevents_negative_stock_and_remote_changes(): void
    {
        $municipality = Municipality::factory()->create();
        $first = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $second = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $admin = $this->user($municipality, $first, Role::BarangayAdmin);
        $remote = $this->user($municipality, $second, Role::BarangayAdmin);

        $this->actingAs($admin)->post(route('barangay.resources.store'), [
            'name' => 'Water', 'category' => 'water', 'unit' => 'cases', 'target_quantity' => 20, 'minimum_quantity' => 2,
        ])->assertRedirect(route('barangay.resources.index'));
        $item = StockItem::query()->firstOrFail();
        $this->post(route('barangay.resources.transact', $item), [
            'type' => 'receipt', 'quantity' => 10, 'note' => 'Depot delivery',
        ])->assertRedirect();
        $this->post(route('barangay.resources.transact', $item), [
            'type' => 'distribution', 'quantity' => 4, 'note' => 'Center issue',
        ])->assertRedirect();
        $this->assertSame(6, $item->fresh()->quantity);
        $this->post(route('barangay.resources.transact', $item), [
            'type' => 'distribution', 'quantity' => 7, 'note' => 'Too much',
        ])->assertSessionHasErrors('quantity');
        $this->assertSame(6, $item->fresh()->quantity);
        $this->actingAs($remote)->post(route('barangay.resources.transact', $item), [
            'type' => 'receipt', 'quantity' => 2, 'note' => 'Wrong scope',
        ])->assertNotFound();
    }

    public function test_resident_concern_is_scoped_to_author(): void
    {
        $municipality = Municipality::factory()->create();
        $barangay = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $resident = $this->user($municipality, $barangay, Role::Resident);
        $other = $this->user($municipality, $barangay, Role::Resident);
        $this->actingAs($resident)->post(route('resident.concerns.store'), [
            'category' => 'flooding', 'location' => 'Purok 2',
            'description' => 'Floodwater entered the road near our home.', 'priority' => 'high',
        ])->assertRedirect(route('resident.concerns.index'));
        $concern = Concern::query()->firstOrFail();
        $this->assertSame($resident->id, $concern->resident_id);
        $this->get(route('resident.concerns.index'))->assertSee($concern->reference);
        $this->actingAs($other)->get(route('resident.concerns.index'))->assertDontSee($concern->reference);
    }

    private function user(Municipality $municipality, Barangay $barangay, Role $role): User
    {
        return User::factory()->create([
            'municipality_id' => $municipality->id,
            'barangay_id' => $barangay->id,
            'role' => $role,
            'status' => AccountStatus::Active,
            'email_verified_at' => now(),
        ]);
    }
}
