<?php

namespace App\Modules\Shipping\Services\Bosta;

class BostaStatusMapper
{
    public const TYPE_SEND = 'SEND';
    public const TYPE_EXCHANGE = 'EXCHANGE';
    public const TYPE_EXCHANGE_FORWARD = 'EXCHANGE_FORWARD';
    public const TYPE_EXCHANGE_RETURN = 'EXCHANGE_RETURN';
    public const TYPE_CUSTOMER_RETURN_PICKUP = 'CUSTOMER_RETURN_PICKUP';
    public const TYPE_RTO = 'RTO';
    public const TYPE_PICK_AND_CHOOSE = 'PICK_AND_CHOOSE';

    public const BOSTA_TYPES = [
        self::TYPE_SEND,
        self::TYPE_EXCHANGE,
        self::TYPE_EXCHANGE_FORWARD,
        self::TYPE_EXCHANGE_RETURN,
        self::TYPE_CUSTOMER_RETURN_PICKUP,
        self::TYPE_RTO,
        self::TYPE_PICK_AND_CHOOSE,
    ];

    /**
     * Map a Bosta state code to our internal shipment status string.
     *
     * CRITICAL: These mappings are verified against official Bosta API docs.
     * See docs/bosta-analytics-integration-implementation-report-2026-04-27.md §3.1
     */
    public static function mapStateToStatus(int $state): ?string
    {
        return match ($state) {
            // ── جديد / طلب استلام ──
            10               => 'created',         // طلب استلام (Pickup Requested)

            // ── قيد التنفيذ (In Transit) ──
            11               => 'in_transit',      // Picked up — رسمياً «تم الاستلام من التاجر»
            20, 21, 22, 23, 24 => 'in_transit',    // تم الاستلام / مندوب / محطة / مخزن
            // 25 = Fulfilled في توثيق Bosta الرسمي. أقرب تعبير داخلي هو "in_transit"
            // لأن الطلب خرج فعلاً من التاجر ودخل شبكة بوسطة ولم يُسلَّم بعد.
            25               => 'in_transit',

            // ── متجه للعميل (Out for Delivery) ──
            30, 40, 41, 42, 43 => 'out_for_delivery', // 40 = Out for Delivery (alternate code)

            // ── تم بنجاح (Delivered) ──
            45               => 'delivered',       // ✅ تم التسليم للعميل

            // ── مرتجع للتاجر (Returned to Business) ──
            46, 60           => 'returned',        // 🔄 مرتجع للتاجر / للمخزن

            // ── في انتظار متابعتك / مشكلة (Exception / NDR) ──
            47, 102, 103     => 'exception',       // ⚠️ مشكلة / تحقيق / تحتاج تدخل
            105              => 'exception',       // معلقة (On Hold)

            // ── غير ناجح / منتهية (Failed) ──
            48, 49           => 'failed',          // ❌ منتهية / ملغاة
            100              => 'failed',          // ❌ مفقودة
            101              => 'failed',          // ❌ تالفة

            // ── مؤرشفة ──
            104              => null,              // Archived — لا تغيير

            default          => null,
        };
    }

