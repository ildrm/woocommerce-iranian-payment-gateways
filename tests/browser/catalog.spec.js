import { test, expect } from '@playwright/test';

const origin = process.env.IRPG_BROWSER_URL || 'http://127.0.0.1:8391';
const credentials = process.env.IRPG_BROWSER_ADMIN_PASSWORD;
const gatewaySettings = '/wp-admin/admin.php?page=wc-settings&tab=checkout&section=irpg_zarinpal';

test.use({
    channel: process.env.IRPG_BROWSER_CHANNEL || 'chrome',
    viewport: { width: 1280, height: 900 }
});

test.beforeEach(async ({ context }) => {
    if (!credentials || !/^https?:\/\/(?:127\.0\.0\.1|localhost)(?::[0-9]+)?$/.test(origin)) {
        throw new Error('Provide disposable local WordPress credentials and a loopback origin.');
    }
    await context.route('**/*', (route) => new URL(route.request().url()).origin === origin ? route.continue() : route.abort());
});

test('native catalog and gateway appearance form work independently', async ({ page }) => {
    await page.goto(origin + '/wp-login.php');
    const login = page.locator('#loginform');
    await expect(login).toBeVisible();
    await login.evaluate((form, password) => {
        form.elements.namedItem('log').value = 'irpg-admin';
        form.elements.namedItem('pwd').value = password;
    }, credentials);
    await page.locator('#wp-submit').click();
    await expect(page).toHaveURL(/wp-admin/);

    await page.goto(origin + '/wp-admin/admin.php?page=wc-settings&tab=checkout');
    const methods = page.locator('a[href*="section=irpg_"]');
    await expect(methods).toHaveCount(42);
    const zarinpalSettings = page.locator('a[href*="section=irpg_zarinpal"]');
    await expect(zarinpalSettings).toBeVisible();
    const destination = new URL(await zarinpalSettings.getAttribute('href'), origin);
    expect(destination.origin + destination.pathname + destination.search.replace(/&from=[^&]+/, '')).toBe(origin + gatewaySettings);
    await page.goto(destination.href);
    await expect(page.getByText('Unavailable for payments')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Choose image' })).toBeVisible();
    await page.getByRole('button', { name: 'Choose image' }).click();
    await expect(page.locator('.media-modal')).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(page.locator('.media-modal')).toBeHidden();

    const title = page.getByLabel('Checkout title');
    await title.fill('IRPG browser fixture');
    await page.getByRole('button', { name: 'Save changes' }).click();
    await expect(title).toHaveValue('IRPG browser fixture');
    await page.getByLabel('Restore the default title, description, and logo when saving.').check();
    await page.getByRole('button', { name: 'Save changes' }).click();
    await expect(title).toHaveValue('');
});

test('blocked methods are absent from classic and block checkout', async ({ page }) => {
    await page.setViewportSize({ width: 320, height: 800 });
    await page.goto(origin + '/?add-to-cart=' + process.env.IRPG_BROWSER_PRODUCT);
    for (const id of [process.env.IRPG_BROWSER_CLASSIC, process.env.IRPG_BROWSER_BLOCK]) {
        await page.goto(origin + '/?page_id=' + id);
        await expect(page.locator('form.checkout, .wc-block-checkout').first()).toBeVisible();
        await expect(page.getByText('Local fixture transfer', { exact: true }).first()).toBeVisible();
        await expect(page.getByText('ZarinPal', { exact: true })).toHaveCount(0);
        await expect(page.locator('input[value^="irpg_"]')).toHaveCount(0);
    }
});
