export const APP_CONFIG = {
  name: 'Majeek',
  nameArabic: 'Majeek',
  description: 'Multi-Store E-commerce Management System',
  version: '1.0.0',
  author: 'Majeek Team',

  // API Configuration
  apiBaseUrl: import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api',

  // UI Configuration
  theme: {
    primaryColor: '#3B82F6',
    secondaryColor: '#10B981',
    accentColor: '#F59E0B',
    dangerColor: '#EF4444',
    darkMode: true,
  },

  // Features
  features: {
    multiStore: true,
    whatsappIntegration: true,
    courierSettlements: true,
    profitAnalysis: true,
    advancedReporting: true,
    inventoryManagement: true,
    orderTracking: true,
    customerFollowups: true,
  },

  // Localization
  locale: 'ar',
  fallbackLocale: 'en',
  supportedLocales: ['ar', 'en'],

  // Pagination
  defaultPageSize: 20,
  maxPageSize: 100,

  // File Upload
  maxFileSize: 10 * 1024 * 1024, // 10MB
  allowedFileTypes: ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx'],

  // Currency
  defaultCurrency: 'EGP',
  supportedCurrencies: ['EGP', 'USD', 'EUR', 'SAR'],

  // Date/Time Format
  dateFormat: 'YYYY-MM-DD',
  timeFormat: 'HH:mm',
  dateTimeFormat: 'YYYY-MM-DD HH:mm',

  // Cache
  cacheTimeout: 5 * 60 * 1000, // 5 minutes

  // Notifications
  notificationTimeout: 5000, // 5 seconds

  // Security
  sessionTimeout: 30 * 60 * 1000, // 30 minutes

  // Development
  isDevelopment: import.meta.env.DEV,
  debug: import.meta.env.DEV,
};
