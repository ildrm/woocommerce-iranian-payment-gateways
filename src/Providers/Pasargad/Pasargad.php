<?php

declare(strict_types=1);

namespace IranPaymentGateways\Providers\Pasargad;

use IranPaymentGateways\Contracts\JsonTransport;
use IranPaymentGateways\Domain\JsonResponse;
use IranPaymentGateways\Domain\CallbackUrl;
use IranPaymentGateways\Domain\Money;
use IranPaymentGateways\Domain\PaymentError;

final class Pasargad
{
    private const HOST = 'https://pep.shaparak.ir/dorsa1/';
    private const TOKEN = self::HOST . 'token/getToken';
    private const PURCHASE = self::HOST . 'api/payment/purchase';
    private const VERIFY = self::HOST . 'api/payment/verify-payment';
    private const CONFIRM = self::HOST . 'api/payment/confirm-transactions';

    public function __construct(
        private readonly JsonTransport $transport,
        #[\SensitiveParameter] private readonly string $username,
        #[\SensitiveParameter] private readonly string $password,
        private readonly int $terminal,
    ) {
        if ($username === '' || $password === '' || strlen($username) > 160 || strlen($password) > 256 || $terminal < 1) {
            throw new PaymentError('invalid_credentials');
        }
    }

    /** @return list<string> */
    public static function endpoints(): array
    {
        return [self::TOKEN, self::PURCHASE, self::VERIFY, self::CONFIRM];
    }

    /** @return array{authority: string, redirect: string} */
    public function request(Money $money, string $invoice, string $invoiceDate, string $callback): array
    {
        $invoice = $this->invoice($invoice);
        $rials = $money->integerRials(PHP_INT_MAX);
        if (!preg_match('~\A[0-9]{4}/[0-9]{2}/[0-9]{2}\z~D', $invoiceDate)) {
            throw new PaymentError('invalid_request');
        }
        CallbackUrl::requireHttps($callback);
        $result = $this->accepted($this->transport->post(self::PURCHASE, [
            'invoice' => $invoice,
            'invoiceDate' => $invoiceDate,
            'amount' => $rials,
            'callbackApi' => $callback,
            'serviceCode' => '8',
            'serviceType' => 'PURCHASE',
            'terminalNumber' => $this->terminal,
        ], $this->headers()));
        $data = $result['data'] ?? null;
        if (!is_array($data)) {
            throw new PaymentError('invalid_response');
        }
        $authority = $this->authority($data['urlId'] ?? null);
        $redirect = self::HOST . $authority;
        if (($data['url'] ?? null) !== $redirect) {
            throw new PaymentError('unapproved_redirect');
        }
        return ['authority' => $authority, 'redirect' => $redirect];
    }

    /**
     * Called with the invoice and token from the merchant's persisted attempt.
     * The browser return only schedules this operation.
     */
    public function verifyAndConfirm(Money $money, string $invoice, string $authority): string
    {
        $claim = ['invoice' => $this->invoice($invoice), 'urlId' => $this->authority($authority)];
        $rials = $money->integerRials(PHP_INT_MAX);
        $headers = $this->headers();
        $verified = $this->receipt($this->transport->post(self::VERIFY, $claim, $headers), $invoice, $rials);
        $confirmed = $this->receipt($this->transport->post(self::CONFIRM, $claim, $headers), $invoice, $rials);
        if (!hash_equals($verified, $confirmed)) {
            throw new PaymentError('reference_mismatch');
        }
        return $confirmed;
    }

    /** @return array{Authorization: string} */
    private function headers(): array
    {
        $result = $this->accepted($this->transport->post(self::TOKEN, [
            'username' => $this->username,
            'password' => $this->password,
        ]));
        $token = $result['token'] ?? null;
        if (!is_string($token) || !preg_match('/\A[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+){2}\z/D', $token) || strlen($token) > 4096) {
            throw new PaymentError('invalid_credentials');
        }
        return ['Authorization' => 'Bearer ' . $token];
    }

    private function accepted(JsonResponse $response): array
    {
        if ($response->status !== 200 || ($response->body['resultCode'] ?? null) !== 0) {
            throw new PaymentError('provider_outcome_unconfirmed');
        }
        return $response->body;
    }

    private function receipt(JsonResponse $response, string $invoice, int $rials): string
    {
        $data = $this->accepted($response)['data'] ?? null;
        if (!is_array($data) || ($data['invoice'] ?? null) !== $invoice || ($data['amount'] ?? null) !== $rials) {
            throw new PaymentError('receipt_mismatch');
        }
        $reference = $data['referenceNumber'] ?? null;
        if (!is_string($reference) || !preg_match('/\A[0-9]{1,32}\z/D', $reference) || trim($reference, '0') === '') {
            throw new PaymentError('unbound_receipt');
        }
        return $reference;
    }

    private function authority(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/\A[A-Za-z0-9]{16,128}\z/D', $value)) {
            throw new PaymentError('invalid_authority');
        }
        return $value;
    }

    private function invoice(string $invoice): string
    {
        if (!preg_match('/\A[A-Za-z0-9_-]{1,50}\z/D', $invoice)) {
            throw new PaymentError('invalid_request_reference');
        }
        return $invoice;
    }
}
