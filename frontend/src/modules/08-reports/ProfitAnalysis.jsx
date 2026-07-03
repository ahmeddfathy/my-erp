import { useState, useEffect, useCallback } from 'react';
import api from '../../config/api';
import { 
  TrendingUp, 
  DollarSign, 
  ShoppingCart, 
  Package, 
  PieChart,
  Download,
  Filter,
  TrendingDown
} from 'lucide-react';
import PageNavbar from '../../components/PageNavbar';
import StatCard from '../../components/StatCard';
import { useToast } from '../../components/ToastNotification';
import { 
  LineChart, 
  Line, 
  AreaChart, 
  Area, 
  BarChart, 
  Bar, 
  PieChart as RePieChart, 
  Pie, 
  Cell,
  XAxis, 
  YAxis, 
  CartesianGrid, 
  Tooltip, 
  Legend, 
  ResponsiveContainer 
} from 'recharts';

const ProfitAnalysis = () => {
  const toast = useToast();
  const [profitData, setProfitData] = useState(null);
  const [trends, setTrends] = useState([]);
  const [topProducts, setTopProducts] = useState([]);
  const [loading, setLoading] = useState(true);
  
  // Filter states
  const [dateRange, setDateRange] = useState('this_month');
  const [customStartDate, setCustomStartDate] = useState('');
  const [customEndDate, setCustomEndDate] = useState('');
  const [analysisType, setAnalysisType] = useState('store');

  const COLORS = ['#3B82F6', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6', '#EC4899'];

  const fetchProfitData = useCallback(async () => {
    setLoading(true);
    try {
      let startDate, endDate;
      const today = new Date();
      
      switch (dateRange) {
        case 'today':
          startDate = today.toISOString().split('T')[0];
          endDate = today.toISOString().split('T')[0];
          break;
        case 'this_week':
          const startOfWeek = new Date(today);
          startOfWeek.setDate(today.getDate() - today.getDay());
          startDate = startOfWeek.toISOString().split('T')[0];
          endDate = today.toISOString().split('T')[0];
          break;
        case 'this_month':
          const startOfMonth = new Date(today.getFullYear(), today.getMonth(), 1);
          startDate = startOfMonth.toISOString().split('T')[0];
          endDate = today.toISOString().split('T')[0];
          break;
        case 'last_month':
          const startOfLastMonth = new Date(today.getFullYear(), today.getMonth() - 1, 1);
          const endOfLastMonth = new Date(today.getFullYear(), today.getMonth(), 0);
          startDate = startOfLastMonth.toISOString().split('T')[0];
          endDate = endOfLastMonth.toISOString().split('T')[0];
          break;
        case 'custom':
          startDate = customStartDate;
          endDate = customEndDate;
          break;
        default:
          startDate = today.toISOString().split('T')[0];
          endDate = today.toISOString().split('T')[0];
      }

      const params = new URLSearchParams({
        start_date: startDate,
        end_date: endDate,
        analysis_type: analysisType
      });

      const response = await api.get(`/profit-analysis/summary?${params}`);
      setProfitData(response.data);
      setTrends(response.data.trends || []);
      setTopProducts(response.data.top_products || []);
      
    } catch (err) {
      toast.error('فشل تحميل بيانات الأرباح');
    } finally {
      setLoading(false);
    }
  }, [dateRange, customStartDate, customEndDate, analysisType]);

  useEffect(() => {
    fetchProfitData();
  }, [fetchProfitData]);

  const formatCurrency = (amount) => {
    return new Intl.NumberFormat('ar-EG', {
      style: 'decimal',
      minimumFractionDigits: 0,
      maximumFractionDigits: 0
    }).format(amount) + ' جنيه';
  };

  const formatPercentage = (value) => {
    return `${value.toFixed(1)}%`;
  };

  const exportReport = async () => {
    try {
      let startDate, endDate;
      const today = new Date();
      
      if (dateRange === 'custom') {
        startDate = customStartDate;
        endDate = customEndDate;
      } else {
        switch (dateRange) {
          case 'this_month':
            const startOfMonth = new Date(today.getFullYear(), today.getMonth(), 1);
            startDate = startOfMonth.toISOString().split('T')[0];
            endDate = today.toISOString().split('T')[0];
            break;
          default:
            startDate = today.toISOString().split('T')[0];
            endDate = today.toISOString().split('T')[0];
        }
      }

      const params = new URLSearchParams({
        start_date: startDate,
        end_date: endDate,
        analysis_type: analysisType,
        export: 'excel'
      });

      const response = await api.get(`/profit-analysis/export?${params}`, {
        responseType: 'blob'
      });

      const url = window.URL.createObjectURL(new Blob([response.data]));
      const link = document.createElement('a');
      link.href = url;
      link.setAttribute('download', `profit-analysis-${startDate}-to-${endDate}.xlsx`);
      document.body.appendChild(link);
      link.click();
      link.remove();
      window.URL.revokeObjectURL(url);
      
      toast.success('تم تصدير التقرير بنجاح');
    } catch (err) {
      toast.error('فشل تصدير التقرير');
    }
  };

  const MetricCard = ({ title, value, change, icon, color = '#4338ca' }) => (
    <div className="card" style={{ padding: '20px' }}>
      <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '16px' }}>
        <div style={{ 
          padding: '10px', 
          backgroundColor: `${color}15`, 
          borderRadius: '12px',
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center'
        }}>
          {icon}
        </div>
        {change !== undefined && (
          <div style={{ 
            display: 'flex', 
            alignItems: 'center', 
            gap: '4px', 
            fontSize: '13px',
            fontWeight: 700,
            color: change >= 0 ? '#16a34a' : '#dc2626'
          }}>
            {change >= 0 ? <TrendingUp size={16} /> : <TrendingDown size={16} />}
            {formatPercentage(Math.abs(change))}
          </div>
        )}
      </div>
      <h3 style={{ 
        fontSize: '13px', 
        fontWeight: 600, 
        color: 'var(--text-muted)', 
        marginBottom: '6px' 
      }}>
        {title}
      </h3>
      <p style={{ 
        fontSize: '24px', 
        fontWeight: 900, 
        color: 'var(--text)',
        margin: 0
      }}>
        {value}
      </p>
    </div>
  );

  if (loading) {
    return (
      <div>
        <PageNavbar 
          title="تحليل الأرباح" 
          subtitle="تحليل شامل للأرباح والخسائر"
          breadcrumbs={['التقارير', 'تحليل الأرباح']}
        />
        <div className="card skeleton" style={{ height: '400px', margin: '20px' }} />
      </div>
    );
  }

  return (
    <div>
      <PageNavbar 
        title="تحليل الأرباح" 
        subtitle="تحليل شامل للأرباح والخسائر"
        breadcrumbs={['التقارير', 'تحليل الأرباح']}
      />

      {/* Filters */}
      <div className="card" style={{ padding: '20px', marginBottom: '20px' }}>
        <div style={{ display: 'flex', flexWrap: 'wrap', gap: '12px', alignItems: 'flex-end' }}>
          <div style={{ flex: 1, minWidth: '200px' }}>
            <label style={{ display: 'block', marginBottom: '6px', fontSize: '13px', fontWeight: 600 }}>
              نطاق التاريخ
            </label>
            <select
              value={dateRange}
              onChange={(e) => setDateRange(e.target.value)}
              className="input-field"
              style={{ margin: 0 }}
            >
              <option value="today">اليوم</option>
              <option value="this_week">هذا الأسبوع</option>
              <option value="this_month">هذا الشهر</option>
              <option value="last_month">الشهر الماضي</option>
              <option value="custom">نطاق مخصص</option>
            </select>
          </div>
          
          {dateRange === 'custom' && (
            <>
              <div style={{ minWidth: '150px' }}>
                <label style={{ display: 'block', marginBottom: '6px', fontSize: '13px', fontWeight: 600 }}>
                  من تاريخ
                </label>
                <input
                  type="date"
                  value={customStartDate}
                  onChange={(e) => setCustomStartDate(e.target.value)}
                  className="input-field"
                  style={{ margin: 0 }}
                />
              </div>
              <div style={{ minWidth: '150px' }}>
                <label style={{ display: 'block', marginBottom: '6px', fontSize: '13px', fontWeight: 600 }}>
                  إلى تاريخ
                </label>
                <input
                  type="date"
                  value={customEndDate}
                  onChange={(e) => setCustomEndDate(e.target.value)}
                  className="input-field"
                  style={{ margin: 0 }}
                />
              </div>
            </>
          )}
          
          <div style={{ minWidth: '150px' }}>
            <label style={{ display: 'block', marginBottom: '6px', fontSize: '13px', fontWeight: 600 }}>
              نوع التحليل
            </label>
            <select
              value={analysisType}
              onChange={(e) => setAnalysisType(e.target.value)}
              className="input-field"
              style={{ margin: 0 }}
            >
              <option value="store">حسب المتجر</option>
              <option value="product">حسب المنتج</option>
              <option value="order">حسب الطلب</option>
              <option value="period">حسب الفترة</option>
            </select>
          </div>
          
          <button
            onClick={fetchProfitData}
            className="btn btn-primary"
            style={{ display: 'flex', alignItems: 'center', gap: '8px' }}
          >
            <Filter size={16} />
            تطبيق الفلاتر
          </button>
          
          <button
            onClick={exportReport}
            className="btn btn-secondary"
            style={{ display: 'flex', alignItems: 'center', gap: '8px', background: 'linear-gradient(135deg, #16a34a, #15803d)', color: '#fff' }}
          >
            <Download size={16} />
            تصدير
          </button>
        </div>
      </div>

      {/* Key Metrics */}
      {profitData?.current_period && (
        <div className="stats-grid" style={{ marginBottom: '20px' }}>
          <MetricCard
            title="الإيرادات"
            value={formatCurrency(profitData.current_period.revenue)}
            change={profitData.growth?.revenue_growth}
            icon={<DollarSign size={22} style={{ color: '#3B82F6' }} />}
            color="#3B82F6"
          />
          <MetricCard
            title="صافي الربح"
            value={formatCurrency(profitData.current_period.net_profit)}
            change={profitData.growth?.profit_growth}
            icon={<TrendingUp size={22} style={{ color: '#10B981' }} />}
            color="#10B981"
          />
          <MetricCard
            title="هامش الربح"
            value={formatPercentage(profitData.current_period.profit_margin)}
            change={profitData.growth?.margin_growth}
            icon={<PieChart size={22} style={{ color: '#8B5CF6' }} />}
            color="#8B5CF6"
          />
          <MetricCard
            title="الطلبات"
            value={profitData.current_period.total_orders}
            icon={<ShoppingCart size={22} style={{ color: '#F59E0B' }} />}
            color="#F59E0B"
          />
        </div>
      )}

      {/* Charts */}
      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(500px, 1fr))', gap: '20px', marginBottom: '20px' }}>
        {/* Profit Trends */}
        <div className="card" style={{ padding: '20px' }}>
          <h3 style={{ margin: '0 0 20px', fontSize: '18px', fontWeight: 800 }}>اتجاهات الربح</h3>
          <ResponsiveContainer width="100%" height={300}>
            <LineChart data={trends}>
              <CartesianGrid strokeDasharray="3 3" stroke="#e2e8f0" />
              <XAxis dataKey="period" style={{ fontSize: '12px' }} />
              <YAxis style={{ fontSize: '12px' }} />
              <Tooltip 
                formatter={(value) => formatCurrency(value)}
                contentStyle={{ 
                  backgroundColor: '#fff', 
                  border: '1px solid #e2e8f0', 
                  borderRadius: '8px',
                  direction: 'rtl'
                }}
              />
              <Legend wrapperStyle={{ fontSize: '13px' }} />
              <Line type="monotone" dataKey="revenue" stroke="#3B82F6" name="الإيرادات" strokeWidth={2} />
              <Line type="monotone" dataKey="net_profit" stroke="#10B981" name="صافي الربح" strokeWidth={2} />
              <Line type="monotone" dataKey="gross_profit" stroke="#F59E0B" name="إجمالي الربح" strokeWidth={2} />
            </LineChart>
          </ResponsiveContainer>
        </div>

        {/* Cost Breakdown */}
        <div className="card" style={{ padding: '20px' }}>
          <h3 style={{ margin: '0 0 20px', fontSize: '18px', fontWeight: 800 }}>تفصيل التكاليف</h3>
          {profitData?.current_period && (
            <ResponsiveContainer width="100%" height={300}>
              <RePieChart>
                <Pie
                  data={[
                    { name: 'تكلفة البضاعة', value: profitData.current_period.cost_of_goods_sold },
                    { name: 'تكاليف الشحن', value: profitData.current_period.shipping_costs },
                    { name: 'المصروفات', value: profitData.current_period.expenses },
                    { name: 'تكاليف أخرى', value: profitData.current_period.other_costs },
                  ]}
                  cx="50%"
                  cy="50%"
                  labelLine={false}
                  label={({ name, percent }) => `${name}: ${(percent * 100).toFixed(0)}%`}
                  outerRadius={100}
                  fill="#8884d8"
                  dataKey="value"
                >
                  {[0, 1, 2, 3].map((index) => (
                    <Cell key={`cell-${index}`} fill={COLORS[index % COLORS.length]} />
                  ))}
                </Pie>
                <Tooltip 
                  formatter={(value) => formatCurrency(value)}
                  contentStyle={{ 
                    backgroundColor: '#fff', 
                    border: '1px solid #e2e8f0', 
                    borderRadius: '8px',
                    direction: 'rtl'
                  }}
                />
              </RePieChart>
            </ResponsiveContainer>
          )}
        </div>
      </div>

      {/* Top Products */}
      {topProducts.length > 0 && (
        <div className="card" style={{ padding: '20px', marginBottom: '20px', overflow: 'visible' }}>
          <h3 style={{ margin: '0 0 16px', fontSize: '18px', fontWeight: 800 }}>المنتجات الأكثر ربحية</h3>
          <div className="table-wrapper">
            <table>
              <thead>
                <tr>
                  <th>المنتج</th>
                  <th style={{ textAlign: 'center' }}>الكمية</th>
                  <th style={{ textAlign: 'right' }}>الإيرادات</th>
                  <th style={{ textAlign: 'right' }}>التكلفة</th>
                  <th style={{ textAlign: 'right' }}>صافي الربح</th>
                  <th style={{ textAlign: 'center' }}>الهامش</th>
                </tr>
              </thead>
              <tbody>
                {topProducts.map((product, index) => (
                  <tr key={index}>
                    <td style={{ fontWeight: 700 }}>{product.product_name}</td>
                    <td style={{ textAlign: 'center' }}>{product.total_quantity}</td>
                    <td style={{ textAlign: 'right', fontWeight: 600 }}>{formatCurrency(product.revenue)}</td>
                    <td style={{ textAlign: 'right', color: '#dc2626' }}>{formatCurrency(product.cost_of_goods_sold)}</td>
                    <td style={{ textAlign: 'right', fontWeight: 700, color: '#16a34a' }}>
                      {formatCurrency(product.net_profit)}
                    </td>
                    <td style={{ textAlign: 'center' }}>
                      <span style={{ 
                        padding: '4px 10px', 
                        borderRadius: '20px', 
                        fontSize: '11px', 
                        fontWeight: 700,
                        backgroundColor: product.profit_margin >= 20 ? '#dcfce7' : product.profit_margin >= 10 ? '#fef3c7' : '#fee2e2',
                        color: product.profit_margin >= 20 ? '#16a34a' : product.profit_margin >= 10 ? '#d97706' : '#dc2626'
                      }}>
                        {formatPercentage(product.profit_margin)}
                      </span>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {/* Store Breakdown */}
      {profitData?.current_period?.store_breakdown && profitData.current_period.store_breakdown.length > 0 && (
        <div className="card" style={{ padding: '20px', marginBottom: '20px' }}>
          <h3 style={{ margin: '0 0 20px', fontSize: '18px', fontWeight: 800 }}>تفصيل المتاجر</h3>
          <ResponsiveContainer width="100%" height={300}>
            <BarChart data={profitData.current_period.store_breakdown}>
              <CartesianGrid strokeDasharray="3 3" stroke="#e2e8f0" />
              <XAxis dataKey="store_name" style={{ fontSize: '12px' }} />
              <YAxis style={{ fontSize: '12px' }} />
              <Tooltip 
                formatter={(value) => formatCurrency(value)}
                contentStyle={{ 
                  backgroundColor: '#fff', 
                  border: '1px solid #e2e8f0', 
                  borderRadius: '8px',
                  direction: 'rtl'
                }}
              />
              <Legend wrapperStyle={{ fontSize: '13px' }} />
              <Bar dataKey="revenue" fill="#3B82F6" name="الإيرادات" />
              <Bar dataKey="net_profit" fill="#10B981" name="صافي الربح" />
            </BarChart>
          </ResponsiveContainer>
        </div>
      )}

      {/* Summary Cards */}
      {profitData?.current_period && (
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(300px, 1fr))', gap: '20px' }}>
          {/* Cost Analysis */}
          <div className="card" style={{ padding: '20px' }}>
            <h3 style={{ margin: '0 0 16px', fontSize: '16px', fontWeight: 800 }}>تحليل التكاليف</h3>
            <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <span style={{ fontSize: '13px', color: 'var(--text-muted)' }}>تكلفة البضاعة</span>
                <span style={{ fontSize: '14px', fontWeight: 600 }}>{formatCurrency(profitData.current_period.cost_of_goods_sold)}</span>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <span style={{ fontSize: '13px', color: 'var(--text-muted)' }}>تكاليف الشحن</span>
                <span style={{ fontSize: '14px', fontWeight: 600 }}>{formatCurrency(profitData.current_period.shipping_costs)}</span>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <span style={{ fontSize: '13px', color: 'var(--text-muted)' }}>المصروفات</span>
                <span style={{ fontSize: '14px', fontWeight: 600 }}>{formatCurrency(profitData.current_period.expenses)}</span>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <span style={{ fontSize: '13px', color: 'var(--text-muted)' }}>تكاليف أخرى</span>
                <span style={{ fontSize: '14px', fontWeight: 600 }}>{formatCurrency(profitData.current_period.other_costs)}</span>
              </div>
              <div style={{ paddingTop: '12px', borderTop: '2px solid var(--border)', marginTop: '4px' }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                  <span style={{ fontSize: '14px', fontWeight: 700 }}>إجمالي التكاليف</span>
                  <span style={{ fontSize: '16px', fontWeight: 900, color: '#dc2626' }}>
                    {formatCurrency(
                      profitData.current_period.cost_of_goods_sold +
                      profitData.current_period.shipping_costs +
                      profitData.current_period.expenses +
                      profitData.current_period.other_costs
                    )}
                  </span>
                </div>
              </div>
            </div>
          </div>

          {/* Profit Metrics */}
          <div className="card" style={{ padding: '20px' }}>
            <h3 style={{ margin: '0 0 16px', fontSize: '16px', fontWeight: 800 }}>مقاييس الربح</h3>
            <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <span style={{ fontSize: '13px', color: 'var(--text-muted)' }}>إجمالي الربح</span>
                <span style={{ fontSize: '14px', fontWeight: 600 }}>{formatCurrency(profitData.current_period.gross_profit)}</span>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <span style={{ fontSize: '13px', color: 'var(--text-muted)' }}>صافي الربح</span>
                <span style={{ fontSize: '14px', fontWeight: 600, color: '#16a34a' }}>{formatCurrency(profitData.current_period.net_profit)}</span>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <span style={{ fontSize: '13px', color: 'var(--text-muted)' }}>هامش الربح</span>
                <span style={{ fontSize: '14px', fontWeight: 600 }}>{formatPercentage(profitData.current_period.profit_margin)}</span>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <span style={{ fontSize: '13px', color: 'var(--text-muted)' }}>متوسط الربح لكل طلب</span>
                <span style={{ fontSize: '14px', fontWeight: 600 }}>
                  {formatCurrency(profitData.current_period.total_orders > 0 ? profitData.current_period.net_profit / profitData.current_period.total_orders : 0)}
                </span>
              </div>
            </div>
          </div>

          {/* Growth Comparison */}
          <div className="card" style={{ padding: '20px' }}>
            <h3 style={{ margin: '0 0 16px', fontSize: '16px', fontWeight: 800 }}>مقارنة النمو</h3>
            <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <span style={{ fontSize: '13px', color: 'var(--text-muted)' }}>نمو الإيرادات</span>
                <span style={{ 
                  fontSize: '14px', 
                  fontWeight: 700,
                  color: (profitData.growth?.revenue_growth || 0) >= 0 ? '#16a34a' : '#dc2626'
                }}>
                  {formatPercentage(profitData.growth?.revenue_growth || 0)}
                </span>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <span style={{ fontSize: '13px', color: 'var(--text-muted)' }}>نمو الربح</span>
                <span style={{ 
                  fontSize: '14px', 
                  fontWeight: 700,
                  color: (profitData.growth?.profit_growth || 0) >= 0 ? '#16a34a' : '#dc2626'
                }}>
                  {formatPercentage(profitData.growth?.profit_growth || 0)}
                </span>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <span style={{ fontSize: '13px', color: 'var(--text-muted)' }}>تغير الهامش</span>
                <span style={{ 
                  fontSize: '14px', 
                  fontWeight: 700,
                  color: (profitData.growth?.margin_growth || 0) >= 0 ? '#16a34a' : '#dc2626'
                }}>
                  {formatPercentage(profitData.growth?.margin_growth || 0)}
                </span>
              </div>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
                <span style={{ fontSize: '13px', color: 'var(--text-muted)' }}>تغير الطلبات</span>
                <span style={{ 
                  fontSize: '14px', 
                  fontWeight: 700,
                  color: (profitData.growth?.orders_growth || 0) >= 0 ? '#16a34a' : '#dc2626'
                }}>
                  {formatPercentage(profitData.growth?.orders_growth || 0)}
                </span>
              </div>
            </div>
          </div>
        </div>
      )}
    </div>
  );
};

export default ProfitAnalysis;
