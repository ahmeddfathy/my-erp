import React, { useCallback, useEffect, useMemo, useState } from 'react';
import { createPortal } from 'react-dom';
import api from '../../config/api';
import { dashboardRoleDisplayName } from '../../utils/dashboardRole';
import { useConfirm } from '../../components/ConfirmDialog';
import { useToast } from '../../components/ToastNotification';
import { useOrdersRealTime } from '../../hooks/useOrdersRealTime';
import { useOrderStatusPermissions } from '../../hooks/useOrderStatusPermissions';
import {
  AlertTriangle,
  Calendar,
  Check,
  ChevronDown,
  DollarSign,
  Edit3,
  MessageSquare,
  Package,
  Phone,
  Plus,
  RefreshCcw,
  ShoppingBag,
  Trash2,
  Truck,
  User,
  UserPlus,
  X,
} from 'lucide-react';

const STATUS_MAP = {
  new: { label: 'جديد', col: '#0ea5e9', bg: 'rgba(14,165,233,0.12)', icon: 'NEW' },
  confirmed: { label: 'مؤكد', col: '#10b981', bg: 'rgba(16,185,129,0.12)', icon: 'OK' },
  duplicate: { label: 'مكرر', col: '#64748b', bg: 'rgba(100,116,139,0.12)', icon: '2X' },
  cancelled_before_shipping: { label: 'ملغي قبل الشحن', col: '#f43f5e', bg: 'rgba(244,63,94,0.12)', icon: 'X' },
  postponed_by_customer: { label: 'مؤجل من العميل', col: '#f59e0b', bg: 'rgba(245,158,11,0.12)', icon: 'PAUSE' },
  on_hold: { label: 'قيد الانتظار', col: '#71717a', bg: 'rgba(113,113,122,0.12)', icon: 'WAIT' },
  reserved_confirmed: { label: 'محجوز مؤكد', col: '#8b5cf6', bg: 'rgba(139,92,246,0.12)', icon: 'PIN' },
  preparing: { label: 'قيد التجهيز', col: '#d97706', bg: 'rgba(217,119,6,0.12)', icon: 'BOX' },
  ready_for_shipping: { label: 'جاهز للشحن', col: '#06b6d4', bg: 'rgba(6,182,212,0.12)', icon: 'RDY' },
  shipment_created: { label: 'تم الإنشاء (شحن)', col: '#0891b2', bg: 'rgba(8,145,178,0.12)', icon: 'SHIP' },
  shipped: { label: 'تم التسليم لشركة الشحن', col: '#0277bd', bg: 'rgba(2,119,189,0.12)', icon: 'TRK' },
  out_for_delivery: { label: 'خارج للتوصيل', col: '#ea580c', bg: 'rgba(234,88,12,0.12)', icon: 'OUT' },
  delivered: { label: 'تم التسليم', col: '#10b981', bg: 'rgba(16,185,129,0.12)', icon: 'DONE' },
  exchange: { label: 'استبدال', col: '#0d9488', bg: 'rgba(13,148,136,0.12)', icon: 'EX' },
  exchanged: { label: 'تم الاستبدال', col: '#0f766e', bg: 'rgba(15,118,110,0.12)', icon: 'EX' },
  exchange_approved: { label: 'تم اعتماد الاستبدال', col: '#0d9488', bg: 'rgba(13,148,136,0.12)', icon: 'OK' },
  exchange_completed: { label: 'تم استلام الاستبدال', col: '#0f766e', bg: 'rgba(15,118,110,0.12)', icon: 'BOX' },
  refund: { label: 'استرجاع', col: '#e11d48', bg: 'rgba(225,29,72,0.12)', icon: 'REF' },
  refunded: { label: 'تم الاسترجاع', col: '#be123c', bg: 'rgba(190,18,60,0.12)', icon: 'REF' },
  returned: { label: 'مرتجع', col: '#e11d48', bg: 'rgba(225,29,72,0.12)', icon: 'RET' },
  not_delivered_return: { label: 'مرتجع - لم يستلم', col: '#e11d48', bg: 'rgba(225,29,72,0.12)', icon: 'RET' },
  return_approved: { label: 'تم اعتماد المرتجع', col: '#f97316', bg: 'rgba(249,115,22,0.12)', icon: 'OK' },
  return_completed: { label: 'تم استلام المرتجع', col: '#be123c', bg: 'rgba(190,18,60,0.12)', icon: 'BOX' },
};

const statusStyle = (status) => STATUS_MAP[status] || {
  label: status || 'حالة غير معروفة',
  col: '#64748b',
  bg: 'rgba(100,116,139,0.12)',
  icon: '...',
};

const lifecycleSteps = (order) => {
  const current = order?.current_status || 'new';
  const main = [
    'new',
    'confirmed',
    'preparing',
    'ready_for_shipping',
    'shipment_created',
    'shipped',
    'out_for_delivery',
    'delivered',
  ];
  const returnStatuses = ['not_delivered_return', 'returned', 'return_approved', 'return_completed'];
  const exchangeStatuses = ['exchange', 'exchanged', 'exchange_approved', 'exchange_completed'];
  const refundStatuses = ['refund', 'refunded'];
  const specialStatuses = new Set([
    'cancelled_before_shipping',
    'duplicate',
    'on_hold',
    'postponed_by_customer',
    'reserved_confirmed',
    ...returnStatuses,
    ...exchangeStatuses,
    ...refundStatuses,
  ]);

  const historySet = new Set(['new']);
  (order?.statusLogs || []).forEach((log) => {
    if (log.to_status) historySet.add(log.to_status);
  });
  historySet.add(current);

  const addUnique = (list, status) => {
    if (status && !list.includes(status)) list.push(status);
  };

  const latestMain = [...main].reverse().find((status) => historySet.has(status));
  const buildBranch = (entryPoint, branch) => {
    const steps = ['new'];
    addUnique(steps, historySet.has('delivered') ? 'delivered' : (latestMain && latestMain !== 'new' ? latestMain : entryPoint));
    const currentIndex = branch.indexOf(current);
    branch.forEach((status, index) => {
      if (status === current || historySet.has(status) || (currentIndex >= 0 && index <= currentIndex)) {
        addUnique(steps, status);
      }
    });
    return steps;
  };

  if (returnStatuses.includes(current)) {
    const start = historySet.has('not_delivered_return') || current === 'not_delivered_return' ? 'not_delivered_return' : 'returned';
    return buildBranch('shipped', [start, 'return_approved', 'return_completed']);
  }

  if (exchangeStatuses.includes(current)) {
    const start = historySet.has('exchange') || current === 'exchange' ? 'exchange' : 'exchanged';
    return buildBranch('delivered', [start, 'exchange_approved', 'exchange_completed']);
  }

  if (refundStatuses.includes(current)) {
    return buildBranch('delivered', refundStatuses);
  }

  if (specialStatuses.has(current)) {
    return ['new', current];
  }

  const currentIndex = main.indexOf(current);
  if (currentIndex < 0) return ['new', current];
  return main.filter((status, index) => historySet.has(status) || index <= currentIndex);
};

