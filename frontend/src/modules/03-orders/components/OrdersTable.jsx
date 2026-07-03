import React from 'react';
import { ShoppingCart, ChevronDown, Edit2 } from 'lucide-react';
import {
  STATUS_MAP,
  monthCardStyle,
  monthHeaderStyle,
  currentMonthBadge,
  monthCountBadge,
  monthBodyStyle,
  dayCardStyle,
  tableScrollArea,
  ordersTableStyle,
  LIST_TH,
  LIST_TD,
  orderItemsCell,
  orderItemBadge,
  orderItemMoreBadge,
  confirmationBadge,
  ordersPanel,
  emptyOrdersState,
} from '../ordersConstants';
import { getOrderItemsSummary } from '../utils/orderHelpers';
import WhatsAppButton from '../WhatsAppButton';

const OrdersTable = ({
  loading,
  displayedOrders,
  groupedByMonth,
  nowMonthKey,
  openMonths,
  toggleMonth,
  todayStr,
  filterStatus,
  navigate,
  openMsgModal,
  openEdit,
}) => {
  if (loading) {
    return (
      <div style={ordersPanel}>
        {[...Array(6)].map((_, i) => <div key={i} className="skeleton" style={{ height: '56px', marginBottom: '12px', borderRadius: '12px' }} />)}
      </div>
    );
  }

  if (displayedOrders.length === 0) {
    return (
      <div style={emptyOrdersState}>
        <div style={{ width: '80px', height: '80px', borderRadius: '50%', background: 'rgba(0,0,0,0.03)', display: 'flex', alignItems: 'center', justifyContent: 'center', margin: '0 auto 20px' }}>
          <ShoppingCart size={40} style={{ opacity: 0.2 }} />
        </div>
        <p style={{ fontWeight: 800, fontSize: '18px', color: '#1e293b' }}>لا توجد طلبات للعرض</p>
        <p style={{ fontSize: '14px' }}>جرب تغيير الفلاتر أو البحث عن طلب آخر</p>
      </div>
    );
  }

  return (
    <div style={{ display: 'flex', flexDirection: 'column', gap: '14px' }}>
      {groupedByMonth.map(({ month, days }, monthIdx) => {
        const isCurrentMonth = month === nowMonthKey;
        const isOpen = openMonths[month] ?? monthIdx === 0;
        const monthLabel = new Date(month + '-01').toLocaleDateString('ar-EG', { month: 'long', year: 'numeric' });
        const monthTotal = days.reduce((s, d) => s + d.orders.length, 0);
        return (
          <div key={month} style={monthCardStyle(isCurrentMonth)}>
            <button type="button" onClick={() => toggleMonth(month)}
              style={monthHeaderStyle(isCurrentMonth)}>
              <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
                <span style={{ fontSize: '18px', fontWeight: 900, color: '#0f172a', letterSpacing: 0 }}>{monthLabel}</span>
                {isCurrentMonth && <span style={currentMonthBadge}>الشهر الحالي</span>}
              </div>
              <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
                <span style={monthCountBadge}>{monthTotal} طلب</span>
                <ChevronDown size={18} style={{ color: '#64748b', transform: isOpen ? 'rotate(0deg)' : 'rotate(-90deg)', transition: 'transform 0.3s ease' }} />
              </div>
            </button>
            {isOpen && (
              <div style={monthBodyStyle}>
                {days.map(({ day, orders: dayOrders }, dayIdx) => {
                  const isToday = day === todayStr;
                  const isFollowUpView = filterStatus === 'on_hold' || filterStatus === 'postponed_by_customer';
                  const tomorrow = new Date(); tomorrow.setDate(tomorrow.getDate() + 1);
                  const tomorrowStr = tomorrow.toISOString().slice(0, 10);
                  const dayLabel = isFollowUpView
                    ? (isToday ? '📞 متابعة اليوم' : day === tomorrowStr ? '📞 متابعة بكره' : `📞 متابعة ${new Date(day).toLocaleDateString('ar-EG', { weekday: 'long', day: 'numeric', month: 'short' })}`)
                    : (isToday ? '📅 اليوم' : new Date(day).toLocaleDateString('ar-EG', { weekday: 'long', day: 'numeric', month: 'short' }));
                  return (
                    <div key={day} style={dayCardStyle(dayIdx === 0)}>
                      <div style={{
                        padding: '11px 14px',
                        background: isToday ? '#eff6ff' : '#f8fafc',
                        fontSize: '13px',
                        fontWeight: 800,
                        color: isToday ? '#0ea5e9' : '#64748b',
                        borderBottom: '1px solid #e2e8f0',
                        display: 'flex',
                        justifyContent: 'space-between',
                        alignItems: 'center',
                      }}>
                        <span>{dayLabel}</span>
                        <span style={{ fontSize: '12px', fontWeight: 700, color: '#94a3b8' }}>{dayOrders.length} طلب</span>
                      </div>
                      <div style={tableScrollArea}>
                        <table style={ordersTableStyle}>
                          <thead>
                            <tr style={{ backgroundColor: '#f8fafc', borderBottom: '1px solid #e2e8f0' }}>
                              <th style={{ ...LIST_TH, textAlign: 'right', paddingRight: '14px', width: '16%' }}>رقم الطلب</th>
                              <th style={{ ...LIST_TH, textAlign: 'right', width: '18%' }}>العميل</th>
                              <th style={{ ...LIST_TH, textAlign: 'right', width: '23%' }}>محتويات الطلب</th>
                              <th style={{ ...LIST_TH, textAlign: 'center', width: '12%' }}>الكونفيرمشن</th>
                              <th style={{ ...LIST_TH, textAlign: 'center', width: '12%' }}>الحالة</th>
                              {(filterStatus === 'on_hold' || filterStatus === 'postponed_by_customer') && (
                                <th style={{ ...LIST_TH, textAlign: 'center', width: '6%' }}>انتظار من</th>
                              )}
                              <th style={{ ...LIST_TH, textAlign: 'center', width: '9%' }}>الإجمالي</th>
                              <th style={{ ...LIST_TH, textAlign: 'left', paddingLeft: '10px', width: '10%' }}>إجراءات</th>
                            </tr>
                          </thead>
                          <tbody>
                            {dayOrders.map(o => {
                              const st = STATUS_MAP[o.current_status] || { label: o.current_status, color: '#64748b', bg: 'rgba(0,0,0,0.05)' };
                              const orderItemsSummary = getOrderItemsSummary(o.items);
                              const hiddenItemsCount = Math.max((o.items?.length || 0) - orderItemsSummary.length, 0);
                              return (
                                <tr key={o.id} 
                                    style={{ cursor: 'pointer', backgroundColor: '#fff', borderBottom: '1px solid #f1f5f9', transition: 'background-color 0.2s ease' }} 
                                    onMouseEnter={e => e.currentTarget.style.backgroundColor = '#f4faff'}
                                    onMouseLeave={e => e.currentTarget.style.backgroundColor = '#fff'}
                                    onClick={() => navigate(`/orders/${o.id}`)}>
                                  <td style={{ ...LIST_TD, textAlign: 'right', paddingRight: '14px', width: '16%' }}>
                                    <span style={{ fontFamily: 'var(--font)', fontWeight: 800, color: '#0ea5e9', background: '#f0f9ff', padding: '6px 12px', borderRadius: '8px', fontSize: '13px', whiteSpace: 'nowrap', display: 'inline-block' }}>{o.order_number}</span>
                                  </td>
                                  <td style={{ ...LIST_TD, textAlign: 'right', width: '18%' }}>
                                    <div style={{ display: 'flex', alignItems: 'center', gap: '8px', flexWrap: 'wrap', justifyContent: 'flex-start' }}>
                                      <div style={{ fontWeight: 800, fontSize: '14px', color: '#0f172a' }}>{o.customer_name}</div>
                                      {o.customer?.is_blacklisted && (
                                        <span style={{ 
                                          backgroundColor: '#fee2e2', 
                                          color: '#dc2626', 
                                          padding: '2px 8px', 
                                          borderRadius: '6px', 
                                          fontSize: '11px', 
                                          fontWeight: 'bold', 
                                          border: '1px solid #fca5a5',
                                          display: 'inline-flex',
                                          alignItems: 'center',
                                          gap: '4px',
                                          whiteSpace: 'nowrap'
                                        }}>
                                          ⚠️ محظور
                                        </span>
                                      )}
                                      {o.message_logs_count > 0 && (
                                        <span 
                                          onClick={e => { e.stopPropagation(); openMsgModal(e, o); }}
                                          title="عرض سجل الرسايل"
                                          style={{ 
                                            backgroundColor: '#f0fdf4', 
                                            color: '#16a34a', 
                                            padding: '2px 8px', 
                                            borderRadius: '6px', 
                                            fontSize: '11px', 
                                            fontWeight: 'bold', 
                                            border: '1px solid #bbf7d0',
                                            cursor: 'pointer',
                                            display: 'inline-flex',
                                            alignItems: 'center',
                                            gap: '4px',
                                            whiteSpace: 'nowrap'
                                          }}
                                        >
                                          💬 {o.message_logs_count} رسائل
                                        </span>
                                      )}
                                    </div>
                                    <div style={{ fontSize: '12px', color: '#64748b', marginTop: '4px', fontWeight: 600, direction: 'ltr', textAlign: 'right' }}>{o.customer_phone}</div>
                                  </td>
                                  <td style={{ ...LIST_TD, textAlign: 'right', width: '23%' }}>
                                    {orderItemsSummary.length > 0 ? (
                                      <div style={orderItemsCell}>
                                        {orderItemsSummary.map((itemLabel, idx) => (
                                          <div key={`${o.id}-item-${idx}`} style={orderItemBadge}>
                                            {itemLabel}
                                          </div>
                                        ))}
                                        {hiddenItemsCount > 0 && (
                                          <div style={orderItemMoreBadge}>
                                            +{hiddenItemsCount} منتج إضافي
                                          </div>
                                        )}
                                      </div>
                                    ) : (
                                      <span style={{ fontSize: '12px', color: '#94a3b8', fontWeight: 700 }}>—</span>
                                    )}
                                  </td>
                                  <td style={{ ...LIST_TD, textAlign: 'center', width: '12%' }}>
                                    <span style={confirmationBadge(Boolean(o.owner?.name))}>
                                      {o.owner?.name || 'غير محدد'}
                                    </span>
                                  </td>
                                  <td style={{ ...LIST_TD, textAlign: 'center', width: '12%' }}>
                                    <span style={{ display: 'inline-flex', alignItems: 'center', justifyContent: 'center', backgroundColor: st.bg, color: st.color, padding: '6px 16px', borderRadius: '20px', fontSize: '13px', fontWeight: 800, whiteSpace: 'nowrap' }}>{st.label}</span>
                                    {(() => {
                                      if (o.financial_status === 'collected') {
                                        return (
                                          <div style={{ marginTop: '6px' }}>
                                            <span style={{ display: 'inline-flex', alignItems: 'center', justifyContent: 'center', backgroundColor: 'rgba(16, 185, 129, 0.1)', color: '#10b981', padding: '3px 10px', borderRadius: '8px', fontSize: '11px', fontWeight: 900, whiteSpace: 'nowrap' }}>💸 محصل</span>
                                          </div>
                                        );
                                      }
                                      if (o.financial_status === 'returned') {
                                        return (
                                          <div style={{ marginTop: '6px' }}>
                                            <span style={{ display: 'inline-flex', alignItems: 'center', justifyContent: 'center', backgroundColor: 'rgba(239, 68, 68, 0.1)', color: '#ef4444', padding: '3px 10px', borderRadius: '8px', fontSize: '11px', fontWeight: 900, whiteSpace: 'nowrap' }}>🔄 مرتجع ماليًا</span>
                                          </div>
                                        );
                                      }
                                      if (o.financial_status === 'exchanged') {
                                        return (
                                          <div style={{ marginTop: '6px' }}>
                                            <span style={{ display: 'inline-flex', alignItems: 'center', justifyContent: 'center', backgroundColor: 'rgba(15, 118, 110, 0.1)', color: '#0f766e', padding: '3px 10px', borderRadius: '8px', fontSize: '11px', fontWeight: 900, whiteSpace: 'nowrap' }}>🔄 مستبدل ماليًا</span>
                                          </div>
                                        );
                                      }
                                      return (
                                        <div style={{ marginTop: '6px' }}>
                                          <span style={{ display: 'inline-flex', alignItems: 'center', justifyContent: 'center', backgroundColor: 'rgba(100, 116, 139, 0.1)', color: '#64748b', padding: '3px 10px', borderRadius: '8px', fontSize: '11px', fontWeight: 900, whiteSpace: 'nowrap' }}>⏳ غير محصل</span>
                                        </div>
                                      );
                                    })()}
                                    {o.follow_ups?.[0]?.follow_up_at && (
                                      <div style={{ fontSize: '10px', color: '#f59e0b', fontWeight: 700, marginTop: '4px' }}>
                                        📅 {new Date(o.follow_ups[0].follow_up_at).toLocaleDateString('ar-EG', { day: 'numeric', month: 'short' })}
                                      </div>
                                    )}
                                  </td>
                                  {(filterStatus === 'on_hold' || filterStatus === 'postponed_by_customer') && (
                                    <td style={{ ...LIST_TD, textAlign: 'center', width: '6%' }}>
                                      <div style={{ fontSize: '12px', color: '#64748b', fontWeight: 700 }}>
                                        {o.follow_ups?.[0]?.created_at
                                          ? new Date(o.follow_ups[0].created_at).toLocaleDateString('ar-EG', { day: 'numeric', month: 'short' })
                                          : '—'}
                                      </div>
                                    </td>
                                  )}
                                  <td style={{ ...LIST_TD, textAlign: 'center', fontWeight: 900, fontSize: '15px', color: '#10b981', whiteSpace: 'nowrap', width: '9%' }}>
                                    <span style={{ fontSize: '12px', opacity: 0.8, marginRight: '4px' }}>EGP</span>{parseFloat(o.remaining_amount || 0).toLocaleString()}
                                  </td>
                                  <td style={{ ...LIST_TD, textAlign: 'left', paddingLeft: '10px', width: '10%' }}>
                                    <div style={{ display: 'flex', gap: '5px', justifyContent: 'flex-end', alignItems: 'center' }} onClick={e => e.stopPropagation()}>
                                      <button title="تعديل الطلب" style={{ width: '32px', height: '32px', padding: 0, borderRadius: '10px', backgroundColor: '#f0f9ff', color: '#0ea5e9', border: 'none', cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center', transition: 'all 0.2s ease', boxShadow: '0 1px 0 rgba(15, 23, 42, 0.05)' }} onMouseEnter={e => e.currentTarget.style.backgroundColor = '#e0f2fe'} onMouseLeave={e => e.currentTarget.style.backgroundColor = '#f0f9ff'} onClick={() => openEdit(o)}><Edit2 size={16} /></button>
                                      <WhatsAppButton orderId={o.id} phone={o.customer_phone} size="small" />
                                    </div>
                                  </td>
                                </tr>
                              );
                            })}
                          </tbody>
                        </table>
                      </div>
                    </div>
                  );
                })}
              </div>
            )}
          </div>
        );
      })}
    </div>
  );
};

export default OrdersTable;
