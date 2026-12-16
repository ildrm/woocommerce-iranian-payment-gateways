// Opt-in only. Intercept the reserved example.com origin and route it to a disposable WP fixture.
import { hostedNavigation } from './sandbox-navigation.mjs';
import { chromium } from 'playwright';
import assert from 'node:assert/strict';

const site = 'https://example.com';
const profiles = {
    zarinpal: {
        host: 'https://sandbox.zarinpal.com',
        route: /^\/pg\/StartPay\/S[A-Za-z0-9]{35}$/,
        optIn: 'IRPG_SANDBOX_ZARINPAL',
        report: 'irpg-sandbox',
        pay: (page) => page.getByRole('button', { name: 'پرداخت', exact: true })
    },
    aqayepardakht: {
        host: 'https://panel.aqayepardakht.ir',
        route: /^\/startpay\/sandbox\/[A-Za-z0-9_-]+$/,
        optIn: 'IRPG_SANDBOX_AQAYEPARDAKHT',
        report: 'irpg-aqayepardakht-sandbox',
        pay: (page) => page.locator('#btn-success')
    }
};
const name = process.argv[3] || 'zarinpal';
const profile = Object.hasOwn(profiles, name) ? profiles[name] : null;
const id = 'irpg_' + name;
const password = process.env.IRPG_BROWSER_ADMIN_PASSWORD;
const mode = process.argv[2];
if (!password || !profile || process.env[profile.optIn] !== '1' || !['setup', 'classic', 'blocks', 'report', 'disable'].includes(mode)) {
    throw new Error('See docs/DEVELOPER_GUIDE.md for isolated Sandbox prerequisites.');
}

