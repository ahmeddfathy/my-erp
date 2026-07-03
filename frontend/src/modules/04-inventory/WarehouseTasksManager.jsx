import React, { useState, useEffect, useCallback, useMemo } from 'react';
import { motion } from 'framer-motion';
import { createPortal } from 'react-dom';
import api from '../../config/api';
import { dashboardRoleDisplayName } from '../../utils/dashboardRole';
import { useAuth } from '../01-foundation/app-shell-auth/AuthContext';
import { useWarehouseRealTime } from '../../hooks/useWarehouseRealTime';
import { useToast } from '../../components/ToastNotification';

import PageNavbar from '../../components/PageNavbar';
import StatCard from '../../components/StatCard';
import { Clock, Wrench, CheckCircle, RefreshCw, Package, User, Store, FileText, Warehouse, X, ChevronLeft, Calendar } from 'lucide-react';

const STATUS_STYLE = {
  pending:     { bg: 'rgba(245, 158, 11, 0.1)', col: '#f59e0b', label: 'قيد الانتظار' },
  in_progress: { bg: 'rgba(14, 165, 233, 0.1)', col: '#0ea5e9', label: 'قيد التنفيذ' },
  completed:   { bg: 'rgba(16, 185, 129, 0.1)', col: '#10b981', label: 'مكتمل' },
};

const TASK_TYPE_STYLE = {
  preparation:      { bg: 'rgba(99, 102, 241, 0.1)', col: '#6366f1', label: 'تجهيز' },
  return_receipt:   { bg: 'rgba(245, 158, 11, 0.1)', col: '#d97706', label: 'استلام مرتجع' },
  exchange_receipt: { bg: 'rgba(14, 165, 233, 0.1)', col: '#0284c7', label: 'استلام استبدال' },
};

const MotionDiv = motion.div;
const MotionTr = motion.tr;
const canUseDOM = typeof document !== 'undefined';
const STATUS_FILTERS = ['', 'pending', 'in_progress', 'completed'];
const RECEIPT_STATUS_FILTERS = ['', 'pending', 'completed'];
const TYPE_FILTERS = ['preparation'];

const STATUS_LABELS = {
  '': 'كل المهام',
  pending: 'قيد الانتظار',
  in_progress: 'قيد التنفيذ',
  completed: 'مكتملة',
};

const RECEIPT_STATUS_LABELS = {
  '': 'الكل',
  pending: 'مطلوب استلامه',
  completed: 'تم استلامه',
};

const TYPE_LABELS = {
  preparation: 'المهام',
  shipping_handoff: 'تسليم شركة الشحن',
};

