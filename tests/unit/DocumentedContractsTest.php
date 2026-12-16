<?php

declare(strict_types=1);

use IranPaymentGateways\Contracts\FormTransport;
use IranPaymentGateways\Contracts\JsonInquiryTransport;
use IranPaymentGateways\Contracts\JsonTransport;
use IranPaymentGateways\Contracts\MultipartTransport;
use IranPaymentGateways\Domain\Environment;
use IranPaymentGateways\Domain\JsonResponse;
use IranPaymentGateways\Domain\Money;
use IranPaymentGateways\Providers\AqayePardakht\AqayePardakht;
use IranPaymentGateways\Providers\PanaPal\PanaPal;
use IranPaymentGateways\Providers\PayPing\PayPing;
use IranPaymentGateways\Providers\Toman\Toman;
use IranPaymentGateways\Providers\TabaPay\TabaPay;
use PHPUnit\Framework\TestCase;

final class DocumentedContractsTest extends TestCase
{
    private const RETURN = 'https://example.test/return';
    private const TOMAN_UUID = '00000000-0000-4000-8000-000000000042';
    private const TOMAN_STAGING = 'https://ipg-staging.toman.ir/payments';
    private const AQAYE = 'https://panel.aqayepardakht.ir';

    public function testAqayePardakhtUsesOnlyTheOfficialSandboxPathAndPin(): void
    {
        $transport = $this->createMock(JsonTransport::class);
        $transport->expects($this->exactly(2))->method('post')->willReturnCallback(
            function (string $url, array $parameters): JsonResponse {
                self::assertSame('sandbox', $parameters['pin']);
                self::assertSame(1200, $parameters['amount']);
                if ($url === self::AQAYE . '/api/v2/create') {
                    self::assertSame('GET', $parameters['callback_method']);
                    self::assertSame('o42', $parameters['invoice_id']);
                    self::assertSame(self::RETURN, $parameters['callback']);
                    return new JsonResponse(200, ['status' => 'success', 'transid' => 'test42']);
                }
                self::assertSame(self::AQAYE . '/api/v2/verify', $url);
                self::assertSame('test42', $parameters['transid']);
                return new JsonResponse(200, ['status' => 'success', 'code' => '1']);
            }
        );
        $gateway = new AqayePardakht($transport, Environment::SANDBOX, 'sandbox');
        $money = Money::fromOrder('1200', 'IRT');
        self::assertSame(self::AQAYE . '/startpay/sandbox/test42', $gateway->request($money, 'o42', self::RETURN)['redirect']);
        $return = $gateway->callback('GET', 'transid=test42&status=1&invoice_id=o42&tracking_number=123');
        self::assertSame(['authority' => 'test42', 'order' => 'o42'], $return);
        self::assertSame($return, $gateway->callback('POST', 'transid=test42&status=1&invoice_id=o42'));
        self::assertSame('test42', $gateway->verify($money, 'test42', $return['authority']));
    }

    public function testAqayePardakhtRejectsRealPinInSandboxAndSandboxPinInProduction(): void
    {
        $transport = $this->createMock(JsonTransport::class);
        $transport->expects(self::never())->method('post');
        foreach ([[Environment::SANDBOX, 'fixture_live'], [Environment::PRODUCTION, 'sandbox']] as [$environment, $pin]) {
            try {
                new AqayePardakht($transport, $environment, $pin);
                self::fail('Mixed payment environment');
            } catch (\IranPaymentGateways\Domain\PaymentError $e) {
                self::assertSame('invalid_credentials', $e->reason);
            }
        }
    }

