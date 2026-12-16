# Release 0.3.0

Classification **partial**. The ZIP provides independent settings for 42 gateways. Three providers have isolated Sandbox checkout paths. Every live payment method is disabled.

| Measure | Count |
| --- | --- |
| Baseline reviewed and registered | 38 of 38 |
| Additional candidates reviewed, registered | 9, 4 |
| Registered providers with protocol adapters and synthetic tests | 13 |
| Isolated WooCommerce Sandbox integrations | 3, ZarinPal, AqayePardakht and IranDargah |
| Official hosted Sandbox verified in both checkouts | 2, ZarinPal and AqayePardakht |
| Authorized live merchant acceptance | 0 |
| Registered catalog entries without protocol adapters | 29 |
| Candidates excluded while identity or ordinary IPG remains unresolved | 5 |

[Release ZIP](../dist/iran-payment-gateways-0.3.0.zip) · [SHA-256 file](../dist/iran-payment-gateways-0.3.0.zip.sha256) · [Provider-by-provider blockers](PROVIDER_MATRIX.md) · [Tests and compatibility](TEST_REPORT.md) · [راهنمای آزمایش](SANDBOX_GUIDE.fa.md)

The SHA-256 digest is `53517e87c3e9ee1bafe84471c2f67c892ae39990aaaab81856cd266a825f2d64`. The plugin ZIP contains 55 runtime files under one plugin root. Development dependencies, test harnesses and test outputs are excluded.

The test path stores one attempt per isolated order, verifies with the original profile and amount, and writes a test result. The WooCommerce order stays unpaid. The credential fingerprint and provider-scoped reference digests maintain test boundaries. The production integration remains blocked by provider-specific contract gaps, credential lifecycle, financial recovery, order completion, applicable settlement and merchant acceptance. Network activation is unsupported.
