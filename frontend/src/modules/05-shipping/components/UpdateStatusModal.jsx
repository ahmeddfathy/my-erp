import React from 'react';
import {
  OVL,
  MDL,
  LBL,
  STATUS_STYLE,
} from '../shippingConstants';

const UpdateStatusModal = ({
  showStatusModal,
  setShowStatusModal,
  statusForm,
  setStatusForm,
  saving,
  handleUpdateStatus,
}) => {
  if (!showStatusModal) return null;

  return (
    <div style={OVL}>
      <div style={{ ...MDL, width: '400px' }}>
        <h3 style={{ margin: '0 0 16px' }}>تحديث حالة الشحنة</h3>
        <form onSubmit={handleUpdateStatus}>
          <label style={LBL}>الحالة الجديدة *</label>
          <select className="input-field" required value={statusForm.status} onChange={e => setStatusForm(p => ({ ...p, status: e.target.value }))}>
            {['created', 'in_transit', 'out_for_delivery', 'delivered', 'returned', 'exception'].map(k => (
              <option key={k} value={k}>{(STATUS_STYLE[k] || {}).label || k}</option>
            ))}
          </select>
          <label style={LBL}>ملاحظات</label>
          <textarea className="input-field" rows={2} value={statusForm.notes} onChange={e => setStatusForm(p => ({ ...p, notes: e.target.value }))} style={{ resize: 'vertical' }} />
          <div style={{ display: 'flex', gap: '8px', justifyContent: 'flex-end' }}>
            <button type="button" className="btn btn-secondary" onClick={() => setShowStatusModal(false)}>إلغاء</button>
            <button type="submit" className="btn" disabled={saving}>{saving ? 'جاري الحفظ…' : 'تحديث'}</button>
          </div>
        </form>
      </div>
    </div>
  );
};

export default UpdateStatusModal;
