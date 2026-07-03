import React, { useState, useEffect, useRef, useCallback } from 'react';
import { useNavigate, useLocation } from 'react-router-dom';
import { useAuth } from '../modules/01-foundation/app-shell-auth/AuthContext';
import {
  Search, X, ArrowLeft, ShoppingCart, Package, Users,
  BarChart2, Ship, RotateCcw, DollarSign,
  Warehouse, ClipboardList, Store, MessageCircle,
  Hash, Clock, TrendingUp, Zap, TrendingDown, Wallet
} from 'lucide-react';
import api from '../config/api';

/* ─── Quick Nav Links ──────────────────────────────────────────────────────── */
const QUICK_LINKS = [
  { label: 'الطلبات',        path: '/orders',          icon: ShoppingCart, color: '#0ea5e9', permission: 'orders.view_all', fallback: 'orders.view_own' },
  { label: 'المنتجات',       path: '/catalog',         icon: Package,      color: '#ec4899', permission: 'catalog.manage' },
  { label: 'المخزون',        path: '/inventory',       icon: BarChart2,    color: '#f97316', permission: 'inventory.view' },
  { label: 'العملاء',        path: '/crm',             icon: Users,        color: '#8b5cf6', permission: 'crm.view' },
  { label: 'الشحن',          path: '/shipping',        icon: Ship,         color: '#06b6d4', permission: 'shipping.view', fallback: 'shipping.manage' },
  { label: 'الاستبدالات والاسترجاعات',      path: '/returns',         icon: RotateCcw,    color: '#f43f5e', permission: 'returns.view' },
  { label: 'المحاسبة',       path: '/accounting',      icon: DollarSign,   color: '#10b981', permission: 'accounting.view' },
  { label: 'المحافظ النقدية', path: '/accounting/cash', icon: Wallet, color: '#059669', permission: 'accounting.view' },
  { label: 'المتابعات',      path: '/crm/followups',   icon: MessageCircle,color: '#06b6d4', permission: 'crm.view' },
  { label: 'قوالب الواتساب', path: '/whatsapp-templates', icon: MessageCircle, color: '#25D366', permission: 'templates.manage' },
  { label: 'قائمة الفريق',   path: '/team-queue',      icon: ClipboardList,color: '#10b981', permission: 'orders.assign', fallback: 'orders.confirm' },
  { label: 'المتاجر',        path: '/stores',          icon: Store,        color: '#3b82f6', permission: 'stores.manage' },
];

const isQuickLinkVisible = (item, hasPermission) => {
  if (item.permission && hasPermission(item.permission)) return true;
  if (item.fallback && hasPermission(item.fallback)) return true;
  return false;
};

