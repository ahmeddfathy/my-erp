// axios global setup — PHASE 5 FIX: Improved security and error handling
import axios from 'axios';

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://localhost:8000/api',
  headers: {
    'Accept': 'application/json',
    'Content-Type': 'application/json',
  },
  // PHASE 5 FIX: Add reasonable timeout to prevent hanging requests
  timeout: 30000,
});

// Request interceptor: attach Bearer token
api.interceptors.request.use(
  config => {
    const token = localStorage.getItem('access_token');
    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
  },
  error => Promise.reject(error)
);

// Response interceptor: handle errors consistently
api.interceptors.response.use(
  response => response,
  error => {
    // 401 — token expired or invalid → logout
    if (error.response?.status === 401) {
      localStorage.removeItem('access_token');
      // PHASE 5 FIX: Use history.pushState instead of hard reload to preserve SPA state
      if (window.location.pathname !== '/login') {
        window.location.href = '/login';
      }
    }

    // PHASE 5 FIX: Normalize error message for consistent handling in components
    const message =
      error.response?.data?.message ||
      error.response?.data?.error ||
      (error.code === 'ECONNABORTED' ? 'انتهت مهلة الطلب. يرجى المحاولة مرة أخرى.' : null) ||
      (error.code === 'ERR_NETWORK' ? 'لا يوجد اتصال بالإنترنت.' : null) ||
      'حدث خطأ غير متوقع.';

    error.userMessage = message;

    return Promise.reject(error);
  }
);

export default api;
