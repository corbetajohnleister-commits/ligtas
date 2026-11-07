<?php

declare(strict_types=1);

namespace App\Services;

class PhilippineMobile
{
    public function normalize(string $input): ?string
    {
        $digits = preg_replace('/[^0-9]/', '', $input);

        if (preg_match('/^09\d{9}$/', $digits) === 1) {
            $digits = '63'.substr($digits, 1);
        }

        return preg_match('/^639\d{9}$/', $digits) === 1 ? '+'.$digits : null;
    }
}
