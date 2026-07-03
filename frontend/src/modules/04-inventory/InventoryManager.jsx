import React, { useState, useEffect, useCallback, useMemo } from 'react';
import { useSearchParams } from 'react-router-dom';
import { motion, AnimatePresence } from 'framer-motion';
import { createPortal } from 'react-dom';
import api from '../../config/api';
import { Package, RefreshCw, AlertTriangle, Building2, MapPin, CheckCircle, Activity, Box, Boxes, Search, Plus, X, Pencil, Trash2, Loader, ChevronDown, RotateCcw } from 'lucide-react';
import { useOrdersRealTime } from '../../hooks/useOrdersRealTime';
import { useWarehouseRealTime } from '../../hooks/useWarehouseRealTime';
import { useInventoryRealTime } from '../../hooks/useInventoryRealTime';
import OrderReturnsModal from './OrderReturnsModal';

import PageNavbar from '../../components/PageNavbar';
import { useAuth } from '../01-foundation/app-shell-auth/AuthContext';

const TABS = [
  { key: 'balances',  label: 'أرصدة المخزون', icon: <Package size={18} /> },
  { key: 'movements', label: 'سجل الحركات',   icon: <Activity size={18} /> },
  { key: 'alerts',    label: 'تنبيهات النواقص', icon: <AlertTriangle size={18} /> },
];

const movementColor = (type) => {
  const map = {
    intake:           { bg: 'rgba(16, 185, 129, 0.1)', col: '#10b981', label: 'استقبال بضاعة' },
    reservation:      { bg: 'rgba(245, 158, 11, 0.1)', col: '#f59e0b', label: 'حجز للطلب' },
    release:          { bg: 'rgba(14, 165, 233, 0.1)', col: '#0ea5e9', label: 'إفراج عن حجز' },
    return:           { bg: 'rgba(139, 92, 246, 0.1)', col: '#8b5cf6', label: 'مرتجع شحن (عدم استلام)' },
    return_restore:   { bg: 'rgba(139, 92, 246, 0.1)', col: '#8b5cf6', label: 'مرتجع (طلب استرجاع)' },
    exchange_restore: { bg: 'rgba(99, 102, 241, 0.1)', col: '#6366f1', label: 'مرتجع (طلب استبدال)' },
    adjustment:       { bg: 'rgba(100, 116, 139, 0.1)', col: '#64748b', label: 'تسوية يدوية' },
  };
  return map[type] || { bg: 'rgba(0,0,0,0.05)', col: '#64748b', label: type };
};

const alertVariantDetails = (alert) => {
  const details = [
    alert.sku,
    alert.color,
    alert.size,
  ].filter(Boolean);

  return details.length ? details.join(' · ') : '—';
};

const TAB_KEYS = new Set(TABS.map((t) => t.key));

