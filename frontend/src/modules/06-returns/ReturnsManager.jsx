import React, { useState, useEffect, useRef, useCallback } from 'react';
import { useSearchParams } from 'react-router-dom';
import api from '../../config/api';

import StatCard from '../../components/StatCard';
import PageNavbar from '../../components/PageNavbar';
import SidePanel from '../../components/SidePanel';
import { RotateCcw, Search, ArrowLeftRight, AlertTriangle, CheckCircle, X, Loader, ExternalLink, DollarSign } from 'lucide-react';
import { useToast } from '../../components/ToastNotification';
import { useConfirm } from '../../components/ConfirmDialog';
import { useOrdersRealTime } from '../../hooks/useOrdersRealTime';
import { useWarehouseRealTime } from '../../hooks/useWarehouseRealTime';
import { useReturnsRealTime } from '../../hooks/useReturnsRealTime';

const ReturnsManager = () => {
  const [searchParams, setSearchParams] = useSearchParams();
  const [activeTab, setActiveTab] = useState('returns');
  const toast = useToast();
  const confirm = useConfirm();
  const [searchTerm, setSearchTerm] = useState('');
  const [filterStatus, setFilterStatus] = useState('all');
  const [loading, setLoading] = useState(true);

  const [returns, setReturns] = useState([]);
  const [exchanges, setExchanges] = useState([]);
  const [customerRefunds, setCustomerRefunds] = useState([]);

  const [showModal, setShowModal] = useState(false);
  const [modalType, setModalType] = useState('return');
  const [saving, setSaving] = useState(false);
  const [modalError, setModalError] = useState('');

  const activeTriggerRef = useRef(null);

  const [returnForm, setReturnForm] = useState({ order_id: '', type: 'not_delivered', reason: '', reason_category: '', custom_reason: '', items: [], returned_to_stock: true, actual_shipping_cost: '', shipping_fee_bearer: 'store' });
  const [exchangeForm, setExchangeForm] = useState({ order_id: '', reason: '', reason_category: '', custom_reason: '', notes: '', returned_items: [], replacement_items: [], actual_shipping_cost: '', shipping_fee_bearer: 'customer' });
  const [allVariants, setAllVariants] = useState([]);
  const [orderItems, setOrderItems] = useState([]);
  const [exchangeOrderItems, setExchangeOrderItems] = useState([]);
  const [orderLoading, setOrderLoading] = useState(false);
  const [exchangeOrderLoading, setExchangeOrderLoading] = useState(false);

  const REASON_CATEGORIES = [
    { value: 'quality', label: 'جودة' },
    { value: 'size', label: 'مقاس' },
    { value: 'color', label: 'لون' },
    { value: 'damaged', label: 'تالف' },
    { value: 'wrong_product', label: 'منتج خطأ' },
    { value: 'customer_changed_mind', label: 'تغيير رأي' },
    { value: 'late_delivery', label: 'تأخر التوصيل' },
    { value: 'other', label: 'أخرى' },
  ];

  const fetchOrderItems = async (orderId, target = 'return') => {
    if (!orderId) {
      if (target === 'return') setOrderItems([]);
      else setExchangeOrderItems([]);
      return;
    }
    if (target === 'return') setOrderLoading(true);
    else setExchangeOrderLoading(true);
    try {
      const res = await api.get(`/orders/${orderId}`);
      const items = res.data?.items || res.data?.order?.items || [];
      if (target === 'return') setOrderItems(items);
      else setExchangeOrderItems(items);
    } catch {
      if (target === 'return') setOrderItems([]);
      else setExchangeOrderItems([]);
    }
    finally {
      if (target === 'return') setOrderLoading(false);
      else setExchangeOrderLoading(false);
    }
  };

  const fetchAll = async () => {
    setLoading(true);
    try {
      const results = await Promise.allSettled([
        api.get('/returns'),
        api.get('/exchanges'),
        api.get('/products'),
        api.get('/customer-refunds'),
      ]);
      if (results[0].status === 'fulfilled') setReturns(results[0].value.data?.data ?? results[0].value.data ?? []);
      if (results[1].status === 'fulfilled') setExchanges(results[1].value.data?.data ?? results[1].value.data ?? []);
      if (results[2].status === 'fulfilled') {
        const products = results[2].value.data?.data ?? results[2].value.data ?? [];
        setAllVariants(products.flatMap(p => (p.variants || []).map(v => ({ ...v, productName: p.name }))));
      }
      if (results[3].status === 'fulfilled') setCustomerRefunds(results[3].value.data?.data ?? results[3].value.data ?? []);
    } finally { setLoading(false); }
  };

  useEffect(() => { fetchAll(); }, []);

  // ✅ Real-Time: يتحدث تلقائياً لما يتغير أوردر/مهمة مستودع/مرتجع/استبدال
  const debouncedRefresh = useCallback(() => {
    if (debouncedRefresh._t) clearTimeout(debouncedRefresh._t);
    debouncedRefresh._t = setTimeout(() => fetchAll(), 1500);
  }, []);

  useOrdersRealTime({
    onStatusChange: debouncedRefresh,
    onNewOrder:     debouncedRefresh,
  });
  useWarehouseRealTime({ onTaskCompleted: debouncedRefresh });
  useReturnsRealTime({ onReturnChanged: debouncedRefresh });

  const openCreate = (type) => {
    activeTriggerRef.current = null;
    setModalType(type);
    setModalError('');
    if (type === 'return') { setReturnForm({ order_id: '', type: 'not_delivered', reason: '', reason_category: '', custom_reason: '', items: [], returned_to_stock: true, actual_shipping_cost: '', shipping_fee_bearer: 'store' }); setOrderItems([]); }
    else { setExchangeForm({ order_id: '', reason: '', reason_category: '', custom_reason: '', notes: '', returned_items: [], replacement_items: [], actual_shipping_cost: '', shipping_fee_bearer: 'customer' }); setExchangeOrderItems([]); }
    setShowModal(true);
  };

  useEffect(() => {
    const action = searchParams.get('action');
    const orderId = searchParams.get('order_id');
    if (action === 'exchange' || action === 'return') {
      openCreate(action);
      if (action === 'return') {
        setReturnForm(prev => ({ ...prev, order_id: orderId || '' }));
        if (orderId) {
          fetchOrderItems(orderId, 'return');
        }
      } else {
        setExchangeForm(prev => ({ ...prev, order_id: orderId || '' }));
        if (orderId) {
          fetchOrderItems(orderId, 'exchange');
        }
      }
      setSearchParams({}, { replace: true });
    }
  }, [searchParams, setSearchParams]);

  const handleSubmit = async (e) => {
    e.preventDefault();
    setSaving(true);
    setModalError('');
    try {
      if (modalType === 'return') {
        const shippingFeeValue = returnForm.actual_shipping_cost ? parseFloat(returnForm.actual_shipping_cost) : 0;
        const payload = {
          ...returnForm,
          shipping_fee: shippingFeeValue,
          actual_shipping_cost: shippingFeeValue,
          shipping_fee_bearer: returnForm.shipping_fee_bearer || 'store',
          items: returnForm.items.map(item => ({
            ...item,
            returned_to_stock: returnForm.type === 'not_delivered' ? true : (item.returned_to_stock ?? (item.condition || 'good') === 'good'),
          })),
        };
        if (payload.reason_category === 'other' && payload.custom_reason) {
          payload.reason = payload.custom_reason;
        }
        await api.post('/returns', payload);
      } else {
        const shippingFeeValue = exchangeForm.actual_shipping_cost ? parseFloat(exchangeForm.actual_shipping_cost) : 0;
        const payload = {
          order_id: exchangeForm.order_id,
          reason: exchangeForm.reason_category === 'other' ? exchangeForm.custom_reason : (REASON_CATEGORIES.find(c => c.value === exchangeForm.reason_category)?.label || exchangeForm.reason_category),
          reason_category: exchangeForm.reason_category,
          custom_reason: exchangeForm.custom_reason,
          shipping_fee: shippingFeeValue,
          actual_shipping_cost: shippingFeeValue,
          shipping_fee_bearer: exchangeForm.shipping_fee_bearer || 'customer',
          notes: exchangeForm.notes,
          returned_items: exchangeForm.returned_items.map(item => ({
            variant_id: item.variant_id,
            qty: item.qty,
            condition: item.condition || 'good',
            returned_to_stock: (item.condition || 'good') === 'good',
          })),
          replacement_items: exchangeForm.replacement_items.map(item => ({
            variant_id: item.variant_id,
            qty: item.qty,
          })),
        };
        await api.post('/exchanges', payload);
      }
      setShowModal(false);
      toast.success(modalType === 'return' ? 'تم تسجيل الطلب بنجاح' : 'تم تسجيل الاستبدال بنجاح');
      fetchAll();
    } catch (err) {
      setModalError(err.response?.data?.message || err.response?.data?.error || 'فشل الحفظ');
    } finally { setSaving(false); }
  };

  const handleApprove = async (type, id, action = 'approved') => {
    const isApproving = action === 'approved';
    const ok = await confirm({
      title: isApproving ? 'اعتماد الطلب' : 'رفض الطلب',
      message: isApproving ? 'هل أنت متأكد من اعتماد هذا الطلب؟' : 'هل أنت متأكد من رفض هذا الطلب؟',
      type: isApproving ? 'success' : 'danger',
      confirmLabel: isApproving ? 'اعتماد' : 'رفض',
    });
    if (!ok) return;
    try {
      if (type === 'return') await api.put(`/returns/${id}/approve`, { status: action });
      else await api.put(`/exchanges/${id}/approve`, { status: action });
      toast.success(isApproving ? 'تم اعتماد الطلب بنجاح' : 'تم رفض الطلب');
      fetchAll();
    } catch (err) { toast.error(err.response?.data?.message || 'فشل العملية'); }
  };

  const handleConfirmReceipt = async (type, id) => {
    const ok = await confirm({
      title: 'تأكيد الاستلام',
      message: 'هل تأكدت من استلام البضاعة فعلياً؟ سيتم إرجاع المخزون وإغلاق الطلب.',
      type: 'success',
      confirmLabel: 'تأكيد الاستلام',
    });
    if (!ok) return;
    try {
      if (type === 'return') await api.put(`/returns/${id}/confirm-receipt`);
      else await api.put(`/exchanges/${id}/confirm-receipt`);
      toast.success('تم تأكيد الاستلام وتحديث المخزون بنجاح');
      fetchAll();
    } catch (err) { toast.error(err.response?.data?.message || 'فشل تأكيد الاستلام'); }
  };

  const handleReset = async (type, id) => {
    const ok = await confirm({
      title: 'تراجع عن الاعتماد',
      message: 'هل أنت متأكد من إلغاء اعتماد هذا الطلب وإعادته لحالة قيد المراجعة؟ سيتم حذف الأوردر الجديد ومهمة المخزن وتكاليف الشحن التابعة له.',
      type: 'warning',
      confirmLabel: 'تأكيد التراجع',
    });
    if (!ok) return;
    try {
      if (type === 'return') await api.put(`/returns/${id}/reset`);
      else await api.put(`/exchanges/${id}/reset`);
      toast.success('تم التراجع وإعادة الطلب لقيد المراجعة');
      fetchAll();
    } catch (err) {
      toast.error(err.response?.data?.message || 'فشل التراجع عن الاعتماد');
    }
  };

  const handleMarkRefundPaid = async (id) => {
    const ok = await confirm({
      title: 'تأكيد رد المبلغ',
      message: 'هل أنت متأكد من رد المبلغ للعميل؟',
      type: 'success',
      confirmLabel: 'تم رد المبلغ',
    });
    if (!ok) return;
    try {
      await api.put(`/customer-refunds/${id}/mark-paid`);
      toast.success('تم تأكيد رد المبلغ للعميل');
      fetchAll();
    } catch (err) { toast.error(err.response?.data?.message || 'فشل تأكيد رد المبلغ'); }
  };

  const filteredReturns = returns.filter(r => {
    const matchSearch = !searchTerm || (r.order?.order_number || '').includes(searchTerm) || (r.reason || '').includes(searchTerm);
    const matchStatus = filterStatus === 'all' || r.status === filterStatus;
    return matchSearch && matchStatus;
  });

  const getStatusStyle = (status) => {
    const map = {
      pending:   { bg: '#fef3c7', color: '#d97706', text: 'قيد الانتظار' },
      approved:  { bg: '#dcfce7', color: '#16a34a', text: 'موافق عليه' },
      rejected:  { bg: '#fee2e2', color: '#dc2626', text: 'مرفوض' },
      completed: { bg: '#dcfce7', color: '#16a34a', text: 'مكتمل' },
    };
    return map[status] || { bg: '#f5f5f5', color: '#666', text: status || '—' };
  };

  const pendingReturns = returns.filter(r => r.status === 'pending').length;
  const pendingExchanges = exchanges.filter(e => e.status === 'pending').length;
  const pendingRefunds = customerRefunds.filter(r => r.status === 'pending').length;
  
  const activeReturns = returns.filter(r => ['pending', 'approved'].includes(r.status)).length;
  const activeExchanges = exchanges.filter(e => ['pending', 'approved'].includes(e.status)).length;

  return (
    <div>
      <PageNavbar
        title="الاستبدالات والاسترجاعات"
        subtitle={`${returns.length} استرجاع · ${exchanges.length} استبدال`}
        breadcrumbs={['الاستبدالات والاسترجاعات', 'إدارة الاستبدالات والاسترجاعات']}
      />

      {/* Stats */}
      <div className="stats-grid">
        <StatCard label="إجمالي الاسترجاعات" value={returns.length} color="#dc2626" icon={<RotateCcw size={22} />} />
        <StatCard label="الاستبدالات" value={exchanges.length} color="#7c3aed" icon={<ArrowLeftRight size={22} />} />
        <StatCard label="استرجاعات معلقة" value={pendingReturns} color="#d97706" icon={<AlertTriangle size={22} />} />
        <StatCard label="استبدالات معلقة" value={pendingExchanges} color="#0284c7" icon={<CheckCircle size={22} />} />
      </div>

      {/* Tabs */}
      <div style={{ display: 'flex', gap: '4px', marginBottom: '16px', backgroundColor: 'var(--card-bg)', padding: '4px', borderRadius: '10px', width: 'fit-content', border: '1px solid var(--border)' }}>
        {[
          { id: 'returns', label: 'الاسترجاعات', icon: <RotateCcw size={16} />, count: activeReturns },
          { id: 'exchanges', label: 'الاستبدالات', icon: <ArrowLeftRight size={16} />, count: activeExchanges },
          { id: 'refunds', label: 'مبالغ مسترجعة', icon: <DollarSign size={16} />, count: pendingRefunds, danger: true },
        ].map(tab => (
          <button key={tab.id} onClick={() => setActiveTab(tab.id)} style={{ padding: '10px 18px', borderRadius: '8px', border: tab.danger && pendingRefunds > 0 ? '1px solid #dc2626' : 'none', cursor: 'pointer', fontWeight: activeTab === tab.id ? 600 : 500, backgroundColor: activeTab === tab.id ? 'var(--primary)' : 'transparent', color: activeTab === tab.id ? '#fff' : (tab.danger && pendingRefunds > 0 ? '#dc2626' : 'var(--text-secondary)'), fontSize: '13px', display: 'flex', alignItems: 'center', gap: '6px', transition: 'all 0.2s ease' }}>
            {tab.icon} {tab.label}
            {tab.count > 0 && (
              <span style={{
                fontSize: '11px', fontWeight: 700,
                background: activeTab === tab.id ? 'rgba(255,255,255,0.25)' : (tab.danger ? '#fee2e2' : '#e2e8f0'),
                color: activeTab === tab.id ? '#fff' : (tab.danger ? '#dc2626' : '#475569'),
                padding: '1px 8px', borderRadius: '10px', lineHeight: '18px',
              }}>
                {tab.count}
              </span>
            )}
          </button>
        ))}
      </div>

      {/* Filters */}
      <div style={{ display: 'flex', gap: '12px', flexWrap: 'wrap', marginBottom: '16px' }}>
        <div style={{ flex: 1, minWidth: '200px', position: 'relative' }}>
          <Search size={16} style={{ position: 'absolute', right: '12px', top: '12px', color: 'var(--text-muted)' }} />
          <input type="text" placeholder="ابحث عن رقم الطلب أو السبب..." value={searchTerm} onChange={(e) => setSearchTerm(e.target.value)} className="input-field" style={{ paddingRight: '36px', margin: 0 }} />
        </div>
        <select value={filterStatus} onChange={(e) => setFilterStatus(e.target.value)} className="input-field" style={{ minWidth: '150px', margin: 0 }}>
          <option value="all">جميع الحالات</option>
          <option value="pending">قيد الانتظار</option>
          <option value="approved">موافق عليه</option>
          <option value="rejected">مرفوض</option>
          <option value="completed">مكتمل</option>
        </select>
      </div>

      {/* Table */}
      <div className="card" style={{ overflow: 'visible' }}>
        {loading ? (
          [...Array(4)].map((_, i) => <div key={i} className="skeleton" style={{ height: '44px', marginBottom: '8px' }} />)
        ) : (
          <>
            {activeTab === 'returns' && (
              <div className="table-wrapper">
                <table>
                  <thead>
                    <tr>
                      <th>رقم الطلب</th>
                      <th>المنتجات المرتجعة</th>
                      <th>النوع</th>
                      <th>السبب</th>
                      <th>المبلغ النهائي</th>
                      <th>الحالة</th>
                      <th>عاد للمخزون</th>
                      <th>سعر شحن الاسترجاع</th>
                      <th>التاريخ</th>
                      <th>الإجراءات</th>
                    </tr>
                  </thead>
                  <tbody>
                    {filteredReturns.length === 0 ? (
                      <tr><td colSpan={10} style={{ textAlign: 'center', padding: '40px', color: 'var(--text-muted)' }}>لا توجد استرجاعات</td></tr>
                    ) : filteredReturns.map(r => {
                      const st = getStatusStyle(r.status);
                      return (
                        <tr key={r.id}>
                          <td><span style={{ fontFamily: 'var(--font-mono)', fontWeight: 700, color: '#4338ca', background: '#eef2ff', padding: '4px 10px', borderRadius: '6px', fontSize: '13px' }}>{r.order?.order_number || `#${r.order_id}`}</span></td>
                          <td style={{ fontSize: '12px' }}>
                            {r.items && r.items.length > 0 ? (
                              <div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
                                {r.items.map((item, i) => {
                                  const v = item.variant;
                                  const label = v ? [v.product?.name, v.color?.name, v.size?.name].filter(Boolean).join(' - ') : (item.product_name || item.variant?.sku || 'منتج غير معروف');
                                  return (
                                    <div key={i} style={{ background: '#f8fafc', border: '1px solid #e2e8f0', borderRadius: '6px', padding: '6px 10px', display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: '12px', width: 'max-content' }}>
                                      <span style={{ fontWeight: 600, color: '#334155' }}>{label}</span>
                                      <span style={{ fontSize: '12px', color: '#dc2626', fontWeight: 800, background: '#fee2e2', padding: '2px 6px', borderRadius: '4px' }}>×{item.quantity}</span>
                                    </div>
                                  );
                                })}
                              </div>
                            ) : <span style={{ color: '#94a3b8' }}>—</span>}
                          </td>
                          <td><span style={{ backgroundColor: r.type === 'full' ? '#fee2e2' : r.type === 'not_delivered' ? '#e0e7ff' : '#fef3c7', color: r.type === 'full' ? '#dc2626' : r.type === 'not_delivered' ? '#4338ca' : '#d97706', padding: '4px 10px', borderRadius: '6px', fontSize: '12px', fontWeight: 600, whiteSpace: 'nowrap' }}>{r.type === 'full' ? 'استرجاع كلي' : r.type === 'not_delivered' ? 'مرتجع (لم يستلم)' : 'استرجاع جزئي'}</span></td>
                          <td style={{ fontSize: '13px' }}>{r.reason || '—'}</td>
                          <td style={{ fontSize: '13px', fontWeight: 700, color: r.type === 'not_delivered' ? 'var(--text-muted)' : '#dc2626' }}>
                            {r.type === 'not_delivered' ? '0 EGP' : `${parseFloat(r.total_amount || 0).toLocaleString()} EGP`}
                          </td>
                          <td><span style={{ background: st.bg, color: st.color, padding: '4px 12px', borderRadius: '20px', fontSize: '12px', fontWeight: 600 }}>{st.text}</span></td>
                          <td>{r.returned_to_stock ? <CheckCircle size={16} color="#16a34a" /> : <span style={{ color: '#cbd5e1' }}>—</span>}</td>
                          <td style={{ fontSize: '13px', fontWeight: 700, color: parseFloat(r.actual_shipping_cost || 0) > 0 ? '#0284c7' : 'var(--text-muted)' }}>{parseFloat(r.actual_shipping_cost || 0) > 0 ? `${parseFloat(r.actual_shipping_cost || 0).toLocaleString()} EGP` : '—'}</td>
                          <td style={{ fontSize: '12px', color: 'var(--text-muted)' }}>{new Date(r.created_at).toLocaleDateString('ar-EG')}</td>
                          <td>
                            <div style={{ display: 'flex', gap: '6px', flexWrap: 'wrap' }}>
                              {r.status === 'pending' && (
                                <>
                                  <button className="btn-magic" style={{ padding: '4px 10px', fontSize: '12px' }} onClick={() => handleApprove('return', r.id, 'approved')}>اعتماد</button>
                                  <button style={{ padding: '4px 10px', fontSize: '12px', background: '#fee2e2', color: '#dc2626', border: 'none', borderRadius: '6px', cursor: 'pointer', fontWeight: 600 }} onClick={() => handleApprove('return', r.id, 'rejected')}>رفض</button>
                                </>
                              )}
                              {r.status === 'approved' && (
                                <>
                                  <button style={{ padding: '4px 10px', fontSize: '12px', background: '#dcfce7', color: '#16a34a', border: '1px solid #86efac', borderRadius: '6px', cursor: 'pointer', fontWeight: 600 }} onClick={() => handleConfirmReceipt('return', r.id)}>✓ تأكيد الاستلام</button>
                                  <button style={{ padding: '4px 10px', fontSize: '12px', background: '#f1f5f9', color: '#475569', border: '1px solid #cbd5e1', borderRadius: '6px', cursor: 'pointer', fontWeight: 600 }} onClick={() => handleReset('return', r.id)}>إلغاء الاعتماد</button>
                                </>
                              )}
                            </div>
                          </td>
                        </tr>
                      );
                    })}
                  </tbody>
                </table>
              </div>
            )}

            {activeTab === 'exchanges' && (
              <div className="table-wrapper">
                <table>
                  <thead>
                    <tr>
                      <th>رقم الطلب</th>
                      <th>المرتجعات</th>
                      <th>البدائل</th>
                      <th>السبب</th>
                      <th>فرق السعر</th>
                      <th>سعر شحن الاستبدال</th>
                      <th>المبلغ النهائي</th>
                      <th>الحالة</th>
                      <th>التاريخ</th>
                      <th>الإجراءات</th>
                    </tr>
                  </thead>
                  <tbody>
                    {exchanges.length === 0 ? (
                      <tr><td colSpan={10} style={{ textAlign: 'center', padding: '40px', color: 'var(--text-muted)' }}>لا توجد استبدالات</td></tr>
                    ) : exchanges.map(ex => {
                      const st = getStatusStyle(ex.status);
                      const returnedItems = (ex.items || []).filter(i => i.direction === 'returned');
                      const replacementItems = (ex.items || []).filter(i => i.direction === 'replacement');
                      const isStoreBearer = ex.shipping_fee_bearer === 'store';
                      const finalExchangeAmount = isStoreBearer ? Number(ex.price_difference || 0) : (Number(ex.price_difference || 0) + Number(ex.shipping_fee || 0));
                      return (
                        <tr key={ex.id}>
                          <td><span style={{ fontFamily: 'var(--font-mono)', fontWeight: 700, color: '#4338ca', background: '#eef2ff', padding: '4px 10px', borderRadius: '6px', fontSize: '13px' }}>{ex.order?.order_number || `#${ex.order_id}`}</span></td>
                          <td style={{ fontSize: '12px' }}>
                            {returnedItems.length > 0 ? (
                              <div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
                                {returnedItems.map((item, i) => {
                                  const v = item.variant;
                                  const label = v ? [v.product?.name, v.color?.name, v.size?.name].filter(Boolean).join(' - ') : (item.product_name || item.variant?.sku || 'منتج غير معروف');
                                  return (
                                    <div key={i} style={{ background: '#f8fafc', border: '1px solid #e2e8f0', borderRadius: '6px', padding: '6px 10px', display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: '12px', width: 'max-content' }}>
                                      <span style={{ fontWeight: 600, color: '#334155' }}>{label}</span>
                                      <span style={{ fontSize: '12px', color: '#dc2626', fontWeight: 800, background: '#fee2e2', padding: '2px 6px', borderRadius: '4px' }}>×{item.qty}</span>
                                    </div>
                                  );
                                })}
                              </div>
                            ) : <span style={{ color: '#94a3b8' }}>—</span>}
                          </td>
                          <td style={{ fontSize: '12px' }}>
                            {replacementItems.length > 0 ? (
                              <div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
                                {replacementItems.map((item, i) => {
                                  const v = item.variant;
                                  const label = v ? [v.product?.name, v.color?.name, v.size?.name].filter(Boolean).join(' - ') : (item.product_name || item.variant?.sku || 'منتج غير معروف');
                                  return (
                                    <div key={i} style={{ background: '#f0fdf4', border: '1px solid #bbf7d0', borderRadius: '6px', padding: '6px 10px', display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: '12px', width: 'max-content' }}>
                                      <span style={{ fontWeight: 600, color: '#166534' }}>{label}</span>
                                      <span style={{ fontSize: '12px', color: '#16a34a', fontWeight: 800, background: '#dcfce7', padding: '2px 6px', borderRadius: '4px' }}>×{item.qty}</span>
                                    </div>
                                  );
                                })}
                              </div>
                            ) : <span style={{ color: '#94a3b8' }}>—</span>}
                          </td>
                          <td style={{ fontSize: '13px' }}>{ex.reason || '—'}</td>
                          <td style={{ fontSize: '13px', fontWeight: 600, color: ex.price_difference > 0 ? '#16a34a' : ex.price_difference < 0 ? '#dc2626' : 'var(--text-muted)' }}>{ex.price_difference ? `${ex.price_difference > 0 ? '+' : ''}${ex.price_difference}` : '—'}</td>
                          <td style={{ fontSize: '13px', fontWeight: 700, color: parseFloat(ex.actual_shipping_cost || 0) > 0 ? '#0284c7' : 'var(--text-muted)' }}>{parseFloat(ex.actual_shipping_cost || 0) > 0 ? `${parseFloat(ex.actual_shipping_cost || 0).toLocaleString()} EGP` : '—'}</td>
                          <td style={{ 
                            fontSize: '13px', 
                            fontWeight: 700, 
                            color: finalExchangeAmount > 0 ? '#16a34a' : finalExchangeAmount < 0 ? '#dc2626' : 'var(--text-muted)' 
                          }}>
                            {finalExchangeAmount !== 0 ? `${finalExchangeAmount > 0 ? '+' : ''}${finalExchangeAmount.toLocaleString()} EGP` : '—'}
                          </td>
                          <td><span style={{ background: st.bg, color: st.color, padding: '4px 12px', borderRadius: '20px', fontSize: '12px', fontWeight: 600 }}>{st.text}</span></td>
                          <td style={{ fontSize: '12px', color: 'var(--text-muted)' }}>{new Date(ex.created_at).toLocaleDateString('ar-EG')}</td>
                          <td>
                            <div style={{ display: 'flex', gap: '6px', flexWrap: 'wrap' }}>
                              {ex.status === 'pending' && (
                                <>
                                  <button className="btn-magic" style={{ padding: '4px 10px', fontSize: '12px' }} onClick={() => handleApprove('exchange', ex.id, 'approved')}>اعتماد</button>
                                  <button style={{ padding: '4px 10px', fontSize: '12px', background: '#fee2e2', color: '#dc2626', border: 'none', borderRadius: '6px', cursor: 'pointer', fontWeight: 600 }} onClick={() => handleApprove('exchange', ex.id, 'rejected')}>رفض</button>
                                </>
                              )}
                              {ex.status === 'approved' && (
                                <>
                                  <button style={{ padding: '4px 10px', fontSize: '12px', background: '#dcfce7', color: '#16a34a', border: '1px solid #86efac', borderRadius: '6px', cursor: 'pointer', fontWeight: 600 }} onClick={() => handleConfirmReceipt('exchange', ex.id)}>✓ تأكيد الاستلام</button>
                                  <button style={{ padding: '4px 10px', fontSize: '12px', background: '#f1f5f9', color: '#475569', border: '1px solid #cbd5e1', borderRadius: '6px', cursor: 'pointer', fontWeight: 600 }} onClick={() => handleReset('exchange', ex.id)}>إلغاء الاعتماد</button>
                                </>
                              )}
                            </div>
                          </td>
                        </tr>
                      );
                    })}
                  </tbody>
                </table>
              </div>
            )}

            {activeTab === 'refunds' && (
              <div className="table-wrapper">
                <table>
                  <thead>
                    <tr>
                      <th>رقم الطلب</th>
                      <th>العميل</th>
                      <th>المحافظة</th>
                      <th>نوع المرتجع</th>
                      <th>المبلغ</th>
                      <th>الحالة</th>
                      <th>التاريخ</th>
                      <th>الإجراءات</th>
                    </tr>
                  </thead>
                  <tbody>
                    {customerRefunds.length === 0 ? (
                      <tr><td colSpan={8} style={{ textAlign: 'center', padding: '40px', color: 'var(--text-muted)' }}>لا توجد مبالغ مسترجعة</td></tr>
                    ) : customerRefunds.map(r => (
                      <tr key={r.id}>
                        <td>
                          <span style={{ fontFamily: 'var(--font-mono)', fontWeight: 700, color: '#4338ca', background: '#eef2ff', padding: '4px 10px', borderRadius: '6px', fontSize: '13px' }}>
                            {r.order?.order_number || `#${r.order_id}`}
                          </span>
                        </td>
                        <td style={{ fontSize: '13px' }}>
                          <div style={{ fontWeight: 700, color: '#1e293b' }}>{r.order?.customer_name || '—'}</div>
                          {r.order?.customer_phone && (
                            <div style={{ fontSize: '11px', color: '#64748b', fontFamily: 'var(--font-mono)', direction: 'ltr', display: 'inline-block', marginTop: '2px' }}>
                              {r.order.customer_phone}
                            </div>
                          )}
                        </td>
                        <td style={{ fontSize: '13px' }}>{r.order?.governorate || '—'}</td>
                        <td style={{ fontSize: '13px' }}>{(r.order_return?.type || r.orderReturn?.type) === 'full' ? 'استرجاع كلي' : (r.order_return?.type || r.orderReturn?.type) === 'not_delivered' ? 'مرتجع (لم يستلم)' : (r.order_return?.type || r.orderReturn?.type) === 'partial' ? 'استرجاع جزئي' : '—'}</td>
                        <td style={{ fontWeight: 700, color: '#dc2626', fontSize: '14px' }}>{parseFloat(r.amount || 0).toLocaleString()} EGP</td>
                        <td>
                          <span style={{
                            background: r.status === 'paid' ? '#dcfce7' : '#fef3c7',
                            color: r.status === 'paid' ? '#16a34a' : '#d97706',
                            padding: '4px 12px', borderRadius: '20px', fontSize: '12px', fontWeight: 600
                          }}>
                            {r.status === 'paid' ? 'تم الرد' : 'قيد الانتظار'}
                          </span>
                        </td>
                        <td style={{ fontSize: '12px', color: 'var(--text-muted)' }}>
                          {(r.order_return?.created_at || r.orderReturn?.created_at) ? new Date(r.order_return?.created_at || r.orderReturn?.created_at).toLocaleDateString('ar-EG') : '—'}
                        </td>
                        <td>
                          {r.status === 'pending' && (
                            <button
                              style={{ padding: '4px 10px', fontSize: '12px', background: '#dcfce7', color: '#16a34a', border: '1px solid #86efac', borderRadius: '6px', cursor: 'pointer', fontWeight: 600 }}
                              onClick={() => handleMarkRefundPaid(r.id)}
                            >
                              ✓ تم رد المبلغ
                            </button>
                          )}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </>
        )}
      </div>

      {/* Side Panel */}
      <SidePanel
        isOpen={showModal}
        onClose={() => setShowModal(false)}
        triggerRef={activeTriggerRef}
        title={modalType === 'return' ? 'تسجيل مرتجع / استرجاع' : 'تسجيل استبدال جديد'}
        subtitle={modalType === 'return' ? 'مرتجع (لم يستلم) أو استرجاع (استلم وعايز يرجّع)' : 'استبدال منتجات بأخرى'}
        icon={modalType === 'return' ? <RotateCcw /> : <ArrowLeftRight />}
        accent={modalType === 'return' ? '#f43f5e' : '#8b5cf6'}
        variant="clean"
        width="480px"
        footer={
          <div style={{ display: 'flex', width: '100%', justifyContent: 'flex-end', gap: '10px', flexWrap: 'wrap' }}>
            <button type="button" className="btn btn-secondary" onClick={() => setShowModal(false)}>إلغاء</button>
            <button form="returns-form" type="submit" className="btn" disabled={saving} style={{ display: 'inline-flex', alignItems: 'center', justifyContent: 'center', gap: '8px' }}>
              {saving ? <><Loader size={15} className="spin-icon" /> جاري الحفظ…</> : 'حفظ'}
            </button>
          </div>
        }
      >
        {modalError && <div style={ERR}>{modalError}</div>}
        <form id="returns-form" onSubmit={handleSubmit} style={{ display: 'flex', flexDirection: 'column', gap: '14px' }}>
          {modalType === 'return' ? (
            <>
              <div>
                <label style={LBL}>رقم الطلب *</label>
                <input
                  className="input-field"
                  style={{ marginBottom: 0 }}
                  required
                  value={returnForm.order_id}
                  onChange={e => {
                    const v = e.target.value;
                    setReturnForm(p => ({ ...p, order_id: v }));
                    if (v) fetchOrderItems(v, 'return');
                    else setOrderItems([]);
                  }}
                  placeholder="مثال: رقم الطلب في النظام"
                />
                {orderLoading && <div style={{ fontSize: '12px', color: 'var(--text-muted)', marginTop: '6px' }}>جاري تحميل بنود الطلب…</div>}
              </div>
              <div>
                <label style={LBL}>نوع العملية *</label>
                <select className="input-field" style={{ marginBottom: 0 }} value={returnForm.type} onChange={e => setReturnForm(p => ({ ...p, type: e.target.value }))}>
                  <option value="not_delivered">مرتجع (لم يستلم العميل)</option>
                  <option value="full">استرجاع كلي (استلم وعايز يرجّع)</option>
                  <option value="partial">استرجاع جزئي (استلم وعايز يرجّع جزء)</option>
                </select>
                <div style={{ fontSize: '11px', color: 'var(--text-muted)', marginTop: '4px' }}>
                  {returnForm.type === 'not_delivered' ? '⚡ المرتجع: العميل لم يستلم — يتعلّم مرتجع ويرجع للمخزن فقط' : '💰 الاسترجاع: العميل استلم وعايز يرجّع — فيه حسابات مالية'}
                </div>
              </div>
              {orderItems.length > 0 && (
                <div style={{ border: '1px solid #e2e8f0', borderRadius: '12px', padding: '12px 14px', backgroundColor: '#f8fafc' }}>
                  <label style={{ ...LBL, marginBottom: '8px' }}>بنود الطلب المراد إرجاعها</label>
                  <div style={{ maxHeight: '220px', overflowY: 'auto' }}>
                    {orderItems.map((item, idx) => {
                      const vid = item.variant_id || item.product_variant_id;
                      const checkedItem = returnForm.items.find(ri => ri.variant_id === vid);
                      const isChecked = !!checkedItem;
                      return (
                        <div key={idx} style={{ padding: '8px 0', borderBottom: idx < orderItems.length - 1 ? '1px solid #e2e8f0' : 'none' }}>
                          <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                            <input type="checkbox" checked={isChecked} onChange={e => {
                              if (e.target.checked) setReturnForm(p => ({ ...p, items: [...p.items, { variant_id: vid, qty: item.qty, unit_price: item.unit_price, condition: 'good', returned_to_stock: true }] }));
                              else setReturnForm(p => ({ ...p, items: p.items.filter(ri => ri.variant_id !== vid) }));
                            }} />
                            <span style={{ fontSize: '13px', fontWeight: 600, color: '#1e293b' }}>{item.variant?.product?.name || 'منتج'}</span>
                            <span style={{ fontSize: '12px', color: 'var(--text-muted)' }}>×{item.qty}</span>
                          </div>
                          {isChecked && (
                            <div style={{ display: 'flex', gap: '8px', marginTop: '6px', marginRight: '24px' }}>
                              <input
                                type="number"
                                min="1"
                                max={item.qty}
                                value={checkedItem.qty}
                                onChange={e => {
                                  const newQty = Math.min(parseInt(e.target.value) || 1, item.qty);
                                  setReturnForm(p => ({ ...p, items: p.items.map(ri => ri.variant_id === vid ? { ...ri, qty: newQty } : ri) }));
                                }}
                                style={{ width: '55px', padding: '4px 6px', borderRadius: '6px', border: '1px solid #e2e8f0', fontSize: '12px', textAlign: 'center' }}
                              />
                              <select
                                value={checkedItem.condition}
                                onChange={e => {
                                  const cond = e.target.value;
                                  setReturnForm(p => ({ ...p, items: p.items.map(ri => ri.variant_id === vid ? { ...ri, condition: cond, returned_to_stock: cond === 'good' } : ri) }));
                                }}
                                style={{ padding: '4px 8px', borderRadius: '6px', border: '1px solid #e2e8f0', fontSize: '12px', flex: 1 }}
                              >
                                <option value="good">حالة جيدة ✓ (يرجع للمخزون)</option>
                                <option value="damaged">تالف (لا يرجع للمخزون)</option>
                                <option value="defective">معيب (لا يرجع للمخزون)</option>
                              </select>
                            </div>
                          )}
                        </div>
                      );
                    })}
                  </div>
                </div>
              )}
              <div>
                <label style={LBL}>تكلفة الشحن الفعلية (ما دفعته الشركة)</label>
                <input
                  type="number"
                  className="input-field"
                  style={{ marginBottom: 0 }}
                  min="0"
                  step="0.01"
                  value={returnForm.actual_shipping_cost}
                  onChange={e => setReturnForm(p => ({ ...p, actual_shipping_cost: e.target.value }))}
                  placeholder="مثال: 50"
                />
              </div>
              <div>
                <label style={LBL}>الجهة المتحملة للشحن</label>
                <select className="input-field" style={{ marginBottom: 0 }} value={returnForm.shipping_fee_bearer || 'store'} onChange={e => setReturnForm(p => ({ ...p, shipping_fee_bearer: e.target.value }))}>
                  <option value="store">المتجر (يتحملها بالكامل)</option>
                  <option value="customer">العميل (يتم خصمها من مستحقاته)</option>
                </select>
              </div>
              <div>
                <label style={LBL}>فئة السبب{returnForm.type !== 'not_delivered' ? ' *' : ''}</label>
                <select
                  className="input-field"
                  style={{ marginBottom: 0 }}
                  required={returnForm.type !== 'not_delivered'}
                  value={returnForm.reason_category}
                  onChange={e => setReturnForm(p => ({ ...p, reason_category: e.target.value, reason: '', custom_reason: '' }))}
                >
                  <option value="">-- اختر فئة السبب --</option>
                  {REASON_CATEGORIES.map(rc => <option key={rc.value} value={rc.value}>{rc.label}</option>)}
                </select>
              </div>
              {returnForm.reason_category === 'other' ? (
                <div>
                  <label style={LBL}>اكتب السبب *</label>
                  <input
                    className="input-field"
                    style={{ marginBottom: 0 }}
                    required
                    value={returnForm.custom_reason}
                    onChange={e => setReturnForm(p => ({ ...p, custom_reason: e.target.value, reason: e.target.value }))}
                    placeholder="اكتب سبب الاسترجاع..."
                  />
                </div>
              ) : returnForm.reason_category && (
                <div>
                  <label style={LBL}>تفاصيل إضافية</label>
                  <input
                    className="input-field"
                    style={{ marginBottom: 0 }}
                    value={returnForm.reason}
                    onChange={e => setReturnForm(p => ({ ...p, reason: e.target.value }))}
                    placeholder="تفاصيل إضافية (اختياري)..."
                  />
                </div>
              )}
            </>
          ) : (
            <>
              <div>
                <label style={LBL}>رقم الطلب *</label>
                <input
                  className="input-field"
                  style={{ marginBottom: 0 }}
                  required
                  value={exchangeForm.order_id}
                  onChange={e => {
                    const v = e.target.value;
                    setExchangeForm(p => ({ ...p, order_id: v }));
                    if (v) fetchOrderItems(v, 'exchange');
                    else setExchangeOrderItems([]);
                  }}
                  placeholder="مثال: رقم الطلب في النظام"
                />
                {exchangeOrderLoading && <div style={{ fontSize: '12px', color: 'var(--text-muted)', marginTop: '6px' }}>جاري تحميل بنود الطلب…</div>}
              </div>

              {/* Returned Items Selection */}
              {exchangeOrderItems.length > 0 && (
                <div style={{ border: '1px solid #e2e8f0', borderRadius: '12px', padding: '12px 14px', backgroundColor: '#fef2f2' }}>
                  <label style={{ ...LBL, marginBottom: '8px', color: '#dc2626' }}>المنتجات المراد إرجاعها (اختر واحد أو أكثر) *</label>
                  <div style={{ maxHeight: '220px', overflowY: 'auto' }}>
                    {exchangeOrderItems.map((item, idx) => {
                      const vid = item.variant_id || item.product_variant_id;
                      const checkedItem = exchangeForm.returned_items.find(ri => ri.variant_id === vid);
                      const isChecked = !!checkedItem;
                      return (
                        <div key={idx} style={{ padding: '8px 0', borderBottom: idx < exchangeOrderItems.length - 1 ? '1px solid #fecaca' : 'none' }}>
                          <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                            <input type="checkbox" checked={isChecked} onChange={e => {
                              if (e.target.checked) setExchangeForm(p => ({ ...p, returned_items: [...p.returned_items, { variant_id: vid, qty: item.qty, condition: 'good', returned_to_stock: true }] }));
                              else setExchangeForm(p => ({ ...p, returned_items: p.returned_items.filter(ri => ri.variant_id !== vid) }));
                            }} />
                            <span style={{ fontSize: '13px', fontWeight: 600, color: '#1e293b' }}>{item.variant?.product?.name || 'منتج'}</span>
                            <span style={{ fontSize: '12px', color: 'var(--text-muted)' }}>×{item.qty}</span>
                          </div>
                          {isChecked && (
                            <div style={{ display: 'flex', gap: '8px', marginTop: '6px', marginRight: '24px' }}>
                              <input
                                type="number"
                                min="1"
                                max={item.qty}
                                value={checkedItem.qty}
                                onChange={e => {
                                  const newQty = Math.min(parseInt(e.target.value) || 1, item.qty);
                                  setExchangeForm(p => ({ ...p, returned_items: p.returned_items.map(ri => ri.variant_id === vid ? { ...ri, qty: newQty } : ri) }));
                                }}
                                style={{ width: '55px', padding: '4px 6px', borderRadius: '6px', border: '1px solid #fecaca', fontSize: '12px', textAlign: 'center' }}
                              />
                              <select
                                value={checkedItem.condition}
                                onChange={e => {
                                  const cond = e.target.value;
                                  setExchangeForm(p => ({ ...p, returned_items: p.returned_items.map(ri => ri.variant_id === vid ? { ...ri, condition: cond, returned_to_stock: cond === 'good' } : ri) }));
                                }}
                                style={{ padding: '4px 8px', borderRadius: '6px', border: '1px solid #fecaca', fontSize: '12px', flex: 1 }}
                              >
                                <option value="good">حالة جيدة ✓ (يرجع للمخزون)</option>
                                <option value="damaged">تالف (لا يرجع للمخزون)</option>
                                <option value="defective">معيب (لا يرجع للمخزون)</option>
                              </select>
                            </div>
                          )}
                        </div>
                      );
                    })}
                  </div>
                </div>
              )}

              {/* Replacement Items Selection */}
              <div style={{ border: '1px solid #e2e8f0', borderRadius: '12px', padding: '12px 14px', backgroundColor: '#f0fdf4' }}>
                <label style={{ ...LBL, marginBottom: '8px', color: '#16a34a' }}>المنتجات البديلة *</label>
                {exchangeForm.replacement_items.map((repItem, idx) => (
                  <div key={idx} style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '8px' }}>
                    <select
                      className="input-field"
                      style={{ marginBottom: 0, flex: 1 }}
                      value={repItem.variant_id}
                      onChange={e => {
                        const newItems = [...exchangeForm.replacement_items];
                        newItems[idx] = { ...newItems[idx], variant_id: e.target.value };
                        setExchangeForm(p => ({ ...p, replacement_items: newItems }));
                      }}
                    >
                      <option value="">-- اختر المنتج --</option>
                      {allVariants.map(v => <option key={v.id} value={v.id}>{v.productName} — {v.sku}</option>)}
                    </select>
                    <input
                      type="number"
                      min="1"
                      value={repItem.qty}
                      onChange={e => {
                        const newItems = [...exchangeForm.replacement_items];
                        newItems[idx] = { ...newItems[idx], qty: parseInt(e.target.value) || 1 };
                        setExchangeForm(p => ({ ...p, replacement_items: newItems }));
                      }}
                      style={{ width: '55px', padding: '6px', borderRadius: '6px', border: '1px solid #e2e8f0', fontSize: '12px', textAlign: 'center' }}
                      placeholder="الكمية"
                    />
                    <button type="button" onClick={() => {
                      setExchangeForm(p => ({ ...p, replacement_items: p.replacement_items.filter((_, i) => i !== idx) }));
                    }} style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#dc2626', padding: '4px' }}>
                      <X size={16} />
                    </button>
                  </div>
                ))}
                <button type="button" onClick={() => {
                  setExchangeForm(p => ({ ...p, replacement_items: [...p.replacement_items, { variant_id: '', qty: 1 }] }));
                }} style={{ fontSize: '12px', color: '#16a34a', background: 'none', border: '1px dashed #86efac', borderRadius: '8px', padding: '6px 12px', cursor: 'pointer', width: '100%', fontWeight: 600 }}>
                  + إضافة منتج بديل
                </button>
              </div>

              <div>
                <label style={LBL}>تكلفة الشحن الفعلية (ما دفعته الشركة)</label>
                <input
                  type="number"
                  className="input-field"
                  style={{ marginBottom: 0 }}
                  min="0"
                  step="0.01"
                  value={exchangeForm.actual_shipping_cost}
                  onChange={e => setExchangeForm(p => ({ ...p, actual_shipping_cost: e.target.value }))}
                  placeholder="مثال: 50"
                />
              </div>
              <div>
                <label style={LBL}>الجهة المتحملة للشحن</label>
                <select className="input-field" style={{ marginBottom: 0 }} value={exchangeForm.shipping_fee_bearer || 'customer'} onChange={e => setExchangeForm(p => ({ ...p, shipping_fee_bearer: e.target.value }))}>
                  <option value="customer">العميل (يتم إضافتها على إجمالي الأوردر الجديد)</option>
                  <option value="store">المتجر (يتحملها بالكامل)</option>
                </select>
              </div>
              {/* Reason */}
              <div>
                <label style={LBL}>فئة السبب *</label>
                <select className="input-field" style={{ marginBottom: 0 }} required value={exchangeForm.reason_category} onChange={e => setExchangeForm(p => ({ ...p, reason_category: e.target.value, custom_reason: '' }))}>
                  <option value="">-- اختر فئة السبب --</option>
                  {REASON_CATEGORIES.map(rc => <option key={rc.value} value={rc.value}>{rc.label}</option>)}
                </select>
              </div>
              {exchangeForm.reason_category === 'other' && (
                <div>
                  <label style={LBL}>اكتب السبب *</label>
                  <input
                    className="input-field"
                    style={{ marginBottom: 0 }}
                    required
                    value={exchangeForm.custom_reason}
                    onChange={e => setExchangeForm(p => ({ ...p, custom_reason: e.target.value }))}
                    placeholder="اكتب سبب الاستبدال..."
                  />
                </div>
              )}
              <div>
                <label style={LBL}>ملاحظات</label>
                <input
                  className="input-field"
                  style={{ marginBottom: 0 }}
                  value={exchangeForm.notes}
                  onChange={e => setExchangeForm(p => ({ ...p, notes: e.target.value }))}
                  placeholder="ملاحظات إضافية (اختياري)..."
                />
              </div>
            </>
          )}
        </form>
        <style>{`
          .spin-icon { animation: returns-spin 0.9s linear infinite; }
          @keyframes returns-spin { to { transform: rotate(360deg); } }
        `}</style>
      </SidePanel>
    </div>
  );
};

const LBL = { fontSize: '12px', fontWeight: 600, display: 'block', marginBottom: '6px', color: '#475569' };
const ERR = { backgroundColor: '#FFF0F0', border: '1px solid #FFCDD2', borderRadius: '8px', padding: '10px 14px', marginBottom: '14px', color: '#C62828', fontSize: '13px' };

export default ReturnsManager;
