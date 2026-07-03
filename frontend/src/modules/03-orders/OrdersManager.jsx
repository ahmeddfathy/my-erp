import React, { useState, useEffect, useCallback } from 'react';
import { useNavigate } from 'react-router-dom';
import api from '../../config/api';

import PageNavbar from '../../components/PageNavbar';
import { Plus } from 'lucide-react';
import { useToast } from '../../components/ToastNotification';
import { useOrdersRealTime } from '../../hooks/useOrdersRealTime';

// Constants and styles
import {
  ordersPageShell,
  primaryActionBtn,
} from './ordersConstants';

// Helpers
import { getStatusFilterStatuses } from './utils/orderHelpers';

// Subcomponents
import OrderStatsPanel from './components/OrderStatsPanel';
import OrdersToolbar from './components/OrdersToolbar';
import OrdersTable from './components/OrdersTable';
import OrdersKanban from './components/OrdersKanban';
import OrderMessageModal from './components/OrderMessageModal';
import OrderFormModal from './components/OrderFormModal';

const OrdersManager = () => {
  const navigate = useNavigate();
  const toast = useToast();
  const [orders, setOrders] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [search, setSearch] = useState('');
  const [filterStatus, setFilterStatus] = useState('');
  const [viewStyle, setViewStyle] = useState('list');
  const [openMonths, setOpenMonths] = useState({});

  // Message filters
  const [minMessages, setMinMessages] = useState('');
  const [maxMessages, setMaxMessages] = useState('');
  const [msgDateFrom, setMsgDateFrom] = useState('');
  const [msgDateTo, setMsgDateTo] = useState('');
  const [holdDateFrom, setHoldDateFrom] = useState('');
  const [holdDateTo, setHoldDateTo] = useState('');
  const [followupDateFrom, setFollowupDateFrom] = useState('');
  const [followupDateTo, setFollowupDateTo] = useState('');
  const [showMsgFilters, setShowMsgFilters] = useState(false);
  const [showHoldFilters, setShowHoldFilters] = useState(false);
  const [msgModal, setMsgModal] = useState(null);
  const [msgLogs, setMsgLogs] = useState([]);
  const [msgLogsLoading, setMsgLogsLoading] = useState(false);

  const openMsgModal = async (e, order) => {
    e.stopPropagation();
    setMsgModal({ id: order.id, orderNumber: order.order_number });
    setMsgLogsLoading(true);
    try {
      const res = await api.get(`/orders/${order.id}/messages`);
      setMsgLogs(res.data || []);
    } catch {
      toast.error('فشل تحميل سجل الرسائل');
    } finally {
      setMsgLogsLoading(false);
    }
  };

  const undoMessage = async (logId) => {
    if (!window.confirm('هل أنت متأكد من التراجع عن هذه الرسالة؟')) return;
    try {
      await api.delete(`/messaging/message-logs/${logId}`);
      toast.success('تم التراجع عن الرسالة بنجاح');
      if (msgModal?.id) {
        const res = await api.get(`/orders/${msgModal.id}/messages`);
        setMsgLogs(res.data || []);
      }
      fetchAll();
    } catch (err) {
      toast.error(err.response?.data?.message || 'فشل التراجع عن الرسالة');
    }
  };

  const [showModal, setShowModal] = useState(false);
  const [modalError, setModalError] = useState('');
  const [customerLookupMsg, setCustomerLookupMsg] = useState('');
  const [editOrder, setEditOrder] = useState(null);
  const [saving, setSaving] = useState(false);
  const [orderForm, setOrderForm] = useState({
    store_id: '', customer_name: '', customer_address: '', governorate: '', region: '',
    phones: [{ number: '', type: 'primary', is_whatsapp: false }],
    items: [], discount: 0, deposit: 0, shipping_cost: 0, notes: '',
  });

  const nowMonthKey = new Date().toISOString().slice(0, 7);

  // Products
  const [allVariants, setAllVariants] = useState([]);
  const [stores, setStores] = useState([]);

  const fetchAll = useCallback(async () => {
    setLoading(true);
    try {
      const params = new URLSearchParams({ per_page: 1000 });
      if (search) params.set('search', search);
      if (filterStatus === 'collected') {
        params.set('collection_status', 'collected');
      } else {
        const selectedStatuses = getStatusFilterStatuses(filterStatus);
        if (selectedStatuses.length === 1) params.set('status', selectedStatuses[0]);
      }
      if (minMessages !== '') params.set('min_messages', minMessages);
      if (maxMessages !== '') params.set('max_messages', maxMessages);
      if (msgDateFrom) params.set('msg_date_from', msgDateFrom);
      if (msgDateTo) params.set('msg_date_to', msgDateTo);
      if (holdDateFrom) params.set('hold_date_from', holdDateFrom);
      if (holdDateTo) params.set('hold_date_to', holdDateTo);
      if (followupDateFrom) params.set('followup_date_from', followupDateFrom);
      if (followupDateTo) params.set('followup_date_to', followupDateTo);
      const oRes = await api.get(`/orders?${params}`);
      const d = oRes.data;
      setOrders(d.data ?? d);
    } catch { setError('فشل تحميل الطلبات'); }
    finally { setLoading(false); }
    Promise.allSettled([api.get('/products'), api.get('/stores')]).then(([pRes, sRes]) => {
      if (pRes.status === 'fulfilled') {
        const prods = pRes.value.data?.data ?? pRes.value.data ?? [];
        setAllVariants(prods.flatMap(p => (p.variants || []).map(v => ({ ...v, productName: p.name }))));
      }
      if (sRes.status === 'fulfilled') setStores(sRes.value.data?.data ?? sRes.value.data ?? []);
    });
  }, [search, filterStatus, minMessages, maxMessages, msgDateFrom, msgDateTo, holdDateFrom, holdDateTo, followupDateFrom, followupDateTo]);

  useEffect(() => { const t = setTimeout(() => fetchAll(), 350); return () => clearTimeout(t); }, [fetchAll]);

  // 🔴 Real-Time: auto-refresh when new order arrives or status changes
  useOrdersRealTime({
    onNewOrder: () => {
      fetchAll();
    },
    onStatusChanged: () => {
      fetchAll();
    },
  });

  const todayStr = new Date().toISOString().slice(0, 10);

  const displayedOrders = React.useMemo(() => {
    return orders.filter(o => {
      let matchStatus = true;
      if (filterStatus === 'collected') {
        matchStatus = o.collection_status === 'collected';
      } else {
        const selectedStatuses = getStatusFilterStatuses(filterStatus);
        if (selectedStatuses.length) {
          matchStatus = selectedStatuses.includes(o.current_status);
        }
      }
      const matchSearch = search ? (
        (o.order_number && o.order_number.toLowerCase().includes(search.toLowerCase())) || 
        (o.customer_name && o.customer_name.toLowerCase().includes(search.toLowerCase())) || 
        (o.customer_phone && o.customer_phone.includes(search))
      ) : true;
      return matchStatus && matchSearch;
    });
  }, [orders, filterStatus, search]);

  const groupedByMonth = React.useMemo(() => {
    const isFollowUpView = filterStatus === 'on_hold' || filterStatus === 'postponed_by_customer';
    const months = {};
    
    // Sort by follow-up date if in follow-up view
    const sortedOrders = isFollowUpView
      ? [...displayedOrders].sort((a, b) => {
          const aDate = a.follow_ups?.[0]?.follow_up_at || '9999-12-31';
          const bDate = b.follow_ups?.[0]?.follow_up_at || '9999-12-31';
          return aDate.localeCompare(bDate);
        })
      : displayedOrders;

    sortedOrders.forEach(o => {
      const rawDate = isFollowUpView && o.follow_ups?.[0]?.follow_up_at
        ? o.follow_ups[0].follow_up_at.slice(0, 10)
        : (o.created_at || '').slice(0, 10);
      const month = rawDate.slice(0, 7);
      if (!months[month]) months[month] = {};
      if (!months[month][rawDate]) months[month][rawDate] = [];
      months[month][rawDate].push(o);
    });

    const sortedMonths = isFollowUpView
      ? Object.keys(months).sort((a, b) => a.localeCompare(b))
      : Object.keys(months).sort((a, b) => b.localeCompare(a));

    return sortedMonths.map(month => {
      const days = Object.keys(months[month]).sort((a, b) => {
        if (a === todayStr) return -1;
        if (b === todayStr) return 1;
        return isFollowUpView ? a.localeCompare(b) : b.localeCompare(a);
      });
      return { month, days: days.map(day => ({ day, orders: months[month][day] })) };
    });
  }, [displayedOrders, todayStr, filterStatus]);

  const toggleMonth = (month) => setOpenMonths(prev => ({ ...prev, [month]: !prev[month] }));

  const checkCustomerByPhone = async (phoneVal) => {
    if (!phoneVal || phoneVal.trim().length < 10) return;
    try {
      const response = await api.post('/crm/customers/find-by-phone', { phone: phoneVal.trim() });
      if (response.data?.found && response.data.customer) {
        const c = response.data.customer;
        setOrderForm(f => ({
          ...f,
          customer_name: c.name || f.customer_name,
          customer_address: c.address || f.customer_address,
          governorate: c.governorate || f.governorate,
          region: c.region || f.region,
        }));
        setCustomerLookupMsg(`🎉 تم العثور على العميل "${c.name}" وتم ملء بياناته تلقائياً.`);
        setTimeout(() => setCustomerLookupMsg(''), 6000);
      }
    } catch (e) {
      console.error("Error looking up customer", e);
    }
  };

  const openCreate = () => {
    setEditOrder(null);
    setOrderForm({
      customer_name: '',
      phones: [{ number: '', type: 'primary', is_whatsapp: true }],
      customer_address: '', governorate: '', region: '',
      items: [{ variant_id: '', qty: 1, unit_price: '' }],
      discount: 0, deposit: 0, shipping_cost: 0, notes: '', store_id: ''
    });
    setModalError('');
    setCustomerLookupMsg('');
    setShowModal(true);
  };

  const handleSubmit = async (e) => {
    e.preventDefault(); setSaving(true); setModalError(''); setCustomerLookupMsg('');
    try {
      if (!orderForm.store_id) {
        setModalError('يجب اختيار المتجر.');
        setSaving(false);
        return;
      }
      if (!orderForm.items?.length || orderForm.items.some(it => !it.variant_id)) {
        setModalError('يجب إضافة بند واحد على الأقل واختيار منتج له.');
        setSaving(false);
        return;
      }

      const payload = {
        store_id:         orderForm.store_id,
        customer_name:    orderForm.customer_name,
        customer_phone:   orderForm.phones[0]?.number || '',
        customer_phones:  orderForm.phones,
        customer_address: orderForm.customer_address || '',
        governorate:      orderForm.governorate || '',
        region:           orderForm.region || null,
        notes:            orderForm.notes || null,
        discount_amount:  Number(orderForm.discount || 0),
        deposit_amount:   Number(orderForm.deposit || 0),
        shipping_cost:    Number(orderForm.shipping_cost || 0),
        items: orderForm.items.map(it => ({
          variant_id: Number(it.variant_id),
          qty:        Number(it.qty) || 1,
          unit_price: it.unit_price === '' || it.unit_price == null ? null : Number(it.unit_price),
        })),
      };

      if (editOrder) await api.put(`/orders/${editOrder.id}`, payload);
      else await api.post('/orders', payload);
      setShowModal(false); toast.success(editOrder ? 'تم تعديل الطلب بنجاح' : 'تم إنشاء الطلب بنجاح'); fetchAll();
    } catch (err) {
      const msgs = err.response?.data?.errors;
      setModalError(msgs ? Object.values(msgs).flat().join(' | ') : (err.response?.data?.message || err.response?.data?.error || 'فشل الحفظ'));
    } finally { setSaving(false); }
  };

  const openEdit = (o) => {
    setEditOrder(o);
    const initialPhones = o.customer_phones && o.customer_phones.length > 0 
      ? o.customer_phones 
      : [{ number: o.customer_phone || '', type: 'primary', is_whatsapp: false }];
    
    setOrderForm({
      customer_name: o.customer_name, 
      phones: initialPhones.map(p => ({ ...p, is_whatsapp: !!p.is_whatsapp })),
      customer_address: o.customer_address || '',
      governorate: o.governorate || '', region: o.region || '',
      items: o.items?.map(i => ({ variant_id: i.variant_id || i.product_variant_id, qty: i.qty, unit_price: i.unit_price })) || [],
      discount: o.discount_amount || 0, 
      deposit: o.deposit_amount || 0, 
      shipping_cost: o.shipping_cost || 0,
      notes: o.notes && o.notes.length > 0 ? o.notes[0].body : '', 
      store_id: o.store_id || '',
    });
    setModalError('');
    setCustomerLookupMsg('');
    setShowModal(true);
  };

  const addItem = () => setOrderForm(f => ({ ...f, items: [...f.items, { variant_id: '', qty: 1, unit_price: '' }] }));
  const removeItem = (i) => setOrderForm(f => ({ ...f, items: f.items.filter((_, idx) => idx !== i) }));
  const updateItem = (i, k, v) => setOrderForm(f => ({ ...f, items: f.items.map((item, idx) => idx === i ? { ...item, [k]: v } : item) }));

  const hasMessageFilters = minMessages !== '' || maxMessages !== '' || msgDateFrom || msgDateTo;
  const hasHoldFilters = holdDateFrom || holdDateTo || followupDateFrom || followupDateTo;

  if (error) return <div className="glass-card" style={{ borderLeft: '6px solid var(--danger)' }}><p className="text-danger">{error}</p><button className="btn-magic" onClick={() => fetchAll()}>إعادة المحاولة</button></div>;

  return (
    <div style={ordersPageShell}>
      <PageNavbar
        title="إدارة الطلبات"
        subtitle={`${orders.length} طلب في النظام متاح حالياً`}
        breadcrumbs={['الطلبات', 'إدارة الطلبات']}
        actions={
          <div style={{ display: 'flex', gap: '12px' }}>
            <button className="btn-magic" onClick={openCreate} style={primaryActionBtn}><Plus size={18} /> إنشاء طلب جديد</button>
          </div>
        }
      />

      <OrderStatsPanel orders={orders} />

      <OrdersToolbar
        viewStyle={viewStyle}
        setViewStyle={setViewStyle}
        search={search}
        setSearch={setSearch}
        fetchAll={fetchAll}
        filterStatus={filterStatus}
        setFilterStatus={setFilterStatus}
        showMsgFilters={showMsgFilters}
        setShowMsgFilters={setShowMsgFilters}
        hasMessageFilters={hasMessageFilters}
        minMessages={minMessages}
        setMinMessages={setMinMessages}
        maxMessages={maxMessages}
        setMaxMessages={setMaxMessages}
        msgDateFrom={msgDateFrom}
        setMsgDateFrom={setMsgDateFrom}
        msgDateTo={msgDateTo}
        setMsgDateTo={setMsgDateTo}
        showHoldFilters={showHoldFilters}
        setShowHoldFilters={setShowHoldFilters}
        hasHoldFilters={hasHoldFilters}
        holdDateFrom={holdDateFrom}
        setHoldDateFrom={setHoldDateFrom}
        holdDateTo={holdDateTo}
        setHoldDateTo={setHoldDateTo}
        followupDateFrom={followupDateFrom}
        setFollowupDateFrom={setFollowupDateFrom}
        followupDateTo={followupDateTo}
        setFollowupDateTo={setFollowupDateTo}
      />

      {viewStyle === 'kanban' ? (
        <OrdersKanban
          loading={loading}
          displayedOrders={displayedOrders}
          navigate={navigate}
          filterStatus={filterStatus}
          search={search}
          openMsgModal={openMsgModal}
        />
      ) : (
        <OrdersTable
          loading={loading}
          displayedOrders={displayedOrders}
          groupedByMonth={groupedByMonth}
          nowMonthKey={nowMonthKey}
          openMonths={openMonths}
          toggleMonth={toggleMonth}
          todayStr={todayStr}
          filterStatus={filterStatus}
          navigate={navigate}
          openMsgModal={openMsgModal}
          openEdit={openEdit}
        />
      )}

      <OrderMessageModal
        msgModal={msgModal}
        setMsgModal={setMsgModal}
        msgLogs={msgLogs}
        msgLogsLoading={msgLogsLoading}
        undoMessage={undoMessage}
      />

      <OrderFormModal
        showModal={showModal}
        setShowModal={setShowModal}
        editOrder={editOrder}
        modalError={modalError}
        setModalError={setModalError}
        customerLookupMsg={customerLookupMsg}
        setCustomerLookupMsg={setCustomerLookupMsg}
        handleSubmit={handleSubmit}
        orderForm={orderForm}
        setOrderForm={setOrderForm}
        stores={stores}
        allVariants={allVariants}
        saving={saving}
        checkCustomerByPhone={checkCustomerByPhone}
        addItem={addItem}
        removeItem={removeItem}
        updateItem={updateItem}
      />
    </div>
  );
};

export default OrdersManager;