const InventoryManager = () => {
  const { hasPermission } = useAuth();
  const canManageInventory = hasPermission('inventory.manage');

  const [searchParams, setSearchParams] = useSearchParams();
  const [tab, setTabState] = useState(() => {
    const t = searchParams.get('tab');
    return t && TAB_KEYS.has(t) ? t : 'balances';
  });
  const setTab = useCallback((next) => {
    setTabState(next);
    setSearchParams((prev) => {
      const p = new URLSearchParams(prev);
      if (next === 'balances') p.delete('tab');
      else p.set('tab', next);
      return p;
    }, { replace: true });
  }, [setSearchParams]);

  useEffect(() => {
    const t = searchParams.get('tab');
    if (t && TAB_KEYS.has(t)) setTabState(t);
    else if (!t) setTabState('balances');
  }, [searchParams]);
  const [showIntakeModal, setShowIntakeModal] = useState(false);
  const [showWarehouseModal, setShowWarehouseModal] = useState(false);
  const [showReturnsModal, setShowReturnsModal] = useState(false);
  const [warehouseEdit, setWarehouseEdit] = useState(null);
  const [balances,   setBalances]   = useState([]);
  const [movements,  setMovements]  = useState([]);
  const [alerts,     setAlerts]     = useState([]);
  const [warehouses, setWarehouses] = useState([]);
  const [loading,    setLoading]    = useState(true);
  const [error,      setError]      = useState('');
  const [search,     setSearch]     = useState('');
  const [expandedProducts, setExpandedProducts] = useState({});
  const [expandedAlertProducts, setExpandedAlertProducts] = useState({});
  const [filterMovementType, setFilterMovementType] = useState('all');

  const filteredMovements = useMemo(() => {
    if (filterMovementType === 'all') return movements;
    if (filterMovementType === 'return') {
      return movements.filter(m => m.movement_type === 'return' || m.movement_type === 'return_restore');
    }
    return movements.filter(m => m.movement_type === filterMovementType);
  }, [movements, filterMovementType]);

  const toggleProduct = (productId) => {
    setExpandedProducts(prev => ({ ...prev, [productId]: !prev[productId] }));
  };

  const toggleAlertProduct = (productName) => {
    setExpandedAlertProducts(prev => ({ ...prev, [productName]: !prev[productName] }));
  };

  const fetchAll = async () => {
    setLoading(true); setError('');
    try {
      const [bRes, mRes, aRes, wRes] = await Promise.allSettled([
        api.get('/inventory/balances'),
        api.get('/inventory/movements'),
        api.get('/inventory/alerts/low-stock'),
        api.get('/inventory/warehouses'),
      ]);
      if (bRes.status === 'fulfilled') setBalances(bRes.value.data?.data ?? bRes.value.data ?? []);
      if (mRes.status === 'fulfilled') setMovements(mRes.value.data?.data ?? mRes.value.data ?? []);
      if (aRes.status === 'fulfilled') setAlerts(aRes.value.data.alerts || []);
      if (wRes.status === 'fulfilled') setWarehouses(wRes.value.data?.data ?? wRes.value.data ?? []);
    } catch { setError('فشل تحميل بيانات المخزون'); }
    finally { setLoading(false); }
  };

  useEffect(() => { fetchAll(); }, []);

  const debouncedRefresh = useCallback(() => {
    if (debouncedRefresh._t) clearTimeout(debouncedRefresh._t);
    debouncedRefresh._t = setTimeout(() => { void fetchAll(); }, 800);
  }, []);

  useInventoryRealTime({
    onStockChanged: debouncedRefresh,
  });
  useOrdersRealTime({
    onStatusChanged: debouncedRefresh,
  });
  useWarehouseRealTime({
    onNewTask: debouncedRefresh,
  });


  const openWarehouseCreate = useCallback(() => {
    setWarehouseEdit(null);
    setShowWarehouseModal(true);
  }, []);

  const openWarehouseEdit = useCallback((w) => {
    setWarehouseEdit(w);
    setShowWarehouseModal(true);
  }, []);

  const handleDeleteWarehouse = async (w) => {
    if (!canManageInventory) return;
    const ok = window.confirm(`حذف المستودع «${w.name}»؟ لا يمكن الحذف إذا كان مرتبطاً بمخزون.`);
    if (!ok) return;
    try {
      await api.delete(`/inventory/warehouses/${w.id}`);
      await fetchAll();
    } catch (err) {
      window.alert(err.response?.data?.message || 'تعذر حذف المستودع');
    }
  };

  const filteredBalances = balances.filter(s => {
    const name = s.variant?.product?.name || '';
    const sku  = s.variant?.sku || '';
    return name.toLowerCase().includes(search.toLowerCase()) || sku.toLowerCase().includes(search.toLowerCase());
  });

  const groupedProducts = filteredBalances.reduce((acc, s) => {
    const productId = s.variant?.product?.id || 'unknown';
    const productName = s.variant?.product?.name || '—';
    if (!acc[productId]) {
      acc[productId] = { id: productId, name: productName, variants: [] };
    }
    acc[productId].variants.push(s);
    return acc;
  }, {});
  const productsList = Object.values(groupedProducts);

  const groupedAlerts = useMemo(() => {
    const groups = alerts.reduce((acc, alert) => {
      const productName = alert.product_name || 'N/A';
      if (!acc[productName]) {
        acc[productName] = {
          productName,
          alerts: [],
          outOfStockCount: 0,
          lowStockCount: 0,
        };
      }

      acc[productName].alerts.push(alert);
      if (alert.is_out_of_stock) acc[productName].outOfStockCount += 1;
      else acc[productName].lowStockCount += 1;

      return acc;
    }, {});

    return Object.values(groups).map((group) => ({
      ...group,
      alerts: group.alerts.sort((a, b) => Number(b.is_out_of_stock) - Number(a.is_out_of_stock) || (a.current_qty ?? 0) - (b.current_qty ?? 0)),
    }));
  }, [alerts]);

  const totalItems = balances.reduce((acc, curr) => acc + (curr.qty || 0), 0);
  const totalProducts = productsList.length;
  const totalVariants = new Set(
    balances
      .map((balance) => balance.variant?.id)
      .filter(Boolean)
  ).size;
  const motionEnabled = Boolean(motion);

  if (loading) return (
    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', height: '300px', gap: '12px', color: 'var(--text-muted)' }}>
      <svg style={{ animation: 'spin 1s linear infinite', width: '22px', height: '22px' }} viewBox="0 0 24 24" fill="none">
        <circle cx="12" cy="12" r="10" stroke="#e2e8f0" strokeWidth="3" />
        <path d="M12 2a10 10 0 0 1 10 10" stroke="#2563eb" strokeWidth="3" strokeLinecap="round" />
      </svg>
      <span style={{ fontSize: '14px', fontWeight: 600 }}>جاري التحميل...</span>
    </div>
  );

  return (
    <motion.div initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: motionEnabled ? 0.5 : 0 }}>
      <PageNavbar
        title="إدارة المخزون"
        subtitle="مراقبة الأرصدة وحركات المخزون والمستودعات"
        breadcrumbs={['المخزون', 'إدارة المخزون']}
        actions={
          <div style={{ display: 'flex', gap: '12px', flexWrap: 'wrap' }}>
            {tab === 'warehouses' && canManageInventory && (
              <button type="button" className="btn-magic" onClick={openWarehouseCreate} style={{ padding: '10px 24px', fontSize: '13px', background: 'linear-gradient(135deg, #0ea5e9, #0284c7)' }}>
                <Plus size={16} /> مستودع جديد
              </button>
            )}
            <button type="button" className="btn-magic" onClick={() => setShowReturnsModal(true)} style={{ padding: '10px 24px', fontSize: '13px', background: 'linear-gradient(135deg, #4f46e5, #4338ca)' }}>
               <RotateCcw size={16} /> تسجيل مرتجعات
            </button>
            <button type="button" className="btn-magic" onClick={() => setShowIntakeModal(true)} style={{ padding: '10px 24px', fontSize: '13px', background: 'linear-gradient(135deg, #10b981, #059669)' }}>
               <Plus size={16} /> استلام بضاعة جديدة
            </button>
            <button type="button" className="btn-magic" onClick={fetchAll} style={{ padding: '10px 24px', fontSize: '13px' }}>
              <RefreshCw size={16} /> تحديث البيانات
            </button>
          </div>
        }
      />
      {error && (
        <div className="card" style={{ marginBottom: '16px', border: '1px solid #fecaca', background: '#fff1f2', color: '#be123c', fontWeight: 700 }}>
          {error}
        </div>
      )}

      <div className="stats-grid" style={{ marginBottom: '32px' }}>
        <StatCard label="عدد المنتجات" value={totalProducts.toLocaleString()} color="#6366f1" icon={<Package size={24} />} />
        <StatCard label="عدد المتغيرات" value={totalVariants.toLocaleString()} color="#8b5cf6" icon={<Boxes size={24} />} />
        <StatCard label="إجمالي الوحدات" value={totalItems.toLocaleString()} color="#0ea5e9" icon={<Box size={24} />} />
        <StatCard label="تنبيهات النواقص" value={alerts.length} color="#f43f5e" icon={<AlertTriangle size={24} />} badge={alerts.length > 0 ? "هام" : null} />
      </div>

      <div className="card" style={{ padding: '12px', marginBottom: '32px', display: 'flex', gap: '8px', flexWrap: 'wrap' }}>
        {TABS.map(t => (
          <button
            key={t.key}
            onClick={() => setTab(t.key)}
            style={{
              padding: '12px 24px', 
              borderRadius: '14px', 
              border: tab === t.key ? '2px solid #0ea5e9' : '2px solid transparent', 
              cursor: 'pointer',
              fontWeight: 800, 
              fontSize: '14px', 
              transition: 'all 0.3s ease',
              backgroundColor: tab === t.key ? '#eff6ff' : 'transparent',
              color: tab === t.key ? '#0ea5e9' : '#64748b',
              display: 'flex', 
              alignItems: 'center', 
              gap: '10px',
            }}
            onMouseEnter={(e) => {
              if (tab !== t.key) {
                e.currentTarget.style.backgroundColor = '#f8fafc';
              }
            }}
            onMouseLeave={(e) => {
              if (tab !== t.key) {
                e.currentTarget.style.backgroundColor = 'transparent';
              }
            }}
          >
            {React.cloneElement(t.icon, { color: tab === t.key ? '#0ea5e9' : '#94a3b8' })}
            {t.label}
            {t.key === 'alerts' && alerts.length > 0 && (
              <span style={{ 
                backgroundColor: '#fee2e2', 
                color: '#dc2626', 
                borderRadius: '12px', 
                padding: '2px 8px',
                fontSize: '11px', 
                fontWeight: 900,
                border: '1px solid #fecaca'
              }}>
                {alerts.length}
              </span>
            )}
          </button>
        ))}
      </div>

      <AnimatePresence mode="wait">
        <motion.div
          key={tab}
          initial={{ opacity: 0, x: -10 }}
          animate={{ opacity: 1, x: 0 }}
          exit={{ opacity: 0, x: 10 }}
          transition={{ duration: 0.3 }}
          className="card"
          style={{ minHeight: '400px' }}
        >
          {tab === 'balances' && (
            <>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '28px' }}>
                <div style={{ position: 'relative', width: '360px' }}>
                  <Search size={18} style={{ position: 'absolute', right: '16px', top: '14px', color: '#94a3b8' }} />
                  <input
                    className="input-field"
                    style={{ paddingRight: '46px', margin: 0, borderRadius: '16px', background: 'rgba(255,255,255,0.4)' }}
                    placeholder="ابحث بالمنتج أو الـ SKU..."
                    value={search}
                    onChange={e => setSearch(e.target.value)}
                  />
                </div>
              </div>

              <div className="table-wrapper" style={{ border: 'none', boxShadow: 'none', background: 'transparent' }}>
                {productsList.length === 0 ? (
                  <div style={{ textAlign: 'center', padding: '80px', color: '#94a3b8' }}>
                    <Box size={48} style={{ marginBottom: '16px', opacity: 0.3 }} />
                    <div style={{ fontWeight: 700, fontSize: '18px' }}>لا توجد بيانات متاحة</div>
                  </div>
                ) : (
                  <table>
                    <thead>
                      <tr>
                        <th style={{ width: '40px' }}></th>
                        <th>المنتج</th>
                        <th>عدد المتغيرات</th>
                        <th>إجمالي الكمية</th>
                        <th>الحالة</th>
                      </tr>
                    </thead>
                    <tbody>
                      {productsList.map((product, i) => {
                        const isExpanded = expandedProducts[product.id];
                        const totalQty = product.variants.reduce((sum, v) => sum + (v.qty ?? 0), 0);
                        const hasCritical = product.variants.some(v => (v.qty ?? 0) === 0);
                        const hasLow = product.variants.some(v => { const q = v.qty ?? 0; return q > 0 && q <= 5; });
                        return (
                          <React.Fragment key={product.id}>
                            <motion.tr
                              initial={{ opacity: 0, y: 10 }}
                              animate={{ opacity: 1, y: 0 }}
                              transition={{ delay: i * 0.05 }}
                              onClick={() => toggleProduct(product.id)}
                              style={{ cursor: 'pointer', backgroundColor: isExpanded ? '#f0f9ff' : 'transparent', transition: 'background-color 0.2s' }}
                            >
                              <td style={{ textAlign: 'center', width: '40px' }}>
                                <motion.div
                                  animate={{ rotate: isExpanded ? 180 : 0 }}
                                  transition={{ duration: 0.2 }}
                                  style={{ display: 'inline-flex' }}
                                >
                                  <ChevronDown size={18} color="#64748b" />
                                </motion.div>
                              </td>
                              <td>
                                <div style={{ fontWeight: 800, color: '#1e293b', fontSize: '15px' }}>{product.name}</div>
                              </td>
                              <td>
                                <span style={{ background: 'rgba(14, 165, 233, 0.08)', color: '#0ea5e9', padding: '4px 12px', borderRadius: '10px', fontSize: '12px', fontWeight: 800 }}>
                                  {product.variants.length} متغير
                                </span>
                              </td>
                              <td style={{ fontWeight: 900, fontSize: '18px', color: hasCritical ? '#f43f5e' : hasLow ? '#f59e0b' : '#10b981' }}>
                                {totalQty}
                              </td>
                              <td>
                                <span style={{
                                  padding: '6px 14px', borderRadius: '12px', fontSize: '11px', fontWeight: 800,
                                  backgroundColor: hasCritical ? 'rgba(244, 63, 94, 0.1)' : hasLow ? 'rgba(245, 158, 11, 0.1)' : 'rgba(16, 185, 129, 0.1)',
                                  color: hasCritical ? '#f43f5e' : hasLow ? '#f59e0b' : '#10b981',
                                  display: 'inline-flex', alignItems: 'center', gap: '6px'
                                }}>
                                  <div style={{ width: '6px', height: '6px', borderRadius: '50%', backgroundColor: 'currentColor' }} />
                                  {hasCritical ? 'يوجد نفاذ' : hasLow ? 'مخزون منخفض' : 'متاح'}
                                </span>
                              </td>
                            </motion.tr>
                            <AnimatePresence>
                              {isExpanded && (
                                <motion.tr
                                  initial={{ opacity: 0, height: 0 }}
                                  animate={{ opacity: 1, height: 'auto' }}
                                  exit={{ opacity: 0, height: 0 }}
                                  transition={{ duration: 0.25 }}
                                >
                                  <td colSpan={5} style={{ padding: 0, border: 'none' }}>
                                    <motion.div
                                      initial={{ opacity: 0, y: -10 }}
                                      animate={{ opacity: 1, y: 0 }}
                                      exit={{ opacity: 0, y: -10 }}
                                      style={{ padding: '12px 16px 16px 56px', background: '#f8fafc', borderBottom: '2px solid #e2e8f0' }}
                                    >
                                      <table style={{ width: '100%', borderCollapse: 'collapse' }}>
                                        <thead>
                                          <tr style={{ borderBottom: '1px solid #e2e8f0' }}>
                                            <th style={{ padding: '8px 12px', fontSize: '12px', fontWeight: 700, color: '#64748b', textAlign: 'right' }}>الرمز (SKU)</th>
                                            <th style={{ padding: '8px 12px', fontSize: '12px', fontWeight: 700, color: '#64748b', textAlign: 'right' }}>اللون</th>
                                            <th style={{ padding: '8px 12px', fontSize: '12px', fontWeight: 700, color: '#64748b', textAlign: 'right' }}>الحجم</th>
                                            <th style={{ padding: '8px 12px', fontSize: '12px', fontWeight: 700, color: '#64748b', textAlign: 'right' }}>الكمية المتاحة</th>
                                            <th style={{ padding: '8px 12px', fontSize: '12px', fontWeight: 700, color: '#64748b', textAlign: 'right' }}>الحالة</th>
                                          </tr>
                                        </thead>
                                        <tbody>
                                          {product.variants.map((s) => {
                                            const qty = s.qty ?? 0;
                                            const isCritical = qty === 0;
                                            const isLow = qty > 0 && qty <= 5;
                                            return (
                                              <tr key={s.id} style={{ borderBottom: '1px solid #f1f5f9' }}>
                                                <td style={{ padding: '10px 12px' }}>
                                                  <code style={{ background: 'rgba(14, 165, 233, 0.05)', color: '#0ea5e9', padding: '4px 10px', borderRadius: '8px', fontSize: '12px', fontWeight: 700 }}>
                                                    {s.variant?.sku || '—'}
                                                  </code>
                                                </td>
                                                <td style={{ padding: '10px 12px' }}>
                                                  {s.variant?.color ? (
                                                    <span style={{ display: 'flex', alignItems: 'center', gap: '6px', fontSize: '13px', fontWeight: 600 }}>
                                                      <span style={{ width: '12px', height: '12px', borderRadius: '50%', backgroundColor: s.variant.color.hex_code || '#ccc', border: '1px solid rgba(0,0,0,0.1)', flexShrink: 0 }} />
                                                      {s.variant.color.name}
                                                    </span>
                                                  ) : <span style={{ color: '#94a3b8', fontSize: '12px' }}>—</span>}
                                                </td>
                                                <td style={{ padding: '10px 12px' }}>
                                                  {s.variant?.size ? (
                                                    <span style={{ background: 'rgba(0,0,0,0.04)', padding: '4px 10px', borderRadius: '8px', fontSize: '12px', fontWeight: 800 }}>
                                                      {s.variant.size.name}
                                                    </span>
                                                  ) : <span style={{ color: '#94a3b8', fontSize: '12px' }}>—</span>}
                                                </td>
                                                <td style={{ padding: '10px 12px', fontWeight: 900, fontSize: '16px', color: isCritical ? '#f43f5e' : isLow ? '#f59e0b' : '#10b981' }}>
                                                  {qty}
                                                </td>
                                                <td style={{ padding: '10px 12px' }}>
                                                  <span style={{
                                                    padding: '4px 12px', borderRadius: '10px', fontSize: '11px', fontWeight: 800,
                                                    backgroundColor: isCritical ? 'rgba(244, 63, 94, 0.1)' : isLow ? 'rgba(245, 158, 11, 0.1)' : 'rgba(16, 185, 129, 0.1)',
                                                    color: isCritical ? '#f43f5e' : isLow ? '#f59e0b' : '#10b981',
                                                    display: 'inline-flex', alignItems: 'center', gap: '5px'
                                                  }}>
                                                    <div style={{ width: '5px', height: '5px', borderRadius: '50%', backgroundColor: 'currentColor' }} />
                                                    {isCritical ? 'نفذ' : isLow ? 'منخفض' : 'متاح'}
                                                  </span>
                                                </td>
                                              </tr>
                                            );
                                          })}
                                        </tbody>
                                      </table>
                                    </motion.div>
                                  </td>
                                </motion.tr>
                              )}
                            </AnimatePresence>
                          </React.Fragment>
                        );
                      })}
                    </tbody>
                  </table>
                )}
              </div>
            </>
          )}

          {tab === 'movements' && (
            <div style={{ padding: '16px' }}>
              <div style={{ display: 'flex', gap: '8px', marginBottom: '20px', flexWrap: 'wrap' }}>
                {[
                  { key: 'all', label: 'الكل' },
                  { key: 'intake', label: 'استقبال' },
                  { key: 'return', label: 'المرتجع' },
                  { key: 'reservation', label: 'حجز' },
                  { key: 'adjustment', label: 'تسوية يدوية' },
                ].map(f => {
                  const active = filterMovementType === f.key;
                  return (
                    <button
                      key={f.key}
                      onClick={() => setFilterMovementType(f.key)}
                      style={{
                        padding: '8px 16px',
                        borderRadius: '10px',
                        border: 'none',
                        cursor: 'pointer',
                        fontWeight: 700,
                        fontSize: '12px',
                        backgroundColor: active ? '#0ea5e9' : '#f1f5f9',
                        color: active ? '#fff' : '#64748b',
                        transition: 'all 0.2s ease',
                      }}
                    >
                      {f.label}
                    </button>
                  );
                })}
              </div>

              <div className="table-wrapper" style={{ border: 'none', boxShadow: 'none', background: 'transparent' }}>
                <table>
                  <thead>
                    <tr>
                      <th>التاريخ</th>
                      <th>المنتج</th>
                      <th>نوع الحركة</th>
                      <th>التغيير</th>
                      <th>المرجع</th>
                    </tr>
                  </thead>
                  <tbody>
                    {filteredMovements.length === 0 ? (
                      <tr><td colSpan={5} style={{ textAlign: 'center', padding: '80px', color: '#94a3b8' }}>لا توجد حركات مطابقة</td></tr>
                    ) : filteredMovements.map((m, i) => {
                      const style = movementColor(m.movement_type);
                      return (
                        <motion.tr key={m.id} initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: i * 0.03 }}>
                          <td style={{ fontSize: '12px', color: '#94a3b8', fontWeight: 600 }}>
                            {new Date(m.created_at).toLocaleDateString('ar-EG', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' })}
                          </td>
                          <td>
                            <div style={{ fontWeight: 800, color: '#1e293b' }}>{m.stock?.variant?.product?.name || '—'}</div>
                            <div style={{ fontSize: '11px', color: '#94a3b8', fontFamily: 'monospace', marginTop: '2px' }}>{m.stock?.variant?.sku}</div>
                            {m.notes && (
                              <div style={{ fontSize: '11px', color: '#6366f1', fontWeight: 700, marginTop: '4px' }}>
                                📝 {m.notes}
                              </div>
                            )}
                          </td>
                          <td>
                            <span style={{ padding: '6px 14px', borderRadius: '10px', fontSize: '12px', fontWeight: 800, backgroundColor: style.bg, color: style.col }}>
                              {style.label}
                            </span>
                          </td>
                          <td style={{ fontWeight: 900, fontSize: '18px', color: m.qty_change < 0 ? '#f43f5e' : '#10b981' }}>
                            {m.qty_change > 0 ? `+${m.qty_change}` : m.qty_change}
                          </td>
                          <td style={{ fontSize: '13px', fontWeight: 600, color: '#64748b' }}>
                            {m.reference_type ? (
                              <span style={{ background: 'rgba(0,0,0,0.03)', padding: '4px 10px', borderRadius: '8px' }}>
                                {m.reference_type} #{m.reference_id}
                              </span>
                            ) : '—'}
                          </td>
                        </motion.tr>
                      );
                    })}
                  </tbody>
                </table>
              </div>
            </div>
          )}

          {tab === 'alerts' && (
            <div style={{ padding: '10px' }}>
              {alerts.length === 0 ? (
                <div style={{ textAlign: 'center', padding: '80px', backgroundColor: 'rgba(16, 185, 129, 0.04)', borderRadius: '24px', display: 'flex', flexDirection: 'column', alignItems: 'center', gap: '16px' }}>
                  <div style={{ backgroundColor: '#10b981', color: '#fff', padding: '16px', borderRadius: '50%' }}>
                    <CheckCircle size={40} />
                  </div>
                  <div style={{ fontWeight: 900, fontSize: '20px', color: '#065f46' }}>جميع الأرصدة في حالة ممتازة</div>
                  <p style={{ color: '#059669', maxWidth: '300px', margin: 0 }}>لا توجد منتجات حالياً وصلت لحد الطلب الأدنى.</p>
                </div>
              ) : (
                <div className="table-wrapper" style={{ border: 'none', boxShadow: 'none', background: 'transparent' }}>
                  <table>
                    <thead>
                      <tr>
                        <th>المنتج</th>
                        <th>التفاصيل</th>
                        <th>الكمية</th>
                        <th>الحد الأدنى</th>
                        <th>الحالة</th>
                      </tr>
                    </thead>
                    <tbody>
                      {groupedAlerts.map((group, groupIndex) => {
                        const isOpen = Boolean(expandedAlertProducts[group.productName]);

                        return (
                          <React.Fragment key={group.productName}>
                            <motion.tr initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: groupIndex * 0.04 }}>
                              <td colSpan={5} style={{ padding: 0, background: isOpen ? '#f8fbff' : '#fff' }}>
                                <button
                                  type="button"
                                  onClick={() => toggleAlertProduct(group.productName)}
                                  style={{
                                    width: '100%',
                                    border: 'none',
                                    background: 'transparent',
                                    padding: '18px 20px',
                                    display: 'flex',
                                    alignItems: 'center',
                                    gap: '14px',
                                    cursor: 'pointer',
                                    textAlign: 'right',
                                    fontFamily: 'var(--font)',
                                  }}
                                >
                                  <ChevronDown
                                    size={20}
                                    color="#64748b"
                                    style={{ transform: isOpen ? 'rotate(0deg)' : 'rotate(90deg)', transition: 'transform 0.2s ease', flexShrink: 0 }}
                                  />
                                  <div style={{ flex: 1, minWidth: 0 }}>
                                    <div style={{ fontSize: '15px', fontWeight: 900, color: '#1e293b' }}>{group.productName}</div>
                                    <div style={{ fontSize: '12px', fontWeight: 700, color: '#94a3b8', marginTop: '4px' }}>
                                      {group.alerts.length} متغير ناقص
                                    </div>
                                  </div>
                                  {group.outOfStockCount > 0 && (
                                    <span style={{ padding: '6px 12px', borderRadius: '12px', fontSize: '11px', fontWeight: 900, background: 'rgba(244, 63, 94, 0.1)', color: '#f43f5e', whiteSpace: 'nowrap' }}>
                                      {group.outOfStockCount} نفذ تماماً
                                    </span>
                                  )}
                                  {group.lowStockCount > 0 && (
                                    <span style={{ padding: '6px 12px', borderRadius: '12px', fontSize: '11px', fontWeight: 900, background: 'rgba(245, 158, 11, 0.1)', color: '#f59e0b', whiteSpace: 'nowrap' }}>
                                      {group.lowStockCount} رصيد حرج
                                    </span>
                                  )}
                                </button>
                              </td>
                            </motion.tr>

                            {isOpen && group.alerts.map((a, i) => (
                              <motion.tr
                                key={a.variant_id || a.stock_id}
                                initial={{ opacity: 0, y: 8 }}
                                animate={{ opacity: 1, y: 0 }}
                                transition={{ delay: i * 0.03 }}
                              >
                                <td style={{ color: '#94a3b8', fontWeight: 800, paddingRight: '52px' }}>متغير #{i + 1}</td>
                                <td><code style={{ background: 'rgba(14, 165, 233, 0.05)', color: '#0ea5e9', padding: '4px 10px', borderRadius: '8px', fontSize: '12px', whiteSpace: 'normal', lineHeight: 1.8 }}>{alertVariantDetails(a)}</code></td>
                                <td style={{ fontWeight: 900, fontSize: '20px', color: a.is_out_of_stock ? '#f43f5e' : '#f59e0b' }}>{a.current_qty}</td>
                                <td style={{ color: '#94a3b8', fontWeight: 600 }}>≤ {a.threshold}</td>
                                <td>
                                  <span style={{ padding: '6px 14px', borderRadius: '12px', fontSize: '11px', fontWeight: 900, backgroundColor: a.is_out_of_stock ? 'rgba(244, 63, 94, 0.1)' : 'rgba(245, 158, 11, 0.1)', color: a.is_out_of_stock ? '#f43f5e' : '#f59e0b' }}>
                                    {a.is_out_of_stock ? '● نفذ تماماً' : '● رصيد حرج'}
                                  </span>
                                </td>
                              </motion.tr>
                            ))}
                          </React.Fragment>
                        );
                      })}
                    </tbody>
                  </table>
                </div>
              )}
            </div>
          )}

          {tab === 'warehouses' && (
            <div style={{ padding: '8px' }}>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', gap: '16px', marginBottom: '20px', flexWrap: 'wrap' }}>
                <p style={{ margin: 0, fontSize: '14px', color: '#64748b', fontWeight: 600 }}>
                  أنشئ مستودعاً ثم استخدمه في «استلام بضاعة جديدة» وأرصدة المخزون.
                </p>
                {canManageInventory && (
                  <button type="button" className="btn-magic" onClick={openWarehouseCreate} style={{ padding: '10px 20px', fontSize: '13px', background: 'linear-gradient(135deg, #0ea5e9, #0284c7)', flexShrink: 0 }}>
                    <Plus size={16} /> إضافة مستودع
                  </button>
                )}
              </div>

              {warehouses.length === 0 ? (
                <div style={{ textAlign: 'center', padding: '72px 24px', borderRadius: '20px', background: 'linear-gradient(180deg, #f8fafc 0%, #fff 100%)', border: '1px dashed #cbd5e1' }}>
                  <Building2 size={48} style={{ color: '#94a3b8', marginBottom: '16px' }} />
                  <div style={{ fontWeight: 900, fontSize: '18px', color: '#334155', marginBottom: '8px' }}>لا يوجد مستودعات بعد</div>
                  <p style={{ margin: '0 0 20px', color: '#64748b', fontSize: '14px', maxWidth: '420px', marginLeft: 'auto', marginRight: 'auto' }}>
                    {canManageInventory
                      ? 'اضغط «إضافة مستودع» أو الزر أعلى الصفحة لإنشاء أول مستودع.'
                      : 'يحتاج مدير النظام أو من لديه صلاحية «إدارة المخزون» لإضافة مستودع.'}
                  </p>
                  {canManageInventory && (
                    <button type="button" className="btn-magic" onClick={openWarehouseCreate} style={{ padding: '12px 28px', fontSize: '14px', background: 'linear-gradient(135deg, #0ea5e9, #0284c7)' }}>
                      <Plus size={18} /> إضافة مستودع
                    </button>
                  )}
                </div>
              ) : (
                <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(280px, 1fr))', gap: '24px' }}>
                  {warehouses.map((w, i) => (
                    <motion.div
                      key={w.id}
                      initial={{ opacity: 0, scale: 0.9 }}
                      animate={{ opacity: 1, scale: 1 }}
                      transition={{ delay: i * 0.05 }}
                      whileHover={{ y: -4 }}
                      className="card"
                      style={{
                        padding: '28px',
                        position: 'relative',
                        overflow: 'hidden',
                      }}
                    >
                      <div style={{ position: 'absolute', top: '-10px', left: '-10px', opacity: 0.03 }}><Building2 size={80} /></div>
                      <div style={{ fontWeight: 900, fontSize: '18px', color: '#1e293b', display: 'flex', alignItems: 'center', gap: '12px', marginBottom: '16px', position: 'relative' }}>
                        <div style={{ backgroundColor: '#eff6ff', color: '#0ea5e9', padding: '10px', borderRadius: '12px', border: '2px solid #dbeafe' }}>
                          <Building2 size={20} />
                        </div>
                        {w.name}
                      </div>
                      {w.location ? (
                        <div style={{ fontSize: '14px', color: '#64748b', display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '20px', fontWeight: 600 }}>
                          <MapPin size={16} /> {w.location}
                        </div>
                      ) : (
                        <div style={{ fontSize: '13px', color: '#94a3b8', marginBottom: '20px' }}>بدون عنوان</div>
                      )}
                      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: '10px' }}>
                        <span style={{
                          padding: '6px 14px', borderRadius: '20px', fontSize: '11px', fontWeight: 800,
                          backgroundColor: w.is_active ? '#dcfce7' : '#f1f5f9',
                          color: w.is_active ? '#16a34a' : '#94a3b8',
                          border: w.is_active ? '1px solid #bbf7d0' : '1px solid #e2e8f0',
                        }}>
                          {w.is_active ? '● نشط' : '○ غير نشط'}
                        </span>
                        {canManageInventory && (
                          <div style={{ display: 'flex', gap: '6px' }}>
                            <button
                              type="button"
                              className="btn-secondary"
                              title="تعديل"
                              onClick={() => openWarehouseEdit(w)}
                              style={{ padding: '8px 12px', fontSize: '12px', display: 'flex', alignItems: 'center', gap: '6px' }}
                            >
                              <Pencil size={14} /> تعديل
                            </button>
                            <button
                              type="button"
                              className="btn-secondary"
                              title="حذف"
                              onClick={() => handleDeleteWarehouse(w)}
                              style={{ padding: '8px 12px', fontSize: '12px', color: '#dc2626', borderColor: '#fecaca' }}
                            >
                              <Trash2 size={14} />
                            </button>
                          </div>
                        )}
                      </div>
                    </motion.div>
                  ))}
                </div>
              )}
            </div>
          )}
        </motion.div>
      </AnimatePresence>

      {showIntakeModal && (
        <IntakeModal 
          onClose={() => setShowIntakeModal(false)} 
          onSuccess={() => { setShowIntakeModal(false); fetchAll(); }}
          warehouses={warehouses}
        />
      )}

      {showReturnsModal && (
        <OrderReturnsModal 
          onClose={() => setShowReturnsModal(false)}
          onSuccess={() => {
            setShowReturnsModal(false);
            fetchAll();
          }}
        />
      )}

      {showWarehouseModal && canManageInventory && (
        <WarehouseModal
          editing={warehouseEdit}
          onClose={() => { setShowWarehouseModal(false); setWarehouseEdit(null); }}
          onSaved={() => { setShowWarehouseModal(false); setWarehouseEdit(null); fetchAll(); }}
        />
      )}
    </motion.div>
  );
};

