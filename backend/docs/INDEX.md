# فهرس التوثيق - نظام CRM والواتساب

## 📚 الملفات المتاحة

### 🚀 البدء السريع
- **[QUICK_START.md](./QUICK_START.md)** - ابدأ في 5 دقائق
  - الإعداد الأولي
  - أمثلة سريعة
  - حالات استخدام أساسية

### 📖 التوثيق الكامل
- **[CRM_API_DOCUMENTATION.md](./CRM_API_DOCUMENTATION.md)** - توثيق API شامل
  - جميع الـ endpoints
  - المعاملات والفلاتر
  - أمثلة الطلبات والاستجابات
  - المتغيرات المتاحة

- **[CRM_USAGE_GUIDE.md](./CRM_USAGE_GUIDE.md)** - دليل الاستخدام التفصيلي
  - إدارة العملاء
  - الفلاتر المتقدمة
  - رسائل الواتساب
  - أمثلة عملية شاملة

- **[CRM_SYSTEM_OVERVIEW.md](./CRM_SYSTEM_OVERVIEW.md)** - نظرة شاملة على النظام
  - الميزات الجديدة
  - الملفات المضافة
  - API Endpoints
  - حالات الاستخدام

### 💻 تكامل Frontend
- **[FRONTEND_INTEGRATION_EXAMPLES.md](./FRONTEND_INTEGRATION_EXAMPLES.md)** - أمثلة تكامل Frontend
  - مكونات React
  - مكونات Vue
  - أمثلة JavaScript خام
  - CSS جاهز

### 🔧 أدوات التطوير
- **[POSTMAN_COLLECTION.json](./POSTMAN_COLLECTION.json)** - مجموعة Postman
  - جميع الـ endpoints جاهزة للاختبار
  - أمثلة على الطلبات
  - متغيرات قابلة للتخصيص

---

## 📋 الملفات حسب الحاجة

### إذا كنت مطور Backend:
1. ابدأ بـ [QUICK_START.md](./QUICK_START.md)
2. راجع [CRM_API_DOCUMENTATION.md](./CRM_API_DOCUMENTATION.md)
3. استخدم [POSTMAN_COLLECTION.json](./POSTMAN_COLLECTION.json) للاختبار

### إذا كنت مطور Frontend:
1. ابدأ بـ [QUICK_START.md](./QUICK_START.md)
2. راجع [FRONTEND_INTEGRATION_EXAMPLES.md](./FRONTEND_INTEGRATION_EXAMPLES.md)
3. استخدم [CRM_API_DOCUMENTATION.md](./CRM_API_DOCUMENTATION.md) كمرجع

### إذا كنت مدير مشروع:
1. اقرأ [CRM_SYSTEM_OVERVIEW.md](./CRM_SYSTEM_OVERVIEW.md)
2. راجع [CRM_USAGE_GUIDE.md](./CRM_USAGE_GUIDE.md)
3. راجع الملف الرئيسي [SUMMARY_AR.md](../../SUMMARY_AR.md)

---

## 🎯 الميزات الرئيسية

### 1. فلاتر متقدمة للعملاء
- فلترة حسب التواصل (آخر تواصل، لم يتم التواصل منذ X يوم)
- فلترة حسب الطلبات (عدد الطلبات، المستلمة، المؤكدة، المرتجعة)
- فلترة حسب المحافظة والفترة الزمنية
- دمج عدة فلاتر معاً

### 2. إحصائيات تفصيلية
- ملخص الطلبات (مستلم، مؤكد، ملغي، مرتجع)
- الملخص المالي (إجمالي المشتريات، متوسط قيمة الطلب)
- معلومات التفاعل (آخر طلب، آخر تواصل، المتابعات)

### 3. نظام رسائل الواتساب
- 13 قالب جاهز في 5 فئات
- إرسال رسائل فردية وجماعية
- توليد رسائل مخصصة
- تتبع حالة الرسائل
- إحصائيات شاملة

---

## 📊 API Endpoints

### العملاء (2 endpoints)
```
GET  /api/crm/customers                      # قائمة مع فلاتر
GET  /api/crm/customers/{id}/detailed-stats  # إحصائيات تفصيلية
```

### الواتساب (11 endpoints)
```
GET    /api/crm/whatsapp/templates
GET    /api/crm/whatsapp/categories
POST   /api/crm/whatsapp/templates
PUT    /api/crm/whatsapp/templates/{id}
DELETE /api/crm/whatsapp/templates/{id}
POST   /api/crm/whatsapp/generate-message
POST   /api/crm/whatsapp/send
POST   /api/crm/whatsapp/bulk-send
GET    /api/crm/whatsapp/customers/{id}/messages
GET    /api/crm/whatsapp/orders/{id}/messages
GET    /api/crm/whatsapp/statistics
```

---

## 🧪 الاختبارات

```bash
# تشغيل جميع اختبارات CRM
php artisan test --filter=CRM

# تشغيل اختبارات محددة
php artisan test tests/Feature/CRM/CustomerFilterTest.php
php artisan test tests/Feature/CRM/WhatsAppTest.php
```

---

## 📦 الملفات المضافة

### Controllers
- `WhatsAppController.php` - إدارة رسائل الواتساب

### Services
- `WhatsAppService.php` - منطق إرسال الرسائل

### Seeders
- `WhatsAppTemplatesSeeder.php` - قوالب الرسائل الجاهزة

### Tests
- `CustomerFilterTest.php` - اختبارات الفلاتر
- `WhatsAppTest.php` - اختبارات الواتساب

### Documentation
- 5 ملفات توثيق شاملة
- 1 ملف Postman Collection

---

## ⚠️ ملاحظات مهمة

### تكامل WhatsApp API
حالياً النظام يسجل الرسائل في قاعدة البيانات فقط. لإرسال الرسائل فعلياً:
1. سجل في WhatsApp Business API
2. حدّث `WhatsAppService.php`
3. أضف credentials في `.env`

### الصلاحيات المطلوبة
- `crm.view` - عرض البيانات
- `crm.manage` - إدارة وإرسال الرسائل

---

## 🆘 الدعم

إذا واجهت أي مشاكل:
1. راجع [QUICK_START.md](./QUICK_START.md)
2. تحقق من الصلاحيات
3. شغّل الاختبارات
4. راجع التوثيق الكامل

---

## 📈 الإحصائيات

- ✅ 7 ملفات جديدة
- ✅ 2 ملف محدث
- ✅ 5 ملفات توثيق
- ✅ 13 endpoint جديد
- ✅ 13 قالب رسائل
- ✅ 15+ فلتر متقدم

---

**آخر تحديث:** مايو 2026  
**الإصدار:** 1.0.0  
**الحالة:** ✅ جاهز للاستخدام
