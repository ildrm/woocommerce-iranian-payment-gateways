# IranDargah v2

The public v2 technical contract was reviewed on 16 December 2026. Production base URL is `https://ipg.irandargah.com` and the official dedicated test base URL is `https://sandbox.irandargah.com`. Separate Bearer token prefixes identify each environment. Merchants manage token issuance through the provider portal after onboarding. [Technical contract](https://docs.irandargah.com/) · [Provider portal](https://panel.irandargah.com/)

| Operation | Contract and implemented behavior |
| --- | --- |
| Initiate | POST `/v2/payments`, with Bearer authorization and a caller-supplied stable `Idempotency-Key`. Send an integer IRR amount between 100,000 and 4,000,000,000, the unique `order_id`, and an HTTPS `callback_url`. Optional customer fields are omitted. |
| Redirect | Require a success envelope and matching `authority` and `gateway_url`. The adapter accepts only the selected environment’s documented `/startpay/{authority}` URL. |
| Callback | The provider documents browser return and webhook variants. No public receiver or signature verifier is registered in this release. |
| Verify | POST `/v2/verifications` with Bearer authorization, stored `authority`, and unchanged integer IRR amount. The adapter requires HTTP 200, numeric status 200, success true, an exact echoed authority and amount, and a decimal string receipt. Leading zeroes in provider receipts are retained. |
| Other operations | Status lookups, environment-specific cancellation, and additional production APIs are documented. None is exposed by this release. |

The provider documents a separate Sandbox dashboard and test token. Official payment simulation exists there. Sandbox lacks production webhooks and some retry/status routes. The fixture suite exercises both profiles without credentials. A future return route could be `https://example.com/?wc-api=irpg_irandargah`. The catalog does not register it. The adapter requires a PHP build with 64-bit integers for the documented maximum.

Release blockers include callback/webhook binding, durable provider and order receipt uniqueness, order completion, authorized provider Sandbox execution, and merchant acceptance.
