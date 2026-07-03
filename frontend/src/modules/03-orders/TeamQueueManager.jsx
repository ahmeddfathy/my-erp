import React, { useState, useEffect, useCallback } from 'react';
import api from '../../config/api';

import StatCard from '../../components/StatCard';
import PageNavbar from '../../components/PageNavbar';
import { useToast } from '../../components/ToastNotification';
import { useConfirm } from '../../components/ConfirmDialog';
import { useOrdersRealTime } from '../../hooks/useOrdersRealTime';
import { useAuth } from '../01-foundation/app-shell-auth/AuthContext';
import { CheckCircle, Clock, XCircle, AlertTriangle, RefreshCcw, ShoppingCart, Phone, ExternalLink, MessageCircle } from 'lucide-react';
import OrderDetailDrawer from './OrderDetailDrawer';

const STATUS_COLORS = {
  new:                      { bg: '#eff6ff', col: '#1d4ed8', label: 'جديد' },
  pending:                  { bg: '#fffbeb', col: '#b45309', label: 'قيد الانتظار' },
  confirmed:                { bg: '#f0fdf4', col: '#15803d', label: 'تم التأكيد' },
  reserved_confirmed:       { bg: '#faf5ff', col: '#7e22ce', label: 'محجوز مؤكد' },
  postponed_by_customer:    { bg: '#fff7ed', col: '#c2410c', label: 'مؤجل من العميل' },
  on_hold:                  { bg: '#f8fafc', col: '#475569', label: 'قيد الانتظار' },
  preparing:                { bg: '#f0fdfa', col: '#0f766e', label: 'قيد التجهيز' },
  ready_for_shipping:       { bg: '#ecfdf5', col: '#047857', label: 'جاهز للشحن' },
  shipment_created:         { bg: '#ecfeff', col: '#0891b2', label: 'تم إنشاء الشحنة' },
  shipped:                  { bg: '#eff6ff', col: '#1d4ed8', label: 'تم التسليم لشركة الشحن' },
  out_for_delivery:         { bg: '#fff7ed', col: '#ea580c', label: 'خارج للتوصيل' },
  delivered:                { bg: '#f0fdf4', col: '#15803d', label: 'تم التسليم' },
  exchange:                 { bg: '#fff7ed', col: '#c2410c', label: 'استبدال' },
  exchanged:                { bg: '#faf5ff', col: '#7e22ce', label: 'تم الاستبدال' },
  refund:                   { bg: '#fff1f2', col: '#e11d48', label: 'استرجاع' },
  refunded:                 { bg: '#fff1f2', col: '#be123c', label: 'تم الاسترجاع' },
  returned:                 { bg: '#fff1f2', col: '#be123c', label: 'مرتجع' },
  not_delivered_return:     { bg: '#fff1f2', col: '#e11d48', label: 'مرتجع - لم يستلم' },
  return_approved:          { bg: '#fff7ed', col: '#f97316', label: 'تم اعتماد المرتجع' },
  return_completed:         { bg: '#fff1f2', col: '#be123c', label: 'تم استلام المرتجع' },
  exchange_approved:        { bg: '#f0fdfa', col: '#0d9488', label: 'تم اعتماد الاستبدال' },
  exchange_completed:       { bg: '#f0fdfa', col: '#0f766e', label: 'تم استلام الاستبدال' },
  failed:                   { bg: '#fff1f2', col: '#be123c', label: 'فشل الشحن' },
  exception:                { bg: '#fff7ed', col: '#c2410c', label: 'مشكلة في الشحن' },
  duplicate:                { bg: '#f8fafc', col: '#475569', label: 'مكرر' },
  cancelled_before_shipping:{ bg: '#fff1f2', col: '#be123c', label: 'ملغي' },
};
const statusStyle = (s) => STATUS_COLORS[s] || { bg: '#F5F5F5', col: '#555', label: 'حالة غير معروفة' };

const getApiMessage = (err, fallback) => (
  err?.response?.data?.message ||
  err?.response?.data?.error ||
  fallback
);

const extractOrders = (payload) => {
  if (Array.isArray(payload?.data)) return payload.data;
  if (Array.isArray(payload)) return payload;
  return [];
};

