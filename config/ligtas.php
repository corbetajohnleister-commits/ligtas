<?php

declare(strict_types=1);

return [
    'timezone' => env('LIGTAS_TIMEZONE', 'Asia/Manila'),
    'demo_now' => env('LIGTAS_DEMO_NOW'),
    'pressure_warning_percent' => (int) env('LIGTAS_PRESSURE_WARNING_PERCENT', 50),
    'pressure_danger_percent' => (int) env('LIGTAS_PRESSURE_DANGER_PERCENT', 95),
    'near_capacity_percent' => (int) env('LIGTAS_NEAR_CAPACITY_PERCENT', 80),
    'page_size' => (int) env('LIGTAS_PAGE_SIZE', 20),
    'map_tile_url' => env('MAP_TILE_URL', ''),
    'map_tile_attribution' => env('MAP_TILE_ATTRIBUTION', ''),
];
