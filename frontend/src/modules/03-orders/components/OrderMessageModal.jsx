import React from 'react';
import { createPortal } from 'react-dom';
import { OVL, MDL } from '../ordersConstants';

const OrderMessageModal = ({
  msgModal,
  setMsgModal,
  msgLogs,
  msgLogsLoading,
  undoMessage,
}) => {
  if (!msgModal) return null;

  return createPortal(
    <div style={OVL} onClick={() => setMsgModal(null)}>
      <div onClick={e => e.stopPropagation()} style={{ ...MDL, width: '560px', maxHeight: '80vh' }}>
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '16px 20px', borderBottom: '1px solid #f1f5f9', flexShrink: 0 }}>
          <h3 style={{ margin: 0, fontSize: '15px', fontWeight: 800, color: '#0f172a' }}>
            💬 سجل رسايل الواتساب — {msgModal.orderNumber}
          </h3>
          <button onClick={() => setMsgModal(null)} style={{ width: '28px', height: '28px', borderRadius: '8px', border: '1px solid #e2e8f0', background: '#f8fafc', color: '#94a3b8', cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center' }}>✕</button>
        </div>
        <div className="hide-scrollbar" style={{ overflowY: 'auto', padding: '16px 20px', display: 'flex', flexDirection: 'column', gap: '12px' }}>
          {msgLogsLoading ? (
            [...Array(3)].map((_, i) => <div key={i} className="skeleton" style={{ height: '80px', borderRadius: '10px' }} />)
          ) : msgLogs.length === 0 ? (
            <div style={{ textAlign: 'center', color: '#94a3b8', padding: '40px', fontSize: '14px' }}>لا توجد رسايل مسجلة</div>
          ) : msgLogs.map(log => (
            <div key={log.id} style={{ backgroundColor: '#f8fafc', borderRadius: '12px', padding: '14px 16px', border: '1px solid #e2e8f0' }}>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '8px' }}>
                <span style={{ fontSize: '13px', fontWeight: 800, color: '#0f172a' }}>{log.template_name}</span>
                <span style={{ fontSize: '11px', color: '#94a3b8', fontWeight: 600 }}>
                  {new Date(log.created_at).toLocaleDateString('ar-EG', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' })}
                </span>
              </div>
              <div style={{ fontSize: '13px', color: '#334155', whiteSpace: 'pre-wrap', lineHeight: 1.6, backgroundColor: '#fff', padding: '10px 12px', borderRadius: '8px', border: '1px solid #f1f5f9' }}>
                {log.message_body}
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginTop: '8px' }}>
                <div style={{ fontSize: '11px', color: '#64748b', fontWeight: 600 }}>
                  {log.sender ? `بعتها: ${log.sender.name}` : ''}
                </div>
                {(() => {
                  const mins = Math.floor((Date.now() - new Date(log.created_at)) / 60000);
                  return mins <= 10 ? (
                    <button
                      onClick={() => undoMessage(log.id)}
                      style={{ fontSize: '11px', fontWeight: 700, color: '#ef4444', backgroundColor: '#fef2f2', border: '1px solid #fecaca', borderRadius: '6px', padding: '3px 10px', cursor: 'pointer' }}
                    >
                      ↩ تراجع
                    </button>
                  ) : null;
                })()}
              </div>
            </div>
          ))}
        </div>
      </div>
    </div>,
    document.body
  );
};

export default OrderMessageModal;
