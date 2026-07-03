import React, { useState, useEffect, useMemo, useCallback } from 'react';
import { createPortal } from 'react-dom';
import { Users, Search, Eye, Shield, ShieldOff, Phone, DollarSign, RotateCcw, X, ChevronLeft, ShoppingCart, RefreshCw, Calendar } from 'lucide-react';
import api from '../../config/api';
import PageNavbar from '../../components/PageNavbar';
import StatCard from '../../components/StatCard';
import { useToast } from '../../components/ToastNotification';
import { useConfirm } from '../../components/ConfirmDialog';
import { useAuth } from '../01-foundation/app-shell-auth/AuthContext';
import { useOrdersRealTime } from '../../hooks/useOrdersRealTime';

const CRMManager = () => {
  const toast = useToast();
  const confirm = useConfirm();
  const { hasPermission } = useAuth();
  const canManage = hasPermission('crm.manage');
  const [customers, setCustomers] = useState([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [period, setPeriod] = useState('this_month');
  const [onlyBlacklisted, setOnlyBlacklisted] = useState(false);
  const [dateFrom, setDateFrom] = useState('');
  const [dateTo, setDateTo] = useState('');
  const [sortBy, setSortBy] = useState('created_at');
  const [sortDir, setSortDir] = useState('desc');
  const [pagination, setPagination] = useState(null);
  const [page, setPage] = useState(1);
  const [stats, setStats] = useState({});
  const [selectedCustomer, setSelectedCustomer] = useState(null);
  const [loadingDetail, setLoadingDetail] = useState(false);
  const [syncing, setSyncing] = useState(false);
  // Blacklist modal state
  const [blacklistModal, setBlacklistModal] = useState({ open: false, customer: null, reason: '' });

  const fetchCustomers = async (p = 1) => {
    setLoading(true);
    try {
      const params = new URLSearchParams({ page: p, period, sort: sortBy, dir: sortDir });
      if (search) params.set('search', search);
      if (onlyBlacklisted) params.set('blacklisted', '1');
      if (period === 'custom') {
        if (dateFrom) params.set('date_from', dateFrom);
        if (dateTo) params.set('date_to', dateTo);
      }
      const [cRes, sRes] = await Promise.allSettled([
        api.get(`/crm/customers?${params}`),
        api.get('/crm/customers/stats'),
      ]);
      if (cRes.status === 'fulfilled') {
        const d = cRes.value.data;
        setCustomers(d.data ?? d);
        if (d.last_page) setPagination({ current: d.current_page, last: d.last_page, total: d.total });
      }
      if (sRes.status === 'fulfilled') setStats(sRes.value.data ?? {});
    } finally { setLoading(false); }
  };

  useEffect(() => { const t = setTimeout(() => { setPage(1); fetchCustomers(1); }, 350); return () => clearTimeout(t); }, [search, period, sortBy, sortDir, onlyBlacklisted, dateFrom, dateTo]);
  useEffect(() => { fetchCustomers(page); }, [page]);

  // ✅ Real-Time: تحديث قائمة العملاء لما يُضاف أوردر جديد أو يتغيّر حالة
  const debouncedRefresh = useCallback(() => {
    if (debouncedRefresh._t) clearTimeout(debouncedRefresh._t);
    debouncedRefresh._t = setTimeout(() => fetchCustomers(1), 2500);
  // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  useOrdersRealTime({
    onNewOrder:     debouncedRefresh,
    onStatusChange: debouncedRefresh,
  });

  const toggleSort = (col) => {
    if (sortBy === col) {
      setSortDir(sortDir === 'asc' ? 'desc' : 'asc');
    } else {
      setSortBy(col);
      setSortDir('desc');
    }
  };

  const openDetail = async (customer) => {
    setSelectedCustomer(customer); setLoadingDetail(true);
    try {
      const res = await api.get(`/crm/customers/${customer.id}`);
      setSelectedCustomer(res.data);
    } finally { setLoadingDetail(false); }
  };

  const toggleBlacklist = async (customer) => {
    const newVal = !customer.is_blacklisted;
    if (newVal) {
      // Show blacklist reason modal instead of window.prompt
      setBlacklistModal({ open: true, customer, reason: '' });
      return;
    }
    // Unblacklist — use confirm dialog
    const ok = await confirm({ title: 'إلغاء الحظر', message: `إلغاء حظر العميل "${customer.name}"?`, type: 'success', confirmLabel: 'إلغاء الحظر' });
    if (!ok) return;
    try {
      await api.put(`/crm/customers/${customer.id}`, {
        is_blacklisted: false,
        blacklist_reason: null,
      });
      fetchCustomers(page);
      if (selectedCustomer?.id === customer.id) {
        setSelectedCustomer(c => ({ ...c, is_blacklisted: false, blacklist_reason: null }));
      }
    } catch { toast.error('فشل تحديث حالة العميل'); }
  };

  const handleBlacklistSubmit = async () => {
    const { customer, reason } = blacklistModal;
    if (!reason.trim()) return;
    try {
      await api.put(`/crm/customers/${customer.id}`, {
        is_blacklisted: true,
        blacklist_reason: reason,
      });
      setBlacklistModal({ open: false, customer: null, reason: '' });
      fetchCustomers(page);
      if (selectedCustomer?.id === customer.id) {
        setSelectedCustomer(c => ({ ...c, is_blacklisted: true, blacklist_reason: reason }));
      }
    } catch { toast.error('فشل تحديث حالة العميل'); }
  };

  const handleSyncLegacy = async () => {
    try {
      setSyncing(true);
      await api.post('/crm/customers/sync-legacy-orders');
      fetchCustomers(1);
    } catch (e) {
      toast.error('فشل في مزامنة العملاء القدامى.');
    } finally {
      setSyncing(false);
    }
  };

  const groupedCustomers = useMemo(() => {
    const months = {};
    customers.forEach(c => {
      const date = c.created_at ? new Date(c.created_at) : new Date();
      const monthKey = date.toLocaleDateString('ar-EG', { month: 'long', year: 'numeric' });
      const dayKey = date.toLocaleDateString('ar-EG', { weekday: 'long', day: 'numeric', month: 'long' });
      
      if (!months[monthKey]) months[monthKey] = {};
      if (!months[monthKey][dayKey]) months[monthKey][dayKey] = [];
      
      months[monthKey][dayKey].push(c);
    });
    return months;
  }, [customers]);

  return (
    <div>
      {/* Blacklist Reason Modal */}
      {blacklistModal.open && (
        <div style={{ position: 'fixed', inset: 0, backgroundColor: 'rgba(15,23,42,0.24)', backdropFilter: 'blur(8px)', WebkitBackdropFilter: 'blur(8px)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 3000 }}>
          <div style={{ backgroundColor: '#fff', padding: '28px', borderRadius: '16px', width: '420px', maxWidth: '90vw', boxShadow: '0 20px 60px rgba(0,0,0,0.2)', direction: 'rtl' }}>
            <div style={{ display: 'flex', justifyContent: 'flex-end', marginBottom: '4px' }}>
              <button onClick={() => setBlacklistModal({ open: false, customer: null, reason: '' })} style={{ width: '28px', height: '28px', borderRadius: '8px', border: '1px solid #e2e8f0', background: '#f8fafc', color: '#94a3b8', cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '14px', lineHeight: 1, fontFamily: 'inherit' }} onMouseEnter={e => { e.currentTarget.style.background = '#fee2e2'; e.currentTarget.style.color = '#dc2626'; e.currentTarget.style.borderColor = '#fecaca'; }} onMouseLeave={e => { e.currentTarget.style.background = '#f8fafc'; e.currentTarget.style.color = '#94a3b8'; e.currentTarget.style.borderColor = '#e2e8f0'; }}>✕</button>
            </div>
            <div style={{ display: 'flex', justifyContent: 'center', marginBottom: '16px' }}>
              <div style={{ width: '56px', height: '56px', borderRadius: '14px', backgroundColor: '#fef2f2', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#dc2626' }}>
                <Shield size={26} />
              </div>
            </div>
            <h3 style={{ margin: '0 0 6px', textAlign: 'center', fontWeight: 800, fontSize: '17px', color: '#1e293b' }}>حظر العميل</h3>
            <p style={{ margin: '0 0 20px', textAlign: 'center', fontSize: '13px', color: '#64748b' }}>أدخل سبب حظر العميل "{blacklistModal.customer?.name}"</p>
            <textarea
              className="input-field"
              rows="3"
              placeholder="سبب الحظر..."
              value={blacklistModal.reason}
              onChange={e => setBlacklistModal(p => ({ ...p, reason: e.target.value }))}
              style={{ resize: 'vertical', marginBottom: '16px' }}
              autoFocus
            />
            <div style={{ display: 'flex', gap: '10px' }}>
              <button
                onClick={() => setBlacklistModal({ open: false, customer: null, reason: '' })}
                style={{ flex: 1, padding: '11px 20px', borderRadius: '12px', border: '1px solid #e2e8f0', background: '#fff', color: '#475569', fontWeight: 600, fontSize: '14px', cursor: 'pointer', fontFamily: 'var(--font)' }}
              >إلغاء</button>
              <button
                onClick={handleBlacklistSubmit}
                disabled={!blacklistModal.reason.trim()}
                style={{ flex: 1, padding: '11px 20px', borderRadius: '12px', border: 'none', background: blacklistModal.reason.trim() ? 'linear-gradient(135deg, #dc2626, #b91c1c)' : '#e2e8f0', color: blacklistModal.reason.trim() ? '#fff' : '#94a3b8', fontWeight: 600, fontSize: '14px', cursor: blacklistModal.reason.trim() ? 'pointer' : 'not-allowed', fontFamily: 'var(--font)', boxShadow: blacklistModal.reason.trim() ? '0 4px 12px rgba(220,38,38,0.3)' : 'none' }}
              >تأكيد الحظر</button>
            </div>
          </div>{/* end blacklist modal inner */}
        </div>
      )}

      <PageNavbar title="إدارة العملاء" subtitle="تتبع العملاء وتاريخ الطلبات" breadcrumbs={['العملاء']} />

      {/* Stats */}
      <div className="stats-grid" style={{ marginBottom: '20px' }}>
        <StatCard label="إجمالي العملاء" value={stats.total ?? 0} color="#4338ca" icon={<Users size={22} />} />
        <StatCard label="عملاء محظورين" value={stats.blacklisted ?? 0} color="#dc2626" icon={<ShieldOff size={22} />} />
        <StatCard label="عملاء بمرتجعات" value={stats.with_returns ?? 0} color="#d97706" icon={<RotateCcw size={22} />} />
      </div>

      {/* Filters and Actions */}
      <div className="card" style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '20px', flexWrap: 'wrap', gap: '12px', padding: '16px 20px' }}>
        <div style={{ display: 'flex', gap: '12px', alignItems: 'center', flexWrap: 'wrap' }}>
          
          {/* Customer Type Tabs */}
          <div style={{ display: 'flex', backgroundColor: 'var(--bg)', borderRadius: '8px', overflow: 'hidden', border: '1px solid var(--border)' }}>
            {[
              { id: 'all_customers', label: 'كل العملاء' },
              { id: 'blacklisted_only', label: 'المحظورين فقط' },
            ].map(tab => {
              const isActive = (onlyBlacklisted ? 'blacklisted_only' : 'all_customers') === tab.id;
              return (
                <button 
                  key={tab.id}
                  onClick={() => setOnlyBlacklisted(tab.id === 'blacklisted_only')}
                  style={{ 
                    padding: '8px 16px', fontSize: '13px', fontWeight: isActive ? 800 : 500,
                    backgroundColor: isActive ? (tab.id === 'blacklisted_only' ? '#dc2626' : 'var(--primary)') : 'transparent',
                    color: isActive ? '#fff' : 'var(--text)',
                    border: 'none', cursor: 'pointer', transition: 'all 0.2s'
                  }}
                >
                  {tab.label}
                </button>
              );
            })}
          </div>

          <div style={{ position: 'relative', width: '240px' }}>
            <Search size={16} style={{ position: 'absolute', right: '12px', top: '12px', color: 'var(--text-muted)' }} />
            <input type="text" placeholder="ابحث بالاسم أو رقم الهاتف..." value={search} onChange={e => setSearch(e.target.value)} className="input-field" style={{ paddingRight: '36px', margin: 0 }} />
          </div>
          
          <div style={{ display: 'flex', backgroundColor: 'var(--bg)', borderRadius: '8px', overflow: 'hidden', border: '1px solid var(--border)' }}>
            {[
              { id: 'all', label: 'كل الأوقات' },
              { id: 'this_month', label: 'هذا الشهر' },
              { id: 'last_month', label: 'الشهر الماضي' },
              { id: 'last_3_months', label: 'آخر 3 شهور' },
              { id: 'custom', label: 'تاريخ مخصص' },
            ].map(p => (
              <button 
                key={p.id}
                onClick={() => setPeriod(p.id)}
                style={{ 
                  padding: '8px 12px', fontSize: '13px', fontWeight: period === p.id ? 700 : 500,
                  backgroundColor: period === p.id ? 'var(--primary)' : 'transparent',
                  color: period === p.id ? '#fff' : 'var(--text)',
                  border: 'none', cursor: 'pointer', transition: 'all 0.2s'
                }}
              >
                {p.label}
              </button>
            ))}
          </div>
        </div>
      </div>

      {/* Custom Date Range Picker */}
      {period === 'custom' && (
        <div className="card" style={{ display: 'flex', gap: '16px', alignItems: 'center', marginBottom: '20px', padding: '12px 20px', animation: 'fade-in 0.3s ease', flexWrap: 'wrap' }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
            <span style={{ fontSize: '13px', fontWeight: 700, color: 'var(--text-muted)' }}>من تاريخ:</span>
            <input 
              type="date" 
              value={dateFrom} 
              onChange={e => setDateFrom(e.target.value)} 
              className="input-field" 
              style={{ margin: 0, padding: '6px 12px', fontSize: '13px' }} 
            />
          </div>
          <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
            <span style={{ fontSize: '13px', fontWeight: 700, color: 'var(--text-muted)' }}>إلى تاريخ:</span>
            <input 
              type="date" 
              value={dateTo} 
              onChange={e => setDateTo(e.target.value)} 
              className="input-field" 
              style={{ margin: 0, padding: '6px 12px', fontSize: '13px' }} 
            />
          </div>
          {(dateFrom || dateTo) && (
            <button 
              className="btn btn-secondary" 
              style={{ padding: '6px 12px', fontSize: '12px' }}
              onClick={() => { setDateFrom(''); setDateTo(''); }}
            >
              مسح التصفية
            </button>
          )}
        </div>
      )}

      <div>
        {/* Customers Table */}
        <div style={{ overflow: 'visible' }}>
          {loading ? (
             <div className="card skeleton" style={{ height: '400px' }} />
          ) : customers.length === 0 ? (
             <div className="card" style={{ textAlign: 'center', padding: '40px', color: 'var(--text-muted)' }}>لا يوجد عملاء</div>
          ) : (
            Object.entries(groupedCustomers).map(([monthName, daysMap]) => (
              <div key={monthName} className="card" style={{ marginBottom: '24px', overflow: 'hidden', padding: 0 }}>
                {/* Month Header */}
                <div style={{ backgroundColor: 'var(--primary-bg)', borderBottom: '2px solid var(--primary)', padding: '16px 20px', display: 'flex', alignItems: 'center', gap: '8px' }}>
                  <Calendar size={20} color="var(--primary)" />
                  <h3 style={{ margin: 0, fontWeight: 800, fontSize: '18px', color: 'var(--primary)' }}>{monthName}</h3>
                </div>
                
                {/* Days Wrapper */}
                <div style={{ padding: '0 20px 20px 20px' }}>
                {Object.entries(daysMap).map(([dayName, dayCustomers], idx) => (
                  <div key={dayName} style={{ marginTop: '20px' }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '10px', marginBottom: '12px' }}>
                      <div style={{ height: '1px', flex: 1, backgroundColor: 'var(--border)' }}></div>
                      <span style={{ fontSize: '12px', fontWeight: 700, color: '#64748b', backgroundColor: '#f8fafc', padding: '4px 12px', borderRadius: '20px', border: '1px solid #e2e8f0' }}>📅 {dayName}</span>
                      <div style={{ height: '1px', flex: 1, backgroundColor: 'var(--border)' }}></div>
                    </div>
                    
                    <div className="table-wrapper" style={{ margin: 0 }}>
                      <table>
                        <thead>
                          <tr>
                            <th style={{ cursor: 'pointer', userSelect: 'none' }} onClick={() => toggleSort('name')}>
                              العميل {sortBy === 'name' ? (sortDir === 'asc' ? '↑' : '↓') : ''}
                            </th>
                            <th>الهاتف</th>
                            <th style={{ cursor: 'pointer', userSelect: 'none', textAlign: 'center' }} onClick={() => toggleSort('total_orders')}>
                              الطلبات {sortBy === 'total_orders' ? (sortDir === 'asc' ? '↑' : '↓') : ''}
                            </th>
                            <th style={{ cursor: 'pointer', userSelect: 'none' }} onClick={() => toggleSort('total_spent')}>
                              المبلغ {sortBy === 'total_spent' ? (sortDir === 'asc' ? '↑' : '↓') : ''}
                            </th>
                            <th style={{ cursor: 'pointer', userSelect: 'none', textAlign: 'center' }} onClick={() => toggleSort('total_returned')}>
                              المرتجع {sortBy === 'total_returned' ? (sortDir === 'asc' ? '↑' : '↓') : ''}
                            </th>
                            <th>الحالة</th>
                            <th>الإجراءات</th>
                          </tr>
                        </thead>
                        <tbody>
                          {dayCustomers.map(c => (
                            <tr key={c.id} style={{ cursor: 'pointer', background: selectedCustomer?.id === c.id ? 'var(--primary-bg)' : 'transparent' }} onClick={() => openDetail(c)}>
                              <td style={{ fontWeight: 700, paddingBlock: '12px' }}>
                                <div>{c.name}</div>
                                {c.is_blacklisted && (
                                  <div style={{ fontSize: '11px', fontWeight: 500, color: '#ef4444', marginTop: '4px', display: 'flex', flexDirection: 'column', gap: '2px' }}>
                                    <span style={{ display: 'inline-flex', alignItems: 'center', gap: '4px' }}>💬 {c.blacklist_reason || 'بدون سبب'}</span>
                                    <span style={{ color: '#94a3b8', display: 'inline-flex', alignItems: 'center', gap: '4px' }}>📅 {c.updated_at ? new Date(c.updated_at).toLocaleDateString('ar-EG', { month: 'short', day: 'numeric', year: 'numeric' }) : ''}</span>
                                  </div>
                                )}
                              </td>
                              <td style={{ fontFamily: 'monospace', fontSize: '13px' }}>{c.phone_number}</td>
                              <td style={{ textAlign: 'center', fontWeight: 700 }}>{c.total_orders}</td>
                              <td style={{ fontWeight: 600, color: '#16a34a' }}>{parseFloat(c.total_spent || 0).toLocaleString('ar-EG')}</td>
                              <td style={{ textAlign: 'center' }}>
                                {c.total_returned > 0 ? (
                                  <span style={{ color: '#dc2626', fontWeight: 700 }}>{c.total_returned}</span>
                                ) : '0'}
                              </td>
                              <td>
                                {c.is_blacklisted ? (
                                  <span style={{ padding: '3px 10px', borderRadius: '20px', fontSize: '11px', fontWeight: 700, backgroundColor: '#fee2e2', color: '#dc2626' }}>⛔ محظور</span>
                                ) : (
                                  <span style={{ padding: '3px 10px', borderRadius: '20px', fontSize: '11px', fontWeight: 600, backgroundColor: '#dcfce7', color: '#16a34a' }}>نشط</span>
                                )}
                              </td>
                              <td>
                                <button className="btn btn-secondary" style={{ padding: '4px 10px', fontSize: '12px' }} onClick={e => { e.stopPropagation(); toggleBlacklist(c); }}>
                                  {c.is_blacklisted ? <Shield size={12} /> : <ShieldOff size={12} />}
                                </button>
                              </td>
                            </tr>
                          ))}
                        </tbody>
                      </table>
                    </div>
                  </div>
                ))}
                </div>
              </div>
            ))
          )}
          {pagination && pagination.last > 1 && (
            <div style={{ display: 'flex', justifyContent: 'center', gap: '8px', marginTop: '16px', alignItems: 'center' }}>
              <button className="btn btn-secondary" style={{ padding: '6px 14px', fontSize: '13px' }} disabled={page === 1} onClick={() => setPage(p => p - 1)}>← السابق</button>
              <span style={{ fontSize: '13px', color: 'var(--text-muted)' }}>صفحة {pagination.current} من {pagination.last}</span>
              <button className="btn btn-secondary" style={{ padding: '6px 14px', fontSize: '13px' }} disabled={page === pagination.last} onClick={() => setPage(p => p + 1)}>التالي →</button>
            </div>
          )}
        </div>

        {/* Customer Detail Modal */}
        {selectedCustomer && createPortal(
          <div style={{ position: 'fixed', inset: 0, backgroundColor: 'rgba(15,23,42,0.24)', backdropFilter: 'blur(8px)', WebkitBackdropFilter: 'blur(8px)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 9999, padding: '20px' }}>
            <div style={{ backgroundColor: '#fff', padding: '28px', borderRadius: '16px', width: '460px', maxWidth: '90vw', maxHeight: '90vh', overflowY: 'auto', boxShadow: '0 20px 60px rgba(0,0,0,0.2)', direction: 'rtl' }}>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '20px' }}>
                <h3 style={{ margin: 0, fontWeight: 800, fontSize: '18px' }}>تفاصيل العميل</h3>
                <button onClick={() => setSelectedCustomer(null)} style={{ width: '28px', height: '28px', borderRadius: '8px', border: '1px solid #e2e8f0', background: '#f8fafc', color: '#94a3b8', cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center', fontSize: '14px', lineHeight: 1, fontFamily: 'inherit' }} onMouseEnter={e => { e.currentTarget.style.background = '#fee2e2'; e.currentTarget.style.color = '#dc2626'; e.currentTarget.style.borderColor = '#fecaca'; }} onMouseLeave={e => { e.currentTarget.style.background = '#f8fafc'; e.currentTarget.style.color = '#94a3b8'; e.currentTarget.style.borderColor = '#e2e8f0'; }}>✕</button>
              </div>

              {loadingDetail ? <div className="skeleton" style={{ height: '200px' }} /> : (
                <>
                  <div style={{ marginBottom: '20px' }}>
                    <h4 style={{ margin: '0 0 4px', fontSize: '18px', fontWeight: 800 }}>{selectedCustomer.name}</h4>
                  <div style={{ display: 'flex', gap: '12px', marginTop: '8px', fontSize: '13px', color: 'var(--text-secondary)' }}>
                    <span style={{ display: 'flex', alignItems: 'center', gap: '4px' }}><Phone size={12} /> {selectedCustomer.phone_number}</span>
                    {selectedCustomer.governorate && <span>{selectedCustomer.governorate}</span>}
                  </div>
                  {!!selectedCustomer.is_blacklisted && (
                    <div style={{ marginTop: '10px', padding: '14px', borderRadius: '12px', backgroundColor: '#fee2e2', border: '1px solid #fecaca', color: '#dc2626', fontSize: '13px', display: 'flex', flexDirection: 'column', gap: '6px' }}>
                      <div style={{ fontWeight: 800, display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '8px', flexWrap: 'wrap' }}>
                        <span style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>⛔ تم الحظر</span>
                        <span style={{ fontSize: '11px', fontWeight: 600, color: '#ef4444' }}>
                          تاريخ الحظر: {selectedCustomer.updated_at ? new Date(selectedCustomer.updated_at).toLocaleDateString('ar-EG', { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' }) : ''}
                        </span>
                      </div>
                      <div style={{ fontSize: '12px', color: '#b91c1c', borderTop: '1px dashed #fca5a5', paddingTop: '6px', marginTop: '2px' }}>
                        <strong>السبب:</strong> {selectedCustomer.blacklist_reason || 'غير محدد'}
                      </div>
                    </div>
                  )}
                </div>

                {/* Customer Stats */}
                <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr 1fr', gap: '10px', marginBottom: '20px' }}>
                  <div style={{ textAlign: 'center', padding: '12px', borderRadius: '10px', backgroundColor: 'var(--bg)' }}>
                    <div style={{ fontSize: '20px', fontWeight: 900, color: '#4338ca' }}>{selectedCustomer.total_orders}</div>
                    <div style={{ fontSize: '11px', color: 'var(--text-muted)' }}>طلبات</div>
                  </div>
                  <div style={{ textAlign: 'center', padding: '12px', borderRadius: '10px', backgroundColor: 'var(--bg)' }}>
                    <div style={{ fontSize: '20px', fontWeight: 900, color: '#16a34a' }}>{parseFloat(selectedCustomer.total_spent || 0).toLocaleString('ar-EG')}</div>
                    <div style={{ fontSize: '11px', color: 'var(--text-muted)' }}>إنفاق</div>
                  </div>
                  <div style={{ textAlign: 'center', padding: '12px', borderRadius: '10px', backgroundColor: selectedCustomer.total_returned > 0 ? '#fee2e2' : 'var(--bg)' }}>
                    <div style={{ fontSize: '20px', fontWeight: 900, color: selectedCustomer.total_returned > 0 ? '#dc2626' : '#64748b' }}>{selectedCustomer.total_returned}</div>
                    <div style={{ fontSize: '11px', color: 'var(--text-muted)' }}>مرتجع</div>
                  </div>
                </div>

                {/* Orders History */}
                <h4 style={{ margin: '0 0 12px', fontSize: '14px', fontWeight: 700, display: 'flex', alignItems: 'center', gap: '6px' }}><ShoppingCart size={14} /> تاريخ الطلبات</h4>
                <div style={{ maxHeight: '400px', overflowY: 'auto' }}>
                  {(selectedCustomer.orders ?? []).length === 0 ? (
                    <p style={{ textAlign: 'center', color: 'var(--text-muted)', fontSize: '13px' }}>لا توجد طلبات</p>
                  ) : selectedCustomer.orders.map(o => (
                    <div key={o.id} style={{ padding: '12px 14px', borderRadius: '10px', backgroundColor: 'var(--bg)', marginBottom: '10px', fontSize: '13px', border: '1px solid var(--border)' }}>
                      <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: '6px', alignItems: 'center' }}>
                        <span style={{ fontWeight: 700, fontFamily: 'monospace', color: '#4338ca' }}>{o.order_number}</span>
                        <StatusBadge status={o.current_status} />
                      </div>
                      <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '12px', color: 'var(--text-muted)', marginBottom: '8px' }}>
                        <span>{parseFloat(o.total_amount || 0).toLocaleString('ar-EG')} EGP</span>
                        <span>{o.created_at ? new Date(o.created_at).toLocaleDateString('ar-EG') : ''}</span>
                      </div>
                      
                      {/* Order Items list */}
                      {o.items && o.items.length > 0 && (
                        <div style={{ 
                          marginTop: '8px', 
                          borderTop: '1px dashed #e2e8f0', 
                          paddingTop: '8px', 
                          display: 'flex', 
                          flexDirection: 'column', 
                          gap: '6px',
                          background: '#f8fafc',
                          borderRadius: '6px',
                          padding: '6px 8px'
                        }}>
                          {o.items.map(item => {
                            const productName = item.variant?.product?.name || 'منتج';
                            const sku = item.variant?.sku || '';
                            return (
                              <div key={item.id} style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', fontSize: '12px' }}>
                                <span style={{ fontWeight: 700, color: '#334155', display: 'inline-flex', alignItems: 'center', gap: '4px' }}>
                                  <span>🔹 {productName}</span>
                                  {sku && (
                                    <span style={{ 
                                      fontSize: '9px', 
                                      fontFamily: 'monospace', 
                                      color: '#64748b', 
                                      background: '#e2e8f0', 
                                      padding: '1px 5px', 
                                      borderRadius: '4px' 
                                    }}>
                                      {sku}
                                    </span>
                                  )}
                                </span>
                                <span style={{ fontWeight: 600, color: '#475569' }}>
                                  الكمية: <strong style={{ color: '#2563eb' }}>{item.qty}</strong> (بـ {parseFloat(item.unit_price || 0).toLocaleString('ar-EG')} ج.م)
                                </span>
                              </div>
                            );
                          })}
                        </div>
                      )}
                    </div>
                  ))}
                </div>
              </>
            )}
            </div>
          </div>,
          document.body
        )}
      </div>
    </div>
  );
};

const STATUS_MAP = {
  new:                       { label: 'جديد',               color: '#0ea5e9', bg: 'rgba(14,165,233,0.1)' },
  confirmed:                 { label: 'مؤكد',               color: '#10b981', bg: 'rgba(16,185,129,0.1)' },
  duplicate:                 { label: 'مكرر',               color: '#64748b', bg: 'rgba(100,116,139,0.1)' },
  cancelled_before_shipping: { label: 'ملغي قبل الشحن',    color: '#f43f5e', bg: 'rgba(244,63,94,0.1)' },
  postponed_by_customer:     { label: 'مؤجل من العميل',    color: '#f59e0b', bg: 'rgba(245,158,11,0.1)' },
  on_hold:                   { label: 'قيد الانتظار',       color: '#71717a', bg: 'rgba(113,113,122,0.1)' },
  reserved_confirmed:        { label: 'محجوز مؤكد',         color: '#8b5cf6', bg: 'rgba(139,92,246,0.1)' },
  preparing:                 { label: 'قيد التجهيز',        color: '#d97706', bg: 'rgba(217,119,6,0.1)' },
  ready_for_shipping:        { label: 'جاهز للشحن',         color: '#06b6d4', bg: 'rgba(6,182,212,0.1)' },
  shipment_created:          { label: 'تم الإنشاء (شحن)',   color: '#0891b2', bg: 'rgba(8,145,178,0.1)' },
  delivered:                 { label: 'تم التسليم',         color: '#10b981', bg: 'rgba(16,185,129,0.1)' },
  exchange:                  { label: 'استبدال',            color: '#d946ef', bg: 'rgba(217,70,239,0.1)' },
  refund:                    { label: 'استرجاع',            color: '#e11d48', bg: 'rgba(225,29,72,0.1)' },
  exchanged:                 { label: 'تم الاستبدال',       color: '#a21caf', bg: 'rgba(162,28,175,0.1)' },
  refunded:                  { label: 'تم الاسترجاع',       color: '#be123c', bg: 'rgba(190,18,60,0.1)' },
  returned:                  { label: 'مرتجع',              color: '#e11d48', bg: 'rgba(225,29,72,0.1)' },
  not_delivered_return:      { label: 'مرتجع - لم يستلم',   color: '#e11d48', bg: 'rgba(225,29,72,0.1)' },
  return_approved:           { label: 'تم اعتماد المرتجع',   color: '#f97316', bg: 'rgba(249,115,22,0.1)' },
  return_completed:          { label: 'تم استلام المرتجع',   color: '#be123c', bg: 'rgba(190,18,60,0.1)' },
  exchange_approved:         { label: 'تم اعتماد الاستبدال', color: '#0d9488', bg: 'rgba(13,148,136,0.1)' },
  exchange_completed:        { label: 'تم استلام الاستبدال', color: '#0f766e', bg: 'rgba(15,118,110,0.1)' },
};

const StatusBadge = ({ status }) => {
  const st = STATUS_MAP[status] || { label: status, color: '#64748b', bg: '#f1f5f9' };
  return <span style={{ padding: '2px 8px', borderRadius: '10px', fontSize: '11px', fontWeight: 600, backgroundColor: st.bg, color: st.color }}>{st.label}</span>;
};

export default CRMManager;
