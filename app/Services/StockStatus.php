<?php

declare(strict_types=1);

namespace App\Services;

class StockStatus
{
    public function forQuantity(int $quantity, int $target, int $minimum): string
    {
        if ($quantity < $minimum) {
            return 'Critical';
        }

        if ($quantity < $target * 0.5) {
            return 'Low';
        }

        return 'Healthy';
    }
}
