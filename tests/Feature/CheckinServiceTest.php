<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CheckinState;
use App\Enums\Role;
use App\Models\Barangay;
use App\Models\EvacuationCenter;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\Municipality;
use App\Models\User;
use App\Services\CheckinService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CheckinServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkin_and_checkout_update_counters_members_and_snapshots_atomically(): void
    {
        [$actor, $center, $household, $memberIds] = $this->setupCenter(2, 2);
        $service = app(CheckinService::class);

        $checkin = $service->checkIn($household, $center, $actor, $memberIds);
        $this->assertSame(CheckinState::Active, $checkin->state);
        $this->assertSame($household->id, $checkin->active_household_id);
        $this->assertSame(2, $center->fresh()->occupancy_people);
        $this->assertSame(1, $center->fresh()->occupancy_households);
        $this->assertDatabaseCount('checkin_members', 2);

        $service->checkOut($checkin, $actor, 'Residents returned home');
        $this->assertSame(CheckinState::CheckedOut, $checkin->fresh()->state);
        $this->assertNull($checkin->fresh()->active_household_id);
        $this->assertSame(0, $center->fresh()->occupancy_people);
        $this->assertSame(0, $center->fresh()->occupancy_households);
        $this->assertDatabaseCount('occupancy_snapshots', 2);
        $this->assertDatabaseHas('audit_events', ['action' => 'checkin.checked_out']);
    }

    public function test_capacity_guard_and_one_active_checkin_per_household(): void
    {
        [$actor, $center, $household, $memberIds] = $this->setupCenter(2, 2);
        $service = app(CheckinService::class);
        $service->checkIn($household, $center, $actor, $memberIds);

        try {
            $service->checkIn($household, $center, $actor, $memberIds);
            $this->fail('Duplicate active check-in was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('household', $exception->errors());
        }

        $another = Household::factory()->create(['barangay_id' => $household->barangay_id]);
        $member = HouseholdMember::factory()->create(['household_id' => $another->id]);
        try {
            $service->checkIn($another, $center, $actor, [$member->id]);
            $this->fail('An over-capacity check-in was accepted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('center', $exception->errors());
        }

        $this->assertDatabaseCount('checkins', 1);
        $this->assertSame(2, $center->fresh()->occupancy_people);
    }

    /** @return array{User, EvacuationCenter, Household, array<int, int>} */
    private function setupCenter(int $capacity, int $members): array
    {
        $municipality = Municipality::factory()->create();
        $barangay = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $actor = User::factory()->create([
            'role' => Role::BarangayAdmin,
            'municipality_id' => $municipality->id,
            'barangay_id' => $barangay->id,
        ]);
        $center = EvacuationCenter::factory()->create([
            'barangay_id' => $barangay->id,
            'capacity' => $capacity,
        ]);
        $household = Household::factory()->create(['barangay_id' => $barangay->id]);
        $memberIds = HouseholdMember::factory()->count($members)->create(['household_id' => $household->id])->pluck('id')->all();

        return [$actor, $center, $household, $memberIds];
    }
}
