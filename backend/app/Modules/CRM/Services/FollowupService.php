<?php

namespace App\Modules\CRM\Services;

use App\Modules\CRM\Models\CustomerFollowup;
use App\Modules\CRM\Models\FollowupType;
use App\Modules\CRM\Models\FollowupLog;
use App\Modules\CRM\Models\Customer;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\CRM\Services\WhatsAppService;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class FollowupService
{
    protected WhatsAppService $whatsappService;

    public function __construct(WhatsAppService $whatsappService)
    {
        $this->whatsappService = $whatsappService;
    }

    /**
     * Schedule a new followup
     */
    public function scheduleFollowup(array $data): CustomerFollowup
    {
        return DB::transaction(function () use ($data) {
            $followup = CustomerFollowup::create([
                'store_id' => $data['store_id'],
                'customer_id' => $data['customer_id'],
                'order_id' => $data['order_id'] ?? null,
                'followup_type_id' => $data['followup_type_id'],
                'scheduled_date' => $data['scheduled_date'],
                'status' => 'scheduled',
                'notes' => $data['notes'] ?? null,
                'next_followup_date' => $data['next_followup_date'] ?? null,
                'created_by' => auth()->id(),
            ]);

            // Log the creation
            $followup->addLog(
                'note',
                ['action' => 'scheduled'],
                "Followup scheduled for {$followup->scheduled_date->format('Y-m-d H:i')}",
                null,
                'successful'
            );

            return $followup;
        });
    }

    /**
     * Process scheduled followups (for automated processing)
     */
    public function processScheduledFollowups(): array
    {
        $processed = [];
        
        // Get followups that are due
        $dueFollowups = CustomerFollowup::where('status', 'scheduled')
            ->where('scheduled_date', '<=', now())
            ->with(['customer', 'followupType', 'order'])
            ->get();

        foreach ($dueFollowups as $followup) {
            try {
                $result = $this->executeFollowup($followup);
                $processed[] = [
                    'followup_id' => $followup->id,
                    'status' => 'success',
                    'result' => $result,
                ];
            } catch (\Exception $e) {
                $processed[] = [
                    'followup_id' => $followup->id,
                    'status' => 'error',
                    'error' => $e->getMessage(),
                ];
                
                // Log the error
                $followup->addLog(
                    'system',
                    ['action' => 'error'],
                    "Failed to process followup: {$e->getMessage()}",
                    null,
                    'failed'
                );
            }
        }

        return $processed;
    }

    /**
     * Execute a followup based on its type
     */
    public function executeFollowup(CustomerFollowup $followup): array
    {
        $followupType = $followup->followupType;
        $customer = $followup->customer;
        $order = $followup->order;

        $result = ['actions' => [], 'status' => 'completed'];

        switch ($followupType->name) {
            case 'Order Confirmation':
                $result = $this->handleOrderConfirmation($followup, $customer, $order);
                break;
            
            case 'Shipping Update':
                $result = $this->handleShippingUpdate($followup, $customer, $order);
                break;
            
            case 'Delivery Confirmation':
                $result = $this->handleDeliveryConfirmation($followup, $customer, $order);
                break;
            
            case 'Payment Reminder':
                $result = $this->handlePaymentReminder($followup, $customer, $order);
                break;
            
            case 'Customer Satisfaction':
                $result = $this->handleCustomerSatisfaction($followup, $customer, $order);
                break;
            
            case 'Return Followup':
                $result = $this->handleReturnFollowup($followup, $customer, $order);
                break;
            
            default:
                // Generic followup
                $result = $this->handleGenericFollowup($followup, $customer, $order);
                break;
        }

        // Update followup status
        if ($result['status'] === 'completed') {
            $followup->complete($result['notes'] ?? null);
        } else {
            $followup->status = 'in_progress';
            $followup->save();
        }

        return $result;
    }

    /**
     * Handle order confirmation followup
     */
    private function handleOrderConfirmation(CustomerFollowup $followup, Customer $customer, ?Order $order): array
    {
        if (!$order) {
            throw new \Exception('Order not found for confirmation followup');
        }

        $message = $this->buildWhatsAppMessage('order_confirmation', [
            'customer_name' => $customer->name,
            'order_number' => $order->order_number,
            'order_total' => $order->total_amount,
            'order_date' => $order->order_date->format('Y-m-d'),
        ]);

        $whatsappResult = $this->whatsappService->sendMessage(
            $customer->phone_number,
            $message,
            $followup->store_id
        );

        $followup->addLog(
            'whatsapp',
            ['phone' => $customer->phone_number],
            $message,
            $whatsappResult['status'] === 'sent' ? 'Message sent successfully' : $whatsappResult['error'],
            $whatsappResult['status']
        );

        return [
            'actions' => ['whatsapp_sent'],
            'status' => $whatsappResult['status'] === 'sent' ? 'completed' : 'failed',
            'notes' => $whatsappResult['status'] === 'sent' ? 'WhatsApp confirmation sent' : 'Failed to send WhatsApp',
        ];
    }

    /**
     * Handle shipping update followup
     */
    private function handleShippingUpdate(CustomerFollowup $followup, Customer $customer, ?Order $order): array
    {
        if (!$order || !$order->shipment) {
            throw new \Exception('Shipment not found for shipping update followup');
        }

        $shipment = $order->shipment;
        $trackingUrl = $shipment->courier->tracking_url_template 
            ? str_replace('{tracking_number}', $shipment->tracking_number, $shipment->courier->tracking_url_template)
            : null;

        $message = $this->buildWhatsAppMessage('shipping_update', [
            'customer_name' => $customer->name,
            'order_number' => $order->order_number,
            'tracking_number' => $shipment->tracking_number,
            'courier_name' => $shipment->courier->name,
            'tracking_url' => $trackingUrl,
        ]);

        $whatsappResult = $this->whatsappService->sendMessage(
            $customer->phone_number,
            $message,
            $followup->store_id
        );

        $followup->addLog(
            'whatsapp',
            ['phone' => $customer->phone_number],
            $message,
            $whatsappResult['status'] === 'sent' ? 'Shipping update sent' : $whatsappResult['error'],
            $whatsappResult['status']
        );

        return [
            'actions' => ['whatsapp_sent'],
            'status' => $whatsappResult['status'] === 'sent' ? 'completed' : 'failed',
            'notes' => $whatsappResult['status'] === 'sent' ? 'Shipping update sent via WhatsApp' : 'Failed to send shipping update',
        ];
    }

    /**
     * Handle delivery confirmation followup
     */
    private function handleDeliveryConfirmation(CustomerFollowup $followup, Customer $customer, ?Order $order): array
    {
        if (!$order) {
            throw new \Exception('Order not found for delivery confirmation followup');
        }

        $message = $this->buildWhatsAppMessage('delivery_confirmation', [
            'customer_name' => $customer->name,
            'order_number' => $order->order_number,
            'delivery_date' => $order->delivered_at?->format('Y-m-d') ?? 'recently',
        ]);

        $whatsappResult = $this->whatsappService->sendMessage(
            $customer->phone_number,
            $message,
            $followup->store_id
        );

        // Also ask for satisfaction feedback
        $satisfactionMessage = $this->buildWhatsAppMessage('satisfaction_request', [
            'customer_name' => $customer->name,
            'order_number' => $order->order_number,
        ]);

        $satisfactionResult = $this->whatsappService->sendMessage(
            $customer->phone_number,
            $satisfactionMessage,
            $followup->store_id
        );

        $followup->addLog(
            'whatsapp',
            ['phone' => $customer->phone_number],
            $message,
            $whatsappResult['status'] === 'sent' ? 'Delivery confirmation sent' : $whatsappResult['error'],
            $whatsappResult['status']
        );

        return [
            'actions' => ['whatsapp_sent', 'satisfaction_request'],
            'status' => $whatsappResult['status'] === 'sent' ? 'completed' : 'failed',
            'notes' => $whatsappResult['status'] === 'sent' ? 'Delivery confirmation and satisfaction request sent' : 'Failed to send delivery confirmation',
        ];
    }

    /**
     * Handle payment reminder followup
     */
    private function handlePaymentReminder(CustomerFollowup $followup, Customer $customer, ?Order $order): array
    {
        if (!$order) {
            throw new \Exception('Order not found for payment reminder followup');
        }

        $remainingAmount = $order->total_amount - $order->paid_amount;
        
        $message = $this->buildWhatsAppMessage('payment_reminder', [
            'customer_name' => $customer->name,
            'order_number' => $order->order_number,
            'remaining_amount' => $remainingAmount,
            'due_date' => $order->order_date->addDays(7)->format('Y-m-d'), // Example due date
        ]);

        $whatsappResult = $this->whatsappService->sendMessage(
            $customer->phone_number,
            $message,
            $followup->store_id
        );

        $followup->addLog(
            'whatsapp',
            ['phone' => $customer->phone_number],
            $message,
            $whatsappResult['status'] === 'sent' ? 'Payment reminder sent' : $whatsappResult['error'],
            $whatsappResult['status']
        );

        return [
            'actions' => ['whatsapp_sent'],
            'status' => $whatsappResult['status'] === 'sent' ? 'completed' : 'failed',
            'notes' => $whatsappResult['status'] === 'sent' ? 'Payment reminder sent via WhatsApp' : 'Failed to send payment reminder',
        ];
    }

    /**
     * Handle customer satisfaction followup
     */
    private function handleCustomerSatisfaction(CustomerFollowup $followup, Customer $customer, ?Order $order): array
    {
        $message = $this->buildWhatsAppMessage('customer_satisfaction', [
            'customer_name' => $customer->name,
            'order_number' => $order?->order_number ?? 'recent order',
        ]);

        $whatsappResult = $this->whatsappService->sendMessage(
            $customer->phone_number,
            $message,
            $followup->store_id
        );

        $followup->addLog(
            'whatsapp',
            ['phone' => $customer->phone_number],
            $message,
            $whatsappResult['status'] === 'sent' ? 'Satisfaction survey sent' : $whatsappResult['error'],
            $whatsappResult['status']
        );

        return [
            'actions' => ['whatsapp_sent'],
            'status' => $whatsappResult['status'] === 'sent' ? 'completed' : 'failed',
            'notes' => $whatsappResult['status'] === 'sent' ? 'Customer satisfaction survey sent' : 'Failed to send satisfaction survey',
        ];
    }

    /**
     * Handle return followup
     */
    private function handleReturnFollowup(CustomerFollowup $followup, Customer $customer, ?Order $order): array
    {
        $message = $this->buildWhatsAppMessage('return_followup', [
            'customer_name' => $customer->name,
            'order_number' => $order?->order_number ?? 'your order',
        ]);

        $whatsappResult = $this->whatsappService->sendMessage(
            $customer->phone_number,
            $message,
            $followup->store_id
        );

        $followup->addLog(
            'whatsapp',
            ['phone' => $customer->phone_number],
            $message,
            $whatsappResult['status'] === 'sent' ? 'Return followup sent' : $whatsappResult['error'],
            $whatsappResult['status']
        );

        return [
            'actions' => ['whatsapp_sent'],
            'status' => $whatsappResult['status'] === 'sent' ? 'completed' : 'failed',
            'notes' => $whatsappResult['status'] === 'sent' ? 'Return followup sent via WhatsApp' : 'Failed to send return followup',
        ];
    }

    /**
     * Handle generic followup
     */
    private function handleGenericFollowup(CustomerFollowup $followup, Customer $customer, ?Order $order): array
    {
        $message = $followup->followupType->default_message ?? "Hello {$customer->name}, we're following up with you regarding your recent activity.";

        // Replace variables
        $message = str_replace([
            '{customer_name}',
            '{order_number}',
            '{store_name}'
        ], [
            $customer->name,
            $order?->order_number ?? 'N/A',
            $followup->store->name,
        ], $message);

        $whatsappResult = $this->whatsappService->sendMessage(
            $customer->phone_number,
            $message,
            $followup->store_id
        );

        $followup->addLog(
            'whatsapp',
            ['phone' => $customer->phone_number],
            $message,
            $whatsappResult['status'] === 'sent' ? 'Generic followup sent' : $whatsappResult['error'],
            $whatsappResult['status']
        );

        return [
            'actions' => ['whatsapp_sent'],
            'status' => $whatsappResult['status'] === 'sent' ? 'completed' : 'failed',
            'notes' => $whatsappResult['status'] === 'sent' ? 'Generic followup sent via WhatsApp' : 'Failed to send generic followup',
        ];
    }

    /**
     * Build WhatsApp message using templates
     */
    private function buildWhatsAppMessage(string $templateType, array $variables): string
    {
        $templates = [
            'order_confirmation' => "Hello {customer_name}, your order #{order_number} has been confirmed! Total: {order_total}. Order date: {order_date}. We'll notify you when it ships.",
            
            'shipping_update' => "Great news {customer_name}! Your order #{order_number} has been shipped via {courier_name}. Tracking: {tracking_number}. Track here: {tracking_url}",
            
            'delivery_confirmation' => "Hello {customer_name}, your order #{order_number} was delivered on {delivery_date}. We hope you enjoy your purchase! Please share your feedback.",
            
            'payment_reminder' => "Hi {customer_name}, gentle reminder about payment for order #{order_number}. Remaining amount: {remaining_amount}. Due by: {due_date}. Please complete payment to avoid delays.",
            
            'customer_satisfaction' => "Hello {customer_name}, how was your experience with order #{order_number}? Your feedback helps us improve! Reply with a rating 1-5.",
            
            'return_followup' => "Hi {customer_name}, regarding your return request for order #{order_number}. We're processing it and will update you soon. Any questions?",
            
            'satisfaction_request' => "On a scale of 1-5, how satisfied are you with your recent purchase? Your feedback matters to us! Thank you.",
        ];

        $message = $templates[$templateType] ?? "Hello {customer_name}, following up regarding your order #{order_number}.";

        foreach ($variables as $key => $value) {
            $message = str_replace('{' . $key . '}', $value, $message);
        }

        return $message;
    }

    /**
     * Get followup statistics.
     *
     * PHASE 3 FIX: Replaced loading all followups into memory with a single aggregated DB query.
     * Before: $query->get() → loads all records, then counts in PHP
     * After:  Single selectRaw aggregation query
     */
    public function getFollowupStatistics(int $storeId, ?Carbon $startDate = null, ?Carbon $endDate = null): array
    {
        $base = DB::table('customer_followups')
            ->when($storeId, fn($q) => $q->where('store_id', $storeId))
            ->when($startDate && $endDate, fn($q) => $q->whereBetween('created_at', [$startDate, $endDate]));

        $agg = (clone $base)
            ->selectRaw('
                COUNT(*) as total,
                SUM(CASE WHEN status = "scheduled"   THEN 1 ELSE 0 END) as scheduled,
                SUM(CASE WHEN status = "in_progress" THEN 1 ELSE 0 END) as in_progress,
                SUM(CASE WHEN status = "completed"   THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN status = "cancelled"   THEN 1 ELSE 0 END) as cancelled,
                SUM(CASE WHEN status = "missed"      THEN 1 ELSE 0 END) as missed,
                SUM(CASE WHEN status IN ("scheduled","in_progress") AND scheduled_date < NOW() THEN 1 ELSE 0 END) as overdue,
                SUM(CASE WHEN status IN ("scheduled","in_progress") AND DATE(scheduled_date) = CURDATE() THEN 1 ELSE 0 END) as due_today
            ')
            ->first();

        $total     = (int) ($agg->total ?? 0);
        $completed = (int) ($agg->completed ?? 0);

        $byType = (clone $base)
            ->join('followup_types', 'followup_types.id', '=', 'customer_followups.followup_type_id')
            ->selectRaw('followup_types.name, COUNT(*) as count')
            ->groupBy('followup_types.name')
            ->pluck('count', 'name');

        return [
            'total_followups'  => $total,
            'scheduled'        => (int) ($agg->scheduled ?? 0),
            'in_progress'      => (int) ($agg->in_progress ?? 0),
            'completed'        => $completed,
            'cancelled'        => (int) ($agg->cancelled ?? 0),
            'missed'           => (int) ($agg->missed ?? 0),
            'overdue'          => (int) ($agg->overdue ?? 0),
            'due_today'        => (int) ($agg->due_today ?? 0),
            'by_type'          => $byType,
            'completion_rate'  => $total > 0 ? round(($completed / $total) * 100, 2) : 0,
        ];
    }

    /**
     * Get upcoming followups for dashboard
     */
    public function getUpcomingFollowups(int $storeId, int $limit = 10): \Illuminate\Database\Eloquent\Collection
    {
        return CustomerFollowup::query()
            ->when($storeId, fn($q) => $q->where('store_id', $storeId))
            ->whereIn('status', ['scheduled', 'in_progress'])
            ->with(['customer', 'followupType', 'order'])
            ->orderBy('scheduled_date', 'asc')
            ->limit($limit)
            ->get();
    }
}
