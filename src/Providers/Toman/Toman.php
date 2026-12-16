<?php

declare(strict_types=1);

namespace IranPaymentGateways\Providers\Toman;

use IranPaymentGateways\Contracts\JsonInquiryTransport;
use IranPaymentGateways\Domain\CallbackUrl;
use IranPaymentGateways\Domain\Environment;
use IranPaymentGateways\Domain\JsonResponse;
use IranPaymentGateways\Domain\Money;
use IranPaymentGateways\Domain\PaymentError;

final class Toman
{
    private readonly string $payments;

    public function __construct(
        private readonly JsonInquiryTransport $transport,
        Environment $environment,
        #[\SensitiveParameter] private readonly string $bearer,
    ) {
        if (!preg_match('/\A[A-Za-z0-9._~+\/-]{1,4096}={0,2}\z/D', $bearer)) {
            throw new PaymentError('invalid_credentials');
        }
        $this->payments = self::payments($environment);
    }

    /** @return list<string> */
    public static function endpoints(Environment $environment, ?string $authority = null): array
    {
        $base = self::payments($environment);
        if ($authority === null) {
            return [$base];
        }
        $payment = $base . '/' . self::authority($authority);
        return [$base, $payment, $payment . '/verify'];
    }

    /** @return array{authority: string, redirect: string} */
    public function request(Money $money, string $attempt, string $callback): array
    {
        CallbackUrl::requireHttps($callback);
        $response = $this->accepted($this->transport->post($this->payments, [
            'amount' => $money->integerRials(PHP_INT_MAX),
            'callback_url' => $callback,
            'tracker_id' => $this->tracker($attempt),
        ], $this->headers()));
        if (($response['tracker_id'] ?? null) !== $attempt) {
            throw new PaymentError('reference_mismatch');
        }
        $authority = self::authority($response['uuid'] ?? null);
        return ['authority' => $authority, 'redirect' => $this->payments . '/' . $authority . '/redirect'];
    }

    public function verify(Money $money, string $authority, string $tracker): string
    {
        $authority = self::authority($authority);
        $tracker = $this->tracker($tracker);
        $detail = $this->payments . '/' . $authority;
        $amount = $money->integerRials(PHP_INT_MAX);
        $headers = $this->headers();

        // Toman's authenticated details endpoint precedes the state-changing verify.
        $payment = $this->accepted($this->transport->get($detail, $headers));
        $this->bind($payment, $authority, $tracker, $amount);
        $status = $payment['status'] ?? null;
        if ($status === 4) {
            $payment = $this->accepted($this->transport->post($detail . '/verify', [], $headers));
            $this->bind($payment, $authority, $tracker, $amount);
        }
        if (($payment['status'] ?? null) !== 5) {
            throw new PaymentError('provider_outcome_unconfirmed');
        }

        $reference = $payment['reference_number'] ?? null;
        if (!is_string($reference) || !preg_match('/\A[0-9]{1,32}\z/D', $reference) || trim($reference, '0') === '') {
            throw new PaymentError('unbound_receipt');
        }
        return $reference;
    }

    private function bind(array $payment, string $authority, string $tracker, int $amount): void
    {
        if (($payment['uuid'] ?? null) !== $authority || ($payment['tracker_id'] ?? null) !== $tracker
            || ($payment['amount'] ?? null) !== $amount) {
            throw new PaymentError('receipt_mismatch');
        }
    }

    private function accepted(JsonResponse $response): array
    {
        if ($response->status !== 200) {
            throw new PaymentError('provider_outcome_unconfirmed');
        }
        return $response->body;
    }

    /** @return array{Authorization: string} */
    private function headers(): array
    {
        return ['Authorization' => 'Bearer ' . $this->bearer];
    }

    private static function payments(Environment $environment): string
    {
        return $environment === Environment::PRODUCTION
            ? 'https://ipg.toman.ir/payments' : 'https://ipg-staging.toman.ir/payments';
    }

    private static function authority(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/D', $value)) {
            throw new PaymentError('invalid_authority');
        }
        return $value;
    }

    private function tracker(string $value): string
    {
        if (!preg_match('/\A[A-Za-z0-9_-]{1,50}\z/D', $value)) {
            throw new PaymentError('invalid_request_reference');
        }
        return $value;
    }
}
