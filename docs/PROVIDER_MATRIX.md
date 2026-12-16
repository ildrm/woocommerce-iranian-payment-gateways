# Provider evidence matrix

Checked 16 December 2026. A first-party site establishes product identity or documents a feature. The Shaparak registry was inaccessible during this review, so current authorizations and merchant entitlement remain unverified.

Fixture tests use synthetic data. In 0.2.0 all 42 registered entries block live payments. Only ZarinPal permits isolated Sandbox checkout.

| ID | Provider | Evidence | Sandbox evidence | Release outcome | Blocker |
| --- | --- | --- | --- | --- | --- |
| [irpg_mellat](providers/irpg_mellat.md) | Behpardakht Mellat | unverified | unknown | blocked | Current SOAP WSDL, payer reference binding and verify–settle contract unverified. |
| [irpg_sadad](providers/irpg_sadad.md) | Sadad BMI | unverified | unknown | blocked | Current request signing vectors, verify schema and merchant configuration unverified. |
| [irpg_sep](providers/irpg_sep.md) | SEP Saman | unverified | unknown | blocked | Current payment token and RefNum verification contract unverified. |
| [irpg_pasargad](providers/irpg_pasargad.md) | PEP Pasargad Dorsa | official_current | unknown | blocked | Published Dorsa contract. Authentication, verification and confirmation still require implementation and tests. |
| [irpg_parsian](providers/irpg_parsian.md) | PEC Parsian | unverified | unknown | blocked | Current Sale and Confirm SOAP specifications and login requirements unverified. |
| [irpg_sepehr](providers/irpg_sepehr.md) | Sepehr | unverified | unknown | blocked | Current token and advice specifications unverified. |
| [irpg_pna](providers/irpg_pna.md) | PNA | unverified | unknown | blocked | Current sale and confirmation contract and PIN requirements unverified. |
| [irpg_irankish](providers/irpg_irankish.md) | Iran Kish | unverified | unknown | blocked | Current cryptographic specifications, certificate handling and official test vectors unverified. |
| [irpg_fanava](providers/irpg_fanava.md) | Fanava Card | unverified | unknown | blocked | Current merchant authentication, token and verification specifications unverified. |
| [irpg_omidpay](providers/irpg_omidpay.md) | Omid Payment | unverified | unknown | blocked | Official gateway authentication, confirmation and amount rules unverified. |
| [irpg_damavand](providers/irpg_damavand.md) | Damavand | official_historical | unknown | blocked | Published v2.0. Confirm the current endpoints and merchant eligibility before implementing the checksum and settlement flow. |
| [irpg_asanpardakht](providers/irpg_asanpardakht.md) | Asan Pardakht | unverified | unknown | blocked | Current merchant authentication and payment verification specifications unverified. |
| [irpg_zarinpal](providers/irpg_zarinpal.md) | ZarinPal | official_current | official_supported | isolated_sandbox_only | Only the isolated Sandbox is available. Production credentials, financial order completion, reconciliation and live acceptance are pending. |
| [irpg_zibal](providers/irpg_zibal.md) | Zibal | official_current | unknown | blocked | Product site verified. The technical guide was inaccessible, so request, verify and Sandbox requirements remain unverified. |
| [irpg_vandar](providers/irpg_vandar.md) | Vandar | official_current | unknown | blocked | Public IPG operations are documented. Confirm the production profile and receipt binding, then implement and test the adapter. |
| [irpg_jibit](providers/irpg_jibit.md) | Jibit | unverified | unknown | blocked | Current host, one-off merchant credential scope, initiation and verification unverified. |
| [irpg_payping](providers/irpg_payping.md) | PayPing | official_current | unknown | blocked | Verify the supported one-off API version, numeric unit, receipt binding and migration policy. |
| [irpg_nextpay](providers/irpg_nextpay.md) | NextPay | official_current | unknown | blocked | Pin the production specification and verify the amount unit and callback contract. |
| [irpg_idpay](providers/irpg_idpay.md) | IDPay | unverified | unknown | blocked | Current API version, test flag, verify response and production onboarding unverified. |
| [irpg_payir](providers/irpg_payir.md) | Pay.ir | unverified | unknown | blocked | Current transaction initiation, callback and verification specifications unverified. |
| [irpg_aqayepardakht](providers/irpg_aqayepardakht.md) | AqayePardakht | official_current | unknown | blocked | Validate current endpoints, callback binding and Sandbox profile, then implement the adapter. |
| [irpg_paystar](providers/irpg_paystar.md) | PayStar | unverified | unknown | blocked | Current signature canonicalization, amount unit and verification binding unverified. |
| [irpg_irandargah](providers/irpg_irandargah.md) | IranDargah | official_current | official_supported | blocked | Request, redirect and verification are fixture-tested. Callback integration, durable processing and merchant acceptance are pending. |
| [irpg_sepal](providers/irpg_sepal.md) | Sepal | unverified | unknown | blocked | Current credential, request and verification specifications unverified. |
| [irpg_parspal](providers/irpg_parspal.md) | ParsPal | official_current | unknown | blocked | Public payment and Sandbox documentation was found. Response binding, profile verification and implementation are pending. |
| [irpg_poolam](providers/irpg_poolam.md) | Poolam | unverified | unknown | blocked | Current product identity, endpoint ownership and production contract unverified. |
| [irpg_bahamta](providers/irpg_bahamta.md) | Bahamta | unverified | unknown | blocked | Current version of historical WebPay API and active merchant onboarding unverified. |
| [irpg_payfa](providers/irpg_payfa.md) | PayFa | unverified | unknown | blocked | Current credential and verify contract unverified. |
| [irpg_sizpay](providers/irpg_sizpay.md) | SizPay | unverified | unknown | blocked | Current merchant configuration, callback and confirmation contract unverified. |
| [irpg_gooyapay](providers/irpg_gooyapay.md) | GooyaPay | unverified | unknown | blocked | Current service identity, merchant requirements and verify contract unverified. |
| [irpg_novinopay](providers/irpg_novinopay.md) | NovinoPay | unverified | unknown | blocked | Current checkout API version and server verification contract unverified. |
| [irpg_panapal](providers/irpg_panapal.md) | PanaPal | official_current | unknown | blocked | The provider publishes an IPG product and an API documentation link. Contract validation and implementation are pending. |
| [irpg_tabapay](providers/irpg_tabapay.md) | TabaPay | official_current | unknown | blocked | The provider publishes an IPG product and web-service guide. A scoped production contract and implementation are pending. |
| [irpg_hoorpay](providers/irpg_hoorpay.md) | HoorPay | unverified | unknown | blocked | Current one-off IPG contract and merchant onboarding unverified. |
| [irpg_vana](providers/irpg_vana.md) | Vana | unverified | unknown | blocked | Official one-off IPG identity and current API unverified. |
| [irpg_sunpal](providers/irpg_sunpal.md) | SunPal | unverified | unknown | blocked | Official gateway identity and a current merchant contract unverified. |
| [irpg_inopal](providers/irpg_inopal.md) | InoPal | unverified | unknown | blocked | Official gateway identity and a current verify API unverified. |
| [irpg_spay](providers/irpg_spay.md) | SPay | unverified | unknown | blocked | Official gateway identity and current merchant contract unverified. |
| [irpg_bitpay](providers/irpg_bitpay.md) | BitPay Iran | official_current | unknown | blocked | The Iranian rial IPG is distinct. Verify API recency and availability for new merchants before implementing. |
| [irpg_rayanpay](providers/irpg_rayanpay.md) | RayanPay | community_only | unknown | excluded | The historical domain now contains unrelated content. Current ownership, onboarding and API are unverified. |
| [irpg_shepa](providers/irpg_shepa.md) | Shepa | official_current | unknown | blocked | The provider identifies an independent rial IPG. A verified versioned contract and payment tests are pending. |
| [irpg_sepordeh](providers/irpg_sepordeh.md) | Sepordeh | official_current | unknown | blocked | The provider identifies an independent IPG and publishes REST/SOAP links. Verify a selected contract and implement the acceptance flow. |
| [irpg_toman](providers/irpg_toman.md) | Toman | official_current | unknown | blocked | The provider advertises an independent business IPG. A versioned one-off API contract and onboarding requirements are pending. |
| [irpg_minipay](providers/irpg_minipay.md) | MiniPay | official_current | unknown | excluded | The first-party product centers on shopping credit and wallet. No ordinary one-off IPG was identified. |
| [irpg_atipay](providers/irpg_atipay.md) | AtiPay | community_only | unknown | excluded | A payment-link domain is reported. The official portal did not load, and an independent one-off IPG contract is unverified. |
| [irpg_refah](providers/irpg_refah.md) | Refah | community_only | unknown | excluded | A bank-branded gateway lead exists. No current independent PSP API was established and adding an alias may duplicate another contract. |
| [irpg_daracard](providers/irpg_daracard.md) | DaraCard | official_current | unknown | excluded | The product page was located. A standalone one-off hosted merchant gateway contract was unverified. |
