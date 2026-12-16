# Isolated Sandbox checkout

Use a disposable HTTPS store with synthetic customers and inventory. Disable mail, shipping, ERP, downloads and other real fulfillment connections. Guest shoppers on this test site can see the method. Keep the site private. Never copy a production database or real credentials into the fixture.

1. In wp-config.php before WordPress loads, set the environment and bind the exact home URL without a trailing slash. Replace the example and avoid duplicate constants. Supported environment names are local, development and staging.

```php
define('WP_ENVIRONMENT_TYPE', 'staging');
define('IRPG_SANDBOX_SITE_URL', 'https://staging.example.com');
```

2. Under **WooCommerce → Settings → Payments → ZarinPal**, select **Sandbox** for **Payment environment**, check **Enable test checkout** and save. This provisions the per-site test ledger. Each request uses a new arbitrary test UUID as described in the [official guide](https://www.zarinpal.com/docs/paymentGateway/sandBox).
3. Start a fresh Classic or Blocks checkout, choose **[Sandbox] ZarinPal**, and use the hosted simulation. The return URL is the test site's `/?wc-api=irpg_zarinpal`. Never enter real card data. Order-pay and ordinary existing orders are excluded.
4. Check **WooCommerce → ZarinPal Sandbox** for the test result. Search by order ID or filter by state. The browser message expires after ten minutes. A verified test leaves the WooCommerce order unpaid.
5. A missing return stays awaiting return. A timeout, duplicate receipt or changed order needs review. Interrupted workers may leave requesting or verifying states. Check the report before retiring the site. No automatic retries or manual paid override are available. Create a new disposable order for another test. Disable the gateway first and allow outstanding callbacks before deactivating the plugin or removing the site marker.

All production paths remain blocked pending credential handling, order completion, recovery, contract and merchant acceptance. [IranDargah](https://docs.irandargah.com/) requires an authorized test token and has protocol fixtures only. [ParsPal](https://developer.parspal.com/) links to a Sandbox with an unconfirmed profile. See the [test report](TEST_REPORT.md).
