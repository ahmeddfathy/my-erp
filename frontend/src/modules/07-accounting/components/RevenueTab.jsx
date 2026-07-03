import React from 'react';
import { Filter, Layers, X, TrendingUp, Edit } from 'lucide-react';
import {
  PieChart, Pie, Cell, Tooltip as RechartsTooltip, ResponsiveContainer,
  BarChart, Bar, XAxis, YAxis, CartesianGrid
} from 'recharts';
import useDragScroll from '../hooks/useDragScroll';

const RevenueTab = ({
  revenueCategories,
  revFilterCategory,
  setRevFilterCategory,
  revFilterItem,
  setRevFilterItem,
  canManage,
  revenueItemsSummary,
  revChartData,
  revChartTotal,
  filteredRevenueRows,
  openEdit,
  setRevCatForm,
  setRevCatEditId,
  setNewItemText,
  setShowRevenueCatModal,
}) => {
  const revenueDrag = useDragScroll();

  return (
    <div>
      {/* ── Revenue tab toolbar ── */}
      <div style={{ display: 'flex', gap: '10px', flexWrap: 'wrap', alignItems: 'flex-end', marginBottom: '16px', padding: '12px 16px', backgroundColor: '#f8fafc', borderRadius: '12px', border: '1px solid #e2e8f0' }}>
        <span style={{ fontSize: '13px', fontWeight: 700, color: '#334155', display: 'flex', alignItems: 'center', gap: '6px', marginLeft: 'auto' }}><Filter size={15} /> تصفية الإيرادات</span>
        <div style={{ display: 'flex', flexDirection: 'column', gap: '3px' }}>
          <span style={{ fontSize: '11px', fontWeight: 700, color: '#64748b' }}>التصنيف</span>
          <select className="input-field" style={{ margin: 0, minWidth: '160px' }} value={revFilterCategory} onChange={(e) => { setRevFilterCategory(e.target.value); setRevFilterItem(''); }}>
            <option value="">كل التصنيفات</option>
            {revenueCategories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
          </select>
        </div>
        {revFilterCategory && (
          <div style={{ display: 'flex', flexDirection: 'column', gap: '3px' }}>
            <span style={{ fontSize: '11px', fontWeight: 700, color: '#64748b' }}>البند</span>
            <select className="input-field" style={{ margin: 0, minWidth: '180px' }} value={revFilterItem} onChange={(e) => setRevFilterItem(e.target.value)}>
              <option value="">كل البنود</option>
              {revenueItemsSummary.map((it) => <option key={it.name} value={it.name}>{it.name}</option>)}
            </select>
          </div>
        )}
        {canManage && (
          <button className="btn btn-secondary" style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', fontSize: '12px' }}
            onClick={() => { setRevCatForm({ name: '', color: '#64748b', icon: 'circle' }); setRevCatEditId(null); setNewItemText({}); setShowRevenueCatModal(true); }}>
            <Layers size={14} /> إدارة التصنيفات
          </button>
        )}
        {(revFilterCategory || revFilterItem) && (
          <button className="btn btn-secondary" style={{ fontSize: '12px', color: '#dc2626' }} onClick={() => { setRevFilterCategory(''); setRevFilterItem(''); }}>
            <X size={13} /> مسح الفلاتر
          </button>
        )}
      </div>
      {/* ── Item Breakdown Cards (shown when a specific category is filtered) ── */}
      {revFilterCategory && revenueItemsSummary.length > 0 && (() => {
        const parentCat = revenueCategories.find(c => String(c.id) === String(revFilterCategory));
        const catColor = parentCat?.color || '#3b82f6';
        return (
          <div style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(auto-fill, minmax(240px, 1fr))',
            gap: '14px',
            marginBottom: '18px'
          }}>
            {revenueItemsSummary.map((it) => {
              const isSelected = String(revFilterItem) === String(it.name);
              return (
                <div
                  key={it.name}
                  onClick={() => setRevFilterItem((cur) => cur === it.name ? '' : it.name)}
                  style={{
                    padding: '18px 20px',
                    borderRadius: '14px',
                    backgroundColor: isSelected ? `${catColor}15` : '#fff',
                    border: `1px solid ${isSelected ? catColor : '#e2e8f0'}`,
                    boxShadow: isSelected ? `0 4px 12px ${catColor}10` : '0 1px 3px rgba(0,0,0,0.02)',
                    cursor: 'pointer',
                    transition: 'all 0.2s ease',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'space-between',
                    position: 'relative',
                    overflow: 'hidden'
                  }}
                  onMouseEnter={(e) => {
                    e.currentTarget.style.transform = 'translateY(-2px)';
                    e.currentTarget.style.boxShadow = `0 6px 16px ${catColor}25`;
                    if (!isSelected) e.currentTarget.style.borderColor = catColor;
                  }}
                  onMouseLeave={(e) => {
                    e.currentTarget.style.transform = 'translateY(0)';
                    e.currentTarget.style.boxShadow = isSelected ? `0 4px 12px ${catColor}10` : '0 1px 3px rgba(0,0,0,0.02)';
                    if (!isSelected) e.currentTarget.style.borderColor = '#e2e8f0';
                  }}
                >
                  <div>
                    <div style={{
                      fontSize: '13px',
                      fontWeight: 700,
                      color: '#64748b',
                      marginBottom: '6px',
                      display: 'flex',
                      alignItems: 'center',
                      gap: '5px'
                    }}>
                      <span style={{
                        width: '8px',
                        height: '8px',
                        borderRadius: '50%',
                        backgroundColor: catColor,
                        display: 'inline-block'
                      }} />
                      {it.name}
                    </div>
                    <div style={{
                      fontSize: '22px',
                      fontWeight: 800,
                      color: catColor,
                      fontFamily: 'monospace'
                    }}>
                      {it.total.toLocaleString('en-US')} <span style={{ fontSize: '12px', fontWeight: 500, color: '#94a3b8' }}>EGP</span>
                    </div>
                  </div>
                  
                  <div style={{
                    fontSize: '12px',
                    fontWeight: 700,
                    color: '#4f46e5',
                    backgroundColor: '#eef2ff',
                    padding: '3px 10px',
                    borderRadius: '20px',
                    border: '1px solid #e0e7ff'
                  }}>
                    {it.count} عمليات
                  </div>
                </div>
              );
            })}
          </div>
        );
      })()}

      {/* ── Category Breakdown Cards ── */}
      {!revFilterCategory && revChartData.length > 0 && (
        <div style={{
          display: 'grid',
          gridTemplateColumns: 'repeat(auto-fill, minmax(240px, 1fr))',
          gap: '14px',
          marginBottom: '18px'
        }}>
          {revChartData.map((cat) => {
            const isSelected = String(revFilterCategory) === String(cat.id);
            return (
              <div
                key={cat.id}
                onClick={() => {
                  setRevFilterCategory(isSelected ? '' : String(cat.id));
                  setRevFilterItem('');
                }}
                style={{
                  padding: '18px 20px',
                  borderRadius: '14px',
                  backgroundColor: isSelected ? `${cat.color}15` : '#fff',
                  border: `1px solid ${isSelected ? cat.color : '#e2e8f0'}`,
                  boxShadow: isSelected ? `0 4px 12px ${cat.color}10` : '0 1px 3px rgba(0,0,0,0.02)',
                  cursor: 'pointer',
                  transition: 'all 0.2s ease',
                  display: 'flex',
                  alignItems: 'center',
                  justifyContent: 'space-between',
                  position: 'relative',
                  overflow: 'hidden'
                }}
                onMouseEnter={(e) => {
                  e.currentTarget.style.transform = 'translateY(-2px)';
                  e.currentTarget.style.boxShadow = `0 6px 16px ${cat.color}25`;
                  if (!isSelected) e.currentTarget.style.borderColor = cat.color;
                }}
                onMouseLeave={(e) => {
                  e.currentTarget.style.transform = 'translateY(0)';
                  e.currentTarget.style.boxShadow = isSelected ? `0 4px 12px ${cat.color}10` : '0 1px 3px rgba(0,0,0,0.02)';
                  if (!isSelected) e.currentTarget.style.borderColor = '#e2e8f0';
                }}
              >
                <div>
                  <div style={{
                    fontSize: '13px',
                    fontWeight: 700,
                    color: '#64748b',
                    marginBottom: '6px',
                    display: 'flex',
                    alignItems: 'center',
                    gap: '5px'
                  }}>
                    <span style={{
                      width: '8px',
                      height: '8px',
                      borderRadius: '50%',
                      backgroundColor: cat.color,
                      display: 'inline-block'
                    }} />
                    {cat.name}
                  </div>
                  <div style={{
                    fontSize: '22px',
                    fontWeight: 800,
                    color: cat.color,
                    fontFamily: 'monospace'
                  }}>
                    {cat.value.toLocaleString('en-US')} <span style={{ fontSize: '12px', fontWeight: 500, color: '#94a3b8' }}>EGP</span>
                  </div>
                </div>
                
                <div style={{
                  fontSize: '12px',
                  fontWeight: 700,
                  color: '#4f46e5',
                  backgroundColor: '#eef2ff',
                  padding: '3px 10px',
                  borderRadius: '20px',
                  border: '1px solid #e0e7ff'
                }}>
                  {cat.count} عمليات
                </div>
              </div>
            );
          })}
        </div>
      )}

      {/* ── Charts (show only when no active filter) ── */}
      {!revFilterCategory && revChartData.length > 0 && revChartTotal > 0 && (
        <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '16px', marginBottom: '16px' }}>
          <div className="card" style={{ padding: '16px' }}>
            <div style={{ fontSize: '14px', fontWeight: 700, marginBottom: '12px', color: '#1e293b' }}>توزيع الإيرادات حسب التصنيف</div>
            <div style={{ height: '240px' }}>
              <ResponsiveContainer width="100%" height="100%">
                <PieChart>
                  <Pie data={revChartData} cx="50%" cy="50%" innerRadius={60} outerRadius={90} paddingAngle={4} dataKey="value" stroke="none">
                    {revChartData.map((entry, i) => <Cell key={i} fill={entry.color} />)}
                  </Pie>
                  <RechartsTooltip formatter={(v) => [`${v.toLocaleString('en-US')} EGP`, 'المبلغ']} contentStyle={{ borderRadius: '8px', border: 'none', boxShadow: '0 4px 12px rgba(0,0,0,0.1)', fontWeight: 600, direction: 'rtl' }} />
                </PieChart>
              </ResponsiveContainer>
            </div>
            <div style={{ display: 'flex', flexWrap: 'wrap', gap: '10px', justifyContent: 'center', marginTop: '6px' }}>
              {revChartData.map((e, i) => (
                <div key={i} style={{ display: 'flex', alignItems: 'center', gap: '5px', fontSize: '12px', fontWeight: 600 }}>
                  <div style={{ width: '10px', height: '10px', borderRadius: '3px', backgroundColor: e.color }} />
                  <span style={{ color: '#475569' }}>{e.name}</span>
                  <span style={{ color: '#94a3b8' }}>({revChartTotal ? ((e.value / revChartTotal) * 100).toFixed(0) : 0}%)</span>
                </div>
              ))}
            </div>
          </div>
          <div className="card" style={{ padding: '16px' }}>
            <div style={{ fontSize: '14px', fontWeight: 700, marginBottom: '12px', color: '#1e293b' }}>الإيرادات حسب التصنيف (المبلغ)</div>
            <div style={{ height: '240px' }}>
              <ResponsiveContainer width="100%" height="100%">
                <BarChart data={revChartData} layout="vertical" margin={{ top: 0, right: 0, left: 40, bottom: 0 }}>
                  <CartesianGrid strokeDasharray="3 3" horizontal={false} stroke="#e2e8f0" />
                  <XAxis type="number" hide />
                  <YAxis dataKey="name" type="category" axisLine={false} tickLine={false} tick={{ fontSize: 11, fontWeight: 600, fill: '#64748b' }} width={80} />
                  <RechartsTooltip formatter={(v) => [`${v.toLocaleString('en-US')} EGP`, 'المبلغ']} contentStyle={{ borderRadius: '8px', border: 'none', boxShadow: '0 4px 12px rgba(0,0,0,0.1)', fontWeight: 600, direction: 'rtl' }} cursor={{ fill: '#f1f5f9' }} />
                  <Bar dataKey="value" radius={[0, 4, 4, 0]} barSize={20}>
                    {revChartData.map((e, i) => <Cell key={i} fill={e.color} />)}
                  </Bar>
                </BarChart>
              </ResponsiveContainer>
            </div>
          </div>
        </div>
      )}

      {/* ── Revenue table ── */}
      <div
        ref={revenueDrag.ref}
        onMouseDown={revenueDrag.onMouseDown}
        onMouseLeave={revenueDrag.onMouseLeave}
        onMouseUp={revenueDrag.onMouseUp}
        onMouseMove={revenueDrag.onMouseMove}
        style={{ overflowX: 'auto', borderRadius: '12px', border: '1px solid #e2e8f0', ...revenueDrag.style }}
      >
        {filteredRevenueRows.length === 0 ? (
          <div style={{ textAlign: 'center', padding: '48px 20px', color: 'var(--text-muted)' }}>
            <TrendingUp size={36} style={{ opacity: 0.25, marginBottom: '10px' }} />
            <p style={{ fontSize: '14px', fontWeight: 600 }}>لا توجد إيرادات ضمن هذه الفترة أو الفلاتر المحددة</p>
          </div>
        ) : (
          <table style={{ width: '100%', borderCollapse: 'collapse' }}>
            <thead>
              <tr style={{ background: 'linear-gradient(135deg,#16a34a,#22c55e)' }}>
                {['التاريخ','التصنيف','البند / الوصف','المحفظة','المستخدِم','المبلغ','الإجراءات'].map((h, i) => (
                  <th key={i} style={{ padding: '12px 16px', textAlign: 'right', fontWeight: 800, fontSize: '12px', color: '#fff', borderBottom: 'none', whiteSpace: 'nowrap' }}>{h}</th>
                ))}
              </tr>
            </thead>
            <tbody>
              {filteredRevenueRows.map((item, idx) => {
                const isWholesale = item.type === 'wholesale';
                const cat = revenueCategories.find((c) => String(c.id) === String(item.category_id));
                const catColor = cat?.color || (isWholesale ? '#d97706' : '#64748b');
                const catName = cat?.name || (isWholesale ? 'تجار جملة' : 'غير مصنف');
                return (
                  <tr key={item.id} style={{ backgroundColor: idx % 2 === 0 ? '#fff' : '#fafafa', borderBottom: '1px solid #f1f5f9' }}>
                    <td style={{ padding: '12px 16px', fontSize: '12px', color: '#64748b', whiteSpace: 'nowrap' }}>
                      {new Date(item.collected_at || item.created_at).toLocaleDateString('ar-EG', { day: 'numeric', month: 'short' })}
                    </td>
                    <td style={{ padding: '12px 16px' }}>
                      <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                        <div style={{ width: '10px', height: '10px', borderRadius: '50%', backgroundColor: catColor, flexShrink: 0 }} />
                        <span style={{ fontSize: '13px', fontWeight: 600, color: catColor }}>{catName}</span>
                        {isWholesale && item.wholesale_client?.name && <span style={{ fontSize: '11px', color: '#94a3b8' }}>({item.wholesale_client.name})</span>}
                      </div>
                    </td>
                    <td style={{ padding: '12px 16px', fontSize: '13px', color: '#334155', maxWidth: '260px' }}>{item.notes || '—'}</td>
                    <td style={{ padding: '12px 16px' }}>
                      <span style={{ fontSize: '12px', color: '#0f766e', backgroundColor: '#f0fdfa', padding: '3px 8px', borderRadius: '6px', border: '1px solid #ccfbf1' }}>
                        {item.cash_account?.name || '—'}
                      </span>
                    </td>
                    <td style={{ padding: '12px 16px' }}>
                      <div style={{ fontSize: '13px', fontWeight: 600, color: '#334155' }}>
                        {item.creator?.name || '—'}
                      </div>
                      {item.updater?.name && (
                        <div style={{
                          fontSize: '10px',
                          color: '#0284c7',
                          backgroundColor: '#e0f2fe',
                          padding: '2px 6px',
                          borderRadius: '4px',
                          display: 'inline-flex',
                          alignItems: 'center',
                          gap: '3px',
                          marginTop: '4px',
                          fontWeight: 700
                        }}>
                          <span>مُعدَّل:</span>
                          <span>{item.updater.name}</span>
                        </div>
                      )}
                    </td>
                    <td style={{ padding: '12px 16px', fontWeight: 700, color: '#16a34a', fontFamily: 'monospace', whiteSpace: 'nowrap' }}>
                      {parseFloat(item.amount).toLocaleString('en-US')} <span style={{ fontSize: '10px', fontWeight: 500, color: '#94a3b8' }}>EGP</span>
                    </td>
                    <td style={{ padding: '12px 16px', textAlign: 'center' }}>
                      {canManage && !isWholesale ? (
                        <button className="btn btn-secondary" style={{ padding: '4px 8px', borderRadius: '6px' }} onClick={() => openEdit(item)}><Edit size={12} /></button>
                      ) : isWholesale ? (
                        <span style={{ fontSize: '11px', color: 'var(--text-muted)' }}>من مبيعات الجملة</span>
                      ) : (
                        <span style={{ fontSize: '12px', color: 'var(--text-muted)' }}>—</span>
                      )}
                    </td>
                  </tr>
                );
              })}
            </tbody>
            <tfoot>
              <tr style={{ backgroundColor: '#f8fafc' }}>
                <td colSpan={5} style={{ padding: '12px 16px', fontWeight: 700, fontSize: '13px', color: '#1e293b', borderTop: '2px solid #e2e8f0' }}>
                  إجمالي الظاهر ({filteredRevenueRows.length} حركة)
                </td>
                <td style={{ padding: '12px 16px', fontWeight: 800, fontSize: '14px', color: '#16a34a', fontFamily: 'monospace', borderTop: '2px solid #e2e8f0', whiteSpace: 'nowrap' }}>
                  {filteredRevenueRows.reduce((s, r) => s + parseFloat(r.amount || 0), 0).toLocaleString('en-US')} EGP
                </td>
                <td style={{ borderTop: '2px solid #e2e8f0' }} />
              </tr>
            </tfoot>
          </table>
        )}
      </div>
    </div>
  );
};

export default RevenueTab;
