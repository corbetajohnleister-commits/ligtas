<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\Barangay;
use App\Models\Checkin;
use App\Models\EvacuationCenter;
use App\Models\Household;
use App\Models\HouseholdMember;
use App\Models\Municipality;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EvacueePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_barangay_can_check_local_household_in_and_out_while_municipal_sees_roster(): void
    {
        $municipality = Municipality::factory()->create();
        $barangay = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $center = EvacuationCenter::factory()->create(['barangay_id' => $barangay->id]);
        $household = Household::factory()->create(['barangay_id' => $barangay->id]);
        $member = HouseholdMember::factory()->create(['household_id' => $household->id]);
        $barangayAdmin = $this->admin($municipality, Role::BarangayAdmin, $barangay);
        $municipalAdmin = $this->admin($municipality, Role::MunicipalAdmin);

        $this->actingAs($barangayAdmin)->get(route('barangay.evacuees.index'))->assertOk();
        $this->post(route('barangay.evacuees.checkin', $household), [
            'center_id' => $center->id, 'members' => [$member->id],
        ])->assertRedirect();
        $checkin = Checkin::query()->firstOrFail();
        $this->assertSame(1, $center->fresh()->occupancy_people);
        $this->get(route('barangay.evacuees.index'))->assertOk()->assertSee($household->reference);
        $this->post(route('barangay.evacuees.checkout', $checkin), [
            'reason' => 'Returned home', 'destination' => 'Home',
        ])->assertRedirect();
        $this->assertSame(0, $center->fresh()->occupancy_people);

        $this->actingAs($municipalAdmin)->get(route('municipal.evacuees.index', ['state' => 'all']))
            ->assertOk()->assertSee($household->reference)->assertDontSee('Confirm check-out');
        $this->post(route('barangay.evacuees.checkout', $checkin), ['reason' => 'Wrong role'])->assertForbidden();
    }

    public function test_barangay_registration_checks_in_all_arriving_members(): void
    {
        $municipality = Municipality::factory()->create();
        $barangay = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $center = EvacuationCenter::factory()->create(['barangay_id' => $barangay->id]);
        $admin = $this->admin($municipality, Role::BarangayAdmin, $barangay);

        $this->actingAs($admin)->post(route('barangay.evacuees.register'), [
            'head_name' => 'Maria Santos', 'age' => 34, 'address' => 'Purok 2',
            'center_id' => $center->id,
            'additional_members' => [
                ['full_name' => 'Ana Santos', 'age' => 8, 'relation' => 'Child', 'support_flag' => 'child_supervision'],
                ['full_name' => 'Elena Santos', 'age' => 68, 'relation' => 'Mother', 'support_flag' => 'mobility_aid'],
            ],
        ])->assertRedirect();

        $this->assertSame(3, $center->fresh()->occupancy_people);
        $this->assertSame(3, HouseholdMember::query()->count());
        $this->assertSame(3, Checkin::query()->firstOrFail()->members()->count());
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
}
