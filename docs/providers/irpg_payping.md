# PayPing v3

The [official OpenAPI specification](https://statics.payping.ir/openapi.json) defines the v3 payment and verification operations. The [provider's WooCommerce implementation](https://github.com/payping/plugins-woocommerce/blob/master/class-wc-gateway-payping.php) confirms the amount unit is tomans and corroborates the callback fields.

This adapter sends integer tomans and a locally assigned client reference. It constructs the documented hosted payment start URL from the returned code. Form POST callbacks supply a status and JSON details. Only matching codes, client references and amounts can trigger authenticated verification. The verify receipt must also match the provider payment reference. Processing, duplicate and ambiguous responses require review. The adapter exposes no card information.

The protocol works against synthetic fixtures. Live merchant acceptance, durable recovery and WooCommerce payment completion remain pending.
