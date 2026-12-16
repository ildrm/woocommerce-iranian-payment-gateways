import { randomUUID } from 'node:crypto';
import { hostedNavigation } from './sandbox-navigation.mjs';
import { chromium } from 'playwright';

const sandbox = 'https://sandbox.zarinpal.com';
const callback = 'https://example.com/';
const api = sandbox + '/pg/v4/payment';
const amount = 100000;
const merchant = randomUUID();

if (process.env.IRPG_SANDBOX_ZARINPAL !== '1') {
    throw new Error('Set IRPG_SANDBOX_ZARINPAL=1 to run the official non-monetary simulation.');
}

async function post(operation, body) {
    const response = await fetch(api + '/' + operation + '.json', {
        method: 'POST',
        redirect: 'error',
        signal: AbortSignal.timeout(12000),
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        body: JSON.stringify({ merchant_id: merchant, amount, ...body })
    });
    const text = await response.text();
    if (text.length > 32768) {
        throw new Error('Sandbox response exceeded the size limit.');
    }
    const result = JSON.parse(text);
    if (!response.ok || !Array.isArray(result.errors) || result.errors.length || result.data?.code !== 100) {
        throw new Error('Sandbox ' + operation + ' was unconfirmed (HTTP ' + response.status +
            ', code ' + String(result.errors?.code ?? result.data?.code ?? 'missing') + ').');
    }
    return result.data;
}

const request = await post('request', {
    currency: 'IRR', description: 'Isolated protocol test', callback_url: callback
});
if (!/^S[A-Za-z0-9]{35}$/.test(request.authority)) {
    throw new Error('Sandbox returned an unexpected Authority.');
}
console.log('PASS official Sandbox initiation (code 100 and Sandbox Authority format)');
const browser = await chromium.launch({ args: ['--host-resolver-rules=MAP example.com ~NOTFOUND'], channel: process.env.IRPG_BROWSER_CHANNEL || 'chrome' });
try {
    const page = await browser.newPage();
    await page.route('**/*', (route) => {
        const url = new URL(route.request().url());
        if (url.origin === sandbox) {
            return hostedNavigation(route, sandbox, new URL(callback).origin);
        }
        if (url.origin === new URL(callback).origin) {
            return route.fulfill({ status: 200, body: 'Sandbox callback intercepted locally.' });
        }
        return route.abort();
    });
    const landing = await page.goto(sandbox + '/pg/StartPay/' + request.authority, { waitUntil: 'domcontentloaded' });
    if (!landing?.ok()) throw new Error('Official Sandbox hosted handoff failed.');
    console.log('PASS official Sandbox hosted handoff');
    await page.getByRole('button', { name: 'پرداخت', exact: true }).click({ timeout: 8000 });
    await page.waitForURL((url) => url.origin === new URL(callback).origin, { timeout: 12000 });
    const query = new URL(page.url()).searchParams;
    if (query.get('Authority') !== request.authority || query.get('Status') !== 'OK') {
        const keys = [...query.keys()].filter((key) => /^[A-Za-z_]{1,24}$/.test(key));
        throw new Error('Sandbox return did not match the documented callback shape. Query keys: ' + keys.join(', '));
    }
    console.log('PASS official Sandbox returned the original Authority and OK');
    const verified = await post('verify', { authority: request.authority });
    if (!/^[1-9][0-9]{0,24}$/.test(String(verified.ref_id))) {
        throw new Error('Sandbox verification did not provide a valid receipt.');
    }
    console.log('PASS official Sandbox server-side verification with original amount');
} finally {
    await browser.close();
}