const browser = await chromium.launch({ args: ['--host-resolver-rules=MAP example.com ~NOTFOUND'], channel: process.env.IRPG_BROWSER_CHANNEL || 'chrome' });
let page;
try {
    page = await browser.newPage({ serviceWorkers: 'block' });
    let callback;
    page.setDefaultTimeout(12000);
    page.on('pageerror', e => console.error('Browser error:', e.message.slice(0, 100)));
    await page.route('**/*', async route => {
        const url = new URL(route.request().url());
        if (url.origin === site) {
            const response = await route.fetch({
                url: 'http://127.0.0.1:8392' + url.pathname + url.search,
                headers: await route.request().allHeaders(), maxRedirects: 0
            }).catch(() => { throw new Error('Loopback request failed. Check the disposable WordPress server.'); });
            if (url.searchParams.get('wc-api') === id) {
                callback = { url: url.href, body: route.request().postData() };
                assert.equal(response.status(), 303);
                const clean = new URL(response.headers().location);
                assert.equal(clean.origin, site);
                assert.equal(clean.searchParams.get('wc-api'), 'irpg_sandbox_result');
                assert.ok(!clean.searchParams.has('Authority'));
                if (!clean.searchParams.has('test')) {
                    console.log('Unconfirmed callback', route.request().method(),
                        [...url.searchParams.keys(), ...new URLSearchParams(callback.body || '').keys()].filter(k => /^[a-z_-]{1,24}$/i.test(k)));
                }
                return route.fulfill({ status: 200, contentType: 'text/html',
                    body: '<meta http-equiv="refresh" content="0;url=' + clean.href.replaceAll('&', '&amp;').replaceAll('"', '&quot;') + '">' });
            }
            if (route.request().isNavigationRequest() && [301, 302, 303].includes(response.status())) {
                const target = new URL(response.headers().location, url);
                assert.equal(target.origin, site);
                assert.ok(!target.username && !target.password);
                // Keep WordPress session cookies and start a fresh routed navigation.
                return route.fulfill({ response, status: 200, contentType: 'text/html',
                    body: '<meta http-equiv="refresh" content="0;url=' + target.href.replaceAll('&', '&amp;').replaceAll('"', '&quot;') + '">' });
            }
            return route.fulfill({ response });
        }
        if (url.origin === profile.host && ['classic', 'blocks'].includes(mode)) {
            if (route.request().isNavigationRequest() && name === 'aqayepardakht'
                && !profile.route.test(url.pathname) && url.pathname !== '/callback/sandbox') {
                return route.abort();
            }
            return hostedNavigation(route, profile.host, site);
        }
        return route.abort();
    });
    if (['setup', 'disable', 'report'].includes(mode)) {
        await page.goto(site + '/wp-login.php');
        await page.locator('#loginform').evaluate((form, secret) => {
            form.elements.namedItem('log').value = 'irpg-admin';
            form.elements.namedItem('pwd').value = secret;
            form.submit();
        }, password);
        await page.waitForURL(/wp-admin/, { waitUntil: 'domcontentloaded', timeout: 20000 });
        if (mode === 'report') {
            await page.goto(site + '/wp-admin/admin.php?page=' + profile.report);
            assert.ok(await page.locator('tbody td').getByText('Verified test', { exact: true }).count() > 0);
            console.log('PASS verified test visible in WooCommerce report');
        } else {
            await page.goto(site + '/wp-admin/admin.php?page=wc-settings&tab=checkout&section=' + id);
            const enabled = page.locator('#woocommerce_' + id + '_enabled');
            await page.locator('#woocommerce_' + id + '_environment').selectOption(mode === 'setup' ? 'sandbox' : 'production');
            await enabled.setChecked(mode === 'setup');
            await page.getByLabel('Checkout title').fill(mode === 'setup' ? 'Demo' : '');
            await page.getByLabel('Checkout description').fill(mode === 'setup' ? 'Synthetic payment' : '');
            await page.getByRole('button', { name: 'Save changes' }).click();
            await page.waitForLoadState('domcontentloaded');
            assert.equal(await enabled.isChecked(), mode === 'setup');
            console.log('PASS native settings', mode);
        }
    } else {
        const blocks = mode === 'blocks';
        await page.goto(site + '/?add-to-cart=' + process.env.IRPG_BROWSER_PRODUCT);
        await page.goto(site + '/?page_id=' + (blocks ? process.env.IRPG_BROWSER_BLOCK : process.env.IRPG_BROWSER_CLASSIC));
        await page.getByText('[Sandbox] Demo', { exact: false }).first().click();
        await page.getByText('Synthetic payment', { exact: false }).first().waitFor();
        console.log('PASS', mode, 'Sandbox label and description');
        const fields = blocks ? {
            email: 'fixture@example.test', 'billing-first_name': 'Test', 'billing-last_name': 'Fixture',
            'billing-address_1': '123 Test St', 'billing-city': 'Tehran', 'billing-postcode': '1234567890', 'billing-phone': '09120000000'
        } : {
            billing_email: 'fixture@example.test', billing_first_name: 'Test', billing_last_name: 'Fixture',
            billing_address_1: '123 Test St', billing_city: 'Tehran', billing_postcode: '1234567890', billing_phone: '09120000000'
        };
        for (const [id, value] of Object.entries(fields)) {
            const input = page.locator('#' + id);
            if (await input.isVisible()) await input.fill(value);
        }
        const state = page.locator(blocks ? '#billing-state' : '#billing_state');
        if (await state.locator('option[value="THR"]').count()) await state.selectOption('THR');
        await page.locator(blocks ? '.wc-block-components-checkout-place-order-button' : '#place_order').click();
        try {
            await page.waitForURL(url => url.origin === profile.host && profile.route.test(url.pathname), { waitUntil: 'domcontentloaded', timeout: 24000 });
        } catch {
            console.log((await page.locator('.woocommerce-error, .wc-block-components-notice-banner, .wc-block-components-validation-error').allTextContents()).join(' ').slice(0, 350));
            throw new Error('Sandbox handoff missing.');
        }
        console.log('PASS', mode, 'WooCommerce redirected to official Sandbox');
        await profile.pay(page).click();
        await page.waitForURL(url => url.origin === site && url.searchParams.get('wc-api') === 'irpg_sandbox_result');
        if (!(await page.getByText('Sandbox verified.', { exact: false }).count())) {
            console.log('Return title:', (await page.title()).slice(0, 60), 'unconfirmed:', await page.getByText('Sandbox result unconfirmed.', { exact: false }).count());
            throw new Error('Verification did not complete');
        }
        console.log('PASS', mode, 'WooCommerce callback and server verification');
        if (callback.body) {
            await page.evaluate(({ url, body }) => {
                const form = document.createElement('form');
                form.action = url;
                form.method = 'POST';
                for (const [name, value] of new URLSearchParams(body)) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = name;
                    input.value = value;
                    form.appendChild(input);
                }
                document.body.appendChild(form);
                form.submit();
            }, callback);
        } else {
            await page.goto(callback.url);
        }
        await page.waitForURL(url => url.origin === site && url.searchParams.get('wc-api') === 'irpg_sandbox_result');
        await page.getByText('Sandbox verified.', { exact: false }).waitFor();
        console.log('PASS', mode, 'repeat callback');
    }
} finally {
    await page?.unrouteAll({ behavior: 'wait' });
    await browser.close();
}
