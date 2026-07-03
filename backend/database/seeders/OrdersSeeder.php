<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\OrdersOperations\Models\OrderNote;
use App\Modules\OrdersOperations\Models\OrderFollowUp;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Foundation\StoresIntegrations\Models\Store;
use App\Models\User;
use Carbon\Carbon;

class OrdersSeeder extends Seeder
{
    public function run(): void
    {
        $store      = Store::first();
        $variants   = ProductVariant::where('is_active', true)->get();
        $confirm1   = User::where('email', 'confirm1@mutfasla.com')->first();
        $confirm2   = User::where('email', 'confirm2@mutfasla.com')->first();
        $admin      = User::where('email', 'admin@mutfasla.com')->first();
        $adminId    = $admin?->id ?? $confirm1?->id;

        if (!$store || $variants->isEmpty() || !$adminId) return;

        $governorates = ['القاهرة', 'الجيزة', 'الإسكندرية', 'المنصورة', 'طنطا', 'أسيوط'];

        $ordersData = [
            // 1. جديد — لم يُوزع بعد
            [
                'customer_name'    => 'أحمد محمد علي',
                'customer_phone'   => '01001234567',
                'customer_address' => 'شارع التحرير، الدقي',
                'governorate'      => 'الجيزة',
                'current_status'   => 'new',
                'owner_id'         => null,
                'discount'         => 0,
                'deposit'          => 0,
                'items'            => [0, 1],
            ],
            // 2. جديد — لم يُوزع
            [
                'customer_name'    => 'فاطمة حسن',
                'customer_phone'   => '01112345678',
                'customer_address' => 'شارع الهرم، الجيزة',
                'governorate'      => 'الجيزة',
                'current_status'   => 'new',
                'owner_id'         => null,
                'discount'         => 20,
                'deposit'          => 0,
                'items'            => [2],
            ],
            // 3. موزع على confirm1
            [
                'customer_name'    => 'محمود إبراهيم',
                'customer_phone'   => '01223456789',
                'customer_address' => 'مدينة نصر، القاهرة',
                'governorate'      => 'القاهرة',
                'current_status'   => 'new',
                'owner_id'         => $confirm1?->id,
                'discount'         => 0,
                'deposit'          => 100,
                'items'            => [3, 4],
            ],
            // 4. مؤجل من العميل
            [
                'customer_name'    => 'نهى سامي',
                'customer_phone'   => '01334567890',
                'customer_address' => 'المعادي، القاهرة',
                'governorate'      => 'القاهرة',
                'current_status'   => 'postponed_by_customer',
                'owner_id'         => $confirm1?->id,
                'discount'         => 0,
                'deposit'          => 0,
                'follow_up_at'     => now()->addDays(2),
                'auto_return_at'   => now()->addDays(6),
                'items'            => [1],
            ],
            // 5. مؤكد — stock reserved
            [
                'customer_name'    => 'كريم عبدالله',
                'customer_phone'   => '01445678901',
                'customer_address' => 'الزمالك، القاهرة',
                'governorate'      => 'القاهرة',
                'current_status'   => 'confirmed',
                'owner_id'         => $confirm2?->id,
                'discount'         => 50,
                'deposit'          => 200,
                'items'            => [0, 2],
            ],
            // 6. محجوز مؤكد (stock insufficient)
            [
                'customer_name'    => 'منى خالد',
                'customer_phone'   => '01556789012',
                'customer_address' => 'سيدي جابر، الإسكندرية',
                'governorate'      => 'الإسكندرية',
                'current_status'   => 'reserved_confirmed',
                'owner_id'         => $confirm2?->id,
                'discount'         => 0,
                'deposit'          => 0,
                'items'            => [5],
            ],
            // 7. قيد التجهيز
            [
                'customer_name'    => 'عمر فاروق',
                'customer_phone'   => '01667890123',
                'customer_address' => 'المنصورة، الدقهلية',
                'governorate'      => 'المنصورة',
                'current_status'   => 'preparing',
                'owner_id'         => $confirm1?->id,
                'discount'         => 30,
                'deposit'          => 150,
                'items'            => [3],
            ],
            // 8. جاهز للشحن
            [
                'customer_name'    => 'هدى مصطفى',
                'customer_phone'   => '01778901234',
                'customer_address' => 'طنطا، الغربية',
                'governorate'      => 'طنطا',
                'current_status'   => 'ready_for_shipping',
                'owner_id'         => $confirm2?->id,
                'discount'         => 0,
                'deposit'          => 0,
                'items'            => [1, 4],
            ],
            // 9. ملغي
            [
                'customer_name'    => 'يوسف ناصر',
                'customer_phone'   => '01889012345',
                'customer_address' => 'أسيوط',
                'governorate'      => 'أسيوط',
                'current_status'   => 'cancelled_before_shipping',
                'owner_id'         => $confirm1?->id,
                'discount'         => 0,
                'deposit'          => 0,
                'items'            => [2],
            ],
            // 10. مكرر
            [
                'customer_name'    => 'أحمد محمد علي',
                'customer_phone'   => '01001234567',
                'customer_address' => 'شارع التحرير، الدقي',
                'governorate'      => 'الجيزة',
                'current_status'   => 'duplicate',
                'owner_id'         => $confirm1?->id,
                'discount'         => 0,
                'deposit'          => 0,
                'items'            => [0],
            ],
        ];

        foreach ($ordersData as $index => $data) {
            // Skip if already seeded (check by phone + status combo)
            if (Order::where('customer_phone', $data['customer_phone'])
                     ->where('current_status', $data['current_status'])
                     ->exists()) {
                continue;
            }

            $totalAmount = 0;
            $itemsToCreate = [];

            foreach ($data['items'] as $variantIndex) {
                $variant = $variants->get($variantIndex);
                if (!$variant) continue;

                $qty   = rand(1, 2);
                $price = $variant->selling_price;
                $totalAmount += $price * $qty;

                $itemsToCreate[] = [
                    'variant_id' => $variant->id,
                    'qty'        => $qty,
                    'unit_price' => $price,
                ];
            }

            $discount  = $data['discount'] ?? 0;
            $deposit   = $data['deposit'] ?? 0;
            $remaining = max(0, $totalAmount - $discount - $deposit);

            // 3PM rule for preparation_deadline
            $confirmedAt         = now()->subHours(rand(1, 48));
            $cutoff              = $confirmedAt->copy()->setTime(15, 0, 0);
            $preparationDeadline = $confirmedAt->lt($cutoff)
                ? $confirmedAt->copy()->endOfDay()
                : $confirmedAt->copy()->addDay()->setTime(23, 59, 59);

            $order = Order::create([
                'order_number'         => 'ORD-' . strtoupper(substr(md5($index . time()), 0, 8)),
                'store_id'             => $store->id,
                'source'               => 'manual',
                'current_status'       => $data['current_status'],
                'current_owner_id'     => $data['owner_id'],
                'customer_name'        => $data['customer_name'],
                'customer_phone'       => $data['customer_phone'],
                'customer_address'     => $data['customer_address'],
                'governorate'          => $data['governorate'],
                'total_amount'         => $totalAmount,
                'discount_amount'      => $discount,
                'deposit_amount'       => $deposit,
                'remaining_amount'     => $remaining,
                'preparation_deadline' => $preparationDeadline,
                'auto_return_at'       => $data['auto_return_at'] ?? null,
                'preparation_alert_sent' => false,
                'created_by'           => $adminId,
            ]);

            foreach ($itemsToCreate as $item) {
                $order->items()->create($item);
            }

            // Follow-up for postponed orders
            if (!empty($data['follow_up_at'])) {
                OrderFollowUp::create([
                    'order_id'     => $order->id,
                    'follow_up_at' => $data['follow_up_at'],
                    'assigned_to'  => $data['owner_id'],
                    'is_completed' => false,
                    'created_by'   => $adminId,
                ]);
            }

            // Add a sample note
            $order->notes()->create([
                'body'       => 'تم إنشاء الأوردر بواسطة الـ Seeder للاختبار.',
                'created_by' => $adminId,
            ]);
        }
    }
}
