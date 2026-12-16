# Architecture

The release entry point boots after WordPress loads plugins. The provider registry reads a generated catalog derived from the evidence matrix. WooCommerce receives one gateway instance and one default-disabled Blocks integration per registered ID. Each gateway stores plain-text appearance overrides via the native Settings API and resolves a validated local raster image. Per-site options preserve settings across deactivate, reactivate and uninstall.

```mermaid
flowchart LR
  Matrix[Evidence matrix] --> Catalog[Generated catalog]
  Catalog --> Registry[Provider registry]
  Registry --> Settings[Independent WooCommerce settings]
  Registry --> Blocks[Blocks registrations]
  Settings --> Options[Per-site appearance options]
  Settings --> Guard[Production blocked]
  Fixtures --> Protocol[ZarinPal and IranDargah protocol adapters]
  Protocol --> Money[Exact integer rials]
  Protocol --> Transport[Bounded HTTPS interface]
```

ZarinPal, AqayePardakht and IranDargah Sandbox share a checkout service. A provider-specific profile owns endpoints, callback format and credentials. The isolated HTTPS site, per-site setting and new order marker are required. Classic and Blocks use the same process_payment method. An order ID serves as the single-attempt primary key for disposable tests. The ledger stores the site digest, provider, test environment, API version, random test UUID, amount, currency, timestamps, state and provider-scoped reference digests. Token-based attempts also store a keyed credential fingerprint. WooCommerce CRUD stores the test marker and result. There is no live claim table or recovery worker.

A duplicate request is denied. Duplicate verified callbacks return the existing generic outcome. A NOK hint leaves the attempt awaiting return. A timeout or conflict needs review. A terminated process can leave requesting or verifying indefinitely. No retry or fulfillment is performed. The read-only test report uses UTC and never shows the UUID or references.

The following sequence describes the current test path.

```mermaid
sequenceDiagram
  participant WC as WooCommerce
  participant A as Attempt store
  participant PSP as Provider
  WC->>A: Atomically claim an attempt with amount and test UUID
  A->>PSP: Request payment
  PSP-->>A: Provider reference
  A-->>WC: Validated hosted redirect
  PSP-->>A: Browser return hint
  A->>PSP: Verify the bound reference and exact amount
  PSP-->>A: Confirmation or unknown outcome
  A->>A: Reserve receipt and claim order
  A-->>WC: Record test result only and keep order unpaid
```

```mermaid
stateDiagram-v2
  [*] --> Requesting
  Requesting --> RedirectReady: Reference persisted
  Requesting --> PendingReview: Ambiguous result
  RedirectReady --> Verifying
  Verifying --> PendingReview: Unknown result or mismatch
  Verifying --> TestVerified: Unique receipt and unchanged order
```

```mermaid
stateDiagram-v2
  %% Future design only. Refunds are unavailable.
  [*] --> RefundReserved
  RefundReserved --> RefundConfirmationPending
  RefundConfirmationPending --> OperatorReview: Ambiguous result
  OperatorReview --> RefundConfirmationPending: Reconcile stable refund ID
  RefundConfirmationPending --> Refunded: Provider confirms
  RefundConfirmationPending --> RefundFailed: Provider confirms failure
```
