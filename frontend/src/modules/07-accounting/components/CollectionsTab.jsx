import React, { useState } from 'react';
import {
  ChevronDown, ChevronRight, Wallet, DollarSign, Truck, RefreshCw,
  TrendingDown, Filter, X, Lock, FileSpreadsheet, History
} from 'lucide-react';
import useDragScroll from '../hooks/useDragScroll';
import { getOrderStatusStyle } from '../accountingUtils';
import StatCard from '../../../components/StatCard';
import ShippingImportModal, { ShippingImportHistory } from '../../05-shipping/ShippingImportModal';
import DailyCollectionsTable from './DailyCollectionsTable';

const CollectionsTab = ({
  showSettlementImport,
  setShowSettlementImport,
  canRecordCollection,
  pendingCollections,
  pendingStats,
  filteredPending,
  collectionsSubTab,
  setCollectionsSubTab,
  pendingCollectionsTotal,
  collections,
  collFilterCompany,
  setCollFilterCompany,
  collFilterType,
  setCollFilterType,
  pendingShippingCompanies,
  expandedOrders,
  setExpandedOrders,
  setCollectionForm,
  setModalMode,
  setShowModal,
  pendingCollectionsHasMore,
  loadingMorePending,
  handleLoadMorePending,
  groupedCollections,
  expandedDates,
  setExpandedDates,
  expandedHistory,
  setExpandedHistory,
  setEditId,
  setModalError,
  handleVoidCollection,
  fetchAll,
}) => {
  const [showImportHistory, setShowImportHistory] = useState(false);
  const pendingDrag = useDragScroll();
  const historyDrag = useDragScroll();

  const mvBadge = { normal: { label: 'شحن عادي', bg: '#dcfce7', color: '#16a34a' }, exchange: { label: 'استبدال', bg: '#dbeafe', color: '#1d4ed8' }, return: { label: 'استرجاع', bg: '#fef3c7', color: '#d97706' } };

  return (
    <div>
      {showSettlementImport && (
        <ShippingImportModal
          onClose={() => setShowSettlementImport(false)}
          onImported={() => { fetchAll(); }}
          allowedTemplates={['financial']}
        />
      )}
      {showImportHistory && (
        <ShippingImportHistory
          open={showImportHistory}
          onClose={() => setShowImportHistory(false)}
          importTypes="financial_settlement"
        />
      )}
      {canRecordCollection && (
        <div style={{ display: 'flex', justifyContent: 'flex-end', marginBottom: '16px', gap: '8px' }}>
          <button className="btn btn-secondary" onClick={() => setShowImportHistory(true)} style={{ display: 'inline-flex', alignItems: 'center', gap: '8px' }}>
            <History size={16} /> سجل الاستيرادات
          </button>
          <button className="btn btn-secondary" onClick={() => setShowSettlementImport(true)} style={{ display: 'inline-flex', alignItems: 'center', gap: '8px' }}>
            <FileSpreadsheet size={16} /> استيراد الدورة المالية
          </button>
        </div>
      )}
      {/* ── Summary widgets ── */}
      {pendingCollections.length > 0 && (
        <div className="stats-grid" style={{ marginBottom: '16px', display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))', gap: '16px' }}>
          <StatCard 
            label="إجمالي المتبقي للتحصيل" 
            value={`${(pendingStats.total_remaining_overall || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} EGP`} 
            color="#16a34a" 
            icon={<Wallet size={22}/>} 
          />
          <StatCard 
            label="مدفوع شركة الشحن (Paid)" 
            value={(
              <div style={{ display: 'flex', flexDirection: 'column', gap: '4px' }}>
                <span style={{ fontSize: '28px', fontWeight: 900 }}>
                  {(pendingStats.paid_by_shipping_company_amount || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} EGP
                </span>
                <span style={{ fontSize: '11px', fontWeight: 700, color: '#047857', backgroundColor: '#d1fae5', padding: '2px 8px', borderRadius: '12px', width: 'fit-content' }}>
                  {pendingStats.paid_by_shipping_company_count || 0} أوردر جاهز للاعتماد
                </span>
              </div>
            )}
            color="#057857" 
            icon={<DollarSign size={22}/>} 
          />
          <StatCard 
            label="إجمالي شحن العملاء" 
            value={`${filteredPending.reduce((s,o)=>s+parseFloat(o.shipping_cost||0),0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} EGP`} 
            color="#0284c7" 
            icon={<Truck size={22}/>} 
          />
          <StatCard 
            label="أوردرات استبدال" 
            value={filteredPending.filter(o=>o.movement_type==='exchange').length} 
            color="#7c3aed" 
            icon={<RefreshCw size={22}/>} 
          />
          <StatCard 
            label="أوردرات استرجاع" 
            value={filteredPending.filter(o=>o.movement_type==='return').length} 
            color="#d97706" 
            icon={<TrendingDown size={22}/>} 
          />
        </div>
      )}

      <div style={{ display: 'flex', gap: '8px', marginBottom: '16px', padding: '6px', backgroundColor: '#f8fafc', border: '1px solid #e2e8f0', borderRadius: '12px', width: 'fit-content' }}>
        {[
          { id: 'pending', label: 'معلقة', count: pendingCollectionsTotal, color: '#d97706' },
          { id: 'approved', label: 'معتمدة', count: collections.length, color: '#16a34a' },
        ].map((tab) => {
          const active = collectionsSubTab === tab.id;
          return (
            <button
              key={tab.id}
              type="button"
              onClick={() => setCollectionsSubTab(tab.id)}
              style={{
                border: 'none',
                borderRadius: '9px',
                padding: '8px 12px',
                cursor: 'pointer',
                display: 'inline-flex',
                alignItems: 'center',
                gap: '8px',
                backgroundColor: active ? tab.color : 'transparent',
                color: active ? '#fff' : '#475569',
                fontWeight: 800,
                fontSize: '13px',
                boxShadow: active ? '0 10px 24px rgba(15,23,42,0.12)' : 'none',
              }}
            >
              <span>{tab.label}</span>
              <span style={{ minWidth: '24px', height: '22px', padding: '0 7px', borderRadius: '999px', display: 'inline-flex', alignItems: 'center', justifyContent: 'center', backgroundColor: active ? 'rgba(255,255,255,0.2)' : '#e2e8f0', color: active ? '#fff' : '#334155', fontFamily: 'monospace', fontWeight: 900 }}>
                {tab.count}
              </span>
            </button>
          );
        })}
      </div>

      {/* ── Filters ── */}
      {collectionsSubTab === 'pending' && <div style={{ display: 'flex', gap: '10px', flexWrap: 'wrap', alignItems: 'flex-end', marginBottom: '16px', padding: '12px 16px', backgroundColor: '#f8fafc', borderRadius: '12px', border: '1px solid #e2e8f0' }}>
        <span style={{ fontSize: '13px', fontWeight: 700, color: '#334155', display: 'flex', alignItems: 'center', gap: '6px', marginLeft: 'auto' }}><Filter size={15}/> تصفية التحصيلات</span>
        <div style={{ display: 'flex', flexDirection: 'column', gap: '3px' }}>
          <span style={{ fontSize: '11px', fontWeight: 700, color: '#64748b' }}>شركة الشحن</span>
          <select className="input-field" style={{ margin: 0, minWidth: '150px' }} value={collFilterCompany} onChange={(e) => setCollFilterCompany(e.target.value)}>
            <option value="">كل الشركات</option>
            {pendingShippingCompanies.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
          </select>
        </div>
        <div style={{ display: 'flex', flexDirection: 'column', gap: '3px' }}>
          <span style={{ fontSize: '11px', fontWeight: 700, color: '#64748b' }}>نوع الحركة</span>
          <select className="input-field" style={{ margin: 0, minWidth: '130px' }} value={collFilterType} onChange={(e) => setCollFilterType(e.target.value)}>
            <option value="">كل الأنواع</option>
            <option value="normal">شحن عادي</option>
            <option value="exchange">استبدال</option>
            <option value="return">استرجاع</option>
          </select>
        </div>
        {(collFilterCompany || collFilterType) && (
          <button className="btn btn-secondary" style={{ fontSize: '12px', color: '#dc2626' }} onClick={() => { setCollFilterCompany(''); setCollFilterType(''); }}><X size={13}/> مسح</button>
        )}
      </div>}

      {/* ── Pending orders table ── */}
      {collectionsSubTab === 'pending' && pendingCollections.length > 0 && (
        <div style={{ marginBottom: '24px' }}>
          <div style={{ fontSize: '13px', fontWeight: 700, color: '#92400e', backgroundColor: '#fef3c7', border: '1px solid #fde68a', borderRadius: '8px 8px 0 0', padding: '10px 16px', display: 'flex', alignItems: 'center', gap: '8px' }}>
            <Wallet size={15} color="#d97706" />
            {filteredPending.length} أوردر ظاهر ينتظر اعتماد المحاسب (من إجمالي {pendingCollectionsTotal})
            {(collFilterCompany || collFilterType) && pendingCollections.length !== filteredPending.length && <span style={{ fontWeight: 400, opacity: 0.7 }}>({filteredPending.length} مفلتر)</span>}
          </div>
          <div
            ref={pendingDrag.ref}
            onMouseDown={pendingDrag.onMouseDown}
            onMouseLeave={pendingDrag.onMouseLeave}
            onMouseUp={pendingDrag.onMouseUp}
            onMouseMove={pendingDrag.onMouseMove}
            style={{ overflowX: 'auto', border: '1px solid #fde68a', borderTop: 'none', borderRadius: '0 0 8px 8px', ...pendingDrag.style }}
          >
            {filteredPending.length === 0 ? (
              <div style={{ textAlign: 'center', padding: '32px', color: '#94a3b8', fontSize: '13px' }}>لا توجد أوردرات تطابق الفلاتر المحددة</div>
            ) : (
              <table style={{ width: '100%', borderCollapse: 'collapse' }}>
                <thead>
                  <tr style={{ backgroundColor: '#92400e' }}>
                    <th style={{ width: '36px', background: 'transparent' }} />
                    {['الأوردر','شركة الشحن','الحركة المالية','العميل / المحافظة','شحن العميل','حالة دفع شركة الشحن','تم تحصيله من العميل','المطلوب تحصيله من العميل','صافي مستحق من شركة الشحن','الإجراء'].map((h,i)=>(
                      <th key={i} style={{ padding: '10px 12px', textAlign: 'right', fontSize: '12px', fontWeight: 700, color: '#ffffff', whiteSpace: 'nowrap', borderBottom: '1px solid rgba(255,255,255,0.15)', background: 'transparent' }}>{h}</th>
                    ))}
                  </tr>
                </thead>
                <tbody>
                  {filteredPending.map((o, idx) => {
                    const mv = (() => {
                      const isCustomerReturnMovement = o.movement_type === 'return' && o.current_status !== 'return_requested';
                      const isDeliveryReturn = !isCustomerReturnMovement && o.movement_type !== 'exchange' && o.current_status === 'returned';
                      const isShippingFailure = (o.movement_type === 'normal' || o.movement_type === 'exchange') && ['failed_shipping', 'returned'].includes(o.current_status);
                      const isReturnMovement = isCustomerReturnMovement || isDeliveryReturn || ['return_completed', 'refunded'].includes(o.current_status);
                      const isExchangeMovement = (o.movement_type === 'exchange' && o.current_status !== 'exchange_requested') || ['exchanged', 'exchange_completed'].includes(o.current_status);
                      const movementOutcome = o.movement_outcome
                        || (['return_completed', 'refunded', 'exchange_completed', 'exchanged', 'delivered'].includes(o.current_status) ? 'success' : null)
                        || (['failed_shipping', 'returned'].includes(o.current_status) ? 'failed' : null);

                      if (isExchangeMovement && ['failed_shipping', 'returned', 'replacement_failed'].includes(o.current_status)) {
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
                    const isExpanded = expandedOrders.has(o.id);
                    const toggleExpand = (e) => { e.stopPropagation(); setExpandedOrders((s) => { const n = new Set(s); isExpanded ? n.delete(o.id) : n.add(o.id); return n; }); };
                    // financial breakdown
                    const items = o.items || [];
                    const itemsSellTotal = items.reduce((s, i) => s + parseFloat(i.unit_price || 0) * (i.qty || 1), 0);
                    const itemsCostTotal = items.reduce((s, i) => s + parseFloat(i.unit_cost || i.variant?.cost_price || 0) * (i.qty || 1), 0);
                    const settlement = o.shipping_settlement || {};
                    const settlementNet = settlement.net_value !== null && settlement.net_value !== undefined ? parseFloat(settlement.net_value) : null;
                    const settlementFees = settlement.total_fees !== null && settlement.total_fees !== undefined ? parseFloat(settlement.total_fees) : null;
                    const hasFinancialSettlement = settlementFees !== null || settlementNet !== null || Boolean(settlement.cashout_id || settlement.reconciled_at);
                    const carrierCollectedCod = settlement.cod !== null && settlement.cod !== undefined ? parseFloat(settlement.cod) : null;
                    const requestedCod = parseFloat(o.remaining_amount || 0);
                    
                    const defaultFinancialStatus = ['returned', 'return_requested', 'return_completed', 'refunded'].includes(o.current_status) || o.movement_type === 'return' ? 'returned' : 'collected';
                    const suggestedAmount = defaultFinancialStatus === 'returned' ? 0 : (hasFinancialSettlement && carrierCollectedCod !== null ? Math.max(0, carrierCollectedCod) : null);
                    const customerShipping = parseFloat(o.shipping_cost || 0);
                    const actualShipping = settlementFees ?? customerShipping;
                    const grossProfit = suggestedAmount !== null ? suggestedAmount - itemsCostTotal - actualShipping : null;
                    const orderStatus = getOrderStatusStyle(o.current_status);
                    const shippingCompanyName = settlement.shipping_company?.name || o.shipping_company?.name || '—';
                    const totalAmount = parseFloat(o.total_amount || 0);
                    const discountAmount = parseFloat(o.discount_amount || 0);
                    const depositAmount = parseFloat(o.deposit_amount || 0);
                    const displayedNet = settlementNet !== null ? settlementNet : (defaultFinancialStatus === 'returned' ? -parseFloat(o.shipping_cost || 0) : null);
                    const rowBg = idx % 2 === 0 ? '#fff' : '#fffbeb';
                    return (
                      <React.Fragment key={o.id}>
                        <tr style={{ backgroundColor: rowBg, borderBottom: isExpanded ? 'none' : '1px solid #fef9c3', cursor: pendingDrag.style.cursor }} >
                          {/* expand toggle */}
                          <td style={{ padding: '10px 8px', textAlign: 'center', width: '36px', cursor: 'pointer' }} onClick={toggleExpand}>
                            <span style={{ color: '#92400e', display: 'inline-flex', alignItems: 'center' }}>
                              {isExpanded ? <ChevronDown size={16}/> : <ChevronRight size={16}/>}
                            </span>
                          </td>
                          {/* 1. الأوردر */}
                          <td style={{ padding: '10px 12px', whiteSpace: 'nowrap' }}>
                            <div style={{ fontFamily: 'var(--font-mono)', fontWeight: 700, color: '#4338ca', background: '#eef2ff', padding: '3px 8px', borderRadius: '6px', fontSize: '13px', display: 'inline-block' }}>{o.order_number}</div>
                            {settlement.waybill_number && (
                              <div style={{ fontSize: '11px', color: '#16a34a', fontWeight: 700, marginTop: '3px', fontFamily: 'monospace' }}>
                                📄 {settlement.waybill_number}
                              </div>
                            )}
                            {settlement.cashout_id && <div style={{ fontSize: '11px', color: '#64748b', marginTop: '3px' }}>Cashout: {settlement.cashout_id}</div>}
                          </td>
                          {/* 2. شركة الشحن */}
                          <td style={{ padding: '10px 12px', fontWeight: 700, color: '#334155', whiteSpace: 'nowrap' }}>
                            {shippingCompanyName}
                          </td>
                          {/* 3. الحركة المالية */}
                          <td style={{ padding: '10px 12px' }}>
                            <span style={{ display: 'inline-flex', alignItems: 'center', gap: '4px', padding: '3px 10px', borderRadius: '6px', fontSize: '12px', fontWeight: 700, backgroundColor: mv.bg, color: mv.color }}>{mv.label}</span>
                          </td>
                          {/* 4. العميل / المحافظة */}
                          <td style={{ padding: '10px 12px' }}>
                            <div style={{ fontWeight: 600, fontSize: '13px' }}>{o.customer_name || '—'}</div>
                            {o.governorate && <div style={{ fontSize: '11px', color: '#64748b' }}>{o.governorate}</div>}
                          </td>
                          {/* 5. شحن العميل */}
                          <td style={{ padding: '10px 12px', fontWeight: 700, color: '#0284c7', fontFamily: 'monospace', whiteSpace: 'nowrap' }}>
                            {customerShipping.toLocaleString('en-US')} EGP
                          </td>
                          {/* 6. حالة دفع شركة الشحن */}
                          <td style={{ padding: '10px 12px', whiteSpace: 'nowrap' }}>
                            {String(settlement.payment_status || '').toLowerCase() === 'paid' ? (
                              <>
                                <div style={{ fontSize: '12px', fontWeight: 800, color: '#047857' }}>دفعت شركة الشحن</div>
                                <div style={{ fontSize: '10px', color: '#64748b', marginTop: '2px' }}>جاهز لاعتماد التحصيل</div>
                              </>
                            ) : (
                              <div style={{ fontSize: '12px', fontWeight: 700, color: '#d97706' }}>
                                {settlement.payment_status ? `الحالة: ${settlement.payment_status}` : 'لم يُسجّل الدفع بعد'}
                              </div>
                            )}
                            {settlement.paid_at && <div style={{ fontSize: '10px', color: '#64748b', marginTop: '2px' }}>{settlement.paid_at}</div>}
                          </td>
                          {/* 7. تم تحصيله من العميل */}
                          <td style={{ padding: '10px 12px', fontWeight: 800, color: suggestedAmount === null ? '#94a3b8' : (defaultFinancialStatus === 'returned' ? '#94a3b8' : '#16a34a'), fontFamily: 'monospace', whiteSpace: 'nowrap' }}>
                            {suggestedAmount === null ? '—' : `${suggestedAmount.toLocaleString('en-US')} EGP`}
                            {suggestedAmount === null && defaultFinancialStatus !== 'returned' && <div style={{ fontSize: '11px', color: '#d97706', fontFamily: 'inherit', fontWeight: 600 }}>بانتظار شيت شركة الشحن</div>}
                          </td>
                          {/* 8. المطلوب تحصيله من العميل */}
                          <td style={{ padding: '10px 12px', fontWeight: 800, color: '#0284c7', fontFamily: 'monospace', whiteSpace: 'nowrap' }}>
                            {requestedCod.toLocaleString('en-US')} EGP
                          </td>
                          {/* 9. صافي مستحق من شركة الشحن */}
                          <td style={{ padding: '10px 12px', fontWeight: 700, color: displayedNet === null ? '#94a3b8' : displayedNet > 0 ? '#16a34a' : displayedNet < 0 ? '#dc2626' : '#94a3b8', fontFamily: 'monospace', whiteSpace: 'nowrap' }}>
                            {displayedNet === null ? '—' : `${displayedNet.toLocaleString('en-US')} EGP`}
                            {displayedNet === null && <div style={{ fontSize: '11px', color: '#d97706', fontFamily: 'inherit', fontWeight: 600 }}>بانتظار تسوية شركة الشحن</div>}
                            {defaultFinancialStatus === 'returned' && <div style={{ fontSize: '11px', color: '#dc2626', fontFamily: 'inherit', fontWeight: 600 }}>مرتجع / مستحق على الشركة</div>}
                          </td>
                          {/* 10. الإجراء */}
                          <td style={{ padding: '10px 12px', textAlign: 'center' }} onClick={(e) => e.stopPropagation()}>
                            {canRecordCollection ? (
                              <button className="btn" style={{ padding: '5px 12px', fontSize: '12px', backgroundColor: '#16a34a' }} onClick={() => { setCollectionForm({ order_id: o.id, financial_status: defaultFinancialStatus, collected_amount: suggestedAmount !== null && suggestedAmount !== undefined ? String(suggestedAmount) : '', shipping_cost: settlementFees ?? customerShipping, notes: settlement.cashout_id ? `Shipping cashout ${settlement.cashout_id}` : '', cash_account_id: '' }); setModalMode('create'); setShowModal(true); }}>اعتماد</button>
                            ) : <span style={{ fontSize: '12px', color: 'var(--text-muted)' }}>—</span>}
                          </td>
                        </tr>
                        {/* ── Accordion row ── */}
                        {isExpanded && (
                          <tr style={{ backgroundColor: '#fffdf0' }}>
                            <td colSpan={16} style={{ padding: '0 12px 16px 48px', borderBottom: '2px solid #fde68a' }}>
                              <div style={{ display: 'grid', gridTemplateColumns: '1fr 280px', gap: '16px', paddingTop: '12px' }}>
                                {/* Items table */}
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
                                      {items.length === 0 ? (
                                        <tr><td colSpan={7} style={{ padding: '12px', textAlign: 'center', color: '#94a3b8' }}>لا توجد عناصر</td></tr>
                                      ) : items.map((item, ii) => {
                                        const name = item.variant?.product?.name || '—';
                                        const sku = item.variant?.sku || '—';
                                        const color = item.variant?.color;
                                        const size = item.variant?.size;
                                        const attrs = [color, size].filter(Boolean).join(' / ');
                                        const sellTotal = parseFloat(item.unit_price || 0) * (item.qty || 1);
                                        const unitCost = parseFloat(item.unit_cost || item.variant?.cost_price || 0);
                                        const costTotal = unitCost * (item.qty || 1);
                                        return (
                                          <tr key={item.id} style={{ borderBottom: '1px solid #f1f5f9', backgroundColor: ii % 2 === 0 ? '#fff' : '#f8fafc' }}>
                                            <td style={{ padding: '7px 10px', fontWeight: 600 }}>
                                              {name}
                                              {attrs && <span style={{ fontSize: '11px', color: '#94a3b8', marginRight: '4px' }}>({attrs})</span>}
                                            </td>
                                            <td style={{ padding: '7px 10px', color: '#64748b', fontFamily: 'monospace', fontSize: '11px' }}>{sku}</td>
                                            <td style={{ padding: '7px 10px', textAlign: 'center', fontWeight: 700 }}>{item.qty}</td>
                                            <td style={{ padding: '7px 10px', color: '#0284c7', fontFamily: 'monospace' }}>{parseFloat(item.unit_price || 0).toLocaleString('en-US')}</td>
                                            <td style={{ padding: '7px 10px', color: '#7c3aed', fontFamily: 'monospace' }}>{unitCost > 0 ? unitCost.toLocaleString('en-US') : <span style={{ color: '#cbd5e1' }}>—</span>}</td>
                                            <td style={{ padding: '7px 10px', fontWeight: 700, color: '#16a34a', fontFamily: 'monospace' }}>{sellTotal.toLocaleString('en-US')}</td>
                                            <td style={{ padding: '7px 10px', fontWeight: 700, color: '#7c3aed', fontFamily: 'monospace' }}>{costTotal > 0 ? costTotal.toLocaleString('en-US') : <span style={{ color: '#cbd5e1' }}>—</span>}</td>
                                          </tr>
                                        );
                                      })}
                                    </tbody>
                                    <tfoot>
                                      <tr style={{ backgroundColor: '#f8fafc', borderTop: '2px solid #e2e8f0' }}>
                                        <td colSpan={5} style={{ padding: '7px 10px', fontWeight: 700, fontSize: '12px', color: '#475569' }}>الإجمالي</td>
                                        <td style={{ padding: '7px 10px', fontWeight: 800, color: '#16a34a', fontFamily: 'monospace' }}>{itemsSellTotal.toLocaleString('en-US')}</td>
                                        <td style={{ padding: '7px 10px', fontWeight: 800, color: '#7c3aed', fontFamily: 'monospace' }}>{itemsCostTotal > 0 ? itemsCostTotal.toLocaleString('en-US') : '—'}</td>
                                      </tr>
                                    </tfoot>
                                  </table>
                                </div>
                                {/* Financial summary */}
                                <div style={{ backgroundColor: '#fff', borderRadius: '10px', border: '1px solid #e2e8f0', padding: '14px', fontSize: '13px' }}>
                                  <div style={{ fontWeight: 700, color: '#475569', marginBottom: '10px', fontSize: '12px' }}>التفكيك المالي</div>
                                  {[
                                    { label: 'إجمالي البضاعة (بيع)', value: itemsSellTotal, color: '#0284c7' },
                                    { label: 'شحن العميل', value: customerShipping, color: '#0284c7' },
                                    { label: 'رسوم شركة الشحن', value: actualShipping, color: '#7c3aed' },
                                    null,
                                    { label: 'إجمالي الفاتورة', value: parseFloat(o.total_amount || 0), color: '#1e293b', bold: true },
                                    parseFloat(o.discount_amount || 0) > 0 ? { label: 'خصم', value: -parseFloat(o.discount_amount), color: '#dc2626' } : null,
                                    parseFloat(o.deposit_amount || 0) > 0 ? { label: 'عربون مدفوع', value: -parseFloat(o.deposit_amount), color: '#d97706' } : null,
                                    null,
                                    { label: 'COD المطلوب تحصيله', value: requestedCod, color: '#0284c7', bold: true },
                                    { label: 'تم تحصيله من العميل', value: suggestedAmount, color: '#16a34a', bold: true, pendingText: 'بانتظار شيت الشركة' },
                                    { label: 'صافي شركة الشحن', value: displayedNet, color: displayedNet !== null && displayedNet < 0 ? '#dc2626' : '#16a34a', bold: true, pendingText: 'بانتظار التسوية' },
                                    null,
                                    { label: 'التكلفة الإجمالية', value: itemsCostTotal, color: '#7c3aed' },
                                    null,
                                    { label: 'هامش الربح المتوقع', value: grossProfit, color: grossProfit !== null && grossProfit >= 0 ? '#16a34a' : '#dc2626', bold: true, pendingText: 'غير متاح قبل التسوية' },
                                  ].filter((r) => r !== undefined).map((row, ri) => row === null ? (
                                    <div key={ri} style={{ borderTop: '1px solid #f1f5f9', margin: '6px 0' }} />
                                  ) : (
                                    <div key={ri} style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '3px 0' }}>
                                      <span style={{ color: '#64748b', fontSize: '12px' }}>{row.label}</span>
                                      <span style={{ fontFamily: 'monospace', fontWeight: row.bold ? 800 : 600, color: row.color, fontSize: row.bold ? '13px' : '12px' }}>
                                        {row.value === null || row.value === undefined
                                          ? <span style={{ color: '#d97706', fontFamily: 'inherit', fontSize: '11px' }}>{row.pendingText || 'غير متاح'}</span>
                                          : <>{row.value < 0 ? '-' : ''}{Math.abs(row.value).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} EGP</>}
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
                <tfoot>
                  <tr style={{ backgroundColor: '#fffbeb', borderTop: '2px solid #fde68a' }}>
                    <td colSpan={5} style={{ padding: '10px 12px', fontWeight: 700, fontSize: '13px', color: '#92400e' }}>الإجمالي ({filteredPending.length} أوردر)</td>
                    <td style={{ padding: '10px 12px', fontWeight: 800, color: '#0284c7', fontFamily: 'monospace', whiteSpace: 'nowrap' }}>
                      {filteredPending.reduce((s, o) => s + parseFloat(o.shipping_cost || 0), 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} EGP
                    </td>
                    <td />
                    <td style={{ padding: '10px 12px', fontWeight: 800, color: '#16a34a', fontFamily: 'monospace', whiteSpace: 'nowrap' }}>
                      {filteredPending.reduce((s, o) => { const cod = o.shipping_settlement?.cod; return s + (cod !== null && cod !== undefined ? Math.max(0, parseFloat(cod)) : 0); }, 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} EGP
                    </td>
                    <td style={{ padding: '10px 12px', fontWeight: 800, color: '#0284c7', fontFamily: 'monospace', whiteSpace: 'nowrap' }}>
                      {filteredPending.reduce((s, o) => s + parseFloat(o.remaining_amount || 0), 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} EGP
                    </td>
                    <td style={{ padding: '10px 12px', fontWeight: 800, color: '#16a34a', fontFamily: 'monospace', whiteSpace: 'nowrap' }}>
                      {filteredPending.reduce((s, o) => { const net = o.shipping_settlement?.net_value; return s + (net !== null && net !== undefined ? parseFloat(net) : 0); }, 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} EGP
                    </td>
                    <td />
                  </tr>
                </tfoot>
              </table>
            )}
            {pendingCollectionsHasMore && (
              <div style={{ display: 'flex', justifyContent: 'center', marginTop: '16px', marginBottom: '8px' }}>
                <button
                  type="button"
                  className="btn btn-secondary"
                  onClick={handleLoadMorePending}
                  disabled={loadingMorePending}
                  style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', padding: '8px 24px', fontWeight: 700 }}
                >
                  {loadingMorePending ? 'جاري تحميل المزيد...' : 'تحميل المزيد ⬇️'}
                </button>
              </div>
            )}
          </div>
        </div>
      )}

      {/* ── Collections history ── */}
      {collectionsSubTab === 'approved' && (
        <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
          <div style={{ fontSize: '13px', fontWeight: 700, color: '#334155', display: 'flex', alignItems: 'center', justifyContent: 'space-between', marginBottom: '4px' }}>
            <span>سجل التحصيلات المعتمدة ({collections.length})</span>
            {collections.length > 0 && (
              <span style={{ fontSize: '12px', fontWeight: 700, color: '#16a34a', fontFamily: 'monospace' }}>
                إجمالي: {collections.reduce((s, c) => s + parseFloat(c.collected_amount || 0), 0).toLocaleString('en-US', { minimumFractionDigits: 2 })} EGP
              </span>
            )}
          </div>

          {groupedCollections.length === 0 ? (
            <div style={{ textAlign: 'center', padding: '40px', color: 'var(--text-muted)', fontSize: '13px', backgroundColor: '#fff', borderRadius: '10px', border: '1px solid #e2e8f0' }}>
              لا توجد تحصيلات معتمدة في هذه الفترة
            </div>
          ) : (
            groupedCollections.map((group) => {
              const isExpanded = expandedDates.has(group.date);
              const toggleGroup = () => {
                setExpandedDates((prev) => {
                  const next = new Set(prev);
                  if (next.has(group.date)) {
                    next.delete(group.date);
                  } else {
                    next.add(group.date);
                  }
                  return next;
                });
              };

              return (
                <div
                  key={group.date}
                  style={{
                    backgroundColor: '#fff',
                    borderRadius: '10px',
                    border: '1px solid #e2e8f0',
                    overflow: 'hidden',
                    boxShadow: '0 1px 3px rgba(0,0,0,0.02)',
                    transition: 'all 0.2s ease',
                  }}
                >
                  {/* Group Header */}
                  <div
                    onClick={toggleGroup}
                    style={{
                      display: 'flex',
                      alignItems: 'center',
                      justifyContent: 'space-between',
                      padding: '12px 16px',
                      backgroundColor: isExpanded ? '#f8fafc' : '#ffffff',
                      borderBottom: isExpanded ? '1px solid #e2e8f0' : 'none',
                      cursor: 'pointer',
                      transition: 'background-color 0.2s',
                    }}
                    onMouseEnter={(e) => { e.currentTarget.style.backgroundColor = '#f1f5f9'; }}
                    onMouseLeave={(e) => { e.currentTarget.style.backgroundColor = isExpanded ? '#f8fafc' : '#ffffff'; }}
                  >
                    <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                      <span style={{ color: '#64748b', display: 'flex', alignItems: 'center' }}>
                        {isExpanded ? <ChevronDown size={18} /> : <ChevronRight size={18} />}
                      </span>
                      <span style={{ fontSize: '14px', fontWeight: 700, color: '#1e293b' }}>
                        📅 {group.date}
                      </span>
                      <span style={{
                        fontSize: '11px',
                        fontWeight: 700,
                        color: '#4f46e5',
                        backgroundColor: '#eef2ff',
                        padding: '2px 8px',
                        borderRadius: '20px',
                        border: '1px solid #e0e7ff',
                      }}>
                        {group.items.length} اعتمادات
                      </span>
                    </div>
                    <div style={{ fontSize: '13px', fontWeight: 800, color: '#16a34a', fontFamily: 'monospace' }}>
                      إجمالي اليوم: {group.totalCollected.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} EGP
                    </div>
                  </div>

                  {/* Group Table Body */}
                  {isExpanded && (
                    <div style={{ padding: '8px 16px 16px 16px' }}>
                      <DailyCollectionsTable
                        items={group.items}
                        expandedHistory={expandedHistory}
                        setExpandedHistory={setExpandedHistory}
                        canRecordCollection={canRecordCollection}
                        setCollectionForm={setCollectionForm}
                        setModalMode={setModalMode}
                        setEditId={setEditId}
                        setModalError={setModalError}
                        setShowModal={setShowModal}
                        handleVoidCollection={handleVoidCollection}
                      />
                    </div>
                  )}
                </div>
              );
            })
          )}
        </div>
      )}
    </div>
  );
};

export default CollectionsTab;
