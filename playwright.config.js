import { defineConfig } from '@playwright/test';

export default defineConfig({
    testDir: './tests/Browser',
    use: { baseURL: 'http://127.0.0.1:8000', browserName: 'chromium' },
    webServer: {
        command: 'php artisan serve --host=127.0.0.1 --port=8000',
        url: 'http://127.0.0.1:8000/_ui/resident',
        reuseExistingServer: !process.env.CI,
        timeout: 30_000,
    },
});
