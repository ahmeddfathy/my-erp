<?php

namespace Database\Seeders;

use App\Modules\Messaging\Models\WhatsAppTemplate;
use App\Modules\Messaging\Models\WhatsAppTemplateCategory;
use Illuminate\Database\Seeder;

class WhatsAppTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'التأكيد',      'sort_order' => 1],
            ['name' => 'المتابعة',     'sort_order' => 2],
            ['name' => 'الشحن',        'sort_order' => 3],
            ['name' => 'ما بعد التسليم', 'sort_order' => 4],
        ];

        foreach ($categories as $catData) {
            WhatsAppTemplateCategory::firstOrCreate(
                ['name' => $catData['name']],
                $catData
            );
        }

        $templates = [
            [
                'category' => 'التأكيد',
                'name'     => 'تأكيد الطلب',
                'body'     => "السلام عليكم {{customer_name}}\nنؤكد طلبك رقم {{order_number}} بمبلغ {{total_amount}} جنيه.\nالمنتجات:\n{{products_summary}}\nالعنوان: {{customer_address}} - {{governorate}}\nشكراً لتعاملك معنا 🙏",
                'variables' => ['customer_name', 'order_number', 'total_amount', 'products_summary', 'customer_address', 'governorate'],
            ],
            [
                'category' => 'التأكيد',
                'name'     => 'تأكيد العنوان',
                'body'     => "أهلاً {{customer_name}}\nنرجو تأكيد العنوان التالي لشحن طلبك:\n{{customer_address}} - {{governorate}}\nهل البيانات صحيحة؟",
                'variables' => ['customer_name', 'customer_address', 'governorate'],
            ],
            [
                'category' => 'المتابعة',
                'name'     => 'متابعة طلب مؤجل',
                'body'     => "أهلاً {{customer_name}}\nتم تسجيل طلب رقم {{order_number}} وعايزين نتأكد — هل نكمل الطلب؟",
                'variables' => ['customer_name', 'order_number'],
            ],
            [
                'category' => 'الشحن',
                'name'     => 'تم الشحن',
                'body'     => "أهلاً {{customer_name}}\nتم شحن طلبك رقم {{order_number}} برقم تتبع {{awb_number}}.\nالمبلغ المطلوب عند الاستلام: {{remaining_amount}} جنيه",
                'variables' => ['customer_name', 'order_number', 'awb_number', 'remaining_amount'],
            ],
            [
                'category' => 'الشحن',
                'name'     => 'المندوب في الطريق',
                'body'     => "{{customer_name}}\nالمندوب في الطريق إليك لتسليم الطلب {{order_number}}.\nرجاء تجهيز مبلغ {{remaining_amount}} جنيه.",
                'variables' => ['customer_name', 'order_number', 'remaining_amount'],
            ],
            [
                'category' => 'ما بعد التسليم',
                'name'     => 'شكر بعد الاستلام',
                'body'     => "شكراً {{customer_name}} على ثقتك 🙏\nنتمنى إن المنتجات عجبتك.\nلو محتاج أي حاجة تواصل معانا.",
                'variables' => ['customer_name'],
            ],
        ];

        foreach ($templates as $tplData) {
            $cat = WhatsAppTemplateCategory::where('name', $tplData['category'])->first();
            if (!$cat) continue;

            WhatsAppTemplate::firstOrCreate(
                ['name' => $tplData['name'], 'category_id' => $cat->id],
                [
                    'body'      => $tplData['body'],
                    'variables' => $tplData['variables'],
                ]
            );
        }
    }
}
