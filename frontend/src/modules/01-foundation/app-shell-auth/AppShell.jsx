import React, { useState, useEffect, useMemo } from 'react';
import { Outlet, Link, useLocation } from 'react-router-dom';
import { motion, AnimatePresence } from 'framer-motion';
import { useAuth } from './AuthContext';
import { dashboardRoleDisplayName } from '../../../utils/dashboardRole';
import NotificationsCenter from '../../../components/NotificationsCenter';
import { useNotificationsRealTime } from '../../../hooks/useNotificationsRealTime';
import { useOrdersRealTime } from '../../../hooks/useOrdersRealTime';
import { disconnectEcho } from '../../../config/echoClient';
import { useToast } from '../../../components/ToastNotification';
import '../../../styles/sidebar-light.css';

// Keep explicit runtime reference for strict linters.
void motion;
import {
  LayoutDashboard, Users, ShieldCheck, Store, Package, Truck,
  ShoppingCart, ClipboardList, BarChart2, Warehouse, Ship, RotateCcw,
  DollarSign, FileText, Briefcase, ChevronDown, QrCode, Wallet, TrendingDown,
  UserCircle2, MessageCircle, KeyRound, LogOut, Bell, Crown, Menu, X,
  Sparkles, RefreshCw, Building2, Settings,
} from 'lucide-react';

const SIDEBAR_WIDTH = '228px';

/* ─── Nav Structure ─────────────────────────────────────────────────────────── */
const NAV = [
  {
    label: 'لوحة التحكم',
    path: '/',
    icon: <LayoutDashboard size={22} />,
    color: '#2563eb',
    always: true,
  },
  {
    group: 'إدارة المستخدمين',
    groupKey: 'foundation',
    items: [
      { label: 'المستخدمون',  path: '/users',  icon: <Users size={20} />, color: '#3b82f6', permission: 'users.view' },
    ],
  },
  {
    group: 'المنتجات',
    groupKey: 'catalog',
    items: [
      { label: 'المنتجات',   path: '/catalog',            icon: <Package size={20} />, color: '#ec4899', permission: 'catalog.manage', exact: true },
      { label: 'الخصائص',    path: '/catalog/attributes', icon: <Sparkles size={20} />, color: '#f59e0b', permission: 'catalog.manage' },
    ],
  },
  {
    group: 'المخزون والمستودع',
    groupKey: 'warehouse',
    items: [
      { label: 'المخزون', path: '/inventory', icon: <BarChart2 size={20} />, color: '#f97316', permission: 'inventory.view', inventoryTab: 'default' },
      { label: 'مهام المستودع', path: '/warehouse-tasks', icon: <ClipboardList size={20} />, color: '#d97706', permission: 'warehouse.view', fallback: 'warehouse.manage' },
    ],
  },
  {
    group: 'الطلبات والعمليات',
    groupKey: 'orders',
    items: [
      { label: 'الطلبات',       path: '/orders',     icon: <ShoppingCart size={20} />, color: '#0ea5e9', permission: 'orders.view_all', fallback: 'orders.view_own' },
      { label: 'قائمة الفريق',  path: '/team-queue', icon: <ClipboardList size={20} />, color: '#10b981', permission: 'orders.assign', fallback: 'orders.confirm' },
      { label: 'الاستبدالات والاسترجاعات', path: '/returns', icon: <RotateCcw size={20} />, color: '#f43f5e', permission: 'returns.view' },
    ],
  },
  {
    group: 'الشحن والتوصيل',
    groupKey: 'shipping',
    items: [
      { label: 'الشحن',  path: '/shipping', icon: <Ship size={20} />, color: '#06b6d4', permission: 'shipping.view', fallback: 'shipping.manage' },
    ],
  },
  {
    group: 'العملاء',
    groupKey: 'customers',
    items: [
      { label: 'إدارة العملاء', path: '/crm', icon: <Users size={20} />, color: '#8b5cf6', permission: 'crm.view', exact: true },
      { label: 'المتابعات', path: '/crm/followups', icon: <MessageCircle size={20} />, color: '#06b6d4', permission: 'crm.view' },
    ],
  },
  {
    group: 'المحاسبة',
    groupKey: 'accounting',
    items: [
      { label: 'لوحة المحاسبة', path: '/accounting', icon: <DollarSign size={20} />, color: '#10b981', permission: 'accounting.view', exact: true },
      { label: 'المحافظ النقدية', path: '/accounting/cash', icon: <Wallet size={20} />, color: '#059669', permission: 'accounting.view' },
    ],
  },
  {
    group: 'النظام',
    groupKey: 'system',
    items: [
      { label: 'الإعدادات',       path: '/settings',           icon: <Settings size={20} />,     color: '#6366f1', permission: 'settings.manage' },
      { label: 'المتاجر',          path: '/stores',             icon: <Store size={20} />,        color: '#3b82f6', permission: 'stores.manage' },
      { label: 'قوالب الواتساب',   path: '/whatsapp-templates', icon: <MessageCircle size={20} />, color: '#25D366', permission: 'templates.manage' },
    ],
  },
];

