import React from 'react';
import { Link } from 'react-router-dom';
import {
  PackageCheck, Truck, CheckCircle, PackageX, PieChart as PieChartIcon,
  Users, Building2, TruckIcon
} from 'lucide-react';
import {
  BarChart, Bar, XAxis, YAxis, CartesianGrid, Tooltip, Legend, ResponsiveContainer,
  PieChart, Pie, Cell
} from 'recharts';
import StatCard from '../../components/StatCard';
import {
  DashCard, MiniStat, CustomTooltip, PieTooltip, COLORS, formatCurrency, orderDisplayAmount
} from './DashboardShared';

const ShippingTeamDashboard = ({ data }) => {
  const s = data.sections;

  return (
    <>
      <div className="card" style={{ padding: '28px' }}>
        <h1 style={{ margin: 0, fontSize: '26px', fontWeight: 900, color: 'var(--text)' }}>لوحة الشحن</h1>
        <p style={{ margin: '8px 0 0', fontSize: '13px', color: 'var(--text-muted)' }}>
          <span style={{ background: '#f1f1f1', border: '1px solid #d6d6d6', color: '#404040', padding: '2px 10px', borderRadius: '20px', fontSize: '11px', fontWeight: 700 }}>فريق الشحن</span>
          إدارة الشحنات والتوصيل
        </p>
      </div>

      {s.ready_for_shipping && s.shipments_today && (
        <div className="card" style={{ padding: '24px' }}>
          <div className="kpi-grid">
            <StatCard label="جاهز للشحن" value={s.ready_for_shipping.count} color="#0891b2" bg="#ecfeff" path="/shipping" icon={<PackageCheck size={18} />} />
            <StatCard label="شحنات اليوم" value={s.shipments_today.total} color="#4338ca" bg="#eef2ff" icon={<Truck size={18} />} />
            <StatCard label="تم التسليم اليوم" value={s.shipments_today.delivered} color="#16a34a" bg="#ecfdf5" icon={<CheckCircle size={18} />} />
            <StatCard label="خارج للتوصيل" value={s.shipments_today.out_for_delivery} color="#d97706" bg="#fffbeb" icon={<TruckIcon size={18} />} />
            <StatCard label="مرتجع اليوم" value={s.shipments_today.returned} color="#dc2626" bg="#fef2f2" icon={<PackageX size={18} />} />
          </div>
        </div>
      )}

      {s.ready_for_shipping?.recent?.length > 0 && (
        <DashCard title="طلبات جاهزة للشحن" icon={<PackageCheck size={16} />}
          action={<Link to="/shipping" className="btn btn-primary" style={{ fontSize: '12px', padding: '6px 14px' }}>إنشاء شحنة</Link>}
        >
          {s.ready_for_shipping.recent.map(o => (
            <div key={o.id} style={{
              display: 'flex', justifyContent: 'space-between', alignItems: 'center',
              padding: '10px 12px', borderRadius: '10px', marginBottom: '4px', background: 'var(--bg)',
            }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                <span style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: '12px', color: '#404040', background: '#f1f1f1', border: '1px solid #d6d6d6', padding: '2px 8px', borderRadius: '6px' }}>{o.order_number}</span>
                <div>
                  <div style={{ fontSize: '13px', fontWeight: 600 }}>{o.customer_name}</div>
                  <div style={{ fontSize: '11px', color: 'var(--text-muted)' }}>{o.governorate}</div>
                </div>
              </div>
              <span style={{ fontSize: '12px', fontWeight: 700, color: 'var(--text)' }}>{formatCurrency(orderDisplayAmount(o))}</span>
            </div>
          ))}
        </DashCard>
      )}

      <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '20px' }}>
        {s.shipments_by_status && (
          <DashCard title="الشحنات حسب الحالة" icon={<PieChartIcon size={16} />}>
            <ResponsiveContainer width="100%" height={260}>
              <PieChart>
                <Pie data={s.shipments_by_status} cx="50%" cy="50%" innerRadius={60} outerRadius={90} paddingAngle={3} dataKey="count" nameKey="status">
                  {s.shipments_by_status.map((_, i) => <Cell key={i} fill={COLORS[i % COLORS.length]} />)}
                </Pie>
                <Tooltip content={<PieTooltip />} />
              </PieChart>
            </ResponsiveContainer>
          </DashCard>
        )}
        {s.shipments_by_delegate && s.shipments_by_delegate.length > 0 && (
          <DashCard title="أداء المندوبين" icon={<Users size={16} />}>
            <ResponsiveContainer width="100%" height={260}>
              <BarChart data={s.shipments_by_delegate}>
                <CartesianGrid strokeDasharray="3 3" stroke="#f0f0f0" />
                <XAxis dataKey="name" tick={{ fontSize: 10, fill: '#94a3b8' }} angle={-30} textAnchor="end" height={60} />
                <YAxis tick={{ fontSize: 11, fill: '#94a3b8' }} />
                <Tooltip content={<CustomTooltip />} />
                <Legend wrapperStyle={{ fontSize: '12px' }} />
                <Bar dataKey="delivered" name="مسلم" fill="#16a34a" radius={[4, 4, 0, 0]} />
                <Bar dataKey="returned" name="مرتجع" fill="#dc2626" radius={[4, 4, 0, 0]} />
              </BarChart>
            </ResponsiveContainer>
          </DashCard>
        )}
      </div>

      {s.shipping_companies && s.shipping_companies.length > 0 && (
        <DashCard title="شركات الشحن" icon={<Building2 size={16} />}>
          <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(200px, 1fr))', gap: '12px' }}>
            {s.shipping_companies.map((c, i) => (
              <MiniStat key={i} label={c.name} value={c.total_shipments} color="#0891b2" icon={<Truck size={16} />} sub={formatCurrency(c.total_cost)} />
            ))}
          </div>
        </DashCard>
      )}
    </>
  );
};

export default ShippingTeamDashboard;
