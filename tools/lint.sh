#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
php -l iran-payment-gateways.php
php -l uninstall.php
find src config build tests -type f -name '*.php' -exec php -l {} \;
node --check resources/js/admin.js
node --check resources/js/blocks.js
