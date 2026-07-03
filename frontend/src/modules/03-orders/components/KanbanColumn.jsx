import React from 'react';
import { Package, Phone } from 'lucide-react';
import { STATUS_MAP } from '../ordersConstants';
import { getStatusFilterStatuses } from '../utils/orderHelpers';

const KanbanColumn = ({ stage, orders, navigate, filterStatus, search, openMsgModal }) => {
  const selectedStatuses = getStatusFilterStatuses(filterStatus);
  let statusesToRender = selectedStatuses.length
    ? stage.statuses.filter(s => selectedStatuses.includes(s))
    : stage.statuses;

  if (search) {
    statusesToRender = statusesToRender.filter(statusKey => {
      return orders.some(o => o.current_status === statusKey);
    });
  }

  if (statusesToRender.length === 0) return null;

  const stageOrders = orders.filter(o => statusesToRender.includes(o.current_status));
  const stageCount = stageOrders.length;

  return (
    <div
      key={stage.name}
      style={{
        display: 'flex',
        flexDirection: 'column',
        gap: '14px',
      }}
    >
      {/* Stage header */}
      <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '0 2px' }}>
        <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
          <div style={{ width: '5px', height: '20px', backgroundColor: stage.color, borderRadius: '3px' }} />
          <h3 style={{ margin: 0, fontSize: '15px', fontWeight: 800, color: '#0f172a' }}>{stage.name}</h3>
        </div>
        <span style={{ fontSize: '16px', fontWeight: 900, color: stage.color, background: `${stage.color}15`, padding: '4px 12px', borderRadius: '6px' }}>
          {stageCount}
        </span>
      </div>

      {/* Status columns inside the stage */}
      <div
        style={{
          display: 'grid',
          gridTemplateColumns: `repeat(${Math.min(statusesToRender.length, 3)}, minmax(0, 1fr))`,
          gap: '16px',
        }}
      >
        {statusesToRender.map(statusKey => {
          const statusMeta = STATUS_MAP[statusKey];
          if (!statusMeta) return null;
          const colOrders = orders.filter(o => o.current_status === statusKey);

          return (
            <div
              key={statusKey}
              style={{
                backgroundColor: '#f8fafc',
                borderRadius: '12px',
                overflow: 'hidden',
                border: '1px solid #e2e8f0',
                display: 'flex',
                flexDirection: 'column',
              }}
            >
              <div style={{ backgroundColor: statusMeta.color, padding: '10px 12px', display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <span style={{ color: '#fff', fontSize: '12px', fontWeight: 800, letterSpacing: 0 }}>{statusMeta.label}</span>
                <span style={{ fontSize: '13px', color: statusMeta.color, backgroundColor: '#fff', fontWeight: 900, padding: '2px 10px', borderRadius: '6px', minWidth: '30px', textAlign: 'center' }}>{colOrders.length}</span>
              </div>
              <div
                className="hide-scrollbar"
                style={{
                  minHeight: '220px',
                  maxHeight: '420px',
                  overflowY: 'auto',
                  padding: '10px',
                  display: 'flex',
                  flexDirection: 'column',
                  gap: '10px',
                  flex: 1,
                }}
              >
                {colOrders.length === 0 ? (
                  <div style={{ flex: 1, display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center', padding: '32px 16px', margin: '8px', border: '2px dashed #e2e8f0', borderRadius: '12px', gap: '12px', backgroundColor: '#ffffff50' }}>
                    <div style={{ width: '40px', height: '40px', borderRadius: '50%', backgroundColor: '#f1f5f9', display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
                      <Package size={20} color="#cbd5e1" />
                    </div>
                    <span style={{ color: '#94a3b8', fontSize: '12px', fontWeight: 800 }}>لا توجد طلبات</span>
                  </div>
                ) : colOrders.map(o => (
                  <div key={o.id}
                    onClick={() => navigate(`/orders/${o.id}`)}
                    style={{
                      backgroundColor: '#ffffff',
                      padding: '14px',
                      borderRadius: '12px',
                      cursor: 'pointer',
                      border: 'none',
                      boxShadow: '0 2px 8px rgba(15,23,42,0.04)',
                      position: 'relative',
                      transition: 'all 0.2s ease',
                      display: 'flex',
                      flexDirection: 'column',
                      gap: '10px'
                    }}
                    onMouseEnter={e => {
                      e.currentTarget.style.transform = 'translateY(-2px)';
                      e.currentTarget.style.boxShadow = '0 8px 24px rgba(15,23,42,0.08)';
                    }}
                    onMouseLeave={e => {
                      e.currentTarget.style.transform = 'translateY(0)';
                      e.currentTarget.style.boxShadow = '0 2px 8px rgba(15,23,42,0.04)';
                    }}
                  >
                    <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start' }}>
                      <span style={{ fontFamily: 'var(--font)', fontWeight: 800, color: statusMeta.color, backgroundColor: `${statusMeta.color}15`, padding: '4px 8px', borderRadius: '6px', fontSize: '10px', letterSpacing: 0 }}>{o.order_number}</span>
                      <span style={{ fontWeight: 900, color: '#10b981', fontSize: '11px', display: 'flex', alignItems: 'baseline', gap: '2px' }}>{parseFloat(o.remaining_amount || 0).toLocaleString()} <span style={{ fontSize: '8px', opacity: 0.8 }}>EGP</span></span>
                    </div>
                    <div style={{ display: 'flex', flexDirection: 'column', gap: '4px' }}>
                      <div style={{ display: 'flex', alignItems: 'center', gap: '6px', flexWrap: 'wrap' }}>
                        <div style={{ fontWeight: 800, fontSize: '13px', color: '#0f172a', whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis', flex: 1 }}>{o.customer_name}</div>
                        {o.customer?.is_blacklisted && (
                          <span style={{ 
                            backgroundColor: '#fee2e2', 
                            color: '#dc2626', 
                            padding: '2px 6px', 
                            borderRadius: '4px', 
                            fontSize: '9px', 
                            fontWeight: 'bold', 
                            border: '1px solid #fca5a5',
                            whiteSpace: 'nowrap',
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '2px'
                          }}>
                            ⚠️ محظور
                          </span>
                        )}
                        {o.message_logs_count > 0 && (
                          <span 
                            onClick={e => { e.stopPropagation(); openMsgModal(e, o); }}
                            title="عرض سجل الرسايل"
                            style={{ 
                              backgroundColor: '#f0fdf4', 
                              color: '#16a34a', 
                              padding: '2px 6px', 
                              borderRadius: '4px', 
                              fontSize: '9px', 
                              fontWeight: 'bold', 
                              border: '1px solid #bbf7d0',
                              cursor: 'pointer',
                              display: 'inline-flex',
                              alignItems: 'center',
                              gap: '2px',
                              whiteSpace: 'nowrap',
                            }}
                          >
                            💬 {o.message_logs_count} رسائل
                          </span>
                        )}
                      </div>
                      <div style={{ fontSize: '11px', color: '#64748b', display: 'flex', alignItems: 'center', gap: '4px' }}>
                        <Phone size={10} style={{ color: '#94a3b8' }} /> <span style={{ direction: 'ltr' }}>{o.customer_phone}</span>
                      </div>
                    </div>
                    <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', borderTop: '1px dashed #e2e8f0', paddingTop: '10px' }}>
                      <div style={{ fontSize: '10px', color: '#64748b', fontWeight: 700 }}>
                        {o.governorate || '—'}
                      </div>
                      <div style={{ display: 'flex', gap: '4px', alignItems: 'center' }}>
                        <div style={{ fontSize: '10px', color: '#64748b', fontWeight: 800, backgroundColor: '#f8fafc', padding: '2px 8px', borderRadius: '4px', border: '1px solid #f1f5f9' }} title="عدد المنتجات">
                          {o.items?.length || 0} منتج
                        </div>
                        <div style={{ fontSize: '10px', color: '#0ea5e9', fontWeight: 800, backgroundColor: '#f0f9ff', padding: '2px 8px', borderRadius: '4px', border: '1px solid #e0f2fe' }} title="إجمالي عدد القطع">
                          {(o.items?.reduce((sum, item) => sum + (item.qty || 0), 0) || 0)} قطع
                        </div>
                      </div>
                    </div>
                  </div>
                ))}
              </div>
            </div>
          );
        })}
      </div>
    </div>
  );
};

export default KanbanColumn;
