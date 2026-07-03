/**
 * Emoji utilities for consistent emoji usage across the app
 * Using Unicode emojis for better performance and compatibility
 */

export const EMOJIS = {
  // Status & Actions
  success: '✅',
  error: '❌',
  warning: '⚠️',
  info: 'ℹ️',
  pending: '⏳',
  loading: '⌛',
  
  // Navigation & UI
  home: '🏠',
  back: '←',
  forward: '→',
  menu: '☰',
  close: '✕',
  search: '🔍',
  filter: '⚙️',
  settings: '⚙️',
  
  // Business
  orders: '📦',
  products: '🛍️',
  customers: '👥',
  users: '👤',
  employees: '👨‍💼',
  teams: '👨‍👩‍👧‍👦',
  store: '🏪',
  stores: '🏬',
  
  // Inventory & Warehouse
  warehouse: '🏭',
  inventory: '📊',
  stock: '📦',
  low_stock: '⚠️',
  out_of_stock: '❌',
  
  // Shipping & Delivery
  shipping: '🚚',
  truck: '🚛',
  delivery: '📮',
  delivered: '✓',
  pending_delivery: '⏳',
  
  // Finance
  money: '💰',
  revenue: '📈',
  expenses: '📉',
  profit: '💹',
  payment: '💳',
  invoice: '📄',
  
  // Time & Calendar
  today: '📅',
  calendar: '📆',
  clock: '🕐',
  time: '⏰',
  
  // Status Indicators
  active: '🟢',
  inactive: '⚪',
  pending_status: '🟡',
  cancelled: '🔴',
  
  // Actions
  edit: '✏️',
  delete: '🗑️',
  add: '➕',
  remove: '➖',
  download: '⬇️',
  upload: '⬆️',
  export: '📤',
  import: '📥',
  
  // Communication
  phone: '📞',
  email: '📧',
  message: '💬',
  whatsapp: '💬',
  
  // Reports & Analytics
  report: '📊',
  chart: '📈',
  analytics: '📉',
  dashboard: '📊',
  
  // HR & Payroll
  salary: '💵',
  leave: '🏖️',
  overtime: '⏱️',
  advance: '💸',
  
  // Returns & Refunds
  return: '↩️',
  refund: '💸',
  exchange: '🔄',
  
  // Misc
  star: '⭐',
  heart: '❤️',
  thumbs_up: '👍',
  thumbs_down: '👎',
  flag: '🚩',
  pin: '📍',
  link: '🔗',
  copy: '📋',
  paste: '📌',
};

/**
 * Get emoji with fallback
 * @param {string} key - Emoji key
 * @param {string} fallback - Fallback emoji
 * @returns {string} Emoji character
 */
export const getEmoji = (key, fallback = '•') => {
  return EMOJIS[key] || fallback;
};

/**
 * Format status with emoji
 * @param {string} status - Status key
 * @returns {string} Formatted status with emoji
 */
export const formatStatusWithEmoji = (status) => {
  const statusMap = {
    success: `${EMOJIS.success} نجح`,
    error: `${EMOJIS.error} خطأ`,
    warning: `${EMOJIS.warning} تحذير`,
    pending: `${EMOJIS.pending} قيد الانتظار`,
    active: `${EMOJIS.active} نشط`,
    inactive: `${EMOJIS.inactive} غير نشط`,
  };
  return statusMap[status] || status;
};

/**
 * Create emoji badge
 * @param {string} emoji - Emoji character
 * @param {string} text - Badge text
 * @returns {JSX.Element} Badge component
 */
export const createEmojiBadge = (emoji, text) => {
  return `${emoji} ${text}`;
};

export default EMOJIS;
