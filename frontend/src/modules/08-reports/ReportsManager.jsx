import React, { useMemo, useState, useEffect } from 'react';
import api from '../../config/api';
import { useAuth } from '../01-foundation/app-shell-auth/AuthContext';

import StatCard from '../../components/StatCard';
import PageNavbar from '../../components/PageNavbar';
import { BarChart3, TrendingUp, Package, RotateCcw, DollarSign, Users, Clock, Truck, RefreshCcw } from 'lucide-react';

const TABS = [
  { id: 'operational', label: 'تشغيلية', icon: <BarChart3 size={16} />, endpoint: '/reports/operational' },
  { id: 'team', label: 'أداء الفريق', icon: <Users size={16} />, endpoint: '/reports/team-performance' },
  { id: 'inventory', label: 'المخزون', icon: <Package size={16} />, endpoint: '/reports/inventory' },
  { id: 'returns', label: 'المرتجعات', icon: <RotateCcw size={16} />, endpoint: '/reports/returns' },
  { id: 'financial', label: 'المالية', icon: <DollarSign size={16} />, endpoint: '/reports/financial' },
  { id: 'profitability', label: 'ربحية المنتج', icon: <TrendingUp size={16} />, endpoint: '/reports/product-profitability' },
  { id: 'delegates', label: 'المندوبين', icon: <Truck size={16} />, endpoint: '/reports/delegates' },
  { id: 'pending', label: 'المعلقة والمحجوزة', icon: <Clock size={16} />, endpoint: '/reports/pending-orders' },
];