const isItemVisible = (item, hasPermission, hasRole) => {
  if (item.always) return true;
  if (item.allowRoles && !hasRole(item.allowRoles)) return false;
  if (item.permission) {
    const permissions = Array.isArray(item.permission) ? item.permission : [item.permission];
    if (permissions.some((permission) => hasPermission(permission))) return true;
  }
  if (item.fallback) {
    const fallbacks = Array.isArray(item.fallback) ? item.fallback : [item.fallback];
    if (fallbacks.some((permission) => hasPermission(permission))) return true;
  }
  return false;
};

const isPathActive = (pathname, search, item) => {
  if (item.inventoryTab === 'warehouses') {
    return pathname === '/inventory' && new URLSearchParams(search).get('tab') === 'warehouses';
  }
  if (item.inventoryTab === 'default') {
    return pathname === '/inventory' && new URLSearchParams(search).get('tab') !== 'warehouses';
  }
  if (item.exact) return pathname === item.path;
  const basePath = item.path.split('?')[0];
  return pathname === basePath || (basePath !== '/' && pathname.startsWith(basePath));
};

/* ─── NavItem ───────────────────────────────────────────────────────────────── */
const NavItem = ({ label, path, icon, isActive, color, fallback, permission, allowRoles, always }) => {
  const { hasPermission, hasRole } = useAuth();
  if (!isItemVisible({ permission, fallback, allowRoles, always }, hasPermission, hasRole)) return null;

  return (
    <Link to={path} style={{ textDecoration: 'none' }}>
      <motion.div 
        whileHover={{ backgroundColor: isActive ? '#eff6ff' : '#ffffff' }}
        whileTap={{ scale: 0.98 }}
        style={{
          display: 'flex', alignItems: 'center', gap: '10px',
          padding: '10px 12px', borderRadius: '12px', marginBottom: '6px',
          backgroundColor: isActive ? '#eff6ff' : '#ffffff',
          border: isActive ? '1px solid #bfdbfe' : '1px solid #eef2f7',
          transition: 'all 0.18s cubic-bezier(0.22,1,0.36,1)',
          position: 'relative',
          boxShadow: isActive ? '0 8px 18px rgba(37,99,235,0.08)' : '0 1px 0 rgba(15,23,42,0.02)',
          boxSizing: 'border-box',
        }}
      >
        <div style={{ 
          width: '34px', height: '34px', borderRadius: '10px',
          display: 'flex', alignItems: 'center', justifyContent: 'center',
          background: isActive ? `${color}18` : '#f1f5f9',
          color: isActive ? color : '#94a3b8',
          transition: 'all 0.18s',
          flexShrink: 0,
        }}>
          {React.cloneElement(icon, { size: 19 })}
        </div>
        <span style={{ 
          fontSize: '14px', fontWeight: isActive ? 850 : 700, 
          color: isActive ? '#1e293b' : '#475569',
          transition: 'color 0.18s',
        }}>{label}</span>
        {isActive && (
          <motion.div
            layoutId="active-indicator"
            style={{
              position: 'absolute',
              insetInlineStart: '8px',
              top: '50%',
              marginTop: '-10px',
              width: '3px',
              height: '20px',
              background: `linear-gradient(180deg, ${color}, ${color}80)`,
              borderRadius: '2px',
            }}
          />
        )}
      </motion.div>
    </Link>
  );
};

