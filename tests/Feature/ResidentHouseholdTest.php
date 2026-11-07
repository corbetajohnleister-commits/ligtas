<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Barangay;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\Municipality;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResidentHouseholdTest extends TestCase
{
    use RefreshDatabase;

    public function test_resident_can_view_and_edit_only_own_household(): void
    {
        $municipality = Municipality::factory()->create();
        $barangay = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $resident = User::factory()->create(['role' => Role::Resident, 'municipality_id' => $municipality->id, 'barangay_id' => $barangay->id]);
        $other = User::factory()->create(['role' => Role::Resident, 'municipality_id' => $municipality->id, 'barangay_id' => $barangay->id]);
        $household = Household::factory()->create(['owner_user_id' => $resident->id, 'barangay_id' => $barangay->id]);
        $otherHousehold = Household::factory()->create(['owner_user_id' => $other->id, 'barangay_id' => $barangay->id]);
        $member = HouseholdMember::factory()->create(['household_id' => $household->id]);
        $otherMember = HouseholdMember::factory()->create(['household_id' => $otherHousehold->id]);

        $this->actingAs($resident)->get(route('resident.household.show'))
            ->assertOk()->assertSee($household->reference)->assertDontSee($otherHousehold->reference);
        $this->post(route('resident.household.update'), ['address' => 'Purok 7', 'purok' => '7'])
            ->assertRedirect(route('resident.household.show'));
        $this->assertSame('Purok 7', $household->fresh()->address);
        $this->post(route('resident.household.members.store'), [
            'full_name' => 'New Member', 'age' => 10, 'relation' => 'Child',
        ])->assertRedirect(route('resident.household.show'));
        $this->assertDatabaseHas('household_members', ['household_id' => $household->id, 'full_name' => 'New Member']);
        $this->post(route('resident.household.members.update', $member), [
            'full_name' => 'Updated Member', 'age' => 30, 'relation' => 'Head',
        ])->assertRedirect(route('resident.household.show'));
        $this->post(route('resident.household.members.update', $otherMember), [
            'full_name' => 'Wrong Edit', 'age' => 30, 'relation' => 'Other',
        ])->assertNotFound();
        $this->assertNotSame('Wrong Edit', $otherMember->fresh()->full_name);
    }
}
