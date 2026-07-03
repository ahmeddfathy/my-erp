import React from 'react';
import { AlertCircle } from 'lucide-react';

export const STATUS_COLORS = {
  new: '#4338ca', confirmed: '#16a34a', duplicate: '#64748b',
  cancelled_before_shipping: '#dc2626', postponed_by_customer: '#ea580c',
  on_hold: '#a16207', reserved_confirmed: '#7c3aed', preparing: '#d97706',
  ready_for_shipping: '#0891b2', shipment_created: '#0e7490', shipped: '#0277BD',
  out_for_delivery: '#ea580c', delivered: '#059669',
  exchange: '#c026d3', refund: '#be123c', exchanged: '#9333ea',
  refunded: '#e11d48', returned: '#991b1b',
  not_delivered_return: '#e11d48', return_approved: '#f97316', return_completed: '#be123c',
  exchange_approved: '#0d9488', exchange_completed: '#0f766e'
};

export const STATUS_LABELS = {
  new: 'جديد', confirmed: 'تم التأكيد', duplicate: 'مكرر',
  cancelled_before_shipping: 'ملغي قبل الشحن', postponed_by_customer: 'مؤجل',
  on_hold: 'قيد الانتظار', reserved_confirmed: 'محجوز مؤكد',
  preparing: 'قيد التجهيز', ready_for_shipping: 'جاهز للشحن',
  shipment_created: 'تم الإنشاء', shipped: 'تم التسليم لشركة الشحن',
  out_for_delivery: 'خارج للتوصيل', delivered: 'تم التسليم',
  exchange: 'استبدال',
  refund: 'استرجاع', exchanged: 'تم الاستبدال', refunded: 'تم الاسترجاع',
  returned: 'Ù…Ø±ØªØ¬Ø¹',
  not_delivered_return: 'مرتجع - لم يستلم', return_approved: 'تم اعتماد المرتجع',
  return_completed: 'تم استلام المرتجع', exchange_approved: 'تم اعتماد الاستبدال',
  exchange_completed: 'تم استلام الاستبدال'
};

export const COLORS = ['#0ea5e9', '#2dd4bf', '#6366f1', '#f59e0b', '#f43f5e', '#8b5cf6', '#ec4899', '#06b6d4', '#84cc16', '#f97316'];

export const toNumber = (value) => {
  if (value === null || value === undefined || value === '') return 0;
  const number = Number(value);
  return Number.isFinite(number) ? number : 0;
};

export const formatNumber = (n) => toNumber(n).toLocaleString('ar-EG');
export const formatCurrency = (n) => toNumber(n).toLocaleString('ar-EG', { minimumFractionDigits: 0, maximumFractionDigits: 0 }) + ' ج.م';
export const orderDisplayAmount = (order) => {
  const remaining = toNumber(order?.remaining_amount);
  return remaining > 0 ? remaining : toNumber(order?.total_amount);
};

/* ─── Premium Icon Wrapper ───────────────────────────────────────────────── */
export const StyledIcon = ({ icon, color = '#6366f1', size = 'md', variant = 'soft', style }) => {
  const sizes = {
    xs: { box: '28px', icon: 14, radius: '10px' },
    sm: { box: '36px', icon: 18, radius: '12px' },
    md: { box: '52px', icon: 24, radius: '16px' },
    lg: { box: '64px', icon: 32, radius: '20px' },
  };
  const s = sizes[size] || sizes.md;
  
  return (
    <div 
      className={`styled-icon styled-icon--${size} styled-icon--${variant}`}
      style={{
        background: '#ececec',
        color: 'inherit',
        border: '1px solid #d8d8d8',
        ...style
      }}
    >
      {React.cloneElement(icon, { strokeWidth: 2, className: 'si-icon', color })}
    </div>
  );
};

/* ─── Dashboard Card Wrapper ─────────────────────────────────────────────── */
export const DashCard = ({ title, icon, children, className = '', action, style }) => (
  <div className={`card ${className}`} style={{ 
    padding: '24px', 
    ...style 
  }}>
    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '24px' }}>
      <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
        {icon && (
          <div>
            {React.isValidElement(icon) ? React.cloneElement(icon, { size: 20 }) : icon}
          </div>
        )}
        <h3 style={{ margin: 0, fontSize: '16px', fontWeight: 700, color: 'var(--text)' }}>{title}</h3>
      </div>
      {action}
    </div>
    {children}
  </div>
);

