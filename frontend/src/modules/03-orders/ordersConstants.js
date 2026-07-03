// PRD §7.12 — All 15 order lifecycle statuses
export const STATUS_MAP = {
  new:                      { label: 'جديد',              color: '#0ea5e9', bg: 'rgba(14, 165, 233, 0.1)' },
  confirmed:                { label: 'تم التأكيد',       color: '#10b981', bg: 'rgba(16, 185, 129, 0.1)' },
  duplicate:                { label: 'مكرر',             color: '#64748b', bg: 'rgba(100, 116, 139, 0.1)' },
  cancelled_before_shipping:{ label: 'ملغي قبل الشحن',  color: '#f43f5e', bg: 'rgba(244, 63, 94, 0.1)' },
  postponed_by_customer:    { label: 'مؤجل من العميل',   color: '#f59e0b', bg: 'rgba(245, 158, 11, 0.1)' },
  on_hold:                  { label: 'قيد الانتظار',     color: '#71717a', bg: 'rgba(113, 113, 122, 0.1)' },
  reserved_confirmed:       { label: 'محجوز مؤكد',       color: '#8b5cf6', bg: 'rgba(139, 92, 246, 0.1)' },
  preparing:                { label: 'قيد التجهيز',      color: '#d97706', bg: 'rgba(217, 119, 6, 0.1)' },
  ready_for_shipping:       { label: 'جاهز للشحن',       color: '#06b6d4', bg: 'rgba(6, 182, 212, 0.1)' },
  shipment_created:         { label: 'تم الإنشاء (شحن)', color: '#0891b2', bg: 'rgba(8, 145, 178, 0.1)' },
  shipped:                  { label: 'تم التسليم لشركة الشحن', color: '#0277BD', bg: 'rgba(2, 119, 189, 0.1)' },
  out_for_delivery:         { label: 'خارج للتوصيل', color: '#ea580c', bg: 'rgba(234, 88, 12, 0.1)' },
  delivered:                { label: 'تم التسليم',       color: '#10b981', bg: 'rgba(16, 185, 129, 0.1)' },
  exchange:                 { label: 'استبدال',          color: '#d946ef', bg: 'rgba(217, 70, 239, 0.1)' },
  refund:                   { label: 'استرجاع',          color: '#e11d48', bg: 'rgba(225, 29, 72, 0.1)' },
  exchanged:                { label: 'تم الاستبدال',     color: '#a21caf', bg: 'rgba(16, 182, 175, 0.1)' },
  refunded:                 { label: 'تم الاسترجاع',     color: '#be123c', bg: 'rgba(190, 18, 60, 0.1)' },
  returned:                 { label: 'مرتجع',            color: '#e11d48', bg: 'rgba(225, 29, 72, 0.1)' },
  not_delivered_return:     { label: 'مرتجع - لم يستلم', color: '#e11d48', bg: 'rgba(225, 29, 72, 0.1)' },
  return_approved:          { label: 'تم اعتماد المرتجع', color: '#f97316', bg: 'rgba(249, 115, 22, 0.1)' },
  return_completed:         { label: 'تم استلام المرتجع', color: '#be123c', bg: 'rgba(190, 18, 60, 0.1)' },
  exchange_approved:        { label: 'تم اعتماد الاستبدال', color: '#0d9488', bg: 'rgba(13, 148, 136, 0.1)' },
  exchange_completed:       { label: 'تم استلام الاستبدال', color: '#0f766e', bg: 'rgba(15, 118, 110, 0.1)' },
};

export const STATUS_FILTER_TABS = [
  { label: 'كل', key: '', statuses: [] },
  { label: 'جديد', key: 'new', statuses: ['new'] },
  { label: 'تم التأكيد', key: 'confirmed', statuses: ['confirmed'] },
  { label: 'مكرر', key: 'duplicate', statuses: ['duplicate'] },
  { label: 'ملغي قبل الشحن', key: 'cancelled_before_shipping', statuses: ['cancelled_before_shipping'] },
  { label: 'مؤجل من العميل', key: 'postponed_by_customer', statuses: ['postponed_by_customer'] },
  { label: 'قيد الانتظار', key: 'on_hold', statuses: ['on_hold'] },
  { label: 'محجوز مؤكد', key: 'reserved_confirmed', statuses: ['reserved_confirmed'] },
  { label: 'تم الإنشاء (شحن)', key: 'shipment_created', statuses: ['shipment_created'] },
  { label: 'قيد تجهيز', key: 'preparing', statuses: ['preparing'] },
  { label: 'جاهز شحن', key: 'ready_for_shipping', statuses: ['ready_for_shipping'] },
  { label: 'تم الشحن', key: 'shipped', statuses: ['shipped'] },
  { label: 'تم التسليم', key: 'delivered', statuses: ['delivered'] },
  { label: 'تم التحصيل', key: 'collected', statuses: [] },
];

