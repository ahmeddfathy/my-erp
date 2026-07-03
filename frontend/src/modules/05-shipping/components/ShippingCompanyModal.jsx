import React from 'react';
import { OVL, MDL, LBL } from '../shippingConstants';

const ShippingCompanyModal = ({
  showCompanyModal,
  setShowCompanyModal,
  companyForm,
  setCompanyForm,
  editCompany,
  saving,
  handleCompanySubmit,
}) => {
  if (!showCompanyModal) return null;

  return (
    <div style={OVL}>
      <div style={{ ...MDL, width: '560px' }}>
        <h3 style={{ margin: '0 0 16px' }}>{editCompany ? 'تعديل الشركة' : 'إضافة شركة شحن'}</h3>
        <form onSubmit={handleCompanySubmit}>
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '12px', marginBottom: '16px' }}>
            <div><label style={LBL}>الاسم *</label><input className="input-field" style={{ marginBottom: 0 }} required value={companyForm.name} onChange={e => setCompanyForm(p => ({ ...p, name: e.target.value }))} /></div>
            <div><label style={LBL}>الهاتف</label><input className="input-field" style={{ marginBottom: 0 }} value={companyForm.phone} onChange={e => setCompanyForm(p => ({ ...p, phone: e.target.value }))} /></div>
          </div>
          <div style={{ display: 'flex', gap: '8px', justifyContent: 'flex-end', marginTop: '16px' }}>
            <button type="button" className="btn btn-secondary" onClick={() => setShowCompanyModal(false)}>إلغاء</button>
            <button type="submit" className="btn" disabled={saving}>{saving ? 'جاري الحفظ…' : (editCompany ? 'حفظ' : 'إنشاء')}</button>
          </div>
        </form>
      </div>
    </div>
  );
};

export default ShippingCompanyModal;
