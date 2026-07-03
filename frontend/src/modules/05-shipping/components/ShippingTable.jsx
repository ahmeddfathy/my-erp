import React, { useRef } from 'react';
import { Printer, Copy } from 'lucide-react';
import {
  STATUS_STYLE,
  ORDER_STATUS_LABELS,
  ORDER_STATUS_COLORS,
} from '../shippingConstants';

const ShippingTable = ({
  loading,
  filteredShipments = [],
  selected,
  toggleAll,
  toggleSelect,
  waybillValues,
  handleWaybillChange,
  handleSaveWaybill,
  savingWaybill,
  openStatusModal,
  handleCancel,
  handlePrintBostaAwb,
  handleShowDetail,
  handleCopyText,
  page,
  totalPages,
  fetchShipments,
}) => {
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

  const getShipmentDisplayItems = (s) => {
    const order = s.order;
    if (!order) return [];
    const normalizedBostaType = String(s.bosta_type || '').toUpperCase();
    const isReturn = ['refund', 'refunded', 'returned', 'return_approved', 'return_completed', 'not_delivered_return'].includes(order.current_status)
      || ['RETURN', 'CUSTOMER_RETURN_PICKUP', 'CRP'].includes(normalizedBostaType);

    if (isReturn) {
      const activeReturn = order.returns?.find(r => ['approved', 'completed', 'failed', 'pickup_failed'].includes(r.status));
      if (activeReturn && activeReturn.items) {
        return activeReturn.items.map(item => ({
          name: item.variant?.product?.name || item.product_name || 'صنف',
          color: item.variant?.color?.name,
          size: item.variant?.size?.name,
          qty: item.quantity,
          isReturnItem: true,
        }));
      }
    }

    const isExchange = ['exchange', 'exchange_approved', 'exchange_completed'].includes(order.current_status)
      || ['EXCHANGE', 'EXC'].includes(normalizedBostaType);

    if (isExchange) {
      const activeExchange = order.exchanges?.find(e => ['approved', 'completed', 'failed'].includes(e.status));
      if (activeExchange && activeExchange.items) {
        return activeExchange.items
          .filter(item => item.direction === 'returned')
          .map(item => ({
            name: item.variant?.product?.name || item.product_name || 'صنف',
            color: item.variant?.color?.name,
            size: item.variant?.size?.name,
            qty: item.qty,
            isReturnItem: true,
          }));
      }
    }

    return (order.items || []).map(item => ({
      name: item.variant?.product?.name || item.product_name || 'صنف',
      color: item.variant?.color?.name,
      size: item.variant?.size?.name,
      qty: item.qty || 1,
      isReturnItem: false,
    }));
  };

  if (loading) {
    return [...Array(4)].map((_, i) => <div key={i} className="skeleton" style={{ height: '44px', marginBottom: '8px' }} />);
  }

  if (filteredShipments.length === 0) {
    return <div style={{ textAlign: 'center', padding: '48px', color: 'var(--text-muted)' }}>لا توجد شحنات.</div>;
  }

  return (
    <>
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
              <th>
                <input
                  type="checkbox"
                  checked={selected.size === filteredShipments.length && filteredShipments.length > 0}
                  onChange={toggleAll}
                />
              </th>
              <th>نوع الشحنة</th>
              <th>الشحنة (البوليصة)</th>
              <th>الحالة (شحنة / طلب)</th>
              <th>الطلب والعميل</th>
              <th>المنتجات</th>
              <th>شركة الشحن / المندوب</th>
              <th>التكلفة والـ COD</th>
              <th>تفاصيل بوسطة والتواريخ</th>
              <th>الإجراءات</th>
            </tr>
          </thead>
          <tbody>
            {filteredShipments.map(s => {
              const st = STATUS_STYLE[s.status] || STATUS_STYLE.created;
              const isBosta = s.type === 'integrated' || s.link_source === 'bosta_external' || s.bosta_id || s.bosta_tracking_number || (s.company?.name || '').toLowerCase().includes('bosta');
              const bostaTrackingNumber = s.bosta_tracking_number || (isBosta ? (s.waybill_number || s.external_waybill) : null);
              const canPrintBostaAwb = Boolean(bostaTrackingNumber);
              
              let typeBadgeBg = '#f1f5f9';
              let typeBadgeCol = '#475569';
              let typeBadgeText = 'يدوي / مندوب';
              
              if (s.type === 'integrated') {
                typeBadgeBg = '#e0f2fe';
                typeBadgeCol = '#0369a1';
                typeBadgeText = 'بوسطة متكامل';
              } else if (s.link_source === 'bosta_external') {
                typeBadgeBg = '#ede9fe';
                typeBadgeCol = '#6d28d9';
                typeBadgeText = 'بوسطة خارجي';
              } else if (s.shipping_company_id) {
                const isCompanyBosta = (s.company?.name || '').toLowerCase().includes('bosta');
                if (isCompanyBosta) {
                  typeBadgeBg = '#fee2e2';
                  typeBadgeCol = '#991b1b';
                  typeBadgeText = 'بوسطة يدوي';
                } else {
                  typeBadgeBg = '#fef3c7';
                  typeBadgeCol = '#d97706';
                  typeBadgeText = s.company?.name ? `شركة (${s.company.name})` : 'شركة شحن';
                }
              } else if (s.delegate_id) {
                typeBadgeBg = '#dcfce7';
                typeBadgeCol = '#15803d';
                typeBadgeText = 'مندوب خاص';
              }

              const orderStatusLabel = s.order ? (ORDER_STATUS_LABELS[s.order.current_status] || s.order.current_status) : '—';
              const orderStatusCol = s.order ? (ORDER_STATUS_COLORS[s.order.current_status] || '#475569') : '#475569';

              const normalizedBostaType = String(s.bosta_type || '').toUpperCase();
              const isReturnPickupShipment = s.type === 'return' || s.link_source === 'return' || ['RETURN', 'CUSTOMER_RETURN_PICKUP', 'CRP'].includes(normalizedBostaType);
              const returnPickupStatusLabels = {
                created: 'طلب استرجاع جديد',
                in_transit: 'قيد استلام المرتجع',
                out_for_delivery: 'المندوب متجه للعميل',
                delivered: 'استرجاع ناجح',
                exception: ' NDR / تعذر الاستلام',
                failed: 'فشل استرجاع',
              };
              const isExchangeShipment = s.type === 'exchange' || s.link_source === 'exchange'
                || s.order?.source === 'exchange'
                || s.order?.order_number?.startsWith('EXC-')
                || normalizedBostaType.startsWith('EXCHANGE')
                || ['EXC'].includes(normalizedBostaType);
              const exchangeStatusLabels = {
                created: 'طلب استبدال جديد',
                in_transit: 'استبدال قيد التنفيذ',
                out_for_delivery: 'المندوب متجه للعميل',
                delivered: 'استبدال ناجح',
                exception: 'NDR / تعذر الاستبدال',
                failed: 'فشل استبدال (مرتجع)',
                returned: 'فشل استبدال (مرتجع)',
              };
              const shipmentStatusLabel = isReturnPickupShipment
                ? (returnPickupStatusLabels[s.status] || st.label)
                : isExchangeShipment
                  ? (exchangeStatusLabels[s.status] || st.label)
                  : st.label;

              const itemsList = getShipmentDisplayItems(s);

              return (
                <tr 
                  key={s.id}
                  style={{
                    backgroundColor: selected.has(s.id) ? '#eef2ff' : 'transparent',
                    transition: 'background-color 0.15s',
                  }}
                >
                  <td 
                    onClick={() => toggleSelect(s.id)}
                    style={{ cursor: 'pointer', textAlign: 'center', width: '45px' }}
                  >
                    <input 
                      type="checkbox" 
                      checked={selected.has(s.id)} 
                      readOnly
                      style={{ cursor: 'pointer' }}
                    />
                  </td>
                  
                  <td>
                    <span style={{ backgroundColor: typeBadgeBg, color: typeBadgeCol, padding: '3px 8px', borderRadius: '4px', fontSize: '10.5px', fontWeight: 700, whiteSpace: 'nowrap' }}>
                      {typeBadgeText}
                    </span>
                    {(() => {
                      if (!s.order) return null;
                      const oStatus = s.order.current_status;
                      const isExchange = ['exchange', 'exchange_approved', 'exchange_completed'].includes(oStatus)
                        || ['EXCHANGE', 'EXC'].includes(normalizedBostaType);
                      const isReturn = ['refund', 'refunded', 'returned', 'return_approved', 'return_completed', 'not_delivered_return'].includes(oStatus)
                        || ['RETURN', 'CUSTOMER_RETURN_PICKUP', 'CRP'].includes(normalizedBostaType);
                      
                      if (isExchange) {
                        return (
                          <div style={{ marginTop: '5px' }}>
                            <span style={{ backgroundColor: '#fff7ed', color: '#c2410c', border: '1px solid #fed7aa', padding: '2px 6px', borderRadius: '4px', fontSize: '9.5px', fontWeight: 800, display: 'inline-block', whiteSpace: 'nowrap' }}>
                              🔁 استبدال
                            </span>
                          </div>
                        );
                      } else if (isReturn) {
                        return (
                          <div style={{ marginTop: '5px' }}>
                            <span style={{ backgroundColor: '#fff1f2', color: '#be123c', border: '1px solid #fecaca', padding: '2px 6px', borderRadius: '4px', fontSize: '9.5px', fontWeight: 800, display: 'inline-block', whiteSpace: 'nowrap' }}>
                              ↩️ استرجاع
                            </span>
                          </div>
                        );
                      } else {
                        return (
                          <div style={{ marginTop: '5px' }}>
                            <span style={{ backgroundColor: '#f0fdf4', color: '#16a34a', border: '1px solid #bbf7d0', padding: '2px 6px', borderRadius: '4px', fontSize: '9.5px', fontWeight: 800, display: 'inline-block', whiteSpace: 'nowrap' }}>
                              📦 شحنة جديدة
                            </span>
                          </div>
                        );
                      }
                    })()}
                  </td>
                  
                  <td>
                    <div style={{ display: 'flex', flexDirection: 'column', gap: '5px' }}>
                      <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
                        <input
                          type="text"
                          className="input-field"
                          style={{
                            margin: 0,
                            padding: '4px 8px',
                            fontSize: '12px',
                            width: '120px',
                            height: '28px',
                            borderRadius: '4px',
                            fontFamily: 'monospace',
                            borderColor: '#cbd5e1',
                          }}
                          defaultValue={waybillValues[s.id] !== undefined ? waybillValues[s.id] : (s.waybill_number || '')}
                          onChange={(e) => handleWaybillChange(s.id, e.target.value)}
                          onKeyDown={(e) => {
                            if (e.key === 'Enter') {
                              handleSaveWaybill(s.id);
                            }
                          }}
                          placeholder="رقم البوليصة"
                        />
                        {waybillValues[s.id] !== undefined && waybillValues[s.id] !== (s.waybill_number || '') && (
                          <button
                            className="btn btn-primary"
                            style={{ padding: '0 8px', height: '28px', borderRadius: '4px', fontSize: '11px', whiteSpace: 'nowrap' }}
                            onClick={() => handleSaveWaybill(s.id)}
                            disabled={savingWaybill === s.id}
                          >
                            {savingWaybill === s.id ? '...' : 'حفظ'}
                          </button>
                        )}
                      </div>
                      <div style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '11px' }}>
                        {!s.waybill_number && !s.bosta_tracking_number ? (
                          <span style={{
                            backgroundColor: '#fffbeb',
                            color: '#b45309',
                            border: '1px solid #fef3c7',
                            padding: '2px 8px',
                            borderRadius: '4px',
                            fontSize: '10.5px',
                            fontWeight: 800,
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '4px',
                          }}>
                            ⏳ في انتظار البوليصة
                          </span>
                        ) : (
                          isBosta && bostaTrackingNumber && (
                            <a
                              href={`https://bosta.co/tracking-shipment?trackNumber=${bostaTrackingNumber}`}
                              target="_blank"
                              rel="noreferrer"
                              style={{ color: '#0284c7', textDecoration: 'none', fontWeight: 600, display: 'inline-flex', alignItems: 'center', gap: '2px' }}
                            >
                              🔗 تتبع بوسطة
                            </a>
                          )
                        )}
                      </div>
                    </div>
                  </td>
                  
                  <td>
                    <div style={{ display: 'flex', flexDirection: 'column', gap: '4px', fontSize: '11px' }}>
                      <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
                        <span style={{ fontSize: '10px', color: '#64748b' }}>شحنة:</span>
                        <span style={{ backgroundColor: st.bg, color: st.col, padding: '2px 6px', borderRadius: '4px', fontSize: '10px', fontWeight: 700 }}>
                          {shipmentStatusLabel}
                        </span>
                      </div>
                      {s.order && (
                        <div style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
                          <span style={{ fontSize: '10px', color: '#64748b' }}>طلب:</span>
                          <span style={{ backgroundColor: `${orderStatusCol}12`, color: orderStatusCol, padding: '2px 6px', borderRadius: '4px', fontSize: '10px', fontWeight: 700 }}>
                            {orderStatusLabel}
                          </span>
                        </div>
                      )}
                    </div>
                  </td>

                  <td>
                    <div style={{ fontSize: '13px', display: 'flex', flexDirection: 'column', gap: '4px', minWidth: '150px' }}>
                      <div style={{ display: 'flex', gap: '6px', alignItems: 'center', whiteSpace: 'nowrap' }}>
                        <span style={{ fontSize: '10.5px', color: '#64748b', fontWeight: 500 }}>أوردر:</span>
                        {s.order?.order_number ? (
                          <span 
                            onClick={() => handleCopyText(s.order.order_number)}
                            style={{ 
                              fontFamily: 'monospace', 
                              fontWeight: 700, 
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
                              whiteSpace: 'nowrap',
                            }}
                            title="اضغط لنسخ رقم الطلب"
                          >
                            {s.order.order_number}
                            <Copy size={9} style={{ color: '#8b5cf6' }} />
                          </span>
                        ) : (
                          <span>—</span>
                        )}
                      </div>
                      <div style={{ fontWeight: 700, color: '#1e293b', fontSize: '12.5px', whiteSpace: 'nowrap' }}>
                        <span onClick={() => handleShowDetail(s.id)} style={{ cursor: 'pointer', textDecoration: 'underline' }}>
                          👤 {s.order?.customer_name || '—'}
                        </span>
                      </div>
                      <div style={{ fontSize: '11.5px', color: '#475569', display: 'flex', flexDirection: 'column', gap: '2px' }}>
                        <span style={{ direction: 'ltr', textAlign: 'right' }}>📞 {s.order?.customer_phone || '—'}</span>
                        <span>📍 {s.governorate}</span>
                      </div>
                    </div>
                  </td>
                  <td>
                    {itemsList && itemsList.length > 0 ? (
                      <div style={{
                        fontSize: '10.5px',
                        color: '#4b5563',
                        padding: '4px 6px',
                        backgroundColor: '#f8fafc',
                        border: '1px dashed #cbd5e1',
                        borderRadius: '5px',
                        maxWidth: '300px',
                        minWidth: '180px',
                        lineHeight: '1.3',
                      }}>
                        {itemsList.map((item, idx) => (
                          <div key={idx} style={{
                            display: 'flex',
                            justifyContent: 'space-between',
                            gap: '8px',
                            alignItems: 'center',
                            marginBottom: idx < itemsList.length - 1 ? '4px' : 0,
                            padding: item.isReturnItem ? '4px 8px' : '2px 0',
                            backgroundColor: item.isReturnItem ? '#fef2f2' : 'transparent',
                            border: item.isReturnItem ? '1px dashed #fca5a5' : 'none',
                            borderRadius: item.isReturnItem ? '6px' : '0',
                          }}>
                            <span style={{ 
                              wordBreak: 'break-word',
                              color: item.isReturnItem ? '#991b1b' : 'inherit',
                              fontWeight: item.isReturnItem ? 600 : 'normal',
                            }} title={item.name}>
                              {item.isReturnItem ? '↩️ ' : '• '}
                              {item.name}
                              {item.color ? ` - ${item.color}` : ''}
                              {item.size ? ` - ${item.size}` : ''}
                            </span>
                            <span style={{ fontWeight: 700, color: item.isReturnItem ? '#dc2626' : '#1e293b', flexShrink: 0, whiteSpace: 'nowrap' }}>×{item.qty}</span>
                          </div>
                        ))}
                      </div>
                    ) : (
                      <span style={{ color: '#94a3b8' }}>—</span>
                    )}
                  </td>
                  
                  <td>
                    <div style={{ fontSize: '12px' }}>
                      {s.company?.name ? (
                        <span style={{ display: 'inline-flex', alignItems: 'center', gap: '4px', padding: '3px 8px', backgroundColor: '#f1f5f9', borderRadius: '6px', fontWeight: 600, color: '#334155' }}>
                          🏢 {s.company.name}
                        </span>
                      ) : s.delegate?.name ? (
                        <span style={{ display: 'inline-flex', alignItems: 'center', gap: '4px', padding: '3px 8px', backgroundColor: '#ecfdf5', borderRadius: '6px', fontWeight: 600, color: '#047857' }}>
                          🛵 {s.delegate.name}
                        </span>
                      ) : (
                        <span style={{ color: '#94a3b8' }}>—</span>
                      )}
                    </div>
                  </td>
                  
                  <td>
                    <div style={{ display: 'flex', flexDirection: 'column', gap: '2px', fontSize: '11.5px' }}>
                      <div style={{ color: '#16a34a', fontWeight: 700 }}>
                        <span style={{ color: '#64748b', fontWeight: 500, fontSize: '10.5px' }}>التحصيل: </span>
                        <span>EGP {parseFloat(s.order?.remaining_amount || 0).toFixed(2)}</span>
                      </div>
                      <div style={{ color: '#475569' }}>
                        <span style={{ color: '#64748b', fontSize: '10.5px' }}>الشحن: </span>
                        <span>EGP {parseFloat(s.shipping_cost || 0).toFixed(2)}</span>
                      </div>
                      {s.actual_cost !== null && parseFloat(s.actual_cost) !== parseFloat(s.shipping_cost || 0) && (
                        <div style={{ color: '#b91c1c', fontWeight: 600 }}>
                          <span style={{ color: '#64748b', fontSize: '10.5px' }}>الشحن الفعلي: </span>
                          <span>EGP {parseFloat(s.actual_cost).toFixed(2)}</span>
                        </div>
                      )}
                      {isBosta && s.bosta_cod !== null && parseFloat(s.bosta_cod) !== parseFloat(s.order?.remaining_amount || 0) && (
                        <div style={{ color: '#d97706', fontWeight: 600 }}>
                          <span>⚠️ COD بوسطة: </span>
                          <span>EGP {parseFloat(s.bosta_cod).toFixed(2)}</span>
                        </div>
                      )}
                    </div>
                  </td>
                  
                  <td>
                    <div style={{ fontSize: '11px', display: 'flex', flexDirection: 'column', gap: '2px', color: '#475569' }}>
                      {isBosta && (
                        <>
                          {s.provider_status_label && (
                            <div>
                              <span style={{ color: '#64748b', fontSize: '10.5px' }}>حالة بوسطة: </span>
                              <span style={{ fontWeight: 600 }}>{s.provider_status_label}</span>
                            </div>
                          )}
                          <div style={{ display: 'flex', gap: '8px' }}>
                            <span>محاولات: <strong>{s.bosta_attempts ?? 0}</strong></span>
                            {s.bosta_last_synced_at && (
                              <span style={{ fontSize: '9.5px', color: '#94a3b8' }}>
                                مزامنة: {new Date(s.bosta_last_synced_at).toLocaleTimeString('ar-EG', { hour: '2-digit', minute: '2-digit' })}
                              </span>
                            )}
                          </div>
                          {s.bosta_exception_reason && (
                            <div style={{ color: '#b91c1c', fontSize: '10.5px', fontWeight: 600 }}>
                              ⚠️ {s.bosta_exception_reason}
                            </div>
                          )}
                        </>
                      )}
                      <div style={{ fontSize: '9.5px', color: '#94a3b8', marginTop: '2px', display: 'flex', flexDirection: 'column' }}>
                        {s.delivered_at && <span>تسليم: {new Date(s.delivered_at).toLocaleDateString('ar-EG')}</span>}
                        {s.shipped_at && <span>شحن: {new Date(s.shipped_at).toLocaleDateString('ar-EG')}</span>}
                        {!s.delivered_at && !s.shipped_at && s.created_at && <span>إنشاء: {new Date(s.created_at).toLocaleDateString('ar-EG')}</span>}
                      </div>
                    </div>
                  </td>
                  
                  <td>
                    <div style={{ display: 'flex', gap: '6px', alignItems: 'center', whiteSpace: 'nowrap' }}>
                      {s.status !== 'collected' && (
                        <button className="btn btn-secondary" style={{ padding: '4px 8px', fontSize: '11px' }} onClick={() => openStatusModal(s)}>تحديث</button>
                      )}
                      {s.status === 'created' && (
                        <button className="btn btn-secondary" style={{ padding: '4px 8px', fontSize: '11px', color: '#dc2626' }} onClick={() => handleCancel(s)}>إلغاء</button>
                      )}
                      {isBosta && canPrintBostaAwb ? (
                        <button 
                          className="btn btn-secondary" 
                          style={{ padding: '6px', display: 'flex', alignItems: 'center', color: '#0284c7' }} 
                          onClick={() => handlePrintBostaAwb(s.id)} 
                          title="طباعة بوليصة بوسطة"
                        >
                          <Printer size={12} />
                        </button>
                      ) : (
                        <button 
                          className="btn btn-secondary" 
                          style={{ padding: '6px', display: 'flex', alignItems: 'center' }} 
                          onClick={() => {
                            const win = window.open('', '_blank');
                            win.document.write(`<html><head><title>AWB-${s.waybill_number}</title><style>body{font-family:Arial;padding:40px;text-align:center}h1{font-size:40px}h2{font-size:24px;color:#333}</style></head><body><h1>AWB: ${s.waybill_number}</h1><h2>${s.order?.customer_name} - ${s.order?.customer_phone}</h2><p>${s.governorate} - ${s.order?.customer_address}</p><br/><svg id="bc"></svg><script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script><script>JsBarcode("#bc","${s.waybill_number}",{format:"CODE128",displayValue:true,fontSize:18});setTimeout(()=>window.print(),500);</script></body></html>`);
                            win.document.close();
                          }} 
                          title="طباعة بوليصة داخلية"
                        >
                          <Printer size={12} />
                        </button>
                      )}
                    </div>
                  </td>
                </tr>
              );
            })}
          </tbody>
        </table>
      </div>

      {totalPages > 1 && (
        <div style={{ display: 'flex', justifyContent: 'center', alignItems: 'center', gap: '8px', marginTop: '16px' }}>
          <button className="btn btn-secondary" disabled={page === 1} onClick={() => fetchShipments(page - 1)} style={{ padding: '6px 12px' }}>‹</button>
          <span style={{ fontSize: '13px', color: 'var(--text-muted)' }}>صفحة {page} / {totalPages}</span>
          <button className="btn btn-secondary" disabled={page >= totalPages} onClick={() => fetchShipments(page + 1)} style={{ padding: '6px 12px' }}>›</button>
        </div>
      )}
    </>
  );
};

export default ShippingTable;
