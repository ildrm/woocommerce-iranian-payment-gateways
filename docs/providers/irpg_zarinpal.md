# ZarinPal v4

The public v4 guides were reviewed on 16 December 2026. Merchants obtain the gateway identifier through ZarinPal and register the checkout return domain with the provider. The contract code accepts a UUID-shaped merchant identifier and passes amounts as integer rials. It omits optional phone, email, card hints, and order labels. [Documentation](https://www.zarinpal.com/docs/paymentGateway/) · [Merchant guide](https://www.zarinpal.com/docs/paymentGateway/connectToGateway)

| Operation | Production contract and implemented behavior |
| --- | --- |
| Initiate | POST JSON to `https://payment.zarinpal.com/pg/v4/payment/request.json` with `merchant_id`, integer `amount`, `currency=IRR`, `description`, HTTPS `callback_url`. HTTP 200 and numeric code 100 require a 36-character Authority beginning with A. |
| Redirect | Build the GET URL from `https://payment.zarinpal.com/pg/StartPay/` and the validated Authority. |
| Browser callback | GET with case-sensitive `Authority` and `Status`. Accept the documented OK and NOK hints and reject duplicate fields and PHP-style array syntax. The parser cannot grant payment or order access. |
| Verify | POST the original `merchant_id`, IRR amount, and bound Authority to `/pg/v4/payment/verify.json`. HTTP 200 with numeric code 100 or 101 requires a positive decimal `ref_id`. Code 101 denotes earlier provider verification and still requires the bound receipt. A returned amount, when provided, must match. |
| Settlement | No separate merchant settlement call is present in the ordinary documented v4 purchase flow. Bank payout remains separate. |
| Inquiry and reversal | Provider documentation describes separate methods. This release has no adapter for them and no native refund support. |

All other verification responses produce an unconfirmed outcome. The adapter exposes only the typed diagnostic code and never forwards raw provider text, card data, or response payloads. The provider documents credential and domain failures in the -10 to -19 range, request failures such as -40/-41, and verification failures such as -50. These all remain unconfirmed in this release. [Provider error list](https://www.zarinpal.com/docs/paymentGateway/errorList) · [Currency contract](https://www.zarinpal.com/docs/paymentGateway/moreFeatures/currency)

The official test profile uses `sandbox.zarinpal.com`, the same documented paths, an arbitrary test UUID, and an Authority that begins with S. Local fixtures assert this isolation. On 16 December 2026 the independent harness initiated a payment, opened the official hosted simulation, intercepted the expected callback locally, and verified the original amount successfully. [Official Sandbox](https://www.zarinpal.com/docs/paymentGateway/sandBox)

WooCommerce returns to `https://example.com/?wc-api=irpg_zarinpal` on the isolated site. The plugin binds the returned reference digest to a single test attempt, verifies the original amount, stores the receipt digest, and redirects to a short-lived generic result. The ordinary order stays unpaid. See [setup](../SANDBOX_GUIDE.en.md) and [execution evidence](../TEST_REPORT.md). Production credential storage, financial order completion, reconciliation and live merchant acceptance remain blocked.
