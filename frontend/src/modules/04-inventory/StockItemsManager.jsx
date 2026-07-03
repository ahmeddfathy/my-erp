import React, { useState, useEffect, useMemo } from 'react';
import { motion, AnimatePresence } from 'framer-motion';
import {
  QrCode, Plus, Search, Printer, Eye, X, Package,
  Truck, Filter, RefreshCw, CheckCircle, ScanLine,
  Download, Hash, Box, AlertCircle, ChevronLeft, Calendar, DollarSign
} from 'lucide-react';
import api from '../../config/api';
import PageNavbar from '../../components/PageNavbar';

const StockItemsManager = () => {
  const [items, setItems] = useState([]);
  const [stats, setStats] = useState(null);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');

  // Filters
  const [filterVariant, setFilterVariant] = useState('');
  const [filterStatus, setFilterStatus] = useState('');
  const [filterPrinted, setFilterPrinted] = useState('');

  // Lookups
  const [products, setProducts] = useState([]);
  const [warehouses, setWarehouses] = useState([]);

  // Generate modal
  const [showGenerate, setShowGenerate] = useState(false);
  const [genForm, setGenForm] = useState({ variant_id: '', warehouse_id: '', unit_cost: '', quantity: 1 });
  const [genSaving, setGenSaving] = useState(false);
  const [genError, setGenError] = useState('');
  const [genResult, setGenResult] = useState(null);

  // Scan modal
  const [showScan, setShowScan] = useState(false);
  const [scanCode, setScanCode] = useState('');
  const [scanResult, setScanResult] = useState(null);
  const [scanError, setScanError] = useState('');

  // Print selection
  const [selectedItems, setSelectedItems] = useState(new Set());
  const [showPrint, setShowPrint] = useState(false);
  const [printData, setPrintData] = useState([]);

  // Detail modal
  const [showDetail, setShowDetail] = useState(null);

  const fetchAll = async () => {
    setLoading(true);
    try {
      const params = new URLSearchParams();
      if (filterVariant) params.set('variant_id', filterVariant);
      if (filterStatus) params.set('status', filterStatus);
      if (filterPrinted !== '') params.set('is_printed', filterPrinted);
      if (search) params.set('search', search);
      params.set('per_page', '100');

      const [iRes, sRes, pRes, wRes] = await Promise.allSettled([
        api.get(`/inventory/stock-items?${params.toString()}`),
        api.get('/inventory/stock-items/stats'),
        api.get('/products'),
        api.get('/inventory/warehouses'),
      ]);

      if (iRes.status === 'fulfilled') setItems(iRes.value.data?.data ?? iRes.value.data ?? []);
      if (sRes.status === 'fulfilled') setStats(sRes.value.data);
      if (pRes.status === 'fulfilled') setProducts(pRes.value.data?.data ?? pRes.value.data ?? []);
      if (wRes.status === 'fulfilled') setWarehouses(wRes.value.data?.data ?? wRes.value.data ?? []);
    } finally { setLoading(false); }
  };

  useEffect(() => { fetchAll(); }, [filterVariant, filterStatus, filterPrinted]);

  const handleGenerate = async (e) => {
    e.preventDefault(); setGenSaving(true); setGenError(''); setGenResult(null);
    try {
      const res = await api.post('/inventory/stock-items/generate', genForm);
      setGenResult(res.data);
      fetchAll();
    } catch (err) { setGenError(err.response?.data?.message || 'فشل التوليد'); }
    finally { setGenSaving(false); }
  };

  const handleScan = async () => {
    if (!scanCode.trim()) return;
    setScanResult(null); setScanError('');
    try {
      const res = await api.post('/inventory/stock-items/scan', { qr_code: scanCode.trim() });
      setScanResult(res.data);
    } catch (err) { setScanError(err.response?.data?.message || 'كود غير موجود'); }
  };

  const handlePrint = async () => {
    const ids = [...selectedItems].join(',');
    if (!ids) return;
    try {
      const res = await api.get(`/inventory/stock-items/print?ids=${ids}`);
      setPrintData(res.data.items || []);
      setShowPrint(true);
      await api.post('/inventory/stock-items/mark-printed', { item_ids: [...selectedItems] });
      fetchAll();
    } catch (err) { alert('فشل تحضير الطباعة'); }
  };

  const handlePrintAll = async () => {
    const unprinted = items.filter(i => !i.is_printed).map(i => i.id);
    if (unprinted.length === 0) { alert('كل القطع مطبوعة بالفعل'); return; }
    setSelectedItems(new Set(unprinted));
    try {
      const res = await api.get(`/inventory/stock-items/print?ids=${unprinted.join(',')}`);
      setPrintData(res.data.items || []);
      setShowPrint(true);
      await api.post('/inventory/stock-items/mark-printed', { item_ids: unprinted });
      fetchAll();
    } catch (err) { alert('فشل'); }
  };

  const openDetail = async (itemId) => {
    try {
      const res = await api.get(`/inventory/stock-items/${itemId}`);
      setShowDetail(res.data);
    } catch { alert('فشل تحميل التفاصيل'); }
  };

  const toggleSelect = (id) => {
    setSelectedItems(prev => {
      const s = new Set(prev);
      s.has(id) ? s.delete(id) : s.add(id);
      return s;
    });
  };

  const toggleSelectAll = () => {
    if (selectedItems.size === items.length) setSelectedItems(new Set());
    else setSelectedItems(new Set(items.map(i => i.id)));
  };

  const statusLabels = {
    in_stock: { label: 'في المخزن', color: '#10b981', bg: 'rgba(16, 185, 129, 0.1)' },
    reserved: { label: 'محجوز', color: '#f59e0b', bg: 'rgba(245, 158, 11, 0.1)' },
    shipped:  { label: 'تم الشحن', color: '#0ea5e9', bg: 'rgba(14, 165, 233, 0.1)' },
    returned: { label: 'مرتجع', color: '#f43f5e', bg: 'rgba(244, 63, 94, 0.1)' },
    damaged:  { label: 'تالف', color: '#64748b', bg: 'rgba(100, 116, 139, 0.1)' }
  };

  const allVariants = useMemo(() => {
    const v = [];
    products.forEach(p => {
      (p.variants || []).forEach(vr => {
        v.push({ id: vr.id, label: `${p.name} — ${vr.color?.name || ''} / ${vr.size?.name || ''}`, product: p.name, color: vr.color?.name, size: vr.size?.name });
      });
    });
    return v;
  }, [products]);

  if (loading && items.length === 0) return (
    <div style={{ padding: '40px' }}>
      <div className="skeleton" style={{ height: '60px', borderRadius: '20px', marginBottom: '24px' }} />
      <div className="stats-grid">
        {[...Array(4)].map((_, i) => <div key={i} className="skeleton" style={{ height: '140px', borderRadius: '28px' }} />)}
      </div>
      <div className="skeleton" style={{ height: '400px', borderRadius: '28px', marginTop: '24px' }} />
    </div>
  );

  return (
    <motion.div initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} transition={{ duration: 0.5 }}>
      <PageNavbar
        title="تتبع القطع — QR Code"
        subtitle="توليد وإدارة وطباعة أكواد QR للقطع الفردية لضمان دقة المخزون"
        breadcrumbs={['المخزون', 'تتبع القطع']}
        actions={
          <div style={{ display: 'flex', gap: '12px' }}>
            <button className="btn-secondary" onClick={() => { setScanCode(''); setScanResult(null); setScanError(''); setShowScan(true); }} style={{ display: 'flex', alignItems: 'center', gap: '8px', padding: '10px 20px', borderRadius: '14px' }}>
              <ScanLine size={18} /> سكان QR
            </button>
            <button className="btn-magic" onClick={() => { setGenForm({ variant_id: '', warehouse_id: warehouses[0]?.id || '', unit_cost: '', quantity: 1 }); setGenResult(null); setGenError(''); setShowGenerate(true); }} style={{ display: 'flex', alignItems: 'center', gap: '8px', padding: '10px 20px', borderRadius: '14px' }}>
              <Plus size={18} /> توليد QR Codes
            </button>
          </div>
        }
      />

      {/* Stats Cards */}
      {stats && (
        <div className="stats-grid" style={{ marginBottom: '32px' }}>
          <StatCard label="إجمالي القطع" value={stats.total} color="#0ea5e9" icon={<Box size={24} />} gradient="linear-gradient(135deg, #0ea5e9, #0284c7)" />
          <StatCard label="في المخزن" value={stats.in_stock} color="#10b981" icon={<Package size={24} />} gradient="linear-gradient(135deg, #10b981, #059669)" />
          <StatCard label="مطبوعة" value={stats.printed} color="#6366f1" icon={<Printer size={24} />} gradient="linear-gradient(135deg, #6366f1, #4f46e5)" />
          <StatCard label="بانتظار الطباعة" value={stats.not_printed} color="#f59e0b" icon={<QrCode size={24} />} gradient="linear-gradient(135deg, #f59e0b, #d97706)" badge={stats.not_printed > 0 ? "جديد" : null} />
        </div>
      )}

      {/* Floating Filter Bar */}
      <div className="glass-card" style={{ padding: '16px', display: 'flex', gap: '12px', flexWrap: 'wrap', alignItems: 'center', marginBottom: '32px', borderRadius: '24px' }}>
        <div style={{ position: 'relative', flex: 1, minWidth: '240px' }}>
          <Search size={18} style={{ position: 'absolute', right: '16px', top: '14px', color: '#94a3b8' }} />
          <input
            type="text"
            placeholder="ابحث بكود QR..."
            value={search}
            onChange={e => setSearch(e.target.value)}
            onKeyDown={e => { if (e.key === 'Enter') fetchAll(); }}
            className="input-field"
            style={{ paddingRight: '46px', margin: 0, borderRadius: '16px', background: 'rgba(255,255,255,0.5)' }}
          />
        </div>

        <select className="input-field" style={{ margin: 0, width: '160px', borderRadius: '16px' }} value={filterStatus} onChange={e => setFilterStatus(e.target.value)}>
          <option value="">كل الحالات</option>
          {Object.entries(statusLabels).map(([key, val]) => <option key={key} value={key}>{val.label}</option>)}
        </select>
        <select className="input-field" style={{ margin: 0, width: '150px', borderRadius: '16px' }} value={filterPrinted} onChange={e => setFilterPrinted(e.target.value)}>
          <option value="">حالة الطباعة</option>
          <option value="0">غير مطبوعة</option>
          <option value="1">مطبوعة</option>
        </select>
        <button className="btn-secondary" onClick={fetchAll} style={{ padding: '12px 18px', borderRadius: '16px' }}><RefreshCw size={18} /></button>
      </div>

      {/* Multi-Selection Actions */}
      <AnimatePresence>
        {selectedItems.size > 0 && (
          <motion.div
            initial={{ opacity: 0, y: 20 }}
            animate={{ opacity: 1, y: 0 }}
            exit={{ opacity: 0, y: 20 }}
            style={{
              position: 'fixed', bottom: '32px', left: '50%', transform: 'translateX(-50%)',
              zIndex: 1000, background: '#1e293b', padding: '12px 32px', borderRadius: '24px',
              display: 'flex', alignItems: 'center', gap: '24px', boxShadow: '0 20px 50px rgba(0,0,0,0.3)',
              color: '#fff', border: '1px solid rgba(255,255,255,0.1)'
            }}
          >
            <div style={{ fontSize: '14px', fontWeight: 800 }}>تم تحديد {selectedItems.size} قطعة</div>
            <div style={{ width: '1px', height: '24px', background: 'rgba(255,255,255,0.1)' }} />
            <button className="btn-magic" onClick={handlePrint} style={{ padding: '8px 20px', borderRadius: '12px', fontSize: '13px' }}>
              <Printer size={16} /> طباعة QR المختارة
            </button>
            <button onClick={() => setSelectedItems(new Set())} style={{ color: 'rgba(255,255,255,0.6)', background: 'none', border: 'none', cursor: 'pointer', fontSize: '13px', fontWeight: 700 }}>إلغاء</button>
          </motion.div>
        )}
      </AnimatePresence>

      {/* Main Content Area */}
      <div className="glass-card" style={{ padding: '32px', minHeight: '500px' }}>
        {items.length === 0 ? (
          <div style={{ textAlign: 'center', padding: '100px 20px', color: '#94a3b8' }}>
            <div style={{ width: '80px', height: '80px', background: 'rgba(14, 165, 233, 0.05)', borderRadius: '50%', display: 'flex', alignItems: 'center', justifyContent: 'center', margin: '0 auto 24px' }}>
              <QrCode size={40} style={{ opacity: 0.3 }} />
            </div>
            <div style={{ fontSize: '20px', fontWeight: 900, color: '#1e293b', marginBottom: '8px' }}>لا توجد قطع مخزون مطابقة</div>
            <p style={{ maxWidth: '400px', margin: '0 auto', fontWeight: 600 }}>استخدم "توليد QR Codes" لبدء تتبع القطع أو جرب معايير بحث مختلفة.</p>
          </div>
        ) : (
          <div className="table-wrapper" style={{ border: 'none', boxShadow: 'none', background: 'transparent' }}>
            <table>
              <thead>
                <tr>
                  <th style={{ width: '40px' }}><input type="checkbox" checked={selectedItems.size === items.length && items.length > 0} onChange={toggleSelectAll} style={{ width: '18px', height: '18px' }} /></th>
                  <th>كود QR</th>
                  <th>المنتج / التفاصيل</th>
                  <th>التكلفة</th>
                  <th>الحالة</th>
                  <th>حالة الطباعة</th>
                  <th style={{ textAlign: 'center' }}>الإجراءات</th>
                </tr>
              </thead>
              <tbody>
                {items.map((item, i) => {
                  const st = statusLabels[item.status] || statusLabels.in_stock;
                  return (
                    <motion.tr key={item.id} initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} transition={{ delay: i * 0.03 }}>
                      <td><input type="checkbox" checked={selectedItems.has(item.id)} onChange={() => toggleSelect(item.id)} style={{ width: '18px', height: '18px' }} /></td>
                      <td>
                        <div style={{ fontFamily: 'monospace', fontWeight: 900, color: '#0ea5e9', background: 'rgba(14, 165, 233, 0.08)', padding: '6px 12px', borderRadius: '10px', fontSize: '13px', display: 'inline-block' }}>
                          {item.qr_code}
                        </div>
                      </td>
                      <td>
                        <div style={{ fontWeight: 800, color: '#1e293b', fontSize: '14px' }}>{item.variant?.product?.name || '—'}</div>
                        <div style={{ fontSize: '11px', color: '#94a3b8', fontWeight: 700, marginTop: '2px' }}>
                          {item.variant?.color?.name || '—'} / {item.variant?.size?.name || '—'}
                        </div>
                      </td>

                      <td>
                        <div style={{ fontWeight: 900, color: '#1e293b' }}>{item.unit_cost ? `${parseFloat(item.unit_cost).toLocaleString()} EGP` : '—'}</div>
                      </td>
                      <td>
                        <span style={{ padding: '6px 14px', borderRadius: '12px', fontSize: '11px', fontWeight: 900, backgroundColor: st.bg, color: st.color, display: 'inline-flex', alignItems: 'center', gap: '6px' }}>
                          <div style={{ width: '6px', height: '6px', borderRadius: '50%', backgroundColor: 'currentColor' }} />
                          {st.label}
                        </span>
                      </td>
                      <td>
                        {item.is_printed ? (
                          <div style={{ color: '#10b981', display: 'flex', alignItems: 'center', gap: '6px', fontSize: '12px', fontWeight: 800 }}>
                            <CheckCircle size={14} /> مطبوع ({item.print_count})
                          </div>
                        ) : (
                          <div style={{ color: '#f59e0b', fontSize: '12px', fontWeight: 800, display: 'flex', alignItems: 'center', gap: '6px' }}>
                            <AlertCircle size={14} /> غير مطبوع
                          </div>
                        )}
                      </td>
                      <td style={{ textAlign: 'center' }}>
                        <button className="btn-ghost" style={{ padding: '8px', borderRadius: '10px' }} onClick={() => openDetail(item.id)}>
                          <Eye size={18} />
                        </button>
                      </td>
                    </motion.tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        )}

        {!loading && items.length > 0 && (
          <div style={{ padding: '24px 0 0', marginTop: '24px', borderTop: '1px solid rgba(0,0,0,0.05)', display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
            <span style={{ fontSize: '14px', fontWeight: 800, color: '#94a3b8' }}>إجمالي المعروض: {items.length} قطعة</span>
            <button className="btn-secondary" onClick={handlePrintAll} style={{ display: 'flex', alignItems: 'center', gap: '8px', padding: '10px 20px', borderRadius: '14px', fontWeight: 800 }}>
              <Printer size={18} /> طباعة جميع غير المطبوع
            </button>
          </div>
        )}
      </div>

      {/* ── Generate Modal ── */}
      {showGenerate && (
        <>
          <div onClick={() => setShowGenerate(false)} style={{ position: 'fixed', inset: 0, backgroundColor: 'rgba(15, 23, 42, 0.4)', backdropFilter: 'blur(8px)', zIndex: 2000 }} />
          <motion.div initial={{ opacity: 0, scale: 0.95 }} animate={{ opacity: 1, scale: 1 }} style={{ position: 'fixed', top: '50%', left: '50%', transform: 'translate(-50%, -50%)', width: '560px', zIndex: 2001 }}>
            <div className="glass-card" style={{ padding: '40px', background: '#fff', border: '1px solid rgba(255,255,255,1)', boxShadow: '0 40px 100px rgba(0,0,0,0.2)' }}>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '32px' }}>
                <h3 style={{ margin: 0, fontWeight: 900, fontSize: '24px' }}>توليد QR Codes</h3>
                <button onClick={() => setShowGenerate(false)} className="btn-ghost" style={{ padding: '8px', borderRadius: '12px' }}><X size={24} /></button>
              </div>

              {genResult ? (
                <div style={{ textAlign: 'center' }}>
                  <div style={{ backgroundColor: 'rgba(16, 185, 129, 0.05)', border: '1px solid rgba(16, 185, 129, 0.1)', borderRadius: '24px', padding: '32px', marginBottom: '24px' }}>
                    <div style={{ backgroundColor: '#10b981', color: '#fff', width: '64px', height: '64px', borderRadius: '50%', display: 'flex', alignItems: 'center', justifyContent: 'center', margin: '0 auto 20px' }}>
                      <CheckCircle size={32} />
                    </div>
                    <div style={{ fontSize: '20px', fontWeight: 900, color: '#065f46' }}>{genResult.message}</div>
                    <div style={{ fontSize: '15px', color: '#059669', marginTop: '8px', fontWeight: 700 }}>تم توليد {genResult.count} كود QR بنجاح</div>
                  </div>
                  <div style={{ display: 'flex', gap: '12px' }}>
                    <button className="btn-secondary" style={{ flex: 1, padding: '14px', borderRadius: '14px' }} onClick={() => setShowGenerate(false)}>إغلاق</button>
                    <button className="btn-magic" style={{ flex: 1, padding: '14px', borderRadius: '14px' }} onClick={() => {
                      const ids = (genResult.items || []).map(i => i.id);
                      setSelectedItems(new Set(ids));
                      setShowGenerate(false);
                      handlePrint();
                    }}>
                      <Printer size={18} /> طباعة الآن
                    </button>
                  </div>
                </div>
              ) : (
                <form onSubmit={handleGenerate} style={{ display: 'flex', flexDirection: 'column', gap: '20px' }}>
                  {genError && <div style={{ backgroundColor: 'rgba(244, 63, 94, 0.08)', color: '#f43f5e', padding: '16px', borderRadius: '16px', fontWeight: 700 }}>{genError}</div>}

                  <div>
                    <label style={LBL_STYLE}>المنتج (Variant) *</label>
                    <select className="input-field" style={{ borderRadius: '14px' }} required value={genForm.variant_id} onChange={e => setGenForm(p => ({ ...p, variant_id: e.target.value }))}>
                      <option value="">-- اختر المنتج / اللون / المقاس --</option>
                      {allVariants.map(v => <option key={v.id} value={v.id}>{v.label}</option>)}
                    </select>
                  </div>

                  <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '16px' }}>
                    <div>
                      <label style={LBL_STYLE}>تكلفة القطعة (EGP)</label>
                      <input type="number" className="input-field" style={{ borderRadius: '14px' }} min="0" step="0.01" value={genForm.unit_cost} onChange={e => setGenForm(p => ({ ...p, unit_cost: e.target.value }))} />
                    </div>
                    <div>
                      <label style={LBL_STYLE}>الكمية المراد توليدها *</label>
                      <input type="number" className="input-field" style={{ borderRadius: '14px' }} required min="1" max="500" value={genForm.quantity} onChange={e => setGenForm(p => ({ ...p, quantity: e.target.value }))} />
                    </div>
                  </div>

                  <div style={{ display: 'flex', gap: '12px', marginTop: '16px' }}>
                    <button type="button" className="btn-secondary" style={{ flex: 1, padding: '14px', borderRadius: '14px' }} onClick={() => setShowGenerate(false)}>إلغاء</button>
                    <button type="submit" className="btn-magic" style={{ flex: 2, padding: '14px', borderRadius: '14px' }} disabled={genSaving}>
                      {genSaving ? 'جاري التوليد...' : `توليد ${genForm.quantity || 0} كود QR`}
                    </button>
                  </div>
                </form>
              )}
            </div>
          </motion.div>
        </>
      )}

      {/* ── Scan Modal ── */}
      {showScan && (
        <>
          <div onClick={() => setShowScan(false)} style={{ position: 'fixed', inset: 0, backgroundColor: 'rgba(15, 23, 42, 0.4)', backdropFilter: 'blur(8px)', zIndex: 2000 }} />
          <motion.div initial={{ opacity: 0, scale: 0.95 }} animate={{ opacity: 1, scale: 1 }} style={{ position: 'fixed', top: '50%', left: '50%', transform: 'translate(-50%, -50%)', width: '520px', zIndex: 2001 }}>
            <div className="glass-card" style={{ padding: '40px', background: '#fff', border: '1px solid rgba(255,255,255,1)' }}>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '32px' }}>
                <h3 style={{ margin: 0, fontWeight: 900, fontSize: '24px' }}>سكان QR Code</h3>
                <button onClick={() => setShowScan(false)} className="btn-ghost" style={{ padding: '8px', borderRadius: '12px' }}><X size={24} /></button>
              </div>

              <div style={{ display: 'flex', gap: '12px', marginBottom: '24px' }}>
                <input
                  className="input-field"
                  style={{ flex: 1, fontFamily: 'monospace', fontSize: '18px', borderRadius: '16px', textAlign: 'center', letterSpacing: '2px' }}
                  placeholder="000-000-000"
                  value={scanCode}
                  onChange={e => setScanCode(e.target.value)}
                  onKeyDown={e => { if (e.key === 'Enter') handleScan(); }}
                  autoFocus
                />
                <button className="btn-magic" onClick={handleScan} style={{ padding: '14px 24px', borderRadius: '16px' }}><ScanLine size={20} /></button>
              </div>

              <AnimatePresence>
                {scanError && <motion.div initial={{ opacity: 0, y: -10 }} animate={{ opacity: 1, y: 0 }} style={{ backgroundColor: 'rgba(244, 63, 94, 0.08)', color: '#f43f5e', padding: '16px', borderRadius: '16px', marginBottom: '16px', fontWeight: 700 }}>{scanError}</motion.div>}
                
                {scanResult && (
                  <motion.div initial={{ opacity: 0, y: 10 }} animate={{ opacity: 1, y: 0 }} style={{ backgroundColor: 'rgba(0,0,0,0.02)', borderRadius: '24px', padding: '24px', border: '1px solid rgba(0,0,0,0.05)' }}>
                    <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', marginBottom: '20px' }}>
                      <div>
                        <div style={{ fontFamily: 'monospace', fontWeight: 950, fontSize: '24px', color: '#0ea5e9' }}>{scanResult.item?.qr_code}</div>
                        <div style={{ fontSize: '16px', fontWeight: 800, marginTop: '4px', color: '#1e293b' }}>{scanResult.item?.variant?.product?.name}</div>
                      </div>
                      <span style={{ padding: '6px 16px', borderRadius: '12px', fontSize: '12px', fontWeight: 900, backgroundColor: (statusLabels[scanResult.item?.status] || {}).bg, color: (statusLabels[scanResult.item?.status] || {}).color }}>
                        {(statusLabels[scanResult.item?.status] || {}).label || scanResult.item?.status}
                      </span>
                    </div>

                    <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '16px', fontSize: '14px' }}>
                      <DetailRow label="اللون" value={scanResult.item?.variant?.color?.name} />
                      <DetailRow label="المقاس" value={scanResult.item?.variant?.size?.name} />
                      <DetailRow label="التكلفة" value={scanResult.item?.unit_cost ? `${parseFloat(scanResult.item.unit_cost).toLocaleString()} EGP` : null} />
                    </div>
                    
                    <button className="btn-magic" style={{ width: '100%', marginTop: '24px', borderRadius: '14px' }} onClick={() => { setShowScan(false); openDetail(scanResult.item.id); }}>
                      عرض كامل التفاصيل والسجل <ChevronLeft size={18} />
                    </button>
                  </motion.div>
                )}
              </AnimatePresence>
            </div>
          </motion.div>
        </>
      )}

      {/* ── Detail Modal ── */}
      {showDetail && (
        <>
          <div onClick={() => setShowDetail(null)} style={{ position: 'fixed', inset: 0, backgroundColor: 'rgba(15, 23, 42, 0.4)', backdropFilter: 'blur(8px)', zIndex: 2000 }} />
          <motion.div initial={{ opacity: 0, scale: 0.95 }} animate={{ opacity: 1, scale: 1 }} style={{ position: 'fixed', top: '50%', left: '50%', transform: 'translate(-50%, -50%)', width: '600px', zIndex: 2001 }}>
            <div className="glass-card" style={{ padding: '40px', background: '#fff', border: '1px solid rgba(255,255,255,1)' }}>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '32px' }}>
                <h3 style={{ margin: 0, fontWeight: 900, fontSize: '24px' }}>تفاصيل القطعة</h3>
                <button onClick={() => setShowDetail(null)} className="btn-ghost" style={{ padding: '8px', borderRadius: '12px' }}><X size={24} /></button>
              </div>

              <div style={{ textAlign: 'center', marginBottom: '32px' }}>
                <div style={{ fontFamily: 'monospace', fontWeight: 950, fontSize: '32px', color: '#0ea5e9', background: 'rgba(14, 165, 233, 0.05)', padding: '20px', borderRadius: '24px', display: 'inline-block', marginBottom: '16px' }}>
                  {showDetail.qr_code}
                </div>
                <div style={{ fontSize: '20px', fontWeight: 900, color: '#1e293b' }}>{showDetail.variant?.product?.name}</div>
                <div style={{ fontSize: '14px', color: '#94a3b8', fontWeight: 700 }}>{showDetail.variant?.color?.name} / {showDetail.variant?.size?.name}</div>
              </div>

              <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '20px', marginBottom: '32px' }}>
                <DetailBox label="التكلفة" value={showDetail.unit_cost ? `${parseFloat(showDetail.unit_cost).toLocaleString()} EGP` : '—'} icon={<DollarSign size={18} />} />
                <DetailBox label="الحالة" value={(statusLabels[showDetail.status] || {}).label} icon={<RefreshCw size={18} />} color={(statusLabels[showDetail.status] || {}).color} />
              </div>

              {showDetail.movements && showDetail.movements.length > 0 && (
                <div>
                  <div style={{ fontSize: '15px', fontWeight: 900, marginBottom: '16px', color: '#1e293b', display: 'flex', alignItems: 'center', gap: '8px' }}>
                    <Calendar size={18} /> سجل حركة القطعة
                  </div>
                  <div style={{ maxHeight: '200px', overflowY: 'auto', display: 'flex', flexDirection: 'column', gap: '12px' }}>
                    {showDetail.movements.map((m, i) => (
                      <div key={i} style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '12px 16px', background: 'rgba(0,0,0,0.02)', borderRadius: '14px', fontSize: '13px' }}>
                        <div>
                          <div style={{ fontWeight: 800, color: '#475569' }}>{m.action}</div>
                          <div style={{ fontSize: '11px', color: '#94a3b8', fontWeight: 700 }}>{m.notes || 'لا يوجد ملاحظات'}</div>
                        </div>
                        <div style={{ fontSize: '11px', color: '#94a3b8', fontWeight: 800, whiteSpace: 'nowrap' }}>{m.created_at ? new Date(m.created_at).toLocaleDateString('ar-EG') : '—'}</div>
                      </div>
                    ))}
                  </div>
                </div>
              )}
            </div>
          </motion.div>
        </>
      )}

      {/* Print Preview Overlay (Hidden in print) */}
      {showPrint && (
        <>
          <div onClick={() => setShowPrint(false)} style={{ position: 'fixed', inset: 0, backgroundColor: 'rgba(15, 23, 42, 0.6)', backdropFilter: 'blur(12px)', zIndex: 3000 }} className="no-print" />
          <motion.div initial={{ opacity: 0, y: 50 }} animate={{ opacity: 1, y: 0 }} style={{ position: 'fixed', bottom: '40px', left: '50%', transform: 'translateX(-50%)', width: '90%', maxWidth: '900px', zIndex: 3001 }} className="no-print">
            <div className="glass-card" style={{ padding: '32px', background: '#fff', border: '1px solid #fff', boxShadow: '0 50px 150px rgba(0,0,0,0.3)' }}>
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '32px' }}>
                <h3 style={{ margin: 0, fontWeight: 950, fontSize: '24px' }}>معاينة الطباعة ({printData.length} ملصق)</h3>
                <div style={{ display: 'flex', gap: '12px' }}>
                  <button className="btn-magic" onClick={() => window.print()} style={{ padding: '12px 32px' }}><Printer size={20} /> طباعة الآن</button>
                  <button onClick={() => setShowPrint(false)} className="btn-secondary" style={{ padding: '12px 24px' }}>إغلاق</button>
                </div>
              </div>
              <div style={{ maxHeight: '400px', overflowY: 'auto', display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(180px, 1fr))', gap: '16px', padding: '10px' }}>
                {printData.map((item, i) => (
                  <div key={i} style={{ border: '2px solid #e2e8f0', borderRadius: '16px', padding: '16px', textAlign: 'center', background: '#f8fafc' }}>
                    <QrCode size={40} style={{ margin: '0 auto 12px', opacity: 0.5 }} />
                    <div style={{ fontFamily: 'monospace', fontWeight: 900, fontSize: '13px', color: '#0ea5e9' }}>{item.qr_code}</div>
                    <div style={{ fontSize: '11px', fontWeight: 800, marginTop: '4px', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>{item.product}</div>
                  </div>
                ))}
              </div>
            </div>
          </motion.div>
          
          {/* Real Print Area */}
          <div id="print-area" className="only-print" style={{ display: 'grid', gridTemplateColumns: 'repeat(3, 1fr)', gap: '10px' }}>
            {printData.map((item, i) => (
              <div key={i} style={{ border: '1px solid #000', padding: '10px', textAlign: 'center', breakInside: 'avoid', height: '140px', display: 'flex', flexDirection: 'column', justifyContent: 'center' }}>
                <div style={{ fontSize: '12px', fontWeight: 'bold', marginBottom: '2px' }}>MAGIC STORE</div>
                <div style={{ width: '60px', height: '60px', margin: '2px auto', border: '1px solid #eee' }} />
                <div style={{ fontFamily: 'monospace', fontWeight: 'bold', fontSize: '10px' }}>{item.qr_code}</div>
                <div style={{ fontSize: '9px', fontWeight: 'bold' }}>{item.product}</div>
                <div style={{ fontSize: '8px' }}>{item.color} / {item.size}</div>
              </div>
            ))}
          </div>
        </>
      )}

      <style>{`
        @media print {
          .no-print, .app-sidebar, .top-navbar, .page-navbar, .stats-grid, .glass-card:not(#print-area-container) { display: none !important; }
          body { background: white !important; padding: 0 !important; }
          .only-print { display: grid !important; }
          #print-area { width: 100%; }
        }
        .only-print { display: none; }
      `}</style>
    </motion.div>
  );
};

