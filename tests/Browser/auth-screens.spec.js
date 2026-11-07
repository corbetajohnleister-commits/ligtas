import { test, expect } from '@playwright/test';

test('login tabs and password toggle work', async ({ page }) => {
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('console', message => {
        if (message.type() === 'error') errors.push(message.text());
    });

    await page.setViewportSize({ width: 1440, height: 1008 });
    await page.goto('/');
    await expect(page).toHaveURL(/\/login$/);
    await expect(page.getByRole('heading', { name: 'Welcome back' })).toBeVisible();
    await expect(page.locator('input[name="portal"]')).toHaveValue('resident');
    await page.screenshot({ path: 'test-results/login-resident.png' });

    await page.getByRole('link', { name: 'Barangay Admin' }).click();
    await expect(page.locator('input[name="portal"]')).toHaveValue('barangay');
    await expect(page.getByText('Residents need an account before signing in')).toBeHidden();
    await page.locator('#password').fill('ExampleSecret');
    await expect(page.locator('#password')).toHaveAttribute('type', 'password');
    await page.getByRole('button', { name: 'Show password' }).click();
    await expect(page.locator('#password')).toHaveAttribute('type', 'text');
    expect(errors).toEqual([]);
});

test('registration shows municipality, barangay and consent links', async ({ page }) => {
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('console', message => {
        if (message.type() === 'error') errors.push(message.text());
    });

    await page.setViewportSize({ width: 1440, height: 1008 });
    await page.goto('/register');
    await expect(page.getByRole('heading', { name: 'Create your account' })).toBeVisible();
    await expect(page.locator('#municipality_id')).toContainText('Malisbong');
    await expect(page.locator('#barangay_id')).toContainText('Poblacion');
    await page.screenshot({ path: 'test-results/register-resident.png' });
    await page.route('**/municipalities/test-municipality/barangays', route => route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify([{ id: 999, name: 'Test Barangay' }]),
    }));
    await page.locator('#municipality_id').evaluate(select => {
        select.add(new Option('Other Municipality', '999'));
        select.options[select.options.length - 1].dataset.ulid = 'test-municipality';
        select.value = '999';
        select.dispatchEvent(new Event('change', { bubbles: true }));
    });
    await expect(page.locator('#barangay_id')).toHaveValue('999');
    await expect(page.locator('#barangay_id')).not.toContainText('Poblacion');
    await expect(page.getByRole('link', { name: 'Terms of use' })).toHaveAttribute('href', /\/terms$/);
    expect(errors).toEqual([]);
});