const money = (value) => `${Number(value || 0).toLocaleString('en-US')} EGP`;

const OrderDetailDrawer = ({ orderId, onClose, onRefresh }) => {
  const confirm = useConfirm();
  const toast = useToast();
  const [order, setOrder] = useState(null);
  const [loading, setLoading] = useState(true);
  const [allVariants, setAllVariants] = useState([]);
  const [users, setUsers] = useState([]);
  const [statusTransitions, setStatusTransitions] = useState({});

  const [activePanel, setActivePanel] = useState('');
  const [newStatus, setNewStatus] = useState('');
  const [assignUserId, setAssignUserId] = useState('');
  const [customerForm, setCustomerForm] = useState({});
  const [financialForm, setFinancialForm] = useState({});
  const [newItems, setNewItems] = useState([{ variant_id: '', qty: 1 }]);
  const [note, setNote] = useState('');
  const [busy, setBusy] = useState('');

  const [inlineShippingCost, setInlineShippingCost] = useState('');
  const [isAddingShippingInline, setIsAddingShippingInline] = useState(false);
  const [isSavingInlineShipping, setIsSavingInlineShipping] = useState(false);

  const { canConfirm, canChangeStatus, getAllowedStatuses } = useOrderStatusPermissions(order);
  const isClaimable = order && order.current_owner_id === null && ['new', 'postponed_by_customer'].includes(order.current_status);

  const refreshOrder = useCallback(async () => {
    if (!orderId) return;
    const res = await api.get(`/orders/${orderId}`);
    setOrder(res.data);
    setStatusTransitions(res.data.status_transitions || {});
  }, [orderId]);

  useEffect(() => {
    if (!orderId) return undefined;
    const originalOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';

    const load = async () => {
      setLoading(true);
      try {
        await refreshOrder();
        const [productsRes, usersRes] = await Promise.allSettled([
          api.get('/products'),
          api.get('/users-list'),
        ]);
        if (productsRes.status === 'fulfilled') {
          const products = productsRes.value.data.data || productsRes.value.data || [];
          setAllVariants(products.flatMap((product) => (
            (product.variants || []).map((variant) => ({ ...variant, productName: product.name }))
          )));
        }
        if (usersRes.status === 'fulfilled') {
          const allUsers = usersRes.value.data || [];
          setUsers(allUsers.filter((user) => (
            user.roles?.some((role) => role.name?.toLowerCase() === 'confirmation')
          )));
        }
      } catch {
        setOrder(null);
      } finally {
        setLoading(false);
      }
    };

    void load();
    return () => {
      document.body.style.overflow = originalOverflow;
    };
  }, [orderId, refreshOrder]);

  useEffect(() => {
    const onKeyDown = (event) => {
      if (event.key === 'Escape') onClose?.();
    };
    window.addEventListener('keydown', onKeyDown);
    return () => window.removeEventListener('keydown', onKeyDown);
  }, [onClose]);

  useOrdersRealTime({
    onStatusChange: (payload) => {
      if (String(payload.orderId) === String(orderId)) {
        toast.info(`تم تحديث حالة الطلب إلى: ${statusStyle(payload.newStatus).label}`);
        void refreshOrder();
        onRefresh?.();
      }
    },
  });

  const statusOptions = useMemo(
    () => getAllowedStatuses(order?.current_status, statusTransitions),
    [getAllowedStatuses, order?.current_status, statusTransitions],
  );

  const openPanel = (panel) => {
    if (!order) return;
    setActivePanel((current) => (current === panel ? '' : panel));
    if (panel === 'status') setNewStatus(order.current_status || '');
    if (panel === 'assign') setAssignUserId(order.current_owner_id || '');
    if (panel === 'customer') {
      setCustomerForm({
        customer_name: order.customer_name || '',
        customer_phone: order.customer_phone || '',
        customer_address: order.customer_address || '',
        governorate: order.governorate || '',
        region: order.region || '',
      });
    }
    if (panel === 'financial') {
      setFinancialForm({
        discount_amount: order.discount_amount || 0,
        deposit_amount: order.deposit_amount || 0,
        shipping_cost: order.shipping_cost || 0,
      });
    }
  };

  const saveStatus = async () => {
    if (!newStatus || newStatus === order?.current_status) return;
    setBusy('status');
    try {
      await api.put(`/orders/${orderId}/status`, { status: newStatus });
      await refreshOrder();
      setActivePanel('');
      onRefresh?.();
      toast.success('تم تغيير حالة الطلب');
    } catch (err) {
      toast.error(err.response?.data?.error || err.response?.data?.message || 'فشل تغيير حالة الطلب');
    } finally {
      setBusy('');
    }
  };

  const saveAssign = async () => {
    if (!assignUserId) return toast.error('اختر المسؤول أولا');
    setBusy('assign');
    try {
      await api.post(`/orders/${orderId}/assign`, { user_id: assignUserId });
      await refreshOrder();
      setActivePanel('');
      onRefresh?.();
      toast.success('تم تعيين المسؤول');
    } catch (err) {
      toast.error(err.response?.data?.message || 'فشل تعيين المسؤول');
    } finally {
      setBusy('');
    }
  };

  const claimOrder = async () => {
    const ok = await confirm({
      title: 'استلام الطلب',
      message: 'هل تريد استلام هذا الطلب والبدء في متابعته؟',
      type: 'info',
      confirmLabel: 'استلام',
    });
    if (!ok) return;
    setBusy('claim');
    try {
      await api.post(`/team-operations/claim/${orderId}`);
      await refreshOrder();
      onRefresh?.();
      toast.success('تم استلام الطلب');
    } catch (err) {
      toast.error(err.response?.data?.message || 'فشل استلام الطلب');
    } finally {
      setBusy('');
    }
  };

  const saveCustomer = async () => {
    setBusy('customer');
    try {
      await api.put(`/orders/${orderId}`, customerForm);
      await refreshOrder();
      setActivePanel('');
      toast.success('تم تحديث بيانات العميل');
    } catch (err) {
      toast.error(err.response?.data?.message || 'فشل حفظ بيانات العميل');
    } finally {
      setBusy('');
    }
  };

  const saveFinancials = async () => {
    setBusy('financial');
    try {
      await api.put(`/orders/${orderId}`, financialForm);
      await refreshOrder();
      setActivePanel('');
      toast.success('تم تحديث البيانات المالية');
    } catch (err) {
      toast.error(err.response?.data?.message || 'فشل حفظ البيانات المالية');
    } finally {
      setBusy('');
    }
  };

  const handleSaveInlineShipping = async () => {
    setIsSavingInlineShipping(true);
    try {
      await api.put(`/orders/${orderId}`, {
        discount_amount: order.discount_amount || 0,
        deposit_amount: order.deposit_amount || 0,
        shipping_cost: parseFloat(inlineShippingCost || 0),
      });
      await refreshOrder();
      setIsAddingShippingInline(false);
      onRefresh?.();
      toast.success('تم تحديث سعر الشحن بنجاح');
    } catch (err) {
      toast.error(err.response?.data?.message || 'فشل حفظ تكلفة الشحن');
    } finally {
      setIsSavingInlineShipping(false);
    }
  };

  const addItems = async (event) => {
    event.preventDefault();
    const items = newItems.filter((item) => item.variant_id);
    if (items.length === 0) return toast.error('اختر صنف واحد على الأقل');
    setBusy('items');
    try {
      const res = await api.post(`/orders/${orderId}/items`, { items });
      setOrder(res.data.order || res.data);
      setNewItems([{ variant_id: '', qty: 1 }]);
      setActivePanel('');
      toast.success('تم إضافة الأصناف');
    } catch (err) {
      toast.error(err.response?.data?.error || err.response?.data?.message || 'فشل إضافة الأصناف');
    } finally {
      setBusy('');
    }
  };

  const removeItem = async (itemId) => {
    const ok = await confirm({
      title: 'حذف الصنف',
      message: 'هل تريد حذف هذا الصنف من الطلب؟',
      type: 'danger',
      confirmLabel: 'حذف',
    });
    if (!ok) return;
    setBusy(`item-${itemId}`);
    try {
      await api.delete(`/orders/${orderId}/items/${itemId}`);
      await refreshOrder();
      toast.success('تم حذف الصنف');
    } catch {
      toast.error('فشل حذف الصنف');
    } finally {
      setBusy('');
    }
  };

  const addNote = async (event) => {
    event.preventDefault();
    if (!note.trim()) return;
    setBusy('note');
    try {
      await api.post(`/orders/${orderId}/notes`, { body: note.trim() });
      setNote('');
      await refreshOrder();
      toast.success('تم إضافة الملاحظة');
    } catch (err) {
      toast.error(err.response?.data?.message || 'فشل إضافة الملاحظة');
    } finally {
      setBusy('');
    }
  };

  const removeNote = async (noteId) => {
    const ok = await confirm({
      title: 'حذف الملاحظة',
      message: 'هل تريد حذف هذه الملاحظة؟',
      type: 'danger',
      confirmLabel: 'حذف',
    });
    if (!ok) return;
    setBusy(`note-${noteId}`);
    try {
      await api.delete(`/orders/${orderId}/notes/${noteId}`);
      await refreshOrder();
    } catch {
      toast.error('فشل حذف الملاحظة');
    } finally {
      setBusy('');
    }
  };

  const modal = (
    <div style={overlay} onMouseDown={onClose}>
      <div style={shell} onMouseDown={(event) => event.stopPropagation()} dir="rtl">
        <header style={header}>
          <button type="button" style={closeButton} onClick={onClose} aria-label="إغلاق">
            <X size={20} />
          </button>
          <div style={titleBlock}>
            <span style={headerIcon}>
              <ShoppingBag size={22} />
            </span>
            <div>
              <div style={eyebrow}>تفاصيل الطلب</div>
              <h2 style={title}>{order?.order_number ? `طلب رقم #${order.order_number}` : 'تحميل الطلب...'}</h2>
            </div>
          </div>
          {order && (
            <div style={headerActions}>
              <StatusPill status={order.current_status} />
              {/* {canAssign && (
                <ActionButton icon={<UserPlus size={15} />} label="تعيين مسؤول" onClick={() => openPanel('assign')} />
              )} */}
              {canChangeStatus && (
                <ActionButton icon={<RefreshCcw size={15} />} label="تغيير الحالة" onClick={() => openPanel('status')} />
              )}
              {canConfirm && isClaimable && (
                <ActionButton primary icon={<Check size={15} />} label={busy === 'claim' ? 'جاري الاستلام...' : 'استلام الطلب'} onClick={claimOrder} disabled={busy === 'claim'} />
              )}
            </div>
          )}
        </header>

        {order && activePanel && (
          <div style={panelBar}>
            {activePanel === 'status' && (
              <>
                <label style={panelLabel}>اختر الحالة الجديدة</label>
                <select style={panelSelect} value={newStatus} onChange={(event) => setNewStatus(event.target.value)}>
                  {statusOptions.map((key) => <option key={key} value={key}>{statusStyle(key).label}</option>)}
                </select>
                <PanelButtons busy={busy === 'status'} onCancel={() => setActivePanel('')} onSave={saveStatus} saveLabel="تأكيد الحالة" />
              </>
            )}
            {activePanel === 'assign' && (
              <>
                <label style={panelLabel}>اختر المسؤول</label>
                <select style={panelSelect} value={assignUserId} onChange={(event) => setAssignUserId(event.target.value)}>
                  <option value="">-- اختر المسؤول --</option>
                  {users.map((user) => (
                    <option key={user.id} value={user.id}>{user.name} ({dashboardRoleDisplayName(user) || 'بدون دور'})</option>
                  ))}
                </select>
                <PanelButtons busy={busy === 'assign'} onCancel={() => setActivePanel('')} onSave={saveAssign} saveLabel="تأكيد التعيين" />
              </>
            )}
          </div>
        )}

        <main style={body}>
          {loading ? (
            <LoadingState />
          ) : !order ? (
            <div style={emptyState}>فشل تحميل تفاصيل الطلب</div>
          ) : (
            <>
              <div style={grid}>
                <section style={card}>
                  <CardHeader icon={<User size={18} />} title="بيانات العميل" actionLabel="تعديل" onAction={() => openPanel('customer')} />
                  {activePanel === 'customer' ? (
                    <CustomerForm form={customerForm} setForm={setCustomerForm} busy={busy === 'customer'} onCancel={() => setActivePanel('')} onSave={saveCustomer} />
                  ) : (
                    <CustomerSummary order={order} />
                  )}
                </section>

                <section style={card}>
                  <CardHeader icon={<ShoppingBag size={18} />} title={`محتويات الطلب (${order.items?.length || 0})`} actionLabel="إضافة" onAction={() => openPanel('items')} />
                  {activePanel === 'items' && (
                    <ItemsForm
                      allVariants={allVariants}
                      newItems={newItems}
                      setNewItems={setNewItems}
                      busy={busy === 'items'}
                      onSubmit={addItems}
                      onCancel={() => setActivePanel('')}
                    />
                  )}
                  <ItemsList items={order.items || []} busy={busy} onRemove={removeItem} />
                </section>

                <section style={card}>
                  <CardHeader icon={<DollarSign size={18} />} title="الحالة المالية" actionLabel="تعديل" onAction={() => openPanel('financial')} />
                  {activePanel === 'financial' ? (
                    <FinancialForm form={financialForm} setForm={setFinancialForm} busy={busy === 'financial'} onCancel={() => setActivePanel('')} onSave={saveFinancials} />
                  ) : (
                    <>
                      <FinancialSummary order={order} />
                      {parseFloat(order.shipping_cost || 0) === 0 && (
                        <div style={{
                          marginTop: '12px',
                          padding: '12px 16px',
                          borderRadius: '12px',
                          backgroundColor: '#fffbeb',
                          border: '1px solid #fed7aa',
                          color: '#c2410c',
                          fontSize: '12px',
                          fontWeight: 700,
                          display: 'flex',
                          justifyContent: 'space-between',
                          alignItems: 'center',
                          gap: '8px'
                        }}>
                          {isAddingShippingInline ? (
                            <div style={{ display: 'flex', gap: '8px', alignItems: 'center', width: '100%' }} onClick={e => e.stopPropagation()}>
                              <span style={{ fontSize: '12px', fontWeight: 800, whiteSpace: 'nowrap' }}>سعر الشحن:</span>
                              <input
                                type="number"
                                min="0"
                                className="input-field"
                                placeholder="المبلغ..."
                                value={inlineShippingCost}
                                onChange={e => setInlineShippingCost(e.target.value)}
                                style={{ margin: 0, padding: '6px 10px', borderRadius: '8px', border: '1px solid #fed7aa', width: '90px', fontSize: '12px', fontWeight: 800 }}
                              />
                              <button
                                onClick={handleSaveInlineShipping}
                                disabled={isSavingInlineShipping}
                                style={{
                                  backgroundColor: '#10b981',
                                  color: '#fff',
                                  border: 'none',
                                  padding: '6px 12px',
                                  borderRadius: '8px',
                                  fontSize: '11px',
                                  fontWeight: 800,
                                  cursor: 'pointer',
                                  whiteSpace: 'nowrap'
                                }}
                              >
                                {isSavingInlineShipping ? 'جاري...' : 'حفظ'}
                              </button>
                              <button
                                onClick={() => setIsAddingShippingInline(false)}
                                disabled={isSavingInlineShipping}
                                style={{
                                  backgroundColor: '#94a3b8',
                                  color: '#fff',
                                  border: 'none',
                                  padding: '6px 12px',
                                  borderRadius: '8px',
                                  fontSize: '11px',
                                  fontWeight: 800,
                                  cursor: 'pointer',
                                  whiteSpace: 'nowrap'
                                }}
                              >
                                إلغاء
                              </button>
                            </div>
                          ) : (
                            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', width: '100%', gap: '8px' }}>
                              <span>⚠️ لم يتم تحديد سعر شحن لهذا الطلب. هل ترغب في إضافته؟</span>
                              <button 
                                onClick={() => {
                                  setInlineShippingCost('');
                                  setIsAddingShippingInline(true);
                                }}
                                style={{
                                  backgroundColor: '#ea580c',
                                  color: '#fff',
                                  border: 'none',
                                  padding: '6px 12px',
                                  borderRadius: '8px',
                                  fontSize: '11px',
                                  fontWeight: 800,
                                  cursor: 'pointer',
                                  transition: 'all 0.2s',
                                  whiteSpace: 'nowrap'
                                }}
                                onMouseEnter={e => e.currentTarget.style.backgroundColor = '#d97706'}
                                onMouseLeave={e => e.currentTarget.style.backgroundColor = '#ea580c'}
                              >
                                تحديد سعر الشحن
                              </button>
                            </div>
                          )}
                        </div>
                      )}
                    </>
                  )}
                </section>

                {/* <section style={card}>
                  <CardHeader icon={<Calendar size={18} />} title="سجل التغييرات" />
                  <StatusLog logs={order.statusLogs || []} />
                </section> */}

                <section style={{ ...card, gridColumn: 'span 2' }}>
                  <CardHeader icon={<MessageSquare size={18} />} title={`الملاحظات (${order.notes?.length || 0})`} />
                  <NotesList notes={order.notes || []} busy={busy} onRemove={removeNote} />
                  <form onSubmit={addNote} style={noteForm}>
                    <textarea
                      style={textarea}
                      rows={3}
                      placeholder="أضف ملاحظة..."
                      value={note}
                      onChange={(event) => setNote(event.target.value)}
                    />
                    <button type="submit" style={smallPrimaryButton} disabled={busy === 'note' || !note.trim()}>
                      {busy === 'note' ? 'جاري...' : 'إضافة'}
                    </button>
                  </form>
                </section>
              </div>
            </>
          )}
        </main>
      </div>
    </div>
  );

  return createPortal(modal, document.body);
};

