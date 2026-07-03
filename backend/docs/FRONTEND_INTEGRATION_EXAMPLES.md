# أمثلة تكامل Frontend مع CRM API

## 📋 المحتويات
- [إعداد Axios](#إعداد-axios)
- [أمثلة React/Vue](#أمثلة-reactvue)
- [أمثلة JavaScript](#أمثلة-javascript)
- [مكونات UI جاهزة](#مكونات-ui-جاهزة)

---

## ⚙️ إعداد Axios

```javascript
// api/axios.js
import axios from 'axios';

const api = axios.create({
  baseURL: 'http://your-api.com/api',
  headers: {
    'Content-Type': 'application/json',
  },
});

// Add auth token to requests
api.interceptors.request.use((config) => {
  const token = localStorage.getItem('auth_token');
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

export default api;
```

---

## 🎨 أمثلة React/Vue

### 1. مكون قائمة العملاء مع الفلاتر (React)

```jsx
import React, { useState, useEffect } from 'react';
import api from './api/axios';

const CustomerList = () => {
  const [customers, setCustomers] = useState([]);
  const [loading, setLoading] = useState(false);
  const [filters, setFilters] = useState({
    search: '',
    governorate: '',
    min_orders: '',
    period: 'all',
    no_contact_days: '',
    has_confirmed_orders: null,
    has_returned_orders: null,
  });

  const fetchCustomers = async () => {
    setLoading(true);
    try {
      // Build query string from filters
      const params = new URLSearchParams();
      Object.keys(filters).forEach(key => {
        if (filters[key] !== '' && filters[key] !== null) {
          params.append(key, filters[key]);
        }
      });

      const response = await api.get(`/crm/customers?${params.toString()}`);
      setCustomers(response.data.data);
    } catch (error) {
      console.error('Error fetching customers:', error);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchCustomers();
  }, [filters]);

  const handleFilterChange = (key, value) => {
    setFilters(prev => ({ ...prev, [key]: value }));
  };

  return (
    <div className="customer-list">
      <h2>قائمة العملاء</h2>
      
      {/* Filters */}
      <div className="filters">
        <input
          type="text"
          placeholder="بحث..."
          value={filters.search}
          onChange={(e) => handleFilterChange('search', e.target.value)}
        />
        
        <select
          value={filters.governorate}
          onChange={(e) => handleFilterChange('governorate', e.target.value)}
        >
          <option value="">جميع المحافظات</option>
          <option value="القاهرة">القاهرة</option>
          <option value="الإسكندرية">الإسكندرية</option>
          <option value="الجيزة">الجيزة</option>
        </select>

        <input
          type="number"
          placeholder="الحد الأدنى للطلبات"
          value={filters.min_orders}
          onChange={(e) => handleFilterChange('min_orders', e.target.value)}
        />

        <input
          type="number"
          placeholder="لم يتم التواصل منذ (أيام)"
          value={filters.no_contact_days}
          onChange={(e) => handleFilterChange('no_contact_days', e.target.value)}
        />

        <select
          value={filters.period}
          onChange={(e) => handleFilterChange('period', e.target.value)}
        >
          <option value="all">جميع الفترات</option>
          <option value="this_month">هذا الشهر</option>
          <option value="last_month">الشهر الماضي</option>
          <option value="last_3_months">آخر 3 أشهر</option>
          <option value="last_6_months">آخر 6 أشهر</option>
        </select>

        <label>
          <input
            type="checkbox"
            checked={filters.has_confirmed_orders === true}
            onChange={(e) => handleFilterChange('has_confirmed_orders', e.target.checked ? true : null)}
          />
          لديهم طلبات مؤكدة
        </label>

        <label>
          <input
            type="checkbox"
            checked={filters.has_returned_orders === false}
            onChange={(e) => handleFilterChange('has_returned_orders', e.target.checked ? false : null)}
          />
          بدون طلبات مرتجعة
        </label>
      </div>

      {/* Customer List */}
      {loading ? (
        <div>جاري التحميل...</div>
      ) : (
        <table>
          <thead>
            <tr>
              <th>الاسم</th>
              <th>الهاتف</th>
              <th>المحافظة</th>
              <th>عدد الطلبات</th>
              <th>الطلبات المستلمة</th>
              <th>آخر طلب</th>
              <th>آخر تواصل</th>
              <th>الإجراءات</th>
            </tr>
          </thead>
          <tbody>
            {customers.map(customer => (
              <tr key={customer.id}>
                <td>{customer.name}</td>
                <td>{customer.phone_number}</td>
                <td>{customer.governorate}</td>
                <td>{customer.orders_count}</td>
                <td>{customer.delivered_orders_count}</td>
                <td>{customer.last_order_date ? new Date(customer.last_order_date).toLocaleDateString('ar-EG') : '-'}</td>
                <td>{customer.last_contact_date ? new Date(customer.last_contact_date).toLocaleDateString('ar-EG') : '-'}</td>
                <td>
                  <button onClick={() => viewCustomer(customer.id)}>عرض</button>
                  <button onClick={() => sendWhatsApp(customer.id)}>واتساب</button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      )}
    </div>
  );
};

export default CustomerList;
```

---

### 2. مكون إحصائيات العميل (React)

```jsx
import React, { useState, useEffect } from 'react';
import api from './api/axios';

const CustomerStats = ({ customerId }) => {
  const [stats, setStats] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const fetchStats = async () => {
      try {
        const response = await api.get(`/crm/customers/${customerId}/detailed-stats`);
        setStats(response.data);
      } catch (error) {
        console.error('Error fetching stats:', error);
      } finally {
        setLoading(false);
      }
    };

    fetchStats();
  }, [customerId]);

  if (loading) return <div>جاري التحميل...</div>;
  if (!stats) return <div>لا توجد بيانات</div>;

  return (
    <div className="customer-stats">
      <h2>إحصائيات العميل: {stats.customer_info.name}</h2>

      <div className="stats-grid">
        <div className="stat-card">
          <h3>ملخص الطلبات</h3>
          <ul>
            <li>إجمالي الطلبات: {stats.orders_summary.total_orders}</li>
            <li>طلبات مستلمة: {stats.orders_summary.delivered_orders}</li>
            <li>طلبات مؤكدة: {stats.orders_summary.confirmed_orders}</li>
            <li>طلبات معلقة: {stats.orders_summary.pending_orders}</li>
            <li>طلبات ملغاة: {stats.orders_summary.cancelled_orders}</li>
            <li>طلبات مرتجعة: {stats.orders_summary.returned_orders}</li>
          </ul>
        </div>

        <div className="stat-card">
          <h3>الملخص المالي</h3>
          <ul>
            <li>إجمالي المشتريات: {stats.financial_summary.total_purchases} جنيه</li>
            <li>قيمة الطلبات المستلمة: {stats.financial_summary.total_delivered_value} جنيه</li>
            <li>قيمة الطلبات المعلقة: {stats.financial_summary.total_pending_value} جنيه</li>
            <li>متوسط قيمة الطلب: {stats.financial_summary.average_order_value} جنيه</li>
          </ul>
        </div>

        <div className="stat-card">
          <h3>التفاعل</h3>
          <ul>
            <li>آخر طلب: {stats.engagement.last_order_date ? new Date(stats.engagement.last_order_date).toLocaleDateString('ar-EG') : '-'}</li>
            <li>آخر تواصل: {stats.engagement.last_contact_date ? new Date(stats.engagement.last_contact_date).toLocaleDateString('ar-EG') : '-'}</li>
            <li>إجمالي المتابعات: {stats.engagement.total_followups}</li>
            <li>متابعات معلقة: {stats.engagement.pending_followups}</li>
          </ul>
        </div>
      </div>

      <div className="recent-orders">
        <h3>آخر الطلبات</h3>
        <table>
          <thead>
            <tr>
              <th>رقم الطلب</th>
              <th>الحالة</th>
              <th>المبلغ</th>
              <th>التاريخ</th>
            </tr>
          </thead>
          <tbody>
            {stats.recent_orders.map(order => (
              <tr key={order.id}>
                <td>{order.order_number}</td>
                <td>{order.status}</td>
                <td>{order.total_amount} جنيه</td>
                <td>{new Date(order.created_at).toLocaleDateString('ar-EG')}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
};

export default CustomerStats;
```

---

### 3. مكون إرسال رسائل الواتساب (React)

```jsx
import React, { useState, useEffect } from 'react';
import api from './api/axios';

const WhatsAppSender = ({ customerId, orderId }) => {
  const [templates, setTemplates] = useState([]);
  const [selectedTemplate, setSelectedTemplate] = useState(null);
  const [generatedMessage, setGeneratedMessage] = useState('');
  const [customVariables, setCustomVariables] = useState({});
  const [sending, setSending] = useState(false);

  useEffect(() => {
    fetchTemplates();
  }, []);

  const fetchTemplates = async () => {
    try {
      const response = await api.get('/crm/whatsapp/templates');
      setTemplates(response.data);
    } catch (error) {
      console.error('Error fetching templates:', error);
    }
  };

  const handleTemplateSelect = async (templateId) => {
    setSelectedTemplate(templateId);
    
    try {
      const response = await api.post('/crm/whatsapp/generate-message', {
        template_id: templateId,
        customer_id: customerId,
        order_id: orderId,
        custom_variables: customVariables,
      });
      
      setGeneratedMessage(response.data.message);
    } catch (error) {
      console.error('Error generating message:', error);
    }
  };

  const handleSend = async () => {
    setSending(true);
    try {
      await api.post('/crm/whatsapp/send', {
        customer_id: customerId,
        order_id: orderId,
        message: generatedMessage,
      });
      
      alert('تم إرسال الرسالة بنجاح!');
      setGeneratedMessage('');
      setSelectedTemplate(null);
    } catch (error) {
      console.error('Error sending message:', error);
      alert('فشل إرسال الرسالة');
    } finally {
      setSending(false);
    }
  };

  return (
    <div className="whatsapp-sender">
      <h3>إرسال رسالة واتساب</h3>

      <div className="template-selector">
        <label>اختر قالب:</label>
        <select
          value={selectedTemplate || ''}
          onChange={(e) => handleTemplateSelect(e.target.value)}
        >
          <option value="">-- اختر قالب --</option>
          {templates.map(template => (
            <option key={template.id} value={template.id}>
              {template.category_name} - {template.name}
            </option>
          ))}
        </select>
      </div>

      {selectedTemplate && (
        <>
          <div className="message-preview">
            <label>معاينة الرسالة:</label>
            <textarea
              value={generatedMessage}
              onChange={(e) => setGeneratedMessage(e.target.value)}
              rows={10}
            />
          </div>

          <button
            onClick={handleSend}
            disabled={sending || !generatedMessage}
          >
            {sending ? 'جاري الإرسال...' : 'إرسال'}
          </button>
        </>
      )}
    </div>
  );
};

export default WhatsAppSender;
```

---

### 4. مكون إرسال رسائل جماعية (Vue)

```vue
<template>
  <div class="bulk-whatsapp-sender">
    <h3>إرسال رسائل جماعية</h3>

    <div class="customer-selection">
      <h4>اختر العملاء المستهدفين</h4>
      
      <div class="filters">
        <input
          v-model="filters.min_orders"
          type="number"
          placeholder="الحد الأدنى للطلبات"
        />
        
        <select v-model="filters.period">
          <option value="all">جميع الفترات</option>
          <option value="last_3_months">آخر 3 أشهر</option>
          <option value="last_6_months">آخر 6 أشهر</option>
        </select>

        <button @click="fetchCustomers">بحث</button>
      </div>

      <div v-if="customers.length > 0" class="customer-list">
        <p>تم العثور على {{ customers.length }} عميل</p>
        <div class="customer-checkboxes">
          <label v-for="customer in customers" :key="customer.id">
            <input
              type="checkbox"
              :value="customer.id"
              v-model="selectedCustomers"
            />
            {{ customer.name }} ({{ customer.phone_number }})
          </label>
        </div>
      </div>
    </div>

    <div class="template-selection">
      <h4>اختر القالب</h4>
      <select v-model="selectedTemplate">
        <option value="">-- اختر قالب --</option>
        <option
          v-for="template in templates"
          :key="template.id"
          :value="template.id"
        >
          {{ template.category_name }} - {{ template.name }}
        </option>
      </select>
    </div>

    <div v-if="selectedTemplate" class="custom-variables">
      <h4>متغيرات مخصصة (اختياري)</h4>
      <input
        v-model="customVariables.discount_percentage"
        placeholder="نسبة الخصم"
      />
      <input
        v-model="customVariables.offer_end_date"
        type="date"
        placeholder="تاريخ انتهاء العرض"
      />
    </div>

    <button
      @click="sendBulk"
      :disabled="sending || selectedCustomers.length === 0 || !selectedTemplate"
    >
      {{ sending ? 'جاري الإرسال...' : `إرسال إلى ${selectedCustomers.length} عميل` }}
    </button>

    <div v-if="result" class="result">
      <h4>النتيجة:</h4>
      <p>تم الإرسال: {{ result.sent }}</p>
      <p>فشل: {{ result.failed }}</p>
    </div>
  </div>
</template>

<script>
import api from './api/axios';

export default {
  name: 'BulkWhatsAppSender',
  data() {
    return {
      filters: {
        min_orders: 3,
        period: 'last_3_months',
      },
      customers: [],
      selectedCustomers: [],
      templates: [],
      selectedTemplate: null,
      customVariables: {},
      sending: false,
      result: null,
    };
  },
  mounted() {
    this.fetchTemplates();
  },
  methods: {
    async fetchCustomers() {
      try {
        const params = new URLSearchParams(this.filters);
        const response = await api.get(`/crm/customers?${params.toString()}`);
        this.customers = response.data.data;
      } catch (error) {
        console.error('Error fetching customers:', error);
      }
    },
    async fetchTemplates() {
      try {
        const response = await api.get('/crm/whatsapp/templates');
        this.templates = response.data;
      } catch (error) {
        console.error('Error fetching templates:', error);
      }
    },
    async sendBulk() {
      this.sending = true;
      this.result = null;
      
      try {
        const response = await api.post('/crm/whatsapp/bulk-send', {
          customer_ids: this.selectedCustomers,
          template_id: this.selectedTemplate,
          custom_variables: this.customVariables,
        });
        
        this.result = response.data;
        alert(`تم إرسال ${response.data.sent} رسالة بنجاح!`);
      } catch (error) {
        console.error('Error sending bulk messages:', error);
        alert('فشل إرسال الرسائل');
      } finally {
        this.sending = false;
      }
    },
  },
};
</script>
```

---

## 📱 أمثلة JavaScript خام

### 1. جلب العملاء مع الفلاتر

```javascript
async function fetchCustomers(filters) {
  const params = new URLSearchParams();
  
  // Add filters to params
  if (filters.search) params.append('search', filters.search);
  if (filters.governorate) params.append('governorate', filters.governorate);
  if (filters.min_orders) params.append('min_orders', filters.min_orders);
  if (filters.no_contact_days) params.append('no_contact_days', filters.no_contact_days);
  
  try {
    const response = await fetch(`/api/crm/customers?${params.toString()}`, {
      headers: {
        'Authorization': `Bearer ${localStorage.getItem('auth_token')}`,
      },
    });
    
    const data = await response.json();
    return data.data;
  } catch (error) {
    console.error('Error:', error);
    return [];
  }
}

// Usage
const customers = await fetchCustomers({
  governorate: 'القاهرة',
  min_orders: 3,
  no_contact_days: 30,
});
```

### 2. إرسال رسالة واتساب

```javascript
async function sendWhatsAppMessage(customerId, message) {
  try {
    const response = await fetch('/api/crm/whatsapp/send', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Authorization': `Bearer ${localStorage.getItem('auth_token')}`,
      },
      body: JSON.stringify({
        customer_id: customerId,
        message: message,
      }),
    });
    
    const data = await response.json();
    return data;
  } catch (error) {
    console.error('Error:', error);
    throw error;
  }
}

// Usage
await sendWhatsAppMessage(5, 'مرحباً، نود الاطمئنان على رضاك');
```

---

## 🎨 CSS للمكونات

```css
/* Customer List Styles */
.customer-list {
  padding: 20px;
}

.filters {
  display: flex;
  gap: 10px;
  margin-bottom: 20px;
  flex-wrap: wrap;
}

.filters input,
.filters select {
  padding: 8px 12px;
  border: 1px solid #ddd;
  border-radius: 4px;
  font-size: 14px;
}

.filters label {
  display: flex;
  align-items: center;
  gap: 5px;
}

table {
  width: 100%;
  border-collapse: collapse;
}

table th,
table td {
  padding: 12px;
  text-align: right;
  border-bottom: 1px solid #ddd;
}

table th {
  background-color: #f5f5f5;
  font-weight: bold;
}

/* Stats Styles */
.customer-stats {
  padding: 20px;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
  gap: 20px;
  margin-bottom: 30px;
}

.stat-card {
  background: #f9f9f9;
  padding: 20px;
  border-radius: 8px;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.stat-card h3 {
  margin-top: 0;
  color: #333;
}

.stat-card ul {
  list-style: none;
  padding: 0;
}

.stat-card li {
  padding: 8px 0;
  border-bottom: 1px solid #eee;
}

/* WhatsApp Sender Styles */
.whatsapp-sender {
  padding: 20px;
  background: #fff;
  border-radius: 8px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.template-selector,
.message-preview {
  margin-bottom: 20px;
}

.template-selector label,
.message-preview label {
  display: block;
  margin-bottom: 8px;
  font-weight: bold;
}

.template-selector select,
.message-preview textarea {
  width: 100%;
  padding: 10px;
  border: 1px solid #ddd;
  border-radius: 4px;
  font-size: 14px;
}

button {
  background-color: #25D366;
  color: white;
  padding: 12px 24px;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 16px;
}

button:hover {
  background-color: #128C7E;
}

button:disabled {
  background-color: #ccc;
  cursor: not-allowed;
}
```

---

**ملاحظة:** هذه أمثلة توضيحية. قد تحتاج إلى تعديلها حسب احتياجات مشروعك.