    /**
     * Get human-readable label for a Bosta state code.
     */
    public static function stateLabel(int $state, string $lang = 'ar'): string
    {
        $labels = [
            10  => ['ar' => 'طلب استلام',           'en' => 'Pickup Requested'],
            20  => ['ar' => 'تم تعيين السائق',       'en' => 'Route Assigned'],
            21  => ['ar' => 'تم الاستلام من التاجر', 'en' => 'Picked Up'],
            22  => ['ar' => 'تم تعيين مندوب',        'en' => 'Assigned to Courier'],
            23  => ['ar' => 'وصلت المحطة',            'en' => 'Arrived at Hub'],
            24  => ['ar' => 'في المخزن',              'en' => 'Received at Warehouse'],
            30  => ['ar' => 'في الطريق للتوصيل',      'en' => 'In Transit'],
            41  => ['ar' => 'خارج للتوصيل',           'en' => 'Out for Delivery'],
            42  => ['ar' => 'مسار محدد',               'en' => 'Route Assigned'],
            43  => ['ar' => 'في الطريق للعميل',        'en' => 'On the Way to Customer'],
            45  => ['ar' => 'تم التسليم',              'en' => 'Delivered'],
            46  => ['ar' => 'مرتجع للتاجر',            'en' => 'Returned to Business'],
            47  => ['ar' => 'مشكلة / NDR',             'en' => 'Exception / NDR'],
            48  => ['ar' => 'منتهية',                  'en' => 'Terminated'],
            49  => ['ar' => 'ملغاة',                   'en' => 'Canceled'],
            60  => ['ar' => 'مرتجع للمخزن',            'en' => 'Returned to Stock'],
            100 => ['ar' => 'مفقودة',                  'en' => 'Lost'],
            101 => ['ar' => 'تالفة',                   'en' => 'Damaged'],
            102 => ['ar' => 'تحت التحقيق',             'en' => 'Under Investigation'],
            103 => ['ar' => 'تحتاج تدخل',              'en' => 'Awaiting Action'],
            104 => ['ar' => 'مؤرشفة',                  'en' => 'Archived'],
            105 => ['ar' => 'معلقة',                   'en' => 'On Hold'],
        ];

        return $labels[$state][$lang] ?? ($lang === 'ar' ? "حالة غير معروفة ({$state})" : "Unknown state ({$state})");
    }

    /**
     * Categorize Bosta states for analytics grouping.
     */
    public static function stateCategories(): array
    {
        return [
            'delivered'   => [45],
            'returned'    => [46, 60],
            'exception'   => [47, 102, 103, 105],
            'failed'      => [48, 49, 100, 101],
            'in_progress' => [10, 20, 21, 22, 23, 24, 30, 41, 42, 43],
        ];
    }

    public static function normalizeBostaType(mixed $raw): ?string
    {
        if (is_array($raw)) {
            $raw = $raw['value'] ?? $raw['code'] ?? $raw['name'] ?? null;
        }

        if ($raw === null || trim((string) $raw) === '') {
            return null;
        }

        if (is_numeric($raw)) {
            return match ((int) $raw) {
                10 => self::TYPE_SEND,
                25 => self::TYPE_CUSTOMER_RETURN_PICKUP,
                30 => self::TYPE_EXCHANGE,
                default => null,
            };
        }

        $value = strtoupper(trim((string) $raw));
        $key = preg_replace('/[^A-Z0-9]+/', '_', $value) ?: $value;
        $key = trim($key, '_');

        return match ($key) {
            'SEND', 'DELIVER', 'DELIVERY', 'NORMAL', 'NORMAL_DELIVERY' => self::TYPE_SEND,
            'EXCHANGE', 'REPLACEMENT' => self::TYPE_EXCHANGE,
            'EXCHANGE_FORWARD', 'EXCHANGE_FORWORD', 'EXCHANGE_DELIVERY' => self::TYPE_EXCHANGE_FORWARD,
            'EXCHANGE_RETURN', 'EXCHANGE_RETURNED', 'EXCHANGE_PICKUP' => self::TYPE_EXCHANGE_RETURN,
            'CUSTOMER_RETURN_PICKUP', 'CUSTOMER_RETURN', 'RETURN_PICKUP', 'CRP', 'RETURN' => self::TYPE_CUSTOMER_RETURN_PICKUP,
            'RTO', 'RETURN_TO_ORIGIN', 'RETURNED_TO_ORIGIN', 'RETURNED' => self::TYPE_RTO,
            'PICK_AND_CHOOSE', 'PICK_CHOOSE', 'PICK_N_CHOOSE' => self::TYPE_PICK_AND_CHOOSE,
            default => in_array($key, self::BOSTA_TYPES, true) ? $key : null,
        };
    }