const StatusPill = ({ status }) => {
  const meta = statusStyle(status);
  return (
    <span style={{ ...statusPill, color: meta.col, backgroundColor: meta.bg, borderColor: `${meta.col}33` }}>
      <span style={{ ...statusIcon, backgroundColor: '#fff', borderColor: `${meta.col}30` }}>{meta.icon}</span>
      {meta.label}
    </span>
  );
};

const ActionButton = ({ icon, label, onClick, primary = false, disabled = false }) => (
  <button type="button" style={primary ? primaryActionButton : actionButton} onClick={onClick} disabled={disabled}>
    {icon}
    <span>{label}</span>
  </button>
);

const PanelButtons = ({ busy, onCancel, onSave, saveLabel }) => (
  <div style={panelActions}>
    <button type="button" style={secondaryButton} onClick={onCancel} disabled={busy}>إلغاء</button>
    <button type="button" style={primaryButton} onClick={onSave} disabled={busy}>{busy ? 'جاري الحفظ...' : saveLabel}</button>
  </div>
);

const CardHeader = ({ icon, title, actionLabel, onAction }) => (
  <div style={cardHeader}>
    <h3 style={cardTitle}>{React.cloneElement(icon, { color: '#0ea5e9' })}{title}</h3>
    {actionLabel && (
      <button type="button" style={ghostButton} onClick={onAction}>
        {actionLabel === 'إضافة' ? <Plus size={14} /> : <Edit3 size={14} />}
        {actionLabel}
      </button>
    )}
  </div>
);

