# Test report for 0.3.0

Executed 16 December 2026 on macOS with PHP 8.5.8, local MariaDB over a Unix socket, WP-CLI 2.12.0 and headless Chrome. Both disposable sites were installed from the release ZIP. The hosted runs used synthetic customers, inventory and test authentication. No real payment operation or refund ran.

| WordPress | WooCommerce | Order storage | Browser |
| --- | --- | --- | --- |
| 6.7.5 | 9.0.2 | HPOS on and off, sync disabled | No hosted browser run |
| 7.2 | 11.3.2 | HPOS on and off, sync disabled | Official ZarinPal and AqayePardakht Sandbox in Classic and Checkout Blocks |

| Command or suite | Result |
| --- | --- |
| `composer test` | 77 passed, 291 assertions, zero failed or skipped. Tests cover amount conversion, provider contracts and exact receipt and environment binding. |
| `composer lint`, `composer wpcs`, `composer analyse`, `npm run lint` | Passed syntax, selected WordPress security and i18n sniffs, PHPStan level 4 and ESLint. |
| `bash tools/smoke-zip.sh` | On each stack, 33 catalog/configuration checks, 86 ZarinPal checks and 90 IranDargah checks passed. The two missing-dependency checks bring the local total to 420. |
| `bash tools/test-race.sh` | Passed on both stacks. Two processes competed for initiation and verification using one order. One process won each transition. |
| `tools/wc-sandbox.mjs` with `IRPG_SANDBOX_ZARINPAL=1` | Setup, Classic, Blocks, report and disable passed. The hosted Sandbox verified both transactions. Repeated callbacks were idempotent. |
| `tools/wc-sandbox.mjs` with `IRPG_SANDBOX_AQAYEPARDAKHT=1` and provider `aqayepardakht` | Setup, Classic, Blocks, report and disable passed. The official hosted Sandbox returned POST and the plugin verified the original amounts. Repeated callbacks were idempotent. |
| `npm run test:e2e` | Two passed on the default local store. Verified 42 settings links, appearance save and restore, and checkout exclusion at 320px. |
| `wp plugin check iran-payment-gateways --format=table` | Zero errors and 12 warnings. The ledger uses six direct SQL operations, five of which Plugin Check reports as uncached. The remaining warning concerns the bundled translation path for a privately distributed plugin. |
| `msgfmt --check` | 50 Persian messages compiled. |
| `bash tools/package.sh`, `python3 tools/check_zip.py`, `unzip -tq`, SHA-256 | Passed. All 55 runtime files matched both exact ZIP installations. |

During development, the official AqayePardakht simulator posted a form return despite the request's GET preference. Initial checkout attempts stayed awaiting return. The revised receiver accepts the documented form POST and GET types, and the same hosted flow passed in both checkout types. The local browser harness maps the reserved HTTPS origin to loopback and keeps provider return data out of output. This does not certify DNS, TLS or inbound routing for a third-party merchant deployment.

IranDargah was exercised with a synthetic HTTP transport. A hosted run requires an authorized test token. The other ten protocol adapters have synthetic contract checks. Historical contracts still require confirmation of the current production specification. Real merchant acceptance, provider settlement in a live account, refunds, webhook delivery, PHP 8.2–8.4 runtime and multisite remain untested. No hosted CI run is claimed.
