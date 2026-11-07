<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\Barangay;
use App\Models\Concern;
use App\Models\EvacuationCenter;
use App\Models\Municipality;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_exports_are_scoped_and_never_include_resident_descriptions(): void
    {
        $municipality = Municipality::factory()->create();
        $first = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $second = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $firstCenter = EvacuationCenter::factory()->create(['barangay_id' => $first->id, 'name' => '=DANGEROUS()']);
        $secondCenter = EvacuationCenter::factory()->create(['barangay_id' => $second->id, 'name' => 'Other Center']);
        $local = $this->admin($municipality, $first, Role::BarangayAdmin);
        $municipal = $this->admin($municipality, null, Role::MunicipalAdmin);
        $resident = $this->admin($municipality, $first, Role::Resident);
        $concern = Concern::query()->create([
            'reference' => 'C-123', 'resident_id' => $resident->id, 'barangay_id' => $first->id,
            'category' => 'flooding', 'location' => 'Purok 2',
            'description' => 'Private medical and contact details', 'priority' => 'high',
            'status' => 'escalated', 'submitted_at' => now(),
        ]);

        $localCsv = $this->actingAs($local)->get(route('barangay.reports.export', ['type' => 'centers']))
            ->assertOk()->assertDownload()->streamedContent();
        $this->assertStringContainsString("'=DANGEROUS()", $localCsv);
        $this->assertStringContainsString($firstCenter->reference, $localCsv);
        $this->assertStringNotContainsString($secondCenter->reference, $localCsv);

        $municipalCsv = $this->actingAs($municipal)->get(route('municipal.reports.export', ['type' => 'concerns']))
            ->assertOk()->assertDownload()->streamedContent();
        $this->assertStringContainsString($concern->reference, $municipalCsv);
        $this->assertStringNotContainsString($concern->description, $municipalCsv);
        $this->assertDatabaseHas('audit_events', ['action' => 'report.exported', 'actor_id' => $municipal->id]);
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
