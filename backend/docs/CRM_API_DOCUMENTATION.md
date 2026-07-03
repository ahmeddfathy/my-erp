# CRM & WhatsApp API Documentation

## نظرة عامة
هذا التوثيق يشرح كيفية استخدام API الخاص بنظام CRM ورسائل الواتساب مع الفلاتر المتقدمة.

---

## 📋 Customers API

### 1. قائمة العملاء مع الفلاتر المتقدمة
**Endpoint:** `GET /api/crm/customers`

**الفلاتر المتاحة:**

#### البحث الأساسي
- `search` - البحث في الاسم، رقم الهاتف، البريد الإلكتروني
- `governorate` - فلترة حسب المحافظة
- `blacklisted` - عرض العملاء المحظورين فقط (true/false)
- `follow_up_status` - حالة المتابعة

#### فلاتر التواصل
- `last_contact_from` - آخر تواصل من تاريخ (YYYY-MM-DD)
- `last_contact_to` - آخر تواصل إلى تاريخ (YYYY-MM-DD)
- `no_contact_days` - العملاء الذين لم يتم التواصل معهم منذ X يوم

#### فلاتر الطلبات
- `last_order_from` - آخر طلب من تاريخ (YYYY-MM-DD)
- `last_order_to` - آخر طلب إلى تاريخ (YYYY-MM-DD)
- `min_orders` - الحد الأدنى لعدد الطلبات
- `max_orders` - الحد الأقصى لعدد الطلبات
- `min_delivered_orders` - الحد الأدنى للطلبات المستلمة
- `has_confirmed_orders` - العملاء الذين لديهم طلبات مؤكدة (true/false)
- `has_returned_orders` - العملاء الذين لديهم طلبات مرتجعة (true/false)

#### فلاتر الفترة الزمنية
- `period` - الفترة الزمنية (this_month, last_month, last_3_months, last_6_months, custom, all)
- `date_from` - من تاريخ (عند استخدام period=custom)
- `date_to` - إلى تاريخ (عند استخدام period=custom)

#### الترتيب والصفحات
- `sort` - الترتيب حسب (created_at, name, orders_count, total_purchases, last_order_date)
- `dir` - اتجاه الترتيب (asc, desc)
- `per_page` - عدد النتائج في الصفحة (افتراضي: 20)

**مثال على الطلب:**
```bash
GET /api/crm/customers?search=محمد&governorate=القاهرة&min_orders=3&period=last_3_months&sort=total_purchases&dir=desc
```

**الاستجابة:**
```json
{
  "data": [
    {
      "id": 1,
      "name": "محمد أحمد",
      "phone_number": "01012345678",
      "email": "mohamed@example.com",
      "governorate": "القاهرة",
      "orders_count": 5,
      "total_purchases": 2500.00,
      "last_order_date": "2026-04-15T10:30:00.000000Z",
      "delivered_orders_count": 4,
      "confirmed_orders_count": 1,
      "returned_orders_count": 0,
      "last_contact_date": "2026-04-20T14:20:00.000000Z",
      "orders": [...]
    }
  ],
  "current_page": 1,
  "total": 150,
  "per_page": 20
}
```

---

### 2. إحصائيات تفصيلية للعميل
**Endpoint:** `GET /api/crm/customers/{customer}/detailed-stats`

**الاستجابة:**
```json
{
  "customer_info": {
    "id": 1,
    "name": "محمد أحمد",
    "phone_number": "01012345678",
    "email": "mohamed@example.com",
    "governorate": "القاهرة",
    "created_at": "2025-01-15T10:00:00.000000Z"
  },
  "orders_summary": {
    "total_orders": 10,
    "delivered_orders": 8,
    "confirmed_orders": 1,
    "pending_orders": 0,
    "cancelled_orders": 1,
    "returned_orders": 0,
    "shipped_orders": 0
  },
  "financial_summary": {
    "total_purchases": 5000.00,
    "total_delivered_value": 4500.00,
    "total_pending_value": 500.00,
    "average_order_value": 500.00
  },
  "engagement": {
    "last_order_date": "2026-04-15T10:30:00.000000Z",
    "last_contact_date": "2026-04-20T14:20:00.000000Z",
    "total_followups": 15,
    "pending_followups": 2
  },
  "recent_orders": [...]
}
```

---

## 💬 WhatsApp API

### 1. الحصول على قوالب الرسائل
**Endpoint:** `GET /api/crm/whatsapp/templates`

**الاستجابة:**
```json
[
  {
    "id": 1,
    "category_id": 1,
    "category_name": "تأكيد الطلبات",
    "name": "تأكيد طلب جديد",
    "body": "مرحباً {customer_name}،\n\nتم تأكيد طلبك رقم: {order_number}\nالمبلغ الإجمالي: {order_total} جنيه\n\nشكراً لثقتكم بنا! 🌟",
    "variables": ["customer_name", "order_number", "order_total"],
    "is_active": true
  }
]
```

---

### 2. توليد رسالة من قالب
**Endpoint:** `POST /api/crm/whatsapp/generate-message`

**البيانات المطلوبة:**
```json
{
  "template_id": 1,
  "customer_id": 5,
  "order_id": 123,
  "custom_variables": {
    "delivery_date": "2026-05-10"
  }
}
```

**الاستجابة:**
```json
{
  "message": "مرحباً محمد أحمد،\n\nتم تأكيد طلبك رقم: ORD-000123\nالمبلغ الإجمالي: 500.00 جنيه\n\nشكراً لثقتكم بنا! 🌟",
  "template": {...}
}
```