const ProgressRail = ({ order }) => {
  const steps = lifecycleSteps(order);
  const currentIndex = Math.max(0, steps.indexOf(order.current_status));
  return (
    <div style={progressWrap}>
      <div style={progressTrack} />
      {steps.map((step, index) => {
        const meta = statusStyle(step);
        const position = steps.length > 1 ? 100 - ((index / (steps.length - 1)) * 100) : 50;
        const isCurrent = step === order.current_status;
        const reached = index <= currentIndex;
        return (
          <React.Fragment key={step}>
            {index < steps.length - 1 && (
              <div
                style={{
                  ...progressSegment,
                  right: `${100 - position}%`,
                  width: `${100 / (steps.length - 1)}%`,
                  backgroundColor: index < currentIndex ? '#10b981' : '#e2e8f0',
                }}
              />
            )}
            <div
              style={{
                ...progressDot,
                left: `${position}%`,
                width: isCurrent ? 18 : 10,
                height: isCurrent ? 18 : 10,
                backgroundColor: isCurrent ? meta.col : (reached ? '#10b981' : '#cbd5e1'),
                boxShadow: isCurrent ? `0 0 0 4px #fff, 0 0 0 7px ${meta.col}30` : 'none',
              }}
            />
            <span
              style={{
                ...progressLabel,
                left: `${position}%`,
                color: isCurrent ? meta.col : (reached ? '#059669' : '#94a3b8'),
                fontWeight: isCurrent ? 900 : 800,
              }}
            >
              {meta.label}
            </span>
          </React.Fragment>
        );
      })}
    </div>
  );
};

