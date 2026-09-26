<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class DuitkuClient
{
    public function pastikanSiap(): void
    {
        $this->merchantCode();
        $this->apiKey();
    }

    /** @param array<string, mixed> $payload
     *  @return array<string, mixed>
     */
    public function buatQris(array $payload): array
    {
        $merchantCode = $this->merchantCode();
        $apiKey = $this->apiKey();
        $payload['merchantCode'] = $merchantCode;
        $payload['signature'] = hash_hmac(
            'sha256',
            $merchantCode.$payload['merchantOrderId'].$payload['paymentAmount'],
            $apiKey,
        );

        return $this->postJson($this->merchantApiUrl().'/v2/inquiry', $payload);
    }

    /** @param array<string, mixed> $payload
     *  @return array<string, mixed>
     */
    public function buatPop(array $payload): array
    {
        $merchantCode = $this->merchantCode();
        $timestamp = (string) ((int) floor(microtime(true) * 1000));
        $signature = hash_hmac('sha256', $merchantCode.$timestamp, $this->apiKey());

        return $this->postJson($this->popApiUrl().'/api/merchant/createInvoice', $payload, [
            'x-duitku-signature' => $signature,
            'x-duitku-timestamp' => $timestamp,
            'x-duitku-merchantcode' => $merchantCode,
        ]);
    }

    /** @return array<string, mixed> */
    public function statusTransaksi(string $merchantOrderId): array
    {
        $merchantCode = $this->merchantCode();
        $payload = [
            'merchantCode' => $merchantCode,
            'merchantOrderId' => $merchantOrderId,
            'signature' => hash_hmac('sha256', $merchantCode.$merchantOrderId, $this->apiKey()),
        ];

        return $this->postJson($this->merchantApiUrl().'/transactionStatus', $payload);
    }

    public function signatureCallbackValid(string $merchantCode, string $amount, string $merchantOrderId, string $signature): bool
    {
        if (! hash_equals($this->merchantCode(), $merchantCode)) {
            return false;
        }

        $expected = hash_hmac('sha256', $merchantCode.$amount.$merchantOrderId, $this->apiKey());

        return hash_equals($expected, strtolower($signature));
    }

    private function merchantCode(): string
    {
        $value = trim((string) config('services.duitku.merchant_code'));
        if ($value === '') {
            throw new RuntimeException('Konfigurasi Duitku Merchant Code belum tersedia.');
        }

        return $value;
    }

    private function apiKey(): string
    {
        $value = trim((string) config('services.duitku.api_key'));
        if ($value === '') {
            throw new RuntimeException('Konfigurasi Duitku API Key belum tersedia.');
        }

        return $value;
    }

    private function merchantApiUrl(): string
    {
        return config('services.duitku.sandbox')
            ? 'https://sandbox.duitku.com/webapi/api/merchant'
            : 'https://passport.duitku.com/webapi/api/merchant';
    }

    private function popApiUrl(): string
    {
        return config('services.duitku.sandbox')
            ? 'https://api-sandbox.duitku.com'
            : 'https://api-prod.duitku.com';
    }

    /** @param array<string, mixed> $payload
     *  @param array<string, string> $headers
     *  @return array<string, mixed>
     */
    private function postJson(string $url, array $payload, array $headers = []): array
    {
        try {
            $response = Http::timeout(20)
                ->acceptJson()
                ->asJson()
                ->withHeaders($headers)
                ->post($url, $payload);
        } catch (ConnectionException $exception) {
            throw new DuitkuConnectionException('Tidak dapat memastikan jawaban Duitku. Periksa kembali status sebelum mencoba pembayaran baru.', previous: $exception);
        }

        $body = $response->json();
        if (! $response->successful() || ! is_array($body)) {
            throw new DuitkuResponseException('Duitku menolak permintaan pembayaran.', $response->status(), is_array($body) ? $body : []);
        }

        return $body;
    }
}

class DuitkuConnectionException extends RuntimeException
{
}

class DuitkuResponseException extends RuntimeException
{
    /** @param array<string, mixed> $responseBody */
    public function __construct(string $message, public readonly int $httpStatus, public readonly array $responseBody)
    {
        parent::__construct($message);
    }
}
