import { test, expect } from '@playwright/test';

test('public center finder filters live seeded centers', async ({ page }) => {
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('console', message => {
        if (message.type() === 'error') errors.push(message.text());
    });

    await page.setViewportSize({ width: 1440, height: 1008 });
    await page.goto('/centers');
    await expect(page.getByText('5 centers found')).toBeVisible();
    await expect(page.getByRole('heading', { name: 'Malisbong Central School' })).toBeVisible();
    await page.screenshot({ path: 'test-results/center-finder-public.png' });

    await page.getByLabel('Status').selectOption('near');
    await page.getByRole('button', { name: 'Apply filters' }).click();
    await expect(page.getByText('2 centers found')).toBeVisible();
    await expect(page.getByRole('region', { name: 'Center list' }).getByRole('heading', { name: 'Coastal Elementary School' })).toBeVisible();
    expect(errors).toEqual([]);
});
