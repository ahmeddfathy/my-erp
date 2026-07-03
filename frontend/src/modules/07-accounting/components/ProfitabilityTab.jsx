import React from 'react';
import { TrendingUp, TrendingDown, Truck, DollarSign } from 'lucide-react';
import StatCard from '../../../components/StatCard';

const ProfitabilityTab = ({
  financialSummary,
  profitTarget,
  setProfitTarget,
  products,
  stores,
  profitResult,
  onAnalyze,
}) => {
  const labels = {
    revenue: 'الإيرادات', product_cost: 'تكلفة المنتجات', shipping_cost: 'تكلفة الشحن',
    ad_spend: 'الإعلانات', other_expenses: 'المصاريف الموزعة', net_profit: 'صافي الربح', margin: 'هامش الربح %',
    total_orders: 'عدد الأوردرات', return_rate: 'نسبة المرتجعات %',
  };
  const moneyFields = ['revenue', 'product_cost', 'shipping_cost', 'ad_spend', 'other_expenses', 'net_profit'];
  const percentFields = ['margin', 'return_rate'];
  const hideFields = ['product_id', 'order_id', 'order_number', 'store_id'];

  return (
    <div style={{ padding: '16px' }}>
      <h3 style={{ margin: '0 0 16px', fontWeight: 700 }}>تحليل الربحية</h3>
      {financialSummary && (
        <div className="stats-grid" style={{ marginBottom: '24px' }}>
          <StatCard label="إجمالي الإيرادات" value={`${parseFloat(financialSummary.total_revenue || 0).toLocaleString('en-US')} EGP`} color="#16a34a" icon={<TrendingUp size={22} />} />
          <StatCard label="إجمالي المصروفات" value={`${parseFloat(financialSummary.total_expenses || 0).toLocaleString('en-US')} EGP`} color="#dc2626" icon={<TrendingDown size={22} />} />
          <StatCard label="صافي الربح" value={`${parseFloat(financialSummary.net_profit || 0).toLocaleString('en-US')} EGP`} color="#0284c7" icon={<DollarSign size={22} />} />
        </div>
      )}
      <div style={{ backgroundColor: '#f8fafc', borderRadius: '10px', padding: '16px', border: '1px solid var(--border)' }}>
        <h4 style={{ margin: '0 0 12px', fontWeight: 600, fontSize: '14px' }}>تحليل ربحية تفصيلي</h4>
        <div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap', marginBottom: '12px', alignItems: 'flex-end' }}>
          <div>
            <div style={{ fontSize: '11px', color: 'var(--text-muted)', marginBottom: '4px', fontWeight: 600 }}>التحليل حسب</div>
            <select className="input-field" style={{ margin: 0, width: '130px' }} value={profitTarget.type} onChange={e => setProfitTarget(p => ({ ...p, type: e.target.value, id: '' }))}>
              <option value="product">منتج</option>
              <option value="store">متجر</option>
            </select>
          </div>
          {profitTarget.type === 'product' ? (
            <div>
              <div style={{ fontSize: '11px', color: 'var(--text-muted)', marginBottom: '4px', fontWeight: 600 }}>المنتج</div>
              <select className="input-field" style={{ margin: 0, width: '200px' }} value={profitTarget.id} onChange={e => setProfitTarget(p => ({ ...p, id: e.target.value }))}>
                <option value="">-- اختر منتج --</option>
                {products.map(p => <option key={p.id} value={p.id}>{p.name}</option>)}
              </select>
            </div>
          ) : (
            <div>
              <div style={{ fontSize: '11px', color: 'var(--text-muted)', marginBottom: '4px', fontWeight: 600 }}>المتجر</div>
              <select className="input-field" style={{ margin: 0, width: '200px' }} value={profitTarget.id} onChange={e => setProfitTarget(p => ({ ...p, id: e.target.value }))}>
                <option value="">-- اختر متجر --</option>
                {stores.map(s => <option key={s.id} value={s.id}>{s.name}</option>)}
              </select>
            </div>
          )}
          <button className="btn" style={{ padding: '8px 16px' }} disabled={!profitTarget.id} onClick={onAnalyze}>تحليل</button>
        </div>
        {profitResult && (
          <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit,minmax(160px,1fr))', gap: '12px' }}>
            {Object.entries(profitResult).filter(([k, v]) => typeof v === 'number' && !hideFields.includes(k)).map(([k, v]) => (
              <div key={k} style={{ padding: '12px', backgroundColor: '#fff', borderRadius: '8px', border: '1px solid var(--border)' }}>
                <div style={{ fontSize: '11px', color: 'var(--text-muted)', marginBottom: '4px' }}>{labels[k] || k.replace(/_/g, ' ')}</div>
                <div style={{ fontWeight: 700, fontSize: '16px', color: v < 0 ? '#dc2626' : '#16a34a' }}>
                  {percentFields.includes(k) ? `${v}%` : moneyFields.includes(k) ? `${parseFloat(v).toLocaleString('en-US')} EGP` : k === 'total_orders' ? v : `${parseFloat(v).toLocaleString('en-US')} EGP`}
                </div>
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  );
};

export default ProfitabilityTab;