const StatCard = ({ label, value, icon, color, badge }) => (
  <motion.div 
    className="card" 
    style={{ 
      padding: '28px', 
      display: 'flex', 
      alignItems: 'center', 
      gap: '20px', 
      position: 'relative',
      transition: 'all 0.3s ease'
    }}
    whileHover={{ y: -4 }}
  >
    <div style={{
      width: '64px', 
      height: '64px', 
      borderRadius: '20px', 
      display: 'flex', 
      alignItems: 'center', 
      justifyContent: 'center',
      background: `${color}15`,
      color: color
    }}>
      {React.isValidElement(icon) ? React.cloneElement(icon, { color }) : icon}
    </div>
    <div>
      <div style={{ fontSize: '13px', fontWeight: 700, color: 'var(--text-muted)', marginBottom: '6px', textTransform: 'uppercase', letterSpacing: '0.5px' }}>{label}</div>
      <div style={{ fontSize: '32px', fontWeight: 900, color: 'var(--text)', letterSpacing: '-1px' }}>{value}</div>
    </div>
    {badge && (
      <span style={{ 
        position: 'absolute', 
        top: '16px', 
        left: '16px', 
        backgroundColor: '#fee2e2', 
        color: '#dc2626', 
        padding: '4px 10px', 
        borderRadius: '12px', 
        fontSize: '10px', 
        fontWeight: 800,
        border: '1px solid #fecaca'
      }}>
        {badge}
      </span>
    )}
  </motion.div>
);

