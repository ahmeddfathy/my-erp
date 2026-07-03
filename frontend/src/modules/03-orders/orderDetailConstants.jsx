import React from 'react';
import { Truck } from 'lucide-react';

export const STATUS_MAP = {
  new:                       { label: 'جديد',                 col: '#0ea5e9', bg: 'rgba(14,165,233,0.12)',  icon: '🆕' },
  confirmed:                 { label: 'مؤكد',                 col: '#10b981', bg: 'rgba(16,185,129,0.12)',  icon: '✅' },
  duplicate:                 { label: 'مكرر',                 col: '#64748b', bg: 'rgba(100,116,139,0.12)', icon: '🔁' },
  cancelled_before_shipping: { label: 'ملغي قبل الشحن',       col: '#f43f5e', bg: 'rgba(244,63,94,0.12)',   icon: '❌' },
  postponed_by_customer:     { label: 'مؤجل من العميل',       col: '#f59e0b', bg: 'rgba(245,158,11,0.12)',  icon: '⏸️' },
  on_hold:                   { label: 'قيد الانتظار',          col: '#71717a', bg: 'rgba(113,113,122,0.12)', icon: '🔒' },
  reserved_confirmed:        { label: 'محجوز مؤكد',            col: '#8b5cf6', bg: 'rgba(139,92,246,0.12)',  icon: '📌' },
  preparing:                 { label: 'قيد التجهيز',           col: '#d97706', bg: 'rgba(217,119,6,0.12)',   icon: '📦' },
  ready_for_shipping:        { label: 'جاهز للشحن',            col: '#06b6d4', bg: 'rgba(6,182,212,0.12)',   icon: '🚀' },
  shipment_created:          { label: 'تم الإنشاء (شحن)',      col: '#0891b2', bg: 'rgba(8,145,178,0.12)',   icon: '🚚' },
  shipped:                   { label: 'تم التسليم لشركة الشحن', col: '#0277BD', bg: 'rgba(2,119,189,0.12)',   icon: '🚚' },
  out_for_delivery:          { label: 'خارج للتوصيل',          col: '#ea580c', bg: 'rgba(234,88,12,0.12)',   icon: '🛵' },
  delivered:                 { label: 'تم التسليم',            col: '#10b981', bg: 'rgba(16,185,129,0.12)',  icon: '🎉' },
  exchange:                  { label: 'استبدال',               col: '#d946ef', bg: 'rgba(217,70,239,0.12)',  icon: '🔄' },
  refund:                    { label: 'استرجاع',               col: '#e11d48', bg: 'rgba(225,29,72,0.12)',   icon: '↩️' },
  exchanged:                 { label: 'تم الاستبدال',          col: '#a21caf', bg: 'rgba(162,28,175,0.12)',  icon: '✔️' },
  refunded:                  { label: 'تم الاسترجاع',          col: '#be123c', bg: 'rgba(190,18,60,0.12)',   icon: '✔️' },
  returned:                  { label: 'مرتجع',                 col: '#e11d48', bg: 'rgba(225,29,72,0.12)',   icon: '📬' },
  not_delivered_return:      { label: 'مرتجع - لم يستلم',      col: '#e11d48', bg: 'rgba(225,29,72,0.12)',   icon: '↩️' },
  return_approved:           { label: 'تم اعتماد المرتجع',      col: '#f97316', bg: 'rgba(249,115,22,0.12)',  icon: '✓' },
  return_completed:          { label: 'تم استلام المرتجع',      col: '#be123c', bg: 'rgba(190,18,60,0.12)',   icon: '📦' },
  exchange_approved:         { label: 'تم اعتماد الاستبدال',    col: '#0d9488', bg: 'rgba(13,148,136,0.12)',  icon: '✓' },
  exchange_completed:        { label: 'تم استلام الاستبدال',    col: '#0f766e', bg: 'rgba(15,118,110,0.12)',  icon: '📦' },
};

export const statusStyle = (s) => STATUS_MAP[s] || { bg: 'rgba(0,0,0,0.05)', col: '#64748b', label: s, icon: '•' };

export const ORDER_STATUS_CHOICES = [
  'confirmed',
  'reserved_confirmed',
  'new',
  'on_hold',
  'postponed_by_customer',
  'duplicate',
  'cancelled_before_shipping',
];

export const ORDER_STATUS_CHOICE_LABELS = {
  confirmed: 'تم التأكيد',
  preparing: 'قيد تجهيز',
  shipped: 'تم الشحن',
};

export const orderStatusChoiceLabel = (status) => ORDER_STATUS_CHOICE_LABELS[status] || statusStyle(status).label;

export const statusHeaderIcon = (status, color) => {
  if (['shipped', 'shipment_created', 'ready_for_shipping', 'out_for_delivery'].includes(status)) {
    return <Truck size={14} color={color} />;
  }
  return <span style={{ fontSize: '13px', lineHeight: 1 }}>{statusStyle(status).icon}</span>;
};

