<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\EvacuationCenter;
use Database\Seeders\ReferenceCentersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReferenceCentersSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_reference_centers_have_exact_capacity_and_occupancy_and_seed_idempotently(): void
    {
        $this->seed(ReferenceCentersSeeder::class);
        $this->seed(ReferenceCentersSeeder::class);

        $this->assertSame(5, EvacuationCenter::query()->count());
        $this->assertSame(2150, (int) EvacuationCenter::query()->sum('capacity'));
        $this->assertSame(1356, (int) EvacuationCenter::query()->sum('occupancy_people'));
        $this->assertSame(339, (int) EvacuationCenter::query()->sum('occupancy_households'));
        $this->assertSame(30, DB::table('center_service')->count());

        $central = EvacuationCenter::query()->where('reference', 'EC-P01')->firstOrFail();
        $this->assertSame('+639175550182', $central->lead_mobile);
        $this->assertNotSame($central->lead_mobile, $central->getRawOriginal('lead_mobile'));
        $this->assertCount(6, $central->services);
    }
}
