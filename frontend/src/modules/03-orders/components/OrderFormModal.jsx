import React from 'react';
import { createPortal } from 'react-dom';
import { X } from 'lucide-react';
import {
  OVL,
  MDL,
  ERR,
  SUCC,
  LBL,
  GOVERNORATES,
} from '../ordersConstants';

const OrderFormModal = ({
  showModal,
  setShowModal,
  editOrder,
  modalError,
  customerLookupMsg,
  handleSubmit,
  orderForm,
  setOrderForm,
  stores,
  allVariants,
  saving,
  checkCustomerByPhone,
  addItem,
  removeItem,
  updateItem,
}) => {
  if (!showModal) return null;

  return createPortal(
    <div style={OVL}>
      <div className="hide-scrollbar" style={{ ...MDL, width: '820px' }}>
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '18px 20px', borderBottom: '1px solid #f1f5f9', flexShrink: 0 }}>
          <h3 style={{ margin: 0, fontSize: '16px', fontWeight: 800, color: '#0f172a' }}>{editOrder ? 'تعديل الطلب' : 'إنشاء طلب جديد'}</h3>
          <button type="button" onClick={() => setShowModal(false)} style={{ width: '28px', height: '28px', borderRadius: '8px', border: '1px solid #e2e8f0', background: '#f8fafc', color: '#94a3b8', cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '14px', lineHeight: 1, fontFamily: 'inherit' }} onMouseEnter={e => { e.currentTarget.style.background = '#fee2e2'; e.currentTarget.style.color = '#dc2626'; e.currentTarget.style.borderColor = '#fecaca'; }} onMouseLeave={e => { e.currentTarget.style.background = '#f8fafc'; e.currentTarget.style.color = '#94a3b8'; e.currentTarget.style.borderColor = '#e2e8f0'; }}>✕</button>
        </div>
        <div style={{ padding: '20px' }}>
          {modalError && <div style={ERR}>{modalError}</div>}
          {customerLookupMsg && <div style={SUCC}>{customerLookupMsg}</div>}
          <form onSubmit={handleSubmit}>
            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '12px' }}>
              <div><label style={LBL}>اسم العميل *</label><input className="input-field" style={{ marginBottom: 0 }} required value={orderForm.customer_name} onChange={e => setOrderForm(f => ({ ...f, customer_name: e.target.value }))} /></div>
              
              <div style={{ gridColumn: '1/-1' }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '8px' }}>
                  <label style={{ ...LBL, marginBottom: 0 }}>أرقام الهاتف *</label>
                  <button type="button" className="btn btn-secondary" style={{ padding: '2px 8px', fontSize: '11px' }} onClick={() => setOrderForm(f => ({ ...f, phones: [...f.phones, { number: '', type: 'secondary', is_whatsapp: false }] }))}>+ إضافة رقم</button>
                </div>
                {orderForm.phones.map((p, idx) => (
                  <div key={idx} style={{ display: 'flex', gap: '8px', marginBottom: '8px', alignItems: 'center' }}>
                    <input 
                      className="input-field" 
                      style={{ margin: 0, flex: 2 }} 
                      placeholder="رقم الهاتف" 
                      required 
                      value={p.number} 
                      onChange={e => {
                        const val = e.target.value;
                        const newP = [...orderForm.phones]; 
                        newP[idx].number = val; 
                        setOrderForm(f => ({ ...f, phones: newP }));
                        if (val.trim().length === 11) {
                          checkCustomerByPhone(val);
                        }
                      }}
                      onBlur={e => {
                        const val = e.target.value;
                        if (val.trim().length >= 10) {
                          checkCustomerByPhone(val);
                        }
                      }}
                    />
                    <select className="input-field" style={{ margin: 0, flex: 1, fontSize: '12px' }} value={p.type} onChange={e => {
                      const newP = [...orderForm.phones]; newP[idx].type = e.target.value; setOrderForm(f => ({ ...f, phones: newP }));
                    }}>
                      <option value="primary">أساسي</option>
                      <option value="secondary">ثانوي</option>
                      <option value="work">عمل</option>
                      <option value="home">منزل</option>
                    </select>
                    <label style={{ display: 'flex', alignItems: 'center', gap: '4px', fontSize: '11px', cursor: 'pointer', whiteSpace: 'nowrap' }}>
                      <input type="checkbox" checked={p.is_whatsapp} onChange={e => {
                        const newP = [...orderForm.phones]; newP[idx].is_whatsapp = e.target.checked; setOrderForm(f => ({ ...f, phones: newP }));
                      }} />
                      واتساب
                    </label>
                    {orderForm.phones.length > 1 && (
                      <button type="button" style={{ background: 'none', border: 'none', color: '#dc2626', cursor: 'pointer' }} onClick={() => setOrderForm(f => ({ ...f, phones: f.phones.filter((_, i) => i !== idx) }))}><X size={16} /></button>
                    )}
                  </div>
                ))}
              </div>

              <div><label style={LBL}>المحافظة</label><select className="input-field" style={{ marginBottom: 0 }} value={orderForm.governorate} onChange={e => setOrderForm(f => ({ ...f, governorate: e.target.value }))}><option value="">-- اختر المحافظة --</option>{GOVERNORATES.map(g => <option key={g} value={g}>{g}</option>)}</select></div>
              <div style={{ gridColumn: '1/-1' }}><label style={LBL}>العنوان</label><input className="input-field" style={{ marginBottom: 0 }} value={orderForm.customer_address} onChange={e => setOrderForm(f => ({ ...f, customer_address: e.target.value }))} /></div>
              <div>
                <label style={LBL}>المتجر *</label>
                <select className="input-field" style={{ marginBottom: 0 }} required value={orderForm.store_id} onChange={e => setOrderForm(f => ({ ...f, store_id: e.target.value }))}>
                  <option value="">-- اختر المتجر --</option>
                  {stores.map(s => <option key={s.id} value={s.id}>{s.name}</option>)}
                </select>
                {stores.length === 0 && <p style={{ fontSize: '10px', color: '#dc2626', marginTop: '4px' }}>⚠️ لا توجد متاجر معرفة في النظام</p>}
              </div>
            </div>
            
            {/* Items */}
            <h4 style={{ marginTop: '20px', marginBottom: '12px', fontSize: '14px', fontWeight: 700 }}>البنود</h4>
            {orderForm.items.map((item, i) => (
              <div key={i} style={{ display: 'flex', gap: '8px', marginBottom: '8px', alignItems: 'flex-end' }}>
                <select className="input-field" style={{ margin: 0, flex: 3 }} required value={item.variant_id} onChange={e => { const v = allVariants.find(x => String(x.id) === e.target.value); updateItem(i, 'variant_id', e.target.value); if (v) updateItem(i, 'unit_price', v.selling_price); }}>
                  <option value="">-- اختر المنتج (اللون - المقاس) --</option>
                  {allVariants.map(v => (
                    <option key={v.id} value={v.id}>
                      {v.productName} — {v.color?.name || 'بدون لون'} / {v.size?.name || 'بدون مقاس'} ({v.sku})
                    </option>
                  ))}
                </select>
                <input type="number" className="input-field" style={{ margin: 0, width: '70px' }} placeholder="الكمية" min="1" required value={item.qty} onChange={e => updateItem(i, 'qty', e.target.value)} />
                <div style={{ display: 'flex', flexDirection: 'column', gap: '4px', alignItems: 'center' }}>
                  <div style={{ position: 'relative' }}>
                    <input type="text" className="input-field" style={{ margin: 0, width: '120px', backgroundColor: '#f8fafc', color: '#64748b', cursor: 'not-allowed', textAlign: 'center', fontWeight: 700, padding: '10px 4px', direction: 'ltr' }} placeholder="السعر" readOnly value={item.unit_price} />
                    <div style={{ position: 'absolute', top: '-8px', right: '8px', backgroundColor: '#fff', padding: '0 4px', fontSize: '9px', color: '#94a3b8', fontWeight: 800 }}>سعر القطعة</div>
                  </div>
                  {item.variant_id && (
                    <div style={{ backgroundColor: '#f0fdf4', color: '#16a34a', padding: '2px 8px', borderRadius: '6px', fontSize: '11px', fontWeight: 900, border: '1px solid #bbf7d0', whiteSpace: 'nowrap' }}>
                      إجمالي: {(item.qty * (item.unit_price || 0)).toLocaleString()} EGP
                    </div>
                  )}
                </div>
                <button type="button" className="btn btn-secondary" style={{ padding: '8px', flexShrink: 0, marginBottom: item.variant_id ? '22px' : 0, borderRadius: '10px' }} onClick={() => removeItem(i)}><X size={16} /></button>
              </div>
            ))}
            <button type="button" className="btn btn-secondary" style={{ width: '100%', borderStyle: 'dashed', fontSize: '12px', marginBottom: '16px' }} onClick={addItem}>+ إضافة بند</button>

            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '12px', marginTop: '12px' }}>
              <div><label style={LBL}>الخصم (EGP)</label><input type="number" className="input-field" style={{ marginBottom: 0 }} min="0" step="0.01" value={orderForm.discount} onChange={e => setOrderForm(f => ({ ...f, discount: e.target.value }))} /></div>
              <div><label style={LBL}>الدفعة المقدمة (EGP)</label><input type="number" className="input-field" style={{ marginBottom: 0 }} min="0" step="0.01" value={orderForm.deposit} onChange={e => setOrderForm(f => ({ ...f, deposit: e.target.value }))} /></div>
              <div><label style={LBL}>سعر الشحن (EGP)</label><input type="number" className="input-field" style={{ marginBottom: 0 }} min="0" step="0.01" value={orderForm.shipping_cost} onChange={e => setOrderForm(f => ({ ...f, shipping_cost: e.target.value }))} /></div>
            </div>

            {/* Order Summary Summary */}
            <div style={{ marginTop: '24px', backgroundColor: '#f8fafc', borderRadius: '16px', padding: '20px', border: '1px solid #e2e8f0' }}>
              <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: '8px', fontSize: '13px', color: '#64748b', fontWeight: 600 }}>
                <span>إجمالي المنتجات:</span>
                <span style={{ color: '#1e293b' }}>EGP {orderForm.items.reduce((sum, item) => sum + (item.qty * (item.unit_price || 0)), 0).toLocaleString()}</span>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: '8px', fontSize: '13px', color: '#64748b', fontWeight: 600 }}>
                <span>إجمالي الخصومات:</span>
                <span style={{ color: '#dc2626' }}>- EGP {parseFloat(orderForm.discount || 0).toLocaleString()}</span>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: '8px', fontSize: '13px', color: '#64748b', fontWeight: 600 }}>
                <span>الدفعة المقدمة:</span>
                <span style={{ color: '#2563eb' }}>EGP {parseFloat(orderForm.deposit || 0).toLocaleString()}</span>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: '12px', paddingBottom: '12px', borderBottom: '1px dashed #cbd5e1', fontSize: '13px', color: '#64748b', fontWeight: 600 }}>
                <span>سعر الشحن:</span>
                <span style={{ color: '#0284c7' }}>EGP {parseFloat(orderForm.shipping_cost || 0).toLocaleString()}</span>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <span style={{ fontWeight: 800, color: '#1e293b', fontSize: '15px' }}>المبلغ المتبقي للتحصيل:</span>
                <div style={{ textAlign: 'left' }}>
                  <div style={{ fontSize: '22px', fontWeight: 900, color: '#16a34a' }}>
                    EGP {Math.max(0, orderForm.items.reduce((sum, item) => sum + (item.qty * (item.unit_price || 0)), 0) + parseFloat(orderForm.shipping_cost || 0) - (parseFloat(orderForm.discount || 0) + parseFloat(orderForm.deposit || 0))).toLocaleString()}
                  </div>
                </div>
              </div>
            </div>
            <label style={{ ...LBL, marginTop: '16px' }}>ملاحظات</label>
            <textarea className="input-field" rows={2} value={orderForm.notes} onChange={e => setOrderForm(f => ({ ...f, notes: e.target.value }))} style={{ resize: 'vertical' }} />
            <div style={{ display: 'flex', gap: '10px', justifyContent: 'flex-end', marginTop: '16px' }}>
              <button type="button" className="btn btn-secondary" onClick={() => setShowModal(false)}>إلغاء</button>
              <button type="submit" className="btn" disabled={saving}>{saving ? 'جاري الحفظ...' : (editOrder ? 'حفظ التغييرات' : 'إنشاء الطلب')}</button>
            </div>
          </form>
        </div>
      </div>
    </div>,
    document.body
  );
};

export default OrderFormModal;
