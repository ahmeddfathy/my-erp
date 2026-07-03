import React, { useState, useEffect, useCallback } from 'react';
import { createPortal } from 'react-dom';
import { useParams, useNavigate } from 'react-router-dom';
import api from '../../config/api';
import { useConfirm } from '../../components/ConfirmDialog';
import { useOrdersRealTime } from '../../hooks/useOrdersRealTime';
import { useToast } from '../../components/ToastNotification';
import { useAuth } from '../01-foundation/app-shell-auth/AuthContext';
import { useOrderStatusPermissions } from '../../hooks/useOrderStatusPermissions';
import { ArrowRight, RefreshCcw, RotateCcw, ArrowLeftRight } from 'lucide-react';

// Subcomponents and layout components
import StatusChangeModal from './components/StatusChangeModal';
import AssignModal from './components/AssignModal';
import ReturnExchangeModal from './components/ReturnExchangeModal';
import CustomerInfoSection from './components/CustomerInfoSection';
import OrderItemsSection from './components/OrderItemsSection';
import FinancialSection from './components/FinancialSection';
import NotesSection from './components/NotesSection';
import PreviousOrdersSection from './components/PreviousOrdersSection';

// Constants and styles
import {
  STATUS_MAP,
  ORDER_STATUS_CHOICES,
  statusStyle,
  statusHeaderIcon,
  pageWrap,
  detailShell,
  orderNumberCard,
  orderNumberTitle,
  orderNumberSubtitle,
  currentStatusPill,
  actionIconBox,
  orderDetailBody,
  orderColumns,
  orderColumn,
  REASON_CATEGORIES,
} from './orderDetailConstants';