const AppShell = () => {
  const { user, logout, hasPermission, hasRole } = useAuth();
  const location = useLocation();
  const toast = useToast();
  const [showMobileSidebar, setShowMobileSidebar] = useState(false);
  const [openGroups, setOpenGroups] = useState({});
  const [showNotifications, setShowNotifications] = useState(false);

  // 🔴 Real-Time: WebSocket notification badge (replaces 30s polling)
  const handleNewNotif = (payload) => {
    toast.info(payload.title || payload.body || 'إشعار جديد');
  };
  const { unreadCount, setUnreadCount } = useNotificationsRealTime(
    user?.id,
    handleNewNotif,
  );

  // ✅ Real-Time: Global status-change toasts (always-on, regardless of page)
  useOrdersRealTime({
    onNewOrder: (payload) => {
      toast.info(`📦 طلب جديد: ${payload.orderNumber || ''}`);
    },
    onStatusChange: (payload) => {
      if (payload.newStatus === 'ready_for_shipping') {
        toast.success(`🚚 جاهز للشحن: طلب ${payload.orderNumber}`);
      }
    },
  });

  const activeGroupKey = useMemo(() => {
    for (const section of NAV) {
      if (!section.group) continue;
      for (const item of section.items) {
        if (isPathActive(location.pathname, location.search, item)) return section.groupKey;
      }
    }
    return null;
  }, [location.pathname, location.search]);

  const visibleNav = useMemo(() => (
    NAV
      .map((section) => {
        if (!section.group) {
          return isItemVisible(section, hasPermission, hasRole) ? section : null;
        }
        const visibleItems = section.items.filter((item) => isItemVisible(item, hasPermission, hasRole));
        if (visibleItems.length === 0) return null;
        return { ...section, items: visibleItems };
      })
      .filter(Boolean)
  ), [hasPermission, hasRole]);

  const visibleOpenGroups = useMemo(() => {
    const result = { ...openGroups };
    if (activeGroupKey && typeof result[activeGroupKey] !== 'boolean') {
      result[activeGroupKey] = true;
    }
    return result;
  }, [openGroups, activeGroupKey]);

  return (
    <div style={{ display: 'flex', height: '100vh', direction: 'rtl', backgroundColor: '#f8fafc', overflow: 'hidden' }}>
      
      {/* Sidebar Overlay */}
      {showMobileSidebar && <div onClick={() => setShowMobileSidebar(false)} style={{ position: 'fixed', inset: 0, background: 'rgba(15,23,42,0.4)', backdropFilter: 'blur(8px)', zIndex: 99 }} />}

      {/* Sidebar - Glass Morphism */}
      <aside className={`app-sidebar ${showMobileSidebar ? 'open' : ''}`} style={{
        width: SIDEBAR_WIDTH,
        background: '#ffffff',
        backdropFilter: 'blur(20px)',
        WebkitBackdropFilter: 'blur(20px)',
        display: 'flex', 
        flexDirection: 'column', 
        flexShrink: 0, 
        height: '100vh', 
        borderLeft: '1px solid #e5edf6', 
        zIndex: 100,
        boxShadow: '2px 0 22px rgba(15,23,42,0.06)',
        transition: 'z-index 0s'
      }}>
        {/* Brand - Glass Morphism */}
        <div style={{ 
          padding: '18px 20px 16px', 
          display: 'flex', 
          alignItems: 'center', 
          gap: '12px', 
          borderBottom: '1px solid #edf2f7',
          background: '#ffffff'
        }}>
          <motion.div
            whileHover={{ rotate: [0, -8, 8, 0], scale: 1.05 }}
            transition={{ duration: 0.4 }}
            style={{ width: '44px', height: '44px', borderRadius: '15px', background: 'linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%)', display: 'flex', alignItems: 'center', justifyContent: 'center', boxShadow: '0 6px 16px rgba(37, 99, 235, 0.25)', flexShrink: 0 }}
          >
            <Sparkles size={24} color="#fff" />
          </motion.div>
          <div>
            <h1 style={{ margin: 0, fontSize: '20px', fontWeight: 950, color: '#0f172a', letterSpacing: '-0.6px' }}>ماجيك</h1>
            <div style={{ display: 'flex', alignItems: 'center', gap: '6px', marginTop: '3px' }}>
              <span className="status-dot online" />
              <span style={{ fontSize: '11px', fontWeight: 700, color: '#10b981', letterSpacing: '0.3px' }}>متصل الآن</span>
            </div>
          </div>
        </div>

        {/* Navigation */}
        <nav className="sidebar-nav hide-scrollbar" style={{ flex: 1, padding: '14px 12px 18px', overflowY: 'auto', overflowX: 'visible' }}>
          {visibleNav.map((section) => (
            section.group ? (
              <div key={section.groupKey} style={{ marginBottom: '8px' }}>
                <button 
                  onClick={() => setOpenGroups(p => {
                    const currentVisible = typeof p[section.groupKey] === 'boolean'
                      ? p[section.groupKey]
                      : section.groupKey === activeGroupKey;
                    return { ...p, [section.groupKey]: !currentVisible };
                  })}
                  style={{ 
                    width: '100%', 
                    display: 'flex', 
                    justifyContent: 'space-between', 
                    alignItems: 'center', 
                    padding: '10px 12px', 
                    minHeight: '42px',
                    background: visibleOpenGroups[section.groupKey] ? '#f8fafc' : '#ffffff', 
                    border: visibleOpenGroups[section.groupKey] ? '1px solid #e2e8f0' : '1px solid transparent', 
                    cursor: 'pointer', 
                    color: '#64748b', 
                    fontSize: '14px', 
                    fontWeight: 800, 
                    letterSpacing: 0,
                    borderRadius: '12px',
                    transition: 'background 0.15s',
                  }}
                  onMouseEnter={e => { e.currentTarget.style.background = 'rgba(148,163,184,0.08)'; }}
                  onMouseLeave={e => { e.currentTarget.style.background = visibleOpenGroups[section.groupKey] ? '#f8fafc' : '#ffffff'; }}
                >
                  {section.group}
                  <ChevronDown size={18} style={{ transform: visibleOpenGroups[section.groupKey] ? 'rotate(0deg)' : 'rotate(-90deg)', transition: 'transform 0.3s', opacity: 0.6 }} />
                </button>
                <AnimatePresence>
                  {visibleOpenGroups[section.groupKey] && (
                    <motion.div initial={{ height: 0, opacity: 0 }} animate={{ height: 'auto', opacity: 1 }} exit={{ height: 0, opacity: 0 }} style={{ overflow: 'hidden', marginTop: '6px', padding: '8px', borderRadius: '14px', background: '#f8fafc', border: '1px solid #edf2f7' }}>
                      {section.items.map(item => <NavItem key={item.path + (item.inventoryTab || '')} {...item} isActive={isPathActive(location.pathname, location.search, item)} />)}
                    </motion.div>
                  )}
                </AnimatePresence>
              </div>
            ) : (
              <div key={section.path} style={{ marginBottom: '8px' }}>
                <NavItem {...section} isActive={location.pathname === section.path} />
              </div>
            )
          ))}
        </nav>

        {/* Footer Profile - Glass Morphism */}
        <div style={{ 
          padding: '14px 16px', 
          borderTop: '1px solid #edf2f7',
          background: '#ffffff'
        }}>
          <motion.div
            whileHover={{ backgroundColor: '#f8fafc' }}
            style={{ display: 'flex', alignItems: 'center', gap: '10px', padding: '10px 12px', borderRadius: '14px', background: '#f8fafc', border: '1px solid #edf2f7', transition: 'all 0.18s', cursor: 'default' }}
            onMouseEnter={e => { e.currentTarget.style.borderColor = '#e2e8f0'; }}
            onMouseLeave={e => { e.currentTarget.style.borderColor = 'transparent'; e.currentTarget.style.background = 'transparent'; }}
          >
            <div style={{ width: '38px', height: '38px', borderRadius: '12px', background: 'linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%)', display: 'flex', alignItems: 'center', justifyContent: 'center', flexShrink: 0, boxShadow: '0 3px 8px rgba(37,99,235,0.25)' }}>
              <UserCircle2 size={22} color="#fff" />
            </div>
            <div style={{ flex: 1, overflow: 'hidden' }}>
              <div style={{ fontSize: '13px', fontWeight: 700, color: '#0f172a', whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' }}>{user?.name}</div>
              <div style={{ fontSize: '11px', fontWeight: 600, color: '#94a3b8', marginTop: '1px' }}>{dashboardRoleDisplayName(user) || '—'}</div>
            </div>
            <motion.button
              onClick={() => { disconnectEcho(); logout(); }}
              whileHover={{ scale: 1.1, color: '#f43f5e' }}
              whileTap={{ scale: 0.9 }}
              style={{ background: 'none', border: 'none', color: '#cbd5e1', cursor: 'pointer', padding: '6px', borderRadius: '8px', display: 'flex', transition: 'color 0.15s' }}
              data-tip="تسجيل الخروج"
            >
              <LogOut size={17} />
            </motion.button>
          </motion.div>
        </div>
      </aside>

      {/* Main Area */}
      <main style={{ flex: '1 1 auto', minWidth: 0, display: 'flex', flexDirection: 'column', height: '100vh', overflow: 'hidden' }}>
        <header style={{ 
          padding: '16px 36px', 
          borderBottom: '1px solid rgba(255, 255, 255, 0.3)', 
          background: 'rgba(255, 255, 255, 0.7)',
          backdropFilter: 'blur(20px)',
          WebkitBackdropFilter: 'blur(20px)',
          display: 'flex',
          justifyContent: 'space-between',
          alignItems: 'center',
          boxShadow: '0 1px 0 rgba(255, 255, 255, 0.3)',
          flexShrink: 0,
        }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: '16px' }}>
            <button onClick={() => setShowMobileSidebar(true)} className="sidebar-toggle" style={{ display: 'none', background: 'none', border: 'none', cursor: 'pointer' }}><Menu size={24} /></button>
            <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
              <div style={{
                width: '32px', height: '32px', borderRadius: '10px',
                background: 'linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%)',
                display: 'flex', alignItems: 'center', justifyContent: 'center',
                boxShadow: '0 4px 12px rgba(37,99,235,0.25)',
              }}>
                <Sparkles size={16} color="#fff" />
              </div>
              <span style={{
                fontSize: '18px', fontWeight: 950, color: '#0f172a',
                letterSpacing: '-0.8px',
              }}>
                ماجيك استور
              </span>
            </div>
          </div>
          
          {/* Notifications Icon */}
          <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
            <motion.button 
              onClick={() => setShowNotifications(!showNotifications)}
              whileHover={{ scale: 1.05 }}
              whileTap={{ scale: 0.95 }}
              data-tip="الإشعارات"
              style={{ 
                position: 'relative',
                width: '42px', 
                height: '42px', 
                borderRadius: '12px', 
                border: '1px solid #e2e8f0',
                background: '#ffffff',
                cursor: 'pointer', 
                display: 'flex', 
                alignItems: 'center', 
                justifyContent: 'center', 
                color: '#64748b',
                transition: 'all 0.18s',
              }}
              onMouseEnter={e => { e.currentTarget.style.borderColor = '#bfdbfe'; e.currentTarget.style.color = '#2563eb'; e.currentTarget.style.background = '#eff6ff'; }}
              onMouseLeave={e => { e.currentTarget.style.borderColor = '#e2e8f0'; e.currentTarget.style.color = '#64748b'; e.currentTarget.style.background = '#ffffff'; }}
            >
              <Bell size={19} />
              {unreadCount > 0 && (
                <motion.div
                  initial={{ scale: 0 }}
                  animate={{ scale: 1 }}
                  style={{ 
                    position: 'absolute', 
                    top: '-5px', 
                    right: '-5px', 
                    minWidth: '20px',
                    height: '20px',
                    borderRadius: '10px', 
                    background: 'linear-gradient(135deg, #f43f5e, #ef4444)',
                    color: '#fff', 
                    fontSize: '10px', 
                    fontWeight: 900,
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    padding: '0 5px',
                    border: '2px solid #ffffff',
                    boxShadow: '0 2px 8px rgba(244,63,94,0.4)',
                  }}
                  className="badge-bounce"
                >
                  {unreadCount > 99 ? '99+' : unreadCount}
                </motion.div>
              )}
            </motion.button>
          </div>
        </header>

        <section style={{ flex: 1, overflowY: 'auto', padding: '14px 18px 18px', background: 'linear-gradient(180deg, #f6f8fb 0%, #edf2f7 100%)' }} className="hide-scrollbar">
          <div style={{ width: '100%', maxWidth: '100%', margin: '0 auto' }} className="page-wrapper app-content-shell">
            <Outlet />
          </div>
        </section>
      </main>

      {/* Notifications Panel */}
      <NotificationsCenter 
        isOpen={showNotifications} 
        onClose={() => setShowNotifications(false)}
        onCountUpdate={setUnreadCount}
      />

    </div>
  );
};

export default AppShell;
