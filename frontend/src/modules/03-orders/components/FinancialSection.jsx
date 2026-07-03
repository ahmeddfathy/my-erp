import React from 'react';
import { DollarSign } from 'lucide-react';
import {
  subCard,
  sectionH,
  blockNumericScroll,
} from '../orderDetailConstants';

const FinancialSection = ({
  order = {},
  showEditFinancials,
  setShowEditFinancials,
  financialForm,
  setFinancialForm,
  savingFinancials,
  handleSaveFinancials,
  openEditFinancials,
  isAddingShippingInline,
  setIsAddingShippingInline,
  inlineShippingCost,
  setInlineShippingCost,
  isSavingInlineShipping,
  handleSaveInlineShipping,
}) => {
  return (
    <section style={{ ...subCard, padding: '20px' }}>
      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '20px' }}>
        <h4 style={{ ...sectionH, fontSize: '16px' }}>
          <DollarSign size={18} style={{ marginLeft: '10px', color: '#10b981' }} /> الـحـالـة الـمـالـيـة
        </h4>
        {!showEditFinancials && <button onClick={openEditFinancials} className="btn-ghost" style={{ fontSize: '11px', fontWeight: 800 }}><Edit3Icon /> تـعـديـل</button>}
      </div>
      {showEditFinancials ? (
        <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr 1fr', gap: '12px' }}>
            <label style={{ fontSize: '11px', fontWeight: 800, color: '#475569', display: 'flex', flexDirection: 'column', gap: '6px' }}>
              الخصم
              <input type="number" className="input-field" style={{ margin: 0, padding: '8px 12px', borderRadius: '10px' }} value={financialForm.discount_amount} onChange={e => setFinancialForm(p => ({ ...p, discount_amount: e.target.value }))} {...blockNumericScroll} />
            </label>
            <label style={{ fontSize: '11px', fontWeight: 800, color: '#475569', display: 'flex', flexDirection: 'column', gap: '6px' }}>
              الدفعة المقدمة
              <input type="number" className="input-field" style={{ margin: 0, padding: '8px 12px', borderRadius: '10px' }} value={financialForm.deposit_amount} onChange={e => setFinancialForm(p => ({ ...p, deposit_amount: e.target.value }))} {...blockNumericScroll} />
            </label>
            <label style={{ fontSize: '11px', fontWeight: 800, color: '#475569', display: 'flex', flexDirection: 'column', gap: '6px' }}>
              تكلفة الشحن
              <input type="number" className="input-field" style={{ margin: 0, padding: '8px 12px', borderRadius: '10px' }} value={financialForm.shipping_cost} onChange={e => setFinancialForm(p => ({ ...p, shipping_cost: e.target.value }))} {...blockNumericScroll} />
            </label>
          </div>
          <div style={{ display: 'flex', gap: '10px', justifyContent: 'flex-end' }}>
            <button className="btn-secondary" style={{ padding: '6px 14px', fontSize: '12px' }} onClick={() => setShowEditFinancials(false)}>إلغاء</button>
            <button className="btn-magic" style={{ padding: '6px 14px', fontSize: '12px' }} onClick={handleSaveFinancials} disabled={savingFinancials}>تحديث</button>
          </div>
        </div>
      ) : (
        <div style={{ display: 'flex', flexDirection: 'column', gap: '14px' }}>
          <div style={{ display: 'flex', flexDirection: 'column', gap: '10px', padding: '4px 0' }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '13px', color: '#475569', fontWeight: 700 }}>
              <span>إجمالي الطلب</span>
              <span style={{ fontWeight: 800, color: '#0f172a' }}>{parseFloat(order.total_amount || 0).toLocaleString()} EGP</span>
            </div>
            <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '13px', color: '#475569', fontWeight: 700 }}>
              <span>الخصومات</span>
              <span style={{ fontWeight: 800, color: '#ef4444' }}>-{parseFloat(order.discount_amount || 0).toLocaleString()} EGP</span>
            </div>
            <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '13px', color: '#475569', fontWeight: 700 }}>
              <span>المقدم</span>
              <span style={{ fontWeight: 800, color: '#10b981' }}>{parseFloat(order.deposit_amount || 0).toLocaleString()} EGP</span>
            </div>
            <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '13px', color: '#475569', fontWeight: 700 }}>
              <span>تكلفة الشحن</span>
              <span style={{ fontWeight: 800, color: '#0ea5e9' }}>{parseFloat(order.shipping_cost || 0).toLocaleString()} EGP</span>
            </div>
          </div>

          <div style={{ 
            padding: '16px 20px',
            borderRadius: '16px',
            background: parseFloat(order.remaining_amount) > 0 ? '#fffbeb' : '#f0fdf4',
            color: parseFloat(order.remaining_amount) > 0 ? '#b45309' : '#15803d',
            border: parseFloat(order.remaining_amount) > 0 ? '1px solid #fef3c7' : '1px solid #dcfce7',
            display: 'flex',
            justifyContent: 'space-between',
            alignItems: 'center',
            marginTop: '6px'
          }}>
            <div style={{ fontSize: '13px', fontWeight: 800 }}>المبلغ المتبقي للتحصيل</div>
            <div style={{ fontSize: '22px', fontWeight: 950 }}>{parseFloat(order.remaining_amount || 0).toLocaleString()} EGP</div>
          </div>

          {parseFloat(order.shipping_cost || 0) === 0 && (
            <div style={{
              marginTop: '6px',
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
                    placeholder="أدخل المبلغ..."
                    value={inlineShippingCost}
                    onChange={e => setInlineShippingCost(e.target.value)}
                    style={{ margin: 0, padding: '6px 10px', borderRadius: '8px', border: '1px solid #fed7aa', width: '100px', fontSize: '12px', fontWeight: 800 }}
                    {...blockNumericScroll}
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
        </div>
      )}
    </section>
  );
};

// Simple Edit Icon inline since Lucide Edit3 has import complexities sometimes
const Edit3Icon = () => (
  <svg stroke="currentColor" fill="none" strokeWidth="2" viewBox="0 0 24 24" strokeLinecap="round" strokeLinejoin="round" height="12" width="12" xmlns="http://www.w3.org/2000/svg" style={{ marginLeft: '4px' }}>
    <path d="M12 20h9"></path>
    <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path>
  </svg>
);

export default FinancialSection;
