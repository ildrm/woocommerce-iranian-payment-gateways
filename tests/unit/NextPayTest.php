<?php

declare(strict_types=1);

use IranPaymentGateways\Contracts\FormTransport;
use IranPaymentGateways\Domain\JsonResponse;
use IranPaymentGateways\Domain\Money;
use IranPaymentGateways\Domain\PaymentError;
use IranPaymentGateways\Providers\NextPay\NextPay;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NextPayTest extends TestCase
{
    private const API = 'https://nextpay.org/nx/gateway/';
    private const KEY = '12345678-0000-4000-8000-012345678901';
    private const AUTHORITY = '00000000-0000-4000-8000-000000000001';
    private const QUERY = 'trans_id=' . self::AUTHORITY . '&order_id=order_1&amount=1200';

    public function testOfficialFormRequestAndVerifyUseTheSameTomanAmount(): void
    {
        $transport = $this->createMock(FormTransport::class);
        $transport->expects($this->exactly(2))->method('postForm')->willReturnCallback(
            function (string $url, array $fields): JsonResponse {
                self::assertSame(self::KEY, $fields['api_key']);
                self::assertSame(1200, $fields['amount']);
                self::assertSame('IRT', $fields['currency']);
                if ($url === self::API . 'token') {
                    self::assertSame('order_1', $fields['order_id']);
                    self::assertSame('https://example.test/return', $fields['callback_uri']);
                    self::assertArrayNotHasKey('auto_verify', $fields);
                    return new JsonResponse(200, ['code' => -1, 'trans_id' => self::AUTHORITY]);
                }
                self::assertSame(self::API . 'verify', $url);
                self::assertSame(self::AUTHORITY, $fields['trans_id']);
                return new JsonResponse(200, ['code' => 0, 'amount' => 1200, 'order_id' => 'order_1', 'Shaparak_Ref_Id' => '0012300']);
            }
        );
        $gateway = new NextPay($transport, self::KEY);
        $money = Money::fromOrder('12000', 'IRR');
        self::assertSame(self::API . 'payment/' . self::AUTHORITY, $gateway->request($money, 'order_1', 'https://example.test/return')['redirect']);
        self::assertSame('0012300', $gateway->verify($money, self::AUTHORITY, 'order_1', self::QUERY));
    }

    #[DataProvider('invalidReturns')]
    public function testInvalidReturnDoesNotContactProvider(string $method, string $query, string $reason): void
    {
        $transport = $this->createMock(FormTransport::class);
        $transport->expects(self::never())->method('postForm');
        $gateway = new NextPay($transport, self::KEY);
        $this->expectExceptionMessage($reason);
        $gateway->callback($method, $query);
        $gateway->verify(Money::fromOrder('1200', 'IRT'), self::AUTHORITY, 'order_1', $query);
    }

    public static function invalidReturns(): array
    {
        return [
            ['POST', self::QUERY, 'invalid_callback'],
            ['GET', self::QUERY . '&amount=1200', 'invalid_callback'],
            ['GET', self::QUERY . '&trans_id%5B%5D=value', 'invalid_callback'],
            ['GET', self::QUERY . '1', 'reference_mismatch'],
            ['GET', str_replace('order_1', 'order_2', self::QUERY), 'reference_mismatch'],
        ];
    }

    public function testFractionalTomanIsRejectedBeforeRequest(): void
    {
        $transport = $this->createMock(FormTransport::class);
        $transport->expects(self::never())->method('postForm');
        $gateway = new NextPay($transport, self::KEY);
        $this->expectException(PaymentError::class);
        $this->expectExceptionMessage('fractional_toman');
        $gateway->request(Money::fromOrder('12001', 'IRR'), 'order_1', 'https://example.test/return');
    }

    #[DataProvider('invalidReceipts')]
    public function testReceiptMustBindOrderAndAmount(array $body, string $reason): void
    {
        $transport = $this->createStub(FormTransport::class);
        $transport->method('postForm')->willReturn(new JsonResponse(200, $body));
        $gateway = new NextPay($transport, self::KEY);
        $this->expectExceptionMessage($reason);
        $gateway->verify(Money::fromOrder('1200', 'IRT'), self::AUTHORITY, 'order_1', self::QUERY);
    }

    public static function invalidReceipts(): array
    {
        $good = ['code' => 0, 'amount' => 1200, 'order_id' => 'order_1', 'Shaparak_Ref_Id' => '123'];
        return [
            [['code' => -25] + $good, 'provider_outcome_unconfirmed'],
            [['amount' => 1201] + $good, 'receipt_mismatch'],
            [['order_id' => 'order_2'] + $good, 'receipt_mismatch'],
            [['Shaparak_Ref_Id' => '0000'] + $good, 'unbound_receipt'],
        ];
    }
}
