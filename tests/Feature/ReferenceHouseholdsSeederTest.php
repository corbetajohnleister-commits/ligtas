<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Checkin;
use App\Models\EvacuationCenter;
use App\Models\Household;
use App\Models\HouseholdMember;
use Database\Seeders\ReferenceHouseholdsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReferenceHouseholdsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_households_and_checkins_reconcile_with_cached_occupancy(): void
    {
        $this->seed(ReferenceHouseholdsSeeder::class);
        $this->seed(ReferenceHouseholdsSeeder::class);

        $this->assertSame(339, Household::query()->count());
        $this->assertSame(1356, HouseholdMember::query()->count());
        $this->assertSame(286, HouseholdMember::query()->where('age', '<', 18)->count());
        $this->assertSame(48, HouseholdMember::query()->whereNotNull('support_notes')->distinct('household_id')->count('household_id'));
        $this->assertSame(339, Checkin::query()->where('state', 'active')->count());
        $this->assertDatabaseCount('checkin_members', 1356);
        $this->assertDatabaseHas('households', ['reference' => 'HH-2026-0080']);
        $this->assertDatabaseHas('household_members', ['full_name' => 'Maria Santos']);

        foreach (EvacuationCenter::query()->get() as $center) {
            $checkins = Checkin::query()->where('evacuation_center_id', $center->id)->where('state', 'active');
            $this->assertSame($center->occupancy_households, $checkins->count());
            $this->assertSame($center->occupancy_people, $checkins->withCount('members')->get()->sum('members_count'));
        }
    }
}
