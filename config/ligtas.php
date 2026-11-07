<?php

declare(strict_types=1);

return [
    'timezone' => env('LIGTAS_TIMEZONE', 'Asia/Manila'),
    'demo_now' => env('LIGTAS_DEMO_NOW'),
    'pressure_warning_percent' => (int) env('LIGTAS_PRESSURE_WARNING_PERCENT', 50),
    'pressure_danger_percent' => (int) env('LIGTAS_PRESSURE_DANGER_PERCENT', 95),
    'near_capacity_percent' => (int) env('LIGTAS_NEAR_CAPACITY_PERCENT', 80),
    'page_size' => (int) env('LIGTAS_PAGE_SIZE', 20),
    'admin_idle_minutes' => (int) env('LIGTAS_ADMIN_IDLE_MINUTES', 30),
    'resident_idle_minutes' => (int) env('LIGTAS_RESIDENT_IDLE_MINUTES', 120),
    'admin_absolute_minutes' => (int) env('LIGTAS_ADMIN_ABSOLUTE_MINUTES', 720),
    'resident_absolute_minutes' => (int) env('LIGTAS_RESIDENT_ABSOLUTE_MINUTES', 20160),
    'remember_minutes' => (int) env('LIGTAS_REMEMBER_MINUTES', 20160),
    'require_admin_2fa' => (bool) env('LIGTAS_REQUIRE_ADMIN_2FA', true),
    'admin_email_domains' => explode(',', env('LIGTAS_ADMIN_EMAIL_DOMAINS', 'ligtas.gov')),
    'invitation_hours' => (int) env('LIGTAS_INVITATION_HOURS', 72),
    'terms_version' => env('LIGTAS_TERMS_VERSION', '2026-05'),
    'map_tile_url' => env('MAP_TILE_URL', ''),
    'map_tile_attribution' => env('MAP_TILE_ATTRIBUTION', ''),
];
