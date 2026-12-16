# AqayePardakht v2

The [official API guide](https://aqayepardakht.ir/api/) documents a shared API host and the literal test PIN `sandbox`. The plugin uses that PIN on opted-in isolated sites. The hosted Sandbox path is `/startpay/sandbox/{transid}`.

The adapter sends exact integer tomans, using the documented range of 1,000 through 400,000,000 tomans. It uses the stored amount and provider transaction ID for server verification. The browser return must match the stored invoice and transaction ID. Verification succeeds only with the documented HTTP status, response status and code. The resulting test record uses the transaction ID. The tracking number from the browser cannot authenticate a receipt.

Classic and Blocks checked out with the official Sandbox on 16 December 2026. The Sandbox returned a form POST despite the requested GET. Both documented return methods are accepted, with duplicate-field detection. Orders stayed unpaid. Real payments, settlement, inquiry and refunds are unavailable. [Setup](../SANDBOX_GUIDE.en.md) · [Test report](../TEST_REPORT.md)
