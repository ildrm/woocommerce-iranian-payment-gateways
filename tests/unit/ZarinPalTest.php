<?php

declare(strict_types=1);

use IranPaymentGateways\Contracts\JsonTransport;
use IranPaymentGateways\Domain\Environment;
use IranPaymentGateways\Domain\JsonResponse;
use IranPaymentGateways\Domain\Money;
use IranPaymentGateways\Domain\PaymentError;
use IranPaymentGateways\Providers\ZarinPal\ZarinPal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ZarinPalTest extends TestCase
{
    private const MERCHANT = '00000000-0000-4000-8000-000000000001';
    private const CALLBACK = 'https://example.com/?wc-api=irpg_zarinpal';

    #[DataProvider('environments')]
    public function testRequestRedirectAndVerifyUseTheSameEnvironment(Environment $environment, string $host, string $prefix): void
    {
        $authority = $prefix . str_repeat('z', 35);
        $transport = $this->createMock(JsonTransport::class);
        $transport->expects($this->exactly(2))->method('post')->willReturnCallback(
            function (string $url, array $body) use ($host, $authority): JsonResponse {
                self::assertSame(self::MERCHANT, $body['merchant_id']);
                self::assertSame(2500, $body['amount']);
                if ($url === $host . '/pg/v4/payment/request.json') {
                    self::assertSame([
                        'merchant_id' => self::MERCHANT, 'amount' => 2500, 'currency' => 'IRR',
                        'description' => 'Order', 'callback_url' => self::CALLBACK,
                    ], $body);
                    return new JsonResponse(200, ['data' => ['code' => 100, 'authority' => $authority], 'errors' => []]);
                }
                self::assertSame($host . '/pg/v4/payment/verify.json', $url);
                self::assertSame(['merchant_id' => self::MERCHANT, 'amount' => 2500, 'authority' => $authority], $body);
                return new JsonResponse(200, ['data' => ['code' => 100, 'ref_id' => 105012, 'card_pan' => 'redacted'], 'errors' => []]);
            }
        );
        $provider = new ZarinPal($transport, $environment, self::MERCHANT);
        $amount = Money::fromOrder('250', 'IRT');
        self::assertSame($authority, $provider->request($amount, self::CALLBACK, 'Order'));
        self::assertSame($host . '/pg/StartPay/' . $authority, $provider->redirect($authority));
        $callback = $provider->callback('GET', 'wc-api=irpg_zarinpal&Authority=' . $authority . '&Status=OK');
        $receipt = $provider->verify($amount, $authority, $callback['authority']);
        self::assertSame($environment, $receipt->environment);
        self::assertSame('105012', $receipt->reference);
        self::assertSame('2500', $receipt->amount->rials);
        self::assertFalse($receipt->alreadyVerified);
        self::assertObjectNotHasProperty('card_pan', $receipt);
    }

    public static function environments(): array
    {
        return [
            [Environment::PRODUCTION, 'https://payment.zarinpal.com', 'A'],
            [Environment::SANDBOX, 'https://sandbox.zarinpal.com', 'S'],
        ];
    }

    #[DataProvider('unconfirmedResponses')]
    public function testUnconfirmedResponsesNeverProduceReceipts(int $status, array $response, string $reason): void
    {
        $transport = $this->createStub(JsonTransport::class);
        $transport->method('post')->willReturn(new JsonResponse($status, $response));
        $provider = new ZarinPal($transport, Environment::PRODUCTION, self::MERCHANT);
        $this->expectExceptionMessage($reason);
        $authority = 'A' . str_repeat('z', 35);
        $provider->verify(Money::fromOrder('2500', 'IRR'), $authority, $authority);
    }

    public static function unconfirmedResponses(): array
    {
        return [
            [200, ['data' => [], 'errors' => ['code' => -50]], 'provider_outcome_unconfirmed'],
            [200, ['data' => ['code' => 100, 'ref_id' => 4], 'errors' => ['code' => -50]], 'provider_outcome_unconfirmed'],
            [200, ['data' => ['code' => '100', 'ref_id' => 4], 'errors' => []], 'provider_outcome_unconfirmed'],
            [503, ['data' => ['code' => 100, 'ref_id' => 4], 'errors' => []], 'provider_outcome_unconfirmed'],
            [200, ['data' => ['code' => 101], 'errors' => []], 'unbound_receipt'],
            [200, ['data' => ['code' => 100, 'ref_id' => 4, 'amount' => 2501], 'errors' => []], 'amount_mismatch'],
        ];
    }

    public function testDocumentedAlreadyVerifiedCodeRequiresAnExactDecimalReceipt(): void
    {
        $transport = $this->createStub(JsonTransport::class);
        $transport->method('post')->willReturn(new JsonResponse(200, [
            'data' => ['code' => 101, 'ref_id' => '12345678901234567890', 'amount' => 2500], 'errors' => [],
        ]));
        $provider = new ZarinPal($transport, Environment::PRODUCTION, self::MERCHANT);
        $authority = 'A' . str_repeat('z', 35);
        $receipt = $provider->verify(Money::fromOrder('2500', 'IRR'), $authority, $authority);
        self::assertTrue($receipt->alreadyVerified);
        self::assertSame('12345678901234567890', $receipt->reference);
    }

    public function testAReferenceMismatchDoesNotCallTheProvider(): void
    {
        $transport = $this->createMock(JsonTransport::class);
        $transport->expects(self::never())->method('post');
        $provider = new ZarinPal($transport, Environment::PRODUCTION, self::MERCHANT);
        $this->expectExceptionMessage('reference_mismatch');
        $provider->verify(Money::fromOrder('2500', 'IRR'), 'A' . str_repeat('z', 35), 'A' . str_repeat('x', 35));
    }

    #[DataProvider('badCallbacks')]
    public function testInvalidCallbackIsRejected(string $method, string $query): void
    {
        $transport = $this->createMock(JsonTransport::class);
        $transport->expects(self::never())->method('post');
        $provider = new ZarinPal($transport, Environment::PRODUCTION, self::MERCHANT);
        $this->expectException(PaymentError::class);
        $provider->callback($method, $query);
    }

    public static function badCallbacks(): array
    {
        $authority = 'A' . str_repeat('z', 35);
        return [
            ['POST', "Authority=$authority&Status=OK"],
            ['GET', "Authority=$authority&Status=OK&%53tatus=NOK"],
            ['GET', "Authority=$authority&Status=OK&Authority%5B%5D=x"],
            ['GET', 'Authority=S' . str_repeat('z', 35) . '&Status=OK'],
            ['GET', 'Authority=https%3A%2F%2Fexample.com&Status=OK'],
            ['GET', "Authority=$authority&Status=SUCCESS"],
        ];
    }
}