const CommandPalette = ({ isOpen, onClose }) => {
  const navigate   = useNavigate();
  const location   = useLocation();
  const { hasPermission } = useAuth();
  const inputRef   = useRef(null);
  const listRef    = useRef(null);

  const [query,         setQuery]         = useState('');
  const [results,       setResults]       = useState({ orders: [], products: [] });
  const [loading,       setLoading]       = useState(false);
  const [activeIdx,     setActiveIdx]     = useState(0);
  const [recentSearches, setRecentSearches] = useState(() => {
    try { return JSON.parse(localStorage.getItem('cmd_recent') || '[]'); } catch { return []; }
  });

  /* ── Focus on open ── */
  useEffect(() => {
    if (isOpen) {
      setQuery('');
      setResults({ orders: [], products: [] });
      setActiveIdx(0);
      setTimeout(() => inputRef.current?.focus(), 60);
    }
  }, [isOpen]);

  /* ── Escape key ── */
  useEffect(() => {
    const handler = (e) => {
      if (e.key === 'Escape' && isOpen) onClose();
    };
    window.addEventListener('keydown', handler);
    return () => window.removeEventListener('keydown', handler);
  }, [isOpen, onClose]);

  /* ── Search API ── */
  useEffect(() => {
    if (query.length < 2) { setResults({ orders: [], products: [] }); return; }
    const t = setTimeout(async () => {
      setLoading(true);
      try {
        const [oRes, pRes] = await Promise.allSettled([
          api.get(`/orders?search=${query}&per_page=4`),
          api.get(`/products?search=${query}&per_page=4`),
        ]);
        setResults({
          orders:   oRes.status === 'fulfilled' ? (oRes.value.data.data || []) : [],
          products: pRes.status === 'fulfilled' ? (pRes.value.data.data || []) : [],
        });
      } finally { setLoading(false); }
    }, 350);
    return () => clearTimeout(t);
  }, [query]);

  /* ── Filtered quick links ── */
  const visibleLinks = QUICK_LINKS.filter((l) => isQuickLinkVisible(l, hasPermission));
  const filteredLinks = query.length > 0
    ? visibleLinks.filter(l => l.label.includes(query))
    : visibleLinks;

  /* ── Flat list for keyboard nav ── */
  const allItems = [
    ...filteredLinks.map(l => ({ type: 'link', ...l })),
    ...results.orders.map(o   => ({ type: 'order',   label: o.order_number, sub: o.customer_name, path: '/orders',  id: o.id, color: '#0ea5e9' })),
    ...results.products.map(p => ({ type: 'product', label: p.name,         sub: p.sku,           path: '/catalog', id: p.id, color: '#ec4899' })),
  ];

  /* ── Keyboard nav ── */
  const handleKeyDown = (e) => {
    if (e.key === 'ArrowDown') { e.preventDefault(); setActiveIdx(i => Math.min(i + 1, allItems.length - 1)); }
    if (e.key === 'ArrowUp')   { e.preventDefault(); setActiveIdx(i => Math.max(i - 1, 0)); }
    if (e.key === 'Enter' && allItems[activeIdx]) handleSelect(allItems[activeIdx]);
  };

  /* ── Scroll active into view ── */
  useEffect(() => {
    listRef.current?.querySelector(`[data-idx="${activeIdx}"]`)?.scrollIntoView({ block: 'nearest' });
  }, [activeIdx]);

  /* ── Navigate in-app (no new tab) ── */
  const handleSelect = useCallback((item) => {
    if (query) {
      const updated = [query, ...recentSearches.filter(r => r !== query)].slice(0, 5);
      setRecentSearches(updated);
      localStorage.setItem('cmd_recent', JSON.stringify(updated));
    }
    navigate(item.path);
    onClose();
  }, [query, recentSearches, navigate, onClose]);

  const clearRecent = () => {
    setRecentSearches([]);
    localStorage.removeItem('cmd_recent');
  };

  const hasResults = results.orders.length > 0 || results.products.length > 0;
  const showEmpty  = query.length >= 2 && !loading && !hasResults && filteredLinks.length === 0;

  if (!isOpen) return null;

  return (
    <>
      {/* ── Backdrop ── */}
      <div
        onClick={onClose}
        style={{
          position: 'fixed', inset: 0,
          backgroundColor: 'rgba(15,23,42,0.4)',
          backdropFilter: 'blur(8px)',
          zIndex: 2000,
          transition: 'all 0.4s cubic-bezier(0.4,0,0.2,1)',
        }}
      />

      {/* ── Side Panel (same as NotificationsCenter) ── */}
      <div style={{
        position: 'fixed',
        top: '16px', left: '16px', bottom: '16px',
        width: '480px',
        backgroundColor: 'rgba(255,255,255,0.88)',
        backdropFilter: 'blur(20px)',
        border: '1px solid rgba(255,255,255,0.5)',
        borderRadius: '32px',
        zIndex: 2001,
        display: 'flex',
        flexDirection: 'column',
        boxShadow: '10px 0 40px rgba(0,0,0,0.1)',
        overflow: 'hidden',
        direction: 'rtl',
        animation: 'slideInSearch 0.45s cubic-bezier(0.22,1,0.36,1)',
      }}>
        <style>{`
          @keyframes slideInSearch {
            from { transform: translateX(-120%); opacity: 0; }
            to   { transform: translateX(0);     opacity: 1; }
          }
          .cmd-item:hover { background: rgba(255,255,255,0.7) !important; transform: scale(1.01); }
          .cmd-item { transition: all 0.15s cubic-bezier(0.22,1,0.36,1); }
        `}</style>

        {/* ── Header ── */}
        <div style={{
          padding: '28px 28px 20px',
          borderBottom: '1px solid rgba(0,0,0,0.05)',
          flexShrink: 0,
        }}>
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '16px' }}>
            <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
              <div style={{ width: '42px', height: '42px', borderRadius: '14px', background: 'linear-gradient(135deg, #2563eb, #1d4ed8)', display: 'flex', alignItems: 'center', justifyContent: 'center', boxShadow: '0 6px 16px rgba(37,99,235,0.3)' }}>
                <Search size={20} color="#fff" />
              </div>
              <div>
                <h3 style={{ margin: 0, fontSize: '18px', fontWeight: 900, color: '#1e293b' }}>ماجيك سيرش</h3>
                <div style={{ fontSize: '12px', color: '#64748b', fontWeight: 600 }}>ابحث في كل شيء</div>
              </div>
            </div>
            <button
              onClick={onClose}
              style={{ width: '36px', height: '36px', borderRadius: '12px', border: '1px solid rgba(0,0,0,0.05)', background: 'white', cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#64748b' }}
              onMouseEnter={e => { e.currentTarget.style.background = '#fee2e2'; e.currentTarget.style.color = '#dc2626'; }}
              onMouseLeave={e => { e.currentTarget.style.background = 'white'; e.currentTarget.style.color = '#64748b'; }}
            >
              <X size={18} />
            </button>
          </div>

          {/* Search input */}
          <div style={{
            display: 'flex', alignItems: 'center', gap: '12px',
            background: 'white', borderRadius: '16px',
            border: '2px solid #e2e8f0', padding: '12px 16px',
            boxShadow: '0 2px 8px rgba(0,0,0,0.04)',
            transition: 'border-color 0.2s, box-shadow 0.2s',
          }}
            onFocusCapture={e => { e.currentTarget.style.borderColor = '#2563eb'; e.currentTarget.style.boxShadow = '0 0 0 4px rgba(37,99,235,0.08)'; }}
            onBlurCapture={e => { e.currentTarget.style.borderColor = '#e2e8f0'; e.currentTarget.style.boxShadow = '0 2px 8px rgba(0,0,0,0.04)'; }}
          >
            {loading ? (
              <Zap size={18} color="#2563eb" style={{ flexShrink: 0, animation: 'spin 0.8s linear infinite' }} />
            ) : (
              <Search size={18} color="#94a3b8" style={{ flexShrink: 0 }} />
            )}
            <input
              ref={inputRef}
              value={query}
              onChange={e => { setQuery(e.target.value); setActiveIdx(0); }}
              onKeyDown={handleKeyDown}
              placeholder="ابحث عن طلبات، منتجات، صفحات..."
              style={{
                flex: 1, border: 'none', outline: 'none', background: 'transparent',
                fontSize: '15px', fontWeight: 600, color: '#0f172a', fontFamily: 'var(--font)',
              }}
            />
            {query && (
              <button onClick={() => setQuery('')} style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#94a3b8', padding: '2px', display: 'flex' }}>
                <X size={16} />
              </button>
            )}
            {!query && (
              <kbd style={{ fontSize: '10px', fontWeight: 700, color: '#94a3b8', background: '#f1f5f9', border: '1px solid #e2e8f0', borderRadius: '5px', padding: '2px 6px', fontFamily: 'monospace', flexShrink: 0 }}>
                Esc
              </kbd>
            )}
          </div>
        </div>

        {/* ── Results ── */}
        <div ref={listRef} style={{ flex: 1, overflowY: 'auto', padding: '12px 16px' }} className="hide-scrollbar">

          {/* Recent searches */}
          {!query && recentSearches.length > 0 && (
            <div style={{ marginBottom: '8px' }}>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '6px 12px', marginBottom: '4px' }}>
                <span style={{ fontSize: '11px', fontWeight: 800, color: '#94a3b8', textTransform: 'uppercase', letterSpacing: '0.5px', display: 'flex', alignItems: 'center', gap: '5px' }}>
                  <Clock size={11} /> بحث سابق
                </span>
                <button onClick={clearRecent} style={{ fontSize: '11px', color: '#94a3b8', background: 'none', border: 'none', cursor: 'pointer', fontFamily: 'var(--font)' }}>مسح</button>
              </div>
              {recentSearches.map((r, i) => (
                <button key={i} onClick={() => setQuery(r)} className="cmd-item"
                  style={{ width: '100%', display: 'flex', alignItems: 'center', gap: '10px', padding: '10px 12px', borderRadius: '14px', border: 'none', background: 'none', cursor: 'pointer', textAlign: 'right', fontFamily: 'var(--font)', color: '#475569', fontSize: '14px', fontWeight: 500 }}>
                  <Hash size={14} color="#cbd5e1" />
                  {r}
                </button>
              ))}
              <div style={{ height: '1px', background: 'rgba(0,0,0,0.05)', margin: '8px 12px' }} />
            </div>
          )}

          {/* Quick nav */}
          {filteredLinks.length > 0 && (
            <Section label={query ? 'الصفحات' : 'تصفح سريع'} icon={<Zap size={11} />}>
              {filteredLinks.map((item, i) => {
                const Icon = item.icon;
                return (
                  <ResultItem
                    key={item.path}
                    dataIdx={i}
                    isActive={activeIdx === i}
                    onMouseEnter={() => setActiveIdx(i)}
                    onClick={() => handleSelect(item)}
                    icon={<Icon size={16} color={item.color} />}
                    iconBg={`${item.color}15`}
                    label={item.label}
                    hint={item.path}
                    isCurrentPage={location.pathname === item.path}
                  />
                );
              })}
            </Section>
          )}

          {/* Orders */}
          {results.orders.length > 0 && (
            <Section label="طلبات" icon={<ShoppingCart size={11} />}>
              {results.orders.map((o, i) => {
                const idx = filteredLinks.length + i;
                return (
                  <ResultItem
                    key={o.id}
                    dataIdx={idx}
                    isActive={activeIdx === idx}
                    onMouseEnter={() => setActiveIdx(idx)}
                    onClick={() => handleSelect({ path: '/orders', label: o.order_number })}
                    icon={<ShoppingCart size={16} color="#0ea5e9" />}
                    iconBg="#e0f2fe"
                    label={o.order_number}
                    sub={o.customer_name}
                    badge={o.current_status}
                    badgeColor="#0ea5e9"
                  />
                );
              })}
            </Section>
          )}

          {/* Products */}
          {results.products.length > 0 && (
            <Section label="منتجات" icon={<Package size={11} />}>
              {results.products.map((p, i) => {
                const idx = filteredLinks.length + results.orders.length + i;
                return (
                  <ResultItem
                    key={p.id}
                    dataIdx={idx}
                    isActive={activeIdx === idx}
                    onMouseEnter={() => setActiveIdx(idx)}
                    onClick={() => handleSelect({ path: '/catalog', label: p.name })}
                    icon={<Package size={16} color="#ec4899" />}
                    iconBg="#fce7f3"
                    label={p.name}
                    sub={p.sku}
                  />
                );
              })}
            </Section>
          )}

          {/* Empty */}
          {showEmpty && (
            <div style={{ textAlign: 'center', padding: '60px 20px', color: '#94a3b8' }}>
              <Search size={40} color="#e2e8f0" style={{ margin: '0 auto 12px', display: 'block' }} />
              <div style={{ fontSize: '15px', fontWeight: 700, color: '#64748b', marginBottom: '4px' }}>لا توجد نتائج لـ "{query}"</div>
              <div style={{ fontSize: '13px' }}>جرب كلمة مختلفة</div>
            </div>
          )}

          {/* Loading */}
          {loading && (
            <div style={{ padding: '12px', display: 'flex', flexDirection: 'column', gap: '8px' }}>
              {[80, 60, 70].map((w, i) => (
                <div key={i} className="skeleton" style={{ height: '48px', borderRadius: '14px', width: `${w}%` }} />
              ))}
            </div>
          )}
        </div>

        {/* ── Footer ── */}
        <div style={{
          padding: '14px 24px',
          borderTop: '1px solid rgba(0,0,0,0.05)',
          background: 'rgba(255,255,255,0.4)',
          display: 'flex', alignItems: 'center', gap: '16px', flexShrink: 0,
        }}>
          {[
            { keys: ['↑', '↓'], label: 'تنقل' },
            { keys: ['↵'],      label: 'فتح'  },
            { keys: ['Esc'],    label: 'إغلاق' },
          ].map(({ keys, label }) => (
            <div key={label} style={{ display: 'flex', alignItems: 'center', gap: '4px' }}>
              {keys.map(k => (
                <kbd key={k} style={{ fontSize: '10px', fontWeight: 700, color: '#64748b', background: 'white', border: '1px solid #e2e8f0', borderRadius: '5px', padding: '2px 5px', fontFamily: 'monospace' }}>{k}</kbd>
              ))}
              <span style={{ fontSize: '11px', color: '#94a3b8', fontWeight: 600 }}>{label}</span>
            </div>
          ))}
          <div style={{ marginRight: 'auto', display: 'flex', alignItems: 'center', gap: '5px' }}>
            <TrendingUp size={11} color="#2563eb" />
            <span style={{ fontSize: '11px', color: '#2563eb', fontWeight: 700 }}>ماجيك سيرش</span>
          </div>
        </div>
      </div>
    </>
  );
};