    public function testTomanRequiresAuthenticatedPaymentDetailsBeforeVerification(): void
    {
        $transport = $this->createMock(JsonInquiryTransport::class);
        $base = ['uuid' => self::TOMAN_UUID, 'tracker_id' => 'order_42', 'amount' => 10000];
        $transport->expects($this->once())->method('get')->with(self::TOMAN_STAGING . '/' . self::TOMAN_UUID, ['Authorization' => 'Bearer fixture-token'])
            ->willReturn(new JsonResponse(200, $base + ['status' => 4]));
        $transport->expects($this->exactly(2))->method('post')->willReturnCallback(
            function (string $url, array $params, array $headers) use ($base): JsonResponse {
                self::assertSame(['Authorization' => 'Bearer fixture-token'], $headers);
                if ($url === self::TOMAN_STAGING) {
                    self::assertSame(['amount' => 10000, 'callback_url' => self::RETURN, 'tracker_id' => 'order_42'], $params);
                    return new JsonResponse(200, ['uuid' => self::TOMAN_UUID, 'tracker_id' => 'order_42']);
                }
                self::assertSame(self::TOMAN_STAGING . '/' . self::TOMAN_UUID . '/verify', $url);
                self::assertSame([], $params);
                return new JsonResponse(200, $base + ['status' => 5, 'reference_number' => '12345']);
            }
        );
        $gateway = new Toman($transport, Environment::SANDBOX, 'fixture-token');
        $money = Money::fromOrder('10000', 'IRR');
        self::assertSame(self::TOMAN_STAGING . '/' . self::TOMAN_UUID . '/redirect',
            $gateway->request($money, 'order_42', self::RETURN)['redirect']);
        self::assertSame('12345', $gateway->verify($money, self::TOMAN_UUID, 'order_42'));
    }

    public function testTomanDoesNotVerifyAnotherPayment(): void
    {
        $transport = $this->createMock(JsonInquiryTransport::class);
        $transport->expects(self::never())->method('post');
        $transport->expects(self::once())->method('get')->willReturn(new JsonResponse(200, [
            'uuid' => self::TOMAN_UUID, 'tracker_id' => 'other-order', 'amount' => 10000, 'status' => 4,
        ]));
        $gateway = new Toman($transport, Environment::SANDBOX, 'fixture-token');
        $this->expectExceptionMessage('receipt_mismatch');
        $gateway->verify(Money::fromOrder('10000', 'IRR'), self::TOMAN_UUID, 'order_42');
    }

    public function testPanaPalBindsHostedAuthorityAndVerifiesTomanAmount(): void
    {
        $transport = $this->createMock(FormTransport::class);
        $transport->expects($this->exactly(2))->method('postForm')->willReturnCallback(
            function (string $url, array $fields): JsonResponse {
                self::assertSame('fixture-merchant', $fields['MerchantID']);
                self::assertSame(1200, $fields['Amount']);
                if ($url === 'https://paanapardakht.com/webservice/rest/PaymentRequest') {
                    self::assertSame(42, $fields['InvoiceID']);
                    self::assertSame(self::RETURN, $fields['CallbackURL']);
                    return new JsonResponse(200, ['Status' => 100, 'PaymentUrl' => 'https://paanapardakht.com/startPay/token42']);
                }
                self::assertSame('https://paanapardakht.com/webservice/rest/PaymentVerification', $url);
                self::assertSame('token42', $fields['Authority']);
                return new JsonResponse(200, ['Status' => 100, 'RefID' => '123456', 'Amount' => 1200]);
            }
        );
        $gateway = new PanaPal($transport, 'fixture-merchant');
        $money = Money::fromOrder('1200', 'IRT');
        $payment = $gateway->request($money, 42, self::RETURN);
        self::assertSame('https://paanapardakht.com/startPay/token42', $payment['redirect']);
        $authority = $gateway->callback('POST', 'PaymentStatus=OK&Authority=token42');
        self::assertSame('123456', $gateway->verify($money, $payment['authority'], $authority));
    }

