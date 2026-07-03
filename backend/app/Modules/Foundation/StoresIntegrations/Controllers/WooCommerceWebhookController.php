<?php

namespace App\Modules\Foundation\StoresIntegrations\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Foundation\StoresIntegrations\Models\Store;
use App\Modules\Foundation\StoresIntegrations\Services\WooCommerceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WooCommerceWebhookController extends Controller
{
    public function handle(Request $request, WooCommerceService $service)
    {
        // Get the signature from the header
        $incomingSignature = trim((string) $request->header('X-WC-Webhook-Signature', ''));

        Log::info('WooCommerce webhook received', [
            'incoming_signature' => $incomingSignature,
            'signature_length' => strlen($incomingSignature),
            'headers' => $request->headers->all(),
        ]);

        if ($incomingSignature === '') {
            Log::warning('WooCommerce webhook missing signature header');
            return response()->json([
                'message' => 'Missing WooCommerce webhook signature header.',
            ], 401);
        }

        // Get the raw payload
        $payload = $request->getContent();

        Log::info('WooCommerce webhook payload', [
            'payload_length' => strlen($payload),
            'payload_preview' => substr($payload, 0, 200),
        ]);

        if (empty($payload)) {
            Log::warning('WooCommerce webhook empty payload');
            return response()->json([
                'message' => 'Empty webhook payload.',
            ], 400);
        }

        // Get all active stores with WooCommerce webhook secrets
        $stores = Store::where('is_active', true)
            ->whereNotNull('woocommerce_webhook_secret')
            ->where('woocommerce_webhook_secret', '!=', '')
            ->get();

        Log::info('WooCommerce stores found for verification', [
            'total_stores' => $stores->count(),
            'store_ids' => $stores->pluck('id')->toArray(),
        ]);

        if ($stores->isEmpty()) {
            Log::warning('WooCommerce webhook received but no stores configured', [
                'signature' => substr($incomingSignature, 0, 20) . '...',
            ]);

            return response()->json([
                'message' => 'No stores configured for WooCommerce webhooks.',
            ], 404);
        }

        // Try to verify signature against each store
        $matchedStore = null;

        foreach ($stores as $store) {
            $secret = $store->woocommerce_webhook_secret;

            // Mask secret for logging (show first 4 and last 4 chars)
            $maskedSecret = strlen($secret) > 8 
                ? substr($secret, 0, 4) . '****' . substr($secret, -4)
                : '****';

            Log::info('Verifying signature for store', [
                'store_id' => $store->id,
                'store_name' => $store->name,
                'secret_masked' => $maskedSecret,
                'secret_length' => strlen($secret),
            ]);

            // Calculate HMAC-SHA256 signature
            $expectedSignature = base64_encode(hash_hmac('sha256', $payload, $secret, true));

            Log::info('Signature comparison', [
                'store_id' => $store->id,
                'incoming_signature' => $incomingSignature,
                'expected_signature' => $expectedSignature,
                'signatures_match' => hash_equals($expectedSignature, $incomingSignature),
            ]);

            // Use hash_equals for timing-attack safe comparison
            if (hash_equals($expectedSignature, $incomingSignature)) {
                $matchedStore = $store;
                Log::info('Signature verified successfully', [
                    'store_id' => $store->id,
                    'store_name' => $store->name,
                ]);
                break;
            }
        }

        if (!$matchedStore) {
            Log::warning('WooCommerce webhook signature verification failed', [
                'incoming_signature' => $incomingSignature,
                'stores_checked' => $stores->count(),
                'all_expected_signatures' => $stores->map(function($s) use ($payload) {
                    return [
                        'store_id' => $s->id,
                        'expected' => base64_encode(hash_hmac('sha256', $payload, $s->woocommerce_webhook_secret, true)),
                    ];
                })->toArray(),
            ]);

            return response()->json([
                'message' => 'Webhook signature verification failed.',
            ], 401);
        }

        // Signature verified - process the webhook
        try {
            $result = $service->importWebhookPayload($matchedStore, $request->all());

            Log::info('WooCommerce webhook processed successfully', [
                'store_id' => $matchedStore->id,
                'store_name' => $matchedStore->name,
                'order_number' => $result['order_number'] ?? 'N/A',
            ]);

            return response()->json([
                'message' => 'WooCommerce webhook processed successfully.',
                'data' => $result,
            ]);
        } catch (\Throwable $e) {
            Log::error('WooCommerce webhook processing failed', [
                'store_id' => $matchedStore->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            report($e);

            // Return 200 to prevent webhook retries
            return response()->json([
                'message' => 'Webhook received but processing failed.',
                'error' => app()->isLocal() ? $e->getMessage() : 'Internal error',
            ], 200);
        }
    }
}