const WarehouseModal = ({ editing, onClose, onSaved }) => {
  const [name, setName] = useState('');
  const [location, setLocation] = useState('');
  const [isActive, setIsActive] = useState(true);
  const [saving, setSaving] = useState(false);
  const [err, setErr] = useState('');

  useEffect(() => {
    if (editing) {
      setName(editing.name || '');
      setLocation(editing.location || '');
      setIsActive(editing.is_active !== false && editing.is_active !== 0);
    } else {
      setName('');
      setLocation('');
      setIsActive(true);
    }
    setErr('');
  }, [editing]);

  const handleSubmit = async (e) => {
    e.preventDefault();
    const n = name.trim();
    if (!n) {
      setErr('اسم المستودع مطلوب');
      return;
    }
    setSaving(true);
    setErr('');
    try {
      const payload = {
        name: n,
        location: location.trim() || null,
        is_active: isActive,
      };
      if (editing) {
        await api.put(`/inventory/warehouses/${editing.id}`, payload);
      } else {
        await api.post('/inventory/warehouses', payload);
      }
      onSaved();
    } catch (e2) {
      const data = e2.response?.data;
      let msg = data?.message;
      if (!msg && data?.errors) msg = Object.values(data.errors).flat().join(' ');
      setErr(msg || 'فشل الحفظ');
    } finally {
      setSaving(false);
    }
  };

  const title = editing ? 'تعديل مستودع' : 'مستودع جديد';

  const node = (
    <div className="modal-overlay" onClick={onClose} style={{ position: 'fixed', inset: 0, zIndex: 3100, background: 'rgba(15,23,42,0.24)', backdropFilter: 'blur(8px)', display: 'flex', alignItems: 'flex-start', justifyContent: 'center', overflowY: 'auto', padding: '24px 16px' }}>
      <motion.div
        initial={{ scale: 0.95, opacity: 0 }}
        animate={{ scale: 1, opacity: 1 }}
        className="modal-box"
        style={{ maxWidth: '480px', width: '100%', border: '1px solid #e2e8f0', borderRadius: '18px', boxShadow: '0 18px 42px rgba(15,23,42,0.16)' }}
        onClick={(e) => e.stopPropagation()}
      >
        <div className="modal-header" style={{ padding: '16px 20px' }}>
          <h3 style={{ fontSize: '18px', fontWeight: 900 }}>{title}</h3>
          <button type="button" onClick={onClose} style={{ width: '36px', height: '36px', borderRadius: '10px', border: '1px solid #e2e8f0', background: '#f8fafc', color: '#64748b', cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
            <X size={20} />
          </button>
        </div>
        <form onSubmit={handleSubmit}>
          <div style={{ padding: '16px 20px', display: 'flex', flexDirection: 'column', gap: '16px' }}>
            {err && <div className="alert alert-error" style={{ margin: 0 }}>{err}</div>}
            <div>
              <label className="label" style={{ display: 'block', marginBottom: '6px', fontWeight: 700 }}>اسم المستودع *</label>
              <input className="input-field" style={{ marginBottom: 0 }} value={name} onChange={(e) => setName(e.target.value)} placeholder="مثال: المستودع الرئيسي" autoFocus />
            </div>
            <div>
              <label className="label" style={{ display: 'block', marginBottom: '6px', fontWeight: 700 }}>الموقع (اختياري)</label>
              <input className="input-field" style={{ marginBottom: 0 }} value={location} onChange={(e) => setLocation(e.target.value)} placeholder="العنوان أو المنطقة" />
            </div>
            <label style={{ display: 'flex', alignItems: 'center', gap: '10px', fontWeight: 700, cursor: 'pointer', fontSize: '14px' }}>
              <input type="checkbox" checked={isActive} onChange={(e) => setIsActive(e.target.checked)} />
              المستودع نشط
            </label>
          </div>
          <div style={{ display: 'flex', gap: '10px', padding: '12px 20px 16px', borderTop: '1px solid #f1f5f9', background: '#f8fafc' }}>
            <button type="submit" className="btn-magic" disabled={saving} style={{ flex: 1, display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '8px' }}>
              {saving ? <><Loader size={16} style={{ animation: 'spin 1s linear infinite' }} /> جاري الحفظ...</> : (editing ? 'حفظ التعديلات' : 'إنشاء المستودع')}
            </button>
            <button type="button" className="btn-secondary" onClick={onClose}>إلغاء</button>
          </div>
        </form>
      </motion.div>
    </div>
  );
  return createPortal(node, document.body);
};

const IntakeModal = ({ onClose, onSuccess, warehouses }) => {
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');
  const [products, setProducts] = useState([]);
  const [selectedProduct, setSelectedProduct] = useState(null);
  const [search, setSearch] = useState('');
  const [searching, setSearching] = useState(false);
  
  const [form, setForm] = useState({
    variant_id: '',
    warehouse_id: warehouses[0]?.id || '',
    qty_change: '',
    unit_cost: '',
    notes: ''
  });

  const [reasonType, setReasonType] = useState('supply');

  useEffect(() => {
    let defaultNote = '';
    let unitCostVal = form.unit_cost;
    if (reasonType === 'return') {
      defaultNote = 'مرتجع شحن (العميل لم يستجب)';
      unitCostVal = '';
    } else if (reasonType === 'supply') {
      defaultNote = 'توريد بضاعة جديدة من المورد';
    }
    setForm(f => ({ ...f, notes: defaultNote, unit_cost: unitCostVal }));
  }, [reasonType]);

  useEffect(() => {
    if (!form.warehouse_id && warehouses.length > 0) {
      setForm(f => ({ ...f, warehouse_id: warehouses[0].id }));
    }
  }, [warehouses, form.warehouse_id]);

  /* تحميل منتجات حقيقية من الكتالوج: أول فتح = أحدث المنتجات؛ مع الكتابة = بحث فوري */
  useEffect(() => {
    const q = search.trim();
    if (selectedProduct && q === selectedProduct.name.trim()) {
      setProducts([]);
      return;
    }
    const debounceMs = q.length === 0 ? 0 : 320;
    const delay = setTimeout(async () => {
      setSearching(true);
      try {
        const url = q.length === 0
          ? '/products?per_page=30'
          : `/products?search=${encodeURIComponent(q)}&per_page=30`;
        const res = await api.get(url);
        const pageData = Array.isArray(res.data?.data) ? res.data.data : [];
        setProducts(pageData);
      } catch (err) {
        console.error(err);
        setProducts([]);
      } finally {
        setSearching(false);
      }
    }, debounceMs);
    return () => clearTimeout(delay);
  }, [search, selectedProduct]);

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!form.variant_id) return setError('يرجى اختيار المنتج والمتغير');
    if (!form.warehouse_id || warehouses.length === 0) return setError('أضف مستودعاً من تبويب «المستودعات» (زر إضافة مستودع) ثم أعد المحاولة');
    setLoading(true); setError('');
    try {
      await api.post('/inventory/adjust', form);
      onSuccess();
    } catch (err) {
      setError(err.response?.data?.message || 'فشل تسجيل العملية');
    } finally { setLoading(false); }
  };

  const modalNode = (
    <>
      <style>{`
        .intake-modal-scope input[type="number"]::-webkit-outer-spin-button,
        .intake-modal-scope input[type="number"]::-webkit-inner-spin-button {
          -webkit-appearance: none;
          margin: 0;
        }
        .intake-modal-scope input[type="number"] {
          -moz-appearance: textfield;
          appearance: textfield;
        }
      `}</style>
      <div className="modal-overlay hide-scrollbar intake-modal-scope" onClick={onClose} style={{ position: 'fixed', inset: 0, zIndex: 3000, background: 'rgba(15,23,42,0.24)', backdropFilter: 'blur(8px)', WebkitBackdropFilter: 'blur(8px)', display: 'flex', alignItems: 'flex-start', justifyContent: 'center', overflowY: 'auto', padding: '20px 16px', overscrollBehavior: 'contain' }}>
      <motion.div 
        initial={{ scale: 0.9, opacity: 0 }} animate={{ scale: 1, opacity: 1 }}
        className="modal-box hide-scrollbar"
        style={{ maxWidth: '560px', width: '100%', maxHeight: 'calc(100vh - 40px)', overflowY: 'auto', border: '1px solid #e2e8f0', borderRadius: '18px', boxShadow: '0 18px 42px rgba(15,23,42,0.16)', scrollbarWidth: 'none', msOverflowStyle: 'none' }} onClick={e => e.stopPropagation()}
      >
        <div className="modal-header" style={{ padding: '16px 20px' }}>
          <h3 style={{ fontSize: '20px', fontWeight: 900 }}>استلام بضاعة جديدة</h3>
          <button
            type="button"
            onClick={onClose}
            style={{ width: '36px', height: '36px', borderRadius: '10px', border: '1px solid #e2e8f0', background: '#f8fafc', color: '#64748b', cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center' }}
          >
            <X size={20} />
          </button>
        </div>

        <form onSubmit={handleSubmit}>
          <div style={{ padding: '16px 20px 10px' }}>
            {error && <div className="alert alert-error" style={{ marginBottom: '12px' }}>{error}</div>}

          <div style={{ marginBottom: '16px' }}>
            <label className="label" style={{ display: 'block', marginBottom: '6px', fontWeight: 700 }}>اختر المنتج</label>
            <p style={{ fontSize: '12px', color: '#64748b', margin: '0 0 8px' }}>
              ابحث عن المنتج بالاسم أولاً في الكتالوج.
            </p>
            <div style={{ position: 'relative' }}>
              <input 
                type="text" className="input-field" placeholder="ابحث عن منتج..."
                style={{ marginBottom: 0, paddingLeft: selectedProduct ? '40px' : '12px' }}
                value={search} 
                onChange={e => {
                  setSearch(e.target.value);
                  if (selectedProduct) {
                    setSelectedProduct(null);
                    setForm(f => ({ ...f, variant_id: '' }));
                  }
                }}
              />
              {searching && <div style={{ position: 'absolute', left: '12px', top: '12px' }}><RefreshCw size={16} className="spin" /></div>}
              {selectedProduct && (
                <button
                  type="button"
                  onClick={() => {
                    setSelectedProduct(null);
                    setSearch('');
                    setProducts([]);
                    setForm(f => ({ ...f, variant_id: '' }));
                  }}
                  style={{
                    position: 'absolute', left: '10px', top: '50%', transform: 'translateY(-50%)',
                    background: 'none', border: 'none', color: '#ef4444', cursor: 'pointer',
                    display: 'flex', alignItems: 'center', justifyContent: 'center', padding: '4px'
                  }}
                  title="إلغاء اختيار المنتج"
                >
                  <X size={16} />
                </button>
              )}
            </div>
            
            {products.length > 0 && !selectedProduct ? (
              <div
                className="hide-scrollbar"
                style={{
                  marginTop: '8px', maxHeight: '220px', overflowY: 'auto', border: '1px solid var(--border)',
                  borderRadius: '12px', background: '#fff', boxShadow: '0 4px 12px rgba(0,0,0,0.05)',
                  scrollbarWidth: 'none', msOverflowStyle: 'none',
                }}
              >
                {products.map(p => (
                  <div 
                    key={p.id} 
                    onClick={() => { 
                      setSelectedProduct(p); 
                      setSearch(p.name); 
                      setProducts([]); 
                      setForm(f => ({ ...f, variant_id: '' })); 
                    }}
                    style={{ 
                      padding: '12px 16px', cursor: 'pointer', borderBottom: '1px solid #f1f5f9',
                      backgroundColor: 'transparent',
                      display: 'flex', justifyContent: 'space-between', alignItems: 'center'
                    }}
                  >
                    <span style={{ fontWeight: 700, fontSize: '13px' }}>{p.name}</span>
                    <span style={{ fontSize: '11px', color: '#94a3b8' }}>
                      {p.variants?.length || 0} متغيرات
                    </span>
                  </div>
                ))}
              </div>
            ) : (
              !searching && !selectedProduct && search.trim().length > 0 && (
                <p style={{ marginTop: '10px', fontSize: '13px', color: '#94a3b8' }}>
                  لا توجد منتجات مطابقة. أضف المنتج من كتالوج المنتجات أولاً.
                </p>
              )
            )}
          </div>

          <div style={{ marginBottom: '16px' }}>
            <label className="label" style={{ display: 'block', marginBottom: '6px', fontWeight: 700 }}>اختر المتغير (اللون / المقاس)</label>
            <select
              className="input-field"
              style={{ marginBottom: 0 }}
              disabled={!selectedProduct}
              value={form.variant_id}
              onChange={e => setForm(f => ({ ...f, variant_id: e.target.value }))}
              required
            >
              {!selectedProduct ? (
                <option value="">⚠️ يرجى اختيار المنتج أولاً</option>
              ) : (
                <>
                  <option value="">اختر المتغير...</option>
                  {(selectedProduct.variants || []).map(v => {
                    const label = [v.color?.name, v.size?.name].filter(Boolean).join(' / ') || 'بدون تفاصيل';
                    return (
                      <option key={v.id} value={v.id}>
                        {label} {v.sku ? `(SKU: ${v.sku})` : ''}
                      </option>
                    );
                  })}
                </>
              )}
            </select>
          </div>

          <input type="hidden" value={form.warehouse_id} />

          <div style={{ marginBottom: '16px' }}>
            <label className="label" style={{ display: 'block', marginBottom: '6px', fontWeight: 700 }}>سبب الاستلام / التسوية</label>
            <select 
              className="input-field"
              style={{ marginBottom: 0 }}
              value={reasonType} 
              onChange={e => setReasonType(e.target.value)}
            >
              <option value="supply">📥 توريد بضاعة جديدة من المورد</option>
              <option value="other">🛠️ تسوية مخزنية أخرى</option>
            </select>
          </div>

          <div style={{ marginBottom: '16px' }}>
            <label className="label" style={{ display: 'block', marginBottom: '6px', fontWeight: 700 }}>
              {reasonType === 'other' ? 'الكمية المراد تعديلها (موجب للزيادة / سالب للنقص)' : 'الكمية المستلمة'}
            </label>
            <input 
              type="number" className="input-field" required min={reasonType === 'other' ? undefined : 1}
              style={{ marginBottom: 0 }}
              value={form.qty_change} onChange={e => setForm(f => ({ ...f, qty_change: e.target.value }))}
            />
          </div>

          {reasonType === 'supply' && (
            <div style={{ marginBottom: '16px' }}>
              <label className="label" style={{ display: 'block', marginBottom: '6px', fontWeight: 700 }}>سعر التكلفة (للقطعة الواحدة)</label>
              <input 
                type="number" className="input-field" step="0.01" placeholder="اختياري..."
                style={{ marginBottom: 0 }}
                value={form.unit_cost} onChange={e => setForm(f => ({ ...f, unit_cost: e.target.value }))}
              />
            </div>
          )}

          <div style={{ marginBottom: '12px' }}>
            <label className="label" style={{ display: 'block', marginBottom: '6px', fontWeight: 700 }}>ملاحظات إضافية</label>
            <textarea 
              className="input-field" rows="2"
              style={{ marginBottom: 0, minHeight: '84px', resize: 'none' }}
              value={form.notes} onChange={e => setForm(f => ({ ...f, notes: e.target.value }))}
            />
          </div>
          </div>

          <div style={{ display: 'flex', gap: '10px', justifyContent: 'flex-start', padding: '12px 20px 16px', borderTop: '1px solid #f1f5f9', background: '#f8fafc' }}>
            <button type="submit" className="btn-magic" disabled={loading || warehouses.length === 0 || !form.warehouse_id} style={{ background: 'linear-gradient(135deg, #10b981, #059669)', flex: 1 }}>
              {loading ? 'جاري الحفظ...' : 'تأكيد الاستلام والتخزين'}
            </button>
            <button type="button" className="btn-secondary" onClick={onClose} style={{ minWidth: '92px' }}>إلغاء</button>
          </div>
        </form>
      </motion.div>
      </div>
    </>
  );

  return createPortal(modalNode, document.body);
};

export default InventoryManager;
