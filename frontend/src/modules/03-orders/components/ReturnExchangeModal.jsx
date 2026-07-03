import React from 'react';
import { X, RotateCcw, ArrowLeftRight } from 'lucide-react';
import {
  returnDialogOverlay,
  returnDialogShell,
  returnDialogHeader,
  returnDialogIconBox,
  returnDialogCloseButton,
  returnDialogAccent,
  REASON_CATEGORIES,
  orderModalSecondaryBtn,
  blockNumericScroll,
} from '../orderDetailConstants';

const ReturnExchangeModal = ({
  showReturnModal,
  setShowReturnModal,
  returnModalType,
  returnError,
  returnSaving,
  returnForm,
  setReturnForm,
  exchangeForm,
  setExchangeForm,
  returnAllVariants = [],
  order = {},
  handleReturnSubmit,
  exchangeSummary,
  returnSummary,
}) => {
  if (!showReturnModal) return null;

  return (
    <div style={returnDialogOverlay}>
      <div style={returnDialogShell}>
        <div style={returnDialogHeader}>
          <div style={{ display: 'flex', alignItems: 'center', gap: '12px', minWidth: 0 }}>
            <span style={returnDialogIconBox(returnDialogAccent(returnModalType))}>
              {returnModalType === 'return' ? <RotateCcw size={20} /> : <ArrowLeftRight size={20} />}
            </span>
            <h3 style={{ margin: 0, fontSize: '18px', fontWeight: 900, color: '#0f172a', lineHeight: 1.3 }}>
              {returnModalType === 'return' ? 'تسجيل طلب استرجاع' : 'تسجيل استبدال'}
            </h3>
          </div>
          <button type="button" onClick={() => setShowReturnModal(false)} style={returnDialogCloseButton}><X size={18} /></button>
        </div>
        <div style={{ padding: '22px' }}>
          {returnError && <div style={{ backgroundColor: '#FFF0F0', border: '1px solid #FFCDD2', borderRadius: '8px', padding: '10px 14px', marginBottom: '14px', color: '#C62828', fontSize: '13px' }}>{returnError}</div>}
          <form onSubmit={handleReturnSubmit} style={{ display: 'flex', flexDirection: 'column', gap: '14px' }}>
            {/* تفاصيل الفاتورة الأصلية */}
            {order?.items?.length > 0 && (() => {
              const productsTotal = order.items.reduce((sum, item) => sum + (parseFloat(item.unit_price || 0) * item.qty), 0);
              const shipping = parseFloat(order.shipping_cost || 0);
              const invoiceTotal = productsTotal + shipping;
              const discount = parseFloat(order.discount_amount || 0);
              const netAfterDiscount = invoiceTotal - discount;
              const deposit = parseFloat(order.deposit_amount || 0);
              const remaining = parseFloat(order.remaining_amount || 0);

              return (
                <div style={{ marginBottom: '14px', padding: '14px', borderRadius: '10px', border: '1px solid #dbeafe', background: '#f8fbff' }}>
                  <div style={{ fontSize: '13px', fontWeight: 800, color: '#1e3a8a', marginBottom: '10px' }}>تفاصيل فاتورة الأوردر الأصلية وقت الشراء</div>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: '6px', marginBottom: '10px' }}>
                    {order.items.map((item, idx) => {
                      const unitPrice = parseFloat(item.unit_price || 0);
                      const qty = item.qty || 0;
                      const variantDetails = [item.variant?.color?.name, item.variant?.size?.name].filter(Boolean).join(' - ');
                      return (
                        <div key={item.id || idx} style={{ display: 'flex', justifyContent: 'space-between', gap: '12px', fontSize: '12px', color: '#334155' }}>
                          <span>{item.variant?.product?.name || item.product_name || 'منتج'}{variantDetails ? ` — ${variantDetails}` : ''}</span>
                          <span style={{ fontWeight: 700, whiteSpace: 'nowrap' }}>
                            {unitPrice.toLocaleString('ar-EG')} × {qty} = {(unitPrice * qty).toLocaleString('ar-EG')} ج.م
                          </span>
                        </div>
                      );
                    })}
                  </div>
                  <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '7px', paddingTop: '10px', borderTop: '1px solid #dbeafe', fontSize: '12px' }}>
                    <span>إجمالي المنتجات</span>
                    <strong style={{ textAlign: 'left' }}>{productsTotal.toLocaleString('ar-EG')} ج.م</strong>
                    
                    <span>شحن الأوردر القديم</span>
                    <strong style={{ textAlign: 'left' }}>{shipping.toLocaleString('ar-EG')} ج.م</strong>
                    
                    <span>إجمالي الفاتورة قبل الخصم</span>
                    <strong style={{ textAlign: 'left' }}>{invoiceTotal.toLocaleString('ar-EG')} ج.م</strong>
                    
                    <span>الخصم</span>
                    <strong style={{ textAlign: 'left', color: '#b45309' }}>− {discount.toLocaleString('ar-EG')} ج.م</strong>
                    
                    <span>الصافي بعد الخصم</span>
                    <strong style={{ textAlign: 'left', color: '#1d4ed8' }}>{netAfterDiscount.toLocaleString('ar-EG')} ج.م</strong>
                    
                    <span>الدفعة المقدمة</span>
                    <strong style={{ textAlign: 'left' }}>{deposit.toLocaleString('ar-EG')} ج.م</strong>
                    
                    <span>المتبقي المسجل</span>
                    <strong style={{ textAlign: 'left' }}>{remaining.toLocaleString('ar-EG')} ج.م</strong>
                  </div>
                </div>
              );
            })()}

            {returnModalType === 'return' ? (
              <>
                <div>
                  <label style={{ fontSize: '12px', fontWeight: 600, display: 'block', marginBottom: '6px', color: '#475569' }}>نوع العملية *</label>
                  <select className="input-field" style={{ marginBottom: 0, width: '100%' }} value={returnForm.type} onChange={e => setReturnForm(p => ({ ...p, type: e.target.value }))}>
                    <option value="full">استرجاع كلي (استلم وعايز يرجّع)</option>
                    <option value="partial">استرجاع جزئي (استلم وعايز يرجّع جزء)</option>
                  </select>
                  <div style={{ fontSize: '11px', color: '#64748b', marginTop: '4px' }}>
                    💰 الاسترجاع: العميل استلم وعايز يرجّع — فيه حسابات مالية لرد المستحقات للعميل
                  </div>
                </div>
                {order?.items?.length > 0 && (
                  <div style={{ maxHeight: '150px', overflowY: 'auto', border: '1px solid #e2e8f0', borderRadius: '12px', padding: '12px 14px', backgroundColor: '#f8fafc' }}>
                    <label style={{ fontSize: '12px', fontWeight: 600, display: 'block', marginBottom: '8px', color: '#475569' }}>بنود الطلب المراد إرجاعها</label>
                    {order.items.map((item, idx) => {
                      const vid = item.variant_id || item.product_variant_id;
                      const isChecked = returnForm.items.some(ri => ri.variant_id === vid);
                      return (
                        <div key={idx} style={{ display: 'flex', alignItems: 'center', gap: '10px', padding: '8px 0', borderBottom: idx < order.items.length - 1 ? '1px solid #e2e8f0' : 'none' }}>
                          <input type="checkbox" checked={isChecked} onChange={e => {
                            if (e.target.checked) setReturnForm(p => ({ ...p, items: [...p.items, { variant_id: vid, qty: item.qty, unit_price: item.unit_price, condition: 'good' }] }));
                            else setReturnForm(p => ({ ...p, items: p.items.filter(ri => ri.variant_id !== vid) }));
                          }} />
                          <span style={{ fontSize: '13px', fontWeight: 600, color: '#1e293b' }}>{item.variant?.product?.name || item.product_name || 'منتج'}</span>
                          <span style={{ fontSize: '12px', color: '#64748b' }}>×{item.qty}</span>
                          <span style={{ fontSize: '12px', color: '#64748b', fontWeight: 700, marginRight: 'auto', paddingLeft: '8px' }}>
                            {parseFloat(item.unit_price || 0).toLocaleString()} EGP
                          </span>
                          {isChecked && (
                            <input
                              type="number"
                              min="1"
                              max={item.qty}
                              value={returnForm.items.find(ri => ri.variant_id === vid)?.qty || item.qty}
                              onChange={e => {
                                const nq = parseInt(e.target.value) || 1;
                                setReturnForm(p => ({
                                  ...p,
                                  items: p.items.map(ri => ri.variant_id === vid ? { ...ri, qty: Math.min(nq, item.qty) } : ri)
                                }));
                              }}
                              style={{ width: '50px', padding: '2px 6px', borderRadius: '6px', border: '1px solid #e2e8f0', fontSize: '12px', textAlign: 'center' }}
                              {...blockNumericScroll}
                            />
                          )}
                        </div>
                      );
                    })}
                  </div>
                )}
                <div>
                  <label style={{ fontSize: '12px', fontWeight: 700, display: 'block', marginBottom: '6px', color: '#475569' }}>سعر شحن المرتجع</label>
                  <input
                    type="number"
                    className="input-field"
                    style={{ marginBottom: 0, width: '100%' }}
                    min="0"
                    step="1"
                    value={returnForm.actual_shipping_cost}
                    onChange={e => setReturnForm(p => ({ ...p, actual_shipping_cost: e.target.value }))}
                    placeholder="مثال: 50"
                    {...blockNumericScroll}
                  />
                  <div style={{ fontSize: '11px', color: '#64748b', marginTop: '4px', marginBottom: '12px' }}>اتركه 0 أو فارغ لو مفيش تكلفة شحن رجوع.</div>
                </div>
                <div>
                  <label style={{ fontSize: '12px', fontWeight: 600, display: 'block', marginBottom: '6px', color: '#475569' }}>الجهة المتحملة للشحن</label>
                  <select className="input-field" style={{ marginBottom: 0, width: '100%' }} value={returnForm.shipping_fee_bearer || 'store'} onChange={e => setReturnForm(p => ({ ...p, shipping_fee_bearer: e.target.value }))}>
                    <option value="store">المتجر (يتحملها بالكامل)</option>
                    <option value="customer">العميل (يتم خصمها من مستحقاته)</option>
                  </select>
                </div>
                {returnForm.type !== 'not_delivered' && (
                  <>
                    <div>
                      <label style={{ fontSize: '12px', fontWeight: 600, display: 'block', marginBottom: '6px', color: '#475569' }}>فئة السبب *</label>
                      <select className="input-field" style={{ marginBottom: 0, width: '100%' }} required value={returnForm.reason_category} onChange={e => setReturnForm(p => ({ ...p, reason_category: e.target.value, reason: '', custom_reason: '' }))}>
                        <option value="">-- اختر فئة السبب --</option>
                        {REASON_CATEGORIES.map(rc => <option key={rc.value} value={rc.value}>{rc.label}</option>)}
                      </select>
                    </div>
                    {returnForm.reason_category === 'other' && (
                      <div>
                        <label style={{ fontSize: '12px', fontWeight: 600, display: 'block', marginBottom: '6px', color: '#475569' }}>اكتب السبب *</label>
                        <input className="input-field" style={{ marginBottom: 0, width: '100%' }} required value={returnForm.custom_reason} onChange={e => setReturnForm(p => ({ ...p, custom_reason: e.target.value, reason: e.target.value }))} placeholder="اكتب سبب الاسترجاع..." />
                      </div>
                    )}
                    {returnForm.reason_category && returnForm.reason_category !== 'other' && (
                      <div>
                        <label style={{ fontSize: '12px', fontWeight: 600, display: 'block', marginBottom: '6px', color: '#475569' }}>تفاصيل إضافية</label>
                        <input className="input-field" style={{ marginBottom: 0, width: '100%' }} value={returnForm.reason} onChange={e => setReturnForm(p => ({ ...p, reason: e.target.value }))} placeholder="تفاصيل إضافية (اختياري)..." />
                      </div>
                    )}
                  </>
                )}
                {returnModalType === 'return' && returnSummary && (
                  <div style={{ 
                    marginTop: '16px',
                    padding: '16px',
                    borderRadius: '14px',
                    backgroundColor: '#f8fafc',
                    border: '1px solid #e2e8f0',
                    display: 'flex',
                    flexDirection: 'column',
                    gap: '10px'
                  }}>
                    <div style={{ fontSize: '13px', fontWeight: 800, color: '#1e293b', borderBottom: '1px solid #eef2f6', paddingBottom: '6px' }}>
                      📊 ملخص الحساب المالي للاسترجاع
                    </div>
                    
                    <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '12px', fontWeight: 600, color: '#475569' }}>
                      <span>إجمالي المنتجات المسترجعة:</span>
                      <span style={{ color: '#ef4444', fontWeight: 700 }}>{returnSummary.returnedTotal.toLocaleString()} EGP</span>
                    </div>

                    <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '12px', fontWeight: 600, color: '#475569' }}>
                      <span>خصم شحن المرتجع:</span>
                      <span style={{ color: '#ef4444', fontWeight: 700 }}>-{returnSummary.shipping.toLocaleString()} EGP</span>
                    </div>

                    <div style={{ 
                      display: 'flex', 
                      justifyContent: 'space-between', 
                      alignItems: 'center',
                      padding: '10px 12px', 
                      borderRadius: '10px', 
                      backgroundColor: '#f0fdf4',
                      border: '1px solid #dcfce7',
                      marginTop: '4px'
                    }}>
                      <span style={{ fontSize: '12px', fontWeight: 800, color: '#15803d' }}>
                        {returnForm.type === 'not_delivered' ? 'مرتجع شحن (لا يوجد مستحقات للعميل):' : 'المبلغ المستحق إرجاعه للعميل:'}
                      </span>
                      <span style={{ fontSize: '15px', fontWeight: 950, color: '#15803d' }}>
                        {returnSummary.netRefund.toLocaleString()} EGP
                      </span>
                    </div>
                  </div>
                )}
              </>
            ) : (
              <>
                {order?.items?.length > 0 && (
                  <div style={{ border: '1px solid #e2e8f0', borderRadius: '12px', padding: '12px 14px', backgroundColor: '#fef2f2' }}>
                    <label style={{ fontSize: '12px', fontWeight: 600, display: 'block', marginBottom: '8px', color: '#dc2626' }}>المنتجات المراد إرجاعها *</label>
                    <div style={{ maxHeight: '120px', overflowY: 'auto' }}>
                      {order.items.map((item, idx) => {
                        const vid = item.variant_id || item.product_variant_id;
                        const isChecked = exchangeForm.returned_items.some(ri => ri.variant_id === vid);
                        return (
                          <div key={idx} style={{ display: 'flex', alignItems: 'center', gap: '10px', padding: '8px 0', borderBottom: idx < order.items.length - 1 ? '1px solid #fecaca' : 'none' }}>
                            <input type="checkbox" checked={isChecked} onChange={e => {
                              if (e.target.checked) setExchangeForm(p => ({ ...p, returned_items: [...p.returned_items, { variant_id: vid, qty: item.qty, condition: 'good' }] }));
                              else setExchangeForm(p => ({ ...p, returned_items: p.returned_items.filter(ri => ri.variant_id !== vid) }));
                            }} />
                            <span style={{ fontSize: '13px', fontWeight: 600, color: '#1e293b' }}>{item.variant?.product?.name || item.product_name || 'منتج'}</span>
                            <span style={{ fontSize: '12px', color: '#64748b' }}>×{item.qty}</span>
                            <span style={{ fontSize: '12px', color: '#64748b', fontWeight: 700, marginRight: 'auto', paddingLeft: '8px' }}>
                              {parseFloat(item.unit_price || 0).toLocaleString()} EGP
                            </span>
                            {isChecked && (
                              <input type="number" min="1" max={item.qty} value={exchangeForm.returned_items.find(ri => ri.variant_id === vid)?.qty || item.qty} onChange={e => { const nq = parseInt(e.target.value) || 1; setExchangeForm(p => ({ ...p, returned_items: p.returned_items.map(ri => ri.variant_id === vid ? { ...ri, qty: Math.min(nq, item.qty) } : ri) })); }} style={{ width: '50px', padding: '2px 6px', borderRadius: '6px', border: '1px solid #e2e8f0', fontSize: '12px', textAlign: 'center' }} {...blockNumericScroll} />
                            )}
                          </div>
                        );
                      })}
                    </div>
                  </div>
                )}
                <div style={{ border: '1px solid #e2e8f0', borderRadius: '12px', padding: '12px 14px', backgroundColor: '#f0fdf4' }}>
                  <label style={{ fontSize: '12px', fontWeight: 600, display: 'block', marginBottom: '8px', color: '#16a34a' }}>المنتجات البديلة *</label>
                  {exchangeForm.replacement_items.map((repItem, idx) => (
                    <div key={idx} style={{ display: 'flex', alignItems: 'center', gap: '8px', marginBottom: '8px' }}>
                      <select className="input-field" style={{ marginBottom: 0, flex: 1 }} value={repItem.variant_id} onChange={e => { const ni = [...exchangeForm.replacement_items]; ni[idx] = { ...ni[idx], variant_id: e.target.value }; setExchangeForm(p => ({ ...p, replacement_items: ni })); }}>
                        <option value="">-- اختر المنتج --</option>
                        {returnAllVariants.map(v => (
                          <option key={v.id} value={v.id}>
                            {v.productName} — {v.sku} {v.color?.name ? `(${v.color.name})` : ''} {v.size?.name ? `(${v.size.name})` : ''}
                          </option>
                        ))}
                      </select>
                      {repItem.variant_id && (
                        <span style={{ fontSize: '12px', fontWeight: 800, color: '#10b981', whiteSpace: 'nowrap', paddingLeft: '4px' }}>
                          {(() => {
                            const variant = returnAllVariants.find(v => String(v.id) === String(repItem.variant_id));
                            const price = variant ? Number(variant.selling_price || variant.price || 0) : 0;
                            return `${price.toLocaleString()} EGP`;
                          })()}
                        </span>
                      )}
                      <input type="number" min="1" value={repItem.qty} onChange={e => { const ni = [...exchangeForm.replacement_items]; ni[idx] = { ...ni[idx], qty: parseInt(e.target.value) || 1 }; setExchangeForm(p => ({ ...p, replacement_items: ni })); }} style={{ width: '50px', padding: '6px', borderRadius: '6px', border: '1px solid #e2e8f0', fontSize: '12px', textAlign: 'center' }} />
                      <button type="button" onClick={() => setExchangeForm(p => ({ ...p, replacement_items: p.replacement_items.filter((_, i) => i !== idx) }))} style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#dc2626', padding: '4px' }}><X size={16} /></button>
                    </div>
                  ))}
                  <button type="button" onClick={() => setExchangeForm(p => ({ ...p, replacement_items: [...p.replacement_items, { variant_id: '', qty: 1 }] }))} style={{ fontSize: '12px', color: '#16a34a', background: 'none', border: '1px dashed #86efac', borderRadius: '8px', padding: '6px 12px', cursor: 'pointer', width: '100%', fontWeight: 600 }}>+ إضافة منتج بديل</button>
                </div>
                <div>
                  <label style={{ fontSize: '12px', fontWeight: 600, display: 'block', marginBottom: '6px', color: '#475569' }}>فئة السبب *</label>
                  <select className="input-field" style={{ marginBottom: 0, width: '100%' }} required value={exchangeForm.reason_category} onChange={e => setExchangeForm(p => ({ ...p, reason_category: e.target.value, custom_reason: '' }))}>
                    <option value="">-- اختر فئة السبب --</option>
                    {REASON_CATEGORIES.map(rc => <option key={rc.value} value={rc.value}>{rc.label}</option>)}
                  </select>
                </div>
                {exchangeForm.reason_category === 'other' && (
                  <div>
                    <label style={{ fontSize: '12px', fontWeight: 600, display: 'block', marginBottom: '6px', color: '#475569' }}>اكتب السبب *</label>
                    <input className="input-field" style={{ marginBottom: 0, width: '100%' }} required value={exchangeForm.custom_reason} onChange={e => setExchangeForm(p => ({ ...p, custom_reason: e.target.value }))} placeholder="اكتب سبب الاستبدال..." />
                  </div>
                )}
                <div>
                  <label style={{ fontSize: '12px', fontWeight: 700, display: 'block', marginBottom: '6px', color: '#475569' }}>سعر شحن الاستبدال</label>
                  <input
                    type="number"
                    className="input-field"
                    style={{ marginBottom: 0, width: '100%' }}
                    min="0"
                    step="1"
                    value={exchangeForm.actual_shipping_cost}
                    onChange={e => setExchangeForm(p => ({ ...p, actual_shipping_cost: e.target.value }))}
                    placeholder="مثال: 50"
                    {...blockNumericScroll}
                  />
                </div>
                <div>
                  <label style={{ fontSize: '12px', fontWeight: 600, display: 'block', marginBottom: '6px', color: '#475569' }}>الجهة المتحملة للشحن</label>
                  <select className="input-field" style={{ marginBottom: 0, width: '100%' }} value={exchangeForm.shipping_fee_bearer || 'customer'} onChange={e => setExchangeForm(p => ({ ...p, shipping_fee_bearer: e.target.value }))}>
                    <option value="customer">العميل (يتم إضافتها على إجمالي الأوردر الجديد)</option>
                    <option value="store">المتجر (يتحملها بالكامل)</option>
                  </select>
                </div>
                {returnModalType === 'exchange' && exchangeSummary && (
                  <div style={{ 
                    marginTop: '16px',
                    padding: '16px',
                    borderRadius: '14px',
                    backgroundColor: '#f8fafc',
                    border: '1px solid #e2e8f0',
                    display: 'flex',
                    flexDirection: 'column',
                    gap: '10px'
                  }}>
                    <div style={{ fontSize: '13px', fontWeight: 800, color: '#1e293b', borderBottom: '1px solid #eef2f6', paddingBottom: '6px' }}>
                      📊 ملخص الحساب المالي للاستبدال
                    </div>
                    
                    <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '12px', fontWeight: 600, color: '#475569' }}>
                      <span>إجمالي المرتجع (القديم):</span>
                      <span style={{ color: '#ef4444', fontWeight: 700 }}>-{exchangeSummary.returnedTotal.toLocaleString()} EGP</span>
                    </div>

                    <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '12px', fontWeight: 600, color: '#475569' }}>
                      <span>إجمالي البديل (الجديد):</span>
                      <span style={{ color: '#10b981', fontWeight: 700 }}>+{exchangeSummary.replacementTotal.toLocaleString()} EGP</span>
                    </div>

                    <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '12px', fontWeight: 600, color: '#475569' }}>
                      <span>فارق سعر المنتجات:</span>
                      <span style={{ fontWeight: 800, color: exchangeSummary.diff >= 0 ? '#10b981' : '#ef4444' }}>
                        {exchangeSummary.diff >= 0 ? '+' : ''}{exchangeSummary.diff.toLocaleString()} EGP
                      </span>
                    </div>

                    <div style={{ display: 'flex', justifyContent: 'space-between', fontSize: '12px', fontWeight: 600, color: '#475569' }}>
                      <span>تكلفة شحن الاستبدال:</span>
                      <span style={{ color: '#0ea5e9', fontWeight: 700 }}>+{exchangeSummary.shipping.toLocaleString()} EGP</span>
                    </div>

                    <div style={{ 
                      display: 'flex', 
                      justifyContent: 'space-between', 
                      alignItems: 'center',
                      padding: '10px 12px', 
                      borderRadius: '10px', 
                      backgroundColor: exchangeSummary.finalBalance >= 0 ? '#fffbeb' : '#f0fdf4',
                      border: exchangeSummary.finalBalance >= 0 ? '1px solid #fef3c7' : '1px solid #dcfce7',
                      marginTop: '4px'
                    }}>
                      <span style={{ fontSize: '12px', fontWeight: 800, color: exchangeSummary.finalBalance >= 0 ? '#b45309' : '#15803d' }}>
                        {exchangeSummary.finalBalance >= 0 ? 'المطلوب تحصيله من العميل:' : 'المبلغ المستحق إرجاعه للعميل:'}
                      </span>
                      <span style={{ fontSize: '15px', fontWeight: 950, color: exchangeSummary.finalBalance >= 0 ? '#b45309' : '#15803d' }}>
                        {Math.abs(exchangeSummary.finalBalance).toLocaleString()} EGP
                      </span>
                    </div>
                  </div>
                )}
              </>
            )}
            <div style={{ display: 'flex', gap: '12px', marginTop: '10px', flexWrap: 'wrap' }}>
              <button type="button" className="btn-secondary" style={orderModalSecondaryBtn} onClick={() => setShowReturnModal(false)}>إلغاء</button>
              <button type="submit" className="btn-magic" style={{ flex: '2 1 220px', minHeight: '52px', padding: '12px 16px', borderRadius: '14px', background: 'linear-gradient(135deg, #2563eb, #0ea5e9)', boxShadow: '0 16px 30px -18px rgba(37, 99, 235, 0.8)' }} disabled={returnSaving}>{returnSaving ? 'جاري الحفظ...' : 'تأكيد'}</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  );
};

export default ReturnExchangeModal;