/* ─── Mini Stat ──────────────────────────────────────────────────────────── */
export const MiniStat = ({ label, value, color, icon, sub }) => (
  <div className="card" style={{
    padding: '20px',
    display: 'flex', flexDirection: 'column',
  }}>
    <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '12px' }}>
      <div style={{ fontSize: '13px', color: 'var(--text-muted)', fontWeight: 600 }}>{label}</div>
      {icon && <div>{React.isValidElement(icon) ? React.cloneElement(icon, { size: 18, color }) : icon}</div>}
    </div>
    <div style={{ fontSize: '24px', fontWeight: 800, color: 'var(--text)', lineHeight: 1 }}>{typeof value === 'number' ? value.toLocaleString('ar-EG') : value}</div>
    {sub && <div style={{ fontSize: '11px', color: 'var(--text-muted)', marginTop: '8px' }}>{sub}</div>}
  </div>
);

/* ─── Chart Tooltip ──────────────────────────────────────────────────────── */
export const CustomTooltip = ({ active, payload, label }) => {
  if (!active || !payload?.length) return null;
  return (
    <div style={{
      background: 'rgba(255, 255, 255, 0.98)', backdropFilter: 'blur(10px)',
      borderRadius: '12px', padding: '14px 18px',
      boxShadow: '0 8px 32px rgba(0,0,0,0.15)', border: '1px solid rgba(226, 232, 240, 0.8)',
      direction: 'rtl', fontFamily: 'var(--font)',
    }}>
      <div style={{ fontWeight: 800, fontSize: '13px', marginBottom: '10px', color: '#0f172a', borderBottom: '1px solid #f1f5f9', paddingBottom: '8px' }}>{label}</div>
      {payload.map((p, i) => {
        const value = typeof p.value === 'number' ? p.value : toNumber(p.value);
        return (
          <div key={i} style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: '20px', fontSize: '12px', marginBottom: i < payload.length - 1 ? '6px' : 0 }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
              <div style={{ width: '8px', height: '8px', borderRadius: '50%', backgroundColor: p.color }} />
              <span style={{ color: '#64748b', fontWeight: 600 }}>{p.name}</span>
            </div>
            <span style={{ fontWeight: 800, color: '#0f172a', fontFamily: 'monospace' }}>{formatCurrency(value)}</span>
          </div>
        );
      })}
    </div>
  );
};

/* ─── Pie Chart Tooltip ──────────────────────────────────────────────────── */
export const PieTooltip = ({ active, payload }) => {
  if (!active || !payload?.length) return null;
  const d = payload[0];
  const value = typeof d.value === 'number' ? d.value : toNumber(d.value);
  return (
    <div style={{
      background: 'rgba(255,255,255,0.98)', borderRadius: '12px', padding: '12px 16px',
      boxShadow: '0 8px 32px rgba(0,0,0,0.12)', border: '1px solid var(--border)',
      direction: 'rtl', fontFamily: 'var(--font)',
    }}>
      <div style={{ fontWeight: 700, fontSize: '13px', color: d.payload.fill || d.fill }}>{d.name}</div>
      <div style={{ fontSize: '14px', color: 'var(--text)', marginTop: '4px', fontWeight: 700 }}>
        {formatCurrency(value)}
      </div>
      {d.payload.percent && (
        <div style={{ fontSize: '11px', color: 'var(--text-muted)', marginTop: '2px' }}>
          {(d.payload.percent * 100).toFixed(1)}% من الإجمالي
        </div>
      )}
    </div>
  );
};

/* ─── Status Badge ───────────────────────────────────────────────────────── */
export const StatusBadge = ({ status }) => {
  const label = STATUS_LABELS[status] || status;
  return (
    <span style={{
      padding: '3px 10px', borderRadius: '20px', fontSize: '11px', fontWeight: 600,
      backgroundColor: '#f1f1f1',
      border: '1px solid #d6d6d6',
      color: '#404040',
    }}>{label}</span>
  );
};

/* ─── Welcome Banner ───────────────────────────────────────────────────────── */
export const WelcomeBanner = ({ title, subtitle, icon }) => (
  <div className="card" style={{
    padding: '32px 40px',
    background: '#ffffff',
    display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: '24px',
    marginBottom: '24px',
  }}>
    <div>
      <h1 style={{ margin: 0, fontSize: '28px', fontWeight: 800, color: 'var(--text)', letterSpacing: '-0.5px', lineHeight: 1.2 }}>
        {title}
      </h1>
      <p style={{ margin: '8px 0 0', fontSize: '14px', color: 'var(--text-muted)', fontWeight: 500 }}>
        {subtitle}
      </p>
    </div>
    {icon && <div>{icon}</div>}
  </div>
);

/* ─── Loading Skeleton ───────────────────────────────────────────────────── */
export const Skeleton = ({ height = '120px', count = 1 }) => (
  <div style={{ display: 'flex', gap: '16px', flexWrap: 'wrap' }}>
    {[...Array(count)].map((_, i) => (
      <div key={i} className="skeleton" style={{ height, flex: '1 1 200px', borderRadius: '14px' }} />
    ))}
  </div>
);

