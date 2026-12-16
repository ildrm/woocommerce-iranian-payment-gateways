<?php

declare(strict_types=1);

use IranPaymentGateways\Domain\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    #[DataProvider('exactAmounts')]
    public function testExactAmounts(string $input, string $unit, string $rials): void
    {
        self::assertSame($rials, Money::fromOrder($input, $unit)->rials);
    }

    public static function exactAmounts(): array
    {
        return [
            ['01000.00', 'IRR', '1000'],
            ['۰۰۱۰۰۰', 'IRR', '1000'],
            ['١٠٠٠٫٥', 'IRT', '10005'],
            ['12.300', 'IRT', '123'],
            ['1.234', 'IRHR', '1234'],
            ['1.2345', 'IRHT', '12345'],
            ['9007199254740993000', 'IRT', '90071992547409930000'],
        ];
    }

    #[DataProvider('invalidAmounts')]
    public function testInvalidAmounts(string $input, string $unit): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::fromOrder($input, $unit);
    }

    public static function invalidAmounts(): array
    {
        return [
            ['0', 'IRR'], ['-1', 'IRR'], ['1e6', 'IRR'], ['10,000', 'IRR'],
            ['1.5', 'IRR'], ['1.05', 'IRT'], ['1.00001', 'IRHT'], ['10', 'TOMAN'], ['10', 'USD'], [' 10', 'IRR'],
        ];
    }

    public function testProviderLimitIsCheckedBeforeNarrowingTheAmount(): void
    {
        $this->expectException(OverflowException::class);
        Money::fromOrder('1000000001', 'IRR')->integerRials(1000000000);
    }
}
