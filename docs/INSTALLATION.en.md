# Installation

1. Use a disposable or staging site with WordPress 6.7+, WooCommerce 9.0+ and PHP 8.2+. Specific tested combinations are in the [test report](TEST_REPORT.md).
2. Activate WooCommerce first. From **Plugins → Add New → Upload Plugin**, select the release ZIP, install it, and activate it.
3. Open **WooCommerce → Settings → Payments**. Open a named provider and check its readiness message.
4. Save appearance changes with an account that can manage WooCommerce. Choose a local image the account may upload or select from the Media Library.
5. For Persian, choose Persian under site language settings. The plugin supports per-provider custom copy independently of the current language.

Every gateway starts disabled. Follow the [ZarinPal Sandbox guide](SANDBOX_GUIDE.en.md) for a disposable HTTPS store. Production is unavailable. Resolve outstanding test callbacks before deactivating. Uninstall preserves settings, test records and orders. Network activation is unsupported.
