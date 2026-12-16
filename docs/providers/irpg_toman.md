# Toman IPG

[Contract source](https://docs.tomanpay.net/IPG/toman_endpoints/) reviewed on 16 December 2026.

Uses a merchant-provided OAuth bearer with the payment.create and payment.list scopes. Production and staging hosts are separate. Before verification, read the authenticated payment details and compare the UUID, tracker ID and amount. Accept only the verified state with a bank reference. OAuth issuance, inbound callback integration and authorized staging acceptance are pending.

Synthetic contract tests passed. This provider remains a disabled catalog entry in WooCommerce.