const WarehouseTasksManager = () => {
  const { user, hasPermission } = useAuth();
  const canManageWarehouse = hasPermission('warehouse.manage');
  const [tasks, setTasks]         = useState([]);
  const [handoffShipments, setHandoffShipments] = useState([]);
  const [users, setUsers]         = useState([]);
  const [loading, setLoading]     = useState(true);
  const [error, setError]         = useState('');
  const [filterStatus, setFilterStatus] = useState(() => {
    if (!canUseDOM) return '';
    const value = new URLSearchParams(window.location.search).get('status') || '';
    return STATUS_FILTERS.includes(value) ? value : '';
  });
  const [filterTaskType, setFilterTaskType] = useState(() => {
    if (!canUseDOM) return 'preparation';
    const value = new URLSearchParams(window.location.search).get('type') || '';
    return TYPE_FILTERS.includes(value) ? value : 'preparation';
  });
  const [actionLoading, setActionLoading] = useState(null);

  const [showCompleteModal, setShowCompleteModal] = useState(false);
  const [completeTaskId, setCompleteTaskId]       = useState(null);
  const [completeNotes, setCompleteNotes]         = useState('');

  const fetchAll = useCallback(async () => {
    setLoading(true);
    try {
      const [tRes, uRes, hRes] = await Promise.allSettled([
        api.get('/warehouse/tasks'),
        canManageWarehouse ? api.get('/users-list') : Promise.resolve({ data: [] }),
        canManageWarehouse ? api.get('/warehouse/shipments-ready-handoff') : Promise.resolve({ data: { data: [] } }),
      ]);
      if (tRes.status === 'fulfilled') setTasks(tRes.value.data.data ?? tRes.value.data);
      if (canManageWarehouse && uRes.status === 'fulfilled') setUsers(uRes.value.data.data ?? uRes.value.data);
      if (!canManageWarehouse) setUsers([]);
      if (canManageWarehouse && hRes.status === 'fulfilled') setHandoffShipments(hRes.value.data.data ?? hRes.value.data ?? []);
      if (!canManageWarehouse) setHandoffShipments([]);
    } catch { setError('فشل تحميل مهام المستودع'); }
    finally { setLoading(false); }
  }, [canManageWarehouse]);

  useEffect(() => { void fetchAll(); }, [fetchAll]);
  useEffect(() => {
    if (!canUseDOM) return;
    const query = new URLSearchParams(window.location.search);
    if (filterStatus) query.set('status', filterStatus);
    else query.delete('status');
    query.set('type', filterTaskType);
    const newQuery = query.toString();
    const newUrl = `${window.location.pathname}${newQuery ? `?${newQuery}` : ''}`;
    window.history.replaceState(null, '', newUrl);
  }, [filterStatus, filterTaskType]);

  useEffect(() => {
    if (filterTaskType !== 'preparation' && filterStatus === 'in_progress') {
      setFilterStatus('');
    }
  }, [filterTaskType, filterStatus]);

  // 🔴 Real-Time: auto-refresh when a new warehouse task is created
  const toast = useToast();
  useWarehouseRealTime({
    onNewTask: (payload) => {
      toast.info(`📦 مهمة جديدة: ${payload.orderNumber} — ${payload.customerName}`);
      fetchAll();
    },
  });

  const handleAcceptTask = async (taskId) => {
    setActionLoading(taskId);
    try {
      await api.post(`/warehouse/tasks/${taskId}/assign`, { assigned_to: user.id });
      toast.success('تم استلام المهمة بنجاح وبدء التجهيز');
      fetchAll();
    } catch (err) {
      toast.error(err.response?.data?.message || 'فشل استلام المهمة');
    } finally {
      setActionLoading(null);
    }
  };

  const handleCancelAcceptTask = async (taskId) => {
    setActionLoading(taskId);
    try {
      await api.post(`/warehouse/tasks/${taskId}/unassign`);
      toast.success('تم إلغاء استلام المهمة بنجاح وإعادتها لقيد الانتظار');
      fetchAll();
    } catch (err) {
      toast.error(err.response?.data?.message || 'فشل إلغاء استلام المهمة');
    } finally {
      setActionLoading(null);
    }
  };

  const handleComplete = async (e) => {
    e.preventDefault();
    setActionLoading(completeTaskId);
    try {
      await api.post(`/warehouse/tasks/${completeTaskId}/complete`, { notes: '' });
      setShowCompleteModal(false);
      setCompleteNotes('');
      fetchAll();
    } catch (err) { alert(err.response?.data?.message || 'فشل إكمال المهمة'); }
    finally { setActionLoading(null); }
  };

  const handleCancelComplete = async (taskId) => {
    setActionLoading(taskId);
    try {
      await api.post(`/warehouse/tasks/${taskId}/cancel-complete`);
      toast.success('تم إلغاء إكمال المهمة وإعادتها للتجهيز بنجاح');
      fetchAll();
    } catch (err) {
      toast.error(err.response?.data?.message || 'فشل إلغاء إكمال المهمة');
    } finally {
      setActionLoading(null);
    }
  };

  const handleHandoffShipment = async (shipmentId) => {
    if (!canManageWarehouse) return;
    setActionLoading(`handoff-${shipmentId}`);
    try {
      await api.post(`/warehouse/shipments/${shipmentId}/handoff`);
      toast.success('تم تسجيل تسليم الشحنة لشركة الشحن');
      fetchAll();
    } catch (err) {
      toast.error(err.response?.data?.message || 'فشل تسجيل تسليم الشحنة');
    } finally {
      setActionLoading(null);
    }
  };

  const canCompleteByPermission = hasPermission('warehouse.view') || canManageWarehouse;

  const pending    = tasks.filter(t => t.status === 'pending').length;
  const inProgress = tasks.filter(t => t.status === 'in_progress').length;
  const completed  = tasks.filter(t => t.status === 'completed').length;
  const currentStatusFilters = filterTaskType === 'shipping_handoff' ? [] : (filterTaskType === 'preparation' ? STATUS_FILTERS : RECEIPT_STATUS_FILTERS);
  const currentStatusLabels = filterTaskType === 'preparation' ? STATUS_LABELS : RECEIPT_STATUS_LABELS;
  const filteredTasks = useMemo(() => (
    tasks.filter((task) => {
      const typeOk = (task.task_type || 'preparation') === filterTaskType;
      const statusOk = !filterStatus
        || task.status === filterStatus
        || (filterTaskType !== 'preparation' && filterStatus === 'pending' && task.status !== 'completed');
      return statusOk && typeOk;
    })
  ), [tasks, filterStatus, filterTaskType]);

  const statusCounts = useMemo(() => {
    const byType = tasks.filter((task) => (task.task_type || 'preparation') === filterTaskType);
    if (filterTaskType !== 'preparation') {
      return {
        '': byType.length,
        pending: byType.filter((task) => task.status !== 'completed').length,
        completed: byType.filter((task) => task.status === 'completed').length,
      };
    }
    return {
      '': byType.length,
      pending: byType.filter((task) => task.status === 'pending').length,
      in_progress: byType.filter((task) => task.status === 'in_progress').length,
      completed: byType.filter((task) => task.status === 'completed').length,
    };
  }, [tasks, filterTaskType]);

  const typeCounts = useMemo(() => {
    return {
      preparation: tasks.filter((task) => (task.task_type || 'preparation') === 'preparation').length,
      return_receipt: tasks.filter((task) => task.task_type === 'return_receipt').length,
      exchange_receipt: tasks.filter((task) => task.task_type === 'exchange_receipt').length,
      shipping_handoff: handoffShipments.length,
    };
  }, [tasks, handoffShipments.length]);

  if (loading && tasks.length === 0) return (
    <div style={{ padding: '40px' }}>
      <div className="skeleton" style={{ height: '60px', borderRadius: '20px', marginBottom: '24px' }} />
      <div className="stats-grid">
        {[...Array(4)].map((_, i) => <div key={i} className="skeleton" style={{ height: '140px', borderRadius: '28px' }} />)}
      </div>
      <div className="skeleton" style={{ height: '400px', borderRadius: '28px', marginTop: '24px' }} />
    </div>
  );

  return (
    <MotionDiv initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.5 }}>

      {/* Complete Modal */}
      {showCompleteModal && canUseDOM && createPortal(
        <>
          <div onClick={() => setShowCompleteModal(false)} style={{ position: 'fixed', inset: 0, backgroundColor: 'rgba(15, 23, 42, 0.4)', backdropFilter: 'blur(8px)', zIndex: 2000 }} />
          <div style={{ position: 'fixed', inset: 0, zIndex: 2001, display: 'flex', alignItems: 'center', justifyContent: 'center', padding: '20px' }}>
            <MotionDiv initial={{ opacity: 0, scale: 0.95 }} animate={{ opacity: 1, scale: 1 }} style={{ width: '460px', maxWidth: '100%' }}>
              <div className="card" style={{ padding: '40px', background: '#fff' }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '24px' }}>
                  <h3 style={{ margin: 0, fontWeight: 900, fontSize: '22px' }}>إكمال المهمة</h3>
                  <button onClick={() => setShowCompleteModal(false)} className="btn-ghost" style={{ padding: '8px', borderRadius: '12px' }}><X size={24} /></button>
                </div>
                <div style={{ backgroundColor: 'rgba(16, 185, 129, 0.05)', color: '#059669', padding: '16px', borderRadius: '16px', marginBottom: '24px', fontSize: '13px', fontWeight: 700, display: 'flex', alignItems: 'center', gap: '12px' }}>
                  <CheckCircle size={20} /> إكمال هذه المهمة سينقل الطلب إلى حالة "جاهز للشحن" مباشرة.
                </div>
                <form onSubmit={handleComplete}>
                  <div style={{ display: 'flex', gap: '12px', marginTop: '16px' }}>
                    <button type="button" className="btn-secondary" style={{ flex: 1, padding: '14px' }} onClick={() => setShowCompleteModal(false)}>رجوع</button>
                    <button type="submit" className="btn-magic" style={{ flex: 2, padding: '14px', backgroundColor: '#10b981' }} disabled={actionLoading === completeTaskId}>
                      {actionLoading === completeTaskId ? 'جاري الحفظ...' : 'تأكيد الإكمال'}
                    </button>
                  </div>
                </form>
              </div>
            </MotionDiv>
          </div>
        </>,
        document.body,
      )}

      <PageNavbar
        title="إدارة مهام المستودع"
        subtitle={`متابعة ${tasks.length} مهمة مخزن: تجهيز الطلبات وتسليمها لشركات الشحن`}
        breadcrumbs={['المخزون', 'مهام المستودع']}
      />

      {/* Stats Cards */}
      <div className="stats-grid" style={{ marginBottom: '32px' }}>
        <StatCard label="إجمالي المهام" value={tasks.length} color="#6366f1" icon={<Warehouse size={24} />} />
        <StatCard label="بانتظار التعيين" value={pending} color="#f59e0b" icon={<Clock size={24} />} />
        <StatCard label="قيد التجهيز" value={inProgress} color="#0ea5e9" icon={<Wrench size={24} />} />
        <StatCard label="تم تجهيزها" value={completed} color="#10b981" icon={<CheckCircle size={24} />} />
      </div>

      {/* Filter Bar */}
      <div className="card" style={{ padding: '16px 24px', marginBottom: '32px', display: 'flex', flexDirection: 'column', gap: '14px' }}>
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: '12px', flexWrap: 'wrap' }}>
          <div style={{ display: 'flex', gap: '10px', alignItems: 'center', flexWrap: 'wrap' }}>
          {TYPE_FILTERS.map((typeKey) => {
            const active = filterTaskType === typeKey;
            return (
              <button
                key={typeKey}
                className={active ? 'btn-magic' : 'btn-secondary'}
                onClick={() => {
                  setFilterTaskType(typeKey);
                  setFilterStatus('');
                }}
                style={{ borderRadius: '14px', padding: '12px 18px', fontWeight: 900, backgroundColor: active ? '#2563eb' : undefined, color: active ? '#fff' : undefined }}
              >
                {TYPE_LABELS[typeKey]} ({typeCounts[typeKey] ?? 0})
              </button>
            );
          })}
          </div>
          <button className="btn-secondary" onClick={fetchAll} style={{ borderRadius: '14px', padding: '10px 18px', display: 'flex', alignItems: 'center', gap: '8px', fontWeight: 800 }}>
            <RefreshCw size={18} /> تحديث القائمة
          </button>
        </div>
        <div style={{ display: 'flex', gap: '10px', alignItems: 'center', flexWrap: 'wrap' }}>
          {currentStatusFilters.map((statusKey) => {
            const active = filterStatus === statusKey;
            return (
              <button
                key={statusKey || 'all-status'}
                className={active ? 'btn-magic' : 'btn-secondary'}
                onClick={() => setFilterStatus(statusKey)}
                style={{ borderRadius: '14px', padding: '10px 14px', fontWeight: 800, backgroundColor: active ? '#0ea5e9' : undefined, color: active ? '#fff' : undefined }}
              >
                {currentStatusLabels[statusKey]} ({statusCounts[statusKey] ?? 0})
              </button>
            );
          })}
        </div>
      </div>

      {/* Tasks Table */}
      <div className="card" style={{ padding: '32px', minHeight: '400px' }}>
        {error ? (
          <div style={{ textAlign: 'center', padding: '60px', color: '#f43f5e', fontWeight: 800 }}>{error}</div>
        ) : filterTaskType === 'shipping_handoff' ? (
          handoffShipments.length === 0 ? (
            <div style={{ textAlign: 'center', padding: '100px 20px', color: '#94a3b8' }}>
              <div style={{ width: '80px', height: '80px', background: 'rgba(0,0,0,0.02)', borderRadius: '50%', display: 'flex', alignItems: 'center', justifyContent: 'center', margin: '0 auto 24px' }}>
                <Package size={40} style={{ opacity: 0.3 }} />
              </div>
              <div style={{ fontSize: '20px', fontWeight: 900, color: '#1e293b' }}>لا توجد شحنات جاهزة للتسليم</div>
              <p style={{ fontWeight: 600 }}>ستظهر هنا الشحنات التي تم إنشاء بوليصتها ولم يتم تسليمها لشركة الشحن بعد.</p>
            </div>
          ) : (
            <div className="table-wrapper" style={{ border: 'none', boxShadow: 'none', background: 'transparent' }}>
              <table>
                <thead>
                  <tr>
                    <th>رقم الشحنة</th>
                    <th>الطلب</th>
                    <th>العميل / المنطقة</th>
                    <th>شركة الشحن</th>
                    <th>البوليصة / التتبع</th>
                    <th style={{ textAlign: 'center' }}>الإجراءات</th>
                  </tr>
                </thead>
                <tbody>
                  {handoffShipments.map((shipment, i) => {
                    const order = shipment.order;
                    const tracking = shipment.provider_tracking_number || shipment.bosta_tracking_number;
                    return (
                      <MotionTr key={shipment.id} initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: i * 0.04 }}>
                        <td>
                          <span style={{ fontFamily: 'monospace', fontWeight: 950, color: '#0ea5e9', background: 'rgba(14, 165, 233, 0.08)', padding: '6px 12px', borderRadius: '10px', fontSize: '13px' }}>
                            {shipment.external_waybill || shipment.waybill_number}
                          </span>
                        </td>
                        <td style={{ fontFamily: 'monospace', fontSize: '12px', color: '#475569', fontWeight: 800 }}>{order?.order_number || '—'}</td>
                        <td>
                          <div style={{ fontWeight: 800, fontSize: '14px', color: '#1e293b' }}>{order?.customer_name || '—'}</div>
                          <div style={{ fontSize: '11px', color: '#94a3b8', fontWeight: 700, marginTop: '2px' }}>{shipment.governorate || order?.governorate}</div>
                        </td>
                        <td style={{ fontSize: '13px', fontWeight: 700, color: '#475569' }}>{shipment.company?.name || shipment.provider_name || '—'}</td>
                        <td>
                          <div style={{ fontSize: '12px', fontFamily: 'monospace', color: '#475569', fontWeight: 800 }}>{shipment.external_waybill || '—'}</div>
                          {tracking && <div style={{ fontSize: '11px', fontFamily: 'monospace', color: '#0284c7', marginTop: '3px' }}>تتبع: {tracking}</div>}
                        </td>
                        <td style={{ textAlign: 'center' }}>
                          <button
                            className="btn-magic"
                            style={{ padding: '7px 14px', fontSize: '12px', borderRadius: '10px', backgroundColor: '#0ea5e9' }}
                            onClick={() => handleHandoffShipment(shipment.id)}
                            disabled={actionLoading === `handoff-${shipment.id}`}
                          >
                            {actionLoading === `handoff-${shipment.id}` ? 'جاري...' : 'تسليم لشركة الشحن'}
                          </button>
                        </td>
                      </MotionTr>
                    );
                  })}
                </tbody>
              </table>
            </div>
          )
        ) : filteredTasks.length === 0 ? (
          <div style={{ textAlign: 'center', padding: '100px 20px', color: '#94a3b8' }}>
            <div style={{ width: '80px', height: '80px', background: 'rgba(0,0,0,0.02)', borderRadius: '50%', display: 'flex', alignItems: 'center', justifyContent: 'center', margin: '0 auto 24px' }}>
              <Package size={40} style={{ opacity: 0.3 }} />
            </div>
            <div style={{ fontSize: '20px', fontWeight: 900, color: '#1e293b' }}>لا توجد مهام مستودع حالية</div>
            <p style={{ fontWeight: 600 }}>سيظهر هنا أي طلب جديد يحتاج إلى تجهيز من المستودع.</p>
          </div>
        ) : (
          <div className="table-wrapper" style={{ border: 'none', boxShadow: 'none', background: 'transparent' }}>
            <table>
              <thead>
                <tr>
                  <th>رقم الطلب</th>
                  <th>العميل / المنطقة</th>
                  <th>المتجر</th>
                  <th>نوع المهمة</th>
                  <th>البنود المراد تجهيزها</th>
                  <th>المسؤول</th>
                  <th>الحالة</th>
                  <th>تاريخ الإكمال</th>
                  <th style={{ textAlign: 'center' }}>الإجراءات</th>
                </tr>
              </thead>
              <tbody>
                {filteredTasks.map((task, i) => {
                  const st = STATUS_STYLE[task.status] || STATUS_STYLE.pending;
                  const taskType = task.task_type || 'preparation';
                  const taskTypeStyle = TASK_TYPE_STYLE[taskType] || TASK_TYPE_STYLE.preparation;
                  const order = task.order;
                  const responsible = task.status === 'completed'
                    ? (task.completed_by || task.completedBy || task.assignee || order?.owner)
                    : (task.assignee || order?.owner);
                  return (
                    <MotionTr key={task.id} initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: i * 0.04 }}>
                      <td>
                        <span style={{ fontFamily: 'monospace', fontWeight: 950, color: '#0ea5e9', background: 'rgba(14, 165, 233, 0.08)', padding: '6px 12px', borderRadius: '10px', fontSize: '13px' }}>
                          {order?.order_number || `#${task.id}`}
                        </span>
                      </td>
                      <td>
                        <div style={{ fontWeight: 800, fontSize: '14px', color: '#1e293b' }}>{order?.customer_name || '—'}</div>
                        <div style={{ fontSize: '11px', color: '#94a3b8', fontWeight: 700, marginTop: '2px' }}>{order?.governorate}</div>
                      </td>
                      <td style={{ fontSize: '13px', fontWeight: 700, color: '#475569' }}>{order?.store?.name || '—'}</td>
                      <td>
                        <span style={{ backgroundColor: taskTypeStyle.bg, color: taskTypeStyle.col, padding: '6px 12px', borderRadius: '12px', fontSize: '11px', fontWeight: 900, display: 'inline-flex', alignItems: 'center' }}>
                          {taskTypeStyle.label}
                        </span>
                      </td>
                      <td>
                        {order?.items && order.items.length > 0 ? (
                          <div style={{ display: 'flex', flexWrap: 'wrap', gap: '6px' }}>
                            {order.items.slice(0, 2).map(item => (
                              <span key={item.id} style={{ backgroundColor: 'rgba(99, 102, 241, 0.05)', color: '#6366f1', padding: '4px 10px', borderRadius: '8px', fontSize: '11px', fontWeight: 800, border: '1px solid rgba(99, 102, 241, 0.1)' }}>
                                {item.variant?.product?.name || '—'} ×{item.qty}
                              </span>
                            ))}
                            {order.items.length > 2 && <span style={{ fontSize: '11px', color: '#94a3b8', fontWeight: 800, paddingTop: '4px' }}>+{order.items.length - 2}</span>}
                          </div>
                        ) : '—'}
                      </td>
                      <td style={{ fontSize: '13px', fontWeight: 700, color: '#1e293b' }}>
                        {responsible ? (
                          <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                             <div style={{ width: '24px', height: '24px', borderRadius: '50%', background: '#f1f5f9', display: 'flex', alignItems: 'center', justifyContent: 'center' }}><User size={12} /></div>
                             {responsible.name}
                          </div>
                        ) : <span style={{ color: '#cbd5e1', fontWeight: 500 }}>غير معين</span>}
                      </td>
                      <td>
                        <span style={{ backgroundColor: st.bg, color: st.col, padding: '6px 14px', borderRadius: '12px', fontSize: '11px', fontWeight: 900, display: 'inline-flex', alignItems: 'center', gap: '6px' }}>
                          <div style={{ width: '6px', height: '6px', borderRadius: '50%', backgroundColor: 'currentColor' }} />
                          {st.label}
                        </span>
                      </td>
                      <td style={{ fontSize: '12px', color: '#94a3b8', fontWeight: 700 }}>
                        {task.completed_at ? (
                          <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                            <Calendar size={12} /> {new Date(task.completed_at).toLocaleDateString('ar-EG')}
                          </div>
                        ) : '—'}
                      </td>
                      <td style={{ textAlign: 'center' }}>
                        <div style={{ display: 'flex', gap: '8px', justifyContent: 'center' }}>
                          {canManageWarehouse && task.status === 'pending' && (
                            <button
                              className="btn-secondary"
                              style={{ padding: '6px 14px', fontSize: '12px', borderRadius: '10px', fontWeight: 800 }}
                              onClick={() => handleAcceptTask(task.id)}
                              disabled={actionLoading === task.id}
                            >
                              {actionLoading === task.id ? 'جاري...' : 'استلام المهمة'}
                            </button>
                          )}
                          {task.status === 'in_progress' && (canManageWarehouse || task.assigned_to === user?.id) && (
                            <button
                              className="btn-secondary"
                              style={{ padding: '6px 14px', fontSize: '12px', borderRadius: '10px', fontWeight: 800, color: '#ef4444', borderColor: '#fee2e2', backgroundColor: '#fef2f2' }}
                              onClick={() => handleCancelAcceptTask(task.id)}
                              disabled={actionLoading === task.id}
                            >
                              {actionLoading === task.id ? 'جاري...' : 'إلغاء الاستلام'}
                            </button>
                          )}
                          {canCompleteByPermission && task.status === 'in_progress' && (canManageWarehouse || task.assigned_to === user?.id) && (
                            <button className="btn-magic" style={{ padding: '6px 16px', fontSize: '12px', borderRadius: '10px', backgroundColor: '#10b981' }} onClick={() => { setCompleteTaskId(task.id); setCompleteNotes(''); setShowCompleteModal(true); }} disabled={actionLoading === task.id}>
                              <CheckCircle size={14} /> إكمال
                            </button>
                          )}
                          {task.status === 'completed' && (
                            <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                              <CheckCircle size={18} style={{ color: '#10b981' }} />
                              {['ready_for_shipping', 'shipment_created'].includes(task.order?.current_status) && (task.task_type === 'preparation' || !task.task_type) && (
                                <button
                                  className="btn-secondary"
                                  style={{ padding: '4px 8px', fontSize: '11px', borderRadius: '8px', fontWeight: 800, color: '#f59e0b', borderColor: '#fef3c7', backgroundColor: '#fffbeb' }}
                                  onClick={() => handleCancelComplete(task.id)}
                                  disabled={actionLoading === task.id}
                                >
                                  {actionLoading === task.id ? '...' : 'تراجع'}
                                </button>
                              )}
                            </div>
                          )}
                        </div>
                      </td>
                    </MotionTr>
                  );
                })}
              </tbody>
            </table>
          </div>
        )}
      </div>
    </MotionDiv>
  );
};

const LBL_STYLE = { fontSize: '13px', fontWeight: 800, color: '#475569', marginBottom: '8px', display: 'block', marginRight: '4px' };

export default WarehouseTasksManager;



