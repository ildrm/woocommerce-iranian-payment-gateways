<?php

declare(strict_types=1);

use IranPaymentGateways\Contracts\JsonTransport;
use IranPaymentGateways\Domain\Environment;
use IranPaymentGateways\Domain\JsonResponse;
use IranPaymentGateways\Domain\Money;
use IranPaymentGateways\Domain\PaymentError;
use IranPaymentGateways\Providers\IranDargah\IranDargah;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class IranDargahTest extends TestCase
{
    private const AUTHORITY = '2025020202020202AB';

    #[DataProvider('environments')]
    public function testOfficialPathsAndStrictVerification(Environment $environment, string $host, string $token): void
    {
        $transport = $this->createMock(JsonTransport::class);
        $transport->expects($this->exactly(2))->method('post')->willReturnCallback(
            function (string $url, array $body, array $headers) use ($host, $token): JsonResponse {
                self::assertSame('Bearer ' . $token, $headers['Authorization']);
                self::assertSame(100001, $body['amount']);
                if ($url === $host . '/v2/payments') {
                    self::assertSame('attempt_0123', $body['order_id']);
                    self::assertSame('https://example.com/return', $body['callback_url']);
                    self::assertSame('fixture-idempotency-key-0123', $headers['Idempotency-Key']);
                    return self::response('transaction', [
                        'authority' => self::AUTHORITY, 'gateway_url' => $host . '/startpay/' . self::AUTHORITY,
                    ]);
                }
                self::assertSame($host . '/v2/verifications', $url);
                self::assertSame(self::AUTHORITY, $body['authority']);
                self::assertArrayNotHasKey('Idempotency-Key', $headers);
                return self::response('verification', [
                    'authority' => self::AUTHORITY, 'amount' => 100001, 'ref_id' => '000123123',
                ]);
            }
        );
        $provider = new IranDargah($transport, $environment, $token);
        $money = Money::fromOrder('10000.1', 'IRT');
        $payment = $provider->request($money, 'attempt_0123', 'fixture-idempotency-key-0123', 'https://example.com/return');
        self::assertSame($host . '/startpay/' . self::AUTHORITY, $payment['redirect']);
        $receipt = $provider->verify($money, $payment['authority'], self::AUTHORITY);
        self::assertSame($environment, $receipt['environment']);
        self::assertSame('000123123', $receipt['reference']);
    }

    public static function environments(): array
    {
        return [
            [Environment::PRODUCTION, 'https://ipg.irandargah.com', 'idg_live_fixture'],
            [Environment::SANDBOX, 'https://sandbox.irandargah.com', 'idg_test_fixture'],
        ];
    }

    public function testProductionTokenCannotBeUsedInSandbox(): void
    {
        $transport = $this->createMock(JsonTransport::class);
        $transport->expects(self::never())->method('post');
        $this->expectExceptionMessage('invalid_credentials');
        new IranDargah($transport, Environment::SANDBOX, 'idg_live_fixture');
    }

    public function testAnUnapprovedRedirectIsRejected(): void
    {
        $transport = $this->createStub(JsonTransport::class);
        $transport->method('post')->willReturn(self::response('transaction', [
            'authority' => self::AUTHORITY, 'gateway_url' => 'https://example.com/return',
        ]));
        $provider = new IranDargah($transport, Environment::SANDBOX, 'idg_test_fixture');
        $this->expectExceptionMessage('unapproved_redirect');
        $provider->request(Money::fromOrder('100000', 'IRR'), 'attempt', 'fixture-idempotency-key-0123', 'https://example.com/return');
    }

    #[DataProvider('incorrectReceipt')]
    public function testInexactReceiptsAreRejected(array $receipt, string $reason): void
    {
        $transport = $this->createStub(JsonTransport::class);
        $transport->method('post')->willReturn(self::response('verification', $receipt));
        $provider = new IranDargah($transport, Environment::SANDBOX, 'idg_test_fixture');
        $this->expectException(PaymentError::class);
        $this->expectExceptionMessage($reason);
        $provider->verify(Money::fromOrder('100000', 'IRR'), self::AUTHORITY, self::AUTHORITY);
    }

    public static function incorrectReceipt(): array
    {
        return [
            [['authority' => self::AUTHORITY, 'amount' => 100001, 'ref_id' => '123'], 'amount_mismatch'],
            [['authority' => self::AUTHORITY, 'amount' => '100000', 'ref_id' => '123'], 'amount_mismatch'],
            [['authority' => 'anotherauthority', 'amount' => 100000, 'ref_id' => '123'], 'reference_mismatch'],
            [['authority' => self::AUTHORITY, 'amount' => 100000], 'unbound_receipt'],
        ];
    }

    private static function response(string $field, array $payload): JsonResponse
    {
        return new JsonResponse(200, ['success' => true, 'status_code' => 200, 'data' => [$field => $payload]]);
    }
}