export const returnDialogAccent = (type) => (type === 'return' ? '#e11d48' : '#a21caf');

export const returnDialogOverlay = {
  position: 'fixed',
  inset: 0,
  backgroundColor: 'rgba(15, 23, 42, 0.2)',
  backdropFilter: 'blur(2px)',
  WebkitBackdropFilter: 'blur(2px)',
  display: 'flex',
  alignItems: 'center',
  justifyContent: 'center',
  zIndex: 3000,
  padding: '18px',
  overflowY: 'auto',
};

export const returnDialogShell = {
  width: 'min(560px, calc(100vw - 32px))',
  maxHeight: 'calc(100vh - 36px)',
  backgroundColor: '#ffffff',
  border: '1px solid rgba(226, 232, 240, 0.95)',
  borderRadius: '22px',
  boxShadow: '0 28px 80px -28px rgba(15, 23, 42, 0.45)',
  overflowY: 'auto',
  display: 'flex',
  flexDirection: 'column',
  direction: 'rtl',
};

export const returnDialogHeader = {
  padding: '18px 22px',
  borderBottom: '1px solid #eef2f7',
  background: '#ffffff',
  display: 'flex',
  alignItems: 'center',
  justifyContent: 'space-between',
  gap: '16px',
  flexShrink: 0,
};

export const returnDialogIconBox = (accent) => ({
  width: '42px',
  height: '42px',
  borderRadius: '14px',
  background: `${accent}12`,
  border: `1px solid ${accent}30`,
  color: accent,
  display: 'flex',
  alignItems: 'center',
  justifyContent: 'center',
  flexShrink: 0,
});

export const returnDialogCloseButton = {
  width: '36px',
  height: '36px',
  borderRadius: '12px',
  border: '1px solid #e2e8f0',
  background: '#f8fafc',
  color: '#64748b',
  display: 'flex',
  alignItems: 'center',
  justifyContent: 'center',
  cursor: 'pointer',
  flexShrink: 0,
};

export const orderModalOverlay = {
  position: 'fixed',
  inset: 0,
  backgroundColor: 'rgba(15, 23, 42, 0.2)',
  backdropFilter: 'blur(2px)',
  WebkitBackdropFilter: 'blur(2px)',
  display: 'flex',
  alignItems: 'center',
  justifyContent: 'center',
  zIndex: 3000,
  padding: '18px',
};

export const orderModalShell = {
  width: 'min(460px, calc(100vw - 32px))',
  backgroundColor: '#ffffff',
  border: '1px solid #e5eaf2',
  borderRadius: '22px',
  boxShadow: '0 28px 80px -28px rgba(15, 23, 42, 0.45)',
  overflow: 'hidden',
  direction: 'rtl',
};

export const orderModalHeader = {
  padding: '18px 22px',
  background: '#ffffff',
  borderBottom: '1px solid #eef2f7',
  display: 'flex',
  alignItems: 'center',
  justifyContent: 'space-between',
  gap: '16px',
};

export const orderModalIconBox = (color) => ({
  width: '42px',
  height: '42px',
  borderRadius: '14px',
  background: `${color}12`,
  border: `1px solid ${color}30`,
  color,
  display: 'inline-flex',
  alignItems: 'center',
  justifyContent: 'center',
  flexShrink: 0,
});

export const orderModalCloseBtn = {
  width: '36px',
  height: '36px',
  borderRadius: '12px',
  border: '1px solid #e2e8f0',
  background: '#f8fafc',
  color: '#64748b',
  display: 'flex',
  alignItems: 'center',
  justifyContent: 'center',
  cursor: 'pointer',
  flexShrink: 0,
};

export const orderModalBody = {
  padding: '22px',
};

export const orderModalActions = {
  display: 'flex',
  gap: '12px',
  flexWrap: 'wrap',
};

export const orderModalSecondaryBtn = {
  flex: '1 1 130px',
  minHeight: '48px',
  padding: '12px 16px',
  borderRadius: '14px',
  display: 'inline-flex',
  alignItems: 'center',
  justifyContent: 'center',
  textAlign: 'center',
  background: '#ffffff',
  color: '#475569',
  border: '1px solid #dbe4f0',
  boxShadow: 'none',
  fontWeight: 900,
};

export const orderModalPrimaryBtn = (color) => ({
  flex: '2 1 190px',
  minHeight: '48px',
  padding: '12px 16px',
  borderRadius: '14px',
  background: `linear-gradient(135deg, #2563eb, ${color})`,
  boxShadow: '0 16px 30px -18px rgba(37, 99, 235, 0.8)',
});

export const blockNumericScroll = {
  onWheel: (e) => e.target.blur(),
  onKeyDown: (e) => {
    if (e.key === 'ArrowUp' || e.key === 'ArrowDown') {
      e.preventDefault();
    }
  }
};

export const pageWrap = {
  width: '100%',
  padding: '0',
  background: '#f6f8fb',
};

export const detailShell = {
  background: '#f6f8fb',
  borderRadius: '0',
  border: 'none',
  boxShadow: 'none',
  overflow: 'visible',
};

