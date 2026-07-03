# دليل البدء السريع - نظام CRM والواتساب

## 🚀 البدء في 5 دقائق

### الخطوة 1: تشغيل الـ Migrations
```bash
php artisan migrate
```

### الخطوة 2: إضافة قوالب الواتساب
```bash
php artisan db:seed --class=WhatsAppTemplatesSeeder
```

### الخطوة 3: اختبار النظام
```bash
php artisan test tests/Feature/CRM/
```

---

## 📝 أمثلة سريعة

### 1. الحصول على جميع العملاء
```bash
curl -X GET "http://localhost:8000/api/crm/customers" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### 2. فلترة العملاء (لم يتم التواصل معهم منذ 30 يوم)
```bash
curl -X GET "http://localhost:8000/api/crm/customers?no_contact_days=30" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### 3. الحصول على إحصائيات عميل
```bash
curl -X GET "http://localhost:8000/api/crm/customers/1/detailed-stats" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### 4. الحصول على قوالب الواتساب
```bash
curl -X GET "http://localhost:8000/api/crm/whatsapp/templates" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### 5. إرسال رسالة واتساب
```bash
curl -X POST "http://localhost:8000/api/crm/whatsapp/send" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "customer_id": 1,
    "phone_number": "01012345678",
    "message": "مرحباً، نود الاطمئنان على رضاك"
  }'
```

---

## 🔍 الفلاتر المتاحة

### فلاتر أساسية:
- `search` - البحث في الاسم/الهاتف/البريد
- `governorate` - المحافظة
- `period` - الفترة الزمنية (this_month, last_3_months, إلخ)

### فلاتر الطلبات:
- `min_orders` - الحد الأدنى لعدد الطلبات
- `min_delivered_orders` - الحد الأدنى للطلبات المستلمة
- `has_confirmed_orders` - لديهم طلبات مؤكدة (true/false)
- `has_returned_orders` - لديهم طلبات مرتجعة (true/false)

### فلاتر التواصل:
- `no_contact_days` - لم يتم التواصل منذ X يوم
- `last_contact_from` - آخر تواصل من تاريخ
- `last_contact_to` - آخر تواصل إلى تاريخ

---

## 📊 أمثلة على حالات الاستخدام

### حالة 1: حملة تسويقية للعملاء النشطين
```bash
# 1. الحصول على العملاء المستهدفين
curl -X GET "http://localhost:8000/api/crm/customers?min_orders=3&period=last_3_months&has_returned_orders=false" \
  -H "Authorization: Bearer YOUR_TOKEN"

# 2. إرسال رسائل جماعية
curl -X POST "http://localhost:8000/api/crm/whatsapp/bulk-send" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "customer_ids": [1, 2, 3, 4, 5],
    "template_id": 11,
    "custom_variables": {
      "discount_percentage": "20",
      "offer_end_date": "2026-05-31"
    }
  }'
```

### حالة 2: متابعة العملاء غير النشطين
```bash
# 1. الحصول على العملاء الذين لم يتم التواصل معهم منذ شهرين
curl -X GET "http://localhost:8000/api/crm/customers?no_contact_days=60&min_orders=1" \
  -H "Authorization: Bearer YOUR_TOKEN"

# 2. إرسال رسالة استعادة
curl -X POST "http://localhost:8000/api/crm/whatsapp/bulk-send" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "customer_ids": [10, 11, 12],
    "template_id": 13
  }'
```

---

## 📚 التوثيق الكامل

- **[توثيق API](./CRM_API_DOCUMENTATION.md)** - شرح تفصيلي لكل endpoint
- **[دليل الاستخدام](./CRM_USAGE_GUIDE.md)** - أمثلة عملية شاملة
- **[نظرة شاملة](./CRM_SYSTEM_OVERVIEW.md)** - ملخص النظام
- **[أمثلة Frontend](./FRONTEND_INTEGRATION_EXAMPLES.md)** - تكامل React/Vue

---

## ⚠️ ملاحظة مهمة

حالياً النظام يسجل الرسائل في قاعدة البيانات فقط. لإرسال الرسائل فعلياً عبر WhatsApp:

1. سجل في WhatsApp Business API
2. حدّث `WhatsAppService.php` لإضافة منطق الإرسال
3. أضف API credentials في `.env`:
```env
WHATSAPP_API_URL=https://api.whatsapp.com
WHATSAPP_API_KEY=your_api_key
WHATSAPP_PHONE_NUMBER_ID=your_phone_number_id
```

---

## 🆘 المساعدة

إذا واجهت أي مشاكل:
1. تأكد من تشغيل الـ migrations
2. تأكد من الصلاحيات (`crm.view`, `crm.manage`)
3. راجع التوثيق الكامل
4. شغّل الاختبارات للتأكد من عمل النظام

---

**نصيحة:** ابدأ بتجربة الفلاتر البسيطة أولاً، ثم انتقل للفلاتر المعقدة والرسائل الجماعية.
