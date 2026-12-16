<?php

declare(strict_types=1);

namespace IranPaymentGateways\Domain;

use InvalidArgumentException;
use OverflowException;

final readonly class Money
{
    private function __construct(public string $rials)
    {
    }

    /**
     * Accept WooCommerce's unformatted decimal string and explicit currency code.
     * IRHR and IRHT follow the thousand-unit codes used by the provider's WooCommerce extension.
     */
    public static function fromOrder(string $decimal, string $currency): self
    {
        $decimal = strtr($decimal, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '٫' => '.',
        ]);

        $scale = match ($currency) {
            'IRR' => 0,
            'IRT' => 1,
            'IRHR' => 3,
            'IRHT' => 4,
            default => throw new InvalidArgumentException('unsupported_currency'),
        };

        if (!preg_match('/\A([0-9]{1,24})(?:\.([0-9]{1,12}))?\z/D', $decimal, $parts)) {
            throw new InvalidArgumentException('invalid_amount');
        }
        $fraction = $parts[2] ?? '';
        if (trim(substr($fraction, $scale), '0') !== '') {
            throw new InvalidArgumentException('fractional_rial');
        }
        $rials = ltrim($parts[1] . str_pad(substr($fraction, 0, $scale), $scale, '0'), '0');
        if ($rials === '') {
            throw new InvalidArgumentException('nonpositive_amount');
        }
        return new self($rials);
    }

    public function integerRials(int $maximum): int
    {
        $limit = (string) $maximum;
        if ($maximum < 1 || strlen($this->rials) > strlen($limit)
            || (strlen($this->rials) === strlen($limit) && strcmp($this->rials, $limit) > 0)) {
            throw new OverflowException('provider_amount_limit');
        }
        return (int) $this->rials;
    }

    public function integerTomans(int $maximum): int
    {
        if (!str_ends_with($this->rials, '0')) {
            throw new PaymentError('fractional_toman');
        }
        return self::fromOrder(substr($this->rials, 0, -1), 'IRR')->integerRials($maximum);
    }
}
