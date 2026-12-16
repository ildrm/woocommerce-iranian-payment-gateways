# NextPay nx gateway

[Contract source](https://nextpay.org/nx/docs) reviewed on 16 December 2026.

Creates a form-encoded request in whole tomans, with automatic verification omitted. Checks the original order, amount and UUID against the GET return. The real confirmation body must echo the original order and amount and include the Shaparak reference. The ten-minute provider verification window is documented.

Synthetic contract tests passed. This provider remains a disabled catalog entry in WooCommerce.
