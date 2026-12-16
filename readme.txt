=== Iran Payment Gateways for WooCommerce ===
Tags: woocommerce, payment gateways, iran, persian
Requires at least: 6.7
Requires PHP: 8.2
Tested up to: 7.2
Stable tag: 0.2.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Independent settings for 42 payment providers and optional ZarinPal Sandbox checkout on an isolated test store. Live payments are disabled.

== Description ==

Review provider readiness and customize the title, description and logo in WooCommerce. All methods start disabled. Only ZarinPal can be enabled for an isolated test. Production, settlement, inquiry and refunds are unavailable. The project is independent of the named providers.

== Installation ==

1. Activate WooCommerce 9.0 or above. Upload and activate this ZIP from Plugins → Add New → Upload Plugin.
2. Open WooCommerce → Settings → Payments to review individual methods.
3. For optional Sandbox testing, use a separate HTTPS site with synthetic orders, test inventory, mail and fulfillment disabled. Set WP_ENVIRONMENT_TYPE to local, development or staging. Define IRPG_SANDBOX_SITE_URL as the exact HTTPS WordPress home URL without a trailing slash in wp-config.php.
4. Under ZarinPal choose Sandbox, check Enable test checkout and save. Use a new Classic or Blocks checkout. No credentials are required. The order remains unpaid even after successful verification.
5. Inspect WooCommerce → ZarinPal Sandbox for test attempts. Disable the gateway before removing the site marker. Pending attempts need the original marker and active plugin to receive callbacks.

== External services ==

Only an explicitly enabled test checkout initiates a request to https://sandbox.zarinpal.com. The server sends a random test UUID, integer rial amount, currency, generic test description and return URL. The hosted page receives the test reference and normal browser network data. Verification sends the same UUID, amount and reference. No customer fields or merchant credentials are sent by the plugin. Official guide https://www.zarinpal.com/docs/paymentGateway/sandBox
Terms https://www.zarinpal.com/terms
Privacy https://www.zarinpal.com/policy

Other provider links open only when followed. There is no telemetry.

== Frequently Asked Questions ==

= Can shoppers pay for real orders? =
No. The test verifies a simulated transaction and leaves the WooCommerce order unpaid. Ordinary order-pay links are excluded.

= What happens on uninstall? =
The plugin retains settings, per-site test attempts and test order metadata. It never deletes orders. The test table stores order IDs, timestamps, state, amounts, test UUIDs and hashes of references. Restrict access to the disposable site and retire its database after testing.

== Upgrade Notice ==

= 0.2.0 =
Existing titles and logos are preserved. ZarinPal defaults to blocked Production. Testing requires explicit site and administrator opt-in.

== Changelog ==

= 0.2.0 =
* Added isolated Classic and Blocks test checkout, server verification, a test report and duplicate protection for ZarinPal.
* Improved media validation and Persian translations.

= 0.1.0 =
* Added the Persian and English catalog, logo controls and protocol fixtures for ZarinPal and IranDargah.
