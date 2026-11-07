<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\Barangay;
use App\Models\EvacuationCenter;
use App\Models\Municipality;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MapSectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_map_markers_select_only_centers_in_the_admins_scope(): void
    {
        $municipality = Municipality::factory()->create();
        $first = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $second = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $local = EvacuationCenter::factory()->create(['barangay_id' => $first->id, 'lat' => 7.12, 'lng' => 124.81, 'name' => 'Local Center']);
        $remote = EvacuationCenter::factory()->create(['barangay_id' => $second->id, 'lat' => 7.14, 'lng' => 124.83, 'name' => 'Other Center']);
        $admin = User::factory()->create([
            'role' => Role::BarangayAdmin, 'status' => AccountStatus::Active,
            'municipality_id' => $municipality->id, 'barangay_id' => $first->id,
        ]);

        $this->actingAs($admin)->get(route('barangay.map.index'))
            ->assertOk()->assertSee('Select Local Center')->assertDontSee('Other Center')
            ->assertSee('Illustrative demo layout');
        $this->get(route('barangay.map.index', ['selected' => $remote->ulid]))->assertNotFound();
        $this->get(route('barangay.map.index', ['selected' => $local->ulid]))->assertOk();
    }
}
