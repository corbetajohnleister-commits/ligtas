import { test, expect } from '@playwright/test';

const accounts = [
    { role: 'resident', email: 'demo.resident@ligtas.test', password: process.env.LIGTAS_DEMO_RESIDENT_PASSWORD, home: '/resident/home', links: 5 },
    { role: 'barangay', email: 'demo.barangay@ligtas.gov', password: process.env.LIGTAS_DEMO_BARANGAY_PASSWORD, home: '/barangay/dashboard', links: 7 },
    { role: 'municipal', email: 'demo.municipal@ligtas.gov', password: process.env.LIGTAS_DEMO_MUNICIPAL_PASSWORD, home: '/municipal/dashboard', links: 7 },
];

for (const account of accounts) {
    test(`${account.role} can open every sidebar section`, async ({ page }) => {
        test.skip(!account.password, 'Set local demo password environment variables to run authenticated browser checks.');

        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        await page.goto(`/login?role=${account.role}`);
        await page.locator('#email').fill(account.email);
        await page.locator('#password').fill(account.password);
        await page.getByRole('button', { name: 'Sign in' }).click();
        await expect(page).toHaveURL(new RegExp(`${account.home}$`));

        const nav = page.locator('.app-sidebar nav a.sidebar-link');
        await expect(nav).toHaveCount(account.links);
        const destinations = await nav.evaluateAll(links => links.map(link => link.href));
        for (const destination of destinations) {
            await page.goto(destination);
            await expect(page.locator('main h1').first()).toBeVisible();
            await expect(page.locator('.app-sidebar nav a[aria-current="page"]')).toHaveCount(1);
            await expect(page).not.toHaveURL(/\/login(?:\?|$)/);
        }
        await page.setViewportSize({ width: 390, height: 844 });
        await page.getByRole('button', { name: 'Menu', exact: true }).click();
        await expect(nav.last()).toBeVisible();
        await nav.last().click();
        await expect(page).toHaveURL(destinations.at(-1));
        expect(errors).toEqual([]);
    });
}
