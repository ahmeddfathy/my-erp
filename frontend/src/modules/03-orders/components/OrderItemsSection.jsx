import React from 'react';
import { ShoppingBag, X, Plus, Trash2, Package } from 'lucide-react';
import {
  subCard,
  sectionH,
  inlineError,
  itemCard,
  itemBadge,
  blockNumericScroll,
} from '../orderDetailConstants';

const OrderItemsSection = ({
  order = {},
  showAddItems,
  setShowAddItems,
  newItems = [],
  setNewItems,
  allVariants = [],
  addItemsError,
  savingItems,
  handleAddItems,
  handleRemoveItem,
}) => {
  return (
    <section style={{ ...subCard, padding: '20px' }}>
      <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '20px' }}>
        <h4 style={{ ...sectionH, fontSize: '16px' }}>
          <ShoppingBag size={18} style={{ marginLeft: '10px', color: '#8b5cf6' }} /> مـحـتـويـات الـطـلـب ({order.items?.length || 0})
        </h4>
        <button className="btn-magic" style={{ padding: '6px 12px', fontSize: '11px', background: showAddItems ? '#94a3b8' : undefined }} onClick={() => setShowAddItems(!showAddItems)}>
          {showAddItems ? <X size={12} /> : <Plus size={12} />} {showAddItems ? 'إلـغـاء' : 'إضـافـة'}
        </button>
      </div>
      {showAddItems && (
        <form onSubmit={handleAddItems} style={{ background: 'rgba(139, 92, 246, 0.04)', borderRadius: '16px', padding: '16px', marginBottom: '20px', border: '1px solid rgba(139, 92, 246, 0.1)' }}>
          {addItemsError && <div style={inlineError}>{addItemsError}</div>}
          {newItems.map((item, i) => (
            <div key={i} style={{ display: 'flex', gap: '8px', marginBottom: '8px', alignItems: 'center' }}>
              <select className="input-field" style={{ flex: 1, margin: 0, borderRadius: '10px', fontSize: '12px', padding: '8px' }} required value={item.variant_id} onChange={e => setNewItems(p => p.map((it, idx) => idx === i ? { ...it, variant_id: e.target.value } : it))}>
                <option value="">-- المنتج --</option>
                {allVariants.map(v => <option key={v.id} value={v.id}>{v.productName} ({v.color?.name}/{v.size?.name})</option>)}
              </select>
              <input type="number" className="input-field" style={{ width: '60px', margin: 0, borderRadius: '10px', fontSize: '12px', padding: '8px' }} min="1" value={item.qty} onChange={e => setNewItems(p => p.map((it, idx) => idx === i ? { ...it, qty: parseInt(e.target.value) || 1 } : it))} {...blockNumericScroll} />
              <button type="button" onClick={() => setNewItems(p => p.filter((_, idx) => idx !== i))} style={{ color: '#f43f5e', background: 'none', border: 'none', cursor: 'pointer' }}><Trash2 size={16} /></button>
            </div>
          ))}
          <div style={{ display: 'flex', gap: '8px', marginTop: '12px' }}>
            <button type="button" className="btn-secondary" style={{ flex: 1, fontSize: '11px', padding: '6px' }} onClick={() => setNewItems([...newItems, { variant_id: '', qty: 1 }])}>+ سطر</button>
            <button type="submit" className="btn-magic" style={{ flex: 2, fontSize: '11px', padding: '6px', background: 'linear-gradient(135deg, #8b5cf6, #7c3aed)' }} disabled={savingItems}>تـأكيد</button>
          </div>
        </form>
      )}
      <div style={{ display: 'flex', flexDirection: 'column', gap: '10px' }}>
        {(order.items || []).map(item => {
          const availableQty = item.variant?.available_qty ?? item.variant?.stocks?.reduce((sum, s) => sum + (s.qty || 0), 0) ?? item.variant?.stock?.qty ?? '?';
          const isOutOfStock = availableQty === 0;
          const isLowStock = typeof availableQty === 'number' && availableQty > 0 && availableQty <= 5;
          const stockColor = isOutOfStock ? '#f43f5e' : isLowStock ? '#f59e0b' : '#059669';
          const stockBg = isOutOfStock ? 'rgba(244, 63, 94, 0.1)' : isLowStock ? 'rgba(245, 158, 11, 0.1)' : 'rgba(16, 185, 129, 0.1)';
          return (
            <div key={item.id} style={{ ...itemCard, padding: '12px 16px', gap: '16px' }}>
              <div style={{ backgroundColor: 'rgba(14, 165, 233, 0.04)', borderRadius: '10px', padding: '8px' }}><Package size={20} color="#0ea5e9" /></div>
              <div style={{ flex: 1 }}>
                <div style={{ fontWeight: 900, fontSize: '14px', color: '#0f172a' }}>{item.variant?.product?.name || 'صنف غير معروف'}</div>
                <div style={{ display: 'flex', gap: '6px', marginTop: '4px', flexWrap: 'wrap' }}>
                  <span style={{ ...itemBadge, fontSize: '10px', padding: '2px 6px' }}>{item.variant?.sku}</span>
                  {item.variant?.color?.name && <span style={{ ...itemBadge, fontSize: '10px', padding: '2px 6px' }}>{item.variant.color.name}</span>}
                  {item.variant?.size?.name && <span style={{ ...itemBadge, fontSize: '10px', padding: '2px 6px' }}>{item.variant.size.name}</span>}
                  <span style={{ fontSize: '11px', padding: '3px 10px', borderRadius: '20px', fontWeight: 900, backgroundColor: stockBg, color: stockColor, display: 'flex', alignItems: 'center', gap: '4px' }}>
                    <Package size={11} />
                    المتاح: {availableQty}
                  </span>
                </div>
              </div>
              <div style={{ textAlign: 'left', minWidth: '90px' }}>
                <div style={{ fontSize: '11px', fontWeight: 800, color: '#94a3b8' }}>{item.qty} وحدة</div>
                <div style={{ fontWeight: 950, fontSize: '15px', color: '#0ea5e9' }}>{(parseFloat(item.unit_price || 0) * item.qty).toLocaleString()} EGP</div>
              </div>
              <button onClick={() => handleRemoveItem(item.id)} className="btn-ghost" style={{ color: '#f43f5e', padding: '6px' }}><Trash2 size={16} /></button>
            </div>
          );
        })}
      </div>
    </section>
  );
};

export default OrderItemsSection;
