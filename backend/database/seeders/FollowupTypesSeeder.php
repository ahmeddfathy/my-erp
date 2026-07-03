<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FollowupTypesSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            [
                'store_id' => null, // Global type
                'name' => 'متابعة طلب جديد',
                'description' => 'متابعة مع العميل بعد تقديم الطلب للتأكيد',
                'default_message' => 'مرحباً {customer_name}، نشكرك على طلبك رقم {order_number}. نود التأكيد على تفاصيل الطلب.',
                'is_active' => true,
            ],
            [
                'store_id' => null,
                'name' => 'متابعة بعد التوصيل',
                'description' => 'متابعة مع العميل بعد استلام الطلب',
                'default_message' => 'مرحباً {customer_name}، نأمل أن يكون طلبك قد وصل بحالة جيدة. نود معرفة رأيك في المنتج.',
                'is_active' => true,
            ],
            [
                'store_id' => null,
                'name' => 'متابعة طلب ملغي',
                'description' => 'متابعة مع العميل بعد إلغاء الطلب لمعرفة السبب',
                'default_message' => 'مرحباً {customer_name}، لاحظنا أنك ألغيت طلبك. نود معرفة السبب لتحسين خدماتنا.',
                'is_active' => true,
            ],
            [
                'store_id' => null,
                'name' => 'متابعة عميل غير نشط',
                'description' => 'متابعة مع العملاء الذين لم يطلبوا منذ فترة',
                'default_message' => 'مرحباً {customer_name}، اشتقنا لك! لدينا عروض جديدة قد تهمك.',
                'is_active' => true,
            ],
            [
                'store_id' => null,
                'name' => 'متابعة شكوى',
                'description' => 'متابعة مع العميل بعد تقديم شكوى',
                'default_message' => 'مرحباً {customer_name}، نود التأكد من حل مشكلتك بشكل مرضي.',
                'is_active' => true,
            ],
            [
                'store_id' => null,
                'name' => 'متابعة مرتجع',
                'description' => 'متابعة مع العميل بعد إرجاع منتج',
                'default_message' => 'مرحباً {customer_name}، نود التأكد من استلامك للمبلغ المسترد أو المنتج البديل.',
                'is_active' => true,
            ],
            [
                'store_id' => null,
                'name' => 'متابعة عرض خاص',
                'description' => 'متابعة مع العملاء المميزين لعروض خاصة',
                'default_message' => 'مرحباً {customer_name}، لديك عرض خاص كعميل مميز!',
                'is_active' => true,
            ],
            [
                'store_id' => null,
                'name' => 'تذكير بسلة مهجورة',
                'description' => 'تذكير العميل بمنتجات في السلة لم يكمل شراءها',
                'default_message' => 'مرحباً {customer_name}، لاحظنا أنك تركت منتجات في سلتك. هل تحتاج مساعدة؟',
                'is_active' => true,
            ],
            [
                'store_id' => null,
                'name' => 'طلب تقييم',
                'description' => 'طلب تقييم من العميل بعد الشراء',
                'default_message' => 'مرحباً {customer_name}، نود أن نسمع رأيك في تجربتك معنا.',
                'is_active' => true,
            ],
            [
                'store_id' => null,
                'name' => 'متابعة دورية',
                'description' => 'متابعة دورية مع العملاء المهمين',
                'default_message' => 'مرحباً {customer_name}، نود الاطمئنان عليك ومعرفة إذا كنت تحتاج أي شيء.',
                'is_active' => true,
            ],
            [
                'store_id' => null,
                'name' => 'انتظار رد العميل',
                'description' => 'متابعة تلقائية عندما لا يرد العميل ويوضع الطلب في قيد الانتظار',
                'default_message' => 'مرحباً {customer_name}، نود تذكيرك بطلبك رقم {order_number}. يرجى الرد لتأكيد الطلب.',
                'is_active' => true,
            ],
        ];

        foreach ($types as $type) {
            DB::table('followup_types')->insert(array_merge($type, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }
}