    public function testTabaPayUsesIsolatedPathsAndConfirmsTheExactRialAmount(): void
    {
        $transport = $this->createMock(MultipartTransport::class);
        $transport->expects($this->exactly(2))->method('postMultipart')->willReturnCallback(
            function (string $url, array $fields, array $headers): JsonResponse {
                self::assertSame(['Authorization' => 'Bearer ' . self::TOMAN_UUID], $headers);
                self::assertSame(120000, $fields['amount']);
                $reply = ['responseCode' => 1, 'status' => 'success', 'token' => self::TOMAN_UUID];
                if ($url === 'https://api.tabapay.ir/v1/sandbox/create') {
                    self::assertSame(self::RETURN, $fields['callbackURL']);
                    return new JsonResponse(200, $reply + ['url' => 'https://api.tabapay.ir/sandbox/pay/' . self::TOMAN_UUID]);
                }
                self::assertSame('https://api.tabapay.ir/v1/sandbox/verify', $url);
                self::assertSame(self::TOMAN_UUID, $fields['token']);
                return new JsonResponse(200, $reply + ['amount' => 120000, 'shaparakRefNumber' => '001111222233']);
            }
        );
        $gateway = new TabaPay($transport, Environment::SANDBOX, self::TOMAN_UUID);
        $money = Money::fromOrder('120000', 'IRR');
        $payment = $gateway->request($money, self::RETURN);
        self::assertSame('https://api.tabapay.ir/sandbox/pay/' . self::TOMAN_UUID, $payment['redirect']);
        self::assertSame('001111222233', $gateway->verify($money, $payment['authority'],
            'responseCode=1&status=success&amount=120000&token=' . self::TOMAN_UUID));
    }

    public function testPayPingBindsTheV3ReturnAndSettledReceipt(): void
    {
        $transport = $this->createMock(JsonTransport::class);
        $transport->expects($this->exactly(2))->method('post')->willReturnCallback(
            function (string $url, array $fields, array $headers): JsonResponse {
                self::assertSame(['Authorization' => 'Bearer fixture-token'], $headers);
                self::assertSame(1200, $fields['amount']);
                if ($url === 'https://api.payping.ir/v3/pay') {
                    self::assertSame('order42', $fields['clientRefId']);
                    self::assertSame(self::RETURN, $fields['returnUrl']);
                    return new JsonResponse(200, ['amount' => 1200, 'paymentCode' => 'C42', 'gatewayAmount' => 1232]);
                }
                self::assertSame('https://api.payping.ir/v3/pay/verify', $url);
                self::assertSame('C42', $fields['paymentCode']);
                self::assertSame(1000089, $fields['paymentRefId']);
                return new JsonResponse(200, ['amount' => 1200, 'clientRefId' => 'order42', 'code' => 'C42', 'paymentRefId' => 1000089]);
            }
        );
        $gateway = new PayPing($transport, 'fixture-token');
        $money = Money::fromOrder('1200', 'IRT');
        $payment = $gateway->request($money, 'order42', self::RETURN);
        self::assertSame('https://api.payping.ir/v3/pay/start/C42', $payment['redirect']);
        $callback = http_build_query(['status' => '1', 'data' => json_encode(
            ['amount' => 1200, 'clientRefId' => 'order42', 'paymentCode' => 'C42', 'paymentRefId' => 1000089], JSON_THROW_ON_ERROR
        )]);
        self::assertSame('1000089', $gateway->verify($money, $payment['authority'], 'order42', $callback));
    }

    public function testPayPingPendingVerificationDoesNotProduceAReceipt(): void
    {
        $transport = $this->createStub(JsonTransport::class);
        $transport->method('post')->willReturn(new JsonResponse(202, []));
        $gateway = new PayPing($transport, 'fixture-token');
        $callback = http_build_query(['status' => '1', 'data' => json_encode(
            ['amount' => 1200, 'clientRefId' => 'order42', 'paymentCode' => 'C42', 'paymentRefId' => 1000089], JSON_THROW_ON_ERROR
        )]);
        $this->expectExceptionMessage('provider_outcome_unconfirmed');
        $gateway->verify(Money::fromOrder('1200', 'IRT'), 'C42', 'order42', $callback);
    }
}
