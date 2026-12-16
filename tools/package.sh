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
    src/Infrastructure/SandboxLedger.php src/WooCommerce/ZarinPalSandbox.php
    src/WooCommerce/SandboxGateway.php src/WooCommerce/SandboxReport.php
    src/Domain/Environment.php src/Domain/JsonResponse.php src/Domain/Money.php src/Domain/PaymentError.php
    src/Contracts/JsonTransport.php src/Infrastructure/WpJsonTransport.php
    src/Providers/ZarinPal/ZarinPal.php src/Providers/ZarinPal/VerifiedReceipt.php
    src/Providers/IranDargah/IranDargah.php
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
