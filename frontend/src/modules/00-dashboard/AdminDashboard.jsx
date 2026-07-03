import React from 'react';
import { Link } from 'react-router-dom';
import { motion } from 'framer-motion';
import {
  ShoppingCart, Package, Users, Store, Ship, RotateCcw, DollarSign,
  AlertTriangle, TrendingUp, TrendingDown, Activity, BarChart3, MapPin,
  Clock, Wallet, AlertOctagon, PieChart as PieChartIcon, Truck, Link2,
  ChevronLeft, ArrowUpRight, ArrowDownRight, Globe, Sparkles, FileText
} from 'lucide-react';
import {
  BarChart, Bar, XAxis, YAxis, CartesianGrid, Tooltip, Legend, ResponsiveContainer,
  PieChart, Pie, Cell, AreaChart, Area
} from 'recharts';
import {
  DashCard, CustomTooltip, PieTooltip, COLORS, formatCurrency, STATUS_LABELS, STATUS_COLORS, WelcomeBanner, StatusBadge, StyledIcon
} from './DashboardShared';

const AdminDashboard = ({ data }) => {
  // Defensive check for sections data
  const s = data?.sections || {};

  // Real data only — no dummy fallbacks
  const ordersChartData = s.orders_chart || [];
  const trendData = s.orders_trend || [];
  const performanceData = s.team_performance || [];
  const govsData = s.orders_by_governorate || [];
  const productsData = s.top_products || [];

  // Calculate trends from real orders_trend data (compare last 7 days vs previous 7 days)
  const calcTrend = (field) => {
    const trend = s.orders_trend || [];
    if (trend.length < 2) return null;
    const recent = trend.slice(-3).reduce((sum, d) => sum + (d[field] || 0), 0);
    const older = trend.slice(0, 3).reduce((sum, d) => sum + (d[field] || 0), 0);
    if (older === 0) return recent > 0 ? { pct: '+100%', up: true } : null;
    const pct = Math.round(((recent - older) / older) * 100);
    return { pct: (pct >= 0 ? '+' : '') + pct + '%', up: pct >= 0 };
  };

  const revenueTrend = calcTrend('delivered');
  const ordersTodayTrend = calcTrend('total');
  const totalOrdersTrend = calcTrend('confirmed');

  const criticalAlerts = (
    <div className="admin-alert-grid">
      <AlertCard 
        label="تأخر تجهيز" 
        value={s.pending_orders?.late_preparation || 0} 
        color="#f43f5e" 
        icon={<AlertTriangle />} 
      />
      <AlertCard 
        label="طلبات جديدة" 
        value={s.overview?.orders_today || 0} 
        color="#8b5cf6" 
        icon={<Sparkles />} 
      />
      <AlertCard 
        label="بانتظار التحصيل" 
        value={s.pending_orders?.awaiting_collection || 0} 
        color="#0ea5e9" 
        icon={<Wallet />} 
      />
      <AlertCard 
        label="مخزون منخفض" 
        value={s.overview?.low_stock_count || 0} 
        color="#f59e0b" 
        icon={<AlertOctagon />} 
      />
      <AlertCard 
        label="مرتجعات اليوم" 
        value={s.overview?.returns_today || 0} 
        color="#dc2626" 
        icon={<RotateCcw />} 
      />
      <AlertCard 
        label="استبدالات اليوم" 
        value={s.overview?.exchanges_today || 0} 
        color="#7c3aed" 
        icon={<Package />} 
      />
      <AlertCard 
        label="ملغي قبل الشحن" 
        value={s.overview?.cancelled_before_shipping || 0} 
        color="#ef4444" 
        icon={<AlertTriangle />} 
      />
    </div>
  );

  return (
    <motion.div 
      initial={{ opacity: 0, y: 20 }} 
      animate={{ opacity: 1, y: 0 }} 
      transition={{ duration: 0.6 }}
      style={{ paddingBottom: '60px' }}
    >
      <WelcomeBanner
        title="مرحباً بك في لوحة تحكم ماجيك"
        subtitle={`${new Date().toLocaleDateString('ar-EG', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })} · نظرة شاملة على أداء المتجر`}
      />

      {/* Main Stats Grid */}
      <div className="admin-alert-grid admin-summary-grid">
        <StatCardMagic 
          label="إجمالي المبيعات" 
          value={formatCurrency(s.overview?.total_revenue ?? 0)} 
          icon={<DollarSign size={24} />} 
          color="#6366f1" 
          trend={revenueTrend?.pct || null}
          trendUp={revenueTrend?.up ?? true}
        />
        <StatCardMagic 
          label="طلبات اليوم" 
          value={s.overview?.orders_today ?? 0} 
          icon={<ShoppingCart size={24} />} 
          color="#8b5cf6" 
          trend={ordersTodayTrend?.pct || null}
          trendUp={ordersTodayTrend?.up ?? true}
        />
        <StatCardMagic 
          label="إجمالي الطلبات" 
          value={s.overview?.total_orders ?? 0} 
          icon={<Activity size={24} />} 
          color="#10b981" 
          trend={totalOrdersTrend?.pct || null}
          trendUp={totalOrdersTrend?.up ?? true}
        />
        <StatCardMagic 
          label="المرتجعات" 
          value={s.overview?.total_returns ?? 0} 
          icon={<RotateCcw size={24} />} 
          color="#f43f5e" 
          trend={null}
          trendUp={false}
        />
      </div>

      {/* Critical Alerts Row */}
      {criticalAlerts}

      <div style={{ display: 'grid', gridTemplateColumns: '2fr 1fr', gap: '32px', marginBottom: '40px' }}>
        {/* Analytics Section */}
        <div className="card" style={{ padding: '32px' }}>
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '24px' }}>
            <h3 style={{ fontSize: '18px', fontWeight: 900 }}>توزيع حالات الطلبات</h3>
            <div style={{ display: 'flex', gap: '8px' }}>
               <div style={{ padding: '6px 12px', borderRadius: '10px', background: '#f1f5f9', fontSize: '12px', fontWeight: 700 }}>إحصائية شاملة</div>
            </div>
          </div>
          
          <div style={{ height: '350px' }}>
            {ordersChartData.length > 0 ? (() => {
              const pieData = ordersChartData.map((item) => ({
                name: STATUS_LABELS[item.status] || item.status,
                value: item.count,
                status: item.status,
                color: STATUS_COLORS[item.status] || '#64748b'
              }));
              const totalOrdersCount = ordersChartData.reduce((sum, item) => sum + (item.count || 0), 0);
              const sortedPieData = [...pieData].sort((a, b) => b.value - a.value);

              return (
                <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-around', gap: '32px', flexWrap: 'wrap', height: '100%' }}>
                  <div style={{ width: '250px', height: '250px', position: 'relative', display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
                    <ResponsiveContainer width="100%" height="100%">
                      <PieChart>
                        <Pie
                          data={pieData}
                          cx="50%"
                          cy="50%"
                          innerRadius={75}
                          outerRadius={105}
                          paddingAngle={3}
                          dataKey="value"
                        >
                          {pieData.map((entry, index) => (
                            <Cell key={`cell-${index}`} fill={entry.color} />
                          ))}
                        </Pie>
                      </PieChart>
                    </ResponsiveContainer>
                    <div style={{ position: 'absolute', display: 'flex', flexDirection: 'column', alignItems: 'center', justifyContent: 'center' }}>
                      <div style={{ fontSize: '32px', fontWeight: 950, color: '#0f172a', lineHeight: 1 }}>{totalOrdersCount}</div>
                      <div style={{ fontSize: '13px', fontWeight: 700, color: '#64748b', marginTop: '6px' }}>طلب</div>
                    </div>
                  </div>
                  <div style={{ flex: 1, minWidth: '240px', maxHeight: '310px', overflowY: 'auto', paddingLeft: '8px', direction: 'rtl' }}>
                    <div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
                      {sortedPieData.map((item, idx) => {
                        const pct = totalOrdersCount > 0 ? Math.round((item.value / totalOrdersCount) * 100) : 0;
                        return (
                          <div 
                            key={idx} 
                            style={{ 
                              display: 'flex', 
                              alignItems: 'center', 
                              justifyContent: 'space-between',
                              padding: '8px 12px',
                              borderRadius: '12px',
                              background: '#f8fafc',
                              border: '1px solid #f1f5f9'
                            }}
                          >
                            <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                              <div style={{ width: '10px', height: '10px', borderRadius: '50%', backgroundColor: item.color }} />
                              <span style={{ fontSize: '13px', fontWeight: 800, color: '#334155' }}>{item.name}</span>
                            </div>
                            <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                              <span style={{ fontSize: '13px', fontWeight: 900, color: '#0f172a' }}>{item.value}</span>
                              <span style={{ fontSize: '11px', fontWeight: 700, color: '#64748b', background: '#e2e8f0', padding: '2px 6px', borderRadius: '6px' }}>{pct}%</span>
                            </div>
                          </div>
                        );
                      })}
                    </div>
                  </div>
                </div>
              );
            })() : (
              <div style={{ height: '100%', display: 'flex', alignItems: 'center', justifyContent: 'center', color: 'var(--text-muted)', fontSize: '13px' }}>
                لا توجد بيانات حالات بعد
              </div>
            )}
          </div>
        </div>

        {/* Quick Access List */}
        <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
          <QuickAction 
            to="/orders" 
            label="إدارة الطلبات" 
            icon={<ShoppingCart />} 
            color="#6366f1" 
            desc="متابعة حالات الطلب والشحن"
          />
          <QuickAction 
            to="/catalog" 
            label="المنتجات" 
            icon={<Package />} 
            color="#ec4899" 
            desc="إضافة وتعديل المخزون"
          />
          <QuickAction 
            to="/shipping" 
            label="عمليات الشحن" 
            icon={<Truck />} 
            color="#10b981" 
            desc="تجهيز بوالص الشحن والتسليم"
          />
        </div>
      </div>

      <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '32px' }}>
        <DashCard title="أفضل المحافظات" icon={<Globe size={20} />}>
          <div style={{ height: '300px' }}>
            {govsData.length > 0 ? (
             <ResponsiveContainer width="100%" height="100%">
                <BarChart data={govsData}>
                  <CartesianGrid strokeDasharray="3 3" vertical={false} stroke="#f1f5f9" />
                  <XAxis dataKey="governorate" axisLine={false} tickLine={false} tick={{ fontSize: 11, fontWeight: 700 }} />
                  <YAxis hide />
                  <Tooltip content={<CustomTooltip />} />
                  <Bar dataKey="count" fill="#6366f1" radius={[4, 4, 0, 0]} barSize={30} />
                </BarChart>
             </ResponsiveContainer>
            ) : (
              <div style={{ height: '100%', display: 'flex', alignItems: 'center', justifyContent: 'center', color: 'var(--text-muted)', fontSize: '13px' }}>
                لا توجد بيانات محافظات بعد
              </div>
            )}
          </div>
        </DashCard>

        <DashCard title="المنتجات الأكثر طلباً" icon={<Package size={20} />}>
          <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
            {productsData.length > 0 ? productsData.slice(0, 5).map((p, i) => (
              <div key={i} style={{ display: 'flex', alignItems: 'center', gap: '16px' }}>
                <div style={{ width: '44px', height: '44px', borderRadius: '12px', background: '#f8fafc', display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
                  <Package size={22} color="#6366f1" />
                </div>
                <div style={{ flex: 1 }}>
                   <div style={{ fontSize: '14px', fontWeight: 800, color: '#1e293b' }}>{p.name}</div>
                   <div style={{ width: '100%', height: '6px', background: '#f1f5f9', borderRadius: '3px', marginTop: '8px' }}>
                      <div style={{ width: `${Math.min((p.total_sold || p.sales || 0) / (productsData[0]?.total_sold || productsData[0]?.sales || 1) * 100, 100)}%`, height: '100%', background: 'linear-gradient(90deg, #6366f1, #8b5cf6)', borderRadius: '3px' }} />
                   </div>
                </div>
                <div style={{ fontSize: '14px', fontWeight: 950, color: '#0f172a' }}>{p.total_sold || p.sales || 0}</div>
              </div>
            )) : (
              <div style={{ padding: '40px 0', textAlign: 'center', color: 'var(--text-muted)', fontSize: '13px' }}>
                لا توجد بيانات مبيعات بعد
              </div>
            )}
          </div>
        </DashCard>
      </div>
    </motion.div>
  );
};