export const GOVERNORATES = [
  'القاهرة', 'الجيزة', 'الإسكندرية', 'المنصورة', 'طنطا', 'أسيوط',
  'الإسماعيلية', 'بورسعيد', 'السويس', 'الأقصر', 'أسوان', 'الدقهلية',
  'الشرقية', 'الغربية', 'المنوفية', 'البحيرة', 'كفر الشيخ', 'دمياط',
  'بني سويف', 'الفيوم', 'المنيا', 'سوهاج', 'قنا', 'الوادي الجديد',
  'مطروح', 'شمال سيناء', 'جنوب سيناء', 'البحر الأحمر', 'السادات',
];

// Style Constants
export const ordersPageShell = {
  width: 'calc(100% + 40px)',
  maxWidth: 'none',
  margin: '0 -20px',
  padding: '0 0 32px',
};

export const primaryActionBtn = {
  display: 'inline-flex',
  alignItems: 'center',
  justifyContent: 'center',
  gap: '8px',
  minHeight: '42px',
  padding: '10px 16px',
  borderRadius: '12px',
  fontSize: '13px',
  fontWeight: 900,
};

export const statsSectionGrid = {
  display: 'grid',
  gridTemplateColumns: 'repeat(auto-fit, minmax(280px, 1fr))',
  gap: '12px',
  marginBottom: '18px',
  alignItems: 'start',
};

export const statusFilterRow = {
  width: '100%',
  display: 'flex',
  alignItems: 'center',
  gap: '10px',
  paddingTop: '8px',
  direction: 'rtl',
};

export const statusFilterLabel = {
  display: 'inline-flex',
  alignItems: 'center',
  gap: '6px',
  color: '#64748b',
  fontSize: '13px',
  fontWeight: 800,
  whiteSpace: 'nowrap',
  flexShrink: 0,
};

export const statusFilterTabs = {
  display: 'flex',
  alignItems: 'center',
  gap: '4px',
  flexWrap: 'wrap',
};

export const statusFilterButton = (active) => ({
  minHeight: '31px',
  padding: '6px 12px',
  borderRadius: '11px',
  border: active ? '1px solid #111827' : '1px solid transparent',
  backgroundColor: active ? '#111827' : 'transparent',
  color: active ? '#ffffff' : '#334155',
  fontSize: '12px',
  fontWeight: 800,
  lineHeight: 1.15,
  cursor: 'pointer',
  whiteSpace: 'nowrap',
  boxShadow: active ? '0 4px 12px rgba(15, 23, 42, 0.12)' : 'none',
});

export const statsCategoryCard = () => ({
  padding: '16px',
  overflow: 'hidden',
  backgroundColor: '#ffffff',
  borderRadius: '16px',
  border: '1px solid #eef2f6',
  boxShadow: '0 4px 20px rgba(15, 23, 42, 0.03)',
});

export const statsCategoryHeader = {
  display: 'flex',
  alignItems: 'center',
  gap: '12px',
};

export const statsCategoryIcon = (color) => ({
  width: '42px',
  height: '42px',
  borderRadius: '13px',
  display: 'inline-flex',
  alignItems: 'center',
  justifyContent: 'center',
  color,
  backgroundColor: `${color}12`,
  border: `1px solid ${color}24`,
  flexShrink: 0,
});

export const statsMiniGrid = {
  display: 'grid',
  gridTemplateColumns: 'repeat(auto-fit, minmax(112px, 1fr))',
  gap: '7px',
  marginTop: '10px',
};

export const statsMiniChip = (color) => ({
  minHeight: '34px',
  padding: '6px 8px',
  borderRadius: '10px',
  backgroundColor: '#ffffff',
  border: `1px solid ${color}20`,
  color: '#475569',
  display: 'flex',
  alignItems: 'center',
  gap: '7px',
  fontSize: '11px',
  fontWeight: 800,
  minWidth: 0,
});

export const statsMiniIcon = (color) => ({
  width: '22px',
  height: '22px',
  borderRadius: '7px',
  display: 'inline-flex',
  alignItems: 'center',
  justifyContent: 'center',
  color,
  backgroundColor: `${color}10`,
  flexShrink: 0,
});

export const ordersPanel = {
  backgroundColor: '#ffffff',
  borderRadius: '14px',
  border: '1px solid #e5eaf2',
  boxShadow: '0 10px 26px rgba(15, 23, 42, 0.05)',
  padding: '18px',
  marginBottom: '32px',
};

export const kanbanSkeletonGrid = {
  display: 'grid',
  gridTemplateColumns: 'repeat(auto-fit, minmax(320px, 1fr))',
  gap: '16px',
};

export const emptyOrdersState = {
  ...ordersPanel,
  textAlign: 'center',
  padding: '72px 20px',
  color: '#94a3b8',
};

export const monthCardStyle = (isCurrentMonth) => ({
  borderRadius: '14px',
  overflow: 'hidden',
  border: `1px solid ${isCurrentMonth ? '#bfdbfe' : '#e5eaf2'}`,
  boxShadow: '0 10px 26px rgba(15, 23, 42, 0.05)',
  backgroundColor: '#fff',
});

