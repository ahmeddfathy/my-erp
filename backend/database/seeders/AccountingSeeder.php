<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Modules\Accounting\Models\ExpenseCategory;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Models\Revenue;
use App\Modules\Accounting\Models\Campaign;
use App\Modules\Accounting\Models\Collection;
use App\Models\User;

class AccountingSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = User::where('email', 'admin@mutfasla.com')->value('id')
                ?? User::first()?->id;

        // ── 1. Expense Categories ─────────────────────────────────────────────
        $categories = [
            ['name' => 'إيجارات',         'color' => '#6366f1', 'icon' => 'home',         'sort_order' => 1],
            ['name' => 'رواتب وأجور',     'color' => '#0ea5e9', 'icon' => 'users',        'sort_order' => 2],
            ['name' => 'تسويق وإعلانات', 'color' => '#f59e0b', 'icon' => 'megaphone',    'sort_order' => 3],
            ['name' => 'شحن وتوصيل',     'color' => '#10b981', 'icon' => 'truck',        'sort_order' => 4],
            ['name' => 'مواد خام',        'color' => '#8b5cf6', 'icon' => 'package',      'sort_order' => 5],
            ['name' => 'صيانة وإصلاح',  'color' => '#ef4444', 'icon' => 'tool',         'sort_order' => 6],
            ['name' => 'كهرباء ومياه',   'color' => '#14b8a6', 'icon' => 'zap',          'sort_order' => 7],
            ['name' => 'مصاريف إدارية', 'color' => '#64748b', 'icon' => 'briefcase',    'sort_order' => 8],
        ];

        foreach ($categories as $cat) {
            ExpenseCategory::firstOrCreate(
                ['name' => $cat['name']],
                array_merge($cat, ['is_active' => true, 'created_by' => $adminId])
            );
        }

        $catMap = ExpenseCategory::pluck('id', 'name');

        // ── 2. Expenses ───────────────────────────────────────────────────────
        $expenses = [
            [
                'category_id'  => $catMap['إيجارات'],
                'category'     => 'إيجارات',
                'amount'       => 8500.00,
                'description'  => 'إيجار المستودع الرئيسي — أبريل 2025',
                'expense_date' => now()->subDays(30)->toDateString(),
            ],
            [
                'category_id'  => $catMap['رواتب وأجور'],
                'category'     => 'رواتب وأجور',
                'amount'       => 42000.00,
                'description'  => 'رواتب فريق العمليات — مارس 2025',
                'expense_date' => now()->subDays(45)->toDateString(),
            ],
            [
                'category_id'  => $catMap['تسويق وإعلانات'],
                'category'     => 'تسويق وإعلانات',
                'amount'       => 3200.00,
                'description'  => 'حملة فيسبوك — منتجات الصيف',
                'expense_date' => now()->subDays(20)->toDateString(),
            ],
            [
                'category_id'  => $catMap['شحن وتوصيل'],
                'category'     => 'شحن وتوصيل',
                'amount'       => 1750.00,
                'description'  => 'تكاليف شحن أسبوعية',
                'expense_date' => now()->subDays(7)->toDateString(),
            ],
            [
                'category_id'  => $catMap['كهرباء ومياه'],
                'category'     => 'كهرباء ومياه',
                'amount'       => 640.00,
                'description'  => 'فاتورة كهرباء المستودع — أبريل 2025',
                'expense_date' => now()->subDays(15)->toDateString(),
            ],
            [
                'category_id'  => $catMap['صيانة وإصلاح'],
                'category'     => 'صيانة وإصلاح',
                'amount'       => 950.00,
                'description'  => 'صيانة دراجات التوصيل',
                'expense_date' => now()->subDays(10)->toDateString(),
            ],
            [
                'category_id'  => $catMap['مواد خام'],
                'category'     => 'مواد خام',
                'amount'       => 12400.00,
                'description'  => 'شراء أقمشة دورة إنتاج مايو',
                'expense_date' => now()->subDays(5)->toDateString(),
            ],
            [
                'category_id'  => $catMap['مصاريف إدارية'],
                'category'     => 'مصاريف إدارية',
                'amount'       => 380.00,
                'description'  => 'قرطاسية ومستلزمات مكتبية',
                'expense_date' => now()->subDays(3)->toDateString(),
            ],
        ];

        foreach ($expenses as $exp) {
            Expense::firstOrCreate(
                ['description' => $exp['description']],
                array_merge($exp, ['created_by' => $adminId])
            );
        }

        // ── 3. Revenues ───────────────────────────────────────────────────────
        $revenues = [
            [
                'type'           => 'deposit',
                'amount'         => 5000.00,
                'payment_method' => 'bank_transfer',
                'notes'          => 'دفعة مقدمة عميل جملة',
                'collected_at'   => now()->subDays(25),
            ],
            [
                'type'           => 'other',
                'amount'         => 1200.00,
                'payment_method' => 'cash',
                'notes'          => 'بيع مخزون قديم',
                'collected_at'   => now()->subDays(18),
            ],
            [
                'type'           => 'order_payment',
                'amount'         => 890.00,
                'payment_method' => 'vodafone_cash',
                'notes'          => 'دفع أونلاين — طلب #1052',
                'collected_at'   => now()->subDays(12),
            ],
            [
                'type'           => 'collection',
                'amount'         => 2350.00,
                'payment_method' => 'instapay',
                'notes'          => 'تحصيل طلبات أسبوع 15',
                'collected_at'   => now()->subDays(6),
            ],
            [
                'type'           => 'order_payment',
                'amount'         => 450.00,
                'payment_method' => 'visa',
                'notes'          => 'دفع بطاقة — طلب #1078',
                'collected_at'   => now()->subDays(2),
            ],
        ];

        foreach ($revenues as $rev) {
            Revenue::firstOrCreate(
                ['notes' => $rev['notes']],
                array_merge($rev, ['created_by' => $adminId])
            );
        }

        // ── 4. Campaigns ──────────────────────────────────────────────────────
        $campaigns = [
            [
                'name'       => 'حملة رمضان 2025',
                'platform'   => 'facebook',
                'budget'     => 4500.00,
                'start_date' => now()->subDays(60)->toDateString(),
                'end_date'   => now()->subDays(30)->toDateString(),
                'notes'      => 'حملة موسمية لشهر رمضان على فيسبوك',
            ],
            [
                'name'       => 'إنستاجرام — أزياء الصيف',
                'platform'   => 'instagram',
                'budget'     => 2800.00,
                'start_date' => now()->subDays(20)->toDateString(),
                'end_date'   => now()->addDays(10)->toDateString(),
                'notes'      => 'استهداف شريحة 18-35 سنة',
            ],
            [
                'name'       => 'جوجل — بحث المنتجات',
                'platform'   => 'google',
                'budget'     => 1500.00,
                'start_date' => now()->subDays(14)->toDateString(),
                'end_date'   => now()->addDays(16)->toDateString(),
                'notes'      => 'حملة كلمات بحثية مستهدفة',
            ],
            [
                'name'       => 'تيك توك — فيديوهات المنتج',
                'platform'   => 'tiktok',
                'budget'     => 2000.00,
                'start_date' => now()->addDays(5)->toDateString(),
                'end_date'   => now()->addDays(35)->toDateString(),
                'notes'      => 'محتوى فيديو للجيل Z',
            ],
        ];

        foreach ($campaigns as $camp) {
            Campaign::firstOrCreate(
                ['name' => $camp['name']],
                array_merge($camp, ['created_by' => $adminId])
            );
        }

        // ── 5. Collections ────────────────────────────────────────────────────
        // نربطهم بأوامر موجودة فقط — order_id مطلوب في قاعدة البيانات
        $orders = \App\Modules\OrdersOperations\Models\Order::take(4)->get();

        if ($orders->isNotEmpty()) {
            $collectionsData = [
                [
                    'financial_status'   => 'collected',
                    'collected_amount'   => 340.00,
                    'shipping_cost'      => 35.00,
                    'shipping_cost_diff' => 0.00,
                    'notes'              => 'تم التحصيل كامل من العميل',
                    'approved_by'        => $adminId,
                    'approved_at'        => now()->subDays(5),
                ],
                [
                    'financial_status'   => 'returned',
                    'collected_amount'   => 0.00,
                    'shipping_cost'      => 35.00,
                    'shipping_cost_diff' => 0.00,
                    'notes'              => 'المنتج مُعاد — خسارة تكلفة الشحن فقط',
                    'approved_by'        => $adminId,
                    'approved_at'        => now()->subDays(3),
                ],
                [
                    'financial_status'   => 'collected',
                    'collected_amount'   => 560.00,
                    'shipping_cost'      => 40.00,
                    'shipping_cost_diff' => 5.00,
                    'notes'              => 'تم التحصيل مع فارق شحن',
                    'approved_by'        => $adminId,
                    'approved_at'        => now()->subDays(2),
                ],
                [
                    'financial_status'   => 'exchanged',
                    'collected_amount'   => 200.00,
                    'shipping_cost'      => 35.00,
                    'shipping_cost_diff' => 0.00,
                    'notes'              => 'استبدال بمنتج آخر — فارق سعر مُحصَّل',
                    'approved_by'        => $adminId,
                    'approved_at'        => now()->subDay(),
                ],
            ];

            foreach ($collectionsData as $index => $colData) {
                $order = $orders->get($index);
                if (! $order) continue;

                Collection::firstOrCreate(
                    ['notes' => $colData['notes']],
                    array_merge($colData, [
                        'order_id'   => $order->id,
                        'created_by' => $adminId,
                    ])
                );
            }
        }
    }
}
