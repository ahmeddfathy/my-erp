# نظام CRM المتطور - نظرة شاملة

## 📋 المحتويات
- [الميزات الجديدة](#الميزات-الجديدة)
- [الملفات المضافة](#الملفات-المضافة)
- [التحديثات على الملفات الموجودة](#التحديثات-على-الملفات-الموجودة)
- [كيفية الاستخدام](#كيفية-الاستخدام)
- [الاختبارات](#الاختبارات)

---

## ✨ الميزات الجديدة

### 1. فلاتر متقدمة للعملاء
تم إضافة فلاتر شاملة لتصنيف وفلترة العملاء:

#### فلاتر التواصل
- ✅ آخر تواصل من/إلى تاريخ محدد
- ✅ العملاء الذين لم يتم التواصل معهم منذ X يوم
- ✅ حالة المتابعة

#### فلاتر الطلبات
- ✅ عدد الطلبات (الحد الأدنى/الأقصى)
- ✅ عدد الطلبات المستلمة
- ✅ العملاء الذين لديهم طلبات مؤكدة
- ✅ العملاء الذين لديهم طلبات مرتجعة
- ✅ تاريخ آخر طلب

#### فلاتر إضافية
- ✅ البحث في الاسم، الهاتف، البريد الإلكتروني
- ✅ المحافظة
- ✅ الفترة الزمنية (هذا الشهر، آخر 3 أشهر، مخصص)
- ✅ الترتيب حسب عدة معايير

### 2. إحصائيات تفصيلية للعملاء
- ملخص الطلبات (مستلم، مؤكد، ملغي، مرتجع)
- الملخص المالي (إجمالي المشتريات، متوسط قيمة الطلب)
- معلومات التفاعل (آخر طلب، آخر تواصل، المتابعات)
- آخر 10 طلبات للعميل

### 3. نظام رسائل الواتساب
- ✅ قوالب رسائل جاهزة ومنظمة في فئات
- ✅ توليد رسائل مخصصة من القوالب
- ✅ إرسال رسائل فردية وجماعية
- ✅ تتبع حالة الرسائل (مرسل، مستلم، تم الرد)
- ✅ عرض سجل الرسائل لكل عميل/طلب
- ✅ إحصائيات شاملة للرسائل

### 4. قوالب رسائل جاهزة
تم إضافة 13 قالب جاهز في 5 فئات:
- تأكيد الطلبات (2 قالب)
- متابعة الطلبات (2 قالب)
- الشحن والتوصيل (3 قوالب)
- خدمة العملاء (3 قوالب)
- العروض والتسويق (3 قوالب)

---

## 📁 الملفات المضافة

### Controllers
```
backend/app/Modules/CRM/Controllers/
├── WhatsAppController.php          # إدارة رسائل الواتساب
```

### Services
```
backend/app/Modules/CRM/Services/
├── WhatsAppService.php             # منطق إرسال الرسائل
```

### Routes
```
backend/routes/
├── api.php                         # تم تحديثه بـ endpoints جديدة
```

### Documentation
```
backend/docs/
├── CRM_API_DOCUMENTATION.md        # توثيق API كامل
├── CRM_USAGE_GUIDE.md              # دليل الاستخدام
├── CRM_SYSTEM_OVERVIEW.md          # هذا الملف
```

### Database
```
backend/database/seeders/
├── WhatsAppTemplatesSeeder.php     # بيانات تجريبية للقوالب
```

### Tests
```
backend/tests/Feature/CRM/
├── CustomerFilterTest.php          # اختبارات الفلاتر
├── WhatsAppTest.php                # اختبارات الواتساب
```

---

## 🔄 التحديثات على الملفات الموجودة

### CustomerController.php
تم تحديث الـ `index()` method لإضافة:
- فلاتر متقدمة للبحث والتصنيف
- إحصائيات محسوبة لكل عميل (عدد الطلبات المستلمة، المؤكدة، المرتجعة)
- آخر تاريخ تواصل

تم إضافة method جديد:
- `detailedStats()` - إحصائيات تفصيلية شاملة للعميل

### api.php (Routes)
تم إضافة:
- 1 endpoint جديد للعملاء
- 11 endpoints جديدة للواتساب

---

## 🚀 كيفية الاستخدام

### 1. الإعداد الأولي

```bash
# تشغيل الـ migrations (إذا لم تكن قد شغلتها)
php artisan migrate

# إضافة قوالب الواتساب التجريبية
php artisan db:seed --class=WhatsAppTemplatesSeeder
```

### 2. أمثلة على الاستخدام

#### مثال 1: الحصول على العملاء الذين لم يتم التواصل معهم منذ شهر
```bash
curl -X GET "http://your-api.com/api/crm/customers?no_contact_days=30" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

#### مثال 2: العملاء الذين طلبوا أكثر من 3 مرات واستلموا جميع الطلبات
```bash
curl -X GET "http://your-api.com/api/crm/customers?min_orders=3&min_delivered_orders=3&has_returned_orders=false" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

#### مثال 3: إرسال رسالة واتساب
```bash
curl -X POST "http://your-api.com/api/crm/whatsapp/send" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "customer_id": 5,
    "phone_number": "01012345678",
    "message": "مرحباً، نود الاطمئنان على رضاك"
  }'
```

#### مثال 4: إرسال رسائل جماعية
```bash
curl -X POST "http://your-api.com/api/crm/whatsapp/bulk-send" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "customer_ids": [1, 2, 3, 4, 5],
    "template_id": 1,
    "custom_variables": {
      "discount_percentage": "20",
      "offer_end_date": "2026-05-31"
    }
  }'
```

---

## 🧪 الاختبارات

### تشغيل الاختبارات

```bash
# تشغيل جميع اختبارات CRM
php artisan test --filter=CRM

# تشغيل اختبارات الفلاتر فقط
php artisan test tests/Feature/CRM/CustomerFilterTest.php

# تشغيل اختبارات الواتساب فقط
php artisan test tests/Feature/CRM/WhatsAppTest.php
```

### الاختبارات المتوفرة

#### CustomerFilterTest.php
- ✅ فلترة حسب البحث
- ✅ فلترة حسب المحافظة
- ✅ فلترة حسب عدد الطلبات
- ✅ فلترة حسب الفترة الزمنية
- ✅ فلترة حسب الطلبات المؤكدة
- ✅ الحصول على إحصائيات تفصيلية
- ✅ دمج عدة فلاتر معاً

#### WhatsAppTest.php
- ✅ الحصول على القوالب
- ✅ الحصول على الفئات
- ✅ إنشاء قالب جديد
- ✅ توليد رسالة من قالب
- ✅ إرسال رسالة واحدة
- ✅ إرسال رسائل جماعية
- ✅ الحصول على رسائل العميل
- ✅ الحصول على إحصائيات الواتساب

---

## 📊 API Endpoints الجديدة

### العملاء
```
GET    /api/crm/customers                           # قائمة العملاء مع الفلاتر
GET    /api/crm/customers/{id}/detailed-stats       # إحصائيات تفصيلية
```

### الواتساب
```
GET    /api/crm/whatsapp/templates                  # قوالب الرسائل
GET    /api/crm/whatsapp/categories                 # فئات القوالب
POST   /api/crm/whatsapp/templates                  # إنشاء قالب
PUT    /api/crm/whatsapp/templates/{id}             # تحديث قالب
DELETE /api/crm/whatsapp/templates/{id}             # حذف قالب
POST   /api/crm/whatsapp/generate-message           # توليد رسالة
POST   /api/crm/whatsapp/send                       # إرسال رسالة
POST   /api/crm/whatsapp/bulk-send                  # إرسال جماعي
GET    /api/crm/whatsapp/customers/{id}/messages    # رسائل العميل
GET    /api/crm/whatsapp/orders/{id}/messages       # رسائل الطلب
GET    /api/crm/whatsapp/statistics                 # إحصائيات
```

---

## 🔐 الصلاحيات المطلوبة

- `crm.view` - عرض بيانات CRM والواتساب
- `crm.manage` - إدارة العملاء وإرسال الرسائل

---

## 📈 الإحصائيات المتاحة

### إحصائيات العملاء
- إجمالي العملاء
- العملاء المحظورين
- العملاء الذين لديهم مرتجعات
- أفضل 10 عملاء

### إحصائيات الواتساب
- إجمالي الرسائل
- الرسائل المستلمة
- الرسائل المعلقة
- الرسائل الفاشلة
- الرسائل التي تم الرد عليها
- معدل الاستجابة

---

## 🎯 حالات الاستخدام الشائعة

### 1. حملة تسويقية للعملاء النشطين
```
1. GET /api/crm/customers?min_orders=3&period=last_3_months
2. POST /api/crm/whatsapp/bulk-send (مع template_id للعرض)
```

### 2. متابعة العملاء غير النشطين
```
1. GET /api/crm/customers?no_contact_days=60&min_orders=1
2. POST /api/crm/whatsapp/bulk-send (مع template_id للاستعادة)
```

### 3. تأكيد الطلبات تلقائياً
```
1. عند إنشاء طلب جديد
2. POST /api/crm/whatsapp/generate-message (مع order_id)
3. POST /api/crm/whatsapp/send
```

### 4. تحليل أداء العملاء
```
1. GET /api/crm/customers?sort=total_purchases&dir=desc&per_page=10
2. لكل عميل: GET /api/crm/customers/{id}/detailed-stats
```

---

## ⚠️ ملاحظات مهمة

### 1. تكامل WhatsApp API
حالياً النظام يسجل الرسائل في قاعدة البيانات فقط. لإرسال الرسائل فعلياً، يجب:
- التسجيل في WhatsApp Business API
- تحديث `WhatsAppService.php` لإضافة منطق الإرسال الفعلي
- إضافة API credentials في `.env`

### 2. الأداء
- استخدام pagination مناسب عند التعامل مع قواعد بيانات كبيرة
- الفلاتر المعقدة قد تستغرق وقتاً أطول
- يُنصح بإضافة indexes على الأعمدة المستخدمة في الفلترة

### 3. الأمان
- التأكد من صلاحيات المستخدمين
- عدم إرسال رسائل spam
- احترام خصوصية العملاء

---

## 🔮 التطوير المستقبلي

### المخطط
- [ ] تكامل WhatsApp Business API الفعلي
- [ ] جدولة الرسائل التلقائية
- [ ] AI لتحليل ردود العملاء
- [ ] تقارير تفاعل متقدمة
- [ ] إشعارات تلقائية عند تغيير حالة الطلب
- [ ] Dashboard تفاعلي للإحصائيات
- [ ] تصدير البيانات إلى Excel/PDF

### التحسينات المقترحة
- [ ] إضافة cache للاستعلامات المتكررة
- [ ] تحسين الأداء باستخدام eager loading
- [ ] إضافة queue للرسائل الجماعية
- [ ] إضافة rate limiting لمنع الإساءة

---

## 📞 الدعم والمساعدة

للمزيد من المعلومات:
- [توثيق API الكامل](./CRM_API_DOCUMENTATION.md)
- [دليل الاستخدام](./CRM_USAGE_GUIDE.md)

---

## 📝 ملخص التغييرات

### ملفات جديدة: 7
- WhatsAppController.php
- WhatsAppService.php
- WhatsAppTemplatesSeeder.php
- CRM_API_DOCUMENTATION.md
- CRM_USAGE_GUIDE.md
- CRM_SYSTEM_OVERVIEW.md
- CustomerFilterTest.php
- WhatsAppTest.php

### ملفات محدثة: 2
- CustomerController.php (تحديث index + إضافة detailedStats)
- api.php (إضافة 12 endpoint جديد)

### Endpoints جديدة: 12
- 1 للعملاء
- 11 للواتساب

### قوالب رسائل جاهزة: 13
موزعة على 5 فئات

---

**تم التحديث:** مايو 2026  
**الإصدار:** 1.0.0
