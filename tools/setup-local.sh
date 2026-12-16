#!/usr/bin/env bash
set -euo pipefail

site=${IRPG_WP_PATH:?Set IRPG_WP_PATH to a new disposable site directory}
db_name=${IRPG_DB_NAME:?Provide a new local database whose name begins with irpg_}
db_user=${IRPG_DB_USER:?Provide a dedicated local database user}
db_host=${IRPG_DB_HOST:-127.0.0.1:3306}
wp_version=${IRPG_WP_VERSION:-7.2}
wc_version=${IRPG_WC_VERSION:-11.3.2}
site_url=${IRPG_BROWSER_URL:-http://127.0.0.1:8391}

[[ $db_name == irpg_* && ! -e "$site/wp-config.php" ]]
[[ $db_host == 127.0.0.1:* || $db_host == localhost:* ]]
[[ $site_url == http://127.0.0.1:* ]]
mkdir -p "$site"

wp_at() { wp --path="$site" "$@"; }
wp_at core download --version="$wp_version"
wp_at config create --dbname="$db_name" --dbuser="$db_user" --dbpass="${IRPG_DB_PASSWORD:-}" --dbhost="$db_host" --skip-salts
wp_at config set WP_HTTP_BLOCK_EXTERNAL true --raw
wp_at config set WP_ENVIRONMENT_TYPE local
wp_at config set DISABLE_WP_CRON true --raw
wp_at core install --url="$site_url" --title='IRPG fixtures' --admin_user=irpg-admin \
    --admin_password="${IRPG_BROWSER_ADMIN_PASSWORD:?Provide a disposable local password}" \
    --admin_email=irpg@example.test --skip-email
# Install the pinned WooCommerce release from a local copy. Runtime WordPress HTTP stays disabled.
wp_at plugin install "${IRPG_WC_ARCHIVE:?Provide the official WooCommerce ${wc_version} ZIP}" --activate
[[ $(wp_at plugin get woocommerce --field=version) == "$wc_version" ]]
