<?php

declare(strict_types=1);

namespace IranPaymentGateways\Core;

final class Registry
{
    /** @return array<string, Provider> */
    public static function registered(): array
    {
        $rows = require dirname(__DIR__, 2) . '/config/catalog.php';
        $providers = [];
        foreach ($rows as $id => $row) {
            $providers[$id] = new Provider($id, $row[0], $row[1], $row[2], $row[3], $row[4]);
        }
        return $providers;
    }
}
