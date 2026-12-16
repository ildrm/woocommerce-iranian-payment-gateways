# IranDargah v2

The [official API reference](https://docs.irandargah.com/) documents separate hosts and test credentials. Only the test host is wired into WooCommerce. Obtain an authorized `idg_test_` token from the provider Sandbox dashboard. Define `IRPG_IRANDARGAH_SANDBOX_TOKEN` in the isolated site's configuration.

The checkout sends a unique order reference and idempotency key with the exact rial amount, `action=GET` and direct verification disabled. The browser hint must match the stored authority and order reference. The test amount range is 100,000–10,000,000 rials. Verification requires an exact echoed authority and amount and a valid reference. The attempt stores a keyed credential fingerprint. Rotation blocks verification of in-flight attempts until the original test token and site salts are restored. The table stores no token.

WooCommerce fixtures exercised Classic and Blocks order creation, hosted redirect construction, callback verification, HPOS on/off and receipt deduplication. Official hosted testing remains pending an authorized Sandbox token. Production, cancellation, refunds and webhook flows remain disabled.
