<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\Barangay;
use App\Models\Municipality;
use App\Models\StockItem;
use App\Models\SupplyRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplyRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_request_review_dispatch_and_receipt_update_stock_once(): void
    {
        $municipality = Municipality::factory()->create();
        $barangay = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $otherMunicipality = Municipality::factory()->create();
        $local = $this->admin($municipality, $barangay, Role::BarangayAdmin);
        $municipal = $this->admin($municipality, null, Role::MunicipalAdmin);
        $remote = $this->admin($otherMunicipality, null, Role::MunicipalAdmin);
        $item = StockItem::query()->create([
            'barangay_id' => $barangay->id, 'name' => 'First-aid kits',
            'category' => 'medical', 'unit' => 'kits', 'quantity' => 2, 'minimum_quantity' => 5,
        ]);

        $this->actingAs($local)->post(route('barangay.supply-requests.store', $item), [
            'quantity' => 10, 'priority' => 'urgent', 'reason' => 'Kits are needed at the center.',
        ])->assertRedirect(route('barangay.resources.index'));
        $supplyRequest = SupplyRequest::query()->firstOrFail();
        $this->assertSame('pending', $supplyRequest->status);
        $this->actingAs($remote)->post(route('municipal.supply-requests.review', $supplyRequest), [
            'decision' => 'approved', 'note' => 'Wrong municipality',
        ])->assertNotFound();

        $this->actingAs($municipal)->get(route('municipal.dashboard'))->assertSee($supplyRequest->reference);
        $this->post(route('municipal.supply-requests.review', $supplyRequest), [
            'decision' => 'approved', 'note' => 'Approved for release',
        ])->assertRedirect(route('municipal.dashboard'));
        $this->post(route('municipal.supply-requests.review', $supplyRequest), [
            'decision' => 'dispatched', 'note' => 'Sent with logistics',
        ])->assertRedirect(route('municipal.dashboard'));
        $this->assertSame(2, $item->fresh()->quantity);

        $this->actingAs($local)->post(route('barangay.supply-requests.fulfill', $supplyRequest))->assertRedirect();
        $this->assertSame('fulfilled', $supplyRequest->fresh()->status);
        $this->assertSame(12, $item->fresh()->quantity);
        $this->post(route('barangay.supply-requests.fulfill', $supplyRequest))->assertSessionHasErrors('request');
        $this->assertSame(12, $item->fresh()->quantity);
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
