import React from 'react';
import { Link } from 'react-router-dom';
import { Filter, Settings, X, TrendingDown, Truck, Edit, Trash2 } from 'lucide-react';
import {
  PieChart, Pie, Cell, Tooltip as RechartsTooltip, ResponsiveContainer,
  BarChart, Bar, XAxis, YAxis, CartesianGrid
} from 'recharts';
import useDragScroll from '../hooks/useDragScroll';
import { EXP_CAT_EMPTY, EXP_ICONS } from '../accountingConstants';

const ExpensesTab = ({
  expenseCategories,
  expFilterCategory,
  setExpFilterCategory,
  expFilterSubCategory,
  setExpFilterSubCategory,
  canManage,
  expenseSubCategoriesSummary,
  expChartData,
  expChartTotal,
  filteredExpenseRows,
  openEdit,
  handleDelete,
  setExpCatForm,
  setExpEditCatId,
  setExpNewCatItemName,
  setExpShowCatEditor,
  setExpManagedCatId,
  setShowExpCatModal,
}) => {
  const expensesDrag = useDragScroll();

  return (
    <div>
      {/* ── Expense tab toolbar ── */}
      <div style={{ display: 'flex', gap: '10px', flexWrap: 'wrap', alignItems: 'flex-end', marginBottom: '16px', padding: '12px 16px', backgroundColor: '#f8fafc', borderRadius: '12px', border: '1px solid #e2e8f0' }}>
        <span style={{ fontSize: '13px', fontWeight: 700, color: '#334155', display: 'flex', alignItems: 'center', gap: '6px', marginLeft: 'auto' }}><Filter size={15} /> تصفية المصروفات</span>
        <div style={{ display: 'flex', flexDirection: 'column', gap: '3px' }}>
          <span style={{ fontSize: '11px', fontWeight: 700, color: '#64748b' }}>التصنيف</span>
          <select className="input-field" style={{ margin: 0, minWidth: '160px' }} value={expFilterCategory} onChange={(e) => { setExpFilterCategory(e.target.value); setExpFilterSubCategory(''); }}>
            <option value="">كل التصنيفات</option>
            {expenseCategories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
          </select>
        </div>
        {expFilterCategory && (
          <div style={{ display: 'flex', flexDirection: 'column', gap: '3px' }}>
            <span style={{ fontSize: '11px', fontWeight: 700, color: '#64748b' }}>البند</span>
            <select className="input-field" style={{ margin: 0, minWidth: '180px' }} value={expFilterSubCategory} onChange={(e) => setExpFilterSubCategory(e.target.value)}>
              <option value="">كل البنود</option>
              {expenseSubCategoriesSummary.map((it) => <option key={it.name} value={it.name}>{it.name}</option>)}
            </select>
          </div>
        )}
        {/* Scope filter removed */}
        {canManage && (
          <button className="btn btn-secondary" style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', fontSize: '12px' }}
            onClick={() => { setExpCatForm({ ...EXP_CAT_EMPTY }); setExpEditCatId(null); setExpNewCatItemName(''); setExpShowCatEditor(true); if (expenseCategories.length > 0) setExpManagedCatId(expenseCategories[0].id); setShowExpCatModal(true); }}>
            <Settings size={14} /> إدارة التصنيفات
          </button>
        )}
        {(expFilterCategory || expFilterSubCategory) && (
          <button className="btn btn-secondary" style={{ fontSize: '12px', color: '#dc2626' }}
            onClick={() => { setExpFilterCategory(''); setExpFilterSubCategory(''); }}>
            <X size={13} /> مسح الفلاتر
          </button>
        )}
      </div>
      {/* ── Item Breakdown Cards (shown when a specific category is filtered) ── */}
      {expFilterCategory && expenseSubCategoriesSummary.length > 0 && (() => {
        const parentCat = expenseCategories.find(c => String(c.id) === String(expFilterCategory));
        const catColor = parentCat?.color || (expFilterCategory === '__sp__' ? '#7c3aed' : '#3b82f6');
        return (
          <div style={{
            display: 'grid',
            gridTemplateColumns: 'repeat(auto-fill, minmax(240px, 1fr))',
            gap: '14px',
            marginBottom: '18px'
          }}>
            {expenseSubCategoriesSummary.map((it) => {
              const isSelected = String(expFilterSubCategory) === String(it.name);
              return (
                <div
                  key={it.name}
                  onClick={() => setExpFilterSubCategory((cur) => cur === it.name ? '' : it.name)}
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
      {!expFilterCategory && expChartData.length > 0 && (
        <div style={{
          display: 'grid',
          gridTemplateColumns: 'repeat(auto-fill, minmax(240px, 1fr))',
          gap: '14px',
          marginBottom: '18px'
        }}>
          {expChartData.map((cat) => {
            const isSelected = String(expFilterCategory) === String(cat.id);
            return (
              <div
                key={cat.id}
                onClick={() => {
                  setExpFilterCategory(isSelected ? '' : String(cat.id));
                  setExpFilterSubCategory('');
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
      {!expFilterCategory && expChartData.length > 0 && expChartTotal > 0 && (
        <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '16px', marginBottom: '16px' }}>
          <div className="card" style={{ padding: '16px' }}>
            <div style={{ fontSize: '14px', fontWeight: 700, marginBottom: '12px', color: '#1e293b' }}>توزيع المصاريف حسب التصنيف</div>
            <div style={{ height: '240px' }}>
              <ResponsiveContainer width="100%" height="100%">
                <PieChart>
                  <Pie data={expChartData} cx="50%" cy="50%" innerRadius={60} outerRadius={90} paddingAngle={4} dataKey="value" stroke="none">
                    {expChartData.map((entry, i) => <Cell key={i} fill={entry.color} />)}
                  </Pie>
                  <RechartsTooltip formatter={(v) => [`${v.toLocaleString('en-US')} EGP`, 'المبلغ']} contentStyle={{ borderRadius: '8px', border: 'none', boxShadow: '0 4px 12px rgba(0,0,0,0.1)', fontWeight: 600, direction: 'rtl' }} />
                </PieChart>
              </ResponsiveContainer>
            </div>
            <div style={{ display: 'flex', flexWrap: 'wrap', gap: '10px', justifyContent: 'center', marginTop: '6px' }}>
              {expChartData.map((e, i) => (
                <div key={i} style={{ display: 'flex', alignItems: 'center', gap: '5px', fontSize: '12px', fontWeight: 600 }}>
                  <div style={{ width: '10px', height: '10px', borderRadius: '3px', backgroundColor: e.color }} />
                  <span style={{ color: '#475569' }}>{e.name}</span>
                  <span style={{ color: '#94a3b8' }}>({expChartTotal ? ((e.value / expChartTotal) * 100).toFixed(0) : 0}%)</span>
                </div>
              ))}
            </div>
          </div>
          <div className="card" style={{ padding: '16px' }}>
            <div style={{ fontSize: '14px', fontWeight: 700, marginBottom: '12px', color: '#1e293b' }}>المصاريف حسب التصنيف (المبلغ)</div>
            <div style={{ height: '240px' }}>
              <ResponsiveContainer width="100%" height="100%">
                <BarChart data={expChartData} layout="vertical" margin={{ top: 0, right: 0, left: 40, bottom: 0 }}>
                  <CartesianGrid strokeDasharray="3 3" horizontal={false} stroke="#e2e8f0" />
                  <XAxis type="number" hide />
                  <YAxis dataKey="name" type="category" axisLine={false} tickLine={false} tick={{ fontSize: 11, fontWeight: 600, fill: '#64748b' }} width={80} />
                  <RechartsTooltip formatter={(v) => [`${v.toLocaleString('en-US')} EGP`, 'المبلغ']} contentStyle={{ borderRadius: '8px', border: 'none', boxShadow: '0 4px 12px rgba(0,0,0,0.1)', fontWeight: 600, direction: 'rtl' }} cursor={{ fill: '#f1f5f9' }} />
                  <Bar dataKey="value" radius={[0, 4, 4, 0]} barSize={20}>
                    {expChartData.map((e, i) => <Cell key={i} fill={e.color} />)}
                  </Bar>
                </BarChart>
              </ResponsiveContainer>
            </div>
          </div>
        </div>
      )}

      {/* ── Expenses table ── */}
      <div
        ref={expensesDrag.ref}
        onMouseDown={expensesDrag.onMouseDown}
        onMouseLeave={expensesDrag.onMouseLeave}
        onMouseUp={expensesDrag.onMouseUp}
        onMouseMove={expensesDrag.onMouseMove}
        style={{ overflowX: 'auto', borderRadius: '12px', border: '1px solid #e2e8f0', ...expensesDrag.style }}
      >
        {filteredExpenseRows.length === 0 ? (
          <div style={{ textAlign: 'center', padding: '48px 20px', color: 'var(--text-muted)' }}>
            <TrendingDown size={36} style={{ opacity: 0.25, marginBottom: '10px' }} />
            <p style={{ fontSize: '14px', fontWeight: 600 }}>لا توجد مصروفات ضمن هذه الفترة أو الفلاتر المحددة</p>
          </div>
        ) : (
          <table style={{ width: '100%', borderCollapse: 'collapse' }}>
            <thead>
              <tr style={{ background: 'linear-gradient(135deg,#4338ca,#6366f1)' }}>
                {['التاريخ','النوع','التصنيف','التفاصيل','المحفظة','المبلغ','الإجراءات'].map((h, i) => (
                  <th key={i} style={{ padding: '12px 16px', textAlign: 'right', fontWeight: 800, fontSize: '12px', color: '#fff', borderBottom: 'none', whiteSpace: 'nowrap' }}>{h}</th>
                ))}
              </tr>
            </thead>
            <tbody>
              {filteredExpenseRows.map((item, idx) => {
                const isSP = item._rowType === 'supplier_payment';
                const rowDate = isSP ? (item.expense_date || item.created_at) : (item.expense_date || item.created_at);
                const cat = isSP ? null : (expenseCategories.find((c) => String(c.id) === String(item.category_id)) || { name: 'غير مصنف', color: '#94a3b8', icon: 'circle' });
                return (
                  <tr key={isSP ? `sp-${item._supplierPaymentId || item.id}` : `e-${item.id}`}
                    style={{ backgroundColor: idx % 2 === 0 ? '#fff' : '#fafafa', borderBottom: '1px solid #f1f5f9' }}>
                    <td style={{ padding: '12px 16px', fontSize: '12px', color: '#64748b', whiteSpace: 'nowrap' }}>
                      {rowDate ? new Date(rowDate).toLocaleDateString('ar-EG', { day: 'numeric', month: 'short' }) : '—'}
                    </td>
                    <td style={{ padding: '12px 16px' }}>
                      <span style={{ display: 'inline-flex', alignItems: 'center', gap: '4px', padding: '3px 10px', borderRadius: '6px', fontSize: '12px', fontWeight: 600,
                        backgroundColor: isSP ? '#ede9fe' : item.expense_scope === 'personal' ? '#fff7ed' : '#ecfeff',
                        color: isSP ? '#6d28d9' : item.expense_scope === 'personal' ? '#c2410c' : '#0f766e',
                      }}>
                        {isSP ? <><Truck size={12} /> دفعة مورد</> : item.expense_scope === 'personal' ? 'شخصي' : 'تشغيل'}
                      </span>
                    </td>
                    <td style={{ padding: '12px 16px' }}>
                      {isSP ? (
                        <span style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', fontSize: '13px', fontWeight: 600, color: '#6d28d9' }}><Truck size={14} /> دفعات موردين</span>
                      ) : (
                        <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                          <div style={{ width: '26px', height: '26px', borderRadius: '7px', backgroundColor: `${cat.color}18`, color: cat.color, display: 'flex', alignItems: 'center', justifyContent: 'center', flexShrink: 0 }}>
                            {EXP_ICONS[cat.icon] || EXP_ICONS.circle}
                          </div>
                          <div>
                            <div style={{ fontSize: '13px', fontWeight: 600, color: cat.color }}>{cat.name}</div>
                            {item.sub_category && <span style={{ fontSize: '11px', color: '#64748b', backgroundColor: '#f8fafc', padding: '1px 6px', borderRadius: '4px', border: '1px solid #e2e8f0' }}>{item.sub_category}</span>}
                          </div>
                        </div>
                      )}
                    </td>
                    <td style={{ padding: '12px 16px', fontSize: '13px', color: '#334155', maxWidth: '260px' }}>{item.description || '—'}</td>
                    <td style={{ padding: '12px 16px' }}>
                      <span style={{ fontSize: '12px', color: '#0f766e', backgroundColor: '#f0fdfa', padding: '3px 8px', borderRadius: '6px', border: '1px solid #ccfbf1' }}>
                        {item.cash_account?.name || '—'}
                      </span>
                    </td>
                    <td style={{ padding: '12px 16px', fontWeight: 700, color: '#dc2626', fontFamily: 'monospace', whiteSpace: 'nowrap' }}>
                      {parseFloat(item.amount).toLocaleString('en-US')} <span style={{ fontSize: '10px', fontWeight: 500, color: '#94a3b8' }}>EGP</span>
                    </td>
                    <td style={{ padding: '12px 16px', textAlign: 'center' }}>
                      {isSP ? (
                        <Link to={`/suppliers-purchases?tab=payments${item.supplier_id ? `&supplier_id=${item.supplier_id}` : ''}`}
                          style={{ fontSize: '11px', color: '#7c3aed', textDecoration: 'none', padding: '4px 8px', borderRadius: '6px', border: '1px solid #ddd6fe', backgroundColor: '#faf5ff' }}>
                          المشتريات
                        </Link>
                      ) : canManage ? (
                        <div style={{ display: 'flex', gap: '4px', justifyContent: 'center' }}>
                          <button className="btn btn-secondary" style={{ padding: '4px 8px', borderRadius: '6px' }} onClick={() => openEdit(item)}><Edit size={12} /></button>
                          <button className="btn btn-secondary" style={{ padding: '4px 8px', borderRadius: '6px', color: '#dc2626' }} onClick={() => handleDelete('expense', item.id)}><Trash2 size={12} /></button>
                        </div>
                      ) : <span style={{ fontSize: '12px', color: '#94a3b8' }}>—</span>}
                    </td>
                  </tr>
                );
              })}
            </tbody>
            <tfoot>
              <tr style={{ backgroundColor: '#f8fafc' }}>
                <td colSpan={5} style={{ padding: '12px 16px', fontWeight: 700, fontSize: '13px', color: '#1e293b', borderTop: '2px solid #e2e8f0' }}>
                  إجمالي الظاهر ({filteredExpenseRows.length} حركة)
                </td>
                <td style={{ padding: '12px 16px', fontWeight: 800, fontSize: '14px', color: '#dc2626', fontFamily: 'monospace', borderTop: '2px solid #e2e8f0', whiteSpace: 'nowrap' }}>
                  {filteredExpenseRows.reduce((s, r) => s + parseFloat(r.amount || 0), 0).toLocaleString('en-US')} EGP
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

export default ExpensesTab;
