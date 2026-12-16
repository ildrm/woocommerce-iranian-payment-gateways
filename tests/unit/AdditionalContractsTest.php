<?php

declare(strict_types=1);

use IranPaymentGateways\Contracts\JsonTransport;
use IranPaymentGateways\Domain\Environment;
use IranPaymentGateways\Domain\JsonResponse;
use IranPaymentGateways\Domain\Money;
use IranPaymentGateways\Domain\PaymentError;
use IranPaymentGateways\Providers\IDPay\IDPay;
use IranPaymentGateways\Providers\Pasargad\Pasargad;
use IranPaymentGateways\Providers\Zibal\Zibal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AdditionalContractsTest extends TestCase
{
    private const RETURN = 'https://example.test/return';
    private const DORSA = 'https://pep.shaparak.ir/dorsa1/';
    private const DORSA_TOKEN = 'fixture.payload.signature';
    private const DORSA_AUTHORITY = 'abc0123456789abcdef0123456789abcd';
    private const IDPAY_AUTHORITY = '1b334653c7c24bc7ad6643ee98ce0e90';
    private const ZIBAL = 'https://gateway.zibal.ir';

    public function testPasargadRequestsTokenBeforePurchaseAndChecksHostedDestination(): void
    {
        $transport = $this->createMock(JsonTransport::class);
        $transport->expects($this->exactly(2))->method('post')->willReturnCallback(
            function (string $url, array $body, array $headers = []): JsonResponse {
                if ($url === self::DORSA . 'token/getToken') {
                    self::assertSame(['username' => 'fixture', 'password' => 'fixture-secret'], $body);
                    return new JsonResponse(200, ['resultCode' => 0, 'token' => self::DORSA_TOKEN]);
                }
                self::assertSame(self::DORSA . 'api/payment/purchase', $url);
                self::assertSame(['Authorization' => 'Bearer ' . self::DORSA_TOKEN], $headers);
                self::assertSame(['invoice' => '42', 'invoiceDate' => '1405/09/25', 'amount' => 12000,
                    'callbackApi' => self::RETURN, 'serviceCode' => '8', 'serviceType' => 'PURCHASE',
                    'terminalNumber' => 12345], $body);
                return new JsonResponse(200, ['resultCode' => 0, 'data' => [
                    'urlId' => self::DORSA_AUTHORITY, 'url' => self::DORSA . self::DORSA_AUTHORITY,
                ]]);
            }
        );
        $gateway = new Pasargad($transport, 'fixture', 'fixture-secret', 12345);
        self::assertSame(self::DORSA . self::DORSA_AUTHORITY,
            $gateway->request(Money::fromOrder('1200', 'IRT'), '42', '1405/09/25', self::RETURN)['redirect']);
    }

    #[DataProvider('confirmations')]
    public function testPasargadBindsReceiptBeforeAndAfterConfirm(int $amount, string $finalReference, int $calls, ?string $error): void
    {
        $transport = $this->createMock(JsonTransport::class);
        $index = 0;
        $transport->expects($this->exactly($calls))->method('post')->willReturnCallback(
            function (string $url, array $body, array $headers = []) use (&$index, $amount, $finalReference): JsonResponse {
                ++$index;
                if ($index === 1) {
                    self::assertSame(self::DORSA . 'token/getToken', $url);
                    return new JsonResponse(200, ['resultCode' => 0, 'token' => self::DORSA_TOKEN]);
                }
                $operation = $index === 2 ? 'verify-payment' : 'confirm-transactions';
                self::assertSame(self::DORSA . 'api/payment/' . $operation, $url);
                self::assertSame(['invoice' => '42', 'urlId' => self::DORSA_AUTHORITY], $body);
                self::assertSame('Bearer ' . self::DORSA_TOKEN, $headers['Authorization']);
                return new JsonResponse(200, ['resultCode' => 0, 'data' => [
                    'invoice' => '42', 'amount' => $amount, 'referenceNumber' => $index === 2 ? '6801' : $finalReference,
                ]]);
            }
        );
        $gateway = new Pasargad($transport, 'fixture', 'fixture-secret', 12345);
        if ($error !== null) {
            $this->expectException(PaymentError::class);
            $this->expectExceptionMessage($error);
        }
        self::assertSame('6801', $gateway->verifyAndConfirm(Money::fromOrder('1200', 'IRT'), '42', self::DORSA_AUTHORITY));
    }

    public static function confirmations(): array
    {
        return [
            [12000, '6801', 3, null],
            [12001, '6801', 2, 'receipt_mismatch'],
            [12000, '6802', 3, 'reference_mismatch'],
        ];
    }

    #[DataProvider('idpayEnvironments')]
    public function testIDPayPinsHeaderAndHostedPath(Environment $environment, string $sandbox, string $prefix): void
    {
        $transport = $this->createMock(JsonTransport::class);
        $transport->expects($this->exactly(2))->method('post')->willReturnCallback(
            function (string $url, array $body, array $headers) use ($sandbox, $prefix): JsonResponse {
                self::assertSame(['X-API-KEY' => 'fixture-key', 'X-SANDBOX' => $sandbox], $headers);
                if ($url === 'https://api.idpay.ir/v1.1/payment') {
                    self::assertSame(['order_id' => '42', 'amount' => 12000, 'callback' => self::RETURN], $body);
                    return new JsonResponse(201, ['id' => self::IDPAY_AUTHORITY, 'link' => $prefix . self::IDPAY_AUTHORITY]);
                }
                self::assertSame('https://api.idpay.ir/v1.1/payment/verify', $url);
                self::assertSame(['id' => self::IDPAY_AUTHORITY, 'order_id' => '42'], $body);
                return new JsonResponse(200, ['id' => self::IDPAY_AUTHORITY, 'order_id' => '42',
                    'status' => 101, 'amount' => 12000, 'track_id' => 15870]);
            }
        );
        $gateway = new IDPay($transport, $environment, 'fixture-key');
        $money = Money::fromOrder('1200', 'IRT');
        self::assertSame($prefix . self::IDPAY_AUTHORITY, $gateway->request($money, '42', self::RETURN)['redirect']);
        $return = $gateway->callback('POST', 'status=10&order_id=42&id=' . self::IDPAY_AUTHORITY);
        self::assertSame('15870', $gateway->verify($money, self::IDPAY_AUTHORITY, '42', $return['authority'], $return['order']));
    }

    public static function idpayEnvironments(): array
    {
        return [
            [Environment::PRODUCTION, 'false', 'https://idpay.ir/p/ws/'],
            [Environment::SANDBOX, 'true', 'https://idpay.ir/p/ws-sandbox/'],
        ];
    }

    public function testIDPayRejectsSecondOrderReceipt(): void
    {
        $transport = $this->createStub(JsonTransport::class);
        $transport->method('post')->willReturn(new JsonResponse(200,
            ['id' => self::IDPAY_AUTHORITY, 'order_id' => '43', 'amount' => 12000, 'status' => 100, 'track_id' => 15872]));
        $gateway = new IDPay($transport, Environment::SANDBOX, 'fixture-key');
        $this->expectExceptionMessage('receipt_mismatch');
        $gateway->verify(Money::fromOrder('12000', 'IRR'), self::IDPAY_AUTHORITY, '42', self::IDPAY_AUTHORITY, '42');
    }

    public function testZibalBindsAmountAndRequiresBankReference(): void
    {
        $transport = $this->createMock(JsonTransport::class);
        $transport->expects($this->exactly(2))->method('post')->willReturnCallback(
            function (string $url, array $body): JsonResponse {
                if ($url === self::ZIBAL . '/v1/request') {
                    self::assertSame(['merchant' => 'fixture-key', 'amount' => 12000, 'callbackUrl' => self::RETURN, 'orderId' => '42'], $body);
                    return new JsonResponse(200, ['result' => 100, 'trackId' => 123456]);
                }
                self::assertSame(self::ZIBAL . '/v1/verify', $url);
                self::assertSame(['merchant' => 'fixture-key', 'trackId' => '123456'], $body);
                return new JsonResponse(200, ['result' => 100, 'status' => 1, 'amount' => 12000, 'refNumber' => '87654']);
            }
        );
        $gateway = new Zibal($transport, 'fixture-key');
        $money = Money::fromOrder('1200', 'IRT');
        $payment = $gateway->request($money, '42', self::RETURN);
        self::assertSame(self::ZIBAL . '/start/123456', $payment['redirect']);
        $returned = $gateway->callback('GET', 'success=1&trackId=123456');
        self::assertSame('87654', $gateway->verify($money, $payment['authority'], $returned));
    }

    #[DataProvider('zibalInvalidReceipts')]
    public function testZibalRejectsUnboundReceipts(array $data, string $reason): void
    {
        $transport = $this->createStub(JsonTransport::class);
        $transport->method('post')->willReturn(new JsonResponse(200, $data));
        $gateway = new Zibal($transport, 'fixture-key');
        $this->expectExceptionMessage($reason);
        $gateway->verify(Money::fromOrder('12000', 'IRR'), '123456', '123456');
    }

    public static function zibalInvalidReceipts(): array
    {
        return [
            [['result' => 201, 'status' => 1, 'amount' => 12000], 'provider_outcome_unconfirmed'],
            [['result' => 100, 'status' => 1, 'amount' => 12001, 'refNumber' => '84654'], 'amount_mismatch'],
            [['result' => 100, 'status' => 1, 'amount' => 12000], 'unbound_receipt'],
        ];
    }
}
