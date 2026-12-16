# Release 0.2.0

Classification **partial**. The ZIP provides native settings for 42 providers and an opt-in ZarinPal Sandbox on explicitly isolated HTTPS sites. Every live payment method is blocked. No tests moved funds.

| Measure | Count |
| --- | --- |
| Baseline reviewed and registered | 38 of 38 |
| Additional candidates reviewed, registered | 9, 4 |
| Registered and blocked for live use | 42 |
| Registered and catalog-only | 41 |
| Excluded additional candidates | 5 |
| Provider adapters tested with synthetic fixtures | 2, ZarinPal v4 and IranDargah v2 |
| Official Sandbox documentation with environment details | 2, ZarinPal and IranDargah |
| Other first-party Sandbox lead | 1, ParsPal portal link only |
| Sandbox tested through Classic and Checkout Blocks | 1, ZarinPal |
| Live merchant acceptance or operational gateways | 0 |

[Release ZIP](../dist/iran-payment-gateways-0.2.0.zip) · [SHA-256 file](../dist/iran-payment-gateways-0.2.0.zip.sha256) · [Provider-by-provider blockers](PROVIDER_MATRIX.md) · [Tests and compatibility](TEST_REPORT.md) · [راهنمای آزمایش](SANDBOX_GUIDE.fa.md)

SHA-256 is `218f4bb360c1f32a7f7da3efdd3568dfb264208226ad198aebd849e187c599a7`. The archive contains 34 explicitly allowed files in a single plugin root. Runtime dependencies are WordPress, WooCommerce and PHP. Developer dependencies, synthetic fixtures, local routers, environment files and private test outputs are excluded.

The test path stores one attempt per isolated order, verifies with the original profile and amount, and writes a test result without marking an order paid. It cannot be switched to financial use. Production release blockers include permanent financial receipt and winning-order claims, protected versioned merchant credentials, recovery, reconciliation, provider-specific settlement, required acceptance tests, and the remaining verified adapters. Network activation is unsupported.
