<?php

namespace App\Modules\Messaging\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Messaging\Models\WhatsAppTemplate;
use App\Modules\Messaging\Models\WhatsAppTemplateCategory;
use App\Modules\Messaging\Models\OrderMessageLog;
use App\Modules\OrdersOperations\Models\Order;
use Illuminate\Http\Request;

class WhatsAppTemplateController extends Controller
{
    /* ── Categories ── */

    public function categories()
    {
        return response()->json(
            WhatsAppTemplateCategory::withCount('templates')->orderBy('sort_order')->get()
        );
    }

    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
        ]);

        $cat = WhatsAppTemplateCategory::create([
            ...$validated,
            'created_by' => auth()->id(),
        ]);

        return response()->json($cat, 201);
    }

    public function updateCategory(Request $request, WhatsAppTemplateCategory $category)
    {
        $validated = $request->validate([
            'name'      => 'sometimes|string|max:100',
            'is_active' => 'sometimes|boolean',
            'sort_order' => 'sometimes|integer',
        ]);

        $category->update($validated);
        return response()->json($category);
    }

    public function destroyCategory(WhatsAppTemplateCategory $category)
    {
        $category->delete();
        return response()->json(['message' => 'تم الحذف']);
    }

    /* ── Templates ── */

    public function index(Request $request)
    {
        $query = WhatsAppTemplate::with('category');

        if ($request->has('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        return response()->json(
            $query->orderBy('sort_order')->get()
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:whatsapp_template_categories,id',
            'name'        => 'required|string|max:100',
            'body'        => 'required|string',
            'message_type'=> 'nullable|in:manual,auto',
            'variables'   => 'nullable|array',
            'auto_fields' => 'nullable|array',
        ]);

        $template = WhatsAppTemplate::create([
            ...$validated,
            'message_type' => $validated['message_type'] ?? 'manual',
            'auto_fields'  => ($validated['message_type'] ?? 'manual') === 'auto'
                ? ($validated['auto_fields'] ?? $this->defaultAutoFields())
                : null,
            'created_by' => auth()->id(),
        ]);

        return response()->json($template->load('category'), 201);
    }

    public function update(Request $request, WhatsAppTemplate $template)
    {
        $validated = $request->validate([
            'category_id' => 'sometimes|exists:whatsapp_template_categories,id',
            'name'        => 'sometimes|string|max:100',
            'body'        => 'sometimes|string',
            'message_type'=> 'sometimes|in:manual,auto',
            'variables'   => 'nullable|array',
            'auto_fields' => 'nullable|array',
            'is_active'   => 'sometimes|boolean',
            'sort_order'  => 'sometimes|integer',
        ]);

        if (($validated['message_type'] ?? $template->message_type ?? 'manual') === 'manual') {
            $validated['auto_fields'] = null;
        } elseif (!array_key_exists('auto_fields', $validated)) {
            $validated['auto_fields'] = $template->auto_fields ?? $this->defaultAutoFields();
        }

        $template->update($validated);
        return response()->json($template->load('category'));
    }

    public function destroy(WhatsAppTemplate $template)
    {
        $template->delete();
        return response()->json(['message' => 'تم الحذف']);
    }

    /**
     * Render a template with order data → return filled message + wa.me URL.
     */
    public function render(Request $request, WhatsAppTemplate $template)
    {
        $request->validate(['order_id' => 'required|exists:orders,id']);

        $order = Order::with(['items.variant.product', 'store', 'customer', 'shipment'])->findOrFail($request->order_id);

        if (($template->message_type ?? 'manual') === 'auto') {
            return $this->renderAutoTemplate($order, $template);
        }

        $productsSummary = $order->items->map(function ($item) {
            $name = $item->variant?->product?->name ?? 'منتج';
            $sku  = $item->variant?->sku ?? '';
            return "{$name} ({$sku}) × {$item->qty}";
        })->implode("\n");

        $data = [
            'customer_name'    => $order->customer_name,
            'order_number'     => $order->order_number,
            'total_amount'     => number_format($order->total_amount, 0),
            'remaining_amount' => number_format($order->remaining_amount, 0),
            'deposit_amount'   => number_format($order->deposit_amount, 0),
            'discount_amount'  => number_format($order->discount_amount, 0),
            'shipping_cost'    => number_format($order->shipping_cost, 0),
            'products_summary' => $productsSummary,
            'governorate'      => $order->governorate ?? '',
            'customer_address' => $order->customer_address ?? '',
            'store_name'       => $order->store?->name ?? '',
        ];

        $message = $template->render($data);

        // Build WhatsApp URL — Egyptian numbers start with 01, make international
        $phone = $this->normalizePhone($order->customer_phone);

        $waUrl = 'https://wa.me/' . $phone . '?text=' . urlencode($message);

        // Log the message send event
        OrderMessageLog::create([
            'order_id'      => $order->id,
            'template_id'   => $template->id,
            'template_name' => $template->name,
            'message_body'  => $message,
            'phone'         => $phone,
            'sent_by'       => auth()->id(),
        ]);

        return response()->json([
            'message'      => $message,
            'whatsapp_url' => $waUrl,
            'phone'        => $phone,
        ]);
    }

    /**
     * Build a confirmation WhatsApp message directly from the order data.
     */
    public function renderAutoOrderMessage(Order $order)
    {
        $template = WhatsAppTemplate::active()
            ->where('message_type', 'auto')
            ->orderBy('sort_order')
            ->first();

        if ($template) {
            return $this->renderAutoTemplate($order, $template);
        }

        $order->loadMissing(['items.variant.product', 'store', 'shipment']);
        $message = $this->buildAutoOrderDetails($order, $this->defaultAutoFields());
        $phone = $this->normalizePhone($order->customer_phone);
        $waUrl = 'https://wa.me/' . $phone . '?text=' . urlencode($message);

        OrderMessageLog::create([
            'order_id'      => $order->id,
            'template_id'   => null,
            'template_name' => 'رسالة تلقائية من الطلب',
            'message_body'  => $message,
            'phone'         => $phone,
            'sent_by'       => auth()->id(),
        ]);

        return response()->json([
            'message'      => $message,
            'whatsapp_url' => $waUrl,
            'phone'        => $phone,
        ]);
    }

    private function renderAutoTemplate(Order $order, WhatsAppTemplate $template)
    {
        $order->loadMissing(['items.variant.product', 'store', 'shipment']);

        $data = $this->orderMessageData($order);
        $details = $this->buildAutoOrderDetails($order, $template->auto_fields ?: $this->defaultAutoFields());

        $message = $template->body;
        foreach ($data as $key => $value) {
            $message = str_replace('{{' . $key . '}}', $value ?? '', $message);
        }

        if (str_contains($message, '{{order_details}}')) {
            $message = str_replace('{{order_details}}', $details, $message);
        } else {
            $message = trim($message) . "\n" . $details;
        }

        $message = trim($message);
        $phone = $this->normalizePhone($order->customer_phone);
        $waUrl = 'https://wa.me/' . $phone . '?text=' . urlencode($message);

        OrderMessageLog::create([
            'order_id'      => $order->id,
            'template_id'   => $template->id,
            'template_name' => $template->name,
            'message_body'  => $message,
            'phone'         => $phone,
            'sent_by'       => auth()->id(),
        ]);

        return response()->json([
            'message'      => $message,
            'whatsapp_url' => $waUrl,
            'phone'        => $phone,
        ]);
    }

    private function buildAutoOrderDetails(Order $order, array $fields): string
    {
        $lines = [];
        $data = $this->orderMessageData($order);
        $labels = $this->autoFieldLabels();

        foreach ($fields as $field) {
            if (!array_key_exists($field, $labels)) {
                continue;
            }

            $value = $data[$field] ?? null;
            if ($value === '0' || $value === 0) {
                continue;
            }

            $this->appendLine($lines, $labels[$field], $value);
        }

        return implode("\n", $lines);
    }

    private function orderMessageData(Order $order): array
    {
        $productsSummary = $order->items
            ->map(function ($item) {
                $name = $item->variant?->product?->name;
                if (!$name) {
                    return null;
                }

                $sku = trim((string) ($item->variant?->sku ?? ''));
                $skuPart = $sku !== '' ? " ({$sku})" : '';

                return "{$name}{$skuPart} × {$item->qty}";
            })
            ->filter()
            ->implode("\n");

        return [
            'customer_name'    => $order->customer_name,
            'order_number'     => $order->order_number,
            'governorate'      => $order->governorate ?? '',
            'customer_address' => $order->customer_address ?? '',
            'store_name'       => $order->store?->name ?? '',
            'products_summary' => $productsSummary,
            'deposit_amount'   => $this->formatMoney($order->deposit_amount),
            'discount_amount'  => $this->formatMoney($order->discount_amount),
            'shipping_cost'    => $this->formatMoney($order->shipping_cost),
            'total_amount'     => $this->formatMoney($order->total_amount),
            'remaining_amount' => $this->formatMoney($order->remaining_amount),
        ];
    }

    private function autoFieldLabels(): array
    {
        return [
            'customer_name'    => 'الاسم',
            'order_number'     => 'رقم الطلب',
            'governorate'      => 'المحافظة',
            'customer_address' => 'العنوان',
            'store_name'       => 'اسم المتجر',
            'products_summary' => 'المنتجات',
            'deposit_amount'   => 'الدفعة المقدمة',
            'discount_amount'  => 'الخصم',
            'shipping_cost'    => 'سعر الشحن',
            'total_amount'     => 'المبلغ الإجمالي',
            'remaining_amount' => 'المبلغ المتبقي',
        ];
    }

    private function defaultAutoFields(): array
    {
        return [
            'customer_name',
            'order_number',
            'governorate',
            'customer_address',
            'store_name',
            'products_summary',
            'deposit_amount',
            'discount_amount',
            'shipping_cost',
            'total_amount',
            'remaining_amount',
        ];
    }

    private function appendLine(array &$lines, string $label, mixed $value): void
    {
        $value = is_string($value) ? trim($value) : $value;

        if ($value === null || $value === '') {
            return;
        }

        $lines[] = "{$label}: {$value}";
    }

    private function formatMoney(mixed $amount): string
    {
        $amount = (float) $amount;

        return number_format($amount, $amount == floor($amount) ? 0 : 2);
    }

    private function normalizePhone(?string $phone): string
    {
        $phone = preg_replace('/[^0-9]/', '', (string) $phone);

        if (str_starts_with($phone, '01')) {
            return '2' . $phone;
        }

        if (!str_starts_with($phone, '20')) {
            return '2' . $phone;
        }

        return $phone;
    }

    public function orderMessages(Order $order)
    {
        $logs = OrderMessageLog::where('order_id', $order->id)
            ->with('sender:id,name')
            ->latest()
            ->get();

        return response()->json($logs);
    }

    /**
     * DELETE /messaging/message-logs/{log} — Undo a logged message (only within 10 minutes)
     */
    public function deleteMessageLog(OrderMessageLog $log)
    {
        if ($log->sent_by !== auth()->id() && !auth()->user()->hasRole('admin', 'web')) {
            return response()->json(['message' => 'غير مصرح لك بحذف هذا السجل.'], 403);
        }

        if ($log->created_at->diffInMinutes(now()) > 10) {
            return response()->json(['message' => 'لا يمكن التراجع بعد مرور أكثر من 10 دقائق.'], 422);
        }

        $log->delete();
        return response()->json(['message' => 'تم التراجع عن الرسالة.']);
    }
}
