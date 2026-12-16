<?php

declare(strict_types=1);

namespace IranPaymentGateways\Infrastructure;

use IranPaymentGateways\Providers\ZarinPal\ZarinPal;

/**
 * One irreversible test request per disposable order. Unique keys arbitrate
 * concurrent requests and receipts. No database lock is held during HTTP.
 */
final class SandboxLedger
{
    private const SCHEMA = '2';
    private const OPTION = 'irpg_sandbox_schema';

    public function __construct(
        public readonly string $provider = 'irpg_zarinpal',
        private readonly string $version = ZarinPal::API_VERSION,
    ) {
    }

    private function table(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'irpg_sandbox_attempts';
    }

    public function ready(): bool
    {
        $schema = get_option(self::OPTION);
        return $schema === self::SCHEMA || ($this->provider === 'irpg_zarinpal' && $schema === '1');
    }

    public function install(): bool
    {
        global $wpdb;
        if (get_option(self::OPTION) === self::SCHEMA) {
            return true;
        }
        if (!defined('ABSPATH')) {
            return false;
        }
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $table = $this->table();
        $charset = $wpdb->get_charset_collate();
        dbDelta("CREATE TABLE $table (
            order_id bigint(20) unsigned NOT NULL,
            site_hash char(64) NOT NULL,
            provider varchar(32) NOT NULL,
            environment varchar(16) NOT NULL,
            api_version varchar(8) NOT NULL,
            test_uuid char(36) NOT NULL,
            credential_hash char(64) DEFAULT NULL,
            currency varchar(8) NOT NULL,
            rials bigint(20) unsigned NOT NULL,
            state varchar(24) NOT NULL,
            authority_hash char(64) DEFAULT NULL,
            receipt_hash char(64) DEFAULT NULL,
            created_utc datetime NOT NULL,
            updated_utc datetime NOT NULL,
            PRIMARY KEY  (order_id),
            UNIQUE KEY authority_hash (authority_hash),
            UNIQUE KEY receipt_hash (receipt_hash),
            KEY state_date (state,updated_utc)
        ) $charset;");
        $keys = $wpdb->get_results($wpdb->prepare('SHOW INDEX FROM %i', $table));
        $unique = [];
        foreach ($keys as $key) {
            if ((int) $key->Non_unique === 0) {
                $unique[$key->Key_name][] = $key->Column_name;
            }
        }
        if (($unique['PRIMARY'] ?? []) !== ['order_id'] || ($unique['authority_hash'] ?? []) !== ['authority_hash']
            || ($unique['receipt_hash'] ?? []) !== ['receipt_hash']) {
            return false;
        }
        if (!$wpdb->get_row($wpdb->prepare("SHOW COLUMNS FROM %i WHERE Field = 'credential_hash'", $table))) {
            return false;
        }
        update_option(self::OPTION, self::SCHEMA, false);
        return $this->ready();
    }

    public function start(int $orderId, string $site, string $uuid, string $currency, int $rials, string $credential = ''): bool
    {
        global $wpdb;
        if (!$this->ready()) {
            return false;
        }
        $now = gmdate('Y-m-d H:i:s');
        $row = [
            'order_id' => $orderId,
            'site_hash' => $site,
            'provider' => $this->provider,
            'environment' => 'sandbox',
            'api_version' => $this->version,
            'test_uuid' => $uuid,
            'currency' => $currency,
            'rials' => $rials,
            'state' => 'requesting',
            'created_utc' => $now,
            'updated_utc' => $now,
        ];
        if ($credential !== '') {
            $row['credential_hash'] = $credential;
        }
        // A duplicate primary key must fail even if the driver reports unchanged rows as affected.
        $prior = $wpdb->suppress_errors();
        try {
            return 1 === $wpdb->insert($this->table(), $row);
        } finally {
            $wpdb->suppress_errors($prior);
        }
    }

    public function find(string $site, string $authority): ?object
    {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM %i WHERE site_hash = %s AND provider = %s AND environment = 'sandbox'
             AND api_version = %s AND authority_hash = %s",
            $this->table(), $site, $this->provider, $this->version, $this->digest($authority)
        ));
    }

    public function digest(string $reference): string
    {
        // Preserve the digest format for in-flight ZarinPal attempts from 0.2.0.
        $scope = $this->provider === 'irpg_zarinpal' ? '' : $this->provider . '|';
        return hash('sha256', $scope . $reference);
    }

    public function transition(int $orderId, string $from, string $to, ?string $digest = null): bool
    {
        global $wpdb;
        $changes = ['state' => $to, 'updated_utc' => gmdate('Y-m-d H:i:s')];
        if ($digest !== null) {
            $changes[$from === 'requesting' ? 'authority_hash' : 'receipt_hash'] = $digest;
        }
        // A duplicate provider reference must fail the write without printing SQL.
        $prior = $wpdb->suppress_errors();
        try {
            return 1 === $wpdb->update($this->table(), $changes, ['order_id' => $orderId, 'state' => $from, 'provider' => $this->provider]);
        } finally {
            $wpdb->suppress_errors($prior);
        }
    }

    public function recent(string $site, int $page, int $orderId, string $state): array
    {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare(
            "SELECT order_id, state, rials, created_utc, updated_utc FROM %i
             WHERE site_hash = %s AND provider = %s AND environment = 'sandbox'
             AND (%d = 0 OR order_id = %d) AND (%s = '' OR state = %s)
             ORDER BY updated_utc DESC, order_id DESC LIMIT 26 OFFSET %d",
            $this->table(), $site, $this->provider, $orderId, $orderId, $state, $state, ($page - 1) * 25
        ));
    }
}
