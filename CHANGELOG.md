# Changelog

## 0.3.0

- Connect AqayePardakht and IranDargah Sandbox to Classic and Checkout Blocks. Require an authorized test token for IranDargah.
- Add contract adapters and fixtures for Damavand, IDPay, Mellat, NextPay, PanaPal, Pasargad, PayPing, TabaPay, Toman and Zibal.
- Scope test records and references to their provider and bind token-based attempts to the original credential fingerprint.
- Handle the form POST returned by the hosted AqayePardakht Sandbox.

## 0.2.0

- Enable optional ZarinPal Sandbox only on explicitly designated HTTPS test sites. Classic and Checkout Blocks share one order and return path.
- Record per-site attempts and unique reference digests before showing the test result. Keep all test orders unpaid.
- Add an administrator report, English and Persian instructions, official hosted checkout tests, and HPOS on/off integration fixtures.
- Tighten attachment visibility, add public checkout appearance data and validate the Blocks bundle in the ZIP.

## 0.1.0

- Register 38 baseline and four additional providers as independent WooCommerce settings entries.
- Save localized checkout appearance and validated local media per provider. Block payment entry points.
- Implement fixture-tested request, redirect and verification code for ZarinPal v4 and IranDargah v2.
- Publish evidence for 47 providers, including five candidate exclusions.