    public static function returnPickupTypeValues(): array
    {
        return [
            self::TYPE_CUSTOMER_RETURN_PICKUP,
            'CUSTOMER_RETURN_PICKUP',
            'RETURN_PICKUP',
            'CRP',
            'RETURN',
        ];
    }

    public static function isBostaReturnPickupType(mixed $raw): bool
    {
        return self::normalizeBostaType($raw) === self::TYPE_CUSTOMER_RETURN_PICKUP;
    }

    public static function isBostaExchangeType(mixed $raw): bool
    {
        return in_array(self::normalizeBostaType($raw), [
            self::TYPE_EXCHANGE,
            self::TYPE_EXCHANGE_FORWARD,
            self::TYPE_EXCHANGE_RETURN,
        ], true);
    }

    public static function isBostaReturnMovementType(mixed $raw): bool
    {
        return in_array(self::normalizeBostaType($raw), [
            self::TYPE_CUSTOMER_RETURN_PICKUP,
            self::TYPE_EXCHANGE,
            self::TYPE_EXCHANGE_RETURN,
            self::TYPE_RTO,
            self::TYPE_PICK_AND_CHOOSE,
        ], true);
    }

    public static function mapStateToStatusForType(int $state, mixed $bostaType = null): ?string
    {
        $type = self::normalizeBostaType($bostaType);

        if (in_array($state, [22, 41], true) && self::isBostaReturnMovementType($type)) {
            return 'in_transit';
        }

        if ($state === 46 && in_array($type, [self::TYPE_CUSTOMER_RETURN_PICKUP, self::TYPE_EXCHANGE, self::TYPE_EXCHANGE_RETURN], true)) {
            return 'delivered';
        }

        return self::mapStateToStatus($state);
    }

    public static function wouldRegressShipmentStatus(?string $currentStatus, string $newStatus): bool
    {
        if ($currentStatus === null || $currentStatus === '' || $currentStatus === $newStatus) {
            return false;
        }

        if ($currentStatus === 'exception' && in_array($newStatus, [
            'in_transit',
            'out_for_delivery',
            'delivered',
            'returned',
            'failed',
        ], true)) {
            return false;
        }

        $rank = [
            'created'          => 10,
            'in_transit'       => 20,
            'out_for_delivery' => 30,
            'exception'        => 35,
            'failed'           => 40,
            'returned'         => 50,
            'delivered'        => 60,
        ];

        $currentRank = $rank[$currentStatus] ?? null;
        $newRank = $rank[$newStatus] ?? null;

        return $currentRank !== null && $newRank !== null && $newRank < $currentRank;
    }

    public static function wouldRegressOrderStatus(?string $currentStatus, string $newStatus): bool
    {
        if ($currentStatus === null || $currentStatus === '' || $currentStatus === $newStatus) {
            return false;
        }

        $rank = [
            'new'                       => 0,
            'duplicate'                 => 0,
            'postponed_by_customer'     => 5,
            'on_hold'                   => 5,
            'reserved_confirmed'        => 10,
            'confirmed'                 => 10,
            'preparing'                 => 20,
            'ready_for_shipping'        => 30,
            'shipment_created'          => 40,
            'shipped'                   => 50,
            'out_for_delivery'          => 60,
            'failed_shipping'           => 64,
            'delivered'                 => 65,
            'returned'                  => 65,
            'return_requested'          => 70,
            'exchange_requested'        => 70,
            'return_in_transit'         => 72,
            'exchanged'                 => 75,
            'refunded'                  => 80,
            'return_completed'          => 80,
            'exchange_completed'        => 80,
            'cancelled_before_shipping' => 90,
        ];

        $currentRank = $rank[$currentStatus] ?? null;
        $newRank = $rank[$newStatus] ?? null;

        return $currentRank !== null && $newRank !== null && $newRank < $currentRank;
    }
}
