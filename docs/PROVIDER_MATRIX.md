# Provider evidence matrix

Checked 16 December 2026. A first-party site establishes product identity or documents a feature. The Shaparak registry was inaccessible during this review, so current authorizations and merchant entitlement remain unverified.

Fixture tests use synthetic data. Release 0.3.0 blocks live payments for all 42 registered entries.

| ID | Provider | Evidence | Sandbox evidence | Provider code | Release outcome | Blocker |
| --- | --- | --- | --- | --- | --- | --- |
| [irpg_mellat](providers/irpg_mellat.md) | Behpardakht Mellat | official_historical | unknown | Mellat | blocked | Requires current WSDL, authorized terminal and a pinned SOAP transport. |
| [irpg_sadad](providers/irpg_sadad.md) | Sadad BMI | unverified | unknown | catalog or research only | blocked | Current request signing vectors, verify schema and merchant configuration unverified. |
| [irpg_sep](providers/irpg_sep.md) | SEP Saman | unverified | unknown | catalog or research only | blocked | Current payment token and RefNum verification contract unverified. |
| [irpg_pasargad](providers/irpg_pasargad.md) | PEP Pasargad Dorsa | official_current | unknown | Pasargad | blocked | Purchase, verify and confirm are fixture-tested. Terminal-specific callback, referrer and merchant acceptance are pending. |
| [irpg_parsian](providers/irpg_parsian.md) | PEC Parsian | unverified | unknown | catalog or research only | blocked | Current Sale and Confirm SOAP specifications and login requirements unverified. |
| [irpg_sepehr](providers/irpg_sepehr.md) | Sepehr | unverified | unknown | catalog or research only | blocked | Current token and advice specifications unverified. |
| [irpg_pna](providers/irpg_pna.md) | PNA | unverified | unknown | catalog or research only | blocked | Current sale and confirmation contract and PIN requirements unverified. |
| [irpg_irankish](providers/irpg_irankish.md) | Iran Kish | unverified | unknown | catalog or research only | blocked | Current cryptographic specifications, certificate handling and official test vectors unverified. |
| [irpg_fanava](providers/irpg_fanava.md) | Fanava Card | unverified | unknown | catalog or research only | blocked | Current merchant authentication, token and verification specifications unverified. |
| [irpg_omidpay](providers/irpg_omidpay.md) | Omid Payment | unverified | unknown | catalog or research only | blocked | Official gateway authentication, confirmation and amount rules unverified. |
| [irpg_damavand](providers/irpg_damavand.md) | Damavand | official_historical | unknown | Damavand | blocked | Historic v2 request and confirmation are fixture-tested. Current contract, terminal eligibility and POST handoff integration remain pending. |
| [irpg_asanpardakht](providers/irpg_asanpardakht.md) | Asan Pardakht | unverified | unknown | catalog or research only | blocked | Current merchant authentication and payment verification specifications unverified. |
| [irpg_zarinpal](providers/irpg_zarinpal.md) | ZarinPal | official_current | official_supported | ZarinPal | isolated_sandbox_only | Only the isolated Sandbox is available. Production credentials, financial order completion, reconciliation and live acceptance are pending. |
| [irpg_zibal](providers/irpg_zibal.md) | Zibal | official_current | unknown | Zibal | blocked | Provider-published v1 sample and strict receipt fixtures. A current complete response contract and authorized acceptance remain pending. |
| [irpg_vandar](providers/irpg_vandar.md) | Vandar | official_current | unknown | catalog or research only | blocked | The official v4 Postman collection lists request fields. The authoritative verification response and merchant scope still require confirmation. |
| [irpg_jibit](providers/irpg_jibit.md) | Jibit | unverified | unknown | catalog or research only | blocked | Current host, one-off merchant credential scope, initiation and verification unverified. |
| [irpg_payping](providers/irpg_payping.md) | PayPing | official_current | unknown | PayPing | blocked | V3 request, callback parsing and order-bound verification are fixture-tested. Requires authorized merchant acceptance and live order processing. |
| [irpg_nextpay](providers/irpg_nextpay.md) | NextPay | official_current | unknown | NextPay | blocked | Request, return parsing and verification are fixture-tested. WooCommerce completion and merchant acceptance remain pending. |
| [irpg_idpay](providers/irpg_idpay.md) | IDPay | official_historical | official_supported | IDPay | blocked | Official SDK contract fixtures cover the test flag and receipt. Current merchant test profile, callback integration and live acceptance need validation. |
| [irpg_payir](providers/irpg_payir.md) | Pay.ir | unverified | unknown | catalog or research only | blocked | Current transaction initiation, callback and verification specifications unverified. |
| [irpg_aqayepardakht](providers/irpg_aqayepardakht.md) | AqayePardakht | official_current | official_supported | AqayePardakht | isolated_sandbox_only | Isolated official Sandbox. Production completion, reconciliation and merchant acceptance are pending. |
| [irpg_paystar](providers/irpg_paystar.md) | PayStar | unverified | unknown | catalog or research only | blocked | Current signature canonicalization, amount unit and verification binding unverified. |
| [irpg_irandargah](providers/irpg_irandargah.md) | IranDargah | official_current | official_supported | IranDargah | isolated_sandbox_only | WooCommerce Sandbox is fixture-tested and requires an authorized test token. Production acceptance is pending. |
| [irpg_sepal](providers/irpg_sepal.md) | Sepal | unverified | unknown | catalog or research only | blocked | Current credential, request and verification specifications unverified. |
| [irpg_parspal](providers/irpg_parspal.md) | ParsPal | official_current | unknown | catalog or research only | blocked | Official portal describes Sandbox, request, verify and inquiry. Exact hosts and a server-side receipt binding profile remain unconfirmed. |
| [irpg_poolam](providers/irpg_poolam.md) | Poolam | unverified | unknown | catalog or research only | blocked | Current product identity, endpoint ownership and production contract unverified. |
| [irpg_bahamta](providers/irpg_bahamta.md) | Bahamta | unverified | unknown | catalog or research only | blocked | Current version of historical WebPay API and active merchant onboarding unverified. |
| [irpg_payfa](providers/irpg_payfa.md) | PayFa | unverified | unknown | catalog or research only | blocked | Current credential and verify contract unverified. |
| [irpg_sizpay](providers/irpg_sizpay.md) | SizPay | unverified | unknown | catalog or research only | blocked | Current merchant configuration, callback and confirmation contract unverified. |
| [irpg_gooyapay](providers/irpg_gooyapay.md) | GooyaPay | unverified | unknown | catalog or research only | blocked | Current service identity, merchant requirements and verify contract unverified. |
| [irpg_novinopay](providers/irpg_novinopay.md) | NovinoPay | unverified | unknown | catalog or research only | blocked | Current checkout API version and server verification contract unverified. |
| [irpg_panapal](providers/irpg_panapal.md) | PanaPal | official_current | unknown | PanaPal | blocked | The official form API is fixture-tested. Merchant authorization and WooCommerce processing remain pending. |
| [irpg_tabapay](providers/irpg_tabapay.md) | TabaPay | official_current | official_supported | TabaPay | blocked | Documented production and test paths are fixture-tested. An authorized token, webhook handling and WooCommerce processing are pending. |
| [irpg_hoorpay](providers/irpg_hoorpay.md) | HoorPay | unverified | unknown | catalog or research only | blocked | Current one-off IPG contract and merchant onboarding unverified. |
| [irpg_vana](providers/irpg_vana.md) | Vana | unverified | unknown | catalog or research only | blocked | Official one-off IPG identity and current API unverified. |
| [irpg_sunpal](providers/irpg_sunpal.md) | SunPal | unverified | unknown | catalog or research only | blocked | Official gateway identity and a current merchant contract unverified. |
| [irpg_inopal](providers/irpg_inopal.md) | InoPal | unverified | unknown | catalog or research only | blocked | Official gateway identity and a current verify API unverified. |
| [irpg_spay](providers/irpg_spay.md) | SPay | unverified | unknown | catalog or research only | blocked | Official gateway identity and current merchant contract unverified. |
| [irpg_bitpay](providers/irpg_bitpay.md) | BitPay Iran | official_current | unknown | catalog or research only | blocked | The Iranian rial IPG is distinct. Verify API recency and availability for new merchants before implementing. |
| [irpg_rayanpay](providers/irpg_rayanpay.md) | RayanPay | community_only | unknown | catalog or research only | excluded | The historical domain now contains unrelated content. Current ownership, onboarding and API are unverified. |
| [irpg_shepa](providers/irpg_shepa.md) | Shepa | official_current | unknown | catalog or research only | blocked | The provider identifies an independent rial IPG. A verified versioned contract and payment tests are pending. |
| [irpg_sepordeh](providers/irpg_sepordeh.md) | Sepordeh | official_current | unknown | catalog or research only | blocked | The REST guide documents initiation and invoice verification. Confirm the pre-verification authority binding and amount evidence for the selected merchant contract. |
| [irpg_toman](providers/irpg_toman.md) | Toman | official_current | official_supported | Toman | blocked | Create, inquiry and verification are fixture-tested. Authorized OAuth scopes, callback integration and staging acceptance are pending. |
| [irpg_minipay](providers/irpg_minipay.md) | MiniPay | official_current | unknown | catalog or research only | excluded | The first-party product centers on shopping credit and wallet. No ordinary one-off IPG was identified. |
| [irpg_atipay](providers/irpg_atipay.md) | AtiPay | community_only | unknown | catalog or research only | excluded | A payment-link domain is reported. The official portal did not load, and an independent one-off IPG contract is unverified. |
| [irpg_refah](providers/irpg_refah.md) | Refah | community_only | unknown | catalog or research only | excluded | A bank-branded gateway lead exists. No current independent PSP API was established and adding an alias may duplicate another contract. |
| [irpg_daracard](providers/irpg_daracard.md) | DaraCard | official_current | unknown | catalog or research only | excluded | The product page was located. A standalone one-off hosted merchant gateway contract was unverified. |
