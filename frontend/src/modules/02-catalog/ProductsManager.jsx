import { useState, useEffect, useCallback, useRef } from 'react';
import { createPortal } from 'react-dom';
import api from '../../config/api';
import { X, Plus, Package, Tags, CheckCircle, Loader, Sparkles, Warehouse, ChevronDown } from 'lucide-react';
import PageNavbar from '../../components/PageNavbar';
import StatCard from '../../components/StatCard';
import SidePanel from '../../components/SidePanel';
import { useConfirm } from '../../components/ConfirmDialog';
import AppModal from '../../components/AppModal';

function hexAlpha(hex, alpha) {
  if (!hex || hex[0] !== '#' || hex.length !== 7) return `rgba(99,102,241,${alpha})`;
  const r = parseInt(hex.slice(1, 3), 16);
  const g = parseInt(hex.slice(3, 5), 16);
  const b = parseInt(hex.slice(5, 7), 16);
  return `rgba(${r},${g},${b},${alpha})`;
}

const PM = {
  stack: { display: 'flex', flexDirection: 'column', gap: '22px' },
  field: { display: 'flex', flexDirection: 'column', gap: '10px' },
  formShell: (tone) => ({
    padding: '22px 20px',
    borderRadius: '20px',
    background: '#ffffff',
    border: '1.5px solid #e2e8f0',
    boxShadow: '0 4px 18px rgba(15,23,42,0.03)',
  }),
  sectionKicker: { display: 'flex', alignItems: 'center', gap: '10px', marginBottom: '2px' },
  kickerText: { fontSize: '11px', fontWeight: 800, letterSpacing: '0.08em', textTransform: 'uppercase' },
  card: {
    padding: '18px',
    background: 'linear-gradient(165deg, #ffffff 0%, #f1f5f9 100%)',
    borderRadius: '18px',
    border: '1px solid rgba(148,163,184,0.25)',
    boxShadow: '0 10px 32px rgba(15, 23, 42, 0.08), inset 0 1px 0 rgba(255,255,255,0.9)',
  },
  variantRow: {
    display: 'grid',
    gridTemplateColumns: 'minmax(0, 1.25fr) minmax(0, 1.25fr) minmax(0, 1.1fr) minmax(0, 1fr) auto',
    gap: '12px 14px',
    alignItems: 'end',
    padding: '16px',
    borderRadius: '16px',
    background: 'linear-gradient(180deg, #ffffff 0%, #f8fafc 100%)',
    border: '1px solid rgba(226,232,240,0.95)',
    boxShadow: '0 4px 16px rgba(15,23,42,0.05)',
  },
  lblSm: { fontSize: '11px', fontWeight: 800, color: '#64748b', letterSpacing: '0.05em', textTransform: 'uppercase' },
  hintBox: {
    display: 'flex',
    gap: '14px',
    alignItems: 'flex-start',
    padding: '16px 18px',
    borderRadius: '16px',
    background: 'linear-gradient(125deg, rgba(139,92,246,0.12) 0%, rgba(168,85,247,0.08) 45%, rgba(99,102,241,0.06) 100%)',
    border: '1px solid rgba(139,92,246,0.3)',
    boxShadow: '0 12px 32px rgba(91,33,182,0.12), inset 0 1px 0 rgba(255,255,255,0.6)',
  },
  hintIcon: {
    flexShrink: 0,
    width: '44px',
    height: '44px',
    borderRadius: '14px',
    display: 'flex',
    alignItems: 'center',
    justifyContent: 'center',
    background: 'linear-gradient(145deg, #7c3aed 0%, #5b21b6 100%)',
    color: '#fff',
    boxShadow: '0 8px 20px rgba(91,33,182,0.45)',
  },
  plusBtn: (accent) => ({
    display: 'inline-flex',
    alignItems: 'center',
    justifyContent: 'center',
    minHeight: '42px',
    minWidth: '42px',
    padding: '0 14px',
    borderRadius: '14px',
    border: `1.5px solid ${hexAlpha(accent, 0.35)}`,
    background: `linear-gradient(180deg, #ffffff 0%, ${hexAlpha(accent, 0.08)} 100%)`,
    color: accent,
    fontWeight: 900,
    fontSize: '17px',
    lineHeight: 1,
    cursor: 'pointer',
    boxShadow: `0 4px 12px ${hexAlpha(accent, 0.2)}`,
    transition: 'transform 0.15s ease, box-shadow 0.15s ease',
  }),
  alertErr: {
    background: 'linear-gradient(135deg, #fef2f2 0%, #fff1f2 100%)',
    border: '1px solid #fecaca',
    color: '#b91c1c',
    padding: '14px 16px',
    borderRadius: '14px',
    marginBottom: '18px',
    fontSize: '13px',
    fontWeight: 700,
    boxShadow: '0 8px 24px rgba(220,38,38,0.08)',
  },
};

const INSET_SHADOW = 'inset 0 1px 0 rgba(255,255,255,0.95), 0 2px 10px rgba(15,23,42,0.05)';

function inputShell(fs = '14px') {
  const pad = fs === '11px' ? '10px 12px' : '13px 16px';
  return {
    marginBottom: 0,
    padding: pad,
    fontSize: fs,
    borderRadius: '14px',
    border: '1.5px solid rgba(148, 163, 184, 0.38)',
    background: 'linear-gradient(180deg, #ffffff 0%, #f8fafc 100%)',
    boxShadow: INSET_SHADOW,
    transition: 'border-color 0.18s ease, box-shadow 0.18s ease, background 0.18s ease',
  };
}

