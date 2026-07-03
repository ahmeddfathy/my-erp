import { useState, useEffect, useCallback } from 'react';
import { useNavigate } from 'react-router-dom';
import api from '../../config/api';
import { 
  Phone, 
  MessageSquare, 
  Calendar, 
  CheckCircle, 
  Clock, 
  AlertCircle, 
  Plus,
  Eye,
  X,
  MessageCircle,
  Search,
  ExternalLink
} from 'lucide-react';
import PageNavbar from '../../components/PageNavbar';
import StatCard from '../../components/StatCard';
import { useConfirm } from '../../components/ConfirmDialog';
import { useToast } from '../../components/ToastNotification';

const FollowupManager = () => {
  const navigate = useNavigate();
  const confirm = useConfirm();
  const toast = useToast();
  const [followups, setFollowups] = useState([]);
  const [followupTypes, setFollowupTypes] = useState([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [filterStatus, setFilterStatus] = useState('');
  const [filterType, setFilterType] = useState('');
  const [filterDate, setFilterDate] = useState('');
  const [pagination, setPagination] = useState(null);
  const [page, setPage] = useState(1);

  // Modal states
  const [showCreateModal, setShowCreateModal] = useState(false);
  const [showDetailsModal, setShowDetailsModal] = useState(false);
  const [showLogModal, setShowLogModal] = useState(false);
  const [selectedFollowup, setSelectedFollowup] = useState(null);
  
  // Form states
  const [createForm, setCreateForm] = useState({
    customer_id: '',
    order_id: '',
    followup_type_id: '',
    scheduled_date: '',
    notes: '',
    next_followup_date: ''
  });
  
  const [customers, setCustomers] = useState([]);
  const [orders, setOrders] = useState([]);
  
  const [saving, setSaving] = useState(false);

  const fetchFollowups = useCallback(async (p = 1) => {
    setLoading(true);
    try {
      const params = new URLSearchParams({ page: p });
      if (search) params.set('search', search);
      if (filterStatus) params.set('status', filterStatus);
      if (filterType) params.set('followup_type_id', filterType);
      if (filterDate) params.set('date_filter', filterDate);
      
      const response = await api.get(`/customer-followups?${params}`);
      setFollowups(response.data.data || []);
      if (response.data.last_page) {
        setPagination({
          current: response.data.current_page,
          last: response.data.last_page,
          total: response.data.total
        });
      }
    } catch (err) {
      toast.error('فشل تحميل المتابعات');
    } finally {
      setLoading(false);
    }
  }, [search, filterStatus, filterType, filterDate]);

  const fetchFollowupTypes = useCallback(async () => {
    try {
      const response = await api.get('/followup-types');
      const body = response.data;
      setFollowupTypes(Array.isArray(body) ? body : (body?.data ?? []));
    } catch (err) {
      console.error('Failed to load followup types:', err);
    }
  }, []);

  const fetchCustomers = useCallback(async () => {
    try {
      const response = await api.get('/crm/customers');
      setCustomers(response.data.data || response.data || []);
    } catch (err) {
      console.error('Failed to load customers:', err);
    }
  }, []);

  const fetchOrders = useCallback(async () => {
    try {
      const response = await api.get('/orders?per_page=100');
      setOrders(response.data.data || []);
    } catch (err) {
      console.error('Failed to load orders:', err);
    }
  }, []);

  useEffect(() => {
    const timeout = setTimeout(() => {
      setPage(1);
      fetchFollowups(1);
    }, 350);
    return () => clearTimeout(timeout);
  }, [search, filterStatus, filterType, filterDate]);

  useEffect(() => {
    fetchFollowups(page);
  }, [page]);

  useEffect(() => {
    fetchFollowupTypes();
    fetchCustomers();
    fetchOrders();
  }, []);

  const handleCreateFollowup = async (e) => {
    e.preventDefault();
    setSaving(true);
    
    try {
      await api.post('/customer-followups', createForm);
      setShowCreateModal(false);
      setCreateForm({
        customer_id: '',
        order_id: '',
        followup_type_id: '',
        scheduled_date: '',
        notes: '',
        next_followup_date: ''
      });
      toast.success('تم إنشاء المتابعة بنجاح');
      fetchFollowups(1);
    } catch (err) {
      const errors = err.response?.data?.errors;
      const errorMsg = errors ? Object.values(errors).flat().join(' | ') : err.response?.data?.message || 'فشل إنشاء المتابعة';
      toast.error(errorMsg);
    } finally {
      setSaving(false);
    }
  };

  const handleCompleteFollowup = async (followup) => {
    const isPendingResponse = followup.followup_type?.name === 'انتظار رد العميل';
    const confirmed = await confirm({
      title: 'إتمام المتابعة',
      message: isPendingResponse && followup.order_id
        ? `هل تريد إتمام المتابعة والانتقال إلى الطلب رقم ${followup.order?.order_number || followup.order_id} لتحديث حالته؟`
        : `هل أنت متأكد من إتمام هذه المتابعة؟`,
      type: 'success',
      confirmLabel: 'إتمام'
    });

    if (!confirmed) return;

    try {
      await api.post(`/customer-followups/${followup.id}/complete`);
      toast.success('تم إتمام المتابعة');
      fetchFollowups(page);
      // بعد الإتمام، حول المستخدم على صفحة الطلب عشان يحدث حالته
      if (isPendingResponse && followup.order_id) {
        navigate(`/orders/${followup.order_id}`);
      }
    } catch (err) {
      toast.error('فشل إتمام المتابعة');
    }
  };

  const handleCancelFollowup = async (followup) => {
    const confirmed = await confirm({
      title: 'إلغاء المتابعة',
      message: `هل أنت متأكد من إلغاء هذه المتابعة؟`,
      type: 'danger',
      confirmLabel: 'إلغاء'
    });

    if (!confirmed) return;

    try {
      await api.post(`/customer-followups/${followup.id}/cancel`);
      toast.success('تم إلغاء المتابعة');
      fetchFollowups(page);
    } catch (err) {
      toast.error('فشل إلغاء المتابعة');
    }
  };

  const viewFollowupDetails = async (followup) => {
    try {
      const response = await api.get(`/customer-followups/${followup.id}`);
      setSelectedFollowup(response.data);
      setShowDetailsModal(true);
    } catch (err) {
      toast.error('فشل تحميل تفاصيل المتابعة');
    }
  };

  const viewFollowupLogs = async (followup) => {
    try {
      const response = await api.get(`/customer-followups/${followup.id}/logs`);
      setSelectedFollowup({...followup, logs: response.data.data || []});
      setShowLogModal(true);
    } catch (err) {
      toast.error('فشل تحميل سجل المتابعة');
    }
  };

  const getStatusBadge = (status) => {
    const STATUS_MAP = {
      scheduled: { label: 'مجدول', color: '#4338ca', bg: '#eef2ff' },
      in_progress: { label: 'جاري', color: '#d97706', bg: '#fef3c7' },
      completed: { label: 'مكتمل', color: '#16a34a', bg: '#dcfce7' },
      cancelled: { label: 'ملغي', color: '#dc2626', bg: '#fee2e2' },
      missed: { label: 'فائت', color: '#64748b', bg: '#f1f5f9' }
    };
    
    const st = STATUS_MAP[status] || { label: status, color: '#64748b', bg: '#f1f5f9' };
    
    return (
      <span style={{ 
        padding: '4px 10px', 
        borderRadius: '20px', 
        fontSize: '11px', 
        fontWeight: 700, 
        backgroundColor: st.bg, 
        color: st.color,
        display: 'inline-flex',
        alignItems: 'center',
        gap: '4px'
      }}>
        {st.label}
      </span>
    );
  };

  const getPriorityBadge = (followup) => {
    if (followup.is_overdue) {
      return <span style={{ 
        padding: '4px 10px', 
        borderRadius: '20px', 
        fontSize: '11px', 
        fontWeight: 700, 
        backgroundColor: '#fee2e2', 
        color: '#dc2626',
        display: 'inline-flex',
        alignItems: 'center',
        gap: '4px'
      }}>
        <AlertCircle size={14} />
        متأخر
      </span>;
    }
    
    if (followup.is_due_today) {
      return <span style={{ 
        padding: '4px 10px', 
        borderRadius: '20px', 
        fontSize: '11px', 
        fontWeight: 700, 
        backgroundColor: '#fef3c7', 
        color: '#d97706',
        display: 'inline-flex',
        alignItems: 'center',
        gap: '4px'
      }}>
        <Clock size={14} />
        اليوم
      </span>;
    }
    
    return null;
  };

  const getActionTypeIcon = (actionType) => {
    const icons = {
      call: <Phone size={16} />,
      sms: <MessageSquare size={16} />,
      whatsapp: <MessageCircle size={16} />,
      email: <MessageSquare size={16} />,
      note: <AlertCircle size={16} />
    };
    return icons[actionType] || <AlertCircle size={16} />;
  };

  const FollowupCard = ({ followup }) => (
    <div className="card" style={{ marginBottom: '16px', padding: '20px' }}>
      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', marginBottom: '16px' }}>
        <div style={{ flex: 1 }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '8px', flexWrap: 'wrap' }}>
            <h3 style={{ margin: 0, fontSize: '16px', fontWeight: 800, color: 'var(--text)' }}>{followup.customer?.name}</h3>
            {getPriorityBadge(followup)}
            {getStatusBadge(followup.status)}
          </div>
          <p style={{ fontSize: '13px', color: 'var(--text-muted)', marginBottom: '4px' }}>{followup.followup_type?.name}</p>
          {followup.order && (
            <p style={{ fontSize: '13px', color: 'var(--text-muted)' }}>طلب: {followup.order.order_number}</p>
          )}
        </div>
        <div style={{ textAlign: 'left' }}>
          <p style={{ fontSize: '12px', color: 'var(--text-muted)', marginBottom: '4px' }}>موعد المتابعة</p>
          <p style={{ fontSize: '13px', fontWeight: 600 }}>
            {new Date(followup.scheduled_date).toLocaleDateString('ar-EG')}
          </p>
          <p style={{ fontSize: '12px', color: 'var(--text-muted)' }}>
            {new Date(followup.scheduled_date).toLocaleTimeString('ar-EG', {hour: '2-digit', minute:'2-digit'})}
          </p>
        </div>
      </div>

      {followup.notes && (
        <div style={{ marginBottom: '16px', padding: '12px', backgroundColor: 'var(--bg)', borderRadius: '8px' }}>
          <p style={{ fontSize: '13px', color: 'var(--text-secondary)', margin: 0, lineHeight: '1.5' }}>{followup.notes}</p>
        </div>
      )}

      <div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap' }}>
        {followup.order_id && (
          <button
            onClick={() => navigate(`/orders/${followup.order_id}`)}
            className="btn btn-secondary"
            style={{ flex: 1, minWidth: '120px', display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '6px', padding: '8px 12px', fontSize: '13px', color: '#0ea5e9' }}
          >
            <ExternalLink size={14} />
            فتح الطلب
          </button>
        )}
        <button
          onClick={() => viewFollowupDetails(followup)}
          className="btn btn-secondary"
          style={{ flex: 1, minWidth: '120px', display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '6px', padding: '8px 12px', fontSize: '13px' }}
        >
          <Eye size={14} />
          التفاصيل
        </button>
        <button
          onClick={() => viewFollowupLogs(followup)}
          className="btn btn-secondary"
          style={{ flex: 1, minWidth: '120px', display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '6px', padding: '8px 12px', fontSize: '13px' }}
        >
          <MessageSquare size={14} />
          السجل
        </button>
        {followup.status === 'scheduled' && (
          <button
            onClick={() => handleCompleteFollowup(followup)}
            className="btn btn-primary"
            style={{ flex: 1, minWidth: '120px', display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '6px', padding: '8px 12px', fontSize: '13px', background: 'linear-gradient(135deg, #16a34a, #15803d)' }}
          >
            <CheckCircle size={14} />
            إتمام
          </button>
        )}
        {['scheduled', 'in_progress'].includes(followup.status) && (
          <button
            onClick={() => handleCancelFollowup(followup)}
            className="btn btn-secondary"
            style={{ flex: 1, minWidth: '120px', display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '6px', padding: '8px 12px', fontSize: '13px', color: '#dc2626' }}
          >
            <X size={14} />
            إلغاء
          </button>
        )}
      </div>
    </div>
  );

  return (
    <div>
      <PageNavbar 
        title="المتابعات" 
        subtitle="إدارة التواصل والمتابعة مع العملاء"
        breadcrumbs={['العملاء', 'المتابعات']}
      />

      {/* Statistics Cards */}
      <div className="stats-grid" style={{ marginBottom: '20px' }}>
        <StatCard
          label="إجمالي المتابعات"
          value={followups.length}
          icon={<Calendar size={22} />}
          color="#4338ca"
        />
        <StatCard
          label="اليوم"
          value={followups.filter(f => f.is_due_today).length}
          icon={<Clock size={22} />}
          color="#d97706"
        />
        <StatCard
          label="متأخرة"
          value={followups.filter(f => f.is_overdue).length}
          icon={<AlertCircle size={22} />}
          color="#dc2626"
        />
        <StatCard
          label="مكتملة"
          value={followups.filter(f => f.status === 'completed').length}
          icon={<CheckCircle size={22} />}
          color="#16a34a"
        />
      </div>

      {/* Filters and Actions */}
      <div className="card" style={{ marginBottom: '20px', padding: '16px' }}>
        <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
          <div style={{ display: 'flex', gap: '12px', flexWrap: 'wrap', alignItems: 'center', width: '100%' }}>
            <div style={{ position: 'relative', flex: '2 1 250px' }}>
              <Search size={16} style={{ position: 'absolute', right: '12px', top: '12px', color: 'var(--text-muted)' }} />
              <input
                type="text"
                placeholder="ابحث في المتابعات..."
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                className="input-field"
                style={{ paddingRight: '36px', margin: 0, width: '100%', borderRadius: '12px' }}
              />
            </div>
            
            <select
              value={filterStatus}
              onChange={(e) => setFilterStatus(e.target.value)}
              className="input-field"
              style={{ margin: 0, flex: '1 1 150px', minWidth: '150px', width: 'auto', borderRadius: '12px' }}
            >
              <option value="">كل الحالات</option>
              <option value="scheduled">مجدول</option>
              <option value="in_progress">جاري</option>
              <option value="completed">مكتمل</option>
              <option value="cancelled">ملغي</option>
              <option value="missed">فائت</option>
            </select>
            
            <select
              value={filterType}
              onChange={(e) => setFilterType(e.target.value)}
              className="input-field"
              style={{ margin: 0, flex: '1 1 150px', minWidth: '150px', width: 'auto', borderRadius: '12px' }}
            >
              <option value="">كل الأنواع</option>
              {followupTypes.map(type => (
                <option key={type.id} value={type.id}>{type.name}</option>
              ))}
            </select>
            
            <select
              value={filterDate}
              onChange={(e) => setFilterDate(e.target.value)}
              className="input-field"
              style={{ margin: 0, flex: '1 1 150px', minWidth: '150px', width: 'auto', borderRadius: '12px' }}
            >
              <option value="">كل التواريخ</option>
              <option value="overdue">متأخرة</option>
              <option value="today">اليوم</option>
              <option value="this_week">هذا الأسبوع</option>
              <option value="this_month">هذا الشهر</option>
            </select>
            
            <button
              onClick={() => setShowCreateModal(true)}
              className="btn btn-primary"
              style={{ display: 'flex', alignItems: 'center', gap: '8px', whiteSpace: 'nowrap', justifyContent: 'center', flex: '1 1 auto', height: '42px', borderRadius: '12px' }}
            >
              <Plus size={16} />
              متابعة جديدة
            </button>
          </div>
        </div>
      </div>

      {/* Followups Grid */}
      {loading ? (
        <div className="card skeleton" style={{ height: '400px' }} />
      ) : followups.length === 0 ? (
        <div className="card" style={{ textAlign: 'center', padding: '60px 20px' }}>
          <Calendar size={48} style={{ color: 'var(--text-muted)', margin: '0 auto 16px' }} />
          <h3 style={{ fontSize: '18px', fontWeight: 700, color: 'var(--text)', marginBottom: '8px' }}>لا توجد متابعات</h3>
          <p style={{ color: 'var(--text-muted)', marginBottom: '20px' }}>ابدأ بإنشاء أول متابعة</p>
          <button
            onClick={() => setShowCreateModal(true)}
            className="btn btn-primary"
            style={{ display: 'inline-flex', alignItems: 'center', gap: '8px' }}
          >
            <Plus size={16} />
            إنشاء متابعة
          </button>
        </div>
      ) : (
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(350px, 1fr))', gap: '16px' }}>
          {followups.map(followup => (
            <FollowupCard key={followup.id} followup={followup} />
          ))}
        </div>
      )}

      {/* Pagination */}
      {pagination && pagination.last > 1 && (
        <div style={{ display: 'flex', justifyContent: 'center', gap: '8px', marginTop: '20px' }}>
          <button 
            className="btn btn-secondary" 
            style={{ padding: '6px 14px', fontSize: '13px' }} 
            disabled={page === 1} 
            onClick={() => setPage(p => p - 1)}
          >
            ← السابق
          </button>
          <span style={{ display: 'flex', alignItems: 'center', fontSize: '13px', color: 'var(--text-muted)', padding: '0 12px' }}>
            صفحة {pagination.current} من {pagination.last}
          </span>
          <button 
            className="btn btn-secondary" 
            style={{ padding: '6px 14px', fontSize: '13px' }} 
            disabled={page === pagination.last} 
            onClick={() => setPage(p => p + 1)}
          >
            التالي →
          </button>
        </div>
      )}

      {/* Create Followup Modal */}
      {showCreateModal && (
        <div style={{ position: 'fixed', inset: 0, backgroundColor: 'rgba(15,23,42,0.24)', backdropFilter: 'blur(8px)', WebkitBackdropFilter: 'blur(8px)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 3000, padding: '20px' }}>
          <div style={{ backgroundColor: '#fff', borderRadius: '16px', maxWidth: '500px', width: '100%', maxHeight: '90vh', overflowY: 'auto', padding: '28px', direction: 'rtl' }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '20px' }}>
              <h2 style={{ margin: 0, fontSize: '20px', fontWeight: 800 }}>إنشاء متابعة جديدة</h2>
              <button onClick={() => setShowCreateModal(false)} style={{ width: '28px', height: '28px', borderRadius: '8px', border: '1px solid #e2e8f0', background: '#f8fafc', color: '#94a3b8', cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '14px', lineHeight: 1, fontFamily: 'inherit' }} onMouseEnter={e => { e.currentTarget.style.background = '#fee2e2'; e.currentTarget.style.color = '#dc2626'; e.currentTarget.style.borderColor = '#fecaca'; }} onMouseLeave={e => { e.currentTarget.style.background = '#f8fafc'; e.currentTarget.style.color = '#94a3b8'; e.currentTarget.style.borderColor = '#e2e8f0'; }}>✕</button>
            </div>
            <form onSubmit={handleCreateFollowup}>
              <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
                <div>
                  <label style={{ display: 'block', marginBottom: '6px', fontSize: '13px', fontWeight: 600 }}>العميل *</label>
                  <select
                    value={createForm.customer_id}
                    onChange={(e) => setCreateForm({...createForm, customer_id: e.target.value})}
                    className="input-field"
                    style={{ margin: 0 }}
                    required
                  >
                    <option value="">اختر عميل</option>
                    {customers.map(customer => (
                      <option key={customer.id} value={customer.id}>{customer.name} - {customer.phone}</option>
                    ))}
                  </select>
                </div>
                
                <div>
                  <label style={{ display: 'block', marginBottom: '6px', fontSize: '13px', fontWeight: 600 }}>الطلب (اختياري)</label>
                  <select
                    value={createForm.order_id}
                    onChange={(e) => setCreateForm({...createForm, order_id: e.target.value})}
                    className="input-field"
                    style={{ margin: 0 }}
                  >
                    <option value="">اختر طلب</option>
                    {orders.map(order => (
                      <option key={order.id} value={order.id}>{order.order_number} - {order.customer?.name}</option>
                    ))}
                  </select>
                </div>
                
                <div>
                  <label style={{ display: 'block', marginBottom: '6px', fontSize: '13px', fontWeight: 600 }}>نوع المتابعة *</label>
                  <select
                    value={createForm.followup_type_id}
                    onChange={(e) => setCreateForm({...createForm, followup_type_id: e.target.value})}
                    className="input-field"
                    style={{ margin: 0 }}
                    required
                  >
                    <option value="">اختر نوع</option>
                    {followupTypes.map(type => (
                      <option key={type.id} value={type.id}>{type.name}</option>
                    ))}
                  </select>
                </div>
                
                <div>
                  <label style={{ display: 'block', marginBottom: '6px', fontSize: '13px', fontWeight: 600 }}>تاريخ المتابعة *</label>
                  <input
                    type="datetime-local"
                    value={createForm.scheduled_date}
                    onChange={(e) => setCreateForm({...createForm, scheduled_date: e.target.value})}
                    className="input-field"
                    style={{ margin: 0 }}
                    required
                  />
                </div>
                
                <div>
                  <label style={{ display: 'block', marginBottom: '6px', fontSize: '13px', fontWeight: 600 }}>المتابعة التالية (اختياري)</label>
                  <input
                    type="datetime-local"
                    value={createForm.next_followup_date}
                    onChange={(e) => setCreateForm({...createForm, next_followup_date: e.target.value})}
                    className="input-field"
                    style={{ margin: 0 }}
                  />
                </div>
                
                <div>
                  <label style={{ display: 'block', marginBottom: '6px', fontSize: '13px', fontWeight: 600 }}>ملاحظات</label>
                  <textarea
                    value={createForm.notes}
                    onChange={(e) => setCreateForm({...createForm, notes: e.target.value})}
                    className="input-field"
                    style={{ margin: 0, resize: 'vertical', minHeight: '80px' }}
                    rows={3}
                  />
                </div>
              </div>
              
              <div style={{ display: 'flex', gap: '10px', marginTop: '24px' }}>
                <button
                  type="button"
                  onClick={() => setShowCreateModal(false)}
                  className="btn btn-secondary"
                  style={{ flex: 1 }}
                >
                  إلغاء
                </button>
                <button
                  type="submit"
                  disabled={saving}
                  className="btn btn-primary"
                  style={{ flex: 1 }}
                >
                  {saving ? 'جاري الإنشاء...' : 'إنشاء متابعة'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Followup Details Modal */}
      {showDetailsModal && selectedFollowup && (
        <div style={{ position: 'fixed', inset: 0, backgroundColor: 'rgba(15,23,42,0.24)', backdropFilter: 'blur(8px)', WebkitBackdropFilter: 'blur(8px)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 3000, padding: '20px' }}>
          <div style={{ backgroundColor: '#fff', borderRadius: '16px', maxWidth: '700px', width: '100%', maxHeight: '90vh', overflowY: 'auto', padding: '28px', direction: 'rtl' }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', marginBottom: '24px' }}>
              <div>
                <h2 style={{ margin: '0 0 4px', fontSize: '22px', fontWeight: 800 }}>تفاصيل المتابعة</h2>
                <p style={{ margin: 0, color: 'var(--text-muted)', fontSize: '14px' }}>{selectedFollowup.followup_type?.name}</p>
              </div>
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                {getStatusBadge(selectedFollowup.status)}
                <button onClick={() => setShowDetailsModal(false)} style={{ width: '28px', height: '28px', borderRadius: '8px', border: '1px solid #e2e8f0', background: '#f8fafc', color: '#94a3b8', cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '14px', lineHeight: 1, fontFamily: 'inherit' }} onMouseEnter={e => { e.currentTarget.style.background = '#fee2e2'; e.currentTarget.style.color = '#dc2626'; e.currentTarget.style.borderColor = '#fecaca'; }} onMouseLeave={e => { e.currentTarget.style.background = '#f8fafc'; e.currentTarget.style.color = '#94a3b8'; e.currentTarget.style.borderColor = '#e2e8f0'; }}>✕</button>
              </div>
            </div>

            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '16px', marginBottom: '24px' }}>
              <div>
                <p style={{ fontSize: '12px', color: 'var(--text-muted)', marginBottom: '4px' }}>العميل</p>
                <p style={{ fontWeight: 700, marginBottom: '2px' }}>{selectedFollowup.customer?.name}</p>
                <p style={{ fontSize: '13px', color: 'var(--text-muted)' }}>{selectedFollowup.customer?.phone}</p>
              </div>
              <div>
                <p style={{ fontSize: '12px', color: 'var(--text-muted)', marginBottom: '4px' }}>موعد المتابعة</p>
                <p style={{ fontWeight: 700 }}>{new Date(selectedFollowup.scheduled_date).toLocaleString('ar-EG')}</p>
              </div>
              {selectedFollowup.order && (
                <div>
                  <p style={{ fontSize: '12px', color: 'var(--text-muted)', marginBottom: '4px' }}>الطلب</p>
                  <p style={{ fontWeight: 700 }}>{selectedFollowup.order.order_number}</p>
                </div>
              )}
              {selectedFollowup.completed_date && (
                <div>
                  <p style={{ fontSize: '12px', color: 'var(--text-muted)', marginBottom: '4px' }}>تاريخ الإتمام</p>
                  <p style={{ fontWeight: 700 }}>{new Date(selectedFollowup.completed_date).toLocaleString('ar-EG')}</p>
                </div>
              )}
            </div>

            {selectedFollowup.notes && (
              <div style={{ marginBottom: '24px' }}>
                <h3 style={{ fontSize: '16px', fontWeight: 700, marginBottom: '8px' }}>الملاحظات</h3>
                <p style={{ padding: '12px', backgroundColor: 'var(--bg)', borderRadius: '8px', lineHeight: '1.6' }}>{selectedFollowup.notes}</p>
              </div>
            )}

            <div style={{ display: 'flex', gap: '10px' }}>
              {selectedFollowup.status === 'scheduled' && (
                <button
                  onClick={() => {
                    handleCompleteFollowup(selectedFollowup);
                    setShowDetailsModal(false);
                  }}
                  className="btn btn-primary"
                  style={{ flex: 1, background: 'linear-gradient(135deg, #16a34a, #15803d)' }}
                >
                  إتمام المتابعة
                </button>
              )}
              <button
                onClick={() => {
                  viewFollowupLogs(selectedFollowup);
                  setShowDetailsModal(false);
                }}
                className="btn btn-secondary"
                style={{ flex: 1 }}
              >
                عرض السجل
              </button>
              <button
                onClick={() => setShowDetailsModal(false)}
                className="btn btn-secondary"
                style={{ flex: 1 }}
              >
                إغلاق
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Followup Logs Modal */}
      {showLogModal && selectedFollowup && (
        <div style={{ position: 'fixed', inset: 0, backgroundColor: 'rgba(15,23,42,0.24)', backdropFilter: 'blur(8px)', WebkitBackdropFilter: 'blur(8px)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 3000, padding: '20px' }}>
          <div style={{ backgroundColor: '#fff', borderRadius: '16px', maxWidth: '700px', width: '100%', maxHeight: '90vh', overflowY: 'auto', padding: '28px', direction: 'rtl' }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '24px' }}>
              <h2 style={{ margin: 0, fontSize: '20px', fontWeight: 800 }}>سجل المتابعة</h2>
              <button
                onClick={() => setShowLogModal(false)}
                style={{ background: 'none', border: 'none', cursor: 'pointer', padding: '8px', borderRadius: '8px', display: 'flex', alignItems: 'center', justifyContent: 'center' }}
                onMouseEnter={(e) => e.currentTarget.style.backgroundColor = 'var(--bg)'}
                onMouseLeave={(e) => e.currentTarget.style.backgroundColor = 'transparent'}
              >
                <X size={20} />
              </button>
            </div>

            {!selectedFollowup.logs || selectedFollowup.logs.length === 0 ? (
              <div style={{ textAlign: 'center', padding: '40px 20px' }}>
                <MessageSquare size={48} style={{ color: 'var(--text-muted)', margin: '0 auto 16px' }} />
                <p style={{ color: 'var(--text-muted)' }}>لا يوجد سجل لهذه المتابعة</p>
              </div>
            ) : (
              <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
                {selectedFollowup.logs.map(log => (
                  <div key={log.id} style={{ border: '1px solid var(--border)', borderRadius: '12px', padding: '16px' }}>
                    <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', marginBottom: '12px' }}>
                      <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                        {getActionTypeIcon(log.action_type)}
                        <span style={{ fontWeight: 700, textTransform: 'capitalize' }}>{log.action_type}</span>
                        <span style={{ 
                          padding: '3px 8px', 
                          borderRadius: '12px', 
                          fontSize: '11px', 
                          fontWeight: 700,
                          backgroundColor: log.status === 'successful' ? '#dcfce7' : log.status === 'failed' ? '#fee2e2' : '#fef3c7',
                          color: log.status === 'successful' ? '#16a34a' : log.status === 'failed' ? '#dc2626' : '#d97706'
                        }}>
                          {log.status === 'successful' ? 'نجح' : log.status === 'failed' ? 'فشل' : 'معلق'}
                        </span>
                      </div>
                      <span style={{ fontSize: '12px', color: 'var(--text-muted)' }}>
                        {new Date(log.created_at).toLocaleString('ar-EG')}
                      </span>
                    </div>
                    {log.message_content && (
                      <div style={{ marginBottom: '8px' }}>
                        <p style={{ fontSize: '12px', color: 'var(--text-muted)', marginBottom: '4px' }}>الرسالة:</p>
                        <p style={{ fontSize: '13px', backgroundColor: 'var(--bg)', padding: '8px', borderRadius: '6px' }}>{log.message_content}</p>
                      </div>
                    )}
                    {log.response && (
                      <div style={{ marginBottom: '8px' }}>
                        <p style={{ fontSize: '12px', color: 'var(--text-muted)', marginBottom: '4px' }}>الرد:</p>
                        <p style={{ fontSize: '13px', backgroundColor: 'var(--bg)', padding: '8px', borderRadius: '6px' }}>{log.response}</p>
                      </div>
                    )}
                    {log.contact_details && (
                      <div>
                        <p style={{ fontSize: '12px', color: 'var(--text-muted)', marginBottom: '4px' }}>تفاصيل الاتصال:</p>
                        <pre style={{ fontSize: '12px', backgroundColor: 'var(--bg)', padding: '8px', borderRadius: '6px', overflow: 'auto', margin: 0 }}>
                          {JSON.stringify(log.contact_details, null, 2)}
                        </pre>
                      </div>
                    )}
                  </div>
                ))}
              </div>
            )}
          </div>
        </div>
      )}
    </div>
  );
};

export default FollowupManager;