export const orderNumberCard = {
  display: 'flex',
  justifyContent: 'space-between',
  alignItems: 'center',
  flexWrap: 'wrap',
  gap: '14px',
  padding: '18px 22px',
  marginBottom: '16px',
  background: '#ffffff',
  border: '1px solid #e5eaf2',
  borderRadius: '12px',
  boxShadow: '0 8px 24px rgba(15, 23, 42, 0.05)',
};
export const orderDetailBody = {
  padding: '0',
  background: '#f6f8fb',
  display: 'flex',
  flexDirection: 'column',
  gap: '16px',
};
export const orderColumns = {
  display: 'flex',
  flexDirection: 'column',
  gap: '16px',
};
export const orderColumn = { display: 'flex', flexDirection: 'column', gap: '16px', minWidth: 0 };
export const orderNumberTitle = { margin: 0, fontSize: '22px', fontWeight: 900, color: '#0f172a' };
export const orderNumberSubtitle = { margin: '3px 0 0', fontSize: '12px', fontWeight: 700, color: '#64748b' };
export const sectionH = { margin: 0, fontSize: '15px', fontWeight: 900, color: '#0f172a', display: 'flex', alignItems: 'center' };
export const finRow_PR = { display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '14px 16px', backgroundColor: '#fff', borderRadius: '10px', border: '1px solid #e5eaf2' };
export const finSmallCard = { padding: '14px', borderRadius: '10px', display: 'flex', flexDirection: 'column', gap: '6px', border: '1px solid #e5eaf2' };
export const itemCard = { display: 'flex', alignItems: 'center', gap: '14px', padding: '12px 14px', backgroundColor: '#fff', borderRadius: '10px', border: '1px solid #e5eaf2', boxShadow: '0 1px 2px rgba(15,23,42,0.03)', transition: 'box-shadow 0.2s' };
export const itemBadge = { fontSize: '11px', color: '#64748b', backgroundColor: '#f1f5f9', padding: '3px 10px', borderRadius: '20px', fontWeight: 700, border: 'none' };
export const LBL_MD   = { fontSize: '12px', fontWeight: 700, color: '#64748b', marginBottom: '6px', display: 'block' };
export const LBL_ST   = { fontSize: '11px', color: '#94a3b8', fontWeight: 700, textTransform: 'uppercase', letterSpacing: '0.5px', display: 'flex', alignItems: 'center' };
export const subCard  = { padding: '18px', backgroundColor: '#fff', borderRadius: '12px', border: '1px solid #e5eaf2', boxShadow: '0 8px 22px rgba(15,23,42,0.04)' };
export const headerActionBtn = {
  padding: '5px 10px 5px 12px',
  borderRadius: '12px',
  fontSize: '12px',
  fontWeight: 800,
  display: 'inline-flex',
  alignItems: 'center',
  justifyContent: 'center',
  gap: '8px',
  minHeight: '40px',
  whiteSpace: 'nowrap',
  color: '#334155',
  background: '#ffffff',
  border: '1px solid #dbe4f0',
  boxShadow: '0 6px 16px rgba(15, 23, 42, 0.06)',
};
export const actionIconBox = (color) => ({
  width: '26px',
  height: '26px',
  borderRadius: '8px',
  display: 'inline-flex',
  alignItems: 'center',
  justifyContent: 'center',
  color,
  background: `${color}12`,
  border: `1px solid ${color}24`,
  flexShrink: 0,
});
export const currentStatusPill = (color) => ({
  display: 'inline-flex',
  alignItems: 'center',
  gap: '9px',
  minHeight: '42px',
  padding: '6px 12px 6px 14px',
  borderRadius: '14px',
  background: `linear-gradient(135deg, #ffffff 0%, ${color}12 100%)`,
  border: `1px solid ${color}42`,
  boxShadow: `0 10px 24px -18px ${color}`,
  whiteSpace: 'nowrap',
});

export const inlineError = {
  padding: '9px 12px',
  borderRadius: '10px',
  background: '#fef2f2',
  border: '1px solid #fecaca',
  color: '#b91c1c',
  fontSize: '12px',
  fontWeight: 700,
  marginBottom: '10px',
};

export const inlineSuccess = {
  padding: '9px 12px',
  borderRadius: '10px',
  background: '#ecfdf5',
  border: '1px solid #bbf7d0',
  color: '#047857',
  fontSize: '12px',
  fontWeight: 700,
  marginBottom: '10px',
};
export const REASON_CATEGORIES = [
  { value: 'quality', label: 'جودة' },
  { value: 'size', label: 'مقاس' },
  { value: 'color', label: 'لون' },
  { value: 'damaged', label: 'تالف' },
  { value: 'wrong_product', label: 'منتج خطأ' },
  { value: 'customer_changed_mind', label: 'تغيير رأي' },
  { value: 'late_delivery', label: 'تأخر التوصيل' },
  { value: 'other', label: 'أخرى' },
];