/* ─── Section ── */
const Section = ({ label, icon, children }) => (
  <div style={{ marginBottom: '8px' }}>
    <div style={{ display: 'flex', alignItems: 'center', gap: '5px', padding: '6px 12px', marginBottom: '2px' }}>
      <span style={{ color: '#94a3b8' }}>{icon}</span>
      <span style={{ fontSize: '10px', fontWeight: 800, color: '#94a3b8', textTransform: 'uppercase', letterSpacing: '0.5px' }}>{label}</span>
    </div>
    {children}
  </div>
);

/* ─── Result Item ── */
const ResultItem = ({ dataIdx, isActive, onMouseEnter, onClick, icon, iconBg, label, sub, badge, badgeColor, hint, isCurrentPage }) => (
  <button
    data-idx={dataIdx}
    onMouseEnter={onMouseEnter}
    onClick={onClick}
    className="cmd-item"
    style={{
      width: '100%', display: 'flex', alignItems: 'center', gap: '12px',
      padding: '11px 12px', borderRadius: '16px', border: 'none',
      background: isActive ? 'rgba(255,255,255,0.8)' : 'transparent',
      cursor: 'pointer', textAlign: 'right', fontFamily: 'var(--font)',
      boxShadow: isActive ? '0 2px 12px rgba(0,0,0,0.06)' : 'none',
      outline: 'none',
    }}
  >
    <div style={{
      width: '36px', height: '36px', borderRadius: '10px',
      background: isActive ? iconBg : 'rgba(0,0,0,0.03)',
      display: 'flex', alignItems: 'center', justifyContent: 'center',
      flexShrink: 0, transition: 'background 0.15s',
    }}>
      {icon}
    </div>
    <div style={{ flex: 1, minWidth: 0 }}>
      <div style={{ fontSize: '14px', fontWeight: 700, color: isActive ? '#1e40af' : '#1e293b', whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' }}>
        {label}
        {isCurrentPage && <span style={{ marginRight: '6px', fontSize: '10px', fontWeight: 700, color: '#10b981', background: '#ecfdf5', padding: '1px 6px', borderRadius: '10px' }}>الصفحة الحالية</span>}
      </div>
      {sub  && <div style={{ fontSize: '12px', color: '#94a3b8', fontWeight: 500, marginTop: '1px' }}>{sub}</div>}
      {hint && <div style={{ fontSize: '11px', color: '#cbd5e1', fontWeight: 500, marginTop: '1px', direction: 'ltr', textAlign: 'left' }}>{hint}</div>}
    </div>
    {badge && (
      <span style={{ fontSize: '10px', fontWeight: 700, padding: '3px 8px', borderRadius: '20px', background: `${badgeColor || '#64748b'}15`, color: badgeColor || '#64748b', flexShrink: 0 }}>
        {badge}
      </span>
    )}
    {isActive && <ArrowLeft size={14} color="#2563eb" style={{ flexShrink: 0 }} />}
  </button>
);

export default CommandPalette;
