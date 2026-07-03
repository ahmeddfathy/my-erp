import React from 'react';
import {
  ChevronDown as defaultChevronDown,
  ChevronRight as defaultChevronRight,
  Edit as defaultEdit,
  Trash2 as defaultTrash2
} from 'lucide-react';
import useDragScroll from '../hooks/useDragScroll';
import { getStatusStyle as defaultGetStatusStyle } from '../accountingUtils';

const DailyCollectionsTable = ({
  items,
  expandedHistory,
  setExpandedHistory,
  canRecordCollection,
  setCollectionForm,
  setModalMode,
  setEditId,
  setModalError,
  setShowModal,
  handleVoidCollection,
  getStatusStyle = defaultGetStatusStyle,
  ChevronDown = defaultChevronDown,
  ChevronRight = defaultChevronRight,
  Edit = defaultEdit,
  Trash2 = defaultTrash2,
}) => {
  const drag = useDragScroll();

  return (
    <div
      ref={drag.ref}
      onMouseDown={drag.onMouseDown}
      onMouseLeave={drag.onMouseLeave}
      onMouseUp={drag.onMouseUp}
      onMouseMove={drag.onMouseMove}
      style={{ overflowX: 'auto', borderRadius: '10px', border: '1px solid #e2e8f0', marginTop: '8px', ...drag.style }}
    >
      <table style={{ width: '100%', borderCollapse: 'collapse' }}>
        <thead>
          <tr style={{ background: 'linear-gradient(135deg,#0f172a,#1e293b)' }}>
            <th style={{ width: '36px', background: 'transparent' }} />
            {['الوقت','الأوردر','العميل / المحافظة','نوع الحركة','المحصّل','شحن الشركة الفعلي','الحالة','معتمد بواسطة','الإجراءات'].map((h,i)=>(
              <th key={i} style={{ padding: '10px 14px', textAlign: 'right', fontSize: '12px', fontWeight: 700, color: '#94a3b8', whiteSpace: 'nowrap', borderBottom: 'none', background: 'transparent' }}>{h}</th>
            ))}
          </tr>
        </thead>
        <tbody>
          {items.map((item, idx) => {
            const st = getStatusStyle(item.financial_status || item.status);
            const diff = parseFloat(item.shipping_cost_diff || 0);
            const ord = item.order || {};
            const mv = (() => {
              const isCustomerReturnMovement = ord.movement_type === 'return' && ord.current_status !== 'return_requested';
              const isDeliveryReturn = !isCustomerReturnMovement && ord.movement_type !== 'exchange' && ord.current_status === 'returned';
              const isShippingFailure = (ord.movement_type === 'normal' || ord.movement_type === 'exchange') && ['failed_shipping', 'returned'].includes(ord.current_status);
              const isReturnMovement = isCustomerReturnMovement || isDeliveryReturn || ['return_completed', 'refunded'].includes(ord.current_status);
              const isExchangeMovement = (ord.movement_type === 'exchange' && ord.current_status !== 'exchange_requested') || ['exchanged', 'exchange_completed'].includes(ord.current_status);
              const movementOutcome = ord.movement_outcome
                || (['return_completed', 'refunded', 'exchange_completed', 'exchanged', 'delivered'].includes(ord.current_status) ? 'success' : null)
                || (['failed_shipping', 'returned'].includes(ord.current_status) ? 'failed' : null);

              if (isExchangeMovement && ['failed_shipping', 'returned', 'replacement_failed'].includes(ord.current_status)) {
                return { label: 'فشل الاستبدال', bg: '#fee2e2', color: '#be123c' };
              }
              if (isDeliveryReturn || isShippingFailure) {
                return { label: 'العميل لم يستلم', bg: '#fee2e2', color: '#be123c' };
              }
              if (!isReturnMovement && !isExchangeMovement) {
                return { label: 'بيع تم تسليمه', bg: '#dcfce7', color: '#15803d' };
              }
              const movementName = isReturnMovement ? 'استرجاع' : 'استبدال';
              if (movementOutcome === 'success') {
                return { label: `${movementName} ناجح`, bg: '#dcfce7', color: '#15803d' };
              }
              if (movementOutcome === 'failed') {
                return { label: movementName === 'استبدال' ? 'فشل الاستبدال' : 'فشل الاسترجاع', bg: '#fee2e2', color: '#be123c' };
              }
              return { label: movementName, bg: '#fef3c7', color: '#d97706' };
            })();
            const isExpH = expandedHistory.has(item.id);
            const toggleExpH = () => setExpandedHistory((s) => { const n = new Set(s); isExpH ? n.delete(item.id) : n.add(item.id); return n; });
            // financial breakdown for history
            const hItems = ord.items || [];
            const hSellTotal = hItems.reduce((s, i) => s + parseFloat(i.unit_price || 0) * (i.qty || 1), 0);
            const hCostTotal = hItems.reduce((s, i) => s + parseFloat(i.unit_cost || i.variant?.cost_price || 0) * (i.qty || 1), 0);
            const hCustomerShipping = parseFloat(ord.shipping_cost || 0);
            const hActualShipping = parseFloat(item.shipping_cost || 0);
            const hCollectedFromCustomer = parseFloat(item.collected_amount || 0);
            const hRequestedCod = item.gross_cod_amount !== null && item.gross_cod_amount !== undefined
              ? parseFloat(item.gross_cod_amount)
              : parseFloat(ord.remaining_amount || 0);
            const hNetCollected = item.net_collected_amount !== null && item.net_collected_amount !== undefined
              ? parseFloat(item.net_collected_amount)
              : null;
            const hProfit = hCollectedFromCustomer - hCostTotal - hActualShipping;

            return (
              <React.Fragment key={item.id}>
                <tr
                  style={{
                    backgroundColor: idx % 2 === 0 ? '#fff' : '#fafafa',
                    borderBottom: isExpH ? 'none' : '1px solid #f1f5f9',
                    cursor: drag.style.cursor,
                  }}
                  onClick={toggleExpH}
                >
                  <td style={{ padding: '10px 10px', textAlign: 'center', width: '36px', color: '#64748b', cursor: 'pointer' }}>
                    {isExpH ? <ChevronDown size={15}/> : <ChevronRight size={15}/>}
                  </td>
                  <td style={{ padding: '10px 14px', fontSize: '12px', color: '#64748b', whiteSpace: 'nowrap' }}>
                    {item.created_at ? new Date(item.created_at).toLocaleTimeString('ar-EG', { hour: '2-digit', minute: '2-digit' }) : '—'}
                  </td>
                  <td style={{ padding: '10px 14px' }}>
                    <div style={{ fontFamily: 'var(--font-mono)', fontWeight: 700, color: '#4338ca', background: '#eef2ff', padding: '3px 8px', borderRadius: '6px', fontSize: '13px', display: 'inline-block' }}>{ord.order_number || `#${item.order_id}`}</div>
                    {ord.shipping_company?.name && <div style={{ fontSize: '11px', color: '#64748b', marginTop: '2px' }}>{ord.shipping_company.name}</div>}
                    {ord.shipping_settlement?.waybill_number && (
                      <div style={{ fontSize: '11px', color: '#16a34a', fontWeight: 700, marginTop: '3px', fontFamily: 'monospace', cursor: 'pointer' }}>
                        📄 {ord.shipping_settlement.waybill_number}
                      </div>
                    )}
                  </td>
                  <td style={{ padding: '10px 14px' }}>
                    <div style={{ fontWeight: 600, fontSize: '13px' }}>{ord.customer_name || '—'}</div>
                    {ord.governorate && <div style={{ fontSize: '11px', color: '#64748b' }}>{ord.governorate}</div>}
                  </td>
                  <td style={{ padding: '10px 14px' }}>
                    <span style={{ display: 'inline-flex', alignItems: 'center', gap: '4px', padding: '3px 10px', borderRadius: '6px', fontSize: '12px', fontWeight: 700, backgroundColor: mv.bg, color: mv.color }}>{mv.label}</span>
                  </td>
                  <td style={{ padding: '10px 14px', fontFamily: 'monospace', whiteSpace: 'nowrap' }}>
                    <div style={{ fontWeight: 800, color: '#16a34a' }}>{hCollectedFromCustomer.toLocaleString('en-US')} EGP</div>
                    <div style={{ fontSize: '11px', color: '#64748b', fontFamily: 'inherit', fontWeight: 600 }}>مطلوب: {hRequestedCod.toLocaleString('en-US')} EGP</div>
                    {hNetCollected !== null && <div style={{ fontSize: '11px', color: '#4f46e5', fontFamily: 'inherit', fontWeight: 600 }}>صافي الشركة: {hNetCollected.toLocaleString('en-US')} EGP</div>}
                  </td>
                  <td style={{ padding: '10px 14px', fontFamily: 'monospace', fontSize: '12px', color: '#475569', whiteSpace: 'nowrap' }}>
                    {hActualShipping > 0 ? `${hActualShipping.toLocaleString('en-US')} EGP` : '—'}
                    {diff !== 0 && <span style={{ fontSize: '11px', color: diff > 0 ? '#dc2626' : '#16a34a', marginRight: '4px' }}>({diff > 0 ? '+' : ''}{diff.toFixed(1)})</span>}
                  </td>
                  <td style={{ padding: '10px 14px' }}>
                    {(() => {
                      const isReturned = (item.financial_status === 'returned' || item.status === 'returned' || ['returned', 'return_completed', 'refunded', 'not_delivered_return'].includes(ord.current_status));
                      const receivedText = isReturned ? 'لم يستلم' : 'استلم';
                      const receivedBg = isReturned ? 'rgba(239, 68, 68, 0.1)' : 'rgba(16, 185, 129, 0.1)';
                      const receivedColor = isReturned ? '#ef4444' : '#10b981';
                      return (
                        <span style={{ backgroundColor: receivedBg, color: receivedColor, padding: '4px 12px', borderRadius: '20px', fontSize: '12px', fontWeight: 700 }}>
                          {receivedText}
                        </span>
                      );
                    })()}
                  </td>
                  <td style={{ padding: '10px 14px', fontSize: '12px', color: '#64748b' }}>{item.approver?.name || '—'}</td>
                  <td style={{ padding: '10px 10px', textAlign: 'center', cursor: 'pointer' }} onClick={(e) => e.stopPropagation()}>
                    {canRecordCollection && (
                      <div style={{ display: 'flex', gap: '4px', justifyContent: 'center' }}>
                        <button className="btn btn-secondary" style={{ padding: '4px 8px', borderRadius: '6px', fontSize: '11px', cursor: 'pointer' }}
                          onClick={() => { setCollectionForm({ order_id: item.order_id || '', financial_status: item.financial_status || 'collected', collected_amount: item.collected_amount || '', shipping_cost: item.shipping_cost || '', notes: item.notes || '', cash_account_id: item.cash_account_id ? String(item.cash_account_id) : '' }); setModalMode('edit'); setEditId(item.id); setModalError(''); setShowModal(true); }}>
                          <Edit size={12} />
                        </button>
                        <button className="btn btn-secondary" style={{ padding: '4px 8px', borderRadius: '6px', fontSize: '11px', color: '#dc2626', cursor: 'pointer' }}
                          onClick={() => handleVoidCollection(item)}>
                          <Trash2 size={12} />
                        </button>
                      </div>
                    )}
                  </td>
                </tr>
                {isExpH && (
                  <tr style={{ backgroundColor: '#f8fafc' }}>
                    <td colSpan={10} style={{ padding: '0 14px 16px 48px', borderBottom: '2px solid #e2e8f0', cursor: 'default' }} onClick={(e) => e.stopPropagation()}>
                      <div style={{ display: 'grid', gridTemplateColumns: '1fr 280px', gap: '16px', paddingTop: '12px' }}>
                        {/* items */}
                        <div>
                          <div style={{ fontSize: '12px', fontWeight: 700, color: '#475569', marginBottom: '8px' }}>عناصر الأوردر</div>
                          <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: '12px' }}>
                            <thead>
                              <tr style={{ backgroundColor: '#f1f5f9' }}>
                                {['المنتج','الكود','الكمية','سعر البيع','التكلفة','إجمالي البيع','إجمالي التكلفة'].map((h,i)=>(
                                  <th key={i} style={{ padding: '6px 10px', textAlign: 'right', fontWeight: 700, color: '#64748b', whiteSpace: 'nowrap', borderBottom: '1px solid #e2e8f0', background: 'transparent' }}>{h}</th>
                                ))}
                              </tr>
                            </thead>
                            <tbody>
                              {hItems.length === 0 ? (
                                <tr><td colSpan={7} style={{ padding: '12px', textAlign: 'center', color: '#94a3b8' }}>لا توجد عناصر</td></tr>
                              ) : hItems.map((hi, hii) => {
                                const attrs = [hi.variant?.color, hi.variant?.size].filter(Boolean).join(' / ');
                                return (
                                  <tr key={hi.id} style={{ borderBottom: '1px solid #f1f5f9', backgroundColor: hii % 2 === 0 ? '#fff' : '#f8fafc' }}>
                                    <td style={{ padding: '7px 10px', fontWeight: 600 }}>{hi.variant?.product?.name || '—'}{attrs && <span style={{ fontSize: '11px', color: '#94a3b8', marginRight: '4px' }}>({attrs})</span>}</td>
                                    <td style={{ padding: '7px 10px', color: '#64748b', fontFamily: 'monospace', fontSize: '11px' }}>{hi.variant?.sku || '—'}</td>
                                    <td style={{ padding: '7px 10px', textAlign: 'center', fontWeight: 700 }}>{hi.qty}</td>
                                    <td style={{ padding: '7px 10px', color: '#0284c7', fontFamily: 'monospace' }}>{parseFloat(hi.unit_price || 0).toLocaleString('en-US')}</td>
                                    <td style={{ padding: '7px 10px', color: '#7c3aed', fontFamily: 'monospace' }}>{(() => { const uc = parseFloat(hi.unit_cost || hi.variant?.cost_price || 0); return uc > 0 ? uc.toLocaleString('en-US') : <span style={{ color: '#cbd5e1' }}>—</span>; })()}</td>
                                    <td style={{ padding: '7px 10px', fontWeight: 700, color: '#16a34a', fontFamily: 'monospace' }}>{(parseFloat(hi.unit_price || 0) * hi.qty).toLocaleString('en-US')}</td>
                                    <td style={{ padding: '7px 10px', fontWeight: 700, color: '#7c3aed', fontFamily: 'monospace' }}>{(() => { const uc = parseFloat(hi.unit_cost || hi.variant?.cost_price || 0); return uc > 0 ? (uc * hi.qty).toLocaleString('en-US') : <span style={{ color: '#cbd5e1' }}>—</span>; })()}</td>
                                  </tr>
                                );
                              })}
                            </tbody>
                            <tfoot>
                              <tr style={{ backgroundColor: '#f8fafc', borderTop: '2px solid #e2e8f0' }}>
                                <td colSpan={5} style={{ padding: '7px 10px', fontWeight: 700, color: '#475569' }}>الإجمالي</td>
                                <td style={{ padding: '7px 10px', fontWeight: 800, color: '#16a34a', fontFamily: 'monospace' }}>{hSellTotal.toLocaleString('en-US')}</td>
                                <td style={{ padding: '7px 10px', fontWeight: 800, color: '#7c3aed', fontFamily: 'monospace' }}>{hCostTotal > 0 ? hCostTotal.toLocaleString('en-US') : '—'}</td>
                              </tr>
                            </tfoot>
                          </table>
                        </div>
                        {/* financial summary */}
                        <div style={{ backgroundColor: '#fff', borderRadius: '10px', border: '1px solid #e2e8f0', padding: '14px', fontSize: '13px' }}>
                          <div style={{ fontWeight: 700, color: '#475569', marginBottom: '10px', fontSize: '12px' }}>التفكيك المالي</div>
                          {[
                            { label: 'إجمالي البضاعة (بيع)', value: hSellTotal, color: '#0284c7' },
                            { label: 'شحن العميل', value: hCustomerShipping, color: '#0284c7' },
                            null,
                            { label: 'إجمالي الفاتورة', value: parseFloat(ord.total_amount || 0), color: '#1e293b', bold: true },
                            parseFloat(ord.discount_amount || 0) > 0 ? { label: 'خصم', value: -parseFloat(ord.discount_amount), color: '#dc2626' } : null,
                            parseFloat(ord.deposit_amount || 0) > 0 ? { label: 'عربون مدفوع', value: -parseFloat(ord.deposit_amount), color: '#d97706' } : null,
                            null,
                            { label: 'COD المطلوب تحصيله', value: hRequestedCod, color: '#0284c7', bold: true },
                            { label: 'تم تحصيله من العميل', value: hCollectedFromCustomer, color: '#16a34a', bold: true },
                            hNetCollected !== null ? { label: 'صافي شركة الشحن', value: hNetCollected, color: hNetCollected >= 0 ? '#16a34a' : '#dc2626', bold: true } : null,
                            null,
                            { label: 'التكلفة الإجمالية', value: hCostTotal, color: '#7c3aed' },
                            { label: 'شحن الشركة الفعلي', value: hActualShipping, color: '#7c3aed' },
                            null,
                            { label: 'هامش الربح الفعلي', value: hProfit, color: hProfit >= 0 ? '#16a34a' : '#dc2626', bold: true },
                          ].filter((r) => r !== undefined).map((row, ri) => row === null ? (
                            <div key={ri} style={{ borderTop: '1px solid #f1f5f9', margin: '6px 0' }} />
                          ) : (
                            <div key={ri} style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '3px 0' }}>
                              <span style={{ color: '#64748b', fontSize: '12px' }}>{row.label}</span>
                              <span style={{ fontFamily: 'monospace', fontWeight: row.bold ? 800 : 600, color: row.color, fontSize: row.bold ? '13px' : '12px' }}>
                                {row.value < 0 ? '-' : ''}{Math.abs(row.value).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} EGP
                              </span>
                            </div>
                          ))}
                        </div>
                      </div>
                    </td>
                  </tr>
                )}
              </React.Fragment>
            );
          })}
        </tbody>
      </table>
    </div>
  );
};

export default DailyCollectionsTable;
