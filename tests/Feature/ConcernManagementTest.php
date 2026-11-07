<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\Barangay;
use App\Models\Concern;
use App\Models\Municipality;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ConcernManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_team_escalates_and_municipality_reviews_with_scope_enforced(): void
    {
        $municipality = Municipality::factory()->create();
        $remoteMunicipality = Municipality::factory()->create();
        $barangay = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $otherBarangay = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $remoteBarangay = Barangay::factory()->create(['municipality_id' => $remoteMunicipality->id]);
        $localAdmin = $this->user($municipality, $barangay, Role::BarangayAdmin);
        $municipalAdmin = $this->user($municipality, null, Role::MunicipalAdmin);
        $resident = $this->user($municipality, $barangay, Role::Resident);
        $concern = $this->concern($resident, $barangay);
        $other = $this->concern($resident, $otherBarangay);
        $remote = $this->concern($resident, $remoteBarangay);

        $this->actingAs($localAdmin)->get(route('barangay.reports.index'))
            ->assertOk()->assertSee($concern->reference)->assertDontSee($other->reference);
        $this->post(route('barangay.concerns.update', $other), [
            'status' => 'escalated', 'note' => 'Needs municipal support',
        ])->assertNotFound();
        $this->post(route('barangay.concerns.update', $concern), [
            'status' => 'escalated', 'note' => 'Needs municipal support',
        ])->assertRedirect(route('barangay.reports.index'));
        $this->assertSame('escalated', $concern->fresh()->status);

        $this->actingAs($municipalAdmin)->get(route('municipal.reports.index'))
            ->assertOk()->assertSee($concern->reference)->assertDontSee($remote->reference)
            ->assertDontSee($concern->description);
        $this->post(route('municipal.concerns.update', $remote), [
            'status' => 'under_review', 'note' => 'Wrong municipality',
        ])->assertNotFound();
        $this->post(route('municipal.concerns.update', $concern), [
            'status' => 'under_review', 'note' => 'Coordination started',
        ])->assertRedirect(route('municipal.reports.index'));
        $this->assertSame('under_review', $concern->fresh()->status);
    }

    private function concern(User $resident, Barangay $barangay): Concern
    {
        return Concern::query()->create([
            'reference' => 'C-'.Str::ulid(),
            'resident_id' => $resident->id,
            'barangay_id' => $barangay->id,
            'category' => 'flooding',
            'location' => 'Purok 2',
            'description' => 'Floodwater is blocking the access road.',
            'priority' => 'high',
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);
    }

    private function user(Municipality $municipality, ?Barangay $barangay, Role $role): User
    {
        return User::factory()->create([
            'municipality_id' => $municipality->id,
            'barangay_id' => $barangay?->id,
            'role' => $role,
            'status' => AccountStatus::Active,
        ]);
    }
}
