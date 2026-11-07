<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Alert;
use App\Models\Barangay;
use App\Models\EvacuationCenter;
use App\Models\Municipality;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ScheduledMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_alert_expiry_and_hourly_occupancy_capture(): void
    {
        $municipality = Municipality::factory()->create();
        $barangay = Barangay::factory()->create(['municipality_id' => $municipality->id]);
        $admin = User::factory()->create([
            'role' => Role::BarangayAdmin,
            'municipality_id' => $municipality->id,
            'barangay_id' => $barangay->id,
        ]);
        $expired = $this->alert($municipality, $barangay, $admin, 'AL-OLD', now()->subMinute());
        $current = $this->alert($municipality, $barangay, $admin, 'AL-NEW', now()->addHour());
        $center = EvacuationCenter::factory()->create([
            'barangay_id' => $barangay->id,
            'occupancy_people' => 12,
            'occupancy_households' => 3,
        ]);

        Artisan::call('ligtas:expire-alerts');
        $this->assertSame('expired', $expired->fresh()->status);
        $this->assertSame('published', $current->fresh()->status);
        Artisan::call('ligtas:capture-occupancy');
        Artisan::call('ligtas:capture-occupancy');
        $this->assertDatabaseCount('occupancy_snapshots', 1);
        $this->assertDatabaseHas('occupancy_snapshots', [
            'evacuation_center_id' => $center->id, 'people' => 12, 'households' => 3,
        ]);
    }

    private function alert(Municipality $municipality, Barangay $barangay, User $admin, string $reference, \DateTimeInterface $expires): Alert
    {
        return Alert::query()->create([
            'reference' => $reference,
            'municipality_id' => $municipality->id,
            'barangay_id' => $barangay->id,
            'severity' => 'warning',
            'title' => 'Weather advisory',
            'body' => 'Monitor local updates.',
            'status' => 'published',
            'published_at' => now(),
            'expires_at' => $expires,
            'created_by' => $admin->id,
        ]);
    }
}
