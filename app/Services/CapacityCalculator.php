<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CenterOperatingStatus;

class CapacityCalculator
{
    public function __construct(private readonly int $nearCapacityPercent = 80) {}

    public function occupancyPercent(int $people, int $capacity, int $precision = 0): float
    {
        return $capacity > 0 ? round($people / $capacity * 100, $precision) : 0.0;
    }

    public function freeSpaces(int $people, int $capacity): int
    {
        return max($capacity - $people, 0);
    }

    public function isNearCapacity(int $people, int $capacity): bool
    {
        return $capacity > 0 && $people / $capacity * 100 >= $this->nearCapacityPercent;
    }

    public function displayStatus(CenterOperatingStatus $operatingStatus, int $people, int $capacity): string
    {
        if ($operatingStatus !== CenterOperatingStatus::Active) {
            return $operatingStatus === CenterOperatingStatus::Closed ? 'Closed' : 'Standby';
        }

        if ($people >= $capacity) {
            return 'Full';
        }

        return $this->isNearCapacity($people, $capacity) ? 'Near capacity' : 'Active';
    }
}
