<?php

declare(strict_types=1);

namespace IranPaymentGateways\Providers\ZarinPal;

use IranPaymentGateways\Contracts\JsonTransport;
use IranPaymentGateways\Domain\Environment;
use IranPaymentGateways\Domain\JsonResponse;
use IranPaymentGateways\Domain\Money;
use IranPaymentGateways\Domain\PaymentError;

final class ZarinPal
{
    public const API_VERSION = 'v4';
    private const PRODUCTION = 'https://payment.zarinpal.com';
    private const SANDBOX = 'https://sandbox.zarinpal.com';
    public const MAX_AMOUNT_IRR = 1000000000;
    private readonly string $host;

    public function __construct(
        private readonly JsonTransport $transport,
        private readonly Environment $environment,
        #[\SensitiveParameter] private readonly string $merchantId,
    ) {
        if (!preg_match('/\A[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}\z/iD', $merchantId)) {
            throw new PaymentError('invalid_credentials');
        }
        $this->host = self::host($environment);
    }

    /** @return list<string> */
    public static function endpoints(Environment $environment): array
    {
        $host = self::host($environment);
        return [$host . '/pg/v4/payment/request.json', $host . '/pg/v4/payment/verify.json'];
    }

    public function request(Money $money, string $callback, string $description): string
    {
        // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- The pure provider protocol runs without WordPress.
        $callbackParts = parse_url($callback);
        if ($callbackParts === false || ($callbackParts['scheme'] ?? null) !== 'https'
            || empty($callbackParts['host'])
            || isset($callbackParts['user']) || isset($callbackParts['fragment'])
            || !filter_var($callback, FILTER_VALIDATE_URL)) {
            throw new PaymentError('invalid_callback_url');
        }
        if ($description === '' || strlen($description) > 500 || !preg_match('//u', $description)) {
            throw new PaymentError('invalid_description');
        }

        $response = $this->transport->post(self::endpoints($this->environment)[0], [
            'merchant_id' => $this->merchantId,
            'amount' => $money->integerRials(self::MAX_AMOUNT_IRR),
            'currency' => 'IRR',
            'description' => $description,
            'callback_url' => $callback,
        ]);
        $data = $this->requireCode($response, [100]);
        return $this->authority($data['authority'] ?? null);
    }

    public function redirect(string $authority): string
    {
        return $this->host . '/pg/StartPay/' . $this->authority($authority);
    }

    /**
     * Parse the raw query so repeated fields cannot be collapsed by PHP.
     * A reported outcome is a verification hint only.
     *
     * @return array{authority: string, status: 'OK'|'NOK'}
     */
    public function callback(string $method, string $query): array
    {
        return self::parseCallback($this->environment, $method, $query);
    }

    /** @return array{authority: string, status: 'OK'|'NOK'} */
    public static function parseCallback(Environment $environment, string $method, string $query): array
    {
        if ($method !== 'GET' || strlen($query) > 2048) {
            throw new PaymentError('invalid_callback');
        }
        $fields = [];
        foreach (explode('&', $query) as $part) {
            [$key, $value] = array_pad(explode('=', $part, 2), 2, '');
            $key = urldecode($key);
            if (preg_match('/\A(?:Authority|Status)\[/iD', $key)) {
                throw new PaymentError('invalid_callback');
            }
            if (!in_array($key, ['Authority', 'Status'], true)) {
                continue;
            }
            if (isset($fields[$key])) {
                throw new PaymentError('invalid_callback');
            }
            $fields[$key] = urldecode($value);
        }
        if (!in_array($fields['Status'] ?? null, ['OK', 'NOK'], true)) {
            throw new PaymentError('invalid_callback');
        }
        return ['authority' => self::validateAuthority($environment, $fields['Authority'] ?? null), 'status' => $fields['Status']];
    }

    public function verify(Money $money, string $storedAuthority, string $returnedAuthority): VerifiedReceipt
    {
        $storedAuthority = $this->authority($storedAuthority);
        if (!hash_equals($storedAuthority, $this->authority($returnedAuthority))) {
            throw new PaymentError('reference_mismatch');
        }
        $rials = $money->integerRials(self::MAX_AMOUNT_IRR);
        $response = $this->transport->post(self::endpoints($this->environment)[1], [
            'merchant_id' => $this->merchantId,
            'amount' => $rials,
            'authority' => $storedAuthority,
        ]);
        $data = $this->requireCode($response, [100, 101]);

        $reference = $data['ref_id'] ?? null;
        if ((!is_int($reference) && !is_string($reference)) || !preg_match('/\A[1-9][0-9]{0,24}\z/D', (string) $reference)) {
            throw new PaymentError('unbound_receipt');
        }
        if (array_key_exists('amount', $data) && $data['amount'] !== $rials && $data['amount'] !== (string) $rials) {
            throw new PaymentError('amount_mismatch');
        }
        return new VerifiedReceipt($this->environment, $storedAuthority, (string) $reference, $money, $data['code'] === 101);
    }

    private static function host(Environment $environment): string
    {
        return $environment === Environment::PRODUCTION ? self::PRODUCTION : self::SANDBOX;
    }

    private function authority(mixed $value): string
    {
        return self::validateAuthority($this->environment, $value);
    }

    private static function validateAuthority(Environment $environment, mixed $value): string
    {
        $prefix = $environment === Environment::PRODUCTION ? 'A' : 'S';
        if (!is_string($value) || !preg_match('/\A' . $prefix . '[A-Za-z0-9]{35}\z/D', $value)) {
            throw new PaymentError('invalid_authority');
        }
        return $value;
    }

    /** @param list<int> $codes
     * @return array<string, mixed>
     */
    private function requireCode(JsonResponse $response, array $codes): array
    {
        $data = $response->body['data'] ?? null;
        $errors = $response->body['errors'] ?? null;
        $errorCode = is_array($errors) ? ($errors['code'] ?? null) : null;
        if ($errors !== [] || !is_array($data) || !in_array($data['code'] ?? null, $codes, true) || $response->status !== 200) {
            $code = $errorCode ?? (is_array($data) ? ($data['code'] ?? null) : null);
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Normalized exception with an integer diagnostic code.
            throw new PaymentError('provider_outcome_unconfirmed', is_int($code) ? $code : null);
        }
        return $data;
    }
}
