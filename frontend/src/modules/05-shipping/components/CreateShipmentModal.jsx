import React from 'react';
import { Package } from 'lucide-react';
import {
  OVL,
  MDL,
  ERR,
  LBL,
  BOSTA_PACKAGE_TYPES,
} from '../shippingConstants';

const CreateShipmentModal = ({
  showCreate,
  setShowCreate,
  createForm,
  setCreateForm,
  createError,
  saving,
  carriersLoading,
  companies = [],
  integratedCompanies = [],
  handleCreateShipment,
}) => {
  if (!showCreate) return null;

  return (
    <div style={OVL}>
      <div style={MDL}>
        <h3 style={{ margin: '0 0 20px' }}>إنشاء شحنة</h3>
        {createError && <div style={ERR}>{createError}</div>}
        <form onSubmit={handleCreateShipment}>
          <div>
            <label style={LBL}>اختر شركة الشحن *</label>
            <select
              className="input-field"
              required
              value={createForm.shipping_company_id}
              onChange={e => setCreateForm(p => ({ ...p, shipping_company_id: e.target.value }))}
            >
              <option value="">-- اختر شركة --</option>
              {carriersLoading && <option value="" disabled>جاري تحميل الشركات...</option>}
              {(createForm.type === 'integrated' ? integratedCompanies : companies).map(c => (
                <option key={c.id} value={c.id}>{c.name}</option>
              ))}
            </select>
            {createForm.type === 'integrated' && createForm.shipping_company_id && (
              <div style={{ padding: '10px 12px', backgroundColor: '#fef3c7', border: '1px solid #fde68a', borderRadius: '10px', color: '#92400e', fontSize: '13px', fontWeight: 700, marginBottom: '12px' }}>
                شحن متكامل مع بوسطة - سيتم إنشاء البوليصة تلقائيًا من API
              </div>
            )}
            {createForm.type === 'integrated' && (
              <>
                <label style={LBL}>نوع الطرد (بوسطة)</label>
                <select
                  className="input-field"
                  value={createForm.bosta_package_type}
                  onChange={e => setCreateForm(p => ({ ...p, bosta_package_type: e.target.value }))}
                >
                  {BOSTA_PACKAGE_TYPES.map(o => (
                    <option key={o.value} value={o.value}>{o.label}</option>
                  ))}
                </select>
                <p style={{ fontSize: '12px', color: 'var(--text-muted)', marginTop: '-8px', marginBottom: '12px' }}>
                  مطلوب من API بوسطة — اختر حسب حجم الطلب الفعلي
                </p>
              </>
            )}
          </div>

          <label style={LBL}>ملاحظات</label>
          <textarea className="input-field" rows={2} value={createForm.notes} onChange={e => setCreateForm(p => ({ ...p, notes: e.target.value }))} style={{ resize: 'vertical' }} />

          <div style={{ display: 'flex', gap: '8px', justifyContent: 'flex-end', marginTop: '8px' }}>
            <button type="button" className="btn btn-secondary" onClick={() => setShowCreate(false)}>إلغاء</button>
            <button type="submit" className="btn" disabled={saving}>
              {saving ? 'جاري الإنشاء…' : <><Package size={14} /> إنشاء شحنة</>}
            </button>
          </div>
        </form>
      </div>
    </div>
  );
};

export default CreateShipmentModal;
