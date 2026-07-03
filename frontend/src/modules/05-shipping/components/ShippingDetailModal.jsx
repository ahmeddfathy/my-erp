import React from 'react';
import api from '../../../config/api';
import {
  OVL,
  MDL,
  STATUS_STYLE,
} from '../shippingConstants';

const ShippingDetailModal = ({
  showDetail,
  setShowDetail,
  newWaybill,
  setNewWaybill,
  saving,
  setSaving,
  toast,
  fetchAll,
}) => {
  if (!showDetail) return null;

  const handleSaveWaybill = async () => {
    setSaving(true);
    try {
      const res = await api.put(`/shipments/${showDetail.id}`, { waybill_number: newWaybill });
      toast.success(res.data?.message || 'تم التحديث بنجاح');
      setShowDetail(res.data.shipment);
      fetchAll();
    } catch (err) {
      toast.error(err.response?.data?.message || err.response?.data?.error || 'فشل التحديث');
    } finally {
      setSaving(false);
    }
  };

  const detailsList = [
    ['الحالة', <span style={{ padding: '4px 12px', borderRadius: '20px', fontSize: '12px', fontWeight: 600, backgroundColor: (STATUS_STYLE[showDetail.status] || STATUS_STYLE.created).bg, color: (STATUS_STYLE[showDetail.status] || STATUS_STYLE.created).col }}>{(STATUS_STYLE[showDetail.status] || STATUS_STYLE.created).label}</span>],
    ['العميل', `${showDetail.order?.customer_name} — ${showDetail.order?.customer_phone}`],
    ['المحافظة', showDetail.governorate],
    ['العنوان', showDetail.order?.customer_address || '—'],
    ['النوع', showDetail.type === 'manual' ? 'مندوب خاص' : 'شركة شحن'],
    ['عبر', showDetail.delegate?.name || showDetail.company?.name || '—'],
    ['تكلفة الشحن', `EGP ${parseFloat(showDetail.shipping_cost || 0).toFixed(2)}`],
    ['التكلفة الفعلية', showDetail.actual_cost ? `EGP ${parseFloat(showDetail.actual_cost).toFixed(2)}` : '—'],
    ['رقم التتبع', showDetail.bosta_tracking_number || showDetail.waybill_number || showDetail.external_waybill || '—'],
    ['تاريخ الإنشاء', new Date(showDetail.created_at).toLocaleDateString('ar-EG')],
    ...(showDetail.provider_status_label ? [['حالة بوسطة الخام', showDetail.provider_status_label]] : []),
    ...(showDetail.bosta_attempts !== null && showDetail.bosta_attempts !== undefined ? [['عدد المحاولات', showDetail.bosta_attempts]] : []),
    ...(showDetail.bosta_exception_reason ? [['سبب المشكلة (NDR)', <span style={{ color: '#dc2626', fontWeight: 700 }}>{showDetail.bosta_exception_reason}</span>]] : []),
    ...(showDetail.bosta_cod !== null && showDetail.bosta_cod !== undefined ? [['COD من بوسطة', `EGP ${parseFloat(showDetail.bosta_cod).toFixed(2)}`]] : []),
    ...(showDetail.bosta_last_synced_at ? [['آخر مزامنة مع بوسطة', new Date(showDetail.bosta_last_synced_at).toLocaleString('ar-EG')]] : []),
    ...(showDetail.bosta_delivery_promise_date ? [['تاريخ وعد التسليم', new Date(showDetail.bosta_delivery_promise_date).toLocaleDateString('ar-EG')]] : []),
  ];

  return (
    <div style={OVL} onClick={() => setShowDetail(null)}>
      <div style={{ ...MDL, width: '600px' }} onClick={e => e.stopPropagation()}>
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '20px' }}>
          <h3 style={{ margin: 0 }}>تفاصيل الشحنة — <span style={{ fontFamily: 'monospace', color: '#4338ca' }}>{showDetail.waybill_number}</span></h3>
          <button style={{ background: 'none', border: 'none', cursor: 'pointer', fontSize: '20px', color: '#888' }} onClick={() => setShowDetail(null)}>✕</button>
        </div>
        <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '12px', marginBottom: '20px' }}>
          {detailsList.map(([label, val]) => (
            <div key={label} style={{ backgroundColor: '#f8fafc', borderRadius: '8px', padding: '10px 14px' }}>
              <div style={{ fontSize: '11px', color: '#888', marginBottom: '4px' }}>{label}</div>
              <div style={{ fontWeight: 600, fontSize: '14px' }}>{val}</div>
            </div>
          ))}
        </div>
        {showDetail.order?.items?.length > 0 && (
          <>
            <h4 style={{ margin: '0 0 10px', fontSize: '13px', color: '#475569' }}>بنود الطلب</h4>
            <div className="table-wrapper">
              <table>
                <thead>
                  <tr>
                    <th>المنتج</th>
                    <th>اللون</th>
                    <th>المقاس</th>
                    <th>الكمية</th>
                  </tr>
                </thead>
                <tbody>
                  {showDetail.order.items.map((it, i) => (
                    <tr key={i}>
                      <td style={{ fontWeight: 600 }}>{it.variant?.product?.name || '—'}</td>
                      <td>{it.variant?.color?.name || '—'}</td>
                      <td>{it.variant?.size?.name || '—'}</td>
                      <td style={{ fontWeight: 700 }}>{it.qty}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </>
        )}
        {showDetail.notes && <div style={{ marginTop: '16px', padding: '12px', backgroundColor: '#fef3c7', borderRadius: '8px', fontSize: '13px' }}><strong>ملاحظات:</strong> {showDetail.notes}</div>}
        
        {showDetail.type === 'manual' && (
          <div style={{ marginTop: '16px', padding: '14px', backgroundColor: '#f8fafc', borderRadius: '8px', border: '1px solid #e2e8f0' }}>
            <div style={{ fontWeight: 800, fontSize: '13px', color: '#1e293b', marginBottom: '10px' }}>تحديث رقم البوليصة</div>
            <div style={{ display: 'flex', gap: '8px' }}>
              <input 
                className="input-field" 
                style={{ marginBottom: 0, flex: 1 }} 
                placeholder="أدخل رقم البوليصة الجديد" 
                value={newWaybill} 
                onChange={e => setNewWaybill(e.target.value)} 
              />
              <button 
                className="btn" 
                style={{ padding: '0 16px', backgroundColor: '#4338ca', color: '#fff', fontWeight: 700, border: 'none', borderRadius: '8px', cursor: 'pointer' }}
                disabled={saving}
                onClick={handleSaveWaybill}
              >
                حفظ
              </button>
            </div>
          </div>
        )}
      </div>
    </div>
  );
};

export default ShippingDetailModal;