const OrderDetailPage = () => {
  const { id } = useParams();
  const navigate = useNavigate();
  const { hasPermission } = useAuth();
  const orderId = id;
  const [order, setOrder]   = useState(null);
  const [loading, setLoading] = useState(true);
  const confirm = useConfirm();
  const toast = useToast();
  const [note, setNote]     = useState('');
  const [savingNote, setSavingNote] = useState(false);
  const [noteError, setNoteError] = useState('');
  const [noteSuccess, setNoteSuccess] = useState('');

  const [showAddItems, setShowAddItems]     = useState(false);
  const [allVariants, setAllVariants]       = useState([]);
  const [newItems, setNewItems]             = useState([{ variant_id: '', qty: 1 }]);
  const [savingItems, setSavingItems]       = useState(false);
  const [addItemsError, setAddItemsError] = useState('');

  const [showStatusChange, setShowStatusChange] = useState(false);
  const [newStatus, setNewStatus] = useState('');
  const [changingStatus, setChangingStatus] = useState(false);
  const [followUpDate, setFollowUpDate] = useState('');
  const [followUpNote, setFollowUpNote] = useState('');

  const [showEditCustomer, setShowEditCustomer] = useState(false);
  const [customerForm, setCustomerForm] = useState({});
  const [savingCustomer, setSavingCustomer] = useState(false);

  const [showEditFinancials, setShowEditFinancials] = useState(false);
  const [financialForm, setFinancialForm] = useState({});
  const [savingFinancials, setSavingFinancials] = useState(false);

  const [inlineShippingCost, setInlineShippingCost] = useState('');
  const [isAddingShippingInline, setIsAddingShippingInline] = useState(false);
  const [isSavingInlineShipping, setIsSavingInlineShipping] = useState(false);

  const [showAssign, setShowAssign] = useState(false);
  const [users, setUsers] = useState([]);
  const [assignUserId, setAssignUserId] = useState('');
  const [assigning, setAssigning] = useState(false);

  const { canAssign: _canAssign, canChangeStatus } = useOrderStatusPermissions(order);
  const showFloatingStatusButton = false;

  // Returns & Exchanges for this order
  const [_orderReturns, _setOrderReturns] = useState([]);
  const [_orderExchanges, _setOrderExchanges] = useState([]);
  const [_returnsLoading, _setReturnsLoading] = useState(false);

  // Return/Exchange Modal State
  const [showReturnModal, setShowReturnModal] = useState(false);
  const [returnModalType, setReturnModalType] = useState('return'); // 'return' or 'exchange'
  const [returnForm, setReturnForm] = useState({ order_id: '', type: 'not_delivered', reason: '', reason_category: '', custom_reason: '', items: [], returned_to_stock: true, actual_shipping_cost: '', shipping_fee_bearer: 'store' });
  const [exchangeForm, setExchangeForm] = useState({ order_id: '', reason: '', reason_category: '', custom_reason: '', notes: '', returned_items: [], replacement_items: [], actual_shipping_cost: '', shipping_fee_bearer: 'customer' });
  const [returnSaving, setReturnSaving] = useState(false);
  const [returnError, setReturnError] = useState('');
  const [returnAllVariants, setReturnAllVariants] = useState([]);

  const loadReturns = useCallback(async () => {
    if (!orderId) return;
    _setReturnsLoading(true);
    try {
      const [ret, exc] = await Promise.allSettled([
        api.get(`/returns?order_id=${orderId}`),
        api.get(`/exchanges?order_id=${orderId}`),
      ]);
      if (ret.status === 'fulfilled') _setOrderReturns(ret.value.data?.data ?? ret.value.data ?? []);
      if (exc.status === 'fulfilled') _setOrderExchanges(exc.value.data?.data ?? exc.value.data ?? []);
    } finally { _setReturnsLoading(false); }
  }, [orderId]);

  useEffect(() => {
    if (!orderId) return;
    
    const fetchOrder = async () => {
      setLoading(true);
      try {
        const res = await api.get(`/orders/${orderId}`);
        setOrder(res.data);
      } catch { /* silent */ } 
      finally { setLoading(false); }
    };
    const loadVariants = async () => {
      try {
        const res = await api.get('/products');
        const products = res.data.data || res.data;
        setAllVariants(products.flatMap(p => (p.variants || []).map(v => ({ ...v, productName: p.name }))));
      } catch { /* silent */ }
    };
    const loadUsers = async () => {
      try {
        const res = await api.get('/users-list');
        const allUsers = res.data || [];
        setUsers(allUsers.filter((u) => u.roles?.some((r) => r.name?.toLowerCase() === 'confirmation')));
      } catch { /* silent */ }
    };
    fetchOrder();
    loadVariants();
    loadUsers();
    loadReturns();
  }, [orderId, loadReturns]);

  const refreshOrder = async () => {
    try {
      const res = await api.get(`/orders/${orderId}`);
      setOrder(res.data);
    } catch { /* silent */ }
  };

  // ✅ Real-Time: لو حد ثاني غيّر حالة الأوردر ده الصفحة تتحدث تلقائياً
  useOrdersRealTime({
    onStatusChange: (payload) => {
      if (String(payload.orderId) === String(orderId)) {
        toast.info(`🔄 تم تحديث حالة الطلب إلى: ${STATUS_MAP[payload.newStatus]?.label || payload.newStatus}`);
        void refreshOrder();
      }
    },
  });

  const handleAddNote = async (e) => {
    e.preventDefault();
    if (!note.trim()) return;
    setSavingNote(true); setNoteError(''); setNoteSuccess('');
    try {
      await api.post(`/orders/${orderId}/notes`, { body: note });
      setNote('');
      setNoteSuccess('تم إضافة الملاحظة بنجاح!');
      await refreshOrder();
    } catch (err) {
      setNoteError(err.response?.data?.message || 'فشل إضافة الملاحظة');
    } finally { setSavingNote(false); }
  };

  const handleAddItems = async (e) => {
    e.preventDefault();
    setSavingItems(true); setAddItemsError('');
    try {
      const validItems = newItems.filter(i => i.variant_id);
      if (validItems.length === 0) { setAddItemsError('يرجى اختيار صنف واحد على الأقل'); setSavingItems(false); return; }
      const res = await api.post(`/orders/${orderId}/items`, { items: validItems });
      setOrder(res.data.order || res.data);
      setNewItems([{ variant_id: '', qty: 1 }]);
      setShowAddItems(false);
    } catch (err) {
      setAddItemsError(err.response?.data?.error || err.response?.data?.message || 'فشل إضافة الأصناف');
    } finally { setSavingItems(false); }
  };

  const handleRemoveItem = async (itemId) => {
    const ok = await confirm({ title: 'حذف صنف', message: 'هل أنت متأكد من رغبتك في حذف هذا الصنف من الطلب؟', type: 'danger' });
    if (!ok) return;
    try {
      await api.delete(`/orders/${orderId}/items/${itemId}`);
      await refreshOrder();
    } catch (err) {
      alert(err.response?.data?.message || 'فشل حذف الصنف');
    }
  };

  const handleDeleteNote = async (noteId) => {
    const ok = await confirm({ title: 'حذف الملاحظة', message: 'هل أنت متأكد من رغبتك في حذف هذه الملاحظة؟ لا يمكن التراجع عن هذا الإجراء.', type: 'danger' });
    if (!ok) return;
    try {
      await api.delete(`/orders/${orderId}/notes/${noteId}`);
      setOrder(o => ({ ...o, notes: o.notes.filter(n => n.id !== noteId) }));
    } catch { /* silent */ }
  };

  const handleStatusChange = async () => {
    if (!newStatus) return;
    // If on_hold or postponed_by_customer, use follow-up endpoint
    if ((newStatus === 'on_hold' || newStatus === 'postponed_by_customer') && followUpDate) {
      setChangingStatus(true);
      try {
        await api.post(`/team-operations/set-follow-up/${orderId}`, {
          follow_up_at: followUpDate,
          note: followUpNote || null,
          status: newStatus,
        });
        await refreshOrder();
        setShowStatusChange(false);
        setFollowUpDate('');
        setFollowUpNote('');
      } catch (err) {
        alert(err.response?.data?.error || err.response?.data?.message || 'فشل تغيير حالة الطلب');
      } finally { setChangingStatus(false); }
      return;
    }
    setChangingStatus(true);
    try {
      await api.put(`/orders/${orderId}/status`, { status: newStatus });
      await refreshOrder();
      setShowStatusChange(false);
    } catch (err) {
      alert(err.response?.data?.error || err.response?.data?.message || 'فشل تغيير حالة الطلب');
    } finally { setChangingStatus(false); }
  };

  const openEditCustomer = () => {
    setCustomerForm({
      customer_name: order.customer_name || '',
      customer_phone: order.customer_phone || '',
      customer_address: order.customer_address || '',
      governorate: order.governorate || '',
      region: order.region || '',
    });
    setShowEditCustomer(true);
  };

  const handleSaveCustomer = async () => {
    setSavingCustomer(true);
    try {
      await api.put(`/orders/${orderId}`, customerForm);
      await refreshOrder();
      setShowEditCustomer(false);
    } catch (err) {
      alert(err.response?.data?.message || 'فشل حفظ بيانات العميل');
    } finally { setSavingCustomer(false); }
  };

  const openEditFinancials = () => {
    setFinancialForm({
      discount_amount: order.discount_amount || 0,
      deposit_amount: order.deposit_amount || 0,
      shipping_cost: order.shipping_cost || 0,
    });
    setShowEditFinancials(true);
  };

  const handleSaveFinancials = async () => {
    setSavingFinancials(true);
    try {
      await api.put(`/orders/${orderId}`, financialForm);
      await refreshOrder();
      setShowEditFinancials(false);
    } catch (err) {
      alert(err.response?.data?.message || 'فشل حفظ البيانات المالية');
    } finally { setSavingFinancials(false); }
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
    } catch (err) {
      alert(err.response?.data?.message || 'فشل حفظ تكلفة الشحن');
    } finally {
      setIsSavingInlineShipping(false);
    }
  };

  const handleAssign = async () => {
    if (!assignUserId) return;
    setAssigning(true);
    try {
      await api.post(`/orders/${id}/assign`, { user_id: assignUserId });
      await refreshOrder();
      setShowAssign(false);
    } catch (err) {
      alert(err.response?.data?.message || 'فشل تعيين المسؤول');
    } finally { setAssigning(false); }
  };

  const openReturnModal = (type) => {
    setReturnModalType(type);
    setReturnError('');
    if (type === 'return') {
      setReturnForm({ order_id: order.id, type: 'full', reason: '', reason_category: '', custom_reason: '', items: (order.items || []).map(item => ({ variant_id: item.variant_id || item.product_variant_id, qty: item.qty, unit_price: item.unit_price, condition: 'good' })), returned_to_stock: true, actual_shipping_cost: '', shipping_fee_bearer: 'store' });
    } else {
      setExchangeForm({ order_id: order.id, reason: '', reason_category: '', custom_reason: '', notes: '', returned_items: [], replacement_items: [], actual_shipping_cost: '', shipping_fee_bearer: 'customer' });
      // Load variants for replacement selection
      api.get('/products').then(res => {
        const products = res.data?.data ?? res.data ?? [];
        setReturnAllVariants(products.flatMap(p => (p.variants || []).map(v => ({ ...v, productName: p.name }))));
      }).catch(() => {});
    }
    setShowReturnModal(true);
  };

  const handleReturnSubmit = async (e) => {
    e.preventDefault();
    setReturnSaving(true);
    setReturnError('');
    try {
      if (returnModalType === 'return') {
        const shippingFeeValue = returnForm.actual_shipping_cost ? parseFloat(returnForm.actual_shipping_cost) : 0;
        const payload = {
          ...returnForm,
          shipping_fee: shippingFeeValue,
          actual_shipping_cost: shippingFeeValue,
          shipping_fee_bearer: returnForm.shipping_fee_bearer || 'store',
          reason: returnForm.reason_category === 'other' ? returnForm.custom_reason : (REASON_CATEGORIES.find(c => c.value === returnForm.reason_category)?.label || returnForm.reason_category),
          items: returnForm.items.map(item => ({
            ...item,
            returned_to_stock: returnForm.type === 'not_delivered' ? true : (item.returned_to_stock ?? (item.condition || 'good') === 'good'),
          })),
        };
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
          replacement_items: exchangeForm.replacement_items.map(item => ({ variant_id: item.variant_id, qty: item.qty })),
        };
        await api.post('/exchanges', payload);
      }
      setShowReturnModal(false);
      toast.success(returnModalType === 'return' ? 'تم تسجيل الطلب بنجاح' : 'تم تسجيل الاستبدال بنجاح');
      await Promise.all([refreshOrder(), loadReturns()]);
    } catch (err) {
      setReturnError(err.response?.data?.message || err.response?.data?.error || 'فشل الحفظ');
    } finally { setReturnSaving(false); }
  };

  const exchangeSummary = (() => {
    if (returnModalType !== 'exchange') return null;

    const returnedTotal = exchangeForm.returned_items.reduce((sum, ri) => {
      const orderItem = order?.items?.find(item => {
        const vid = item.variant_id || item.product_variant_id;
        return String(vid) === String(ri.variant_id);
      });
      const price = orderItem ? Number(orderItem.unit_price || 0) : 0;
      return sum + (price * ri.qty);
    }, 0);

    const replacementTotal = exchangeForm.replacement_items.reduce((sum, ri) => {
      const variant = returnAllVariants?.find(v => String(v.id) === String(ri.variant_id));
      const price = variant ? Number(variant.selling_price || variant.price || 0) : 0;
      return sum + (price * ri.qty);
    }, 0);

    const diff = replacementTotal - returnedTotal;
    const shipping = Number(exchangeForm.actual_shipping_cost || 0);
    const finalBalance = diff + shipping;

    return {
      returnedTotal,
      replacementTotal,
      diff,
      shipping,
      finalBalance
    };
  })();

  const returnSummary = (() => {
    if (returnModalType !== 'return') return null;

    const returnedTotal = returnForm.items.reduce((sum, ri) => {
      const orderItem = order?.items?.find(item => {
        const vid = item.variant_id || item.product_variant_id;
        return String(vid) === String(ri.variant_id);
      });
      const price = orderItem ? Number(orderItem.unit_price || 0) : 0;
      return sum + (price * ri.qty);
    }, 0);

    const shipping = Number(returnForm.actual_shipping_cost || 0);
    const isCustomerBearer = returnForm.shipping_fee_bearer === 'customer';
    const shippingDeduction = isCustomerBearer ? shipping : 0;
    const netRefund = returnForm.type === 'not_delivered' ? 0 : Math.max(0, returnedTotal - shippingDeduction);

    return {
      returnedTotal,
      shipping: shippingDeduction,
      actualShippingCost: shipping,
      netRefund
    };
  })();

  const statusOptions = ORDER_STATUS_CHOICES;

  return (
    <>
      <style>{`
        .header-action-btn {
          padding: 6px 14px 6px 16px;
          border-radius: 14px;
          font-size: 13px;
          font-weight: 800;
          display: inline-flex;
          align-items: center;
          justify-content: center;
          gap: 8px;
          min-height: 42px;
          white-space: nowrap;
          background: #ffffff;
          border: 1px solid #e2e8f0;
          box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
          cursor: pointer;
          transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
          color: #334155;
        }

        .header-action-btn:hover {
          transform: translateY(-2px);
          box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
          background: #f8fafc;
        }

        .header-action-btn:active {
          transform: translateY(0);
        }

        .btn-status-change {
          border-color: rgba(14, 165, 233, 0.2);
        }
        .btn-status-change:hover {
          background: rgba(14, 165, 233, 0.04);
          border-color: rgba(14, 165, 233, 0.5);
          color: #0ea5e9;
        }

        .btn-exchange {
          border-color: rgba(15, 118, 110, 0.2);
        }
        .btn-exchange:hover {
          background: rgba(15, 118, 110, 0.04);
          border-color: rgba(15, 118, 110, 0.5);
          color: #0f766e;
        }

        .btn-refund {
          border-color: rgba(190, 18, 60, 0.2);
        }
        .btn-refund:hover {
          background: rgba(190, 18, 60, 0.04);
          border-color: rgba(190, 18, 60, 0.5);
          color: #be123c;
        }
      `}</style>
      
      {/* Status Change Modal */}
      {showStatusChange && createPortal(
        <StatusChangeModal
          showStatusChange={showStatusChange}
          setShowStatusChange={setShowStatusChange}
          newStatus={newStatus}
          setNewStatus={setNewStatus}
          followUpDate={followUpDate}
          setFollowUpDate={setFollowUpDate}
          followUpNote={followUpNote}
          setFollowUpNote={setFollowUpNote}
          changingStatus={changingStatus}
          handleStatusChange={handleStatusChange}
          statusOptions={statusOptions}
        />,
        document.body
      )}

      {/* Assign Modal */}
      {showAssign && createPortal(
        <AssignModal
          showAssign={showAssign}
          setShowAssign={setShowAssign}
          assignUserId={assignUserId}
          setAssignUserId={setAssignUserId}
          users={users}
          assigning={assigning}
          handleAssign={handleAssign}
        />,
        document.body
      )}

      {/* Return/Exchange Modal */}
      {showReturnModal && createPortal(
        <ReturnExchangeModal
          showReturnModal={showReturnModal}
          setShowReturnModal={setShowReturnModal}
          returnModalType={returnModalType}
          returnError={returnError}
          returnSaving={returnSaving}
          returnForm={returnForm}
          setReturnForm={setReturnForm}
          exchangeForm={exchangeForm}
          setExchangeForm={setExchangeForm}
          returnAllVariants={returnAllVariants}
          order={order}
          handleReturnSubmit={handleReturnSubmit}
          exchangeSummary={exchangeSummary}
          returnSummary={returnSummary}
        />,
        document.body
      )}

      <div style={pageWrap}>
        <div style={detailShell}>

          {/* Order Number Header */}
          {!loading && order && (
            <div style={orderNumberCard}>
              <div style={{ flex: 1 }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '12px', marginBottom: '2px' }}>
                  <button
                    onClick={() => navigate('/orders')}
                    style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#94a3b8', padding: '4px', borderRadius: '8px', display: 'flex', alignItems: 'center', justifyContent: 'center' }}
                  >
                    <ArrowRight size={22} />
                  </button>
                  <h2 style={{ ...orderNumberTitle, fontSize: '16px', display: 'inline-flex', alignItems: 'center', gap: '6px', flexWrap: 'nowrap' }}>
                    <span>طلب رقم</span>
                    <span style={{ color: '#0ea5e9', fontFamily: 'monospace', direction: 'ltr', display: 'inline-block' }}>
                      #{order.order_number || id}
                    </span>
                  </h2>
                  <div style={{ ...currentStatusPill(statusStyle(order.current_status).col), minHeight: 'auto', padding: '4px 10px', borderRadius: '10px' }}>
                    <span style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                      <span style={{ display: 'inline-flex', alignItems: 'center', justifyContent: 'center', width: '22px', height: '22px', borderRadius: '6px', background: `${statusStyle(order.current_status).col}16`, border: `1px solid ${statusStyle(order.current_status).col}30` }}>
                        {statusHeaderIcon(order.current_status, statusStyle(order.current_status).col)}
                      </span>
                      <span style={{ fontSize: '12px', fontWeight: 950, color: statusStyle(order.current_status).col }}>
                        {statusStyle(order.current_status).label}
                      </span>
                    </span>
                  </div>
                </div>
                <p style={{ ...orderNumberSubtitle, marginRight: '40px', fontSize: '12px' }}>تفاصيل الطلب الكاملة والأداء المالي</p>
              </div>
              
              <div style={{ display: 'flex', gap: '8px', alignItems: 'center', flexWrap: 'wrap' }}>
                {canChangeStatus && (
                  <button
                    onClick={() => { setNewStatus(order.current_status); setShowStatusChange(true); }}
                    className="header-action-btn btn-status-change"
                  >
                    <span style={actionIconBox('#0ea5e9')}><RefreshCcw size={14} /></span>
                    <span>تغيير الحالة</span>
                  </button>
                )}

                {(hasPermission('returns.view') || hasPermission('returns.manage')) && order.current_status === 'delivered' && (
                  <>
                    <button
                      onClick={() => openReturnModal('exchange')}
                      className="header-action-btn btn-exchange"
                    >
                      <span style={actionIconBox('#0f766e')}><ArrowLeftRight size={14} /></span>
                      <span>طلب استبدال</span>
                    </button>
                    <button
                      onClick={() => openReturnModal('return')}
                      className="header-action-btn btn-refund"
                    >
                      <span style={actionIconBox('#be123c')}><RotateCcw size={14} /></span>
                      <span>طلب استرجاع</span>
                    </button>
                  </>
                )}
              </div>
            </div>
          )}

          {/* Page Body */}
          <div style={orderDetailBody}>
            {loading ? (
              <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
                {[...Array(5)].map((_, i) => <div key={i} className="skeleton" style={{ height: '70px', borderRadius: '14px' }} />)}
              </div>
            ) : !order ? (
              <div style={{ textAlign: 'center', padding: '40px' }}><p className="text-danger">فشل تحميل تفاصيل الطلب</p></div>
            ) : (
              <>
                <div style={orderColumns}>
                  <div style={orderColumn}>
                    {/* Customer Info Section */}
                    <CustomerInfoSection
                      order={order}
                      showEditCustomer={showEditCustomer}
                      setShowEditCustomer={setShowEditCustomer}
                      customerForm={customerForm}
                      setCustomerForm={setCustomerForm}
                      savingCustomer={savingCustomer}
                      handleSaveCustomer={handleSaveCustomer}
                      openEditCustomer={openEditCustomer}
                    />
                  </div>
                  
                  <div style={orderColumn}>
                    {/* Order Items Section */}
                    <OrderItemsSection
                      order={order}
                      showAddItems={showAddItems}
                      setShowAddItems={setShowAddItems}
                      newItems={newItems}
                      setNewItems={setNewItems}
                      allVariants={allVariants}
                      addItemsError={addItemsError}
                      savingItems={savingItems}
                      handleAddItems={handleAddItems}
                      handleRemoveItem={handleRemoveItem}
                    />
                  </div>

                  <div style={orderColumn}>
                    {/* Financial Section */}
                    <FinancialSection
                      order={order}
                      showEditFinancials={showEditFinancials}
                      setShowEditFinancials={setShowEditFinancials}
                      financialForm={financialForm}
                      setFinancialForm={setFinancialForm}
                      savingFinancials={savingFinancials}
                      handleSaveFinancials={handleSaveFinancials}
                      openEditFinancials={openEditFinancials}
                      isAddingShippingInline={isAddingShippingInline}
                      setIsAddingShippingInline={setIsAddingShippingInline}
                      inlineShippingCost={inlineShippingCost}
                      setInlineShippingCost={setInlineShippingCost}
                      isSavingInlineShipping={isSavingInlineShipping}
                      handleSaveInlineShipping={handleSaveInlineShipping}
                    />

                    {/* Notes Section */}
                    <NotesSection
                      order={order}
                      note={note}
                      setNote={setNote}
                      savingNote={savingNote}
                      noteError={noteError}
                      noteSuccess={noteSuccess}
                      handleAddNote={handleAddNote}
                      handleDeleteNote={handleDeleteNote}
                    />

                    {/* Previous Orders Section */}
                    <PreviousOrdersSection order={order} />
                  </div>
                </div>
              </>
            )}
          </div>
        </div>
      </div>

      {/* Fixed bottom-left status change button */}
      {showFloatingStatusButton && !loading && order && canChangeStatus && (
        <button
          onClick={() => { setNewStatus(order.current_status); setShowStatusChange(true); }}
          style={{
            position: 'fixed',
            bottom: '24px',
            left: '24px',
            zIndex: 2000,
            display: 'flex',
            alignItems: 'center',
            gap: '8px',
            padding: '14px 24px',
            borderRadius: '16px',
            border: 'none',
            background: 'linear-gradient(135deg, #0ea5e9, #0284c7)',
            color: '#fff',
            fontSize: '14px',
            fontWeight: 900,
            cursor: 'pointer',
            boxShadow: '0 8px 24px rgba(14, 165, 233, 0.35), 0 2px 8px rgba(0,0,0,0.1)',
            transition: 'all 0.2s ease',
          }}
          onMouseEnter={e => { e.currentTarget.style.transform = 'translateY(-2px)'; e.currentTarget.style.boxShadow = '0 12px 32px rgba(14, 165, 233, 0.45), 0 4px 12px rgba(0,0,0,0.15)'; }}
          onMouseLeave={e => { e.currentTarget.style.transform = 'translateY(0)'; e.currentTarget.style.boxShadow = '0 8px 24px rgba(14, 165, 233, 0.35), 0 2px 8px rgba(0,0,0,0.1)'; }}
        >
          <RefreshCcw size={18} />
          تغيير الحالة
        </button>
      )}
    </>
  );
};

export default OrderDetailPage;