const CustomerSummary = ({ order }) => {
  const phones = order.customer_phones?.length
    ? order.customer_phones
    : [{ number: order.customer_phone, type: 'primary', is_whatsapp: false }];

  return (
    <div style={stack}>
      {order.customer?.is_blacklisted && (
        <div style={warningBox}>
          <AlertTriangle size={18} />
          <div>
            <strong>هذا العميل محظور</strong>
            {order.customer.blacklist_reason && <p>{order.customer.blacklist_reason}</p>}
          </div>
        </div>
      )}
      <InfoLine label="اسم العميل" value={order.customer_name} />
      <InfoLine label="المحافظة" value={[order.governorate, order.region].filter(Boolean).join(' - ')} />
      <InfoLine label="العنوان" value={order.customer_address} />
      <div style={phoneGrid}>
        {phones.map((phone, index) => (
          <span key={`${phone.number}-${index}`} style={phoneChip}>
            <Phone size={14} />
            <strong>{phone.number || 'لا يوجد رقم'}</strong>
            <small>{phone.type || 'primary'}</small>
            {phone.is_whatsapp && <MessageSquare size={14} color="#10b981" />}
          </span>
        ))}
      </div>
    </div>
  );
};

const CustomerForm = ({ form, setForm, busy, onCancel, onSave }) => (
  <div style={formGrid}>
    {[
      ['customer_name', 'اسم العميل'],
      ['customer_phone', 'رقم الهاتف'],
      ['governorate', 'المحافظة'],
      ['region', 'المنطقة'],
    ].map(([key, label]) => (
      <label key={key} style={fieldLabel}>
        {label}
        <input style={input} value={form[key] || ''} onChange={(event) => setForm((prev) => ({ ...prev, [key]: event.target.value }))} />
      </label>
    ))}
    <label style={{ ...fieldLabel, gridColumn: '1 / -1' }}>
      العنوان الكامل
      <textarea style={textarea} rows={3} value={form.customer_address || ''} onChange={(event) => setForm((prev) => ({ ...prev, customer_address: event.target.value }))} />
    </label>
    <FormButtons busy={busy} onCancel={onCancel} onSave={onSave} saveLabel="حفظ بيانات العميل" />
  </div>
);

