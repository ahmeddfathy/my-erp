import React, { useEffect, useState, useCallback, useRef } from 'react';
import api from '../../../config/api';
import StatCard from '../../../components/StatCard';
import PageNavbar from '../../../components/PageNavbar';
import SidePanel from '../../../components/SidePanel';
import { Plus, Store as StoreIcon, Link2, Settings, Activity, Trash2, RefreshCw, Loader } from 'lucide-react';
import { EMOJIS } from '../../../utils/emojis';

const EMPTY = {
  name: '',
  domain: '',
  woocommerce_url: '',
  woocommerce_consumer_key: '',
  woocommerce_consumer_secret: '',
  woocommerce_webhook_secret: '',
  is_active: true,
};

const StoresManager = () => {
  const [stores, setStores] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [showModal, setShowModal] = useState(false);
  const [editStore, setEditStore] = useState(null);
  const [form, setForm] = useState(EMPTY);
  const [saving, setSaving] = useState(false);
  const [formError, setFormError] = useState('');

  const addBtnRef = useRef(null);
  const activeTriggerRef = useRef(null);

  const [syncingState, setSyncingState] = useState({ id: null, type: null });
  const [syncResults, setSyncResults] = useState({});
  const [deleteConfirm, setDeleteConfirm] = useState(null);
  const [deleting, setDeleting] = useState(false);

  const fetchStores = useCallback(async () => {
    try {
      setLoading(true);
      const res = await api.get('/stores');
      setStores(res.data.data || res.data);
      setError('');
    } catch (err) {
      setError('فشل تحميل المتاجر');
      console.error('Failed to fetch stores:', err);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => { fetchStores(); }, []);

  const openCreate = () => {
    activeTriggerRef.current = addBtnRef.current;
    setEditStore(null);
    setForm(EMPTY);
    setFormError('');
    setShowModal(true);
  };

  const openEdit = (store) => {
    activeTriggerRef.current = addBtnRef.current;
    setEditStore(store);
    setForm({
      name: store.name,
      domain: store.domain || '',
      woocommerce_url: store.woocommerce_url || '',
      woocommerce_consumer_key: store.woocommerce_consumer_key || '',
      woocommerce_consumer_secret: store.woocommerce_consumer_secret || '',
      woocommerce_webhook_secret: store.woocommerce_webhook_secret || '',
      is_active: store.is_active,
    });
    setFormError('');
    setShowModal(true);
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setSaving(true);
    setFormError('');
    try {
      if (editStore) await api.put(`/stores/${editStore.id}`, form);
      else await api.post('/stores', form);
      setShowModal(false);
      fetchStores();
    } catch (err) {
      setFormError(err.response?.data?.message || 'فشل الحفظ');
    } finally {
      setSaving(false);
    }
  };

  const syncAction = async (store, type, endpoint) => {
    setSyncingState({ id: store.id, type });
    setSyncResults(p => ({ ...p, [store.id]: null }));
    try {
      const res = await api.post(`/stores/${store.id}${endpoint}`);
      setSyncResults(p => ({ ...p, [store.id]: { type: 'success', msg: res.data.data ? JSON.stringify(res.data.data) : 'تمت المزامنة بنجاح' } }));
      fetchStores();
    } catch (err) {
      setSyncResults(p => ({ ...p, [store.id]: { type: 'error', msg: 'فشل المزامنة' } }));
    } finally {
      setSyncingState({ id: null, type: null });
    }
  };

  const handleDelete = async (store) => {
    if (!deleteConfirm || deleteConfirm.id !== store.id) {
      setDeleteConfirm(store);
      return;
    }
    setDeleting(true);
    try {
      await api.delete(`/stores/${store.id}`);
      setDeleteConfirm(null);
      fetchStores();
      setSyncResults(p => {
        const newResults = { ...p };
        delete newResults[store.id];
        return newResults;
      });
    } catch (err) {
      alert('فشل حذف المتجر: ' + (err.response?.data?.message || 'خطأ غير معروف'));
    } finally {
      setDeleting(false);
    }
  };

  if (loading) return (
    <div style={{ display: 'flex', alignItems: 'center', justifyContent: 'center', height: '300px', gap: '12px', color: 'var(--text-muted)' }}>
      <svg style={{ animation: 'spin 1s linear infinite', width: '22px', height: '22px' }} viewBox="0 0 24 24" fill="none">
        <circle cx="12" cy="12" r="10" stroke="#e2e8f0" strokeWidth="3" />
        <path d="M12 2a10 10 0 0 1 10 10" stroke="#2563eb" strokeWidth="3" strokeLinecap="round" />
      </svg>
      <span style={{ fontSize: '14px', fontWeight: 600 }}>جاري التحميل...</span>
    </div>
  );
  if (error) return <div className="card text-danger">{error}</div>;

  const wcLinkedCount = stores.filter(s => s.is_woocommerce_linked).length;
  const activeCount = stores.filter(s => s.is_active).length;

  return (
    <div style={{ maxWidth: '100%', overflow: 'hidden', width: '100%' }}>
      <PageNavbar
        title={`${EMOJIS.store} إدارة المتاجر`}
        subtitle={`${stores.length} متجر معرف`}
        breadcrumbs={['الإعدادات', 'إدارة المتاجر']}
        actions={
          <div style={{ display: 'flex', gap: '8px' }}>
            <button
              className="btn-secondary"
              onClick={fetchStores}
              disabled={loading}
              style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '13px' }}
            >
              <RefreshCw size={14} /> تحديث
            </button>
            <button
              ref={addBtnRef}
              className="btn-magic"
              onClick={openCreate}
              style={{ display: 'flex', alignItems: 'center', gap: '8px', fontSize: '13px' }}
            >
              <Plus size={14} /> ربط متجر
            </button>
          </div>
        }
      />

      {/* Stats Cards */}
      <div className="stats-grid" style={{ marginBottom: '20px' }}>
        <StatCard label="إجمالي المتاجر" value={stores.length} color="#4338ca" icon={<StoreIcon size={22} />} />
        <StatCard label="متاجر نشطة" value={activeCount} color="#16a34a" icon={<Activity size={22} />} />
        <StatCard label="متصلة بـ WooCommerce" value={wcLinkedCount} color="#9333ea" icon={<Link2 size={22} />} />
      </div>

      {/* Table */}
      <div className="card" style={{ padding: 0, overflow: 'hidden', width: '100%' }}>
        {stores.length === 0 ? (
          <div style={{ textAlign: 'center', padding: '48px', color: 'var(--text-muted)' }}>
            {EMOJIS.search} لا توجد متاجر
          </div>
        ) : (
          <div className="table-wrapper" style={{ overflowX: 'auto', maxWidth: '100%' }}>
            <table style={{ width: '100%', tableLayout: 'auto' }}>
              <thead>
                <tr>
                  <th style={{ minWidth: '150px' }}>المتجر</th>
                  <th style={{ minWidth: '120px' }}>النطاق</th>
                  <th style={{ minWidth: '140px' }}>حالة الربط</th>
                  <th style={{ minWidth: '80px' }}>الحالة</th>
                  <th style={{ minWidth: '260px' }}>الإجراءات</th>
                </tr>
              </thead>
              <tbody>
                {stores.map((store) => (
                  <tr key={store.id}>
                    <td>
                      <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                        <StoreIcon size={16} style={{ color: 'var(--primary)' }} />
                        <span style={{ fontWeight: 700, fontSize: '14px' }}>{store.name}</span>
                      </div>
                    </td>
                    <td style={{ fontSize: '13px', color: '#475569', whiteSpace: 'nowrap' }}>
                      {store.domain || '—'}
                    </td>
                    <td>
                      <div style={{ display: 'flex', flexDirection: 'column', gap: '4px' }}>
                        {/* WooCommerce Status */}
                        <span style={pill(
                          store.is_woocommerce_linked ? '#faf5ff' : '#fef3c7',
                          store.is_woocommerce_linked ? '#9333ea' : '#d97706'
                        )}>
                          {store.is_woocommerce_linked ? '✓ WC متصل' : '✗ WC غير متصل'}
                        </span>
                        <span style={pill(
                          store.woocommerce_webhook_secret ? '#dcfce7' : '#fee2e2',
                          store.woocommerce_webhook_secret ? '#16a34a' : '#dc2626'
                        )}>
                          {store.woocommerce_webhook_secret ? '✓ WC Webhook' : '✗ بدون WC Webhook'}
                        </span>
                      </div>
                    </td>
                    <td>
                      <span style={pill(
                        store.is_active ? '#dcfce7' : '#f1f5f9',
                        store.is_active ? '#16a34a' : '#64748b'
                      )}>
                        {store.is_active ? 'نشط' : 'معطل'}
                      </span>
                    </td>
                    <td>
                      <div style={{ display: 'flex', gap: '6px', flexWrap: 'wrap' }}>
                        <button
                          className="btn-secondary"
                          style={{ padding: '6px 12px', fontSize: '12px', whiteSpace: 'nowrap' }}
                          onClick={() => openEdit(store)}
                        >
                          <Settings size={12} style={{ marginLeft: '4px' }} />
                          تكوين
                        </button>

                        {/* WooCommerce Buttons */}
                        {(store.woocommerce_url || store.is_woocommerce_linked) && (
                          <>
                            <button
                              className="btn-secondary"
                              style={{ padding: '6px 12px', fontSize: '12px', whiteSpace: 'nowrap', backgroundColor: '#faf5ff', borderColor: '#e9d5ff', color: '#9333ea' }}
                              onClick={() => syncAction(store, 'wc-test', '/woocommerce/test')}
                              disabled={syncingState.id === store.id && syncingState.type === 'wc-test'}
                            >
                              {syncingState.id === store.id && syncingState.type === 'wc-test' ? '...' : 'اختبار WC'}
                            </button>
                            <button
                              className="btn-magic"
                              style={{ padding: '6px 12px', fontSize: '12px', whiteSpace: 'nowrap', backgroundColor: '#9333ea', borderColor: '#7e22ce' }}
                              onClick={() => syncAction(store, 'wc-orders', '/woocommerce/sync-orders')}
                              disabled={syncingState.id === store.id}
                            >
                              {syncingState.id === store.id && syncingState.type === 'wc-orders' ? '...' : 'طلبات WC'}
                            </button>
                            <button
                              className="btn-magic"
                              style={{ padding: '6px 12px', fontSize: '12px', whiteSpace: 'nowrap', backgroundColor: '#9333ea', borderColor: '#7e22ce' }}
                              onClick={() => syncAction(store, 'wc-products', '/woocommerce/sync-products')}
                              disabled={syncingState.id === store.id}
                            >
                              {syncingState.id === store.id && syncingState.type === 'wc-products' ? '...' : 'منتجات WC'}
                            </button>
                          </>
                        )}

                        <button
                          className="btn-secondary"
                          style={{
                            padding: '6px 12px',
                            fontSize: '12px',
                            whiteSpace: 'nowrap',
                            backgroundColor: deleteConfirm?.id === store.id ? '#fee2e2' : 'var(--primary-bg)',
                            borderColor: deleteConfirm?.id === store.id ? '#fca5a5' : 'var(--primary-border)',
                            color: deleteConfirm?.id === store.id ? '#dc2626' : 'var(--primary-dark)',
                          }}
                          onClick={() => handleDelete(store)}
                          disabled={deleting}
                        >
                          <Trash2 size={12} style={{ marginLeft: '4px' }} />
                          {deleteConfirm?.id === store.id ? 'تأكيد الحذف' : 'حذف'}
                        </button>
                      </div>
                      {syncResults[store.id] && (
                        <div style={{
                          marginTop: '8px',
                          fontSize: '11px',
                          padding: '6px 8px',
                          borderRadius: '4px',
                          backgroundColor: syncResults[store.id].type === 'success' ? '#dcfce7' : '#fee2e2',
                          color: syncResults[store.id].type === 'success' ? '#16a34a' : '#dc2626',
                        }}>
                          {syncResults[store.id].msg}
                        </div>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      {/* ── Side Panel ── */}
      <SidePanel
        isOpen={showModal}
        onClose={() => setShowModal(false)}
        triggerRef={activeTriggerRef}
        variant="clean"
        title={editStore ? 'تعديل المتجر' : 'ربط متجر جديد'}
        subtitle={editStore ? 'تحديث بيانات الاتصال' : 'إضافة متجر جديد للنظام'}
        icon={<StoreIcon />}
        accent="#3b82f6"
        width="460px"
        footer={
          <>
            <button type="button" className="btn-secondary" onClick={() => setShowModal(false)} style={{ flex: 1 }} disabled={saving}>
              إلغاء
            </button>
            <button form="store-form" type="submit" className="btn-magic" disabled={saving} style={{ flex: 2, display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '8px' }}>
              {saving ? <><Loader size={15} style={{ animation: 'spin 1s linear infinite' }} /> جاري الحفظ...</> : '💾 حفظ'}
            </button>
          </>
        }
      >
        {formError && (
          <div style={{ backgroundColor: '#FFF0F0', border: '1px solid #FFCDD2', borderRadius: '10px', padding: '12px 14px', marginBottom: '18px', color: '#C62828', fontSize: '13px', fontWeight: 600 }}>
            ⚠️ {formError}
          </div>
        )}
        <form id="store-form" onSubmit={handleSubmit}>
          <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>

            {/* Basic Info */}
            <div>
              <label style={LBL}>اسم المتجر *</label>
              <input
                className="input-field"
                style={{ marginBottom: 0 }}
                required
                value={form.name}
                onChange={e => setForm(p => ({ ...p, name: e.target.value }))}
                placeholder="مثال: متجر الرياض"
              />
            </div>
            <div>
              <label style={LBL}>النطاق</label>
              <input
                className="input-field"
                style={{ marginBottom: 0 }}
                value={form.domain}
                onChange={e => setForm(p => ({ ...p, domain: e.target.value }))}
                placeholder="مثال: store.example.com"
              />
            </div>

            {/* WooCommerce Section */}
            <div style={{ padding: '12px', backgroundColor: '#faf5ff', borderRadius: '8px', border: '1px solid #e9d5ff' }}>
              <h4 style={{ margin: '0 0 12px 0', fontSize: '13px', fontWeight: 700, color: '#9333ea' }}>
                🛒 WooCommerce / WordPress
              </h4>
              <div style={{ display: 'flex', flexDirection: 'column', gap: '12px' }}>
                <div>
                  <label style={LBL}>رابط المتجر (URL)</label>
                  <input
                    className="input-field"
                    style={{ marginBottom: 0 }}
                    value={form.woocommerce_url}
                    onChange={e => setForm(p => ({ ...p, woocommerce_url: e.target.value }))}
                    placeholder="https://mystore.com"
                  />
                </div>
                <div>
                  <label style={LBL}>Consumer Key</label>
                  <input
                    className="input-field"
                    style={{ marginBottom: 0, fontFamily: 'monospace', fontSize: '13px' }}
                    value={form.woocommerce_consumer_key}
                    onChange={e => setForm(p => ({ ...p, woocommerce_consumer_key: e.target.value }))}
                    placeholder="ck_xxxxxxxxxxxxx"
                  />
                </div>
                <div>
                  <label style={LBL}>Consumer Secret</label>
                  <input
                    className="input-field"
                    style={{ marginBottom: 0, fontFamily: 'monospace', fontSize: '13px' }}
                    value={form.woocommerce_consumer_secret}
                    onChange={e => setForm(p => ({ ...p, woocommerce_consumer_secret: e.target.value }))}
                    placeholder="cs_xxxxxxxxxxxxx"
                  />
                </div>
                <div>
                  <label style={LBL}>سر Webhook</label>
                  <input
                    className="input-field"
                    style={{ marginBottom: 0, fontFamily: 'monospace', fontSize: '13px' }}
                    value={form.woocommerce_webhook_secret}
                    onChange={e => setForm(p => ({ ...p, woocommerce_webhook_secret: e.target.value }))}
                    placeholder="أدخل سر Webhook"
                  />
                </div>
              </div>
            </div>

            {/* Status */}
            <div>
              <label style={LBL}>الحالة</label>
              <select
                className="input-field"
                style={{ marginBottom: 0 }}
                value={form.is_active ? 'true' : 'false'}
                onChange={e => setForm(p => ({ ...p, is_active: e.target.value === 'true' }))}
              >
                <option value="true">✓ نشط</option>
                <option value="false">✗ معطل</option>
              </select>
            </div>
          </div>
        </form>
      </SidePanel>
    </div>
  );
};

const LBL = { fontSize: '12px', fontWeight: 600, display: 'block', marginBottom: '4px', color: '#444' };
const pill = (bg, color) => ({ backgroundColor: bg, color, padding: '3px 8px', borderRadius: '4px', fontSize: '11px', fontWeight: 600, display: 'inline-block' });

export default StoresManager;
