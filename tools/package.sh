#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."

slug=iran-payment-gateways
version=$(awk '/^ \* Version:/ {print $3; exit}' "$slug.php")
archive="$PWD/dist/$slug-$version.zip"
stage=$(mktemp -d)
trap 'rm -rf "$stage"' EXIT

mkdir -p "$stage/$slug" dist
cd "$stage/$slug"
runtime=(
    iran-payment-gateways.php uninstall.php readme.txt LICENSE
    assets/payment.png config/catalog.php
    src/autoload.php src/Core/Plugin.php src/Core/Provider.php src/Core/Registry.php
    src/WooCommerce/BlockedGateway.php src/WooCommerce/BlocksMethod.php
    src/Infrastructure/SandboxLedger.php src/WooCommerce/SandboxCheckout.php
    src/WooCommerce/SandboxGateway.php src/WooCommerce/SandboxReport.php
    src/Domain/Environment.php src/Domain/JsonResponse.php src/Domain/Money.php src/Domain/PaymentError.php src/Domain/CallbackFields.php
    src/Domain/CallbackUrl.php
    src/Contracts/JsonTransport.php src/Contracts/FormTransport.php src/Contracts/SandboxProvider.php src/Infrastructure/WpJsonTransport.php
    src/Contracts/SoapTransport.php
    src/Contracts/JsonInquiryTransport.php
    src/Contracts/MultipartTransport.php
    src/Providers/ZarinPal/ZarinPal.php src/Providers/ZarinPal/VerifiedReceipt.php
    src/Providers/IranDargah/IranDargah.php
    src/Providers/ZarinPal/SandboxProfile.php src/Providers/IranDargah/SandboxProfile.php
    src/Providers/NextPay/NextPay.php
    src/Providers/Pasargad/Pasargad.php src/Providers/IDPay/IDPay.php src/Providers/Zibal/Zibal.php
    src/Providers/Damavand/Damavand.php src/Providers/Mellat/Mellat.php
    src/Providers/AqayePardakht/AqayePardakht.php src/Providers/AqayePardakht/SandboxProfile.php
    src/Providers/Toman/Toman.php
    src/Providers/PanaPal/PanaPal.php src/Providers/TabaPay/TabaPay.php
    src/Providers/PayPing/PayPing.php
    build/admin.js build/admin.asset.php resources/js/admin.js
    build/blocks.js build/blocks.asset.php resources/js/blocks.js
    languages/iran-payment-gateways.pot languages/iran-payment-gateways-fa_IR.po languages/iran-payment-gateways-fa_IR.mo
)
cd - >/dev/null
for path in "${runtime[@]}"; do
    [[ -f "$path" && ! -L "$path" ]]
    mkdir -p "$stage/$slug/$(dirname "$path")"
    cp "$path" "$stage/$slug/$path"
done

(
    cd "$stage"
    export TZ=UTC LC_ALL=C
    find "$slug" -type f -exec chmod 0644 {} +
    find "$slug" -type f -exec touch -t 202612160000.00 {} +
    find "$slug" -type f | sort | zip -q -X "$stage/release.zip" -@
)
unzip -tq "$stage/release.zip"
python3 tools/check_zip.py "$stage/release.zip"
mv "$stage/release.zip" "$archive"
(cd dist && shasum -a 256 "$slug-$version.zip" > "$slug-$version.zip.sha256")
printf '%s\n' "$archive"
