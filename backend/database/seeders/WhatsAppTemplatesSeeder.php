<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WhatsAppTemplatesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create categories
        $categories = [
            [
                'name' => 'تأكيد الطلبات',
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'متابعة الطلبات',
                'sort_order' => 2,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'الشحن والتوصيل',
                'sort_order' => 3,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'خدمة العملاء',
                'sort_order' => 4,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'العروض والتسويق',
                'sort_order' => 5,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($categories as $category) {
            DB::table('whatsapp_template_categories')->insert($category);
        }

        // Get category IDs
        $confirmationCat = DB::table('whatsapp_template_categories')->where('name', 'تأكيد الطلبات')->first()->id;
        $followUpCat = DB::table('whatsapp_template_categories')->where('name', 'متابعة الطلبات')->first()->id;
        $shippingCat = DB::table('whatsapp_template_categories')->where('name', 'الشحن والتوصيل')->first()->id;
        $serviceCat = DB::table('whatsapp_template_categories')->where('name', 'خدمة العملاء')->first()->id;
        $marketingCat = DB::table('whatsapp_template_categories')->where('name', 'العروض والتسويق')->first()->id;

        // Create templates
        $templates = [
            // تأكيد الطلبات
            [
                'category_id' => $confirmationCat,
                'name' => 'تأكيد طلب جديد',
                'body' => "مرحباً {customer_name}، 👋\n\nتم استلام طلبك بنجاح! ✅\n\nرقم الطلب: {order_number}\nالمبلغ الإجمالي: {order_total} جنيه\n\nسيتم التواصل معك قريباً لتأكيد التفاصيل.\n\nشكراً لثقتكم بنا! 🌟",
                'variables' => json_encode(['customer_name', 'order_number', 'order_total']),
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category_id' => $confirmationCat,
                'name' => 'تأكيد الطلب مع المنتجات',
                'body' => "مرحباً {customer_name}، 👋\n\nتم تأكيد طلبك رقم: {order_number}\n\nالمنتجات:\n{order_items}\n\nالمبلغ الإجمالي: {order_total} جنيه\n\nشكراً لاختيارك لنا! 💚",
                'variables' => json_encode(['customer_name', 'order_number', 'order_items', 'order_total']),
                'sort_order' => 2,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // متابعة الطلبات
            [
                'category_id' => $followUpCat,
                'name' => 'متابعة طلب قيد التحضير',
                'body' => "مرحباً {customer_name}، 👋\n\nطلبك رقم {order_number} قيد التحضير حالياً 📦\n\nسيتم إشعارك فور جاهزيته للشحن.\n\nشكراً لصبرك! 🙏",
                'variables' => json_encode(['customer_name', 'order_number']),
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category_id' => $followUpCat,
                'name' => 'تذكير بطلب معلق',
                'body' => "مرحباً {customer_name}، 👋\n\nلاحظنا أن طلبك رقم {order_number} لا يزال معلقاً.\n\nهل تحتاج إلى مساعدة لإتمام الطلب؟\n\nنحن هنا لخدمتك! 💙",
                'variables' => json_encode(['customer_name', 'order_number']),
                'sort_order' => 2,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // الشحن والتوصيل
            [
                'category_id' => $shippingCat,
                'name' => 'إشعار بالشحن',
                'body' => "مرحباً {customer_name}، 👋\n\nتم شحن طلبك رقم {order_number}! 🚚\n\nسيصلك خلال 2-3 أيام عمل.\n\nنتمنى أن تستمتع بمنتجاتنا! 🎁",
                'variables' => json_encode(['customer_name', 'order_number']),
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category_id' => $shippingCat,
                'name' => 'تأكيد التسليم',
                'body' => "مرحباً {customer_name}، 👋\n\nتم تسليم طلبك رقم {order_number} بنجاح! ✅\n\nنتمنى أن تكون راضياً عن منتجاتنا.\n\nنسعد بتقييمك وملاحظاتك! ⭐",
                'variables' => json_encode(['customer_name', 'order_number']),
                'sort_order' => 2,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category_id' => $shippingCat,
                'name' => 'الطلب في الطريق',
                'body' => "مرحباً {customer_name}، 👋\n\nطلبك رقم {order_number} في الطريق إليك! 🚚\n\nسيصل المندوب خلال ساعات قليلة.\n\nيرجى التأكد من توفرك لاستلام الطلب. 📞",
                'variables' => json_encode(['customer_name', 'order_number']),
                'sort_order' => 3,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // خدمة العملاء
            [
                'category_id' => $serviceCat,
                'name' => 'الاطمئنان على رضا العميل',
                'body' => "مرحباً {customer_name}، 👋\n\nنود الاطمئنان على رضاك عن طلبك رقم {order_number}\n\nهل كل شيء على ما يرام؟ 😊\n\nنسعد بتلقي ملاحظاتك! 💬",
                'variables' => json_encode(['customer_name', 'order_number']),
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category_id' => $serviceCat,
                'name' => 'طلب تقييم',
                'body' => "مرحباً {customer_name}، 👋\n\nنأمل أن تكون استمتعت بمنتجاتنا! 🎁\n\nهل يمكنك تقييم تجربتك معنا؟\n\nرأيك يهمنا كثيراً! ⭐⭐⭐⭐⭐",
                'variables' => json_encode(['customer_name']),
                'sort_order' => 2,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category_id' => $serviceCat,
                'name' => 'حل مشكلة',
                'body' => "مرحباً {customer_name}، 👋\n\nنعتذر عن أي إزعاج بخصوص طلبك رقم {order_number}\n\nنحن نعمل على حل المشكلة فوراً.\n\nشكراً لتفهمك! 🙏",
                'variables' => json_encode(['customer_name', 'order_number']),
                'sort_order' => 3,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],

            // العروض والتسويق
            [
                'category_id' => $marketingCat,
                'name' => 'عرض خاص',
                'body' => "مرحباً {customer_name}، 👋\n\nعرض خاص لك! 🎉\n\nخصم {discount_percentage}% على جميع المنتجات\n\nالعرض ساري حتى {offer_end_date}\n\nلا تفوت الفرصة! 🛍️",
                'variables' => json_encode(['customer_name', 'discount_percentage', 'offer_end_date']),
                'sort_order' => 1,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category_id' => $marketingCat,
                'name' => 'منتجات جديدة',
                'body' => "مرحباً {customer_name}، 👋\n\nوصلت منتجات جديدة! 🆕\n\n{new_products}\n\nتسوق الآن واحصل على خصم 10% 🎁\n\nنسعد بزيارتك! 💚",
                'variables' => json_encode(['customer_name', 'new_products']),
                'sort_order' => 2,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'category_id' => $marketingCat,
                'name' => 'استعادة العميل',
                'body' => "مرحباً {customer_name}، 👋\n\nافتقدناك! 💙\n\nعرض خاص لك: خصم 15% على طلبك القادم\n\nاستخدم الكود: WELCOME15\n\nنسعد بعودتك! 🎉",
                'variables' => json_encode(['customer_name']),
                'sort_order' => 3,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        foreach ($templates as $template) {
            DB::table('whatsapp_templates')->insert($template);
        }

        $this->command->info('WhatsApp templates seeded successfully!');
    }
}
