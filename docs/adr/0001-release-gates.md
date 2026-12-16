# ADR 0001. Payment enablement follows evidence

Release 0.2.0 retains the disabled gateway class for all providers except the dedicated ZarinPal Sandbox subclass. The subclass requires an explicit server-side URL marker, HTTPS, a non-production environment, a saved mode, enabled flag and a test ledger. A force-enabled WooCommerce option cannot change the evaluated state. Credential settings are omitted while there is no qualified runtime payment path.

Two provider-specific protocol classes implement documented REST messages with synthetic fixtures. A future operational class should depend on explicit provider capabilities and durable application state. Publishing an administrator switch before those capabilities are verified would let local configuration imply financial readiness.

Each supported contract version and credential profile must be snapshotted for an attempt. A later release needs database uniqueness for provider reference and financial receipt across the correct merchant and environment scopes, plus a separate serialized order completion claim. Unknown results must stay pending until authoritative reconciliation. API refunds require a separate atomic reservation and provider confirmation.
