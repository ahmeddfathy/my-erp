import React from 'react';
import { X, UserPlus } from 'lucide-react';
import {
  orderModalOverlay,
  orderModalShell,
  orderModalHeader,
  orderModalIconBox,
  orderModalCloseBtn,
  orderModalBody,
  orderModalActions,
  orderModalSecondaryBtn,
  orderModalPrimaryBtn,
} from '../orderDetailConstants';
import { dashboardRoleDisplayName } from '../../../utils/dashboardRole';

const AssignModal = ({
  showAssign,
  setShowAssign,
  assignUserId,
  setAssignUserId,
  users = [],
  assigning,
  handleAssign,
}) => {
  if (!showAssign) return null;

  return (
    <div style={orderModalOverlay}>
      <div style={orderModalShell}>
        <div style={orderModalHeader}>
          <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
            <span style={orderModalIconBox('#0ea5e9')}><UserPlus size={20} /></span>
            <div>
              <h3 style={{ margin: 0, fontSize: '18px', fontWeight: 900, color: '#0f172a' }}>تعيين مسؤول للطلب</h3>
              <div style={{ marginTop: '3px', fontSize: '12px', fontWeight: 700, color: '#64748b' }}>اختر موظف المتابعة المسؤول عن الطلب</div>
            </div>
          </div>
          <button type="button" onClick={() => setShowAssign(false)} style={orderModalCloseBtn}><X size={18} /></button>
        </div>
        <div style={orderModalBody}>
          <label style={{ fontSize: '13px', fontWeight: 700, display: 'block', marginBottom: '8px', color: '#1e293b' }}>اختر المسؤول</label>
          <select className="input-field" style={{ margin: 0, width: '100%', borderRadius: '12px', marginBottom: '24px', padding: '12px' }} value={assignUserId} onChange={e => setAssignUserId(e.target.value)}>
            <option value="">-- اختر المسـؤول --</option>
            {users.map(u => <option key={u.id} value={u.id}>{u.name} ({dashboardRoleDisplayName(u) || '—'})</option>)}
          </select>
          <div style={orderModalActions}>
            <button className="btn-secondary" style={orderModalSecondaryBtn} onClick={() => setShowAssign(false)}>إلغاء</button>
            <button className="btn-magic" style={orderModalPrimaryBtn('#0ea5e9')} onClick={handleAssign} disabled={assigning}>{assigning ? 'جاري التعيين...' : 'تأكيد التعيين'}</button>
          </div>
        </div>
      </div>
    </div>
  );
};

export default AssignModal;
