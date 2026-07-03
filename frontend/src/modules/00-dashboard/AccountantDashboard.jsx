import React from 'react';
import { Link } from 'react-router-dom';
import {
  TrendingUp, DollarSign, Calendar, TrendingDown, CreditCard, Award,
  Wallet, Truck, BarChart3, PieChart as PieChartIcon, Target, Activity,
  Clock, DollarSign as DollarIcon
} from 'lucide-react';
import {
  BarChart, Bar, XAxis, YAxis, CartesianGrid, Tooltip, Legend, ResponsiveContainer,
  PieChart, Pie, Cell
} from 'recharts';
import StatCard from '../../components/StatCard';
import {
  DashCard, MiniStat, CustomTooltip, PieTooltip, COLORS, formatCurrency
} from './DashboardShared';

const AccountantDashboard = ({ data }) => {
  const s = data.sections;

  // Debug: Check expenses_by_category data
  React.useEffect(() => {
    if (s.expenses_by_category) {
      console.log('Expenses by category:', s.expenses_by_category);
      console.log('Length:', s.expenses_by_category.length);
      console.log('First item:', s.expenses_by_category[0]);
    } else {
      console.log('No expenses_by_category data');
    }
  }, [s.expenses_by_category]);

  return (
    <>
      <div className="card" style={{ padding: '28px' }}>
        <h1 style={{ margin: 0, fontSize: '26px', fontWeight: 900, color: 'var(--text)' }}>لوحة المحاسبة</h1>
        <p style={{ margin: '8px 0 0', fontSize: '13px', color: 'var(--text-muted)' }}>
          <span style={{ background: '#f1f1f1', border: '1px solid #d6d6d6', color: '#404040', padding: '2px 10px', borderRadius: '20px', fontSize: '11px', fontWeight: 700 }}>محاسب</span>
          المتابعة المالية والمحاسبية
        </p>
      </div>

      {s.financial_summary && (
        <div className="card" style={{ padding: '24px' }}>
          <div style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))',
            gap: '14px',
          }}>
            <StatCard label="إجمالي الإيرادات" value={formatCurrency(s.financial_summary.total_revenue)} color="#16a34a" bg="#ecfdf5" icon={<TrendingUp size={18} />} />
            <StatCard label="إيرادات اليوم" value={formatCurrency(s.financial_summary.revenue_today)} color="#059669" bg="#ecfdf5" icon={<DollarSign size={18} />} />
            <StatCard label="إيرادات الشهر" value={formatCurrency(s.financial_summary.revenue_this_month)} color="#10b981" bg="#ecfdf5" icon={<Calendar size={18} />} />
            <StatCard label="إجمالي المصروفات" value={formatCurrency(s.financial_summary.total_expenses)} color="#dc2626" bg="#fef2f2" icon={<TrendingDown size={18} />} />
            <StatCard label="مصروفات اليوم" value={formatCurrency(s.financial_summary.expenses_today)} color="#ef4444" bg="#fef2f2" icon={<CreditCard size={18} />} />
            <StatCard label="صافي الربح" value={formatCurrency(s.financial_summary.net_profit)} color={s.financial_summary.net_profit >= 0 ? '#16a34a' : '#dc2626'} bg={s.financial_summary.net_profit >= 0 ? '#ecfdf5' : '#fef2f2'} icon={<Award size={18} />} />
            <StatCard label="مستحقات التحصيل" value={formatCurrency(s.financial_summary.pending_collections)} color="#0ea5e9" bg="#e0f2fe" icon={<Wallet size={18} />} />
            <StatCard label="تكلفة الشحن" value={formatCurrency(s.financial_summary.total_shipping_cost)} color="#7c3aed" bg="#f3e8ff" icon={<Truck size={18} />} />
          </div>
        </div>
      )}

      <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '20px' }}>
        {s.revenue_expense_chart && s.revenue_expense_chart.length > 0 && (
          <DashCard title="الإيرادات والمصروفات" icon={<BarChart3 size={16} />}>
            <ResponsiveContainer width="100%" height={280}>
              <BarChart 
                data={s.revenue_expense_chart}
                margin={{ top: 10, right: 5, left: 10, bottom: 5 }}
              >
                <CartesianGrid strokeDasharray="3 3" stroke="#f0f0f0" vertical={false} />
                <XAxis 
                  dataKey="month" 
                  tick={{ fontSize: 11, fill: '#94a3b8' }}
                  axisLine={{ stroke: '#e2e8f0' }}
                  tickLine={false}
                />
                <YAxis 
                  tick={{ fontSize: 11, fill: '#94a3b8' }}
                  axisLine={false}
                  tickLine={false}
                  width={60}
                  tickFormatter={(value) => {
                    const absValue = Math.abs(value);
                    if (absValue >= 1000000) {
                      return `${(value / 1000000).toFixed(1)}م`;
                    }
                    if (absValue >= 1000) {
                      return `${(value / 1000).toFixed(0)}k`;
                    }
                    return value;
                  }}
                />
                <Tooltip content={<CustomTooltip />} cursor={{ fill: 'rgba(0,0,0,0.05)' }} />
                <Legend 
                  wrapperStyle={{ fontSize: '12px', paddingTop: '10px' }}
                  iconType="circle"
                  iconSize={8}
                />
                <Bar 
                  dataKey="revenue" 
                  name="إيرادات" 
                  fill="#16a34a" 
                  radius={[6, 6, 0, 0]}
                  maxBarSize={50}
                />
                <Bar 
                  dataKey="expenses" 
                  name="مصروفات" 
                  fill="#dc2626" 
                  radius={[6, 6, 0, 0]}
                  maxBarSize={50}
                />
                <Bar 
                  dataKey="profit" 
                  name="صافي" 
                  fill="#4338ca" 
                  radius={[6, 6, 0, 0]}
                  maxBarSize={50}
                />
              </BarChart>
            </ResponsiveContainer>
          </DashCard>
        )}

        {s.expenses_by_category && Array.isArray(s.expenses_by_category) && s.expenses_by_category.length > 0 ? (
          <DashCard title="المصروفات حسب الفئة" icon={<PieChartIcon size={16} />}>
            <div style={{ display: 'flex', alignItems: 'center', gap: '20px', height: '280px', direction: 'rtl' }}>
              <div style={{ width: '50%', height: '100%' }}>
                <ResponsiveContainer width="100%" height="100%">
                  <PieChart>
                    <Pie 
                      data={s.expenses_by_category} 
                      cx="50%" 
                      cy="50%" 
                      innerRadius={60} 
                      outerRadius={90} 
                      paddingAngle={3} 
                      dataKey="total" 
                      nameKey="category"
                      label={false}
                    >
                      {s.expenses_by_category.map((_, i) => (
                        <Cell key={i} fill={COLORS[i % COLORS.length]} />
                      ))}
                    </Pie>
                    <Tooltip content={<PieTooltip />} />
                  </PieChart>
                </ResponsiveContainer>
              </div>
              <div style={{ 
                width: '50%', 
                maxHeight: '260px', 
                overflowY: 'auto', 
                paddingLeft: '8px', 
                display: 'flex', 
                flexDirection: 'column', 
                gap: '12px',
                scrollbarWidth: 'thin'
              }}>
                {s.expenses_by_category.map((item, i) => {
                  const totalSum = s.expenses_by_category.reduce((a, b) => a + b.total, 0);
                  const pct = totalSum > 0 ? ((item.total / totalSum) * 100).toFixed(0) : 0;
                  return (
                    <div key={i} style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', fontSize: '13px' }}>
                      <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                        <div style={{ width: '10px', height: '10px', borderRadius: '50%', backgroundColor: COLORS[i % COLORS.length], flexShrink: 0 }} />
                        <span style={{ fontWeight: 600, color: 'var(--text)' }}>{item.category}</span>
                      </div>
                      <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                        <span style={{ color: 'var(--text-muted)', fontSize: '11px', fontWeight: 700 }}>({pct}%)</span>
                        <span style={{ fontWeight: 700, color: 'var(--text)', fontFamily: 'monospace' }}>{formatCurrency(item.total)}</span>
                      </div>
                    </div>
                  );
                })}
              </div>
            </div>
          </DashCard>
        ) : (
          <DashCard title="المصروفات حسب الفئة" icon={<PieChartIcon size={16} />}>
            <div style={{ textAlign: 'center', padding: '60px 20px', color: '#94a3b8' }}>
              <PieChartIcon size={48} style={{ opacity: 0.3, margin: '0 auto 16px' }} />
              <div style={{ fontSize: '14px' }}>لا توجد مصروفات في هذه الفترة</div>
            </div>
          </DashCard>
        )}
      </div>

      {s.collections_pending?.length > 0 && (
        <DashCard title="مستحقات التحصيل" icon={<Wallet size={16} />}
          action={<Link to="/accounting" style={{ fontSize: '12px', color: 'var(--text)', textDecoration: 'none', fontWeight: 600 }}>المحاسبة</Link>}
        >
          {s.collections_pending.map(o => (
            <div key={o.id} style={{
              display: 'flex', justifyContent: 'space-between', alignItems: 'center',
              padding: '10px 12px', borderRadius: '10px', marginBottom: '4px', background: 'var(--bg)',
            }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                <span style={{ fontFamily: 'monospace', fontWeight: 700, fontSize: '12px', color: '#404040', background: '#f1f1f1', border: '1px solid #d6d6d6', padding: '2px 8px', borderRadius: '6px' }}>{o.order_number}</span>
                <span style={{ fontSize: '13px' }}>{o.customer_name}</span>
              </div>
              <span style={{ fontSize: '13px', fontWeight: 700, color: 'var(--text)' }}>{formatCurrency(o.remaining_amount)}</span>
            </div>
          ))}
        </DashCard>
      )}

      {s.campaigns_stats && (
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(4, 1fr)', gap: '16px' }}>
          <MiniStat label="إجمالي الحملات" value={s.campaigns_stats.total_campaigns} color="#7c3aed" icon={<Target size={16} />} />
          <MiniStat label="حملات نشطة" value={s.campaigns_stats.active_campaigns} color="#16a34a" icon={<Activity size={16} />} />
          <MiniStat label="إجمالي الإنفاق" value={formatCurrency(s.campaigns_stats.total_ad_spend)} color="#dc2626" icon={<DollarIcon size={16} />} />
          <MiniStat label="إنفاق اليوم" value={formatCurrency(s.campaigns_stats.ad_spend_today)} color="#ea580c" icon={<Clock size={16} />} />
        </div>
      )}
    </>
  );
};

export default AccountantDashboard;
