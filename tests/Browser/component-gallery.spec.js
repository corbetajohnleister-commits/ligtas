import { test, expect } from '@playwright/test';

test('desktop gallery renders and mobile menu opens', async ({ page }) => {
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('console', message => {
        if (message.type() === 'error') errors.push(message.text());
    });

    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/_ui/resident');
    await expect(page).toHaveTitle(/Component gallery/);
    await expect(page.getByRole('heading', { name: 'Component gallery' })).toBeVisible();
    await expect(page.locator('#sidebar')).toBeVisible();
    await page.screenshot({ path: 'test-results/gallery-desktop.png' });

    await page.setViewportSize({ width: 390, height: 844 });
    await page.reload();
    await expect(page.locator('#sidebar')).toBeHidden();
    await page.getByRole('button', { name: 'Menu' }).click();
    await expect(page.locator('#sidebar')).toBeVisible();
    await page.screenshot({ path: 'test-results/gallery-mobile.png' });
    await page.getByRole('button', { name: 'Close menu' }).click();
    await expect(page.locator('#sidebar')).toBeHidden();
    await page.getByRole('button', { name: 'Open modal' }).click();
    await expect(page.getByRole('dialog', { name: 'Modal sample' })).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(page.getByRole('dialog', { name: 'Modal sample' })).toBeHidden();
    await page.getByRole('button', { name: 'Open drawer' }).click();
    await expect(page.getByRole('dialog', { name: 'Drawer sample' })).toBeVisible();
    await page.getByRole('button', { name: 'Close' }).click();
    await expect(page.getByRole('dialog', { name: 'Drawer sample' })).toBeHidden();
    expect(errors).toEqual([]);
});
