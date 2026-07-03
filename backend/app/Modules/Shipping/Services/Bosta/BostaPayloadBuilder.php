<?php

namespace App\Modules\Shipping\Services\Bosta;

use App\Modules\OrdersOperations\Models\Order;

class BostaPayloadBuilder
{
    /**
     * Bosta expects a flat dropOffAddress (not nested city.name).
     * @see https://docs.bosta.co/docs/how-to/format-bosta-address/
     */
    public static function buildAddress(Order $order): array
    {
        $firstLine = trim((string) ($order->customer_address ?? ''));
        // Docs: firstLine must be more than 5 characters for validated addresses
        if (mb_strlen($firstLine) < 6) {
            $firstLine = $firstLine !== ''
                ? $firstLine . ' —'
                : 'عنوان التوصيل — يرجى التأكد مع العميل';
            while (mb_strlen($firstLine) < 6) {
                $firstLine .= '—';
            }
        }

        $city = trim((string) ($order->governorate ?? '')) ?: 'Cairo';
        $zone = trim((string) ($order->region ?? ''));
        if ($zone === '') {
            $zone = $city;
        }

        $addr = [
            'buildingNumber' => self::extractBuildingNumber($firstLine),
            'firstLine'      => $firstLine,
            'city'           => $city,
            'zone'           => $zone,
        ];

        $districtId = \App\Modules\Foundation\AccessControl\Models\Setting::get(
            'bosta_default_district_id',
            config('bosta.default_district_id')
        );
        $districtId = $districtId !== null && $districtId !== '' ? trim((string) $districtId) : '';
        if ($districtId !== '') {
            $addr['districtId'] = $districtId;
        }

        return $addr;
    }

    /**
     * Best-effort extraction of a building number from a freeform address.
     * Tries Arabic/English markers ("رقم 12", "مبنى 3", "Bldg 5", "Building 7")
     * then any standalone 1-4 digit number. Falls back to 1 (safe default Bosta accepts).
     */
    public static function extractBuildingNumber(string $address): int
    {
        $patterns = [
            '/(?:رقم|مبنى|عمارة|بناية|بلوك)\s*[:#]?\s*(\d{1,4})/u',
            '/\b(?:bldg|building|block|no\.?)\s*[:#]?\s*(\d{1,4})\b/iu',
            '/(?<!\d)(\d{1,4})(?!\d)/u',
        ];

        foreach ($patterns as $pat) {
            if (preg_match($pat, $address, $m)) {
                $n = (int) $m[1];
                if ($n >= 1 && $n <= 9999) {
                    return $n;
                }
            }
        }

        return 1;
    }

    public static function buildItemsDescription(Order $order): string
    {
        $order->loadMissing('items.variant.product');
        return $order->items->map(function ($item) {
            $name = $item->variant?->product?->name ?? 'Item';
            return "{$name} ×{$item->qty}";
        })->implode(', ');
    }

    /**
     * Build deliveryItems array required by Bosta API.
     * Each item: { name, description, quantity, cod (unit price) }
     */
    public static function buildDeliveryItems(Order $order): array
    {
        $order->loadMissing('items.variant.product', 'items.variant.color', 'items.variant.size');
        $items = $order->items->map(function ($item) {
            $product = $item->variant?->product?->name ?? 'Item';
            $color   = $item->variant?->color?->name;
            $size    = $item->variant?->size?->name;
            $parts   = array_filter([$color, $size]);
            $name    = $product . ($parts ? ' (' . implode(' / ', $parts) . ')' : '');

            $unitPrice = (int) round((float) ($item->unit_price ?? 0));
            $qty       = max(1, (int) $item->qty);
            $lineValue = $unitPrice * $qty;
            return [
                'name'             => mb_substr($name, 0, 100),
                'description'      => mb_substr($name, 0, 200),
                'count'            => $qty,
                'quantity'         => $qty,
                'cod'              => $unitPrice,
                'price'            => $unitPrice,
                'value'            => $lineValue,
                'weight'           => 1,
                'hsTariff'         => '9999',
                'countryOfOrigin'  => 'EG',
            ];
        })->values()->all();

        // Fallback: Bosta still requires at least one item
        if (empty($items)) {
            $fallbackPrice = (int) round((float) ($order->total_amount ?? 0));
            $items[] = [
                'name'             => 'طلب #' . $order->order_number,
                'description'      => 'طلب #' . $order->order_number,
                'count'            => 1,
                'quantity'         => 1,
                'cod'              => $fallbackPrice,
                'price'            => $fallbackPrice,
                'value'            => $fallbackPrice,
                'weight'           => 1,
                'hsTariff'         => '9999',
                'countryOfOrigin'  => 'EG',
            ];
        }

        return $items;
    }

    /**
     * Bosta v2 often requires uniqueBusinessReference (stable unique id) plus businessReference (display).
     *
     * @return array{businessReference: string, uniqueBusinessReference: string}
     */
    public static function businessReferencesFor(Order $order): array
    {
        $human = trim((string) ($order->order_number ?? ''));
        if ($human === '') {
            $human = 'ORD-' . $order->id;
        }

        // Unique per order row in ERP — avoids collisions with repeated order_number patterns.
        $unique = 'ERP-' . $order->id . '-' . preg_replace('/[^\p{L}\p{N}\-_]/u', '-', $human);
        $unique = trim($unique, '-');
        if (strlen($unique) > 200) {
            $unique = 'ERP-' . $order->id;
        }

        return [
            'businessReference'       => $human,
            'uniqueBusinessReference' => $unique,
        ];
    }

    public static function extractFirstName(string $fullName): string
    {
        $parts = explode(' ', trim($fullName));
        return $parts[0] ?? $fullName;
    }

    public static function extractLastName(string $fullName): string
    {
        $parts = explode(' ', trim($fullName));
        return count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : '.';
    }
}
