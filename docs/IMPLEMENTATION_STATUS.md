# Implementation status

Release 0.3.0 remains partial. The [provider matrix](PROVIDER_MATRIX.md) records each contract, fixture, checkout mode, production eligibility and next action.

| Coverage | Providers |
| --- | --- |
| Official hosted Sandbox verified in WooCommerce | ZarinPal and AqayePardakht |
| Sandbox connected to WooCommerce and verified with local fixtures | IranDargah, pending an authorized Sandbox token for a hosted run |
| Protocol adapters with synthetic fixtures | Mellat, Pasargad, Damavand, Zibal, PayPing, NextPay, IDPay, PanaPal, TabaPay and Toman |
| Registered settings without protocol adapters | 29 |
| Additional candidates lacking an independent ordinary IPG contract | 5 |
| Live payments and merchant acceptance | 0 |

All 38 baseline providers and four additional candidates have independent settings pages. Payment adapters only implement the specific operations in their provider notes. The releases preserve saved title, description, logo and test history.

Operational release requires verified current contracts, scoped merchant credentials, durable live order completion and recovery, provider-specific settlement and refunds where supported, and authorization for acceptance tests. The two historical profiles need current documents and terminal verification. Provider-specific contract and entitlement gaps are listed in the matrix.
