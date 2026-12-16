#!/usr/bin/env bash
set -euo pipefail

root=$(cd "$(dirname "$0")/.." && pwd)
site=${IRPG_WP_PATH:?Set IRPG_WP_PATH to the disposable WordPress site}
archive="$root/dist/iran-payment-gateways-0.3.0.zip"
wp_at() { wp --path="$site" "$@"; }

[[ $(wp_at eval 'echo wp_get_environment_type();') == local ]]
wp_at plugin is-active woocommerce
wp_at plugin install "$archive" --activate --force
wp_at option update woocommerce_custom_orders_table_data_sync_enabled no
wp_at option update woocommerce_custom_orders_table_enabled no
wp_at eval-file "$root/tests/wp-smoke.php" initial
wp_at eval-file "$root/tests/wp-sandbox.php"
wp_at --require="$root/tests/irandargah-fixture-config.php" eval-file "$root/tests/wp-irandargah.php"
wp_at plugin deactivate iran-payment-gateways
wp_at plugin activate iran-payment-gateways
wp_at eval-file "$root/tests/wp-smoke.php" reactivated
wp_at option update woocommerce_custom_orders_table_enabled yes
wp_at eval-file "$root/tests/wp-smoke.php" hpos
wp_at eval-file "$root/tests/wp-sandbox.php"
wp_at --require="$root/tests/irandargah-fixture-config.php" eval-file "$root/tests/wp-irandargah.php"
