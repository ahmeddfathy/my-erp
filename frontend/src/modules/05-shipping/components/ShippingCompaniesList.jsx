import React from 'react';
import { Building2 } from 'lucide-react';

const ShippingCompaniesList = ({
  loading,
  companies = [],
  selectedCompanyId,
  setSelectedCompanyId,
  openCompanyModal,
}) => {
  if (loading) {
    return <div style={{ textAlign: 'center', padding: '40px', color: 'var(--text-muted)' }}>جاري التحميل...</div>;
  }

  if (companies.length === 0) {
    return <div style={{ textAlign: 'center', padding: '40px', color: 'var(--text-muted)' }}>لا توجد شركات شحن حتى الآن</div>;
  }

  const selectedCompany = companies.find(c => String(c.id) === String(selectedCompanyId)) || companies[0];

  return (
    <div style={{ display: 'flex', flexDirection: 'column', gap: '20px' }}>
      {/* Companies tab selector buttons */}
      <div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap', borderBottom: '1px solid #e2e8f0', paddingBottom: '12px' }}>
        {companies.map(co => (
          <button
            key={co.id}
            onClick={() => setSelectedCompanyId(String(co.id))}
            style={{
              padding: '8px 16px',
              borderRadius: '8px',
              border: 'none',
              fontWeight: 700,
              fontSize: '13px',
              cursor: 'pointer',
              backgroundColor: String(selectedCompany?.id) === String(co.id) ? '#4f46e5' : '#f1f5f9',
              color: String(selectedCompany?.id) === String(co.id) ? '#fff' : '#475569',
              display: 'inline-flex',
              alignItems: 'center',
              gap: '6px',
              transition: 'all 0.15s',
            }}
          >
            <Building2 size={14} />
            {co.name}
          </button>
        ))}
      </div>

      {/* Selected Company details and edit button */}
      {selectedCompany && (
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', backgroundColor: '#f8fafc', padding: '16px 20px', borderRadius: '12px', border: '1px solid #e2e8f0' }}>
          <div style={{ display: 'flex', gap: '24px', flexWrap: 'wrap' }}>
            <div>
              <span style={{ fontSize: '12px', color: '#64748b', display: 'block' }}>الاسم</span>
              <strong style={{ fontSize: '15px', color: '#1e293b' }}>{selectedCompany.name}</strong>
            </div>
            {selectedCompany.phone && (
              <div>
                <span style={{ fontSize: '12px', color: '#64748b', display: 'block' }}>الهاتف</span>
                <strong style={{ fontSize: '15px', color: '#1e293b' }}>{selectedCompany.phone}</strong>
              </div>
            )}
            <div>
              <span style={{ fontSize: '12px', color: '#64748b', display: 'block' }}>نوع الربط</span>
              <strong style={{ fontSize: '15px', color: '#1e293b' }}>
                {selectedCompany.is_bosta_account ? 'متكامل مع بوسطة' : 'شحن يدوي'}
              </strong>
            </div>
          </div>
          <button className="btn btn-secondary" style={{ padding: '8px 16px', fontSize: '13px' }} onClick={() => openCompanyModal(selectedCompany)}>
            تعديل البيانات
          </button>
        </div>
      )}
    </div>
  );
};

export default ShippingCompaniesList;
