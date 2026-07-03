<?php

namespace App\Modules\Shipping\Services\Bosta;

use App\Modules\Shipping\Services\BostaService;
use Illuminate\Support\Facades\Http;

class BostaHttpClient
{
    private BostaService $service;

    public function __construct(BostaService $service)
    {
        $this->service = $service;
    }

    public function authorizationValue(): string
    {
        $key = $this->service->getApiKey();
        if ($key === '') {
            return '';
        }
        if (config('bosta.authorization_bearer')) {
            return 'Bearer ' . $key;
        }

        return $key;
    }

    public function jsonEncodeFlags(): int
    {
        $flags = JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;
        if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
            $flags |= JSON_INVALID_UTF8_SUBSTITUTE;
        }

        return $flags;
    }

    public function bostaApiHost(): string
    {
        if (preg_match('#^(https?://[^/]+)#i', $this->service->getBaseUrl(), $m)) {
            return rtrim($m[1], '/');
        }

        return 'https://app.bosta.co';
    }

    public function postCreateDelivery(array $payload, string $apiVersion): \Illuminate\Http\Client\Response
    {
        $apiVer = rawurlencode(trim($apiVersion));

        try {
            $json = json_encode($payload, $this->jsonEncodeFlags());
        } catch (\JsonException $e) {
            throw new \RuntimeException('Bosta: failed to encode request JSON — ' . $e->getMessage(), 0, $e);
        }

        return Http::timeout(45)->withHeaders([
            'Authorization' => $this->authorizationValue(),
            'Content-Type'    => 'application/json',
            'Accept'          => 'application/json',
        ])->withBody($json, 'application/json')->post("{$this->service->getBaseUrl()}/deliveries?apiVersion={$apiVer}");
    }

    public function isRetryable(int $statusCode, array $body): bool
    {
        $msg = $body['message'] ?? '';
        $msgStr = is_string($msg) ? $msg : json_encode($msg, JSON_UNESCAPED_UNICODE);

        return in_array($statusCode, [408, 429, 500, 502, 503, 504], true)
            || str_contains($msgStr, 'timeout')
            || str_contains($msgStr, 'rate limit');
    }

    public function isNetworkError(\Exception $e): bool
    {
        return str_contains($e->getMessage(), 'cURL')
            || str_contains($e->getMessage(), 'connection')
            || str_contains($e->getMessage(), 'timeout');
    }

    public function shouldRetryCreateWithAlternateApiVersion(string $message): bool
    {
        $m = mb_strtolower($message);

        return str_contains($m, 'packagetype')
            || str_contains($m, 'specs.')
            || str_contains($m, 'district')
            || str_contains($m, 'zone')
            || str_contains($m, 'city')
            || str_contains($m, 'address')
            || str_contains($m, 'businessreference')
            || str_contains($m, 'uniquebusinessreference');
    }
}