const StatCardMagic = ({ label, value, icon, color, trend, trendUp }) => (
  <div className="card admin-compact-stat">
    <div style={{ width: '48px', height: '48px', borderRadius: '14px', background: `${color}10`, color: color, display: 'flex', alignItems: 'center', justifyContent: 'center', flexShrink: 0 }}>
      {React.cloneElement(icon, { size: 22 })}
    </div>
    <div style={{ minWidth: 0 }}>
      <div style={{ fontSize: '11px', fontWeight: 800, color: '#94a3b8', textTransform: 'uppercase' }}>{label}</div>
      <div style={{ fontSize: '20px', fontWeight: 950, color: '#1e293b', marginTop: '6px', lineHeight: 1.15, wordBreak: 'break-word' }}>{value}</div>
    </div>
    {trend && (
      <div style={{ marginRight: 'auto', alignSelf: 'flex-start', fontSize: '12px', fontWeight: 800, color: trendUp ? '#10b981' : '#f43f5e', background: trendUp ? '#ecfdf5' : '#fff1f2', padding: '6px 10px', borderRadius: '10px', display: 'flex', alignItems: 'center', gap: '4px', whiteSpace: 'nowrap' }}>
        {trendUp ? <ArrowUpRight size={14} /> : <ArrowDownRight size={14} />} {trend}
      </div>
    )}
  </div>
);

