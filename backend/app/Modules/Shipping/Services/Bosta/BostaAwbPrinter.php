<?php

namespace App\Modules\Shipping\Services\Bosta;

use App\Modules\Shipping\Services\BostaService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BostaAwbPrinter
{
    private BostaService $service;

    public function __construct(BostaService $service)
    {
        $this->service = $service;
    }

    /**
     * Print mass waybills from Bosta.
     *
     * @param  array<int, string> $trackingNumbers
     * @param  string $type  AWB format: 'A4' or 'A6'
     * @param  string $lang  Language: 'ar' or 'en'
     * @return array{pdf: ?string, email_sent: bool, error: ?string}
     */
    public function printAwbs(array $trackingNumbers, string $type = 'A4', string $lang = 'ar'): array
    {
        if (empty($trackingNumbers)) {
            return ['pdf' => null, 'email_sent' => false, 'message' => null, 'error' => 'No tracking numbers provided'];
        }

        // Per Bosta docs: ≤50 trackings → returns the PDF (may be raw bytes or
        // base64 inside JSON). >50 → Bosta queues the file and emails it; the
        // response is JSON with success/message.
        $overLimit = count($trackingNumbers) > 50;

        $response = Http::withHeaders([
            'Authorization' => $this->service->authorizationValue(),
            // Allow JSON or PDF — Bosta picks one based on payload size.
            'Accept'        => 'application/pdf, application/json',
        ])->post("{$this->service->getBaseUrl()}/deliveries/mass-awb", [
            'trackingNumbers'  => implode(',', $trackingNumbers),
            'requestedAwbType' => $type,
            'lang'             => $lang,
        ]);

        if (!$response->successful()) {
            Log::warning('Bosta mass-awb PDF generation failed', [
                'tracking_numbers' => $trackingNumbers,
                'status'           => $response->status(),
                'body'             => substr($response->body(), 0, 500),
            ]);

            $errorMsg = null;
            $resJson  = $response->json();
            if (is_array($resJson) && !empty($resJson['message'])) {
                $errorMsg = $resJson['message'];
            }

            return [
                'pdf'        => null,
                'email_sent' => false,
                'message'    => null,
                'error'      => $errorMsg ?: "Bosta API error: HTTP {$response->status()}",
            ];
        }

        $rawBody     = $response->body();
        $contentType = strtolower((string) $response->header('Content-Type'));

        // 1) Raw PDF response — Content-Type is application/pdf, or body begins with %PDF
        if (str_contains($contentType, 'application/pdf') || (is_string($rawBody) && str_starts_with($rawBody, '%PDF'))) {
            return [
                'pdf'        => $rawBody,
                'email_sent' => false,
                'message'    => null,
                'error'      => null,
            ];
        }

        // 2) JSON envelope — could carry { pdf|base64|data } or { success, message } (>50)
        $json = $response->json();
        if (is_array($json)) {
            // Try common fields that may contain the PDF bytes/base64
            foreach (['pdf', 'base64', 'data', 'file', 'fileContent'] as $key) {
                $candidate = $json[$key] ?? null;
                if (is_string($candidate) && $candidate !== '') {
                    $decoded = self::tryDecodeBase64Pdf($candidate);
                    if ($decoded !== null) {
                        return [
                            'pdf'        => $decoded,
                            'email_sent' => false,
                            'message'    => null,
                            'error'      => null,
                        ];
                    }
                }
            }

            // Bosta success/message envelope (>50 trackings → email)
            $successFlag = $json['success'] ?? null;
            $message     = $json['message'] ?? $json['msg'] ?? null;
            if ($successFlag !== false && ($overLimit || is_string($message))) {
                return [
                    'pdf'        => null,
                    'email_sent' => true,
                    'message'    => is_string($message) ? $message : null,
                    'error'      => null,
                ];
            }

            if ($successFlag === false) {
                $errMsg = is_string($message) ? $message : 'Bosta rejected mass-awb request';
                Log::warning('Bosta mass-awb success=false', ['body' => $json]);
                return [
                    'pdf'        => null,
                    'email_sent' => false,
                    'message'    => null,
                    'error'      => $errMsg,
                ];
            }
        }

        // 3) Plain base64 string in the body (no JSON wrapper)
        if (is_string($rawBody) && $rawBody !== '') {
            $decoded = self::tryDecodeBase64Pdf($rawBody);
            if ($decoded !== null) {
                return [
                    'pdf'        => $decoded,
                    'email_sent' => false,
                    'message'    => null,
                    'error'      => null,
                ];
            }
        }

        // Fallback: when >50 we assume email, otherwise return the raw body as a best-effort PDF.
        if ($overLimit) {
            return [
                'pdf'        => null,
                'email_sent' => true,
                'message'    => 'AWB file will be emailed by Bosta.',
                'error'      => null,
            ];
        }

        return [
            'pdf'        => $rawBody,
            'email_sent' => false,
            'message'    => null,
            'error'      => null,
        ];
    }

    /**
     * Try to decode a string that may be a base64-encoded PDF (with or without
     * a "data:application/pdf;base64," prefix). Returns the raw PDF bytes or
     * null if the string is not valid base64 PDF.
     */
    public static function tryDecodeBase64Pdf(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        // Strip data-URI prefix when present
        if (preg_match('#^data:application/pdf;base64,#i', $value)) {
            $value = preg_replace('#^data:application/pdf;base64,#i', '', $value);
        }

        // Whitespace inside base64 payloads is common from line-wrapped responses
        $clean = preg_replace('/\s+/', '', $value);
        if ($clean === '' || $clean === null) {
            return null;
        }

        if (!preg_match('/^[A-Za-z0-9+\/=]+$/', $clean)) {
            return null;
        }

        $decoded = base64_decode($clean, true);
        if ($decoded === false || $decoded === '') {
            return null;
        }

        if (!str_starts_with($decoded, '%PDF')) {
            return null;
        }

        return $decoded;
    }
}
