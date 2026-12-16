<?php
// Disposable PHP development server only. Playwright maps the example HTTPS origin to loopback.
if (PHP_SAPI !== 'cli-server' || ($_SERVER['REMOTE_ADDR'] ?? '') !== '127.0.0.1'
    || (getenv('IRPG_SANDBOX_ZARINPAL') !== '1' && getenv('IRPG_SANDBOX_AQAYEPARDAKHT') !== '1')) {
    exit(1);
}
if (!defined('IRPG_SANDBOX_SITE_URL')) {
    define('WP_HOME', 'https://example.com');
    define('WP_SITEURL', WP_HOME);
    define('IRPG_SANDBOX_SITE_URL', WP_HOME);
    $hosts = [];
    if (getenv('IRPG_SANDBOX_ZARINPAL') === '1') {
        $hosts[] = 'sandbox.zarinpal.com';
    }
    if (getenv('IRPG_SANDBOX_AQAYEPARDAKHT') === '1') {
        $hosts[] = 'panel.aqayepardakht.ir';
    }
    define('WP_ACCESSIBLE_HOSTS', implode(',', $hosts));
}
$_SERVER['HTTPS'] = 'on';
$_SERVER['HTTP_HOST'] = 'example.com';
$_SERVER['SERVER_PORT'] = '443';
$_SERVER['SERVER_NAME'] = 'example.com';