const AlertCard = ({ label, value, color, icon }) => (
  <div className="card" style={{ padding: '20px', display: 'flex', alignItems: 'center', gap: '16px' }}>
    <div style={{ width: '48px', height: '48px', borderRadius: '14px', background: `${color}10`, color: color, display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
      {React.cloneElement(icon, { size: 22 })}
    </div>
    <div>
      <div style={{ fontSize: '11px', fontWeight: 800, color: '#94a3b8', textTransform: 'uppercase' }}>{label}</div>
      <div style={{ fontSize: '20px', fontWeight: 950, color: '#1e293b' }}>{value}</div>
    </div>
  </div>
);

const QuickAction = ({ to, label, icon, color, desc }) => (
  <Link to={to} style={{ textDecoration: 'none' }}>
    <motion.div whileHover={{ x: -6, backgroundColor: '#f8fafc' }} className="card" style={{ padding: '20px', display: 'flex', alignItems: 'center', gap: '16px', background: '#fff' }}>
      <div style={{ width: '52px', height: '52px', borderRadius: '16px', background: `${color}10`, color: color, display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
        {React.cloneElement(icon, { size: 24 })}
      </div>
      <div>
        <div style={{ fontSize: '15px', fontWeight: 800, color: '#0f172a' }}>{label}</div>
        <div style={{ fontSize: '12px', color: '#64748b', fontWeight: 600 }}>{desc}</div>
      </div>
      <ChevronLeft size={16} style={{ marginRight: 'auto', opacity: 0.3 }} />
    </motion.div>
  </Link>
);

export default AdminDashboard;