const FinancialSummary = ({ order }) => (
  <div style={financeGrid}>
    <Metric label="إجمالي الطلب" value={money(order.total_amount)} />
    <Metric label="الخصم" value={`-${money(order.discount_amount)}`} tone="#f43f5e" />
    <Metric label="المقدم" value={money(order.deposit_amount)} tone="#10b981" />
    <Metric label="سعر الشحن" value={money(order.shipping_cost)} tone="#0ea5e9" />
    <div style={remainingBox}>
      <span>المبلغ المتبقي للتحصيل</span>
      <strong>{money(order.remaining_amount)}</strong>
    </div>
  </div>
);

const FinancialForm = ({ form, setForm, busy, onCancel, onSave }) => (
  <div style={formGrid}>
    {[
      ['discount_amount', 'الخصم'],
      ['deposit_amount', 'الدفعة المقدمة'],
      ['shipping_cost', 'سعر الشحن'],
    ].map(([key, label]) => (
      <label key={key} style={fieldLabel}>
        {label}
        <input
          type="number"
          min="0"
          step="0.01"
          style={input}
          value={form[key] || 0}
          onChange={(event) => setForm((prev) => ({ ...prev, [key]: event.target.value }))}
        />
      </label>
    ))}
    <FormButtons busy={busy} onCancel={onCancel} onSave={onSave} saveLabel="حفظ البيانات المالية" />
  </div>
);

const ItemsForm = ({ allVariants, newItems, setNewItems, busy, onSubmit, onCancel }) => (
  <form onSubmit={onSubmit} style={itemsForm}>
    {newItems.map((item, index) => (
      <div key={`${index}-${item.variant_id || 'new'}`} style={itemFormRow}>
        <select
          style={input}
          required
          value={item.variant_id}
          onChange={(event) => setNewItems((prev) => prev.map((row, rowIndex) => (
            rowIndex === index ? { ...row, variant_id: event.target.value } : row
          )))}
        >
          <option value="">اختر المنتج</option>
          {allVariants.map((variant) => (
            <option key={variant.id} value={variant.id}>
              {variant.productName} - {variant.color?.name || 'بدون لون'} / {variant.size?.name || 'بدون مقاس'} ({variant.sku})
            </option>
          ))}
        </select>
        <input
          type="number"
          min="1"
          style={{ ...input, width: 88, textAlign: 'center' }}
          value={item.qty}
          onChange={(event) => setNewItems((prev) => prev.map((row, rowIndex) => (
            rowIndex === index ? { ...row, qty: Number(event.target.value) || 1 } : row
          )))}
        />
        {newItems.length > 1 && (
          <button type="button" style={iconDangerButton} onClick={() => setNewItems((prev) => prev.filter((_, rowIndex) => rowIndex !== index))}>
            <Trash2 size={15} />
          </button>
        )}
      </div>
    ))}
    <div style={formActions}>
      <button type="button" style={secondaryButton} onClick={() => setNewItems((prev) => [...prev, { variant_id: '', qty: 1 }])}>إضافة سطر</button>
      <button type="button" style={secondaryButton} onClick={onCancel} disabled={busy}>إلغاء</button>
      <button type="submit" style={primaryButton} disabled={busy}>{busy ? 'جاري...' : 'حفظ الأصناف'}</button>
    </div>
  </form>
);

const ItemsList = ({ items, busy, onRemove }) => (
  <div style={stack}>
    {items.length === 0 ? (
      <div style={mutedBox}>لا توجد أصناف في الطلب</div>
    ) : items.map((item) => (
      <div key={item.id} style={itemRow}>
        <span style={productIcon}><Package size={20} /></span>
        <div style={{ flex: 1 }}>
          <strong style={itemName}>{item.variant?.product?.name || 'صنف غير معروف'}</strong>
          <div style={itemMeta}>
            {[item.variant?.sku, item.variant?.color?.name, item.variant?.size?.name].filter(Boolean).map((part) => (
              <span key={part}>{part}</span>
            ))}
          </div>
        </div>
        <div style={itemTotal}>
          <small>{money(item.unit_price)} × {item.qty}</small>
          <strong>{money(Number(item.unit_price || 0) * Number(item.qty || 0))}</strong>
        </div>
        <button type="button" style={iconDangerButton} onClick={() => onRemove(item.id)} disabled={busy === `item-${item.id}`}>
          <Trash2 size={15} />
        </button>
      </div>
    ))}
  </div>
);

const StatusLog = ({ logs }) => (
  <div style={timeline}>
    {logs.length === 0 ? (
      <div style={mutedBox}>لا توجد تغييرات بعد</div>
    ) : logs.map((log) => (
      <div key={log.id} style={timelineItem}>
        <span style={{ ...timelineDot, backgroundColor: statusStyle(log.to_status).col }} />
        <div style={timelineBody}>
          <span style={timelineDate}>{new Date(log.created_at).toLocaleString('ar-EG')}</span>
          <strong>{statusStyle(log.from_status).label} <ChevronDown size={12} /> {statusStyle(log.to_status).label}</strong>
          {log.user?.name && <small>بواسطة: {log.user.name}</small>}
        </div>
      </div>
    ))}
  </div>
);

const NotesList = ({ notes, busy, onRemove }) => (
  <div style={notesList}>
    {notes.length === 0 ? (
      <div style={mutedBox}>لا توجد ملاحظات</div>
    ) : notes.map((note) => (
      <div key={note.id} style={noteCard}>
        <p>{note.body}</p>
        <div>
          <small>{note.author?.name || 'عضو'} - {new Date(note.created_at).toLocaleDateString('ar-EG')}</small>
          <button type="button" style={iconDangerButton} onClick={() => onRemove(note.id)} disabled={busy === `note-${note.id}`}>
            <Trash2 size={14} />
          </button>
        </div>
      </div>
    ))}
  </div>
);

