import React from 'react';
import { X, RefreshCcw } from 'lucide-react';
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
  orderStatusChoiceLabel,
} from '../orderDetailConstants';

const StatusChangeModal = ({
  showStatusChange,
  setShowStatusChange,
  newStatus,
  setNewStatus,
  followUpDate,
  setFollowUpDate,
  followUpNote,
  setFollowUpNote,
  changingStatus,
  handleStatusChange,
  statusOptions,
}) => {
  if (!showStatusChange) return null;

  return (
    <div style={orderModalOverlay}>
      <div style={orderModalShell}>
        <div style={orderModalHeader}>
          <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
            <span style={orderModalIconBox('#0ea5e9')}><RefreshCcw size={20} /></span>
            <div>
              <h3 style={{ margin: 0, fontSize: '18px', fontWeight: 900, color: '#0f172a' }}>تغيير حالة الطلب</h3>
              <div style={{ marginTop: '3px', fontSize: '12px', fontWeight: 700, color: '#64748b' }}>اختر الحالة التالية المتاحة لهذا الطلب</div>
            </div>
          </div>
          <button type="button" onClick={() => setShowStatusChange(false)} style={orderModalCloseBtn}><X size={18} /></button>
        </div>
        <div style={orderModalBody}>
          <label style={{ fontSize: '13px', fontWeight: 700, display: 'block', marginBottom: '8px', color: '#1e293b' }}>اختر الحالة الجديدة</label>
          <div style={{ marginBottom: '16px' }}>
            <select
              className="input-field"
              style={{ margin: 0, width: '100%', borderRadius: '12px', padding: '12px', fontSize: '14px', fontWeight: 700, color: '#1e293b', cursor: 'pointer' }}
              value={newStatus}
              onChange={(e) => {
                setNewStatus(e.target.value);
                setFollowUpDate('');
                setFollowUpNote('');
              }}
            >
              <option value="">-- اختر الحالة --</option>
              {statusOptions.map((key) => (
                <option key={key} value={key}>
                  {orderStatusChoiceLabel(key)}
                </option>
              ))}
            </select>
          </div>
          {(newStatus === 'on_hold' || newStatus === 'postponed_by_customer') && (
            <div style={{ background: '#f8fafc', borderRadius: '14px', padding: '16px', marginBottom: '16px', border: '1px solid #e2e8f0' }}>
              <label style={{ fontSize: '12px', fontWeight: 700, display: 'block', marginBottom: '6px', color: '#475569' }}>📅 يوم المتابعة *</label>
              <input type="date" className="input-field" style={{ margin: 0, width: '100%', borderRadius: '10px', padding: '10px', marginBottom: '12px' }} value={followUpDate} onChange={e => setFollowUpDate(e.target.value)} required />
              <label style={{ fontSize: '12px', fontWeight: 700, display: 'block', marginBottom: '6px', color: '#475569' }}>ملاحظة (اختياري)</label>
              <input className="input-field" style={{ margin: 0, width: '100%', borderRadius: '10px', padding: '10px' }} placeholder="سبب الانتظار أو ملاحظة..." value={followUpNote} onChange={e => setFollowUpNote(e.target.value)} />
            </div>
          )}
          <div style={orderModalActions}>
            <button className="btn-secondary" style={orderModalSecondaryBtn} onClick={() => setShowStatusChange(false)}>إلغاء</button>
            <button className="btn-magic" style={orderModalPrimaryBtn('#0ea5e9')} onClick={handleStatusChange} disabled={changingStatus || ((newStatus === 'on_hold' || newStatus === 'postponed_by_customer') && !followUpDate)}>{changingStatus ? 'جاري الحفظ...' : 'تأكيد الحالة'}</button>
          </div>
        </div>
      </div>
    </div>
  );
};

export default StatusChangeModal;
