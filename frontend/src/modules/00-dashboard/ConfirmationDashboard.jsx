import React from 'react';
import {
  Clock, CheckCircle, PieChart as PieChartIcon, Users
} from 'lucide-react';
import {
  BarChart, Bar, XAxis, YAxis, CartesianGrid, Tooltip, ResponsiveContainer,
  PieChart, Pie, Cell
} from 'recharts';
import StatCard from '../../components/StatCard';
import {
  DashCard, CustomTooltip, PieTooltip, COLORS, formatCurrency, orderDisplayAmount
} from './DashboardShared';

const ConfirmationDashboard = ({ data }) => {
  const s = data.sections;

  return (
    <>
      <div className="card" style={{ padding: '28px' }}>
        <h1 style={{ margin: 0, fontSize: '26px', fontWeight: 900, color: 'var(--text)' }}>لوحة الكونفيرميشن</h1>
        <p style={{ margin: '8px 0 0', fontSize: '13px', color: 'var(--text-muted)' }}>
          <span style={{ background: '#f1f1f1', border: '1px solid #d6d6d6', color: '#404040', padding: '2px 10px', borderRadius: '20px', fontSize: '11px', fontWeight: 700 }}>فريق الكونفيرميشن</span>
          تأكيد الطلبات مع العملاء
        </p>
      </div>

      {s.orders_to_confirm && (
        <div className="card" style={{ padding: '24px' }}>
          <div className="kpi-grid">
            <StatCard label="طلبات تحتاج تأكيد" value={s.orders_to_confirm.count} color="#dc2626" bg="#fef2f2" path="/orders" icon={<Clock size={18} />} />
            <StatCard label="أؤكدت اليوم" value={s.my_confirmed_today || 0} color="#16a34a" bg="#ecfdf5" icon={<CheckCircle size={18} />} />
          </div>
        </div>
      )}

      {s.orders_to_confirm?.recent?.length > 0 && (
        <DashCard title="طلبات تحتاج تأكيد" icon={<Clock size={16} />}>
          {s.orders_to_confirm.recent.map(o => (
            <div key={o.id} style={{
              display: 'flex', justifyContent: 'space-between', alignItems: 'center',
              padding: '10px 12px', borderRadius: '10px', marginBottom: '4px', background: 'var(--bg)',
            }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                <span style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: '12px', color: '#404040', background: '#f1f1f1', border: '1px solid #d6d6d6', padding: '2px 8px', borderRadius: '6px' }}>{o.order_number}</span>
                <div>
                  <div style={{ fontSize: '13px', fontWeight: 600 }}>{o.customer_name}</div>
                  <div style={{ fontSize: '11px', color: 'var(--text-muted)' }}>{o.phone}</div>
                </div>
              </div>
              <div style={{ display: 'flex', gap: '12px', alignItems: 'center' }}>
                <span style={{ fontSize: '12px', fontWeight: 700, color: 'var(--text)' }}>{formatCurrency(orderDisplayAmount(o))}</span>
                <span style={{ fontSize: '11px', color: 'var(--text-muted)' }}>{new Date(o.created_at).toLocaleDateString('ar-EG')}</span>
              </div>
            </div>
          ))}
        </DashCard>
      )}

      {(s.orders_chart || (s.team_performance && s.team_performance.length > 0)) && (
        <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '20px' }}>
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
          {s.team_performance && s.team_performance.length > 0 && (
            <DashCard title="أداء الفريق" icon={<Users size={16} />}>
              <ResponsiveContainer width="100%" height={260}>
                <BarChart data={s.team_performance} layout="vertical">
                  <CartesianGrid strokeDasharray="3 3" stroke="#f0f0f0" />
                  <XAxis type="number" tick={{ fontSize: 11, fill: '#94a3b8' }} />
                  <YAxis type="category" dataKey="name" width={100} tick={{ fontSize: 11, fill: '#94a3b8' }} />
                  <Tooltip content={<CustomTooltip />} />
                  <Bar dataKey="confirmed_count" name="مؤكد" fill="#16a34a" radius={[0, 6, 6, 0]} />
                </BarChart>
              </ResponsiveContainer>
            </DashCard>
          )}
        </div>
      )}
    </>
  );
};

export default ConfirmationDashboard;
