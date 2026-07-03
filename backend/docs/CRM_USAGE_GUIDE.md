# دليل استخدام نظام CRM ورسائل الواتساب

## 📚 المحتويات
1. [نظرة عامة](#نظرة-عامة)
2. [الإعداد الأولي](#الإعداد-الأولي)
3. [إدارة العملاء](#إدارة-العملاء)
4. [الفلاتر المتقدمة](#الفلاتر-المتقدمة)
5. [رسائل الواتساب](#رسائل-الواتساب)
6. [أمثلة عملية](#أمثلة-عملية)

---

## 🎯 نظرة عامة

نظام CRM المتطور يوفر:
- ✅ إدارة شاملة للعملاء
- ✅ فلاتر متقدمة للبحث والتصنيف
- ✅ تتبع الطلبات والمشتريات
- ✅ رسائل واتساب تلقائية ومخصصة
- ✅ إحصائيات تفصيلية لكل عميل
- ✅ متابعة التواصل مع العملاء

---

## ⚙️ الإعداد الأولي

### 1. تشغيل الـ Migrations
```bash
php artisan migrate
```

### 2. إضافة قوالب الواتساب التجريبية
```bash
php artisan db:seed --class=WhatsAppTemplatesSeeder
```

### 3. التأكد من الصلاحيات
تأكد من أن المستخدمين لديهم الصلاحيات التالية:
- `crm.view` - لعرض بيانات CRM
- `crm.manage` - لإدارة العملاء وإرسال الرسائل

---

## 👥 إدارة العملاء

### عرض قائمة العملاء
```http
GET /api/crm/customers
```

### البحث عن عميل
```http
GET /api/crm/customers?search=محمد
```

### عرض تفاصيل عميل
```http
GET /api/crm/customers/1
```

### الإحصائيات التفصيلية للعميل
```http
GET /api/crm/customers/1/detailed-stats
```

هذا الـ endpoint يعرض:
- معلومات العميل الأساسية
- ملخص الطلبات (مستلم، مؤكد، ملغي، مرتجع)
- الملخص المالي (إجمالي المشتريات، متوسط قيمة الطلب)
- التفاعل (آخر طلب، آخر تواصل، المتابعات)
- آخر 10 طلبات

---

## 🔍 الفلاتر المتقدمة

### 1. فلترة حسب عدد الطلبات
**العملاء الذين طلبوا أكثر من 5 مرات:**
```http
GET /api/crm/customers?min_orders=5
```

**العملاء الذين طلبوا بين 3-10 مرات:**
```http
GET /api/crm/customers?min_orders=3&max_orders=10
```

### 2. فلترة حسب الطلبات المستلمة
**العملاء الذين استلموا 3 طلبات على الأقل:**
```http
GET /api/crm/customers?min_delivered_orders=3
```

### 3. فلترة حسب حالة الطلبات
**العملاء الذين لديهم طلبات مؤكدة:**
```http
GET /api/crm/customers?has_confirmed_orders=true
```

**العملاء الذين لديهم طلبات مرتجعة:**
```http
GET /api/crm/customers?has_returned_orders=true
```

**العملاء بدون طلبات مرتجعة:**
```http
GET /api/crm/customers?has_returned_orders=false
```

### 4. فلترة حسب آخر تواصل
**العملاء الذين لم يتم التواصل معهم منذ 30 يوم:**
```http
GET /api/crm/customers?no_contact_days=30
```

**العملاء الذين تم التواصل معهم في فترة محددة:**
```http
GET /api/crm/customers?last_contact_from=2026-04-01&last_contact_to=2026-04-30
```

### 5. فلترة حسب تاريخ آخر طلب
**العملاء الذين طلبوا في آخر شهر:**
```http
GET /api/crm/customers?last_order_from=2026-04-01
```

**العملاء الذين طلبوا في فترة محددة:**
```http
GET /api/crm/customers?last_order_from=2026-03-01&last_order_to=2026-03-31
```

### 6. فلترة حسب المحافظة
```http
GET /api/crm/customers?governorate=القاهرة
```

### 7. فلترة حسب الفترة الزمنية
**العملاء المسجلين في الشهر الحالي:**
```http
GET /api/crm/customers?period=this_month
```

**العملاء المسجلين في آخر 3 أشهر:**
```http
GET /api/crm/customers?period=last_3_months
```

**فترة مخصصة:**
```http
GET /api/crm/customers?period=custom&date_from=2026-01-01&date_to=2026-03-31
```

### 8. دمج عدة فلاتر
**مثال متقدم: العملاء في القاهرة الذين طلبوا أكثر من 3 مرات واستلموا جميع الطلبات ولم يتم التواصل معهم منذ أسبوعين:**
```http
GET /api/crm/customers?governorate=القاهرة&min_orders=3&min_delivered_orders=3&has_returned_orders=false&no_contact_days=14
```

---

## 💬 رسائل الواتساب

### 1. عرض قوالب الرسائل
```http
GET /api/crm/whatsapp/templates
```

### 2. عرض فئات القوالب
```http
GET /api/crm/whatsapp/categories
```

### 3. إنشاء قالب جديد
```http
POST /api/crm/whatsapp/templates
Content-Type: application/json

{
  "category_id": 1,
  "name": "تأكيد طلب مخصص",
  "body": "مرحباً {customer_name}،\n\nتم تأكيد طلبك!\n\nشكراً لك 🌟",
  "variables": ["customer_name"],
  "sort_order": 1
}
```

### 4. توليد رسالة من قالب
```http
POST /api/crm/whatsapp/generate-message
Content-Type: application/json

{
  "template_id": 1,
  "customer_id": 5,
  "order_id": 123
}
```

### 5. إرسال رسالة واحدة
```http
POST /api/crm/whatsapp/send
Content-Type: application/json

{
  "customer_id": 5,
  "phone_number": "01012345678",
  "message": "مرحباً، نود الاطمئنان على رضاك",
  "order_id": 123
}
```

### 6. إرسال رسائل جماعية
```http
POST /api/crm/whatsapp/bulk-send
Content-Type: application/json

{
  "customer_ids": [1, 2, 3, 4, 5],
  "template_id": 1,
  "custom_variables": {
    "discount_percentage": "20",
    "offer_end_date": "2026-05-31"
  }
}
```

### 7. عرض رسائل عميل معين
```http
GET /api/crm/whatsapp/customers/5/messages
```

### 8. عرض رسائل طلب معين
```http
GET /api/crm/whatsapp/orders/123/messages
```

### 9. إحصائيات الواتساب
```http
GET /api/crm/whatsapp/statistics?start_date=2026-04-01&end_date=2026-04-30
```

---

## 📊 أمثلة عملية

### مثال 1: حملة تسويقية للعملاء النشطين
**الهدف:** إرسال عرض خاص للعملاء الذين طلبوا أكثر من 3 مرات في آخر 3 أشهر

**الخطوة 1: الحصول على العملاء المستهدفين**
```http
GET /api/crm/customers?min_orders=3&period=last_3_months&has_returned_orders=false
```

**الخطوة 2: إرسال رسائل جماعية**
```http
POST /api/crm/whatsapp/bulk-send
Content-Type: application/json

{
  "customer_ids": [1, 2, 3, 4, 5],
  "template_id": 11,
  "custom_variables": {
    "discount_percentage": "15",
    "offer_end_date": "2026-05-31"
  }
}
```

---

### مثال 2: متابعة العملاء غير النشطين
**الهدف:** التواصل مع العملاء الذين لم يطلبوا منذ شهرين

**الخطوة 1: الحصول على العملاء**
```http
GET /api/crm/customers?no_contact_days=60&min_orders=1
```

**الخطوة 2: إرسال رسالة استعادة**
```http
POST /api/crm/whatsapp/bulk-send
Content-Type: application/json

{
  "customer_ids": [10, 11, 12],
  "template_id": 13
}
```

---

### مثال 3: متابعة الطلبات المؤكدة
**الهدف:** إرسال رسالة تذكير للعملاء الذين لديهم طلبات مؤكدة

**الخطوة 1: الحصول على العملاء**
```http
GET /api/crm/customers?has_confirmed_orders=true
```

**الخطوة 2: لكل عميل، إرسال رسالة مخصصة**
```http
POST /api/crm/whatsapp/generate-message
Content-Type: application/json

{
  "template_id": 3,
  "customer_id": 5,
  "order_id": 123
}
```

---

### مثال 4: تحليل أداء العملاء
**الهدف:** الحصول على إحصائيات تفصيلية لأفضل 10 عملاء

**الخطوة 1: الحصول على أفضل العملاء**
```http
GET /api/crm/customers?sort=total_purchases&dir=desc&per_page=10
```

**الخطوة 2: لكل عميل، الحصول على الإحصائيات التفصيلية**
```http
GET /api/crm/customers/1/detailed-stats
```

---

## 🎨 المتغيرات المتاحة في القوالب

### متغيرات العميل
- `{customer_name}` - اسم العميل
- `{customer_phone}` - رقم الهاتف

### متغيرات الطلب
- `{order_number}` - رقم الطلب
- `{order_total}` - إجمالي المبلغ
- `{order_status}` - حالة الطلب (بالعربي)
- `{order_items}` - قائمة المنتجات

### متغيرات مخصصة
يمكنك إضافة أي متغيرات مخصصة:
- `{discount_percentage}` - نسبة الخصم
- `{offer_end_date}` - تاريخ انتهاء العرض
- `{new_products}` - المنتجات الجديدة
- أي متغير آخر تحتاجه

---

## 🔧 نصائح وأفضل الممارسات

### 1. استخدام الفلاتر بذكاء
- دمج عدة فلاتر للحصول على نتائج دقيقة
- استخدام `no_contact_days` لتحديد العملاء الذين يحتاجون متابعة
- فلترة حسب `has_returned_orders=false` للعملاء الموثوقين

### 2. تخصيص الرسائل
- استخدام اسم العميل دائماً لجعل الرسالة شخصية
- إضافة إيموجي مناسب لجعل الرسالة أكثر جاذبية
- تجنب الرسائل الطويلة جداً

### 3. التوقيت المناسب
- إرسال رسائل التأكيد فوراً بعد الطلب
- متابعة العملاء بعد 2-3 أيام من التسليم
- إرسال العروض في أوقات مناسبة (ليس في وقت متأخر)

### 4. تحليل الأداء
- مراجعة إحصائيات الواتساب بانتظام
- تتبع معدل الاستجابة (`response_rate`)
- تحسين القوالب بناءً على النتائج

---

## ⚠️ ملاحظات مهمة

1. **تكامل WhatsApp API**: النظام حالياً يسجل الرسائل فقط. يجب تكامل WhatsApp Business API لإرسال الرسائل فعلياً.

2. **الصلاحيات**: تأكد من أن المستخدمين لديهم الصلاحيات المناسبة.

3. **الأداء**: عند استخدام فلاتر معقدة على قاعدة بيانات كبيرة، استخدم pagination مناسب.

4. **الخصوصية**: احترم خصوصية العملاء ولا ترسل رسائل غير مرغوب فيها.

---

## 📞 الدعم

للمزيد من المساعدة، راجع:
- [توثيق API](./CRM_API_DOCUMENTATION.md)
- [أمثلة الكود](../examples/)

---

**تم التحديث:** مايو 2026