---

### 3. إرسال رسالة واتساب
**Endpoint:** `POST /api/crm/whatsapp/send`

**البيانات المطلوبة:**
```json
{
  "customer_id": 5,
  "phone_number": "01012345678",
  "message": "مرحباً، نود الاطمئنان على رضاك عن الطلب",
  "order_id": 123,
  "follow_up_id": 45
}
```

**الاستجابة:**
```json
{
  "message": "Message queued for sending",
  "message_id": 789,
  "status": "pending",
  "note": "WhatsApp API integration required for actual sending"
}
```

---

### 4. إرسال رسائل جماعية
**Endpoint:** `POST /api/crm/whatsapp/bulk-send`

**البيانات المطلوبة:**
```json
{
  "customer_ids": [1, 2, 3, 4, 5],
  "template_id": 1,
  "custom_variables": {
    "offer_date": "2026-05-01"
  }
}
```

**الاستجابة:**
```json
{
  "message": "Bulk send completed",
  "sent": 5,
  "failed": 0,
  "details": {
    "sent": [
      {
        "customer_id": 1,
        "phone": "01012345678",
        "status": "queued"
      }
    ],
    "failed": []
  }
}
```

---

### 5. رسائل العميل
**Endpoint:** `GET /api/crm/whatsapp/customers/{customerId}/messages`

**الاستجابة:**
```json
{
  "customer": {...},
  "messages": [
    {
      "id": 1,
      "message_content": "مرحباً...",
      "sent_at": "2026-04-20T10:00:00.000000Z",
      "delivery_status": "delivered",
      "response_received_at": "2026-04-20T10:15:00.000000Z",
      "order_number": "ORD-000123"
    }
  ],
  "total_messages": 10,
  "delivered_messages": 9,
  "responded_messages": 5
}
```

---

### 6. رسائل الطلب
**Endpoint:** `GET /api/crm/whatsapp/orders/{orderId}/messages`

**الاستجابة:**
```json
{
  "order": {
    "id": 123,
    "order_number": "ORD-000123",
    "customer_name": "محمد أحمد",
    "customer_phone": "01012345678",
    "status": "delivered"
  },
  "messages": [...]
}
```

---

### 7. إحصائيات الواتساب
**Endpoint:** `GET /api/crm/whatsapp/statistics`

**المعاملات:**
- `start_date` - من تاريخ (YYYY-MM-DD)
- `end_date` - إلى تاريخ (YYYY-MM-DD)

**الاستجابة:**
```json
{
  "total_messages": 500,
  "delivered_messages": 480,
  "pending_messages": 15,
  "failed_messages": 5,
  "responded_messages": 200,
  "response_rate": 41.67
}
```

---

## 🎯 أمثلة على حالات الاستخدام

### مثال 1: العملاء الذين لم يتم التواصل معهم منذ شهر
```bash
GET /api/crm/customers?no_contact_days=30&sort=last_order_date&dir=desc
```

### مثال 2: العملاء الذين طلبوا أكثر من 3 مرات واستلموا جميع الطلبات
```bash
GET /api/crm/customers?min_orders=3&min_delivered_orders=3&has_returned_orders=false
```

### مثال 3: العملاء في القاهرة الذين لديهم طلبات مؤكدة
```bash
GET /api/crm/customers?governorate=القاهرة&has_confirmed_orders=true
```

### مثال 4: العملاء الذين طلبوا في آخر 3 أشهر ولم يتم التواصل معهم منذ أسبوعين
```bash
GET /api/crm/customers?period=last_3_months&no_contact_days=14
```

---

## 📊 المتغيرات المتاحة في قوالب الرسائل

### متغيرات العميل
- `{customer_name}` - اسم العميل
- `{customer_phone}` - رقم هاتف العميل

### متغيرات الطلب
- `{order_number}` - رقم الطلب
- `{order_total}` - إجمالي الطلب
- `{order_status}` - حالة الطلب (بالعربي)
- `{order_items}` - قائمة المنتجات في الطلب

### متغيرات مخصصة
يمكنك إضافة أي متغيرات مخصصة عند توليد الرسالة باستخدام `custom_variables`.

---

## 🔐 الصلاحيات المطلوبة

- `crm.view` - عرض بيانات CRM والواتساب
- `crm.manage` - إدارة العملاء وإرسال الرسائل

---

## ⚠️ ملاحظات مهمة

1. **تكامل WhatsApp API**: حالياً النظام يسجل الرسائل فقط. يجب تكامل WhatsApp Business API لإرسال الرسائل فعلياً.

2. **تنسيق أرقام الهواتف**: يتم تنسيق الأرقام تلقائياً لإضافة كود الدولة (+20 لمصر).

3. **الفلاتر المتقدمة**: يمكن دمج عدة فلاتر معاً للحصول على نتائج دقيقة.

4. **الأداء**: عند استخدام فلاتر معقدة على قاعدة بيانات كبيرة، قد يستغرق الاستعلام وقتاً أطول.

---

## 🚀 التطوير المستقبلي

- [ ] تكامل WhatsApp Business API
- [ ] جدولة الرسائل التلقائية
- [ ] تقارير تفاعل العملاء
- [ ] AI لتحليل ردود العملاء
- [ ] إشعارات تلقائية عند تغيير حالة الطلب
