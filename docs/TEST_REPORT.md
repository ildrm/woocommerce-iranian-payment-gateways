# Test report for 0.2.0

Executed 16 December 2026 on macOS ARM64 with PHP 8.5.8, MariaDB 13.0.2 over a private Unix socket, WP-CLI 2.12.0, Node 26.12.0, PHPUnit 11.5.58 and Playwright 1.66.0. Both disposable sites were reinstalled from the final ZIP. The hosted Sandbox ran with synthetic identities, products and amounts. No live merchant, charge or refund was involved.

| WordPress | WooCommerce | PHP | Local WP checks | Browser |
| --- | --- | --- | --- | --- |
| 6.7.5 | 9.0.2 | 8.5.8 | 120 passed plus concurrent claims | No hosted browser run |
| 7.2 | 11.3.2 | 8.5.8 | 120 passed plus concurrent claims | Default UI and opt-in official Sandbox |

| Command or suite | Final result |
| --- | --- |
| `composer test` | 42 passed, 109 assertions, zero failed or skipped. Currency, environment isolation, ZarinPal v4 and IranDargah v2 contract fixtures. |
| `composer lint`, `composer wpcs`, `composer analyse`, `npm run lint` | Passed syntax, selected WordPress security and i18n sniffs, PHPStan level 4 and ESLint. |
| `composer audit --locked` and `npm audit` | Earlier checks on the same dependency versions reported no known vulnerabilities. No new dependencies in 0.2.0. |
| `wp eval-file tests/wp-smoke.php` in initial, reactivated and hpos modes | Per site 19 + 7 + 7 passed. Native and Blocks registrations, default unavailability, settings, media, REST guards, no plugin HTTP while rendering and persistence. |
| `wp eval-file tests/wp-sandbox.php` | Per site 43 checks passed with HPOS off and 43 with HPOS on. Synthetic HTTP only. Verified activation guards, fresh orders, public data, amount and profile binding, disabled gateway return, duplicate initiation, repeat callback, duplicate receipt, order change, timeout and no fulfillment. |
| `wp --skip-plugins=woocommerce eval` | One passed per site. Dependency notice and no registered payment gateway filter. This brings both sites to 240 checks. |
| `bash tools/test-race.sh` | Passed on both databases with HPOS on. Two WP-CLI processes competed for one initiation and one verification. Exactly one winner at each transition. No provider traffic. |
| `npm run test:e2e` with headless Chrome | Two passed, zero failed or skipped. All 42 links, media picker, save/reset and exclusion in both checkouts at 320px. |
| `IRPG_SANDBOX_ZARINPAL=1 node tools/wc-sandbox.mjs` with setup, classic, blocks, report and disable | All five steps passed. The installed plugin sent request and verification to the official Sandbox, using the hosted simulation. The return went through WooCommerce to the local result page. Both repeat callbacks passed. Ledger and order metadata showed verified, orders stayed pending. |
| `wp plugin check iran-payment-gateways --format=table` | Plugin Check 2.2.0 reported zero errors and 13 warnings. Six direct database calls and six uncached access notices relate to the custom ledger, where stale results can affect claim decisions. One warning concerns the bundled translation path for a privately distributed plugin. |
| `msgfmt --check` | All 43 Persian UI messages compiled. |
| `bash tools/package.sh`, `python3 tools/check_zip.py`, `unzip -tq`, SHA-256 | Passed. 34 runtime files and no test harness. |

## Test boundaries and earlier failures

During development, the first two hosted returns reached the reserved example domain instead of the local store. These two test attempts stayed awaiting return. The revised browser harness explicitly handles HTTP redirects and blocks browser DNS for that domain. On the final run the browser routed the example HTTPS origin to the local WordPress server. The third-party Sandbox connection used public HTTPS. The local browser fixture emulated the shop HTTPS origin on loopback. A real merchant HTTPS deployment, certificates and inbound routing have not been tested.

The first HPOS change on the used fixture required WooCommerce's own `wp wc hpos sync` for four synthetic orders. The tests then ran with background synchronization disabled. The browser harness now drains pending admin requests before closure. WP-CLI emitted PHP 8.5 deprecations, and blocked WordPress update checks emitted warnings.

Outstanding coverage includes PHP 8.2–8.4 runtime, network activation, wider theme, language, accessibility and performance checks, production order-pay, financial fulfillment, reconciliation after worker failure, provider settlement and refunds. The IranDargah test requires a separate authorized token. ParsPal's profile remains unconfirmed. No live acceptance or hosted CI run is claimed.
