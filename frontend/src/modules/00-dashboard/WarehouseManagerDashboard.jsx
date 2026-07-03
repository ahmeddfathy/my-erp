import React from 'react';
import { Link } from 'react-router-dom';
import {
  Package, Boxes, Warehouse, DollarSign, CheckCircle, XCircle, Clock,
  AlertTriangle, TrendingUp, PackageCheck, ListChecks, CheckSquare
} from 'lucide-react';
import StatCard from '../../components/StatCard';
import {
  DashCard, MiniStat, COLORS, formatCurrency, StatusBadge, WelcomeBanner
} from './DashboardShared';

const WarehouseManagerDashboard = ({ data }) => {
  const s = data.sections;

  return (
    <>
      <WelcomeBanner
        title="لوحة مدير المستودع 🏭"
        subtitle="إدارة المخزون والمستودعات والتقارير والعمليات اللوجستية"
        icon={<Warehouse size={60} color="#d97706" />}
      />

      {s.inventory_overview && s.stock_items_stats && (
        <div style={{ marginBottom: '32px' }}>
          <div className="kpi-grid">
            <StatCard label="إجمالي المنتجات" value={s.inventory_overview.total_products} color="#0284c7" path="/catalog" icon={<Package />} />
            <StatCard label="المتغيرات" value={s.inventory_overview.total_variants} color="#7c3aed" icon={<Boxes />} />
            <StatCard label="أصناف المخزون" value={s.inventory_overview.total_stock_items} color="#4338ca" icon={<Warehouse />} />
            <StatCard label="قيمة المخزون" value={formatCurrency(s.inventory_overview.total_value)} color="#059669" icon={<DollarSign />} />
            <StatCard label="متوفر" value={s.stock_items_stats.in_stock} color="#16a34a" icon={<CheckCircle />} />
            <StatCard label="نفد" value={s.stock_items_stats.out_of_stock} color="#dc2626" icon={<XCircle />} />
            <StatCard label="محجوز" value={s.stock_items_stats.reserved} color="#7c3aed" icon={<Clock />} />
            <StatCard label="مخزون منخفض" value={s.stock_items_stats.low_stock} color="#ea580c" icon={<AlertTriangle />} />
          </div>
        </div>
      )}

      <div className="responsive-dashboard-grid" style={{ marginBottom: '32px' }}>
        {s.low_stock_alerts?.length > 0 && (
          <DashCard title="تنبيهات المخزون" icon={<AlertTriangle size={16} />}>
            <div style={{ maxHeight: '260px', overflowY: 'auto' }}>
              {s.low_stock_alerts.map((item, i) => (
                <div key={i} style={{
                  display: 'flex', alignItems: 'center', justifyContent: 'space-between',
                  padding: '10px 12px', borderRadius: '10px', marginBottom: '4px',
                  background: i % 2 === 0 ? 'var(--bg)' : 'transparent',
                }}>
                  <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                    <div style={{
                      width: '32px', height: '32px', borderRadius: '10px',
                      background: '#ececec',
                      border: '1px solid #d8d8d8',
                      color: item.qty === 0 ? '#dc2626' : '#ea580c', display: 'flex', alignItems: 'center', justifyContent: 'center',
                      fontSize: '12px', fontWeight: 700,
                    }}>{item.product.charAt(0)}</div>
                    <div>
                      <div style={{ fontSize: '13px', fontWeight: 600 }}>{item.product}</div>
                      <div style={{ fontSize: '11px', color: 'var(--text-muted)' }}>{item.sku} {item.color ? `· ${item.color}` : ''} {item.size ? `· ${item.size}` : ''}</div>
                    </div>
                  </div>
                  <div style={{ display: 'flex', gap: '12px', alignItems: 'center' }}>
                    <span style={{ fontSize: '11px', color: 'var(--text-muted)' }}>متوفر: {item.qty}</span>
                    <span style={{
                      padding: '2px 8px', borderRadius: '12px', fontSize: '11px', fontWeight: 700,
                      background: '#ebebeb',
                      border: '1px solid #d2d2d2',
                      color: 'var(--text)',
                    }}>حد: {item.threshold}</span>
                  </div>
                </div>
              ))}
            </div>
          </DashCard>
        )}

        {s.top_products && (
          <DashCard title="أكثر المنتجات مبيعاً" icon={<TrendingUp size={16} />}>
            <div style={{ maxHeight: '260px', overflowY: 'auto' }}>
              {s.top_products.slice(0, 8).map((p, i) => (
                <div key={p.id} style={{
                  display: 'flex', alignItems: 'center', justifyContent: 'space-between',
                  padding: '10px 12px', borderRadius: '10px', marginBottom: '4px',
                  background: i % 2 === 0 ? 'var(--bg)' : 'transparent',
                }}>
                  <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                    <span style={{
                      width: '24px', height: '24px', borderRadius: '8px',
                      background: i < 3 ? '#e7e7e7' : 'var(--bg)',
                      color: 'var(--text)',
                      display: 'flex', alignItems: 'center', justifyContent: 'center',
                      fontSize: '11px', fontWeight: 700,
                    }}>{i + 1}</span>
                    <span style={{ fontSize: '13px', fontWeight: 500 }}>{p.name}</span>
                  </div>
                  <span style={{ fontSize: '12px', fontWeight: 700, color: 'var(--text)' }}>{p.total_sold} قطعة</span>
                </div>
              ))}
            </div>
          </DashCard>
        )}
      </div>

      {s.orders_to_prepare?.length > 0 && (
        <DashCard title="أوردرات تحتاج تجهيز" icon={<PackageCheck size={16} />}>
          {s.orders_to_prepare.map(o => (
            <div key={o.id} style={{
              display: 'flex', justifyContent: 'space-between', alignItems: 'center',
              padding: '10px 12px', borderRadius: '10px', marginBottom: '4px', background: 'var(--bg)',
            }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                <span style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: '12px', color: '#404040', background: '#f1f1f1', border: '1px solid #d6d6d6', padding: '2px 8px', borderRadius: '6px' }}>{o.order_number}</span>
                <span style={{ fontSize: '13px' }}>{o.customer_name}</span>
                <StatusBadge status={o.current_status} />
              </div>
              <span style={{ fontSize: '11px', color: 'var(--text-muted)' }}>{new Date(o.created_at).toLocaleDateString('ar-EG')}</span>
            </div>
          ))}
        </DashCard>
      )}

      {s.warehouse_tasks && (
        <DashCard title="مهام المستودع" icon={<ListChecks size={16} />}>
          <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(150px, 1fr))', gap: '12px' }}>
            {s.warehouse_tasks.map((t, i) => (
              <MiniStat key={i} label={t.status} value={t.count} color="#d97706" icon={<CheckSquare size={16} />} />
            ))}
          </div>
        </DashCard>
      )}
    </>
  );
};

export default WarehouseManagerDashboard;
