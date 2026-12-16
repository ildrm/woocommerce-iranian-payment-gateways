# Development

Use PHP 8.2+, Composer, Node 22+, Python 3, gettext, zip and unzip. Development dependencies are pinned and excluded from the archive.

```sh
composer install --no-scripts --no-plugins
npm ci --ignore-scripts
python3 tools/catalog.py
npm run build
composer lint
composer test
composer analyse
composer wpcs
npm run lint
bash tools/package.sh
```

Use `tools/setup-local.sh` with a disposable MariaDB database if you need to create the fixture site. The CI integration job shows all required environment names and the two WP/WC version pairs. Pull WooCommerce only from its official distribution service.

On an isolated local WordPress site with WooCommerce, create a disposable administrator named `irpg-admin` and set `WP_ENVIRONMENT_TYPE` to `local`. Install the exact ZIP and run `wp eval-file /absolute/path/tests/wp-smoke.php initial` on a fresh install. Deactivate/reactivate, disable order data synchronization, then use `reactivated` with HPOS off and `hpos` with HPOS on. The fixture creates and deletes a real but unpaid WooCommerce order. Run WordPress Plugin Check after installing its official package on the same disposable installation.

For browser testing, set WordPress Home and Site URLs to a local loopback origin. Run `wp eval-file /absolute/path/tests/wp-browser-fixture.php` on that store and export the three identifiers it prints. Launch the site with `php -S 127.0.0.1:8391 -t /path/to/wordpress tools/local-router.php` and run `npm run test:e2e`. Set `IRPG_BROWSER_ADMIN_PASSWORD` locally. The tests use the installed Chrome channel by default.

For a new provider, establish independent identity and the selected version of a public or authorized contract. Document versioned credential schemas, production and test endpoints, request/callback/verify semantics, limits and optional entitlements. Edit the evidence JSON first and regenerate the runtime registry. Keep provider code under `src/Providers` and reproduce contract operations with synthetic fixtures. Installable code uses no Composer or Node runtime dependencies.

Operational integration must introduce a separate gateway path that enforces the application release gate. Bind the environment and credential version before initiation, store exact rials and provider authority in an order attempt, and verify from the stored state. Test fail-closed handling for ambiguity, durable receipt uniqueness and concurrent completion before registering a customer-facing method.

Run the official non-monetary ZarinPal simulation with `IRPG_SANDBOX_ZARINPAL=1 node tools/sandbox-zarinpal.mjs`. The script uses an arbitrary UUID in the published test profile, restricts browser traffic to the Sandbox host, intercepts the example.com callback locally, and keeps payment references out of output.

## WooCommerce Sandbox tests

Run `wp eval-file /absolute/path/tests/wp-sandbox.php` in both order storage modes on an isolated local fixture without the site marker. All HTTP is mocked inside this command. Run `IRPG_WP_PATH=/absolute/path/to/site bash tools/test-race.sh` with the ledger already provisioned. The two workers use only the local database. Use a fresh database for the full installer suite. If switching storage on a previously used fixture, run the matching WooCommerce synchronization command first.

For the opt-in hosted run, use the browser fixture and identifiers described above. Keep `WP_HTTP_BLOCK_EXTERNAL` true. The local PHP development server below emulates the example.com HTTPS origin exclusively for the loopback browser fixture. Never put the test prepend script in a real server configuration. It is excluded from distribution. The browser maps the reserved domain to the fixture and handles provider redirects explicitly.

```sh
export IRPG_SANDBOX_ZARINPAL=1
php -d auto_prepend_file="$PWD/tests/local-sandbox-prepend.php" -S 127.0.0.1:8392 -t "$IRPG_WP_PATH" "$PWD/tools/local-router.php"
```

In a separate shell with the same exported identifiers, disposable password and explicit opt-in, run these steps in order. Only classic and blocks initiate hosted simulations.

```sh
node tools/wc-sandbox.mjs setup
node tools/wc-sandbox.mjs classic
node tools/wc-sandbox.mjs blocks
node tools/wc-sandbox.mjs report
node tools/wc-sandbox.mjs disable
```

Verify that the test orders remain pending with `_irpg_zarinpal_sandbox_result` set to `verified`. Stop the fixture server and retire test data after use. Never put provider references, web server request logs or session data in version control.

For the IranDargah fixtures, use `wp --require=/absolute/path/tests/irandargah-fixture-config.php eval-file /absolute/path/tests/wp-irandargah.php` in both order storage modes. This injects a synthetic test token before WordPress boots. The fixture blocks all provider network calls. Keep the fixture files out of the installation ZIP.

For the official AqayePardakht run, set `IRPG_SANDBOX_AQAYEPARDAKHT=1` on the same loopback server and in the shell that runs Playwright. Pass `aqayepardakht` as the second argument to the five `tools/wc-sandbox.mjs` commands. The harness limits hosted navigation to the test checkout and its simulator form.
