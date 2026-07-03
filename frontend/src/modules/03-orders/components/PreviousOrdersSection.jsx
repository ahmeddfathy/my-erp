import React from 'react';
import { ShoppingBag } from 'lucide-react';
import {
  subCard,
  sectionH,
  statusStyle,
} from '../orderDetailConstants';

const PreviousOrdersSection = ({ order = {} }) => {
  if (!order.customer_history || order.customer_history.length === 0) return null;

  return (
    <section style={{ ...subCard, padding: '20px' }}>
      <h4 style={{ ...sectionH, fontSize: '16px', marginBottom: '20px' }}>
        <ShoppingBag size={18} style={{ marginLeft: '10px', color: '#f59e0b' }} />
        الطلبات السابقة للعميل ({order.customer_history.length})
      </h4>
      <div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
        {order.customer_history.map(hist => (
          <div key={hist.id} style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '10px 12px', backgroundColor: '#f8fafc', borderRadius: '10px', border: '1px solid #e2e8f0' }}>
            <div style={{ display: 'flex', gap: '10px', alignItems: 'center' }}>
              <span style={{ fontWeight: 800, color: '#0ea5e9', fontSize: '12px' }}>#{hist.order_number || hist.id}</span>
              <span style={{ fontSize: '11px', color: '#94a3b8', fontWeight: 600 }}>{new Date(hist.created_at).toLocaleDateString('ar-EG')}</span>
            </div>
            <div style={{ display: 'flex', gap: '8px', alignItems: 'center' }}>
              <span style={{ fontWeight: 800, fontSize: '12px', color: '#1e293b' }}>{parseFloat(hist.total_amount || 0).toLocaleString()} EGP</span>
              <span style={{ 
                fontSize: '9px', fontWeight: 800, padding: '3px 6px', borderRadius: '6px',
                backgroundColor: statusStyle(hist.current_status).bg, color: statusStyle(hist.current_status).col
              }}>
                {statusStyle(hist.current_status).label}
              </span>
            </div>
          </div>
        ))}
      </div>
    </section>
  );
};

export default PreviousOrdersSection;
