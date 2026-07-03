import React from 'react';
import { User, Phone, Edit3, AlertTriangle, RefreshCcw } from 'lucide-react';
import {
  subCard,
  sectionH,
  LBL_MD,
} from '../orderDetailConstants';

const InfoRow = ({ label, value, icon }) => (
  <div style={{
    backgroundColor: '#f8fafc',
    border: '1px solid #e2e8f0',
    borderRadius: '12px',
    padding: '12px 16px',
    display: 'flex',
    flexDirection: 'column',
    gap: '6px',
    width: '100%',
    boxSizing: 'border-box'
  }}>
    <div style={{ display: 'flex', alignItems: 'center', gap: '6px', fontSize: '11px', fontWeight: 700, color: '#64748b' }}>
      {icon}<span>{label}</span>
    </div>
    <div style={{ fontSize: '14px', fontWeight: 850, color: '#1e293b', lineHeight: 1.35 }}>{value || '—'}</div>
  </div>
);

const CustomerInfoSection = ({
  order = {},
  showEditCustomer,
  setShowEditCustomer,
  customerForm,
  setCustomerForm,
  savingCustomer,
  handleSaveCustomer,
  openEditCustomer,
}) => {
  return (
    <section style={{ ...subCard, padding: '20px' }}>
      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '20px' }}>
        <h4 style={{ ...sectionH, fontSize: '16px' }}><User size={18} style={{ marginLeft: '10px', color: '#0ea5e9' }} /> بـيـانـات الـعـمـيـل</h4>
        {!showEditCustomer && <button onClick={openEditCustomer} className="btn-ghost" style={{ fontSize: '11px', fontWeight: 800 }}><Edit3 size={12} style={{ marginLeft: '4px' }} /> تـعـديـل</button>}
      </div>
      {showEditCustomer ? (
        <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '12px' }}>
            {[
              ['customer_name', 'الاسم الكامل'],
              ['customer_phone', 'رقم الهاتف'],
              ['governorate', 'المحافظة'],
              ['region', 'المنطقة'],
            ].map(([k, l]) => (
              <div key={k}>
                <label style={{ ...LBL_MD, fontSize: '12px' }}>{l}</label>
                <input className="input-field" style={{ margin: 0, borderRadius: '10px', padding: '8px 12px' }} value={customerForm[k] || ''} onChange={e => setCustomerForm(p => ({ ...p, [k]: e.target.value }))} />
              </div>
            ))}
          </div>
          <div>
            <label style={{ ...LBL_MD, fontSize: '12px' }}>العنوان التفصيلي</label>
            <textarea className="input-field" style={{ margin: 0, resize: 'vertical', borderRadius: '10px', padding: '8px 12px' }} rows={2} value={customerForm.customer_address || ''} onChange={e => setCustomerForm(p => ({ ...p, customer_address: e.target.value }))} />
          </div>
          <div style={{ display: 'flex', gap: '10px', justifyContent: 'flex-end', marginTop: '4px' }}>
            <button className="btn-secondary" style={{ padding: '6px 14px', fontSize: '12px' }} onClick={() => setShowEditCustomer(false)}>إلغاء</button>
            <button className="btn-magic" style={{ padding: '6px 14px', fontSize: '12px' }} onClick={handleSaveCustomer} disabled={savingCustomer}>{savingCustomer ? '...' : 'حـفـظ'}</button>
          </div>
        </div>
      ) : (
        <>
          {order.customer?.is_blacklisted && (
            <div style={{
              display: 'flex',
              alignItems: 'center',
              gap: '12px',
              backgroundColor: '#fee2e2',
              border: '1px solid #fca5a5',
              borderRadius: '12px',
              padding: '12px 16px',
              marginBottom: '16px',
              color: '#991b1b',
              fontSize: '13px',
              fontWeight: 600
            }}>
              <AlertTriangle size={18} color="#dc2626" />
              <div style={{ flex: 1 }}>
                <div style={{ fontWeight: 800, color: '#dc2626' }}>تنبيه: هذا العميل محظور!</div>
                {order.customer.blacklist_reason && (
                  <div style={{ fontSize: '11px', color: '#7f1d1d', marginTop: '2px' }}>
                    سبب الحظر: {order.customer.blacklist_reason}
                  </div>
                )}
              </div>
            </div>
          )}
          <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '16px' }}>
              <InfoRow label="اسم العميل" value={order.customer_name} icon={<User size={14} color="#64748b" />} />
              
              <div style={{
                backgroundColor: '#f8fafc',
                border: '1px solid #e2e8f0',
                borderRadius: '12px',
                padding: '12px 16px',
                display: 'flex',
                flexDirection: 'column',
                gap: '8px'
              }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '6px', fontSize: '11px', fontWeight: 700, color: '#64748b' }}>
                  <Phone size={14} color="#64748b" /> <span>أرقام التواصل</span>
                </div>
                <div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px' }}>
                  {(order.customer_phones?.length > 0 ? order.customer_phones : [{ number: order.customer_phone, type: 'primary' }]).map((p, idx) => (
                    <span key={idx} style={{ 
                      padding: '6px 12px', 
                      backgroundColor: '#ffffff', 
                      border: '1px solid #cbd5e1',
                      borderRadius: '8px',
                      fontWeight: 800, 
                      color: '#1e293b', 
                      fontSize: '13px'
                    }}>{p.number}</span>
                  ))}
                </div>
              </div>
            </div>

            <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
              <InfoRow label="المحافظة" value={`${order.governorate || '—'} ${order.region ? `· ${order.region}` : ''}`} icon={<RefreshCcw size={14} color="#64748b" />} />
              <InfoRow label="العنوان الكامل" value={order.customer_address} icon={<Edit3 size={14} color="#64748b" />} />
            </div>
          </div>
        </>
      )}
    </section>
  );
};

export default CustomerInfoSection;
export { InfoRow };