const TeamQueueManager = () => {
  const toast = useToast();
  const confirm = useConfirm();
  const { hasAnyPermission } = useAuth();
  const canAssign = hasAnyPermission('orders.assign');
  const canMarkDuplicate = hasAnyPermission('orders.confirm', 'orders.edit', 'orders.cancel');
  
  const [tab, setTab] = useState('unassigned');
  const [orders, setOrders] = useState([]);
  const [users, setUsers] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [actionKey, setActionKey] = useState('');

  const [assigningId, setAssigningId] = useState(null);
  const [selectedUser, setSelectedUser] = useState('');

  const [viewOrderId, setViewOrderId] = useState(null);
  const [showFollowUp, setShowFollowUp] = useState(false);
  const [followUpData, setFollowUpData] = useState({ order_id: null, date: '', note: '' });
  const [showCancel, setShowCancel] = useState(false);
  const [cancelData, setCancelData] = useState({ order_id: null, reason: '' });
  
  const [showWAModal, setShowWAModal] = useState(false);
  const [waOrder, setWaOrder] = useState(null);
  const [waTemplates, setWaTemplates] = useState([]);

  const fetchOrders = useCallback(async () => {
    try {
      setLoading(true);
      setError('');
      const endpoint = tab === 'unassigned' ? '/team-operations/unassigned-orders' : '/team-operations/my-queue';
      const requests = [api.get(endpoint)];
      if (canAssign) {
        requests.push(api.get('/users-list'));
      }
      const [oRes, uRes] = await Promise.allSettled(requests);
      if (oRes.status === 'rejected') {
        throw oRes.reason;
      }
      setOrders(extractOrders(oRes.value.data));
      if (canAssign && uRes && uRes.status === 'fulfilled') {
        const allUsers = uRes.value.data || [];
        setUsers(allUsers.filter((u) => u.roles?.some((r) => r.name?.toLowerCase() === 'confirmation')));
      }
    } catch (err) {
      setError(getApiMessage(err, 'فشل تحميل القائمة'));
    }
    finally { setLoading(false); }
  }, [tab, canAssign]);

  const refreshAfterAction = async (updatedOrder) => {
    if (updatedOrder?.id) {
      setOrders((prev) => prev.map((order) => (
        order.id === updatedOrder.id ? { ...order, ...updatedOrder } : order
      )));
    }
    await fetchOrders();
  };

  useEffect(() => { void fetchOrders(); }, [fetchOrders]);

  // 🔴 Real-Time: refresh queue when new order created or status changes
  useOrdersRealTime({
    onNewOrder:      () => { void fetchOrders(); },
    onStatusChanged: () => { void fetchOrders(); },
  });

  const handleAssign = async (orderId) => {
    if (!selectedUser) return toast.error('اختر عضو الفريق أولاً');
    setActionKey(`assign-${orderId}`);
    try {
      await api.post('/team-operations/assign', { order_ids: [orderId], user_id: selectedUser });
      setAssigningId(null); setSelectedUser('');
      toast.success('تم تعيين الطلب');
      await fetchOrders();
    } catch (err) {
      toast.error(getApiMessage(err, 'فشل تعيين الطلب'));
    } finally {
      setActionKey('');
    }
  };

  const handleClaim = async (orderId) => {
    const ok = await confirm({
      title: 'استلام الطلب',
      message: 'هل أنت متأكد من رغبتك في استلام هذا الطلب وبدء العمل عليه؟',
      type: 'info',
      confirmLabel: 'استلام الآن'
    });
    if (!ok) return;

    setActionKey(`claim-${orderId}`);
    try {
      const response = await api.post(`/team-operations/claim/${orderId}`);
      toast.success(response.data.message || 'تم استلام الطلب بنجاح وهو الآن في قائمتك.');
      await refreshAfterAction(response.data.order);
    } catch (err) {
      const errMsg = err.response?.data?.message || 'فشلت عملية استلام الطلب، ربما تم استلامه من قبل زميل آخر.';
      toast.error(errMsg);
      await fetchOrders();
    } finally {
      setActionKey('');
    }
  };

  const handleConfirm = async (orderId) => {
    const ok = await confirm({ title: 'تأكيد الطلب', message: 'هل أنت متأكد من تأكيد هذا الطلب؟', type: 'success', confirmLabel: 'تأكيد' });
    if (!ok) return;
    setActionKey(`confirm-${orderId}`);
    try {
      const response = await api.post(`/team-operations/confirm/${orderId}`);
      const label = statusStyle(response.data.status || response.data.order?.current_status).label;
      toast.success(response.data.message || `تم تحديث الحالة إلى: ${label}`);
      await refreshAfterAction(response.data.order);
    }
    catch (err) { toast.error(getApiMessage(err, 'فشل تأكيد الطلب')); }
    finally { setActionKey(''); }
  };

  const handleSetFollowUp = async (e) => {
    e.preventDefault();
    setActionKey(`follow-${followUpData.order_id}`);
    try {
      await api.post(`/team-operations/set-follow-up/${followUpData.order_id}`, { follow_up_at: followUpData.date, note: followUpData.note });
      setShowFollowUp(false);
      toast.success('تم تحديد موعد المتابعة');
      await fetchOrders();
    } catch (err) {
      toast.error(getApiMessage(err, 'فشل تحديد موعد المتابعة'));
    } finally {
      setActionKey('');
    }
  };

  const handleDuplicate = async (orderId) => {
    const ok = await confirm({ title: 'تحديد كمكرر', message: 'هل أنت متأكد من تحديد هذا الطلب كمكرر؟', type: 'warning' });
    if (!ok) return;
    setActionKey(`duplicate-${orderId}`);
    try {
      const response = await api.post(`/team-operations/duplicate/${orderId}`);
      toast.success('تم تحديد الطلب كمكرر');
      await refreshAfterAction(response.data.order);
    }
    catch (err) { toast.error(getApiMessage(err, 'فشل التحديد كمكرر')); }
    finally { setActionKey(''); }
  };

  const handleCancelSubmit = async (e) => {
    e.preventDefault();
    setActionKey(`cancel-${cancelData.order_id}`);
    try {
      const response = await api.post(`/team-operations/cancel/${cancelData.order_id}`, { reason: cancelData.reason });
      setShowCancel(false);
      toast.success('تم إلغاء الطلب بنجاح');
      await refreshAfterAction(response.data.order);
    } catch (err) {
      toast.error(getApiMessage(err, 'فشل إلغاء الطلب'));
    } finally {
      setActionKey('');
    }
  };

  const openWAModal = async (order) => {
    setWaOrder(order);
    setShowWAModal(true);
    try {
      const res = await api.get('/messaging/whatsapp-templates');
      setWaTemplates(res.data || []);
    } catch { toast.error('فشل تحميل القوالب'); }
  };

  const sendWAMessage = (template) => {
    let msg = template.body;
    const data = {
      customer_name: waOrder.customer_name,
      order_number: waOrder.order_number,
      total_amount: waOrder.total_amount,
      remaining_amount: waOrder.remaining_amount,
      deposit_amount: waOrder.deposit_amount,
      shipping_cost: waOrder.shipping_cost,
      governorate: waOrder.governorate,
      customer_address: waOrder.customer_address,
      awb_number: waOrder.awb_number || '',
      store_name: waOrder.store?.name || 'متجرنا',
    };
    Object.entries(data).forEach(([k, v]) => { msg = msg.replaceAll(`{{${k}}}`, v); });
    const phone = waOrder.customer_phone.replace(/\D/g, '');
    const cleanPhone = phone.startsWith('2') ? phone : `2${phone}`; // Default to Egypt prefix if missing
    window.open(`https://wa.me/${cleanPhone}?text=${encodeURIComponent(msg)}`, '_blank');
    setShowWAModal(false);
  };

  const totalOrders = orders.length;
  const confirmedToday = orders.filter(o => o.current_status === 'confirmed').length;
  const withFollowUp = orders.filter(o => o.follow_up_at).length;
  const overdueFollowUp = orders.filter(o => o.follow_up_at && new Date(o.follow_up_at) < new Date()).length;
  const isActionBusy = Boolean(actionKey);

  if (loading) return (
    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', height: '300px', gap: '12px', color: 'var(--text-muted)' }}>
      <svg style={{ animation: 'spin 1s linear infinite', width: '22px', height: '22px' }} viewBox="0 0 24 24" fill="none">
        <circle cx="12" cy="12" r="10" stroke="#e2e8f0" strokeWidth="3" />
        <path d="M12 2a10 10 0 0 1 10 10" stroke="#2563eb" strokeWidth="3" strokeLinecap="round" />
      </svg>
      <span style={{ fontSize: '14px', fontWeight: 600 }}>جاري التحميل...</span>
    </div>
  );
  if (error) return <div className="card" style={{ color: '#dc2626', textAlign: 'center', padding: '40px' }}>{error}</div>;

  return (
    <div>
      {/* Follow Up Modal */}
      {showFollowUp && (
        <div style={OVL}>
          <div style={{ backgroundColor: '#fff', padding: '28px', borderRadius: '12px', width: '420px', boxShadow: '0 20px 60px rgba(0,0,0,0.2)' }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '16px' }}>
              <h3 style={{ margin: 0, fontWeight: 700 }}>تحديد موعد متابعة</h3>
              <button onClick={() => setShowFollowUp(false)} style={{ width: '28px', height: '28px', borderRadius: '8px', border: '1px solid #e2e8f0', background: '#f8fafc', color: '#94a3b8', cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '14px', lineHeight: 1, fontFamily: 'inherit' }} onMouseEnter={e => { e.currentTarget.style.background = '#fee2e2'; e.currentTarget.style.color = '#dc2626'; e.currentTarget.style.borderColor = '#fecaca'; }} onMouseLeave={e => { e.currentTarget.style.background = '#f8fafc'; e.currentTarget.style.color = '#94a3b8'; e.currentTarget.style.borderColor = '#e2e8f0'; }}>✕</button>
            </div>
            <form onSubmit={handleSetFollowUp}>
              <label style={LBL}>تاريخ ووقت المتابعة *</label>
              <input type="datetime-local" className="input-field" required value={followUpData.date} onChange={e => setFollowUpData(p => ({...p, date: e.target.value}))} />
              <label style={LBL}>ملاحظة</label>
              <textarea className="input-field" rows="3" value={followUpData.note} onChange={e => setFollowUpData(p => ({...p, note: e.target.value}))} style={{ resize: 'vertical' }} />
              <div style={{ display: 'flex', gap: '8px', justifyContent: 'flex-end', marginTop: '16px' }}>
                <button type="button" className="btn btn-secondary" onClick={() => setShowFollowUp(false)} disabled={isActionBusy}>إلغاء</button>
                <button type="submit" className="btn" disabled={isActionBusy}>{actionKey.startsWith('follow-') ? 'جاري الحفظ...' : 'تأجيل وتحديد المتابعة'}</button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Cancel Reason Modal */}
      {showCancel && (
        <div style={OVL}>
          <div style={{ backgroundColor: '#fff', padding: '28px', borderRadius: '12px', width: '420px', boxShadow: '0 20px 60px rgba(0,0,0,0.2)' }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '16px' }}>
              <h3 style={{ margin: 0, fontWeight: 700, color: '#dc2626' }}>إلغاء الطلب</h3>
              <button onClick={() => setShowCancel(false)} style={{ width: '28px', height: '28px', borderRadius: '8px', border: '1px solid #e2e8f0', background: '#f8fafc', color: '#94a3b8', cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '14px', lineHeight: 1, fontFamily: 'inherit' }} onMouseEnter={e => { e.currentTarget.style.background = '#fee2e2'; e.currentTarget.style.color = '#dc2626'; e.currentTarget.style.borderColor = '#fecaca'; }} onMouseLeave={e => { e.currentTarget.style.background = '#f8fafc'; e.currentTarget.style.color = '#94a3b8'; e.currentTarget.style.borderColor = '#e2e8f0'; }}>✕</button>
            </div>
            <form onSubmit={handleCancelSubmit}>
              <label style={LBL}>سبب الإلغاء *</label>
              <textarea 
                className="input-field" 
                rows="3" 
                required 
                placeholder="يرجى توضيح سبب الإلغاء (مثلاً: العميل غير جاد، السعر مرتفع...)" 
                value={cancelData.reason} 
                onChange={e => setCancelData(p => ({...p, reason: e.target.value}))} 
                style={{ resize: 'vertical' }} 
              />
              <div style={{ display: 'flex', gap: '8px', justifyContent: 'flex-end', marginTop: '16px' }}>
                <button type="button" className="btn btn-secondary" onClick={() => setShowCancel(false)} disabled={isActionBusy}>تراجع</button>
                <button type="submit" className="btn" style={{ backgroundColor: '#dc2626' }} disabled={isActionBusy}>{actionKey.startsWith('cancel-') ? 'جاري الإلغاء...' : 'تأكيد الإلغاء النهائي'}</button>
              </div>
            </form>
          </div>
        </div>
      )}

      <PageNavbar
        title="قائمة الفريق"
        subtitle="إدارة تعيين الطلبات وتأكيدها"
        breadcrumbs={['الطلبات', 'قائمة الفريق']}
      />

      {/* Stats */}
      <div className="stats-grid">
        <StatCard label={tab === 'unassigned' ? 'طلبات غير معينة' : 'في قائمتي'} value={totalOrders} color="#4338ca" icon={<ShoppingCart size={22} />} />
        <StatCard label="تم التأكيد" value={confirmedToday} color="#16a34a" icon={<CheckCircle size={22} />} />
        <StatCard label="لها متابعة" value={withFollowUp} color="#d97706" icon={<RefreshCcw size={22} />} />
        <StatCard label="متابعة متأخرة" value={overdueFollowUp} color="#dc2626" icon={<AlertTriangle size={22} />} />
      </div>

      {/* Tabs */}
      <div style={{ display: 'flex', gap: '4px', marginBottom: '16px', backgroundColor: 'var(--card-bg)', padding: '4px', borderRadius: '10px', width: 'fit-content', border: '1px solid var(--border)' }}>
        {[['unassigned', canAssign ? 'الطلبات غير المعيّنة (القائد)' : 'الطلبات المتاحة للاستلام 📥'], ['my-queue', 'قائمتي (العضو)']].map(([key, label]) => (
          <button key={key} onClick={() => setTab(key)} style={{ padding: '10px 20px', borderRadius: '8px', border: 'none', cursor: 'pointer', fontWeight: tab === key ? 600 : 400, backgroundColor: tab === key ? 'var(--primary)' : 'transparent', color: tab === key ? '#fff' : 'var(--text-secondary)', fontSize: '13px', transition: 'all 0.2s' }}>
            {label}
          </button>
        ))}
      </div>

      {/* Orders Table Card */}
      <div className="card" style={{ overflow: 'visible' }}>
        {orders.length === 0 ? (
          <div style={{ textAlign: 'center', padding: '80px 20px', color: '#94a3b8' }}>
            <Clock size={48} style={{ marginBottom: '16px', opacity: 0.2 }} />
            <h3 style={{ margin: 0, fontWeight: 700, color: '#64748b' }}>القائمة فارغة تماماً</h3>
            <p style={{ fontSize: '14px' }}>لا توجد طلبات تحتاج لاتخاذ إجراء حالياً</p>
          </div>
        ) : (
          <div className="table-wrapper">
            <table>
              <thead>
                <tr>
                  <th>رقم الطلب</th>
                  <th>العميل</th>
                  <th>الحالة</th>
                  <th>المبلغ</th>
                  <th>البنود</th>
                  {tab === 'my-queue' && <th>المتابعة</th>}
                  <th style={{ textAlign: 'left' }}>{tab === 'unassigned' ? (canAssign ? 'تعيين' : 'استلام') : 'الإجراءات'}</th>
                </tr>
              </thead>
              <tbody>
                {orders.map(o => {
                  const isOverdue = o.follow_up_at && new Date(o.follow_up_at) < new Date();
                  const st = statusStyle(o.current_status);
                  const isRowBusy = actionKey.endsWith(`-${o.id}`);
                  return (
                    <tr key={o.id}>
                      <td>
                        <button 
                          onClick={() => setViewOrderId(o.id)}
                          style={{ 
                            fontFamily: 'monospace', fontWeight: 900, color: '#4338ca', 
                            background: '#eef2ff', padding: '4px 10px', borderRadius: '6px', 
                            fontSize: '13px', border: 'none', cursor: 'pointer', display: 'flex', alignItems: 'center', gap: '6px' 
                          }}>
                          {o.order_number} <ExternalLink size={12} />
                        </button>
                      </td>
                      <td>
                        <div style={{ display: 'flex', alignItems: 'center', gap: '6px', flexWrap: 'wrap' }}>
                          <div style={{ fontWeight: 600, fontSize: '13px' }}>{o.customer_name}</div>
                          {o.customer?.is_blacklisted && (
                            <span style={{ 
                              backgroundColor: '#fee2e2', 
                              color: '#dc2626', 
                              padding: '1px 6px', 
                              borderRadius: '4px', 
                              fontSize: '10px', 
                              fontWeight: 'bold', 
                              border: '1px solid #fca5a5',
                              display: 'inline-flex',
                              alignItems: 'center',
                              gap: '2px',
                              whiteSpace: 'nowrap'
                            }}>
                              ⚠️ محظور
                            </span>
                          )}
                        </div>
                        <div style={{ fontSize: '11px', color: 'var(--text-muted)', marginTop: '2px' }}>{o.customer_phone} · {o.governorate}</div>
                      </td>
                      <td>
                        <span style={{ backgroundColor: st.bg, color: st.col, padding: '3px 10px', borderRadius: '20px', fontSize: '12px', fontWeight: 600 }}>
                          {st.label}
                        </span>
                      </td>
                      <td style={{ fontWeight: 700, color: '#16a34a' }}>EGP {o.remaining_amount}</td>
                      <td><span style={{ backgroundColor: '#ede9fe', color: '#7c3aed', padding: '4px 10px', borderRadius: '6px', fontSize: '12px', fontWeight: 600, whiteSpace: 'nowrap' }}>{o.items?.length || 0} بند</span></td>
                      {tab === 'my-queue' && (
                        <td>
                          {o.follow_up_at ? (
                            <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
                              {isOverdue && <AlertTriangle size={12} color="#dc2626" />}
                              <span style={{ fontSize: '12px', fontWeight: 600, color: isOverdue ? '#dc2626' : '#d97706' }}>
                                {new Date(o.follow_up_at).toLocaleString('ar-EG', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' })}
                              </span>
                            </div>
                          ) : <span style={{ color: '#cbd5e1' }}>—</span>}
                        </td>
                      )}
                      <td style={{ textAlign: 'left' }}>
                        {tab === 'unassigned' ? (
                          canAssign ? (
                            assigningId === o.id ? (
                              <div style={{ display: 'flex', gap: '4px', alignItems: 'center', justifyContent: 'flex-end' }}>
                                <select className="input-field" style={{ margin: 0, width: '130px', padding: '6px 8px', fontSize: '12px' }} value={selectedUser} onChange={e => setSelectedUser(e.target.value)} disabled={isRowBusy}>
                                  <option value="">اختر...</option>
                                  {users.map(u => <option value={u.id} key={u.id}>{u.name}</option>)}
                                </select>
                                <button className="btn" style={{ padding: '6px 10px', fontSize: '11px' }} onClick={() => handleAssign(o.id)} disabled={isRowBusy}>{isRowBusy ? '...' : 'تم'}</button>
                                <button className="btn btn-secondary" style={{ padding: '6px 10px', fontSize: '11px' }} onClick={() => setAssigningId(null)} disabled={isRowBusy}>✕</button>
                              </div>
                            ) : (
                              <button className="btn btn-secondary" style={{ padding: '4px 14px', fontSize: '12px' }} onClick={() => setAssigningId(o.id)} disabled={isActionBusy}>تعيين</button>
                            )
                          ) : (
                            <button 
                              className="btn" 
                              style={{ 
                                padding: '6px 14px', 
                                fontSize: '12px', 
                                backgroundColor: '#10b981', 
                                color: '#fff', 
                                border: 'none', 
                                borderRadius: '8px', 
                                cursor: 'pointer', 
                                fontWeight: '600',
                                display: 'inline-flex',
                                alignItems: 'center',
                                gap: '6px',
                                transition: 'all 0.2s',
                                boxShadow: '0 4px 12px rgba(16, 185, 129, 0.2)'
                              }}
                              onClick={() => handleClaim(o.id)}
                              disabled={isRowBusy}
                            >
                              {isRowBusy ? 'جاري الاستلام...' : 'استلام الطلب 📥'}
                            </button>
                          )
                        ) : (
                          <div style={{ display: 'flex', gap: '6px', justifyContent: 'flex-end', flexWrap: 'wrap' }}>
                            <button className="btn" style={{ padding: '4px 10px', fontSize: '12px', backgroundColor: '#059669' }} onClick={() => handleConfirm(o.id)} disabled={isActionBusy}>{isRowBusy && actionKey.startsWith('confirm-') ? 'جاري...' : 'تأكيد'}</button>
                            <button className="btn btn-secondary" style={{ padding: '4px 10px', fontSize: '12px' }} onClick={() => { setFollowUpData({ order_id: o.id, date: '', note: '' }); setShowFollowUp(true); }} disabled={isActionBusy}>متابعة</button>
                            {canMarkDuplicate && (
                              <button type="button" className="btn btn-secondary" style={{ padding: '4px 10px', fontSize: '12px', color: '#475569' }} onClick={() => handleDuplicate(o.id)} disabled={isActionBusy}>{isRowBusy && actionKey.startsWith('duplicate-') ? 'جاري...' : 'مكرر'}</button>
                            )}
                            <a href={`tel:${o.customer_phone}`} style={{ padding: '4px', borderRadius: '6px', border: '1px solid #e2e8f0', color: '#64748b' }} title="اتصال"><Phone size={14} /></a>
                            <button onClick={() => openWAModal(o)} style={{ padding: '4px', borderRadius: '6px', border: '1px solid #e2e8f0', color: '#25D366', background: 'none', cursor: 'pointer' }} title="واتساب" disabled={isActionBusy}><MessageCircle size={14} /></button>
                            <button className="btn btn-secondary" style={{ padding: '4px 10px', fontSize: '12px', color: '#dc2626' }} onClick={() => { setCancelData({ order_id: o.id, reason: '' }); setShowCancel(true); }} disabled={isActionBusy}>إلغاء</button>
                          </div>
                        )}
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        )}
      </div>

      {/* WhatsApp Template Selector Modal */}
      {showWAModal && (
        <div style={OVL}>
          <div style={{ backgroundColor: '#fff', padding: '24px', borderRadius: '16px', width: '500px', boxShadow: '0 20px 60px rgba(0,0,0,0.2)', maxHeight: '80vh', overflowY: 'auto' }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '20px' }}>
              <h3 style={{ margin: 0, fontWeight: 700 }}>إرسال رسالة واتساب</h3>
              <button onClick={() => setShowWAModal(false)} style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#94a3b8' }}><XCircle size={20} /></button>
            </div>
            {waTemplates.length === 0 ? (
              <p style={{ textAlign: 'center', color: '#94a3b8', padding: '20px' }}>لا توجد قوالب رسائل متاحة. أضف قوالب من الإعدادات أولاً.</p>
            ) : (
              <div style={{ display: 'flex', flexDirection: 'column', gap: '10px' }}>
                {waTemplates.map(tpl => (
                  <button 
                    key={tpl.id} 
                    onClick={() => sendWAMessage(tpl)}
                    style={{ 
                      padding: '12px 16px', borderRadius: '10px', border: '1px solid #f1f5f9', 
                      backgroundColor: '#fff', textAlign: 'right', cursor: 'pointer',
                      transition: 'all 0.2s', display: 'flex', flexDirection: 'column', gap: '4px'
                    }}
                    onMouseEnter={e => { e.currentTarget.style.borderColor = '#25D366'; e.currentTarget.style.backgroundColor = '#f0fdf4'; }}
                    onMouseLeave={e => { e.currentTarget.style.borderColor = '#f1f5f9'; e.currentTarget.style.backgroundColor = '#fff'; }}
                  >
                    <span style={{ fontWeight: 700, fontSize: '14px', color: '#1e293b' }}>{tpl.name}</span>
                    <span style={{ fontSize: '12px', color: '#64748b', whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis', width: '100%' }}>{tpl.body}</span>
                  </button>
                ))}
              </div>
            )}
          </div>
        </div>
      )}

      {viewOrderId && (
        <OrderDetailDrawer
          orderId={viewOrderId}
          onClose={() => setViewOrderId(null)}
          onRefresh={fetchOrders}
        />
      )}
    </div>
  );
};

const OVL = { position: 'fixed', inset: 0, backgroundColor: 'rgba(15,23,42,0.24)', backdropFilter: 'blur(8px)', WebkitBackdropFilter: 'blur(8px)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 3000, padding: '16px' };
const LBL = { fontSize: '12px', fontWeight: 600, display: 'block', marginBottom: '4px', marginTop: '12px', color: '#444' };

export default TeamQueueManager;
