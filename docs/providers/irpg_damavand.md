# Damavand v2 historic contract

[Contract source](https://github.com/ecdco/docs/blob/master/IPG.md) reviewed on 16 December 2026.

Signs the exact documented fields for PayRequest. Constructs the documented form POST handoff. Compares browser amount, purchase ID and token to the attempt, then sends PayConfirmation and requires the provider to echo the purchase ID. The browser reference is never trusted. Current endpoints and onboarding require confirmation.

Synthetic contract tests passed. This provider remains a disabled catalog entry in WooCommerce.
