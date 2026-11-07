<?php

declare(strict_types=1);

namespace App\Services;

class StockStatus
{
    public function label(int $quantity, int $target, int $minimum): string
    {
        return $this->forQuantity($quantity, $target, $minimum);
    }

    public function forQuantity(int $quantity, int $target, int $minimum): string
    {
        if ($quantity < $minimum) {
            return 'Critical';
        }
        if ($target > 0 && $quantity * 2 < $target) {
            return 'Low';
        }

        return 'Healthy';
    }
}