export const monthHeaderStyle = (isCurrentMonth) => ({
  width: '100%',
  display: 'flex',
  justifyContent: 'space-between',
  alignItems: 'center',
  gap: '12px',
  padding: '17px 18px',
  background: isCurrentMonth ? 'linear-gradient(135deg, #ffffff 0%, #eff6ff 100%)' : '#fff',
  border: 'none',
  borderBottom: '1px solid #eef2f7',
  cursor: 'pointer',
  transition: 'background-color 0.2s ease',
});

export const currentMonthBadge = {
  fontSize: '11px',
  fontWeight: 850,
  backgroundColor: '#dbeafe',
  color: '#2563eb',
  border: '1px solid #bfdbfe',
  padding: '4px 10px',
  borderRadius: '999px',
};

export const monthCountBadge = {
  fontSize: '12px',
  fontWeight: 850,
  padding: '6px 12px',
  borderRadius: '999px',
  backgroundColor: '#eff6ff',
  color: '#0ea5e9',
  border: '1px solid #dbeafe',
  whiteSpace: 'nowrap',
};

export const dayCardStyle = (isFirst) => ({
  marginTop: isFirst ? '8px' : '14px',
  borderRadius: '12px',
  overflow: 'hidden',
  border: '1px solid #e5eaf2',
  backgroundColor: '#fff',
});

export const monthBodyStyle = {
  backgroundColor: '#fff',
  padding: '6px 6px 10px',
};

export const tableScrollArea = {
  overflowX: 'auto',
  padding: 0,
};

export const orderItemsCell = {
  display: 'flex',
  flexDirection: 'column',
  alignItems: 'flex-start',
  gap: '6px',
};

export const orderItemBadge = {
  display: 'inline-flex',
  alignItems: 'center',
  maxWidth: '100%',
  padding: '6px 10px',
  borderRadius: '999px',
  background: 'linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%)',
  border: '1px solid #fdba74',
  color: '#9a3412',
  fontSize: '12px',
  fontWeight: 800,
  lineHeight: 1.35,
  whiteSpace: 'normal',
  wordBreak: 'break-word',
};

export const orderItemMoreBadge = {
  display: 'inline-flex',
  alignItems: 'center',
  padding: '5px 10px',
  borderRadius: '999px',
  backgroundColor: '#f8fafc',
  border: '1px dashed #cbd5e1',
  color: '#64748b',
  fontSize: '11px',
  fontWeight: 800,
};

export const confirmationBadge = (hasOwner) => ({
  display: 'inline-flex',
  alignItems: 'center',
  justifyContent: 'center',
  minWidth: '78px',
  padding: '7px 11px',
  borderRadius: '999px',
  background: hasOwner ? 'linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%)' : 'linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%)',
  border: hasOwner ? '1px solid #86efac' : '1px solid #fca5a5',
  color: hasOwner ? '#166534' : '#991b1b',
  fontSize: '12px',
  fontWeight: 900,
  lineHeight: 1.35,
  maxWidth: '100%',
  textAlign: 'center',
  whiteSpace: 'normal',
  wordBreak: 'break-word',
});

export const ordersTableStyle = {
  width: '100%',
  minWidth: '0',
  borderCollapse: 'collapse',
  fontSize: '13px',
  tableLayout: 'fixed',
};

export const OVL = {
  position: 'fixed',
  inset: 0,
  backgroundColor: 'rgba(15,23,42,0.24)',
  backdropFilter: 'blur(8px)',
  WebkitBackdropFilter: 'blur(8px)',
  display: 'flex',
  alignItems: 'flex-start',
  justifyContent: 'center',
  zIndex: 3000,
  padding: '20px 16px',
  overflowY: 'auto',
  overscrollBehavior: 'contain',
};

export const MDL = {
  backgroundColor: '#fff',
  borderRadius: '18px',
  border: '1px solid #e2e8f0',
  padding: '0',
  maxHeight: 'calc(100vh - 40px)',
  overflowY: 'auto',
  scrollbarWidth: 'none',
  msOverflowStyle: 'none',
  boxShadow: '0 18px 42px rgba(15,23,42,0.16)',
  display: 'flex',
  flexDirection: 'column',
  margin: '0 auto',
};

export const LBL = { fontSize: '12px', fontWeight: 600, display: 'block', marginBottom: '4px', color: '#444' };
export const ERR = { backgroundColor: '#FFF0F0', border: '1px solid #FFCDD2', borderRadius: '6px', padding: '10px 14px', marginBottom: '16px', color: '#C62828', fontSize: '14px' };
export const SUCC = { backgroundColor: '#f0fdf4', border: '1px solid #bbf7d0', borderRadius: '6px', padding: '10px 14px', marginBottom: '16px', color: '#15803d', fontSize: '14px', fontWeight: 700 };

export const LIST_TH = {
  textAlign: 'right',
  padding: '13px 10px',
  fontSize: '12px',
  fontWeight: 800,
  color: '#64748b',
  textTransform: 'uppercase',
  letterSpacing: 0,
  borderBottom: '1px solid #e2e8f0',
  whiteSpace: 'nowrap',
};

export const LIST_TD = {
  padding: '17px 10px',
  fontSize: '14px',
  color: '#334155',
  verticalAlign: 'middle',
};
