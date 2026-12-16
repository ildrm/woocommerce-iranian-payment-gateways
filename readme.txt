=== Iran Payment Gateways for WooCommerce ===
Tags: woocommerce, payment gateways, iran, persian
Requires at least: 6.7
Requires PHP: 8.2
Tested up to: 7.2
Stable tag: 0.3.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Independent settings for 42 payment providers and optional Sandbox checkout on isolated HTTPS stores. Live payments are disabled.

== Description ==

Review provider readiness and customize titles, descriptions and logos. ZarinPal, AqayePardakht and IranDargah offer opt-in Sandbox checkout. Ten more providers have protocol adapters tested with synthetic data. All WooCommerce methods start disabled. The project is independent of the named providers.

== Installation ==

1. Activate WooCommerce 9.0 or above. Upload and activate this ZIP from Plugins → Add New → Upload Plugin.
2. Open WooCommerce → Settings → Payments to review individual methods.
3. For optional Sandbox testing, use a separate HTTPS site with synthetic orders, test inventory, mail and fulfillment disabled. Set WP_ENVIRONMENT_TYPE to local, development or staging. Define IRPG_SANDBOX_SITE_URL as the exact HTTPS WordPress home URL without a trailing slash in wp-config.php.
4. Open a supported gateway, choose Sandbox, check Enable test checkout and save. IranDargah additionally requires an authorized test token via IRPG_IRANDARGAH_SANDBOX_TOKEN. ZarinPal and AqayePardakht use their published test profiles without issuing a merchant key.
5. Use a new Classic or Blocks checkout and open the provider's report in WooCommerce to confirm the result. Orders stay unpaid.

== External services ==

Only an explicitly enabled test checkout initiates a provider request. Initiation sends an amount, HTTPS return URL, test identifier and the provider's test authentication. Verification sends the bound amount and transaction identifier. The hosted page receives normal browser network data. The plugin sends no shopper identity fields. There is no telemetry.

ZarinPal Sandbox https://sandbox.zarinpal.com
Documentation https://www.zarinpal.com/docs/paymentGateway/sandBox
Terms https://www.zarinpal.com/terms
Privacy https://www.zarinpal.com/policy

AqayePardakht test PIN and hosted test path https://panel.aqayepardakht.ir
Documentation https://aqayepardakht.ir/api/

IranDargah Sandbox https://sandbox.irandargah.com
Documentation https://docs.irandargah.com/

Other provider links open only when followed. Other provider adapters do not run during checkout. They require separate merchant validation.

== Frequently Asked Questions ==

= Can shoppers pay for real orders? =
Live payments are disabled. The Sandbox confirms simulated payments and keeps the WooCommerce orders unpaid. Ordinary order-pay links are excluded.

= What happens on uninstall? =
The plugin retains settings, per-site test attempts and test order metadata. It never deletes orders. The test table stores IDs, timestamps, state, amounts, test UUIDs and hashes. An IranDargah attempt stores a keyed credential fingerprint without the token.

== Upgrade Notice ==

= 0.3.0 =
The per-site test ledger can migrate when an administrator enables Sandbox. Existing ZarinPal test attempts remain readable. Preserve the test site URL and WordPress salts while outstanding callbacks are pending.

== Changelog ==

= 0.3.0 =
* Added Sandbox checkout for AqayePardakht and IranDargah.
* Added protocol implementations for Damavand, IDPay, Mellat, NextPay, PanaPal, Pasargad, PayPing, TabaPay, Toman and Zibal.
* Added provider-scoped test references and kept test transactions out of paid order status.

= 0.2.0 =
* Added isolated Classic and Blocks test checkout, server verification, a test report and duplicate protection for ZarinPal.
* Improved media validation and Persian translations.

= 0.1.0 =
* Added the Persian and English catalog, logo controls and protocol fixtures for ZarinPal and IranDargah.
