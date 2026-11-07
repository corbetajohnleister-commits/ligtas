<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\CenterTransferStatus;
use App\Enums\CheckinState;
use App\Enums\Role;
use App\Models\Barangay;
use App\Models\CenterTransfer;
use App\Models\Checkin;
use App\Models\EvacuationCenter;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\Municipality;
use App\Models\User;
use App\Services\CheckinService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CenterTransferTest extends TestCase
{
    use RefreshDatabase;

    public function test_transfer_moves_occupancy_only_after_both_teams_confirm(): void
    {
        $municipality = Municipality::factory()->create();
        $first = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $second = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $from = EvacuationCenter::factory()->create(['barangay_id' => $first->id]);
        $to = EvacuationCenter::factory()->create(['barangay_id' => $second->id]);
        $household = Household::factory()->create(['barangay_id' => $first->id]);
        $members = HouseholdMember::factory()->count(3)->create(['household_id' => $household->id]);
        $departureAdmin = $this->admin($municipality, $first, Role::BarangayAdmin);
        $arrivalAdmin = $this->admin($municipality, $second, Role::BarangayAdmin);
        $municipalAdmin = $this->admin($municipality, null, Role::MunicipalAdmin);
        $checkin = app(CheckinService::class)->checkIn($household, $from, $departureAdmin, $members->pluck('id')->all());

        $this->actingAs($municipalAdmin)->post(route('municipal.transfers.request', $checkin), [
            'destination_id' => $to->id, 'reason' => 'Capacity balancing',
        ])->assertRedirect();
        $transfer = CenterTransfer::query()->firstOrFail();
        $this->assertSame(CenterTransferStatus::PendingConfirmation, $transfer->status);
        $this->assertSame(3, $from->fresh()->occupancy_people);
        $this->assertSame(0, $to->fresh()->occupancy_people);
        $this->post(route('municipal.transfers.request', $checkin), [
            'destination_id' => $to->id, 'reason' => 'Duplicate request',
        ])->assertSessionHasErrors('checkin');

        $this->actingAs($departureAdmin)->get(route('barangay.evacuees.index'))->assertSee('Confirm departure');
        $this->post(route('barangay.transfers.confirm', $transfer), ['stage' => 'arrival'])->assertNotFound();
        $this->post(route('barangay.transfers.confirm', $transfer), ['stage' => 'departure'])->assertRedirect();
        $this->assertSame(3, $from->fresh()->occupancy_people);
        $this->assertSame(0, $to->fresh()->occupancy_people);

        $this->actingAs($arrivalAdmin)->post(route('barangay.transfers.confirm', $transfer), ['stage' => 'arrival'])->assertRedirect();
        $this->assertSame(CenterTransferStatus::Completed, $transfer->fresh()->status);
        $this->assertSame(0, $from->fresh()->occupancy_people);
        $this->assertSame(3, $to->fresh()->occupancy_people);
        $this->assertSame(1, Checkin::query()->where('state', CheckinState::Active)->count());
        $this->assertSame(1, Checkin::query()->where('state', CheckinState::Transferred)->count());
        $this->assertDatabaseHas('audit_events', ['action' => 'transfer.completed', 'subject_id' => $transfer->id]);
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
