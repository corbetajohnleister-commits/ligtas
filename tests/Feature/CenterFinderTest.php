<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Barangay;
use App\Models\EvacuationCenter;
use App\Models\Municipality;
use App\Models\User;
use Database\Seeders\ReferenceCentersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CenterFinderTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_finder_uses_seeded_center_data_and_filters(): void
    {
        $this->seed(ReferenceCentersSeeder::class);

        $this->get(route('centers.index'))->assertOk()
            ->assertSee('5 centers found')
            ->assertSee('Malisbong Central School')
            ->assertSee('180 spaces available')
            ->assertDontSee('Demo Resident');
        $central = EvacuationCenter::query()->where('reference', 'EC-P01')->firstOrFail();
        $this->get(route('centers.index', ['selected' => $central->ulid]))
            ->assertOk()->assertSee('+639175550182');
        $this->get(route('centers.index', ['status' => 'near']))->assertOk()
            ->assertSee('2 centers found')
            ->assertSee('Malisbong Sports Complex')
            ->assertDontSee('Malisbong Central School');
        $this->get(route('centers.index', ['q' => 'Coastal']))->assertOk()
            ->assertSee('1 center found')
            ->assertSee('Coastal Elementary School');
    }

    public function test_resident_finder_defaults_to_own_barangay_and_rejects_remote_selection(): void
    {
        $this->seed(ReferenceCentersSeeder::class);
        $municipality = Municipality::query()->where('code', 'MALISBONG')->firstOrFail();
        $poblacion = Barangay::query()->where('code', 'P')->firstOrFail();
        $resident = User::factory()->create([
            'role' => Role::Resident,
            'municipality_id' => $municipality->id,
            'barangay_id' => $poblacion->id,
        ]);

        $this->actingAs($resident)->get(route('centers.index'))
            ->assertRedirect(route('resident.centers.index'));
        $this->get(route('resident.centers.index'))->assertOk()
            ->assertSee('2 centers found')
            ->assertSee('Malisbong Central School')
            ->assertDontSee('Coastal Elementary School');

        $remoteMunicipality = Municipality::factory()->create();
        $remoteBarangay = Barangay::factory()->create(['municipality_id' => $remoteMunicipality->id]);
        $remoteCenter = EvacuationCenter::factory()->create(['barangay_id' => $remoteBarangay->id]);
        $this->get(route('resident.centers.index', ['barangay' => 'all', 'selected' => $remoteCenter->ulid]))
            ->assertNotFound();
    }
}
