# Product requirements

Merchants use one native WooCommerce entry for each provider. Administrators own onboarding, appearance and enablement. Shoppers use Classic, Checkout Blocks or order-pay and enter financial data only on a verified hosted PSP destination. Operators need auditable receipts, clear pending statuses, and provider-aware recovery. Maintainers need versioned protocol fixtures for every payment-capable contract.

| Audience | Acceptance requirement | 0.3.0 outcome |
| --- | --- | --- |
| Merchant | Install one ZIP, inspect each baseline provider, customize gateway title, description and logo | Catalog and appearance |
| Shopper | Safe checkout handoff, authenticated server verification and definitive order completion | Three Sandbox providers in both checkouts. Financial checkout and order-pay blocked |
| Operator | Separate test/production records, audit, reconciliation, refunds and safe reporting | Filtered test report only |
| Maintainer | Inspect evidence, run fixtures and build a reproducible ZIP | 47 evidence rows and 13 provider protocol adapters |

The financial launch gate requires a documented contract and entitlement, exact server-side money and order binding, durable atomic claims, credential versioning, required settlement, recoverability and checkout acceptance in both storage modes. Terminal credentials, hosted page behavior or advertised brand identity alone do not satisfy the gate. Clicked documentation is the only external activity in the shipped catalog UI. Design baseline is PHP 8.2, WordPress 6.7 and WooCommerce 9.0. Tested versions are recorded separately.

Out-of-scope catalog research includes credit, wallets, tokenized renewals, cryptocurrency, raw card entry and payout systems.
