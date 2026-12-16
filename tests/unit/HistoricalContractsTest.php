<?php

declare(strict_types=1);

use IranPaymentGateways\Contracts\JsonTransport;
use IranPaymentGateways\Contracts\SoapTransport;
use IranPaymentGateways\Domain\JsonResponse;
use IranPaymentGateways\Domain\Money;
use IranPaymentGateways\Providers\Damavand\Damavand;
use IranPaymentGateways\Providers\Mellat\Mellat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HistoricalContractsTest extends TestCase
{
    private const RETURN = 'https://example.test/return';
    private const AUTHORITY = 'abc0123456789abcdef0123456789abcd';

    public function testDamavandChecksumHandoffAndConfirmation(): void
    {
        $transport = $this->createMock(JsonTransport::class);
        $transport->expects($this->exactly(2))->method('post')->willReturnCallback(
            function (string $url, array $fields): JsonResponse {
                if ($url === 'https://ecd.shaparak.ir/ipg_ecd/PayRequest') {
                    self::assertSame([
                        'TerminalNumber' => '12345', 'BuyID' => 'order01', 'Amount' => 10000,
                        'Date' => '2026/12/16', 'Time' => '13:22', 'RedirectURL' => self::RETURN,
                        'Language' => 'fa', 'CheckSum' => hash('sha1', '12345order01100002026/12/1613:22https://example.test/returnfixture-key'),
                    ], $fields);
                    return new JsonResponse(200, ['State' => 1, 'Res' => self::AUTHORITY, 'ErrorCode' => '']);
                }
                self::assertSame('https://ecd.shaparak.ir/ipg_ecd/PayConfirmation', $url);
                self::assertSame(['Token' => self::AUTHORITY], $fields);
                return new JsonResponse(200, ['State' => 1, 'Res' => 'order01', 'ErrorCode' => '']);
            }
        );
        $gateway = new Damavand($transport, '12345', 'fixture-key');
        $amount = Money::fromOrder('10000', 'IRR');
        $authority = $gateway->request($amount, 'order01', new DateTimeImmutable('2026-12-16T13:22:05+03:30'), self::RETURN);
        self::assertSame([
            'url' => 'https://ecd.shaparak.ir/ipg_ecd/PayStart', 'fields' => ['Token' => self::AUTHORITY],
        ], $gateway->handoff($authority));
        self::assertSame('order01', $gateway->confirm($amount, $authority, 'order01', [
            'State' => '1', 'Amount' => '10000', 'BuyID' => 'order01', 'Token' => self::AUTHORITY,
            'ReferenceNumber' => '123456789012',
        ]));
    }

    public function testDamavandRejectsChangedAmountBeforeConfirmation(): void
    {
        $transport = $this->createMock(JsonTransport::class);
        $transport->expects(self::never())->method('post');
        $gateway = new Damavand($transport, '12345', 'fixture-key');
        $this->expectExceptionMessage('reference_mismatch');
        $gateway->confirm(Money::fromOrder('10000', 'IRR'), self::AUTHORITY, 'order01', [
            'State' => '1', 'Amount' => '10001', 'BuyID' => 'order01', 'Token' => self::AUTHORITY,
        ]);
    }

    public function testMellatBindsSoapOperationsAndFormDestination(): void
    {
        $transport = $this->createMock(SoapTransport::class);
        $calls = [];
        $transport->expects($this->exactly(3))->method('call')->willReturnCallback(
            function (string $wsdl, string $method, array $params) use (&$calls): string {
                $calls[] = [$method, $params['orderId']];
                self::assertSame('https://bpm.shaparak.ir/pgwchannel/services/pgw?wsdl', $wsdl);
                self::assertSame(12345, $params['terminalId']);
                if ($method === 'bpPayRequest') {
                    self::assertSame(10000, $params['amount']);
                    self::assertSame('20261216', $params['localDate']);
                    self::assertSame('132205', $params['localTime']);
                    self::assertSame(self::RETURN, $params['callBackUrl']);
                    return '0, ' . self::AUTHORITY;
                }
                self::assertSame(50, $params['saleOrderId']);
                self::assertSame(174285, $params['saleReferenceId']);
                return '0';
            }
        );
        $gateway = new Mellat($transport, 12345, 'fixture', 'fixture-key');
        $authority = $gateway->request(Money::fromOrder('1000', 'IRT'), 50, new DateTimeImmutable('2026-12-16T13:22:05+03:30'), self::RETURN);
        self::assertSame([
            'url' => 'https://bpm.shaparak.ir/pgwchannel/startpay.mellat', 'fields' => ['RefId' => self::AUTHORITY],
        ], $gateway->handoff($authority));
        self::assertSame('174285', $gateway->verifyAndSettle(50, $authority, 51, 52,
            'ResCode=0&SaleOrderId=50&SaleReferenceId=174285&RefId=' . self::AUTHORITY));
        self::assertSame([['bpPayRequest', 50], ['bpVerifyRequest', 51], ['bpSettleRequest', 52]], $calls);
    }

    #[DataProvider('mellatFailures')]
    public function testMellatDoesNotTreatProviderFailureAsSuccess(array $results, string $error): void
    {
        $transport = $this->createMock(SoapTransport::class);
        $transport->expects($this->exactly(count($results)))->method('call')->willReturn(...$results);
        $gateway = new Mellat($transport, 12345, 'fixture', 'fixture-key');
        $this->expectExceptionMessage($error);
        $gateway->verifyAndSettle(50, self::AUTHORITY, 51, 52, 'ResCode=0&SaleOrderId=50&SaleReferenceId=174285&RefId=' . self::AUTHORITY);
    }

    public static function mellatFailures(): array
    {
        return [
            [['43'], 'provider_verification_unconfirmed'],
            [['0', '61'], 'provider_settlement_unconfirmed'],
        ];
    }
}
