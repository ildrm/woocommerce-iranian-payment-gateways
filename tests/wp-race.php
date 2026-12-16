<?php

declare(strict_types=1);

use IranPaymentGateways\Infrastructure\SandboxLedger;

if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local'
    || !defined('WP_HTTP_BLOCK_EXTERNAL') || !WP_HTTP_BLOCK_EXTERNAL || !get_user_by('login', 'irpg-admin')) {
    exit(1);
}

$ledger = new SandboxLedger();
if (!$ledger->ready()) {
    WP_CLI::error('Run the isolated wp-sandbox fixture first.');
}
$role = $args[0] ?? '';
if ($role === 'create') {
    $order = wc_create_order();
    $order->update_meta_data('_irpg_race_fixture', 'yes');
    $order->save();
    WP_CLI::log((string) $order->get_id());
    return;
}

$id = absint($args[1] ?? 0);
$order = wc_get_order($id);
if (!$order || $order->get_meta('_irpg_race_fixture') !== 'yes') {
    WP_CLI::error('Missing disposable race fixture.');
}
$key = 'irpg_race_' . $id . '_';
if ($role === 'cleanup') {
    foreach (['left', 'right'] as $side) {
        delete_option($key . $side);
    }
    $order->delete(true);
    return;
}
if (!in_array($role, ['left', 'right'], true)) {
    WP_CLI::error('Unknown worker.');
}
$barrier = static function (int $stage) use ($key, $role) {
    update_option($key . $role, (string) $stage, false);
    $other = $key . ($role === 'left' ? 'right' : 'left');
    $deadline = microtime(true) + 10;
    do {
        wp_cache_delete('notoptions', 'options');
        wp_cache_delete($other, 'options');
        if ((int) get_option($other) >= $stage) {
            return;
        }
        usleep(10000);
    } while (microtime(true) < $deadline);
    WP_CLI::error('Timed out waiting for other worker.');
};
$barrier(1);
$won = $ledger->start($id, hash('sha256', 'fixture'), wp_generate_uuid4(), 'IRR', 10000);
if ($won && !$ledger->transition($id, 'requesting', 'redirected', hash('sha256', wp_generate_uuid4()))) {
    WP_CLI::error('Unable to stage simulated redirect.');
}
$barrier(2);
$verify = $ledger->transition($id, 'redirected', 'verifying');
if ($verify) {
    $ledger->transition($id, 'verifying', 'review');
}
WP_CLI::log(sprintf('claim=%d verify=%d', (int) $won, (int) $verify));
