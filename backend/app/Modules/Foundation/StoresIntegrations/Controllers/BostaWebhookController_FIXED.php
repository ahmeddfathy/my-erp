<?php

namespace App\Modules\Foundation\StoresIntegrations\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Shipping\Models\Shipment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class BostaWebhookController extends Controller
{
    /**
     * Handle Bosta webhook
     * ✅ FIXED: Use timing-safe comparison
     */
    public function handle(Request $request)
    {
        $authHeader = $request->header('Authorization');
        $webhookSecret = config('services.bosta.webhook_secret');

        // ✅ FIXED: Use constant-time comparison to prevent timing attacks
        if (!hash_equals($authHeader, $webhookSecret)) {
            Log::warning('Unauthorized webhook attempt', [
                'ip' => $request->ip(),
                'path' => $request->path(),
            ]);
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $data = $request->json()->all();

        try {
            // Handle different webhook types
            if ($request->path() === 'webhooks/bosta/status') {
                return $this->handleStatusUpdate($data);
            }

            Log::warning('Unknown webhook type', ['path' => $request->path()]);
            return response()->json(['message' => 'Unknown webhook type'], 400);

        } catch (\Exception $e) {
            Log::error('Webhook processing failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json(['message' => 'Processing failed'], 500);
        }
    }

    /**
     * Handle shipment status update from Bosta
     */
    private function handleStatusUpdate(array $data): \Illuminate\Http\JsonResponse
    {
        $bostaId = $data['bosta_id'] ?? null;
        $status = $data['status'] ?? null;

        if (!$bostaId || !$status) {
            Log::warning('Invalid status update data', ['data' => $data]);
            return response()->json(['message' => 'Invalid data'], 400);
        }

        $shipment = Shipment::where('bosta_id', $bostaId)->first();

        if (!$shipment) {
            Log::warning('Shipment not found', ['bosta_id' => $bostaId]);
            return response()->json(['message' => 'Shipment not found'], 404);
        }

        // Map Bosta status to internal status
        $statusMap = [
            'created' => 'created',
            'out_for_delivery' => 'out_for_delivery',
            'delivered' => 'delivered',
            'returned' => 'returned',
            'failed' => 'failed',
        ];

        $internalStatus = $statusMap[$status] ?? null;

        if (!$internalStatus) {
            Log::warning('Unknown Bosta status', ['status' => $status]);
            return response()->json(['message' => 'Unknown status'], 400);
        }

        $shipment->update([
            'status' => $internalStatus,
            'bosta_tracking_number' => $data['tracking_number'] ?? $shipment->bosta_tracking_number,
        ]);

        if ($internalStatus === 'delivered') {
            $shipment->update(['delivered_at' => now()]);
            $shipment->order->update(['current_status' => 'delivered']);
        }

        Log::info('Shipment status updated from webhook', [
            'shipment_id' => $shipment->id,
            'bosta_id' => $bostaId,
            'status' => $internalStatus,
        ]);

        return response()->json(['message' => 'Status updated successfully']);
    }
}