const InfoLine = ({ label, value }) => (
  <div style={infoLine}>
    <span>{label}</span>
    <strong>{value || '-'}</strong>
  </div>
);

const Metric = ({ label, value, tone = '#0f172a' }) => (
  <div style={metricCard}>
    <span>{label}</span>
    <strong style={{ color: tone }}>{value}</strong>
  </div>
);

const FormButtons = ({ busy, onCancel, onSave, saveLabel }) => (
  <div style={formActions}>
    <button type="button" style={secondaryButton} onClick={onCancel} disabled={busy}>إلغاء</button>
    <button type="button" style={primaryButton} onClick={onSave} disabled={busy}>{busy ? 'جاري الحفظ...' : saveLabel}</button>
  </div>
);

const LoadingState = () => (
  <div style={stack}>
    {[...Array(5)].map((_, index) => <div key={index} style={skeleton} />)}
  </div>
);

const overlay = {
  position: 'fixed',
  inset: 0,
  zIndex: 10000,
  display: 'flex',
  alignItems: 'center',
  justifyContent: 'center',
  padding: '18px',
  backgroundColor: 'rgba(15, 23, 42, 0.26)',
  backdropFilter: 'blur(3px)',
  WebkitBackdropFilter: 'blur(3px)',
};

const shell = {
  width: 'min(1160px, calc(100vw - 32px))',
  maxHeight: 'calc(100vh - 32px)',
  overflow: 'hidden',
  display: 'flex',
  flexDirection: 'column',
  background: '#f8fafc',
  border: '1px solid rgba(226, 232, 240, 0.95)',
  borderRadius: 22,
  boxShadow: '0 30px 90px -30px rgba(15, 23, 42, 0.45)',
};

const header = {
  display: 'grid',
  gridTemplateColumns: '44px minmax(260px, 1fr) auto',
  alignItems: 'center',
  gap: 16,
  padding: '18px 22px',
  background: '#fff',
  borderBottom: '1px solid #e2e8f0',
};

const closeButton = {
  width: 40,
  height: 40,
  borderRadius: 12,
  border: '1px solid #dbe6f3',
  background: '#f8fafc',
  color: '#64748b',
  display: 'inline-flex',
  alignItems: 'center',
  justifyContent: 'center',
  cursor: 'pointer',
};

