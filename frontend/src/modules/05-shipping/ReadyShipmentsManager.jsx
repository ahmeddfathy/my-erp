import React, { useState, useEffect, useRef } from 'react';
import api from '../../config/api';
import { useToast } from '../../components/ToastNotification';
import { Building2, Bike, Package, Zap, Truck, Check, FileSpreadsheet, Copy } from 'lucide-react';

const BOSTA_PACKAGE_TYPES = ['Parcel', 'Document', 'Small', 'Medium', 'Large', 'Light Bulky', 'Heavy Bulky'];

export default function ReadyShipmentsManager({
  readyOrders = [],
  companies = [],
  carriersLoading = false,
  onRefresh,
  onSingleCreate,
}) {
  const toast = useToast();
  const [showCreate, setShowCreate] = useState(false);
  const [selectedOrders, setSelectedOrders] = useState(new Set());
  const [modalOrders, setModalOrders] = useState([]);
  const [saving, setSaving] = useState(false);
  const [expandedReadyOrderId, setExpandedReadyOrderId] = useState(null);
  const expandedReadyOrder = readyOrders.find(o => o.id === expandedReadyOrderId);
  
  // Row-based quick assign states
  const [orderCompanies, setOrderCompanies] = useState({});
  const [orderWaybills, setOrderWaybills] = useState({});
  const [savingQuickWaybillId, setSavingQuickWaybillId] = useState(null);

  const [createForm, setCreateForm] = useState({
    shipping_company_id: '',
    notes: '',
    use_bosta: false,
    bosta_package_type: 'Medium',
  });

  const [exportingExcel, setExportingExcel] = useState(false);

  // Drag-scroll implementation
  const tableRef = useRef(null);

  const handleMouseDown = (e) => {
    const tag = e.target.tagName.toLowerCase();
    if (['button', 'input', 'select', 'a', 'textarea'].includes(tag) || e.target.closest('button') || e.target.closest('a')) {
      return;
    }
    const slider = tableRef.current;
    if (!slider) return;
    slider.isDown = true;
    slider.startX = e.pageX - slider.offsetLeft;
    slider.scrollLeftStart = slider.scrollLeft;
    slider.style.cursor = 'grabbing';
  };

  const handleMouseLeave = () => {
    const slider = tableRef.current;
    if (!slider) return;
    slider.isDown = false;
    slider.style.cursor = 'grab';
  };

  const handleMouseUp = () => {
    const slider = tableRef.current;
    if (!slider) return;
    slider.isDown = false;
    slider.style.cursor = 'grab';
  };

  const handleMouseMove = (e) => {
    const slider = tableRef.current;
    if (!slider || !slider.isDown) return;
    e.preventDefault();
    const x = e.pageX - slider.offsetLeft;
    const walk = (x - slider.startX) * 1.5;
    slider.scrollLeft = slider.scrollLeftStart - walk;
  };

  const handleCopyText = (text) => {
    if (!text) return;
    navigator.clipboard.writeText(text);
    toast.success('تم نسخ كود الطلب بنجاح');
  };

  const canExportReadySheet = Boolean(createForm.shipping_company_id);

  const handleExportReadySheet = async () => {
    if (!selectedOrders.size) return;
    setExportingExcel(true);
    try {
      const orderIds = [...selectedOrders];
      const res = await api.post('/shipments/export-ready-bosta', { order_ids: orderIds }, { responseType: 'blob' });
      const url = URL.createObjectURL(res.data);
      const a = document.createElement('a');
      a.href = url;
      a.download = `ready_orders_${Date.now()}.xlsx`;
      a.click();
      URL.revokeObjectURL(url);
      toast.success('تم تصدير الشيت بنجاح!');
    } catch (err) {
      toast.error('فشل تصدير الشيت');
    } finally {
      setExportingExcel(false);
    }
  };

  // Pre-populate dropdowns if orders have pre-assigned values
  useEffect(() => {
    const initialCos = {};
    readyOrders.forEach(o => {
      if (o.shipping_company_id) initialCos[o.id] = String(o.shipping_company_id);
    });
    setOrderCompanies(initialCos);
  }, [readyOrders]);

  const integratedCompanies = companies.filter(c => c?.is_bosta_account);
  const defaultIntegratedCompanyId = integratedCompanies[0]?.id ?? '';

  const isReturnOrExchange = (order) => {
    return order.order_number?.startsWith('EXC-') || 
           order.order_number?.startsWith('RET-') || 
           order.order_number?.startsWith('REF-') || 
           order.source === 'exchange' || 
           order.source === 'customer-return' || 
           order.source === 'return' ||
           order.current_status === 'return_approved' ||
           order.current_status === 'exchange_approved';
  };

  const getOrderBadge = (order) => {
    const isExchange = order.order_number?.startsWith('EXC-') || order.source === 'exchange' || order.current_status === 'exchange_approved';
    const isReturn = order.order_number?.startsWith('RET-') || order.order_number?.startsWith('REF-') || order.source === 'customer-return' || order.source === 'return' || order.current_status === 'return_approved';

    if (isExchange) {
      return (
        <span style={{
          backgroundColor: '#f3e8ff',
          color: '#7e22ce',
          border: '1px solid #d8b4fe',
          fontSize: '11px',
          padding: '4px 8px',
          borderRadius: '6px',
          fontWeight: 700,
          marginInlineStart: '8px',
          display: 'inline-flex',
          alignItems: 'center',
          gap: '4px'
        }}>
          🔁 استبدال
        </span>
      );
    }
    if (isReturn) {
      return (
        <span style={{
          backgroundColor: '#fee2e2',
          color: '#991b1b',
          border: '1px solid #fca5a5',
          fontSize: '11px',
          padding: '4px 8px',
          borderRadius: '6px',
          fontWeight: 700,
          marginInlineStart: '8px',
          display: 'inline-flex',
          alignItems: 'center',
          gap: '4px'
        }}>
          ↩️ استرجاع
        </span>
      );
    }
    return null;
  };

  const getDisplayItems = (order) => {
    if (order.current_status === 'return_approved') {
      const activeReturn = order.returns?.find(r => r.status === 'approved');
      if (activeReturn && activeReturn.items) {
        return activeReturn.items.map(item => ({
          name: item.variant?.product?.name || item.product_name || 'صنف',
          color: item.variant?.color?.name,
          size: item.variant?.size?.name,
          qty: item.quantity,
          isReturnItem: true
        }));
      }
    }
    if (order.current_status === 'exchange_approved') {
      const activeExchange = order.exchanges?.find(e => e.status === 'approved');
      if (activeExchange && activeExchange.items) {
        return activeExchange.items
          .filter(item => item.direction === 'returned')
          .map(item => ({
            name: item.variant?.product?.name || item.product_name || 'صنف',
            color: item.variant?.color?.name,
            size: item.variant?.size?.name,
            qty: item.qty,
            isReturnItem: true
          }));
      }
    }
    return (order.items || []).map(item => ({
      name: item.variant?.product?.name || item.product_name || 'صنف',
      color: item.variant?.color?.name,
      size: item.variant?.size?.name,
      qty: item.qty || 1,
      isReturnItem: false
    }));
  };

  const activeOrders = readyOrders;

  const toggleOrder = (id) => setSelectedOrders(prev => {
    const next = new Set(prev);
    next.has(id) ? next.delete(id) : next.add(id);
    return next;
  });

  const refreshAfterCreate = () => {
    if (onRefresh) onRefresh();
  };

  // Single Quick Company + Waybill Save
  const handleSaveCompanyWaybill = async (orderId) => {
    const companyId = orderCompanies[orderId];
    const waybill = String(orderWaybills[orderId] || '').trim();

    if (!companyId) return toast.error('يرجى اختيار شركة الشحن أولاً');
    if (!waybill) return toast.error('يرجى إدخال رقم البوليصة');

    setSavingQuickWaybillId(orderId);
    try {
      const selectedCompany = companies.find(c => String(c.id) === String(companyId));
      const useBosta = selectedCompany?.is_bosta_account;

      const res = await api.post('/shipments', {
        order_id: orderId,
        type: useBosta ? 'integrated' : 'manual',
        shipping_company_id: Number(companyId),
        waybill_number: waybill,
        notes: 'تم التعيين وحفظ البوليصة يدوياً من لوحة منسق الشحن',
      });

      toast.success(res.data?.message || 'تم حفظ البوليصة وبدء عملية الشحن!');
      
      // Remove from selected list
      setSelectedOrders(prev => {
        const next = new Set(prev);
        next.delete(orderId);
        return next;
      });

      // Reset values
      setOrderWaybills(prev => {
        const next = { ...prev };
        delete next[orderId];
        return next;
      });

      refreshAfterCreate();
    } catch (err) {
      toast.error(err.response?.data?.message || err.response?.data?.error || 'فشل حفظ البوليصة');
    } finally {
      setSavingQuickWaybillId(null);
    }
  };

  // Bulk Create (Multi-orders)
  const handleCreate = async () => {
    if (!selectedOrders.size) return toast.error('اختار طلبات أولا');
    if (!createForm.shipping_company_id) return toast.error('اختار شركة الشحن أولا');

    setSaving(true);
    try {
      const useBosta = createForm.use_bosta;
      const orderIds = [...selectedOrders];
      const results = await Promise.allSettled(orderIds.map(orderId => api.post('/shipments', {
        order_id: orderId,
        type: useBosta ? 'integrated' : 'manual',
        shipping_company_id: Number(createForm.shipping_company_id),
        notes: createForm.notes || '',
        ...(useBosta ? { bosta_package_type: createForm.bosta_package_type } : {}),
      })));

      const successCount = results.filter(r => r.status === 'fulfilled').length;
      const failures = results
        .map((r, idx) => r.status === 'rejected'
          ? { orderId: orderIds[idx], reason: r.reason?.response?.data?.message || r.reason?.response?.data?.error || 'فشل إنشاء الشحنة' }
          : null)
          .filter(Boolean);

      if (successCount) toast.success(`تم إنشاء ${successCount} شحنة`);
      if (failures.length) {
        const lines = failures.slice(0, 5).map(f => `طلب #${f.orderId}: ${f.reason}`).join('\n');
        toast.error(`فشل إنشاء ${failures.length} شحنة:\n${lines}`, 12000);
      }

      setShowCreate(false);
      setSelectedOrders(new Set());
      refreshAfterCreate();
    } catch (err) {
      toast.error(err.response?.data?.message || err.response?.data?.error || 'فشل الإنشاء');
    } finally {
      setSaving(false);
    }
  };

  return (
    <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
      {/* ── Title block ── */}
      <div className="card" style={{ padding: '16px 24px', display: 'flex', justifyContent: 'space-between', alignItems: 'center', borderRadius: '14px', flexWrap: 'wrap', gap: '12px' }}>
        <div>
          <h3 style={{ margin: 0, fontSize: '1.25rem', fontWeight: 800, color: '#1e293b', display: 'flex', alignItems: 'center' }}>
            <Zap size={20} style={{ marginLeft: '8px', color: '#f59e0b' }} />
            منسق الشحن
          </h3>
          <p style={{ margin: '4px 0 0', color: 'var(--text-muted)', fontSize: '12px' }}>
            إصدار AWB يدوياً، وتعيين شركة الشحن.
          </p>
        </div>
        <div style={{ display: 'flex', gap: '8px' }}>
          {onRefresh && <button className="btn btn-secondary" onClick={onRefresh}>↻ تحديث</button>}
        </div>
      </div>

      {/* ── Main Data Card ── */}
      <div className="card">
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '16px', flexWrap: 'wrap', gap: '8px' }}>
          <h4 style={{ margin: 0, fontWeight: 700 }}>
            طلبات بانتظار بوليصة شحن
          </h4>
        </div>

        {activeOrders.length === 0 ? (
          <div style={{ textAlign: 'center', padding: '48px', color: 'var(--text-muted)', backgroundColor: '#f8fafc', borderRadius: '12px', border: '1px dashed #cbd5e1' }}>
            لا توجد طلبات معلقة حالياً في هذا القسم.
          </div>
        ) : (
          <div 
            ref={tableRef}
            className="table-wrapper"
            style={{ cursor: 'grab', userSelect: 'none', overflowX: 'auto' }}
            onMouseDown={handleMouseDown}
            onMouseLeave={handleMouseLeave}
            onMouseUp={handleMouseUp}
            onMouseMove={handleMouseMove}
          >
            <table>
              <thead>
                <tr>
                  <th style={{ width: '45px', padding: '12px 8px', textAlign: 'center' }}>
                    <input 
                      type="checkbox" 
                      checked={
                        activeOrders.filter(o => !isReturnOrExchange(o)).length > 0 &&
                        activeOrders.filter(o => !isReturnOrExchange(o)).every(o => selectedOrders.has(o.id))
                      } 
                      onChange={(e) => {
                        if (e.target.checked) {
                          const selectable = activeOrders.filter(o => !isReturnOrExchange(o)).map(o => o.id);
                          setSelectedOrders(new Set(selectable));
                        } else {
                          setSelectedOrders(new Set());
                        }
                      }} 
                    />
                  </th>
                  <th>الطلب</th>
                  <th>المنتجات</th>
                  <th>العميل</th>
                  <th>المحافظة</th>
                  <th>COD</th>
                  <th>شركة الشحن</th>
                  <th>رقم البوليصة</th>
                  <th>إجراء</th>
                </tr>
              </thead>
              <tbody>
                {activeOrders.map(order => {
                  const isExcRet = isReturnOrExchange(order);
                  return (
                    <tr key={order.id} style={{ backgroundColor: selectedOrders.has(order.id) ? '#f5f3ff' : '' }}>
                      {/* Checkbox */}
                      <td 
                        onClick={() => !isExcRet && toggleOrder(order.id)}
                        style={{ padding: '12px 8px', textAlign: 'center', cursor: isExcRet ? 'not-allowed' : 'pointer' }}
                      >
                        <input 
                          type="checkbox" 
                          checked={selectedOrders.has(order.id)} 
                          disabled={isExcRet}
                          readOnly
                          title={isExcRet ? "طلب استبدال/استرجاع (شحن منفرد فقط)" : ""}
                          style={{ cursor: isExcRet ? 'not-allowed' : 'pointer' }}
                        />
                      </td>

                      {/* الطلب */}
                      <td>
                        <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                          <span 
                            onClick={() => handleCopyText(order.order_number)}
                            style={{ 
                              fontFamily: 'monospace', 
                              fontWeight: 800, 
                              color: '#4338ca', 
                              cursor: 'pointer', 
                              display: 'inline-flex', 
                              alignItems: 'center', 
                              gap: '3px',
                              padding: '1px 5px',
                              borderRadius: '3px',
                              backgroundColor: '#f5f3ff',
                              border: '1px solid #ddd6fe',
                              fontSize: '11px',
                              whiteSpace: 'nowrap'
                            }}
                            title="اضغط لنسخ رقم الطلب"
                          >
                            {order.order_number}
                            <Copy size={9} style={{ color: '#8b5cf6' }} />
                          </span>
                          {getOrderBadge(order)}
                        </div>
                      </td>

                      {/* المنتجات */}
                      <td>
                        {getDisplayItems(order) && getDisplayItems(order).length > 0 ? (
                          <div style={{
                            fontSize: '11px',
                            color: '#64748b',
                            padding: '4px 6px',
                            backgroundColor: '#f8fafc',
                            border: '1px dashed #cbd5e1',
                            borderRadius: '5px',
                            maxWidth: '300px',
                            minWidth: '180px',
                            lineHeight: '1.4'
                          }}>
                            {getDisplayItems(order).map((item, idx) => (
                              <div key={idx} style={{
                                display: 'flex',
                                justifyContent: 'space-between',
                                gap: '8px',
                                alignItems: 'center',
                                marginBottom: idx < getDisplayItems(order).length - 1 ? '4px' : 0,
                                padding: item.isReturnItem ? '4px 8px' : '2px 0',
                                backgroundColor: item.isReturnItem ? '#fef2f2' : 'transparent',
                                border: item.isReturnItem ? '1px dashed #fca5a5' : 'none',
                                borderRadius: item.isReturnItem ? '6px' : '0',
                              }}>
                                <span style={{ 
                                  wordBreak: 'break-word',
                                  color: item.isReturnItem ? '#991b1b' : 'inherit',
                                  fontWeight: item.isReturnItem ? 600 : 'normal'
                                }}>
                                  {item.isReturnItem ? '↩️ ' : '• '}
                                  {item.name} 
                                  {item.color ? ` - ${item.color}` : ''}
                                  {item.size ? ` - ${item.size}` : ''}
                                </span>
                                <strong style={{ color: item.isReturnItem ? '#dc2626' : '#1e293b', flexShrink: 0, whiteSpace: 'nowrap' }}> × {item.qty}</strong>
                              </div>
                            ))}
                          </div>
                        ) : (
                          <span style={{ color: '#94a3b8' }}>—</span>
                        )}
                      </td>

                      {/* العميل وهاتفه وعنوانه */}
                      <td>
                        <div style={{ fontSize: '13px' }}>
                          <div style={{ fontWeight: 600, color: '#1e293b' }}>{order.customer_name}</div>
                          <div style={{ fontSize: '11px', color: '#64748b', marginTop: '2px', display: 'flex', flexDirection: 'column', gap: '2px' }}>
                            <span style={{ direction: 'ltr', textAlign: 'right' }}>📞 {order.customer_phone}</span>
                            <span style={{ color: '#94a3b8', whiteSpace: 'normal', maxWidth: '180px' }}>{order.customer_address}</span>
                          </div>
                        </div>
                      </td>

                      {/* المحافظة */}
                      <td style={{ fontWeight: 600, color: '#334155' }}>
                        {order.governorate}
                      </td>

                      {/* COD */}
                      <td style={{ fontWeight: 700, color: '#dc2626', whiteSpace: 'nowrap' }}>
                        EGP {parseFloat(order.remaining_amount || 0).toFixed(2)}
                      </td>

                      {/* شركة الشحن (Dropdown) */}
                      <td>
                        <select 
                          className="input-field" 
                          style={{ margin: 0, padding: '6px 12px', fontSize: '13px', width: '160px', height: '38px', borderRadius: '8px' }} 
                          value={orderCompanies[order.id] || ''} 
                          onChange={e => setOrderCompanies(prev => ({ ...prev, [order.id]: e.target.value }))}
                        >
                          <option value="">-- اختر شركة... --</option>
                          {companies.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}
                        </select>
                      </td>

                      {/* رقم البوليصة input */}
                      <td>
                        <input 
                          type="text" 
                          className="input-field" 
                          style={{ margin: 0, padding: '6px 12px', fontSize: '13px', width: '160px', height: '38px', borderRadius: '8px', fontFamily: 'monospace' }} 
                          placeholder="# AWB / Tracking" 
                          value={orderWaybills[order.id] || ''} 
                          onChange={e => setOrderWaybills(prev => ({ ...prev, [order.id]: e.target.value }))} 
                        />
                      </td>

                      {/* الإجراءات وحفظ السطر */}
                      <td>
                        <div style={{ display: 'flex', gap: '6px', whiteSpace: 'nowrap' }}>
                          <button 
                            className="btn" 
                            style={{ 
                              padding: '6px 14px', 
                              fontSize: '12px', 
                              height: '38px', 
                              borderRadius: '8px',
                              backgroundColor: '#4f46e5',
                              display: 'inline-flex',
                              alignItems: 'center',
                              gap: '6px',
                              boxShadow: 'none'
                            }} 
                            disabled={savingQuickWaybillId === order.id} 
                            onClick={() => handleSaveCompanyWaybill(order.id)}
                          >
                            <Truck size={14} />
                            {savingQuickWaybillId === order.id ? '...' : 'حفظ البوليصة'}
                          </button>
                          
                          <button 
                            className="btn btn-secondary" 
                            style={{ padding: '6px 10px', fontSize: '12px', height: '38px', borderRadius: '8px' }} 
                            onClick={() => setExpandedReadyOrderId(expandedReadyOrderId === order.id ? null : order.id)}
                          >
                            {expandedReadyOrderId === order.id ? 'إخفاء' : 'تفاصيل'}
                          </button>
                        </div>
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        )}

        {/* ── Expanded Order Details Drawer ── */}
        {expandedReadyOrder && (() => {
          const items = Array.isArray(expandedReadyOrder.items) ? expandedReadyOrder.items : [];
          return (
            <div style={{ marginTop: '16px', background: '#f8fafc', border: '1px solid #e2e8f0', borderRadius: '12px', padding: '16px' }}>
              <h5 style={{ margin: '0 0 10px', fontSize: '14px', fontWeight: 800, color: '#1e293b' }}>
                تفاصيل الطلب {expandedReadyOrder.order_number}
              </h5>
              <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: '12px', fontSize: '13px' }}>
                <div><strong>العميل:</strong> {expandedReadyOrder.customer_name}</div>
                <div><strong>الهاتف:</strong> {expandedReadyOrder.customer_phone}</div>
                <div><strong>المحافظة:</strong> {expandedReadyOrder.governorate}</div>
                <div><strong>العنوان:</strong> {expandedReadyOrder.customer_address || 'غير محدد'}</div>
                <div><strong>المنطقة:</strong> {expandedReadyOrder.region || 'غير محدد'}</div>
                <div><strong>المبلغ المطلوب (COD):</strong> EGP {parseFloat(expandedReadyOrder.remaining_amount || 0).toFixed(2)}</div>
              </div>
              <div style={{ marginTop: '12px' }}>
                <strong>بنود الطلب بالتفصيل:</strong>
                <div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px', marginTop: '6px' }}>
                  {items.length === 0 ? <span style={{ color: '#888' }}>لا توجد بنود</span> : items.map((item, idx) => (
                    <span key={idx} style={{ background: '#fff', border: '1px solid #e2e8f0', borderRadius: '8px', padding: '6px 12px', fontSize: '12px', fontWeight: 500 }}>
                      {item.variant?.product?.name || item.product_name || item.name || 'صنف'} 
                      {item.variant?.color?.name ? ` [${item.variant.color.name}]` : ''}
                      {item.variant?.size?.name ? ` [${item.variant.size.name}]` : ''} 
                      <strong style={{ color: '#4f46e5', marginRight: '6px' }}>× {item.qty || 1}</strong>
                    </span>
                  ))}
                </div>
              </div>
            </div>
          );
        })()}
      </div>

      {/* ── Bulk Shipping Creation Modal ── */}
      {showCreate && (
        <div style={OVL}>
          <div style={{ ...MDL, width: '700px' }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '20px' }}>
              <h3 style={{ margin: 0 }}>إنشاء شحنة مباشرة للمحددة</h3>
              <button style={CLOSE_BTN} onClick={() => setShowCreate(false)}>×</button>
            </div>

            <div style={{ display: 'grid', gap: '12px', marginBottom: '16px' }}>
              <label style={LBL}>اختر شركة الشحن *</label>
              <select className="input-field" style={{ marginBottom: 0 }} value={createForm.shipping_company_id} onChange={e => setCreateForm(p => ({ ...p, shipping_company_id: e.target.value }))} disabled={carriersLoading}>
                <option value="">-- اختر شركة الشحن --</option>
                {companies.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}
              </select>
              {/* Commented out Bosta options:
              <label style={{ display: 'flex', alignItems: 'center', gap: '8px', cursor: 'pointer', fontSize: '13px', fontWeight: 700, color: '#92400e', padding: '12px', backgroundColor: '#fef3c7', border: '1px solid #fde68a', borderRadius: '10px' }}>
                <input type="checkbox" checked={createForm.use_bosta} onChange={e => setCreateForm(p => ({ ...p, use_bosta: e.target.checked }))} style={{ width: '16px', height: '16px' }} />
                شحن متكامل مع بوسطة (إنشاء البوليصة تلقائيا عن طريق API)
              </label>
              {createForm.use_bosta && (
                <select className="input-field" style={{ marginBottom: 0 }} value={createForm.bosta_package_type} onChange={e => setCreateForm(p => ({ ...p, bosta_package_type: e.target.value }))}>
                  {BOSTA_PACKAGE_TYPES.map(t => <option key={t} value={t}>{t}</option>)}
                </select>
              )}
              */}
            </div>

            <label style={LBL}>اختر الطلبات الجاهزة للشحن ({selectedOrders.size} محدد)</label>
            <div style={{ maxHeight: '300px', overflowY: 'auto', border: '1px solid var(--border)', borderRadius: '8px' }}>
              <table style={{ width: '100%', fontSize: '13px' }}>
                <thead style={{ position: 'sticky', top: 0, backgroundColor: '#f8fafc' }}>
                  <tr>
                    <th style={{ padding: '8px', width: '40px', textAlign: 'center' }}>
                      <input 
                        type="checkbox" 
                        checked={modalOrders.length > 0 && modalOrders.every(o => selectedOrders.has(o.id))} 
                        onChange={(e) => {
                          if (e.target.checked) {
                            setSelectedOrders(prev => {
                              const next = new Set(prev);
                              modalOrders.forEach(o => next.add(o.id));
                              return next;
                            });
                          } else {
                            setSelectedOrders(prev => {
                              const next = new Set(prev);
                              modalOrders.forEach(o => next.delete(o.id));
                              return next;
                            });
                          }
                        }} 
                      />
                    </th>
                    <th style={{ padding: '8px' }}>رقم الطلب</th>
                    <th style={{ padding: '8px' }}>العميل</th>
                    <th style={{ padding: '8px' }}>المحافظة</th>
                    <th style={{ padding: '8px' }}>المبلغ</th>
                  </tr>
                </thead>
                <tbody>
                  {modalOrders.map(order => (
                    <tr key={order.id} style={{ cursor: 'pointer', backgroundColor: selectedOrders.has(order.id) ? '#eef2ff' : '' }} onClick={() => toggleOrder(order.id)}>
                      <td style={{ padding: '8px', textAlign: 'center' }}><input type="checkbox" checked={selectedOrders.has(order.id)} readOnly /></td>
                      <td style={{ padding: '8px', fontFamily: 'monospace', fontWeight: 600 }}>{order.order_number}</td>
                      <td style={{ padding: '8px' }}>{order.customer_name}</td>
                      <td style={{ padding: '8px' }}>{order.governorate}</td>
                      <td style={{ padding: '8px', fontWeight: 700, color: '#dc2626' }}>EGP {parseFloat(order.remaining_amount || 0).toFixed(2)}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>

            <div style={{ display: 'flex', gap: '8px', justifyContent: 'flex-end', marginTop: '16px', alignItems: 'center' }}>
              {canExportReadySheet && (
                <button 
                  type="button"
                  className="btn" 
                  onClick={handleExportReadySheet} 
                  disabled={exportingExcel || !selectedOrders.size}
                  style={{ 
                    display: 'inline-flex', 
                    alignItems: 'center', 
                    gap: '6px', 
                    backgroundColor: '#059669', 
                    color: '#fff',
                    border: 'none',
                    marginRight: 'auto',
                    boxShadow: '0 4px 6px -1px rgba(5, 150, 105, 0.2)'
                  }}
                >
                  <FileSpreadsheet size={14} /> {exportingExcel ? 'جاري التصدير...' : `تصدير الشيت للمحددة (${selectedOrders.size})`}
                </button>
              )}
              <button className="btn btn-secondary" onClick={() => setShowCreate(false)}>إلغاء</button>
              <button className="btn" disabled={saving || !selectedOrders.size} onClick={handleCreate}>
                {saving ? 'جاري الإنشاء...' : `إنشاء شحنة (${selectedOrders.size} طلب)`}
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Floating Action Bar for Bulk Shipment */}
      {selectedOrders.size > 0 && (
        <div style={{
          position: 'fixed',
          bottom: '24px',
          right: '50%',
          transform: 'translateX(50%)',
          zIndex: 99,
          backgroundColor: '#fff',
          borderRadius: '12px',
          boxShadow: '0 10px 25px -5px rgba(0, 0, 0, 0.15), 0 8px 10px -6px rgba(0, 0, 0, 0.15)',
          border: '1px solid #cbd5e1',
          padding: '12px 24px',
          display: 'flex',
          alignItems: 'center',
          gap: '16px',
        }}>
          <span style={{ fontSize: '13px', fontWeight: 700, color: 'var(--text-muted)' }}>
            تم تحديد <strong style={{ color: '#4f46e5', fontSize: '15px' }}>{selectedOrders.size}</strong> طلب
          </span>
          <button 
            className="btn btn-primary" 
            onClick={() => {
              setModalOrders(readyOrders.filter(o => selectedOrders.has(o.id)));
              setShowCreate(true);
            }} 
            style={{ 
              display: 'inline-flex', 
              alignItems: 'center', 
              gap: '6px', 
              backgroundColor: '#4f46e5', 
              color: '#fff',
              border: 'none',
              padding: '8px 16px',
              borderRadius: '8px',
              fontWeight: 600,
              boxShadow: '0 4px 6px -1px rgba(79, 70, 229, 0.2)'
            }}
          >
            <Package size={14} /> إنشاء شحنة جماعية للمحددة
          </button>
          <button 
            className="btn btn-secondary" 
            onClick={() => setSelectedOrders(new Set())}
            style={{ padding: '8px 12px', fontSize: '12px' }}
          >
            إلغاء التحديد
          </button>
        </div>
      )}
    </div>
  );
}

const choiceStyle = (active) => ({
  padding: '10px',
  borderRadius: '10px',
  cursor: 'pointer',
  border: `2px solid ${active ? '#6366f1' : '#e2e8f0'}`,
  backgroundColor: active ? '#eef2ff' : '#fff',
  color: active ? '#4338ca' : '#64748b',
  fontWeight: 700,
  fontSize: '14px',
  display: 'inline-flex',
  alignItems: 'center',
  justifyContent: 'center',
  gap: '6px',
});

const OVL = { position: 'fixed', inset: 0, backgroundColor: 'rgba(0,0,0,0.5)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 1000 };
const MDL = { backgroundColor: '#fff', borderRadius: '12px', padding: '28px', maxHeight: '90vh', overflowY: 'auto', boxShadow: '0 20px 60px rgba(0,0,0,0.2)' };
const LBL = { fontSize: '12px', fontWeight: 600, display: 'block', marginBottom: '4px', color: '#444' };
const CLOSE_BTN = { background: 'none', border: 'none', cursor: 'pointer', fontSize: '22px', color: '#888' };
