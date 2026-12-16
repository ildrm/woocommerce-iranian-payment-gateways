<?php

declare(strict_types=1);

namespace IranPaymentGateways\Providers\Mellat;

use IranPaymentGateways\Contracts\SoapTransport;
use IranPaymentGateways\Domain\CallbackFields;
use IranPaymentGateways\Domain\CallbackUrl;
use IranPaymentGateways\Domain\Money;
use IranPaymentGateways\Domain\PaymentError;

final class Mellat
{
    private const WSDL = 'https://bpm.shaparak.ir/pgwchannel/services/pgw?wsdl';
    private const HANDOFF = 'https://bpm.shaparak.ir/pgwchannel/startpay.mellat';

    public function __construct(
        private readonly SoapTransport $transport,
        private readonly int $terminal,
        #[\SensitiveParameter] private readonly string $username,
        #[\SensitiveParameter] private readonly string $password,
    ) {
        if ($terminal < 1 || $username === '' || $password === '' || strlen($username) > 160 || strlen($password) > 256) {
            throw new PaymentError('invalid_credentials');
        }
    }

    public function request(Money $money, int $saleOrder, \DateTimeImmutable $clock, string $callback): string
    {
        if ($saleOrder < 1) {
            throw new PaymentError('invalid_request_reference');
        }
        CallbackUrl::requireHttps($callback);
        $reply = $this->transport->call(self::WSDL, 'bpPayRequest', $this->credentials() + [
            'orderId' => $saleOrder,
            'amount' => $money->integerRials(PHP_INT_MAX),
            'localDate' => $clock->format('Ymd'),
            'localTime' => $clock->format('His'),
            'additionalData' => '',
            'callBackUrl' => $callback,
            'payerId' => 0,
        ]);
        if (!preg_match('/\A0, ?([A-Za-z0-9]{10,128})\z/D', $reply, $matches)) {
            throw new PaymentError('provider_outcome_unconfirmed');
        }
        return $matches[1];
    }

    /** @return array{url: string, fields: array{RefId: string}} */
    public function handoff(string $authority): array
    {
        if (!preg_match('/\A[A-Za-z0-9]{10,128}\z/D', $authority)) {
            throw new PaymentError('invalid_authority');
        }
        return ['url' => self::HANDOFF, 'fields' => ['RefId' => $authority]];
    }

    public function verifyAndSettle(int $saleOrder, string $storedAuthority, int $verifyOrder, int $settleOrder, string $postBody): string
    {
        if (min($saleOrder, $verifyOrder, $settleOrder) < 1 || count(array_unique([$saleOrder, $verifyOrder, $settleOrder])) !== 3) {
            throw new PaymentError('invalid_request_reference');
        }
        $this->handoff($storedAuthority);
        $fields = CallbackFields::read($postBody, ['RefId', 'ResCode', 'SaleOrderId', 'SaleReferenceId']);
        $ref = $fields['SaleReferenceId'] ?? '';
        if (($fields['ResCode'] ?? null) !== '0' || ($fields['SaleOrderId'] ?? null) !== (string) $saleOrder
            || !hash_equals($storedAuthority, $fields['RefId'] ?? '') || !preg_match('/\A[1-9][0-9]{0,18}\z/D', $ref)
            || (string) (int) $ref !== $ref) {
            throw new PaymentError('reference_mismatch');
        }
        $sale = $this->credentials() + ['saleOrderId' => $saleOrder, 'saleReferenceId' => (int) $ref];
        $verification = $this->transport->call(self::WSDL, 'bpVerifyRequest', $sale + ['orderId' => $verifyOrder]);
        if ($verification !== '0') {
            throw new PaymentError('provider_verification_unconfirmed');
        }
        $settlement = $this->transport->call(self::WSDL, 'bpSettleRequest', $sale + ['orderId' => $settleOrder]);
        if ($settlement !== '0') {
            throw new PaymentError('provider_settlement_unconfirmed');
        }
        return $ref;
    }

    /** @return array{terminalId: int, userName: string, userPassword: string} */
    private function credentials(): array
    {
        return ['terminalId' => $this->terminal, 'userName' => $this->username, 'userPassword' => $this->password];
    }
}