const titleBlock = { display: 'flex', alignItems: 'center', gap: 14, minWidth: 0 };
const headerIcon = {
  width: 46,
  height: 46,
  borderRadius: 14,
  color: '#0ea5e9',
  background: 'rgba(14,165,233,0.1)',
  border: '1px solid rgba(14,165,233,0.18)',
  display: 'inline-flex',
  alignItems: 'center',
  justifyContent: 'center',
  flexShrink: 0,
};
const eyebrow = { fontSize: 11, fontWeight: 900, color: '#94a3b8' };
const title = { margin: 0, fontSize: 24, color: '#0f172a', fontWeight: 950, letterSpacing: 0 };
const headerActions = { display: 'flex', alignItems: 'center', justifyContent: 'flex-end', gap: 10, flexWrap: 'wrap' };
const statusPill = {
  minHeight: 38,
  padding: '6px 10px',
  borderRadius: 12,
  border: '1px solid',
  display: 'inline-flex',
  alignItems: 'center',
  gap: 8,
  fontSize: 12,
  fontWeight: 900,
};
const statusIcon = {
  minWidth: 30,
  height: 26,
  borderRadius: 9,
  border: '1px solid',
  display: 'inline-flex',
  alignItems: 'center',
  justifyContent: 'center',
  fontSize: 9,
  fontWeight: 950,
};
const actionButton = {
  height: 38,
  padding: '0 12px',
  borderRadius: 12,
  border: '1px solid #bfdbfe',
  background: '#eff6ff',
  color: '#2563eb',
  display: 'inline-flex',
  alignItems: 'center',
  gap: 8,
  fontSize: 12,
  fontWeight: 900,
  cursor: 'pointer',
};
const primaryActionButton = { ...actionButton, background: '#0ea5e9', borderColor: '#0ea5e9', color: '#fff' };
const panelBar = {
  display: 'grid',
  gridTemplateColumns: '160px minmax(180px, 1fr) auto',
  alignItems: 'center',
  gap: 12,
  padding: '14px 22px',
  background: '#f0f9ff',
  borderBottom: '1px solid #dbeafe',
};
const panelLabel = { color: '#0f172a', fontSize: 13, fontWeight: 900 };
const panelSelect = {
  height: 42,
  borderRadius: 12,
  border: '1px solid #bfdbfe',
  background: '#fff',
  color: '#0f172a',
  fontWeight: 800,
  padding: '0 12px',
  outline: 'none',
};
const panelActions = { display: 'flex', gap: 10 };
const body = { overflowY: 'auto', padding: 18 };
const grid = {
  display: 'grid',
  gridTemplateColumns: 'minmax(260px, 0.9fr) minmax(340px, 1.2fr) minmax(260px, 0.9fr)',
  gap: 16,
};
const card = {
  background: '#fff',
  border: '1px solid #e2e8f0',
  borderRadius: 18,
  padding: 18,
  minWidth: 0,
};
const cardHeader = { display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: 12, marginBottom: 16 };
const cardTitle = { margin: 0, display: 'flex', alignItems: 'center', gap: 10, color: '#0f172a', fontSize: 16, fontWeight: 950 };
const ghostButton = {
  height: 34,
  padding: '0 11px',
  borderRadius: 11,
  border: '1px solid #dbeafe',
  background: '#f8fbff',
  color: '#2563eb',
  display: 'inline-flex',
  alignItems: 'center',
  gap: 6,
  fontSize: 12,
  fontWeight: 900,
  cursor: 'pointer',
};
const progressWrap = { position: 'relative', height: 68, margin: '10px auto 0', width: 'min(100%, 920px)' };
const progressTrack = { position: 'absolute', top: 17, left: 0, right: 0, height: 6, borderRadius: 999, background: '#e2e8f0' };
const progressSegment = { position: 'absolute', top: 17, height: 6, borderRadius: 999 };
const progressDot = { position: 'absolute', top: 11, transform: 'translateX(-50%)', borderRadius: '50%', zIndex: 2 };
const progressLabel = {
  position: 'absolute',
  top: 36,
  transform: 'translateX(-50%)',
  fontSize: 10,
  textAlign: 'center',
  maxWidth: 82,
  lineHeight: 1.3,
};
const stack = { display: 'flex', flexDirection: 'column', gap: 12 };
const warningBox = {
  display: 'flex',
  gap: 10,
  padding: 12,
  borderRadius: 12,
  color: '#b91c1c',
  background: '#fef2f2',
  border: '1px solid #fecaca',
};
const infoLine = {
  display: 'grid',
  gridTemplateColumns: '110px 1fr',
  gap: 12,
  alignItems: 'start',
  fontSize: 13,
  color: '#64748b',
};
const phoneGrid = { display: 'flex', gap: 8, flexWrap: 'wrap' };
const phoneChip = {
  display: 'inline-flex',
  alignItems: 'center',
  gap: 8,
  padding: '8px 10px',
  borderRadius: 12,
  background: '#f0f9ff',
  color: '#0369a1',
  border: '1px solid #dbeafe',
  fontSize: 12,
};
const financeGrid = { display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 12 };
const metricCard = { padding: 12, borderRadius: 14, border: '1px solid #e2e8f0', background: '#f8fafc', display: 'flex', flexDirection: 'column', gap: 6 };
const remainingBox = {
  gridColumn: '1 / -1',
  padding: 16,
  borderRadius: 16,
  background: '#fff7ed',
  border: '1px solid #fed7aa',
  color: '#c2410c',
  display: 'flex',
  justifyContent: 'space-between',
  alignItems: 'center',
  gap: 12,
  fontWeight: 900,
};
const formGrid = { display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 12 };
const fieldLabel = { display: 'flex', flexDirection: 'column', gap: 7, color: '#475569', fontSize: 12, fontWeight: 900 };
const input = {
  width: '100%',
  minHeight: 40,
  borderRadius: 12,
  border: '1px solid #dbe6f3',
  background: '#fff',
  color: '#0f172a',
  padding: '0 12px',
  outline: 'none',
  fontWeight: 800,
};
const textarea = {
  width: '100%',
  borderRadius: 12,
  border: '1px solid #dbe6f3',
  background: '#fff',
  color: '#0f172a',
  padding: 12,
  outline: 'none',
  resize: 'vertical',
  fontWeight: 700,
};
const formActions = { gridColumn: '1 / -1', display: 'flex', justifyContent: 'flex-end', gap: 10, flexWrap: 'wrap' };
const primaryButton = {
  minHeight: 40,
  padding: '0 16px',
  borderRadius: 12,
  border: '1px solid #0ea5e9',
  background: '#0ea5e9',
  color: '#fff',
  fontWeight: 900,
  cursor: 'pointer',
};
const secondaryButton = {
  minHeight: 40,
  padding: '0 16px',
  borderRadius: 12,
  border: '1px solid #bfdbfe',
  background: '#eff6ff',
  color: '#2563eb',
  fontWeight: 900,
  cursor: 'pointer',
};
const smallPrimaryButton = { ...primaryButton, width: 72, alignSelf: 'center' };
const itemsForm = { padding: 12, borderRadius: 14, background: '#f8fafc', border: '1px solid #e2e8f0', marginBottom: 12 };
const itemFormRow = { display: 'flex', gap: 8, alignItems: 'center', marginBottom: 8 };
const itemRow = { display: 'flex', alignItems: 'center', gap: 12, padding: 12, borderRadius: 14, border: '1px solid #e2e8f0', background: '#f8fafc' };
const productIcon = {
  width: 40,
  height: 40,
  borderRadius: 12,
  display: 'inline-flex',
  alignItems: 'center',
  justifyContent: 'center',
  color: '#0ea5e9',
  background: '#e0f2fe',
  flexShrink: 0,
};
const itemName = { display: 'block', color: '#0f172a', fontSize: 13 };
const itemMeta = { display: 'flex', flexWrap: 'wrap', gap: 6, marginTop: 6, color: '#64748b', fontSize: 11 };
const itemTotal = { display: 'flex', flexDirection: 'column', alignItems: 'flex-end', color: '#0ea5e9', fontSize: 11, fontWeight: 900 };
const iconDangerButton = {
  width: 34,
  height: 34,
  borderRadius: 10,
  border: '1px solid #fecaca',
  background: '#fff1f2',
  color: '#e11d48',
  display: 'inline-flex',
  alignItems: 'center',
  justifyContent: 'center',
  cursor: 'pointer',
  flexShrink: 0,
};
const timeline = { display: 'flex', flexDirection: 'column', gap: 12 };
const timelineItem = { position: 'relative', display: 'flex', gap: 10 };
const timelineDot = { width: 10, height: 10, borderRadius: '50%', marginTop: 8, flexShrink: 0 };
const timelineBody = { display: 'flex', flexDirection: 'column', gap: 4, color: '#334155', fontSize: 12 };
const timelineDate = { color: '#94a3b8', fontSize: 11, fontWeight: 800 };
const notesList = { display: 'grid', gridTemplateColumns: '1fr 1fr', gap: 10, marginBottom: 12 };
const noteCard = { padding: 12, borderRadius: 14, border: '1px solid #e2e8f0', background: '#f8fafc', color: '#0f172a' };
const noteForm = { display: 'grid', gridTemplateColumns: '1fr 76px', gap: 10, alignItems: 'stretch' };
const mutedBox = { padding: 14, borderRadius: 14, border: '1px dashed #cbd5e1', color: '#94a3b8', textAlign: 'center', fontWeight: 800 };
const emptyState = { padding: 40, color: '#e11d48', textAlign: 'center', fontWeight: 900 };
const skeleton = { height: 62, borderRadius: 14, background: '#e2e8f0' };

export default OrderDetailDrawer;
