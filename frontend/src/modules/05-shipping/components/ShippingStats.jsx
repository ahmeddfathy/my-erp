import React from 'react';
import { Truck } from 'lucide-react';

const ShippingStats = ({ stats = {} }) => {
  const count = value => Number(value || 0);
  const exchangeStats = stats.by_type?.exchange || {};
  const returnStats = stats.by_type?.return || {};
  const exchangeSuccess = count(exchangeStats.delivered);
  const exchangeReturned = count(exchangeStats.returned_failed) + count(exchangeStats.exception);
  const returnSuccess = count(returnStats.delivered);
  const returnReturned = count(returnStats.returned_failed) + count(returnStats.exception);

  const list = [
    { label: 'إجمالي الشحنات', value: stats.total || 0, color: '#4338ca', bg: '#eef2ff' },
    { label: 'جديد', value: stats.created || 0, color: '#0ea5e9', bg: '#e0f2fe' },
    { label: 'بانتظار البوليصة', value: stats.pending_awb || 0, color: '#d97706', bg: '#fef3c7' },
    { label: 'قيد التنفيذ', value: stats.in_transit || 0, color: '#8b5cf6', bg: '#ede9fe' },
    { label: 'خارج للتوصيل', value: stats.out_for_delivery || 0, color: '#E65100', bg: '#FFF3E0' },
    { label: 'تم التسليم', value: stats.delivered || 0, color: '#1B5E20', bg: '#E8F5E9' },
    { label: 'استثناء / NDR', value: stats.exception || 0, color: '#D97706', bg: '#FFFBEB' },
    { label: 'مرتجع', value: stats.returned_failed || 0, color: '#C62828', bg: '#FFEBEE' },
    { label: 'استبدال', value: count(exchangeStats.total), sub: `ناجح ${exchangeSuccess} / مرتجع ${exchangeReturned}`, color: '#2563eb', bg: '#eff6ff' },
    { label: 'استرجاع', value: count(returnStats.total), sub: `ناجح ${returnSuccess} / مرتجع ${returnReturned}`, color: '#ea580c', bg: '#fff7ed' },
  ];

  return (
    <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(180px, 1fr))', gap: '16px' }}>
      {list.map(st => (
        <div key={st.label} style={{ backgroundColor: '#fff', borderRadius: '12px', padding: '16px', boxShadow: '0 2px 8px rgba(0,0,0,0.04)', display: 'flex', alignItems: 'center', gap: '16px', border: '1px solid var(--border)' }}>
          <div style={{ padding: '12px', borderRadius: '10px', backgroundColor: st.bg, color: st.color, display: 'flex' }}><Truck size={20} /></div>
          <div>
            <div style={{ fontSize: '13px', color: 'var(--text-muted)', fontWeight: 600 }}>{st.label}</div>
            <div style={{ fontSize: '20px', fontWeight: 800 }}>{st.value}</div>
            {st.sub && <div style={{ fontSize: '11px', color: '#64748b', marginTop: '2px', fontWeight: 600 }}>{st.sub}</div>}
          </div>
        </div>
      ))}
    </div>
  );
};

export default ShippingStats;
