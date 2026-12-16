<?php

declare(strict_types=1);

namespace IranPaymentGateways\Domain;

final class CallbackFields
{
    /**
     * Read declared form parameters before the PHP request parser merges them.
     *
     * @param list<string> $names
     * @return array<string, string>
     */
    public static function read(string $encoded, array $names): array
    {
        if (strlen($encoded) > 4096) {
            throw new PaymentError('invalid_callback');
        }

        $fields = [];
        foreach (explode('&', $encoded) as $part) {
            [$key, $value] = array_pad(explode('=', $part, 2), 2, '');
            $key = urldecode($key);
            $base = explode('[', $key, 2)[0];
            if ($base !== $key && in_array($base, $names, true)) {
                throw new PaymentError('invalid_callback');
            }
            if (!in_array($key, $names, true)) {
                continue;
            }
            if (isset($fields[$key])) {
                throw new PaymentError('invalid_callback');
            }
            $fields[$key] = urldecode($value);
        }

        return $fields;
    }
}
