import React, { useState } from 'react';
import api from '../../config/api';
import { useToast } from '../../components/ToastNotification';
import { Package, Search, RotateCcw, X, AlertCircle, CheckCircle2 } from 'lucide-react';

export default function OrderReturnsModal({ onClose, onSuccess }) {
  const toast = useToast();
  const [identifier, setIdentifier] = useState('');
  const [loading, setLoading] = useState(false);
  const [orderInfo, setOrderInfo] = useState(null);
  const [error, setError] = useState('');
  
  // return_type options
  const [returnType, setReturnType] = useState('shipping_return');
  
  // State for tracking received quantities: { variant_id: qty }
  const [returnQtys, setReturnQtys] = useState({});

  const handleSearch = async (e) => {
    e.preventDefault();
    if (!identifier.trim()) return setError('يرجى إدخال رقم البوليصة أو الطلب');
    setLoading(true);
    setError('');
    setOrderInfo(null);
    try {
      const res = await api.get(`/returns/order-info?identifier=${encodeURIComponent(identifier.trim())}`);
      const data = res.data.order;
      setOrderInfo(data);
      
      // Auto-set the expected return quantities based on order items
      const initialQtys = {};
      (data.items || []).forEach(item => {
        initialQtys[item.variant_id] = item.qty;
      });
      setReturnQtys(initialQtys);

      if (data.suggested_return_type) {
        setReturnType(data.suggested_return_type);
      }



    } catch (err) {
      setError(err.response?.data?.message || 'لم يتم العثور على شحنة أو طلب بهذا الرقم');
    } finally {
      setLoading(false);
    }
  };

  const handleSubmit = async () => {
    if (!orderInfo) return;
    setLoading(true);
    setError('');

    // Prepare payload
    const itemsPayload = Object.entries(returnQtys)
      .map(([variantId, qty]) => ({ variant_id: Number(variantId), qty: Number(qty) }))
      .filter(i => i.qty > 0);

    if (itemsPayload.length === 0) {
      setLoading(false);
      return setError('يجب اختيار منتج واحد على الأقل للاسترجاع وتحديد الكمية المستلمة.');
    }

    try {
      const res = await api.post('/returns/process', {
        order_id: orderInfo.id,
        return_type: returnType,
        return_request_id: orderInfo.return_request_id,
        exchange_request_id: orderInfo.exchange_request_id,
        items: itemsPayload,
        notes: `استرجاع طلب #${orderInfo.order_number} (${returnType})`
      });
      
      toast.success(res.data?.message || 'تم استلام المرتجع وتحديث المخزون بنجاح');
      if (onSuccess) onSuccess();
    } catch (err) {
      setError(err.response?.data?.message || 'فشل معالجة المرتجع');
    } finally {
      setLoading(false);
    }
  };

  const handleQtyChange = (variantId, val) => {
    setReturnQtys(prev => ({
      ...prev,
      [variantId]: Number(val)
    }));
  };

  return (
    <div className="modal-overlay" style={{ position: 'fixed', inset: 0, backgroundColor: 'rgba(0,0,0,0.5)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 9999 }}>
      <div 
        className="modal-box hide-scrollbar"
        style={{ maxWidth: '600px', width: '100%', maxHeight: 'calc(100vh - 40px)', overflowY: 'auto', border: '1px solid #e2e8f0', borderRadius: '18px', background: '#fff', boxShadow: '0 18px 42px rgba(15,23,42,0.16)' }} 
        onClick={e => e.stopPropagation()}
      >
        <div className="modal-header" style={{ padding: '20px 24px', borderBottom: '1px solid #f1f5f9', display: 'flex', justifyContent: 'space-between', alignItems: 'center', background: '#f8fafc', borderTopLeftRadius: '18px', borderTopRightRadius: '18px' }}>
          <h3 style={{ margin: 0, fontSize: '18px', fontWeight: 800, display: 'flex', alignItems: 'center', gap: '8px', color: '#1e293b' }}>
            <RotateCcw size={22} style={{ color: '#4f46e5' }} /> تسجيل واستلام المرتجعات
          </h3>
          <button
            type="button"
            onClick={onClose}
            style={{ background: 'none', border: 'none', color: '#94a3b8', cursor: 'pointer', padding: '4px' }}
          >
            <X size={24} />
          </button>
        </div>

        <div style={{ padding: '24px' }}>
          {error && (
            <div style={{ padding: '12px', background: '#fef2f2', color: '#991b1b', borderRadius: '8px', marginBottom: '16px', display: 'flex', alignItems: 'center', gap: '8px', fontSize: '13px', fontWeight: 600 }}>
              <AlertCircle size={16} /> {error}
            </div>
          )}

          {/* Step 1: Search */}
          <form onSubmit={handleSearch} style={{ display: 'flex', gap: '12px', marginBottom: '24px' }}>
            <div style={{ flex: 1 }}>
              <label style={{ display: 'block', marginBottom: '6px', fontSize: '13px', fontWeight: 700, color: '#334155' }}>ابحث برقم البوليصة أو رقم الطلب</label>
              <div style={{ position: 'relative' }}>
                <Search size={16} style={{ position: 'absolute', right: '12px', top: '11px', color: '#94a3b8' }} />
                <input 
                  type="text" 
                  className="input-field" 
                  placeholder="أدخل الرقم هنا..." 
                  value={identifier} 
                  onChange={e => setIdentifier(e.target.value)}
                  style={{ paddingRight: '36px', marginBottom: 0 }}
                  autoFocus
                />
              </div>
            </div>
            <button 
              type="submit" 
              className="btn btn-primary" 
              disabled={loading || !identifier.trim()}
              style={{ alignSelf: 'flex-end', padding: '14px 20px' }}
            >
              {loading && !orderInfo ? 'جاري البحث...' : 'بحث'}
            </button>
          </form>

          {/* Step 2: Order Info & Return Processing */}
          {orderInfo && (
            <div style={{ animation: 'fadeIn 0.3s ease-out' }}>
              <div style={{ background: '#f8fafc', border: '1px solid #e2e8f0', borderRadius: '12px', padding: '16px', marginBottom: '20px' }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: '12px' }}>
                  <div>
                    <span style={{ fontSize: '12px', color: '#64748b', display: 'block' }}>رقم الطلب</span>
                    <strong style={{ fontSize: '15px', color: '#0f172a' }}>{orderInfo.order_number}</strong>
                  </div>
                  <div style={{ textAlign: 'left' }}>
                    <span style={{ fontSize: '12px', color: '#64748b', display: 'block' }}>العميل</span>
                    <strong style={{ fontSize: '14px', color: '#0f172a' }}>{orderInfo.customer_name}</strong>
                  </div>
                </div>

                <div style={{ display: 'grid', gap: '12px' }}>
                  <label style={{ fontSize: '13px', fontWeight: 700, color: '#334155' }}>نوع المرتجع</label>
                  <select 
                    className="input-field" 
                    value={returnType} 
                    onChange={e => setReturnType(e.target.value)}
                    style={{ marginBottom: 0, backgroundColor: '#f1f5f9', cursor: 'not-allowed', color: '#64748b' }}
                    disabled={true}
                  >
                    <option value="shipping_return">🚚 مرتجع شحن (فشل التوصيل / لم يستجب)</option>
                    <option value="customer_return">↩️ استرجاع من العميل (استلم وأرجع)</option>
                    <option value="exchange">🔄 استبدال</option>
                    <option value="other">⚠️ سبب آخر</option>
                  </select>
                </div>
              </div>

              <h4 style={{ fontSize: '14px', fontWeight: 800, marginBottom: '12px', color: '#1e293b', display: 'flex', alignItems: 'center', gap: '6px' }}>
                <Package size={16} /> المنتجات المطلوب إرجاعها للمخزن
              </h4>
              
              <div style={{ border: '1px solid #e2e8f0', borderRadius: '12px', overflow: 'hidden', marginBottom: '24px' }}>
                <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: '13px' }}>
                  <thead style={{ background: '#f1f5f9' }}>
                    <tr>
                      <th style={{ padding: '10px 12px', textAlign: 'right', color: '#475569', fontWeight: 600 }}>المنتج</th>
                      <th style={{ padding: '10px 12px', textAlign: 'center', color: '#475569', fontWeight: 600, width: '100px' }}>المتوقع رجوعه</th>
                      <th style={{ padding: '10px 12px', textAlign: 'center', color: '#475569', fontWeight: 600, width: '120px' }}>الكمية المستلمة</th>
                    </tr>
                  </thead>
                  <tbody>
                    {(orderInfo.items || []).map((item, idx) => {
                      const v = item.variant;
                      const label = v ? [v.product?.name, v.color?.name, v.size?.name].filter(Boolean).join(' - ') : (item.product_name || 'منتج غير معروف');
                      return (
                        <tr key={idx} style={{ borderTop: '1px solid #e2e8f0' }}>
                          <td style={{ padding: '10px 12px', fontWeight: 500, color: '#0f172a' }}>{label}</td>
                          <td style={{ padding: '10px 12px', textAlign: 'center', color: '#64748b' }}>{item.qty}</td>
                          <td style={{ padding: '10px 12px', textAlign: 'center' }}>
                            <input 
                              type="number" 
                              min="0"
                              max={item.qty}
                              className="input-field"
                              value={returnQtys[item.variant_id] ?? 0}
                              onChange={(e) => handleQtyChange(item.variant_id, e.target.value)}
                              style={{ width: '70px', height: '32px', marginBottom: 0, textAlign: 'center', margin: '0 auto' }}
                            />
                          </td>
                        </tr>
                      );
                    })}
                  </tbody>
                </table>
              </div>

              <div style={{ display: 'flex', justifyContent: 'flex-end', gap: '12px', borderTop: '1px solid #e2e8f0', paddingTop: '16px' }}>
                <button type="button" className="btn btn-secondary" onClick={onClose} disabled={loading}>إلغاء</button>
                <button type="button" className="btn btn-primary" onClick={handleSubmit} disabled={loading} style={{ background: '#4f46e5', borderColor: '#4f46e5', display: 'flex', alignItems: 'center', gap: '6px' }}>
                  {loading ? 'جاري التنفيذ...' : <><CheckCircle2 size={16} /> تأكيد استلام المرتجع</>}
                </button>
              </div>
            </div>
          )}
        </div>
      </div>
    </div>
  );
}
