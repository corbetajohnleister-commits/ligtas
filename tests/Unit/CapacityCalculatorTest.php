<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\CenterOperatingStatus;
use App\Services\CapacityCalculator;
use App\Services\StockStatus;
use PHPUnit\Framework\TestCase;

class CapacityCalculatorTest extends TestCase
{
    public function test_reference_center_percentages_and_display_states(): void
    {
        $capacity = new CapacityCalculator(80);

        $this->assertSame(64.0, $capacity->occupancyPercent(320, 500));
        $this->assertSame(63.1, $capacity->occupancyPercent(1356, 2150, 1));
        $this->assertSame(180, $capacity->freeSpaces(320, 500));
        $this->assertSame(0, $capacity->freeSpaces(510, 500));
        $this->assertSame('Active', $capacity->displayStatus(CenterOperatingStatus::Active, 320, 500));
        $this->assertSame('Near capacity', $capacity->displayStatus(CenterOperatingStatus::Active, 480, 600));
        $this->assertSame('Full', $capacity->displayStatus(CenterOperatingStatus::Active, 500, 500));
        $this->assertSame('Closed', $capacity->displayStatus(CenterOperatingStatus::Closed, 0, 500));
        $this->assertFalse($capacity->isNearCapacity(799, 1000));
    }

    public function test_stock_status_uses_minimum_before_target_ratio(): void
    {
        $status = new StockStatus;

        $this->assertSame('Critical', $status->forQuantity(24, 100, 30));
        $this->assertSame('Low', $status->forQuantity(148, 350, 30));
        $this->assertSame('Healthy', $status->forQuantity(286, 400, 30));
    }
}
