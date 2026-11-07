<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\StockStatus;
use PHPUnit\Framework\TestCase;

class StockStatusTest extends TestCase
{
    public function test_reference_thresholds(): void
    {
        $status = new StockStatus;
        $this->assertSame('Critical', $status->label(24, 100, 30));
        $this->assertSame('Low', $status->label(148, 350, 100));
        $this->assertSame('Healthy', $status->label(286, 400, 200));
        $this->assertSame('Healthy', $status->label(412, 500, 150));
        $this->assertSame('Healthy', $status->label(195, 300, 100));
    }
}
