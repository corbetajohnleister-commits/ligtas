<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\DistanceCalculator;
use PHPUnit\Framework\TestCase;

class DistanceCalculatorTest extends TestCase
{
    public function test_haversine_distance_and_walking_time(): void
    {
        $distance = new DistanceCalculator;

        $this->assertEqualsWithDelta(0.0, $distance->kilometers(14.0, 120.0, 14.0, 120.0), 0.0001);
        $this->assertEqualsWithDelta(1.111, $distance->kilometers(0.0, 0.0, 0.01, 0.0), 0.01);
        $this->assertSame(12, $distance->walkingMinutes(0.8));
        $this->assertSame(13, $distance->walkingMinutes(0.81));
    }
}