const StatCard = ({ label, value, icon, color, gradient, badge }) => (
  <motion.div whileHover={{ y: -8 }} className="glass-card" style={{ padding: '28px', display: 'flex', alignItems: 'center', gap: '20px', position: 'relative', overflow: 'hidden' }}>
    {/* Removed vertical border */}
    <div style={{ width: '64px', height: '64px', borderRadius: '20px', display: 'flex', alignItems: 'center', justifyContent: 'center', backgroundColor: `${color}15`, color: color }}>{icon}</div>
    <div>
      <div style={{ fontSize: '12px', fontWeight: 800, color: '#94a3b8', marginBottom: '6px', textTransform: 'uppercase', letterSpacing: '1px' }}>{label}</div>
      <div style={{ fontSize: '28px', fontWeight: 950, color: '#1e293b', letterSpacing: '-1px' }}>{value}</div>
    </div>
    {badge && <span style={{ position: 'absolute', top: '16px', left: '16px', backgroundColor: `${color}20`, color: color, padding: '4px 10px', borderRadius: '10px', fontSize: '10px', fontWeight: 900 }}>{badge}</span>}
  </motion.div>
);

const DetailRow = ({ label, value }) => (
  <div><span style={{ color: '#94a3b8', fontWeight: 700, fontSize: '12px' }}>{label}:</span> <strong style={{ color: '#1e293b', fontWeight: 800 }}>{value || '—'}</strong></div>
);

const DetailBox = ({ label, value, icon, color }) => (
  <div style={{ padding: '16px', backgroundColor: 'rgba(0,0,0,0.02)', borderRadius: '16px', border: '1px solid rgba(0,0,0,0.03)' }}>
    <div style={{ color: '#94a3b8', fontSize: '11px', fontWeight: 800, marginBottom: '8px', display: 'flex', alignItems: 'center', gap: '6px' }}>{icon} {label}</div>
    <strong style={{ color: color || '#1e293b', fontSize: '15px', fontWeight: 900 }}>{value || '—'}</strong>
  </div>
);

const LBL_STYLE = { fontSize: '13px', fontWeight: 800, color: '#475569', marginBottom: '8px', display: 'block', marginRight: '4px' };

export default StockItemsManager;
