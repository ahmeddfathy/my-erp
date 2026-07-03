export function formatYmd(d) {
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return `${y}-${m}-${day}`;
}

export function boundsForMonth(monthOffset) {
  const d = new Date();
  d.setDate(1);
  d.setMonth(d.getMonth() + monthOffset);
  const y = d.getFullYear();
  const m = d.getMonth() + 1;
  const pad = (n) => String(n).padStart(2, '0');
  const last = new Date(y, m, 0).getDate();
  return { from: `${y}-${pad(m)}-01`, to: `${y}-${pad(m)}-${pad(last)}` };
}

export const getStatusStyle = (status) => {
  const map = {
    completed: { bg: '#dcfce7', color: '#16a34a', text: 'مكتمل' },
    collected: { bg: '#dcfce7', color: '#16a34a', text: 'تم التحصيل' },
    pending: { bg: '#fef3c7', color: '#d97706', text: 'قيد الانتظار' },
    active: { bg: '#dbeafe', color: '#0284c7', text: 'نشط' },
    ended: { bg: '#f3e8ff', color: '#7c3aed', text: 'منتهي' },
  };
  return map[status] || { bg: '#f5f5f5', color: '#666', text: status || '—' };
};

export const getOrderStatusStyle = (status) => {
  const map = {
    delivered: { bg: '#dcfce7', color: '#15803d', text: 'متسلم' },
    returned: { bg: '#fee2e2', color: '#b91c1c', text: 'مرتجع' },
    return_requested: { bg: '#fef3c7', color: '#b45309', text: 'طلب مرتجع' },
    return_completed: { bg: '#fee2e2', color: '#b91c1c', text: 'مرتجع مكتمل' },
    exchange_completed: { bg: '#dbeafe', color: '#1d4ed8', text: 'استبدال مكتمل' },
    exchanged: { bg: '#dbeafe', color: '#1d4ed8', text: 'استبدال' },
    refunded: { bg: '#fce7f3', color: '#be185d', text: 'مردود' },
  };
  return map[status] || { bg: '#f1f5f9', color: '#475569', text: status || '—' };
};
