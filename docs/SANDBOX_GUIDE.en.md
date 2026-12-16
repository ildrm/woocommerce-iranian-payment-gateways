# Isolated Sandbox checkout

Use a separate HTTPS test store with synthetic customers and inventory. Disable mail, shipping, ERP, downloads and other real fulfillment connections. Guest shoppers on this test site can see eligible test methods.

1. In wp-config.php before WordPress loads, bind the exact home URL without a trailing slash. Replace the example and avoid duplicate constants. Supported environment names are local, development and staging.

```php
define('WP_ENVIRONMENT_TYPE', 'staging');
define('IRPG_SANDBOX_SITE_URL', 'https://staging.example.com');
```

2. Open **WooCommerce → Settings → Payments**. Select **Sandbox** and **Enable test checkout** for the provider. ZarinPal generates a UUID and AqayePardakht uses the documented test PIN. For IranDargah, place the authorized Sandbox token from the provider panel in the configuration constant `IRPG_IRANDARGAH_SANDBOX_TOKEN`. Use the test profile for this constant.
3. Start a fresh Classic or Blocks checkout and choose the method labeled **[Sandbox]**. Complete the hosted simulation. The return URL is the test site's `/?wc-api=<gateway_id>`. The ordinary order-pay endpoint is excluded.
4. Review the provider-specific **Sandbox** report in WooCommerce. Search by order ID or filter by state. The browser message expires after ten minutes. Successful test orders remain unpaid.
5. The ledger permits one attempt per test order. A lost return stays awaiting return. A timeout, duplicate receipt or changed order needs review. Create a new disposable order for the next test. Allow outstanding callbacks before deactivating the plugin or removing the site marker. IranDargah credential rotation or a change to WordPress salts prevents verification of prior attempts with the new profile.

[ZarinPal Sandbox](https://www.zarinpal.com/docs/paymentGateway/sandBox) · [AqayePardakht Sandbox](https://aqayepardakht.ir/api/) · [IranDargah Sandbox](https://docs.irandargah.com/) · [Test evidence](TEST_REPORT.md)