function inputAccentHandlers(accent) {
  return {
    onFocus: (e) => {
      e.target.style.borderColor = accent;
      e.target.style.background = '#fff';
      e.target.style.boxShadow = `0 0 0 3px ${hexAlpha(accent, 0.22)}, ${INSET_SHADOW}`;
    },
    onBlur: (e) => {
      e.target.style.borderColor = 'rgba(148, 163, 184, 0.38)';
      e.target.style.background = '';
      e.target.style.boxShadow = INSET_SHADOW;
    },
  };
}

const EMPTY_PRODUCT = { name: '', sku: '', description: '', is_active: true, initial_variants: [] };
const EMPTY_VARIANT = { sku: '', selling_price: '', color_id: '', size_id: '' };
const EMPTY_COLOR = { name: '', hex_code: '#000000' };
const EMPTY_SIZE = { name: '' };

const ProductsManager = () => {
  const confirm = useConfirm();
  const [products, setProducts]   = useState([]);
  const [colors, setColors]       = useState([]);
  const [sizes, setSizes]         = useState([]);
  const [loading, setLoading]     = useState(true);
  const [error, setError]         = useState('');
  const [search, setSearch]       = useState('');
  const [filterActive, setFilterActive] = useState('');
  const [pagination, setPagination] = useState(null);
  const [page, setPage]           = useState(1);

  const [showProductModal, setShowProductModal] = useState(false);
  const [editProduct, setEditProduct]           = useState(null);
  const [productForm, setProductForm]           = useState(EMPTY_PRODUCT);
  const [productError, setProductError]         = useState('');
  const [savingProduct, setSavingProduct]       = useState(false);

  const [variantProduct, setVariantProduct]     = useState(null);
  const [showVariantModal, setShowVariantModal] = useState(false);
  const [variantForm, setVariantForm]           = useState(EMPTY_VARIANT);
  const [editVariant, setEditVariant]           = useState(null);
  const [variantError, setVariantError]         = useState('');
  const [savingVariant, setSavingVariant]       = useState(false);

  const addProductBtnRef = useRef(null);
  const addVariantBtnRef = useRef(null);
  const activeTriggerRef = useRef(null);

  // Quick Add State
  const [showColorModal, setShowColorModal] = useState(false);
  const [showSizeModal, setShowSizeModal]   = useState(false);
  const [quickColorForm, setQuickColorForm] = useState(EMPTY_COLOR);
  const [quickSizeForm, setQuickSizeForm]   = useState(EMPTY_SIZE);
  const [savingQuick, setSavingQuick]       = useState(false);
  const [expandedProducts, setExpandedProducts] = useState({});

  const fetchAll = useCallback(async (p = 1) => {
    setLoading(true);
    try {
      const params = new URLSearchParams({ page: p, with_stock: 1 });
      if (search)             params.set('search', search);
      if (filterActive !== '') params.set('is_active', filterActive);
      const [pRes, cRes, sRes] = await Promise.allSettled([
        api.get(`/products?${params}`),
        api.get('/colors'),
        api.get('/sizes'),
      ]);
      if (pRes.status === 'fulfilled') {
        const d = pRes.value.data;
        setProducts(d.data ?? d);
        if (d.last_page) setPagination({ current: d.current_page, last: d.last_page, total: d.total });
      }
      if (cRes.status === 'fulfilled') setColors(cRes.value.data.data ?? cRes.value.data);
      if (sRes.status === 'fulfilled') setSizes(sRes.value.data.data ?? sRes.value.data);
    } catch { setError('فشل تحميل المنتجات'); }
    finally { setLoading(false); }
  }, [search, filterActive]);

  useEffect(() => {
    const t = setTimeout(() => { setPage(1); fetchAll(1); }, 350);
    return () => clearTimeout(t);
  }, [search, filterActive]);

  useEffect(() => { fetchAll(page); }, [page]);

  const openCreate = () => { activeTriggerRef.current = addProductBtnRef.current; setEditProduct(null); setProductForm(EMPTY_PRODUCT); setProductError(''); setShowProductModal(true); };
  const openEdit   = (p) => { setEditProduct(p); setProductForm({ name: p.name, sku: p.sku || '', description: p.description || '', is_active: p.is_active }); setProductError(''); setShowProductModal(true); };

  const handleProductSubmit = async (e) => {
    e.preventDefault(); setSavingProduct(true); setProductError('');
    try {
      let res;
      if (editProduct) {
        res = await api.put(`/products/${editProduct.id}`, productForm);
      } else {
        res = await api.post('/products', productForm);
        const newProduct = res.data.product || res.data;
        
        // If there are initial variants, create them one by one
        if (productForm.initial_variants?.length > 0) {
          for (const v of productForm.initial_variants) {
            const payload = { ...v };
            if (!payload.color_id) delete payload.color_id;
            if (!payload.size_id) delete payload.size_id;
            delete payload.cost_price;
            await api.post(`/products/${newProduct.id}/variants`, payload);
          }
        }
      }
      setShowProductModal(false); 
      fetchAll(page);
    } catch (err) {
      const msgs = err.response?.data?.errors;
      setProductError(msgs ? Object.values(msgs).flat().join(' | ') : (err.response?.data?.message || 'فشل الحفظ'));
    } finally { setSavingProduct(false); }
  };

  const handleQuickColorSubmit = async (e) => {
    e.preventDefault(); setSavingQuick(true);
    try {
      const res = await api.post('/colors', quickColorForm);
      const newColor = res.data.color || res.data;
      setColors(prev => [...prev, newColor]);
      // If we were adding a variant, select the new color
      if (showVariantModal) vf('color_id', newColor.id);
      setShowColorModal(false); setQuickColorForm(EMPTY_COLOR);
    } catch (err) { alert(err.response?.data?.message || 'فشل إضافة اللون'); }
    finally { setSavingQuick(false); }
  };

  const handleQuickSizeSubmit = async (e) => {
    e.preventDefault(); setSavingQuick(true);
    try {
      const res = await api.post('/sizes', quickSizeForm);
      const newSize = res.data.size || res.data;
      setSizes(prev => [...prev, newSize]);
      // If we were adding a variant, select the new size
      if (showVariantModal) vf('size_id', newSize.id);
      setShowSizeModal(false); setQuickSizeForm(EMPTY_SIZE);
    } catch (err) { alert(err.response?.data?.message || 'فشل إضافة الحجم'); }
    finally { setSavingQuick(false); }
  };

  const handleToggleProduct = async (p) => {
    try { await api.put(`/products/${p.id}`, { is_active: !p.is_active }); fetchAll(page); }
    catch { alert('فشل تحديث المنتج'); }
  };

  const openAddVariant = (e, product) => {
    activeTriggerRef.current = e?.currentTarget || null;
    setVariantProduct(product);
    setEditVariant(null);
    setVariantForm(EMPTY_VARIANT);
    setVariantError('');
    setShowVariantModal(true);
  };

  const openEditVariant = (e, product, variant) => {
    activeTriggerRef.current = e?.currentTarget || null;
    setVariantProduct(product);
    setEditVariant(variant);
    setVariantForm({
      sku: variant.sku || '',
      selling_price: variant.selling_price || '',
      color_id: variant.color_id || '',
      size_id: variant.size_id || '',
    });
    setVariantError('');
    setShowVariantModal(true);
  };

  const closeVariantModal = () => {
    setShowVariantModal(false);
    setVariantProduct(null);
    setEditVariant(null);
  };

  const handleVariantSubmit = async (e) => {
    e.preventDefault(); setSavingVariant(true); setVariantError('');
    const startTime = Date.now();
    try {
      const payload = { ...variantForm };
      if (!payload.color_id) delete payload.color_id;
      if (!payload.size_id) delete payload.size_id;
      delete payload.cost_price;
      
      if (editVariant) {
        await api.put(`/products/${variantProduct.id}/variants/${editVariant.id}`, payload);
      } else {
        await api.post(`/products/${variantProduct.id}/variants`, payload);
      }
      
      const elapsed = Date.now() - startTime;
      const delay = Math.max(1000, Math.min(3000, 2000 - elapsed));
      await new Promise(r => setTimeout(r, delay));
      setShowVariantModal(false);
      setVariantProduct(null);
      setEditVariant(null);
      fetchAll(page);
    } catch (err) {
      const msgs = err.response?.data?.errors;
      setVariantError(msgs ? Object.values(msgs).flat().join(' | ') : (err.response?.data?.error || err.response?.data?.message || 'فشل الحفظ'));
    } finally { setSavingVariant(false); }
  };

  const handleDeleteVariant = async (product, variant) => {
    const ok = await confirm({ title: 'حذف المتغير', message: `حذف المتغير "${variant.sku}"؟`, type: 'danger' });
    if (!ok) return;
    try {
      await api.delete(`/products/${product.id}/variants/${variant.id}`);
      fetchAll(page);
    } catch { /* silent */ }
  };

  const pf = (k, v) => setProductForm(p => ({ ...p, [k]: v }));
  const vf = (k, v) => setVariantForm(p => ({ ...p, [k]: v }));
  const totalStock = (variants) => (variants || []).reduce((sum, v) => sum + (v.stocks?.reduce((s, st) => s + (st.qty || 0), 0) ?? 0), 0);

  if (error) return <div className="card" style={{ borderLeft: '4px solid var(--danger-color)' }}><p className="text-danger">{error}</p><button className="btn-secondary" onClick={() => fetchAll(1)}>إعادة محاولة</button></div>;

  return (
    <div>
      <PageNavbar
        title="المنتجات"
        subtitle="إدارة الكتالوج والمخزون"
        breadcrumbs={['الكتالوج', 'المنتجات']}
      />

      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(220px, 1fr))', gap: '16px', marginBottom: '24px' }}>
        <StatCard label="إجمالي المنتجات" value={pagination?.total || products.length} color="#3b82f6" icon={<Package size={24} />} />
        <StatCard label="المنتجات النشطة" value={products.filter(p => p.is_active).length} color="#10b981" icon={<CheckCircle size={24} />} />
        <StatCard label="إجمالي المتغيرات" value={products.reduce((acc, p) => acc + (p.variants?.length || 0), 0)} color="#8b5cf6" icon={<Tags size={24} />} />
      </div>
      {/* Product Side Panel */}
      <SidePanel
        isOpen={showProductModal}
        onClose={() => setShowProductModal(false)}
        triggerRef={activeTriggerRef}
        variant="glass"
        title={editProduct ? 'تعديل المنتج' : 'إضافة منتج جديد'}
        subtitle={editProduct ? 'تحديث بيانات المنتج' : 'إنشاء منتج جديد في الكتالوج'}
        icon={<Package />}
        accent="#6366f1"
        width="680px"
        footer={
          <>
            <button type="button" className="btn-secondary" onClick={() => setShowProductModal(false)} style={{ flex: 1, borderRadius: '14px', padding: '14px 16px', fontWeight: 800, fontSize: '14px' }}>إلغاء</button>
            <button form="product-form" type="submit" className="btn-magic" disabled={savingProduct} style={{ flex: 2, borderRadius: '14px', padding: '14px 18px', display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '8px', fontWeight: 800, fontSize: '14px', opacity: savingProduct ? 0.65 : 1, boxShadow: '0 10px 28px rgba(37,99,235,0.35)' }}>
              {savingProduct ? <><Loader size={15} style={{ animation: 'spin 1s linear infinite' }} /> جاري الحفظ...</> : (editProduct ? '✓ حفظ التغييرات' : '+ إنشاء المنتج')}
            </button>
          </>
        }
      >
        {productError && (
          <div style={PM.alertErr}>
            ⚠ {productError}
          </div>
        )}
        <form id="product-form" onSubmit={handleProductSubmit} style={PM.stack}>
          <div style={PM.formShell('indigo')}>
            <div style={{ ...PM.sectionKicker, marginBottom: '14px' }}>
              <Package size={20} color="#4f46e5" strokeWidth={2.25} />
              <span style={{ ...PM.kickerText, color: '#4338ca' }}>بيانات المنتج</span>
            </div>
          <div style={PM.field}>
            <label style={LBL}>اسم المنتج *</label>
            <input className="input-field" style={inputShell()} required value={productForm.name} onChange={e => pf('name', e.target.value)} placeholder="مثال: حذاء جلد كلاسيكي" {...inputAccentHandlers('#6366f1')} />
          </div>
          <div style={PM.field}>
            <label style={LBL}>رمز المنتج (SKU)</label>
            <input className="input-field" style={inputShell()} value={productForm.sku} onChange={e => pf('sku', e.target.value)} placeholder="مثال: SHOE-CLS-001" {...inputAccentHandlers('#6366f1')} />
          </div>
          <div style={PM.field}>
            <label style={LBL}>الوصف</label>
            <textarea className="input-field" style={{ ...inputShell(), resize: 'vertical', minHeight: '96px' }} rows={3} value={productForm.description} onChange={e => pf('description', e.target.value)} {...inputAccentHandlers('#6366f1')} />
          </div>
          </div>
          {!editProduct && (
            <div style={PM.card}>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', gap: '12px', marginBottom: '12px', flexWrap: 'wrap' }}>
                <div>
                  <h4 style={{ margin: 0, fontSize: '14px', fontWeight: 800, color: '#0f172a' }}>المتغيرات الأولية (اختياري)</h4>
                  <p style={{ margin: '8px 0 0', fontSize: '12px', color: '#64748b', lineHeight: 1.55, fontWeight: 500 }}>
                    أضف SKU وسعر البيع واللون والمقاس. <strong>سعر الشراء والتكلفة</strong> يُسجَّلان لاحقاً من شاشة المخزون عند استلام البضاعة.
                  </p>
                </div>
                <button type="button" onClick={() => pf('initial_variants', [...(productForm.initial_variants || []), { ...EMPTY_VARIANT }])} style={{ padding: '10px 16px', fontSize: '12px', flexShrink: 0, borderRadius: '12px', border: 'none', cursor: 'pointer', fontWeight: 800, color: '#fff', background: 'linear-gradient(135deg, #4f46e5 0%, #6366f1 50%, #7c3aed 100%)', boxShadow: '0 8px 22px rgba(79,70,229,0.38)' }}>+ إضافة سطر</button>
              </div>
              {productForm.initial_variants?.length > 0 ? (
                <div style={{ display: 'flex', flexDirection: 'column', gap: '10px' }}>
                  {productForm.initial_variants.map((v, idx) => (
                    <div key={idx} style={PM.variantRow}>
                      <div style={PM.field}>
                        <span style={PM.lblSm}>اللون</span>
                        <div style={{ display: 'flex', gap: '6px' }}>
                          <select className="input-field" style={{ ...inputShell('11px'), flex: 1 }} value={v.color_id} onChange={e => { const n = [...productForm.initial_variants]; n[idx].color_id = e.target.value; pf('initial_variants', n); }} {...inputAccentHandlers('#6366f1')}>
                            <option value="">—</option>{colors.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}
                          </select>
                          <button type="button" style={PM.plusBtn('#6366f1')} onMouseEnter={e => { e.currentTarget.style.transform = 'scale(1.04)'; }} onMouseLeave={e => { e.currentTarget.style.transform = 'none'; }} onClick={() => setShowColorModal(true)}>+</button>
                        </div>
                      </div>
                      <div style={PM.field}>
                        <span style={PM.lblSm}>المقاس</span>
                        <div style={{ display: 'flex', gap: '6px' }}>
                          <select className="input-field" style={{ ...inputShell('11px'), flex: 1 }} value={v.size_id} onChange={e => { const n = [...productForm.initial_variants]; n[idx].size_id = e.target.value; pf('initial_variants', n); }} {...inputAccentHandlers('#6366f1')}>
                            <option value="">—</option>{sizes.map(s => <option key={s.id} value={s.id}>{s.name}</option>)}
                          </select>
                          <button type="button" style={PM.plusBtn('#6366f1')} onMouseEnter={e => { e.currentTarget.style.transform = 'scale(1.04)'; }} onMouseLeave={e => { e.currentTarget.style.transform = 'none'; }} onClick={() => setShowSizeModal(true)}>+</button>
                        </div>
                      </div>
                      <div style={PM.field}>
                        <span style={PM.lblSm}>SKU</span>
                        <input className="input-field" style={inputShell('11px')} placeholder="رمز المتغير" value={v.sku} onChange={e => { const n = [...productForm.initial_variants]; n[idx].sku = e.target.value; pf('initial_variants', n); }} {...inputAccentHandlers('#6366f1')} />
                      </div>
                      <div style={PM.field}>
                        <span style={PM.lblSm}>سعر البيع (ج.م)</span>
                        <input type="number" className="input-field" style={inputShell('11px')} min="0" step="0.01" placeholder="0" value={v.selling_price} onChange={e => { const n = [...productForm.initial_variants]; n[idx].selling_price = e.target.value; pf('initial_variants', n); }} {...inputAccentHandlers('#6366f1')} />
                      </div>
                      <button type="button" aria-label="حذف السطر" style={{ alignSelf: 'end', background: 'linear-gradient(180deg, #fef2f2, #fee2e2)', border: '1px solid #fca5a5', borderRadius: '14px', color: '#b91c1c', cursor: 'pointer', padding: '11px', display: 'flex', alignItems: 'center', justifyContent: 'center', boxShadow: '0 4px 12px rgba(220,38,38,0.12)' }} onClick={() => pf('initial_variants', productForm.initial_variants.filter((_, i) => i !== idx))}><X size={16} /></button>
                    </div>
                  ))}
                </div>
              ) : (
                <p style={{ margin: 0, fontSize: '13px', color: '#94a3b8', textAlign: 'center', padding: '8px 0' }}>يمكنك إضافة متغيرات (ألوان/مقاسات) مع إنشاء المنتج، أو لاحقاً من «المتغيرات».</p>
              )}
            </div>
          )}
          <label style={{ fontSize: '13px', fontWeight: 800, display: 'flex', alignItems: 'center', gap: '12px', cursor: 'pointer', color: '#0f172a', padding: '16px 18px', borderRadius: '16px', border: '1px solid rgba(148,163,184,0.35)', background: 'linear-gradient(135deg, #ffffff 0%, #f1f5f9 100%)', boxShadow: '0 6px 20px rgba(15,23,42,0.06)' }}>
            <input type="checkbox" checked={!!productForm.is_active} onChange={e => pf('is_active', e.target.checked)} style={{ width: '20px', height: '20px', accentColor: '#6366f1', cursor: 'pointer' }} />
            المنتج نشط ويظهر في الكتالوج
          </label>
        </form>
      </SidePanel>

      {/* Variant Side Panel */}
      <SidePanel
        isOpen={showVariantModal && !!variantProduct}
        onClose={closeVariantModal}
        triggerRef={activeTriggerRef}
        variant="glass"
        title={editVariant ? "تعديل المتغير" : "إضافة متغير جديد"}
        subtitle={variantProduct ? `المنتج: ${variantProduct.name}` : ''}
        icon={<Tags />}
        accent="#8b5cf6"
        width="500px"
        footer={
          <>
            <button type="button" className="btn-secondary" onClick={closeVariantModal} style={{ flex: 1, borderRadius: '14px', padding: '14px 16px', fontWeight: 800, fontSize: '14px' }}>إلغاء</button>
            <button form="variant-form" type="submit" className="btn-magic" disabled={savingVariant} style={{ flex: 2, borderRadius: '14px', padding: '14px 18px', display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '8px', fontWeight: 800, fontSize: '14px', opacity: savingVariant ? 0.65 : 1, boxShadow: '0 10px 28px rgba(124,58,237,0.38)' }}>
              {savingVariant ? <><Loader size={15} style={{ animation: 'spin 1s linear infinite' }} /> جاري الحفظ...</> : (editVariant ? '✓ حفظ التعديلات' : '+ إضافة متغير')}
            </button>
          </>
        }
      >
        {variantError && (
          <div style={PM.alertErr}>
            ⚠ {variantError}
          </div>
        )}
        <form id="variant-form" onSubmit={handleVariantSubmit} style={PM.stack}>
          <div style={PM.formShell('violet')}>
            <div style={{ ...PM.sectionKicker, marginBottom: '14px' }}>
              <Sparkles size={20} color="#7c3aed" strokeWidth={2.25} />
              <span style={{ ...PM.kickerText, color: '#6d28d9' }}>تعريف المتغير</span>
            </div>
          <div style={PM.field}>
            <label style={LBL}>رمز المتغير (SKU) *</label>
            <input className="input-field" style={inputShell()} required value={variantForm.sku} onChange={e => vf('sku', e.target.value)} placeholder="SHOE-BLK-42" {...inputAccentHandlers('#8b5cf6')} />
          </div>
          <div style={PM.field}>
            <label style={LBL}>سعر البيع (ج.م) *</label>
            <input type="number" className="input-field" style={inputShell()} required min="0" step="0.01" value={variantForm.selling_price} onChange={e => vf('selling_price', e.target.value)} {...inputAccentHandlers('#8b5cf6')} />
          </div>
          <div style={PM.hintBox}>
            <div style={PM.hintIcon}><Warehouse size={22} strokeWidth={2} /></div>
            <div>
              <div style={{ fontSize: '13px', fontWeight: 900, color: '#4c1d95', marginBottom: '6px', letterSpacing: '-0.01em' }}>التكلفة من المخزون</div>
              <p style={{ margin: 0, fontSize: '12.5px', lineHeight: 1.65, color: '#5b21b6', fontWeight: 600 }}>
                سعر الشراء والتكلفة يُسجَّلان تلقائياً عند <strong>إضافة الكمية</strong> أو <strong>استلام شحنة</strong> بسعر الشراء الفعلي — مش من هنا.
              </p>
            </div>
          </div>
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '16px' }}>
            <div style={PM.field}>
              <label style={LBL}>اللون</label>
              <div style={{ display: 'flex', gap: '8px' }}>
                <select className="input-field" style={{ ...inputShell(), flex: 1 }} value={variantForm.color_id} onChange={e => vf('color_id', e.target.value)} {...inputAccentHandlers('#8b5cf6')}>
                  <option value="">— بدون لون —</option>
                  {colors.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}
                </select>
                <button type="button" style={PM.plusBtn('#8b5cf6')} onMouseEnter={e => { e.currentTarget.style.transform = 'scale(1.04)'; }} onMouseLeave={e => { e.currentTarget.style.transform = 'none'; }} onClick={() => setShowColorModal(true)}>+</button>
              </div>
            </div>
            <div style={PM.field}>
              <label style={LBL}>الحجم</label>
              <div style={{ display: 'flex', gap: '8px' }}>
                <select className="input-field" style={{ ...inputShell(), flex: 1 }} value={variantForm.size_id} onChange={e => vf('size_id', e.target.value)} {...inputAccentHandlers('#8b5cf6')}>
                  <option value="">— بدون حجم —</option>
                  {sizes.map(s => <option key={s.id} value={s.id}>{s.name}</option>)}
                </select>
                <button type="button" style={PM.plusBtn('#8b5cf6')} onMouseEnter={e => { e.currentTarget.style.transform = 'scale(1.04)'; }} onMouseLeave={e => { e.currentTarget.style.transform = 'none'; }} onClick={() => setShowSizeModal(true)}>+</button>
              </div>
            </div>
          </div>
          </div>
        </form>
      </SidePanel>

      {/* Header + Filters */}
      <div className="card" style={{ marginBottom: '16px', padding: '16px 24px' }}>
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexWrap: 'wrap', gap: '12px' }}>
          <div>
            <h2 style={{ margin: 0 }}>كتالوج المنتجات</h2>
            <p style={{ margin: '4px 0 0', color: 'var(--text-muted)', fontSize: '14px' }}>
              {pagination ? `${pagination.total} منتج` : `${products.length} منتج`}
            </p>
          </div>
          <div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap', alignItems: 'center' }}>
            <input className="input-field" style={{ margin: 0, width: '220px' }} placeholder="ابحث بالاسم أو الرمز…" value={search} onChange={e => setSearch(e.target.value)} />
            <select className="input-field" style={{ margin: 0, width: '130px' }} value={filterActive} onChange={e => setFilterActive(e.target.value)}>
              <option value="">كل الحالات</option>
              <option value="1">النشطة فقط</option>
              <option value="0">غير النشطة</option>
            </select>
            <a href="/catalog/attributes" className="btn-secondary" style={{ textDecoration: 'none', fontSize: '13px' }}>الألوان والأحجام</a>
            <button className="btn-magic" ref={addProductBtnRef} onClick={openCreate}>+ إضافة منتج</button>
          </div>
        </div>
      </div>

      {/* Table */}
      <div className="card" style={{ overflow: 'visible' }}>
        {loading ? (
          [...Array(5)].map((_, i) => <div key={i} className="skeleton" style={{ height: '44px', marginBottom: '8px' }} />)
        ) : products.length === 0 ? (
          <div style={{ textAlign: 'center', padding: '48px', color: 'var(--text-muted)' }}>
            {search ? `لا توجد منتجات مطابقة لـ "${search}"` : 'لا توجد منتجات حتى الآن'}
          </div>
        ) : (
          <>
            <div className="table-wrapper">
              <table>
                <thead>
                  <tr>
                    <th style={{ width: '40px' }}></th>
                    <th>اسم المنتج</th>
                    <th>الرمز</th>
                    <th>المتغيرات</th>
                    <th>إجمالي المخزون</th>
                    <th>الحالة</th>
                    <th>الإجراءات</th>
                  </tr>
                </thead>
                <tbody>
                  {products.map(p => {
                    const stock = totalStock(p.variants);
                    const isExpanded = !!expandedProducts[p.id];
                    const hasVariants = p.variants?.length > 0;
                    return (
                    <>
                      <tr key={p.id} style={{ backgroundColor: variantProduct?.id === p.id ? '#F0FFF4' : isExpanded ? '#f0f9ff' : 'transparent', cursor: hasVariants ? 'pointer' : 'default' }} onClick={() => hasVariants && setExpandedProducts(prev => ({ ...prev, [p.id]: !prev[p.id] }))}>
                        <td style={{ textAlign: 'center', width: '40px' }}>
                          {hasVariants && (
                            <span style={{ display: 'inline-flex', transition: 'transform 0.2s', transform: isExpanded ? 'rotate(180deg)' : 'rotate(0deg)' }}>
                              <ChevronDown size={18} color="#64748b" />
                            </span>
                          )}
                        </td>
                        <td style={{ fontWeight: 500 }}>{p.name}</td>
                        <td style={{ color: 'var(--text-muted)', fontSize: '13px', fontFamily: 'monospace' }}>{p.sku || '—'}</td>
                        <td><span style={{ backgroundColor: '#EDE7F6', color: '#512DA8', padding: '3px 8px', borderRadius: '4px', fontSize: '12px', fontWeight: 500 }}>{p.variants?.length || 0} متغير</span></td>
                        <td>
                          <span style={{ fontWeight: 700, fontSize: '15px', color: stock === 0 ? '#C62828' : stock <= 10 ? '#E65100' : '#2D6A4F' }}>{stock}</span>
                          <span style={{ fontSize: '11px', color: '#999', marginLeft: '4px' }}>وحدة</span>
                        </td>
                        <td>
                          <button onClick={(e) => { e.stopPropagation(); handleToggleProduct(p); }} style={{ backgroundColor: p.is_active ? '#E8F5E9' : '#FFEBEE', color: p.is_active ? '#2D6A4F' : '#C62828', border: 'none', padding: '4px 10px', borderRadius: '20px', fontSize: '12px', fontWeight: 600, cursor: 'pointer' }}>
                            {p.is_active ? '● نشط' : '○ غير نشط'}
                          </button>
                        </td>
                        <td>
                          <div style={{ display: 'flex', gap: '6px', flexWrap: 'wrap', alignItems: 'center' }} onClick={e => e.stopPropagation()}>
                          <button className="btn-secondary" style={{ padding: '4px 10px', fontSize: '12px' }} onClick={() => openEdit(p)}>تعديل</button>
                          <button className="btn" style={{ padding: '4px 10px', fontSize: '12px', backgroundColor: '#5C6BC0' }} onClick={(e) => openAddVariant(e, p)}>
                            + متغير
                          </button>
                          </div>
                        </td>
                      </tr>
                      {isExpanded && hasVariants && (
                        <tr key={`${p.id}-variants`}>
                          <td colSpan={7} style={{ padding: 0, border: 'none' }}>
                            <div style={{ padding: '12px 16px 16px 56px', background: '#f8fafc', borderBottom: '2px solid #e2e8f0' }}>
                              <table style={{ width: '100%', borderCollapse: 'collapse' }}>
                                <thead>
                                  <tr style={{ borderBottom: '1px solid #e2e8f0' }}>
                                    <th style={{ padding: '8px 12px', fontSize: '12px', fontWeight: 700, color: '#64748b', textAlign: 'right' }}>SKU</th>
                                    <th style={{ padding: '8px 12px', fontSize: '12px', fontWeight: 700, color: '#64748b', textAlign: 'right' }}>اللون</th>
                                    <th style={{ padding: '8px 12px', fontSize: '12px', fontWeight: 700, color: '#64748b', textAlign: 'right' }}>الحجم</th>
                                    <th style={{ padding: '8px 12px', fontSize: '12px', fontWeight: 700, color: '#64748b', textAlign: 'right' }}>سعر البيع</th>
                                    <th style={{ padding: '8px 12px', fontSize: '12px', fontWeight: 700, color: '#64748b', textAlign: 'right' }}>المخزون</th>
                                    <th style={{ padding: '8px 12px', fontSize: '12px', fontWeight: 700, color: '#64748b', textAlign: 'right' }}>الحالة</th>
                                    <th style={{ padding: '8px 12px', fontSize: '12px', fontWeight: 700, color: '#64748b', textAlign: 'right' }}>الإجراءات</th>
                                  </tr>
                                </thead>
                                <tbody>
                                  {p.variants.map(v => {
                                    const vStock = v.stocks?.reduce((s, st) => s + (st.qty || 0), 0) ?? 0;
                                    const cost = parseFloat(v.cost_price || 0);
                                    return (
                                      <tr key={v.id} style={{ borderBottom: '1px solid #f1f5f9' }}>
                                        <td style={{ padding: '10px 12px' }}>
                                          <code style={{ background: 'rgba(14, 165, 233, 0.05)', color: '#0ea5e9', padding: '4px 10px', borderRadius: '8px', fontSize: '12px', fontWeight: 700 }}>{v.sku || '—'}</code>
                                        </td>
                                        <td style={{ padding: '10px 12px' }}>
                                          {v.color ? (
                                            <span style={{ display: 'flex', alignItems: 'center', gap: '6px', fontSize: '13px', fontWeight: 600 }}>
                                              <span style={{ width: '12px', height: '12px', borderRadius: '50%', backgroundColor: v.color.hex_code || '#ccc', border: '1px solid rgba(0,0,0,0.1)', flexShrink: 0 }} />
                                              {v.color.name}
                                            </span>
                                          ) : <span style={{ color: '#94a3b8', fontSize: '12px' }}>—</span>}
                                        </td>
                                        <td style={{ padding: '10px 12px' }}>
                                          {v.size ? (
                                            <span style={{ background: 'rgba(0,0,0,0.04)', padding: '4px 10px', borderRadius: '8px', fontSize: '12px', fontWeight: 800 }}>{v.size.name}</span>
                                          ) : <span style={{ color: '#94a3b8', fontSize: '12px' }}>—</span>}
                                        </td>
                                        <td style={{ padding: '10px 12px', fontWeight: 700, fontSize: '13px', color: '#1e293b' }}>
                                          {v.selling_price ? `${parseFloat(v.selling_price).toLocaleString()} ج.م` : '—'}
                                        </td>
                                        <td style={{ padding: '10px 12px', fontWeight: 900, fontSize: '14px', color: vStock === 0 ? '#f43f5e' : vStock <= 5 ? '#f59e0b' : '#10b981' }}>
                                          {vStock}
                                        </td>
                                        <td style={{ padding: '10px 12px' }}>
                                          <span style={{
                                            background: v.is_active ? 'rgba(16, 185, 129, 0.1)' : 'rgba(148, 163, 184, 0.1)',
                                            color: v.is_active ? '#10b981' : '#64748b',
                                            padding: '4px 10px', borderRadius: '20px', fontSize: '11px', fontWeight: 700
                                          }}>{v.is_active ? 'نشط' : 'غير نشط'}</span>
                                        </td>
                                        <td style={{ padding: '10px 12px' }}>
                                          <div style={{ display: 'flex', gap: '8px', alignItems: 'center' }}>
                                            <button
                                              type="button"
                                              onClick={(e) => { e.stopPropagation(); openEditVariant(e, p, v); }}
                                              className="btn-secondary"
                                              style={{ padding: '6px 12px', fontSize: '12px', borderRadius: '10px', display: 'inline-flex', alignItems: 'center', height: '32px' }}
                                            >
                                              تعديل
                                            </button>
                                            <button
                                              type="button"
                                              onClick={(e) => { e.stopPropagation(); handleDeleteVariant(p, v); }}
                                              style={{
                                                background: 'linear-gradient(180deg,#fff1f2,#ffe4e6)', border: '1px solid #fda4af',
                                                borderRadius: '10px', cursor: 'pointer', padding: '6px 12px', fontSize: '12px',
                                                color: '#be123c', fontWeight: 800, transition: 'transform 0.15s ease, box-shadow 0.15s ease',
                                                boxShadow: '0 2px 6px rgba(225,29,72,0.08)',
                                                display: 'inline-flex', alignItems: 'center', height: '32px'
                                              }}
                                              onMouseEnter={(e) => { e.currentTarget.style.transform = 'translateY(-1px)'; e.currentTarget.style.boxShadow = '0 4px 12px rgba(225,29,72,0.15)'; }}
                                              onMouseLeave={(e) => { e.currentTarget.style.transform = 'none'; e.currentTarget.style.boxShadow = '0 2px 6px rgba(225,29,72,0.08)'; }}
                                            >
                                              حذف
                                            </button>
                                          </div>
                                        </td>
                                      </tr>
                                    );
                                  })}
                                </tbody>
                              </table>
                            </div>
                          </td>
                        </tr>
                      )}
                    </>
                    );
                  })}
                </tbody>
              </table>
            </div>
            {pagination && pagination.last > 1 && (
              <div style={{ display: 'flex', justifyContent: 'center', alignItems: 'center', gap: '8px', marginTop: '20px' }}>
                <button className="btn-secondary" style={{ padding: '6px 14px', fontSize: '13px' }} disabled={page === 1} onClick={() => setPage(p => p - 1)}>→ السابق</button>
                <span style={{ fontSize: '13px', color: 'var(--text-muted)' }}>صفحة {pagination.current} من {pagination.last}</span>
                <button className="btn-secondary" style={{ padding: '6px 14px', fontSize: '13px' }} disabled={page === pagination.last} onClick={() => setPage(p => p + 1)}>التالي ←</button>
              </div>
            )}
          </>
        )}
      </div>



      {/* ── Quick Create Color Modal ── */}
      <AppModal
        isOpen={showColorModal}
        onClose={() => setShowColorModal(false)}
        title="إضافة لون جديد"
        width="400px"
        headerColor="#ec4899"
        zIndex={4000}
      >
        <form onSubmit={handleQuickColorSubmit}>
          <div style={{ marginBottom: '16px' }}>
            <label style={{ fontSize: '13px', fontWeight: 700, display: 'block', marginBottom: '8px', color: '#1e293b' }}>اسم اللون *</label>
            <input 
              className="input-field" 
              style={{ marginBottom: 0, padding: '12px 16px', fontSize: '14px', border: '2px solid #e2e8f0', borderRadius: '12px' }}
              onFocus={(e) => e.target.style.borderColor = '#ec4899'}
              onBlur={(e) => e.target.style.borderColor = '#e2e8f0'}
              required 
              value={quickColorForm.name} 
              onChange={e => setQuickColorForm(p => ({ ...p, name: e.target.value }))} 
              placeholder="مثال: أحمر ملكي"
            />
          </div>
          
          <div style={{ marginBottom: '20px' }}>
            <label style={{ fontSize: '13px', fontWeight: 700, display: 'block', marginBottom: '8px', color: '#1e293b' }}>الكود (Hex)</label>
            <input 
              type="color" 
              style={{ width: '100%', height: '50px', padding: 0, border: '2px solid #e2e8f0', borderRadius: '12px', cursor: 'pointer' }} 
              value={quickColorForm.hex_code} 
              onChange={e => setQuickColorForm(p => ({ ...p, hex_code: e.target.value }))}
            />
          </div>
          
          <div style={{ display: 'flex', gap: '10px' }}>
            <button type="button" className="btn-secondary" onClick={() => setShowColorModal(false)} style={{ flex: 1 }}>إلغاء</button>
            <button type="submit" className="btn-magic" disabled={savingQuick} style={{ flex: 1, opacity: savingQuick ? 0.6 : 1 }}>
              {savingQuick ? 'جاري الحفظ...' : '+ إضافة'}
            </button>
          </div>
        </form>
      </AppModal>

      {/* ── Quick Create Size Modal ── */}
      <AppModal
        isOpen={showSizeModal}
        onClose={() => setShowSizeModal(false)}
        title="إضافة مقاس جديد"
        width="400px"
        headerColor="#8b5cf6"
        zIndex={4000}
      >
        <form onSubmit={handleQuickSizeSubmit}>
          <div style={{ marginBottom: '20px' }}>
            <label style={{ fontSize: '13px', fontWeight: 700, display: 'block', marginBottom: '8px', color: '#1e293b' }}>اسم المقاس *</label>
            <input 
              className="input-field" 
              style={{ marginBottom: 0, padding: '12px 16px', fontSize: '14px', border: '2px solid #e2e8f0', borderRadius: '12px' }}
              onFocus={(e) => e.target.style.borderColor = '#8b5cf6'}
              onBlur={(e) => e.target.style.borderColor = '#e2e8f0'}
              required 
              value={quickSizeForm.name} 
              onChange={e => setQuickSizeForm(p => ({ ...p, name: e.target.value }))} 
              placeholder="مثال: XL أو 42"
            />
          </div>
          
          <div style={{ display: 'flex', gap: '10px' }}>
            <button type="button" className="btn-secondary" onClick={() => setShowSizeModal(false)} style={{ flex: 1 }}>إلغاء</button>
            <button type="submit" className="btn-magic" disabled={savingQuick} style={{ flex: 1, opacity: savingQuick ? 0.6 : 1 }}>
              {savingQuick ? 'جاري الحفظ...' : '+ إضافة'}
            </button>
          </div>
        </form>
      </AppModal>
    </div>
  );
};

const OVL = { position: 'fixed', inset: 0, backgroundColor: 'rgba(15,23,42,0.48)', backdropFilter: 'blur(5px)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 1000, padding: '16px' };
const MDL = { backgroundColor: '#fff', borderRadius: '16px', padding: '0', maxHeight: '88vh', overflowY: 'auto', boxShadow: '0 24px 64px rgba(0,0,0,0.18)', display: 'flex', flexDirection: 'column' };
const LBL = { fontSize: '13px', fontWeight: 800, display: 'block', marginBottom: '8px', color: '#0f172a', letterSpacing: '-0.01em' };
const ERR = { backgroundColor: '#FFF0F0', border: '1px solid #FFCDD2', borderRadius: '6px', padding: '10px 14px', marginBottom: '16px', color: '#C62828', fontSize: '14px' };
const VTH = { padding: '12px 14px', textAlign: 'right', fontWeight: 700, fontSize: '11px', color: '#64748b', textTransform: 'uppercase', letterSpacing: '0.06em', whiteSpace: 'nowrap', borderBottom: '2px solid #e2e8f0' };
const VTD = { padding: '12px 14px', fontSize: '13px', whiteSpace: 'nowrap', borderBottom: '1px solid #f1f5f9' };

export default ProductsManager;
