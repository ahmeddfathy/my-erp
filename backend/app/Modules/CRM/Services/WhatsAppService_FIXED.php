<?php

namespace App\Modules\CRM\Services;

use App\Modules\CRM\Models\Customer;
use App\Modules\OrdersOperations\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    /**
     * Send WhatsApp message via API
     * ✅ FIXED: Hash PII before logging
     * 
     * @param string $phoneNumber
     * @param string $message
     * @return array
     */
    public function sendMessage(string $phoneNumber, string $message): array
    {
        try {
            $formattedPhone = $this->formatPhoneNumber($phoneNumber);
            
            // ✅ FIXED: Hash PII before logging
            $phoneHash = hash('sha256', $formattedPhone);
            
            Log::info('WhatsApp message queued', [
                'phone_hash' => $phoneHash,
                'message_length' => strlen($message),
            ]);

            // Here you would call the actual WhatsApp API
            // Example with a hypothetical API:
            // $response = Http::post('https://api.whatsapp.com/send', [
            //     'phone' => $formattedPhone,
            //     'message' => $message,
            //     'api_key' => config('services.whatsapp.api_key'),
            // ]);

            return [
                'success' => true,
                'status' => 'pending',
                'message_id' => uniqid('wa_'),
                'phone' => $formattedPhone,
            ];
        } catch (\Exception $e) {
            // ✅ FIXED: Hash PII and log safely
            $phoneHash = hash('sha256', $phoneNumber);
            
            Log::error('WhatsApp send failed', [
                'phone_hash' => $phoneHash,
                'error' => $e->getMessage(),
                'trace' => config('app.debug') ? $e->getTraceAsString() : null,
            ]);

            return [
                'success' => false,
                'error' => 'Failed to send message',  // ✅ FIXED: Generic error message
            ];
        }
    }

    /**
     * Send template message with variables
     */
    public function sendTemplateMessage(string $phoneNumber, int $templateId, array $variables = []): array
    {
        $template = DB::table('whatsapp_templates')->find($templateId);
        
        if (!$template) {
            return [
                'success' => false,
                'error' => 'Template not found',
            ];
        }

        $message = $this->replaceVariables($template->body, $variables);
        
        return $this->sendMessage($phoneNumber, $message);
    }

    /**
     * Send order confirmation message
     */
    public function sendOrderConfirmation(Order $order): array
    {
        $message = $this->generateOrderMessage($order, 'confirmation');
        return $this->sendMessage($order->customer_phone, $message);
    }

    /**
     * Send order status update
     */
    public function sendOrderStatusUpdate(Order $order, string $newStatus): array
    {
        $message = $this->generateOrderMessage($order, 'status_update', ['status' => $newStatus]);
        return $this->sendMessage($order->customer_phone, $message);
    }

    /**
     * Send delivery confirmation
     */
    public function sendDeliveryConfirmation(Order $order): array
    {
        $message = $this->generateOrderMessage($order, 'delivery');
        return $this->sendMessage($order->customer_phone, $message);
    }

    /**
     * Generate order message based on type
     */
    private function generateOrderMessage(Order $order, string $type, array $extra = []): string
    {
        $customerName = $order->customer_name ?? 'عزيزي العميل';
        $orderNumber = $order->order_number;
        $total = number_format($order->total_amount, 2);

        switch ($type) {
            case 'confirmation':
                return "مرحباً {$customerName}،\n\n"
                    . "تم تأكيد طلبك رقم: {$orderNumber}\n"
                    . "المبلغ الإجمالي: {$total} جنيه\n\n"
                    . "سيتم التواصل معك قريباً لتأكيد التفاصيل.\n"
                    . "شكراً لثقتكم بنا! 🌟";

            case 'status_update':
                $status = $this->translateStatus($extra['status'] ?? $order->current_status);
                return "مرحباً {$customerName}،\n\n"
                    . "تحديث حالة طلبك رقم: {$orderNumber}\n"
                    . "الحالة الحالية: {$status}\n\n"
                    . "شكراً لثقتكم بنا! 🌟";

            case 'delivery':
                return "مرحباً {$customerName}،\n\n"
                    . "تم تسليم طلبك رقم: {$orderNumber} بنجاح! ✅\n\n"
                    . "نتمنى أن تكون راضياً عن منتجاتنا.\n"
                    . "نسعد بخدمتكم دائماً! 🌟";

            case 'follow_up':
                return "مرحباً {$customerName}،\n\n"
                    . "نود الاطمئنان على رضاك عن طلبك رقم: {$orderNumber}\n\n"
                    . "نسعد بتلقي ملاحظاتك واقتراحاتك.\n"
                    . "شكراً لثقتكم بنا! 🌟";

            default:
                return "مرحباً {$customerName}،\n\n"
                    . "شكراً لتعاملكم معنا! 🌟";
        }
    }

    /**
     * Replace variables in message template
     */
    private function replaceVariables(string $template, array $variables): string
    {
        foreach ($variables as $key => $value) {
            $template = str_replace("{{$key}}", $value, $template);
        }
        return $template;
    }

    /**
     * Format phone number for WhatsApp
     */
    private function formatPhoneNumber(string $phone): string
    {
        // Remove spaces, dashes, and parentheses
        $phone = preg_replace('/[\s\-\(\)]/', '', $phone);
        
        // Add country code if not present (assuming Egypt +20)
        if (!str_starts_with($phone, '+')) {
            if (str_starts_with($phone, '0')) {
                $phone = '+20' . substr($phone, 1);
            } else {
                $phone = '+20' . $phone;
            }
        }
        
        return $phone;
    }

    /**
     * Translate order status to Arabic
     */
    private function translateStatus(string $status): string
    {
        $translations = [
            'new' => 'جديد',
            'pending' => 'قيد الانتظار',
            'confirmed' => 'مؤكد',
            'preparing' => 'قيد التحضير',
            'ready_to_ship' => 'جاهز للشحن',
            'shipped' => 'تم الشحن',
            'delivered' => 'تم التسليم',
            'cancelled' => 'ملغي',
            'returned' => 'مرتجع',
        ];

        return $translations[$status] ?? $status;
    }

    /**
     * Get message delivery status
     */
    public function getMessageStatus(string $messageId): array
    {
        // TODO: Query WhatsApp API for message status
        
        return [
            'message_id' => $messageId,
            'status' => 'delivered',
            'delivered_at' => now(),
        ];
    }

    /**
     * Validate phone number
     */
    public function validatePhoneNumber(string $phone): bool
    {
        $formatted = $this->formatPhoneNumber($phone);
        
        // Basic validation for Egyptian phone numbers
        return preg_match('/^\+20[0-9]{10}$/', $formatted) === 1;
    }
}
