import React, { useState, useEffect, useMemo, useCallback, lazy, Suspense, useRef } from 'react';
import { useAuth } from '../01-foundation/app-shell-auth/AuthContext';
import api from '../../config/api';
import { dashboardRoleDisplayName } from '../../utils/dashboardRole';
import { AlertCircle, RefreshCw } from 'lucide-react';
import { Skeleton } from './DashboardShared';
import DateRangeFilter from './DateRangeFilter';
import { useOrdersRealTime } from '../../hooks/useOrdersRealTime';
import { useWarehouseRealTime } from '../../hooks/useWarehouseRealTime';
import { useShippingRealTime } from '../../hooks/useShippingRealTime';
import { useAccountingRealTime } from '../../hooks/useAccountingRealTime';
import { useInventoryRealTime } from '../../hooks/useInventoryRealTime';
import { useReturnsRealTime } from '../../hooks/useReturnsRealTime';

// Lazy load dashboard components
const AdminDashboard         = lazy(() => import('./AdminDashboard'));
const ModerationDashboard    = lazy(() => import('./ModerationDashboard'));
const ConfirmationDashboard  = lazy(() => import('./ConfirmationDashboard'));
const ShippingTeamDashboard  = lazy(() => import('./ShippingTeamDashboard'));
const WarehouseManagerDashboard = lazy(() => import('./WarehouseManagerDashboard'));
const AccountantDashboard    = lazy(() => import('./AccountantDashboard'));

const DashboardHome = () => {
  const { user } = useAuth();
  const [data, setData]       = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError]     = useState('');

  // Default filter = current month
  const [filter, setFilter] = useState({ preset: 'month', from: null, to: null });

  const role = dashboardRoleDisplayName(user) || '';
  const isMultiRoleUser = (user?.roles?.length ?? 0) > 1;

  const load = useCallback(async (f) => {
    setLoading(true);
    setError('');
    try {
      const params = {};
      if (f.preset && f.preset !== 'custom') {
        params.preset = f.preset;
      } else if (f.from && f.to) {
        params.from = f.from;
        params.to   = f.to;
      } else {
        params.preset = 'month';
      }
      const res = await api.get('/dashboard/stats', { params });
      setData(res.data);
    } catch (err) {
      setError(err.response?.data?.message || 'فشل تحميل بيانات الداشبورد');
    } finally {
      setLoading(false);
    }
  }, []);

  // Load on mount + whenever filter changes
  useEffect(() => { load(filter); }, [filter, load]);

  // 🔴 Real-Time: refresh dashboard on ANY domain event (orders, warehouse, shipping,
  // accounting, inventory, returns). Debounced 2s to batch rapid successive events.
  const debounceRef = useRef(null);
  const debouncedReload = useCallback(() => {
    if (debounceRef.current) clearTimeout(debounceRef.current);
    debounceRef.current = setTimeout(() => { load(filter); }, 2000);
  }, [load, filter]);

  useOrdersRealTime({
    onNewOrder:      debouncedReload,
    onStatusChanged: debouncedReload,
  });
  useWarehouseRealTime({
    onNewTask:       debouncedReload,
    onTaskCompleted: debouncedReload,
  });
  useShippingRealTime({
    onOrderReady:      debouncedReload,
    onShipmentChanged: debouncedReload,
  });
  useAccountingRealTime({
    onPaymentReceived: debouncedReload,
    onExpenseChanged:  debouncedReload,
  });
  useInventoryRealTime({
    onStockChanged: debouncedReload,
  });
  useReturnsRealTime({
    onReturnChanged: debouncedReload,
  });


  const dashboardMap = useMemo(() => ({
    admin:              AdminDashboard,
    moderation:         ModerationDashboard,
    confirmation:       ConfirmationDashboard,
    shipping_team:      ShippingTeamDashboard,
    warehouse_manager:  WarehouseManagerDashboard,
    accountant:         AccountantDashboard,
  }), []);

  const DashboardComponent = isMultiRoleUser ? AdminDashboard : (dashboardMap[role] || AdminDashboard);

  // ── Filter Bar ──────────────────────────────────────────────────────────
  const FilterBar = (
    <div style={{
      display: 'flex', alignItems: 'center', justifyContent: 'space-between',
      padding: '12px 20px', background: '#fff', borderRadius: '16px',
      border: '1px solid #f1f5f9', boxShadow: '0 1px 4px rgba(0,0,0,.05)',
      marginBottom: '8px',
    }}>
      <div style={{ fontSize: '13px', fontWeight: 700, color: '#64748b' }}>
        {loading ? (
          <span style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
            <RefreshCw size={14} style={{ animation: 'spin 1s linear infinite' }} />
            جاري التحديث...
          </span>
        ) : data?.filter ? (
          <span>
            الفترة: <strong style={{ color: '#334155' }}>{data.filter.from}</strong>
            {' '}→{' '}
            <strong style={{ color: '#334155' }}>{data.filter.to}</strong>
          </span>
        ) : null}
      </div>
      <DateRangeFilter value={filter} onChange={setFilter} />
    </div>
  );

  // ── Loading (first fetch — no data yet) ─────────────────────────────────
  if (loading && !data) {
    return (
      <div style={{ display: 'flex', flexDirection: 'column', gap: '24px' }}>
        {FilterBar}
        <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', height: '300px', color: 'var(--text-muted)', gap: '12px' }}>
          <svg style={{ animation: 'spin 1s linear infinite', width: '24px', height: '24px' }} viewBox="0 0 24 24" fill="none">
            <circle cx="12" cy="12" r="10" stroke="#e2e8f0" strokeWidth="3" />
            <path d="M12 2a10 10 0 0 1 10 10" stroke="#2563eb" strokeWidth="3" strokeLinecap="round" />
          </svg>
          <span style={{ fontSize: '14px', fontWeight: 600 }}>جاري تحميل البيانات...</span>
        </div>
      </div>
    );
  }

  // ── Error ───────────────────────────────────────────────────────────────
  if (error) {
    return (
      <div style={{ display: 'flex', flexDirection: 'column', gap: '24px' }}>
        {FilterBar}
        <div className="card" style={{ padding: '40px', textAlign: 'center' }}>
          <AlertCircle size={48} style={{ color: '#dc2626', marginBottom: '16px' }} />
          <h3 style={{ color: '#dc2626', marginBottom: '8px' }}>حدث خطأ</h3>
          <p style={{ color: 'var(--text-muted)', fontSize: '13px' }}>{error}</p>
          <button
            className="btn btn-primary"
            onClick={() => load(filter)}
            style={{ marginTop: '16px' }}
          >
            إعادة المحاولة
          </button>
        </div>
      </div>
    );
  }

  // ── Main Render ─────────────────────────────────────────────────────────
  return (
    <div style={{ display: 'flex', flexDirection: 'column', gap: '20px', animation: 'fade-in 0.5s ease' }}>
      {FilterBar}
      <Suspense fallback={
        <div style={{ display: 'flex', flexDirection: 'column', gap: '24px' }}>
          <div className="skeleton" style={{ height: '100px', borderRadius: '16px' }} />
          <div className="kpi-grid"><Skeleton height="130px" count={8} /></div>
        </div>
      }>
        {/* No overlay — FilterBar already shows the loading spinner */}
          <DashboardComponent data={data} />
      </Suspense>
    </div>
  );
};

export default DashboardHome;
