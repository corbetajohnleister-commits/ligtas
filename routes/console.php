<?php

declare(strict_types=1);

use App\Models\Alert;
use App\Models\EvacuationCenter;
use App\Models\OccupancySnapshot;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('ligtas:expire-alerts', function (): void {
    $count = Alert::query()->where('status', 'published')
        ->whereNotNull('expires_at')->where('expires_at', '<=', now())
        ->update(['status' => 'expired']);
    $this->info($count.' alerts expired.');
})->purpose('Expire published alerts after their validity period');

Artisan::command('ligtas:capture-occupancy', function (): void {
    $hour = now()->startOfHour();
    $count = 0;
    foreach (EvacuationCenter::query()->cursor() as $center) {
        $snapshot = OccupancySnapshot::query()->firstOrCreate([
            'evacuation_center_id' => $center->id,
            'captured_at' => $hour,
        ], [
            'barangay_id' => $center->barangay_id,
            'people' => $center->occupancy_people,
            'households' => $center->occupancy_households,
            'capacity' => $center->capacity,
        ]);
        $count += (int) $snapshot->wasRecentlyCreated;
    }
    $this->info($count.' occupancy snapshots captured.');
})->purpose('Capture hourly center occupancy for reports');

Schedule::command('ligtas:expire-alerts')->everyMinute()->withoutOverlapping();
Schedule::command('ligtas:capture-occupancy')->hourly()->withoutOverlapping();
