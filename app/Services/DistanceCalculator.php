<?php

declare(strict_types=1);

namespace App\Services;

class DistanceCalculator
{
    public function kilometers(float $fromLat, float $fromLng, float $toLat, float $toLng): float
    {
        $latDelta = deg2rad($toLat - $fromLat);
        $lngDelta = deg2rad($toLng - $fromLng);
        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($fromLat)) * cos(deg2rad($toLat)) * sin($lngDelta / 2) ** 2;

        return 6371.0 * 2.0 * asin(min(1.0, sqrt($a)));
    }

    public function walkingMinutes(float $kilometers): int
    {
        return (int) ceil($kilometers / 4.0 * 60.0);
    }
}
