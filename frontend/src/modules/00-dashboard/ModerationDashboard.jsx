import React from 'react';
import {
  TrendingUp, PieChart as PieChartIcon, Calendar, ShoppingCart, FileText
} from 'lucide-react';
import {
  XAxis, YAxis, CartesianGrid, Tooltip, ResponsiveContainer,
  PieChart, Pie, Cell, AreaChart, Area
} from 'recharts';
import StatCard from '../../components/StatCard';
import {
  DashCard, CustomTooltip, PieTooltip, COLORS, formatCurrency, orderDisplayAmount, StatusBadge
} from './DashboardShared';

const ModerationDashboard = ({ data }) => {
  const s = data.sections;

  return (
    <>
      <div className="card" style={{ padding: '28px' }}>
        <h1 style={{ margin: 0, fontSize: '26px', fontWeight: 900, color: 'var(--text)' }}>لوحة المودريشن</h1>
        <p style={{ margin: '8px 0 0', fontSize: '13px', color: 'var(--text-muted)' }}>
          <span style={{ background: '#f1f1f1', border: '1px solid #d6d6d6', color: '#404040', padding: '2px 10px', borderRadius: '20px', fontSize: '11px', fontWeight: 700 }}>فريق المودريشن</span>
          إدخال وإدارة الطلبات الجديدة
        </p>
      </div>

      {s.new_orders_today && (
        <div className="card" style={{ padding: '24px' }}>
          <div className="kpi-grid">
            <StatCard label="طلبات اليوم" value={s.new_orders_today.count} color="#4338ca" bg="#eef2ff" icon={<Calendar size={18} />} />
            <StatCard label="طلبات جديدة" value={s.new_orders_today.new_count} color="#16a34a" bg="#ecfdf5" icon={<ShoppingCart size={18} />} />
          </div>
        </div>
      )}

      {s.my_created_orders?.length > 0 && (
        <DashCard title="طلباتي الأخيرة" icon={<FileText size={16} />}>
          {s.my_created_orders.map(o => (
            <div key={o.id} style={{
              display: 'flex', justifyContent: 'space-between', alignItems: 'center',
              padding: '10px 12px', borderRadius: '10px', marginBottom: '4px', background: 'var(--bg)',
            }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                <span style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: '12px', color: '#404040', background: '#f1f1f1', border: '1px solid #d6d6d6', padding: '2px 8px', borderRadius: '6px' }}>{o.order_number}</span>
                <span style={{ fontSize: '13px' }}>{o.customer_name}</span>
                <StatusBadge status={o.current_status} />
              </div>
              <span style={{ fontSize: '12px', fontWeight: 700, color: 'var(--text)' }}>{formatCurrency(orderDisplayAmount(o))}</span>
            </div>
          ))}
        </DashCard>
      )}

      {(s.orders_trend || s.orders_chart) && (
        <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '20px' }}>
          {s.orders_trend && (
            <DashCard title="اتجاه الطلبات" icon={<TrendingUp size={16} />}>
              <ResponsiveContainer width="100%" height={260}>
                <AreaChart data={s.orders_trend}>
                  <defs>
                    <linearGradient id="modTotal" x1="0" y1="0" x2="0" y2="1">
                      <stop offset="5%" stopColor="#7c3aed" stopOpacity={0.3} />
                      <stop offset="95%" stopColor="#7c3aed" stopOpacity={0} />
                    </linearGradient>
                  </defs>
                  <CartesianGrid strokeDasharray="3 3" stroke="#f0f0f0" />
                  <XAxis dataKey="day_label" tick={{ fontSize: 11, fill: '#94a3b8' }} />
                  <YAxis tick={{ fontSize: 11, fill: '#94a3b8' }} />
                  <Tooltip content={<CustomTooltip />} />
                  <Area type="monotone" dataKey="total" name="إجمالي" stroke="#7c3aed" fill="url(#modTotal)" strokeWidth={2} />
                </AreaChart>
              </ResponsiveContainer>
            </DashCard>
          )}
          {s.orders_chart && (
            <DashCard title="الطلبات حسب الحالة" icon={<PieChartIcon size={16} />}>
              <ResponsiveContainer width="100%" height={260}>
                <PieChart>
                  <Pie data={s.orders_chart} cx="50%" cy="50%" innerRadius={60} outerRadius={90} paddingAngle={3} dataKey="count" nameKey="status">
                    {s.orders_chart.map((_, i) => <Cell key={i} fill={COLORS[i % COLORS.length]} />)}
                  </Pie>
                  <Tooltip content={<PieTooltip />} />
                </PieChart>
              </ResponsiveContainer>
            </DashCard>
          )}
        </div>
      )}
    </>
  );
};

export default ModerationDashboard;