const ReportsManager = () => {
  const { hasPermission } = useAuth();
  const canOperationalReports = hasPermission('reports.view');
  const canFinancialReports = hasPermission('reports.financial');
  const visibleTabs = useMemo(
    () => TABS.filter(tab => (
      tab.id === 'financial' || tab.id === 'profitability'
        ? canFinancialReports
        : canOperationalReports
    )),
    [canOperationalReports, canFinancialReports]
  );

  const [activeTab, setActiveTab] = useState('operational');
  const [loading, setLoading] = useState(true);
  const [data, setData] = useState(null);
  const [dateFrom, setDateFrom] = useState('');
  const [dateTo, setDateTo] = useState('');

  const fetchReport = async (tabId, from, to) => {
    const tab = TABS.find(t => t.id === tabId);
    if (!tab) return;
    setLoading(true);
    try {
      const params = new URLSearchParams();
      if (from) params.set('from', from);
      if (to) params.set('to', to);
      const url = params.toString() ? `${tab.endpoint}?${params}` : tab.endpoint;
      const res = await api.get(url);
      setData(res.data);
    } catch { setData(null); }
    finally { setLoading(false); }
  };

  useEffect(() => {
    if (!visibleTabs.some(t => t.id === activeTab) && visibleTabs.length > 0) {
      setActiveTab(visibleTabs[0].id);
    }
  }, [activeTab, visibleTabs]);

  useEffect(() => {
    if (!visibleTabs.some(t => t.id === activeTab)) return;
    fetchReport(activeTab, dateFrom, dateTo);
  }, [activeTab, visibleTabs]);

  const handleFilter = () => fetchReport(activeTab, dateFrom, dateTo);

  const renderTable = (headers, rows) => (
    <div className="card" style={{ overflow: 'visible', marginTop: '16px' }}>
      <div className="table-wrapper">
        <table>
          <thead>
            <tr>{headers.map((h, i) => <th key={i}>{h}</th>)}</tr>
          </thead>
          <tbody>
            {rows.length === 0 ? (
              <tr><td colSpan={headers.length} style={{ textAlign: 'center', padding: '40px', color: 'var(--text-muted)' }}>لا توجد بيانات</td></tr>
            ) : rows.map((row, i) => (
              <tr key={i}>{row.map((cell, j) => <td key={j}>{cell}</td>)}</tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );

  const renderContent = () => {
    if (!data) return <div className="card" style={{ textAlign: 'center', padding: '40px', color: 'var(--text-muted)' }}>لا توجد بيانات لهذا التقرير</div>;

    const getCount = (val) => Array.isArray(val) ? val.length : (val || 0);

    switch (activeTab) {
      case 'operational': {
        const d = data;
        return (
          <>
            <div className="stats-grid" style={{ marginTop: '16px' }}>
              <StatCard label="إجمالي الطلبات" value={getCount(d.total_orders)} color="#4338ca" icon={<BarChart3 size={22} />} />
              <StatCard label="مؤكدة" value={getCount(d.confirmed)} color="#16a34a" icon={<TrendingUp size={22} />} />
              <StatCard label="قيد التجهيز" value={getCount(d.preparing)} color="#d97706" icon={<Clock size={22} />} />
              <StatCard label="تم التسليم" value={getCount(d.delivered)} color="#059669" icon={<Package size={22} />} />
              <StatCard label="ملغاة" value={getCount(d.cancelled)} color="#dc2626" icon={<RotateCcw size={22} />} />
            </div>
            {d.by_store && renderTable(['المتجر', 'عدد الطلبات'], (Array.isArray(d.by_store) ? d.by_store : Object.entries(d.by_store)).map(s => [s.store_name || s[0] || '—', <span style={{ fontWeight: 700, color: '#4338ca' }}>{s.count || s[1] || 0}</span>]))}
            {d.by_governorate && renderTable(['المحافظة', 'عدد الطلبات'], (Array.isArray(d.by_governorate) ? d.by_governorate : Object.entries(d.by_governorate)).map(g => [g.governorate || g[0] || '—', <span style={{ fontWeight: 700, color: '#4338ca' }}>{g.count || g[1] || 0}</span>]))}
          </>
        );
      }
      case 'team': {
        const d = Array.isArray(data) ? data : (data.members || data.data || []);
        return (
          <>
            <div className="stats-grid" style={{ marginTop: '16px' }}>
              <StatCard label="عدد الأعضاء" value={d.length} color="#4338ca" icon={<Users size={22} />} />
              <StatCard label="إجمالي التأكيدات" value={d.reduce((a, m) => a + (m.confirmed_count || m.confirmed || 0), 0)} color="#16a34a" icon={<TrendingUp size={22} />} />
            </div>
            {renderTable(['العضو', 'عدد التأكيدات', 'الملغاة', 'المعدل'], d.map(m => [<span style={{ fontWeight: 600 }}>{m.name || m.user_name || '—'}</span>, <span style={{ fontWeight: 700, color: '#16a34a' }}>{m.confirmed_count || m.confirmed || 0}</span>, <span style={{ color: '#dc2626' }}>{m.cancelled_count || m.cancelled || 0}</span>, <span style={{ fontWeight: 600 }}>{m.performance_rate || m.rate || '—'}</span>]))}
          </>
        );
      }
      case 'inventory': {
        const d = data;
        return (
          <>
            <div className="stats-grid" style={{ marginTop: '16px' }}>
              <StatCard label="إجمالي المنتجات" value={getCount(d.total_products || d.total_skus)} color="#4338ca" icon={<Package size={22} />} />
              <StatCard label="الأكثر مبيعًا" value={getCount(d.top_selling)} color="#16a34a" icon={<TrendingUp size={22} />} />
              <StatCard label="قريبة من النفاد" value={getCount(d.low_stock || d.near_empty)} color="#dc2626" icon={<Clock size={22} />} />
            </div>
            {d.top_selling && renderTable(['المنتج', 'الكمية المباعة'], (d.top_selling || []).map(p => [<span style={{ fontWeight: 600 }}>{p.name || p.product_name || '—'}</span>, <span style={{ fontWeight: 700, color: '#16a34a' }}>{p.sold || p.total_sold || 0}</span>]))}
            {d.low_stock && renderTable(['المنتج', 'SKU', 'الكمية المتبقية'], (d.low_stock || []).map(p => [<span style={{ fontWeight: 600 }}>{p.name || p.product_name || '—'}</span>, <span style={{ fontFamily: 'var(--font-mono)', fontSize: '12px', color: '#4338ca', background: '#eef2ff', padding: '3px 8px', borderRadius: '6px' }}>{p.sku || '—'}</span>, <span style={{ fontWeight: 700, color: p.qty <= 5 ? '#dc2626' : '#d97706' }}>{p.qty || p.quantity || 0}</span>]))}
          </>
        );
      }
      case 'returns': {
        const d = data;
        return (
          <>
            <div className="stats-grid" style={{ marginTop: '16px' }}>
              <StatCard label="إجمالي المرتجعات" value={getCount(d.total_returns)} color="#dc2626" icon={<RotateCcw size={22} />} />
              <StatCard label="نسبة المرتجعات" value={`${d.return_rate || 0}%`} color="#d97706" icon={<TrendingUp size={22} />} />
              <StatCard label="الاستبدالات" value={getCount(d.total_exchanges)} color="#7c3aed" icon={<Package size={22} />} />
            </div>
            {d.by_reason && renderTable(['السبب', 'العدد', 'النسبة'], (Array.isArray(d.by_reason) ? d.by_reason : Object.entries(d.by_reason)).map(r => [r.reason || r[0] || '—', <span style={{ fontWeight: 700 }}>{r.count || r[1] || 0}</span>, <span style={{ color: '#d97706' }}>{r.percentage || '—'}%</span>]))}
          </>
        );
      }
      case 'financial': {
        const d = data;
        return (
          <div className="stats-grid" style={{ marginTop: '16px' }}>
            <StatCard label="الإيرادات" value={`${parseFloat(d.total_revenue || 0).toLocaleString('ar-EG')} EGP`} color="#16a34a" icon={<TrendingUp size={22} />} />
            <StatCard label="المصروفات" value={`${parseFloat(d.total_expenses || 0).toLocaleString('ar-EG')} EGP`} color="#dc2626" icon={<DollarSign size={22} />} />
            <StatCard label="صافي الربح" value={`${parseFloat(d.net_profit || 0).toLocaleString('ar-EG')} EGP`} color="#0284c7" icon={<DollarSign size={22} />} />
            <StatCard label="تكلفة الشحن" value={`${parseFloat(d.shipping_cost || 0).toLocaleString('ar-EG')} EGP`} color="#d97706" icon={<Truck size={22} />} />
          </div>
        );
      }
      case 'profitability': {
        const d = Array.isArray(data) ? data : (data.products || data.data || []);
        return renderTable(['المنتج', 'الإيرادات', 'تكلفة الشحن', 'تكلفة الإعلانات', 'نسبة المرتجعات', 'صافي الربح'], d.map(p => [<span style={{ fontWeight: 600 }}>{p.name || p.product_name || '—'}</span>, <span style={{ fontWeight: 700, color: '#16a34a' }}>{parseFloat(p.revenue || 0).toLocaleString('ar-EG')} EGP</span>, `${parseFloat(p.shipping_cost || 0).toLocaleString('ar-EG')} EGP`, `${parseFloat(p.ad_cost || p.campaign_cost || 0).toLocaleString('ar-EG')} EGP`, <span style={{ color: '#dc2626' }}>{p.return_rate || 0}%</span>, <span style={{ fontWeight: 700, color: '#0284c7' }}>{parseFloat(p.net_profit || 0).toLocaleString('ar-EG')} EGP</span>]));
      }
      case 'delegates': {
        const d = Array.isArray(data) ? data : (data.delegates || data.data || []);
        return renderTable(['المندوب', 'الشحنات المسندة', 'المسلمة', 'المرتجعة', 'المحافظات'], d.map(dl => [<span style={{ fontWeight: 600 }}>{dl.name || '—'}</span>, <span style={{ fontWeight: 700 }}>{dl.total_shipments || dl.assigned || 0}</span>, <span style={{ color: '#16a34a', fontWeight: 700 }}>{dl.delivered || 0}</span>, <span style={{ color: '#dc2626', fontWeight: 700 }}>{dl.returned || 0}</span>, <span style={{ fontSize: '12px' }}>{dl.governorates?.join(', ') || '—'}</span>]));
      }
      case 'pending': {
        const d = data;
        const pendingOrders = Array.isArray(d.orders) ? d.orders : [
          ...(Array.isArray(d.reserved_confirmed) ? d.reserved_confirmed : []),
          ...(Array.isArray(d.late_preparation) ? d.late_preparation : []),
          ...(Array.isArray(d.pending_collection) ? d.pending_collection : [])
        ];
        return (
          <>
            <div className="stats-grid" style={{ marginTop: '16px' }}>
              <StatCard label="محجوز مؤكد" value={getCount(d.reserved_confirmed)} color="#7c3aed" icon={<Package size={22} />} />
              <StatCard label="تأخر التجهيز" value={getCount(d.late_preparation)} color="#dc2626" icon={<Clock size={22} />} />
              <StatCard label="معلقة بدون اعتماد" value={getCount(d.pending_collection)} color="#d97706" icon={<DollarSign size={22} />} />
            </div>
            {pendingOrders.length > 0 && renderTable(['رقم الطلب', 'العميل', 'الحالة', 'التاريخ'], pendingOrders.map(o => [<span style={{ fontFamily: 'var(--font-mono)', fontWeight: 700, color: '#4338ca', background: '#eef2ff', padding: '4px 10px', borderRadius: '6px' }}>{o.order_number}</span>, <span style={{ fontWeight: 600 }}>{o.customer_name}</span>, <span style={{ padding: '4px 10px', borderRadius: '20px', fontSize: '12px', backgroundColor: '#ede9fe', color: '#7c3aed', fontWeight: 600 }}>{(o.current_status || '').replace(/_/g, ' ')}</span>, <span style={{ fontSize: '12px', color: 'var(--text-muted)' }}>{new Date(o.created_at).toLocaleDateString('ar-EG')}</span>]))}
          </>
        );
      }
      default: return null;
    }
  };

  return (
    <div>
      <PageNavbar
        title="التقارير والإحصائيات"
        subtitle="تقارير تشغيلية ومالية وإدارية"
        breadcrumbs={['المالية والتقارير', 'التقارير']}
        actions={
          <button className="btn btn-secondary" onClick={() => fetchReport(activeTab, dateFrom, dateTo)} style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
            <RefreshCcw size={16} /> تحديث
          </button>
        }
      />

      {/* Tabs */}
      <div style={{ display: 'flex', gap: '4px', overflowX: 'auto', backgroundColor: 'var(--card-bg)', padding: '4px', borderRadius: '10px', border: '1px solid var(--border)', marginBottom: '16px' }}>
        {visibleTabs.map(tab => (
          <button
            key={tab.id}
            onClick={() => setActiveTab(tab.id)}
            style={{ padding: '10px 16px', borderRadius: '8px', border: 'none', cursor: 'pointer', fontWeight: activeTab === tab.id ? 600 : 500, backgroundColor: activeTab === tab.id ? 'var(--primary)' : 'transparent', color: activeTab === tab.id ? '#fff' : 'var(--text-secondary)', fontSize: '13px', display: 'flex', alignItems: 'center', gap: '6px', whiteSpace: 'nowrap', transition: 'all 0.2s ease' }}
          >
            {tab.icon} {tab.label}
          </button>
        ))}
      </div>

      {/* Date Filters */}
      <div style={{ display: 'flex', gap: '12px', alignItems: 'flex-end', flexWrap: 'wrap', marginBottom: '16px' }}>
        <div>
          <label style={{ fontSize: '12px', fontWeight: 600, color: 'var(--text-muted)', display: 'block', marginBottom: '4px' }}>من</label>
          <input type="date" className="input-field" style={{ margin: 0 }} value={dateFrom} onChange={e => setDateFrom(e.target.value)} />
        </div>
        <div>
          <label style={{ fontSize: '12px', fontWeight: 600, color: 'var(--text-muted)', display: 'block', marginBottom: '4px' }}>إلى</label>
          <input type="date" className="input-field" style={{ margin: 0 }} value={dateTo} onChange={e => setDateTo(e.target.value)} />
        </div>
        <button className="btn" onClick={handleFilter}>تطبيق</button>
      </div>

      {/* Content */}
      {visibleTabs.length === 0 ? (
        <div className="card" style={{ textAlign: 'center', padding: '40px', color: 'var(--text-muted)' }}>
          لا توجد صلاحية لعرض التقارير.
        </div>
      ) : loading ? (
        <div className="card">{[...Array(4)].map((_, i) => <div key={i} className="skeleton" style={{ height: '44px', marginBottom: '8px' }} />)}</div>
      ) : renderContent()}
    </div>
  );
};

export default ReportsManager;
