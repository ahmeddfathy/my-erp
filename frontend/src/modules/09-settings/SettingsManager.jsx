import React, { useState, useEffect, useCallback } from 'react';
import api from '../../config/api';
import { useToast } from '../../components/ToastNotification';
import PageNavbar from '../../components/PageNavbar';
import {
  Settings, Truck, Package, RotateCcw, Eye, EyeOff, Save,
  CheckCircle, RefreshCw, Building2,
} from 'lucide-react';

/* ─── Group metadata ──────────────────────────────────────────────────────── */
const GROUP_CONFIG = {
  bosta:     { label: 'تكامل بوسطة',     icon: <Truck size={15} />,     color: '#0891b2' },
  inventory: { label: 'المخزون',          icon: <Package size={15} />,   color: '#f97316' },
};

/* Keys whose values are hidden by default */
const SENSITIVE = new Set(['bosta_api_key', 'bosta_webhook_secret']);

/* Per-key helper hints shown below the input */
const HINTS = {
  bosta_api_key:              'تجده في لوحة بوسطة → الإعدادات → API Keys',
  bosta_base_url:             'الرابط الافتراضي: https://app.bosta.co/api/v2',
  bosta_business_location_id: 'لوحة بوسطة → الإعدادات → المواقع التجارية → انسخ الـ ID',
  bosta_webhook_secret:       'أي كلمة سر تختارها — أضفها في بوسطة → Webhook URL كـ ?secret=XXXX',
  bosta_package_type:         'الخيارات: Small · Medium · Large · Parcel · Document · Light Bulky · Heavy Bulky',
  bosta_default_district_id:  'اختياري — معرّف المنطقة الافتراضية من لوحة بوسطة',
  low_stock_threshold:        'يُرسل تنبيه عندما يصل المخزون لهذا الحد أو أقل',
};

/* Keys that should use LTR direction (technical values) */
const LTR_KEYS = new Set([
  'bosta_api_key', 'bosta_base_url', 'bosta_business_location_id',
  'bosta_webhook_secret', 'bosta_default_district_id',
]);

/* ─── Component ──────────────────────────────────────────────────────────── */
export default function SettingsManager() {
  const toast = useToast();
  const [settings, setSettings]   = useState([]);
  const [values, setValues]       = useState({});
  const [loading, setLoading]     = useState(true);
  const [saving, setSaving]       = useState(false);
  const [saved, setSaved]         = useState(false);
  const [activeGroup, setActiveGroup] = useState('inventory');
  const [revealed, setRevealed]   = useState({});

  /* ── Fetch ─────────────────────────────────────────────────────────────── */
  const fetchSettings = useCallback(async () => {
    setLoading(true);
    try {
      const res  = await api.get('/settings');
      const data = res.data ?? [];
      setSettings(data);
      const init = {};
      data.forEach(s => { init[s.key] = s.value ?? ''; });
      setValues(init);
    } catch {
      toast.error('فشل تحميل الإعدادات');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => { fetchSettings(); }, [fetchSettings]);

  /* ── Derived ───────────────────────────────────────────────────────────── */
  const grouped = settings.reduce((acc, s) => {
    (acc[s.group] = acc[s.group] || []).push(s);
    return acc;
  }, {});

  const groupOrder = ['inventory'];
  const groups = Object.keys(grouped)
    .filter(g => groupOrder.includes(g))
    .sort((a, b) => groupOrder.indexOf(a) - groupOrder.indexOf(b));

  /* ── Save active group ─────────────────────────────────────────────────── */
  const handleSave = async () => {
    const payload = (grouped[activeGroup] || []).map(s => ({
      key:   s.key,
      value: values[s.key] ?? '',
    }));
    setSaving(true);
    setSaved(false);
    try {
      await api.put('/settings', { settings: payload });
      setSaved(true);
      toast.success('تم حفظ الإعدادات بنجاح');
      setTimeout(() => setSaved(false), 3000);
    } catch (err) {
      toast.error(err.response?.data?.message || 'فشل حفظ الإعدادات');
    } finally {
      setSaving(false);
    }
  };

  /* ── Render one field ──────────────────────────────────────────────────── */
  const renderField = (s) => {
    const isSensitive = SENSITIVE.has(s.key);
    const isVisible   = revealed[s.key];
    const hint        = HINTS[s.key];
    const isLtr       = LTR_KEYS.has(s.key);
    const isNum       = s.type === 'number';
    const isBool      = s.type === 'boolean';

    return (
      <div key={s.key} style={{ marginBottom: '22px' }}>
        <label style={{ display: 'block', fontSize: '12px', fontWeight: 600, color: '#374151', marginBottom: '6px' }}>
          {s.label || s.key}
          {s.key === 'bosta_api_key' && (
            <span style={{ marginRight: '8px', fontSize: '11px', color: '#ef4444', fontWeight: 400 }}>
              * مطلوب
            </span>
          )}
        </label>

        {isBool ? (
          /* Toggle switch */
          <label style={{ display: 'inline-flex', alignItems: 'center', gap: '10px', cursor: 'pointer' }}>
            <div
              onClick={() => setValues(p => ({ ...p, [s.key]: p[s.key] === 'true' ? 'false' : 'true' }))}
              style={{
                width: '44px', height: '24px', borderRadius: '12px', position: 'relative',
                backgroundColor: values[s.key] === 'true' ? '#3b82f6' : '#d1d5db',
                transition: 'background 0.2s', cursor: 'pointer',
              }}
            >
              <div style={{
                position: 'absolute', top: '2px',
                left: values[s.key] === 'true' ? '22px' : '2px',
                width: '20px', height: '20px', borderRadius: '50%',
                backgroundColor: '#fff', transition: 'left 0.2s',
                boxShadow: '0 1px 3px rgba(0,0,0,0.2)',
              }} />
            </div>
            <span style={{ fontSize: '13px', color: '#374151' }}>
              {values[s.key] === 'true' ? 'مفعّل' : 'معطّل'}
            </span>
          </label>
        ) : (
          /* Text / number / password */
          <div style={{ position: 'relative' }}>
            <input
              className="input-field"
              type={isSensitive && !isVisible ? 'password' : isNum ? 'number' : 'text'}
              value={values[s.key] ?? ''}
              onChange={e => setValues(p => ({ ...p, [s.key]: e.target.value }))}
              dir={isLtr ? 'ltr' : 'rtl'}
              style={{
                margin: 0,
                paddingLeft: isSensitive ? '40px' : undefined,
                fontFamily: isSensitive && !isVisible ? 'monospace' : undefined,
                letterSpacing: isSensitive && !isVisible ? '2px' : undefined,
              }}
              placeholder={
                s.key === 'bosta_base_url' ? 'https://app.bosta.co/api/v2'
                : s.key === 'bosta_package_type' ? 'Small'
                : ''
              }
            />
            {isSensitive && (
              <button
                type="button"
                onClick={() => setRevealed(p => ({ ...p, [s.key]: !p[s.key] }))}
                title={isVisible ? 'إخفاء' : 'إظهار'}
                style={{
                  position: 'absolute', left: '10px', top: '50%',
                  transform: 'translateY(-50%)',
                  background: 'none', border: 'none', cursor: 'pointer',
                  color: '#9ca3af', padding: '4px', display: 'flex',
                }}
              >
                {isVisible ? <EyeOff size={15} /> : <Eye size={15} />}
              </button>
            )}
          </div>
        )}

        {hint && (
          <p style={{ fontSize: '11px', color: '#6b7280', marginTop: '5px', marginBottom: 0, lineHeight: 1.5 }}>
            {hint}
          </p>
        )}
      </div>
    );
  };

  /* ── Main render ───────────────────────────────────────────────────────── */
  const cfg          = GROUP_CONFIG[activeGroup] || { label: activeGroup, color: '#888' };
  const activeFields = grouped[activeGroup] || [];

  return (
    <div>
      <PageNavbar
        title="إعدادات النظام"
        subtitle="إدارة إعدادات التطبيق والتكاملات الخارجية"
        icon={<Settings size={22} />}
        accent="#3b82f6"
        actions={
          <button
            className="btn btn-secondary"
            style={{ fontSize: '13px' }}
            onClick={fetchSettings}
          >
            <RefreshCw size={13} style={{ marginLeft: '6px' }} />
            تحديث
          </button>
        }
      />

      {/* ── Group tabs ── */}
      <div style={{
        display: 'flex', gap: '4px', marginBottom: '20px',
        backgroundColor: 'var(--card-bg)', padding: '4px',
        borderRadius: 'var(--radius-md)', width: 'fit-content',
        border: '1px solid var(--border)',
      }}>
        {groups.map(g => {
          const gcfg = GROUP_CONFIG[g] || { label: g, icon: null, color: '#888' };
          const isActive = activeGroup === g;
          return (
            <button
              key={g}
              onClick={() => { setActiveGroup(g); setSaved(false); }}
              style={{
                padding: '8px 18px', borderRadius: 'var(--radius-sm)', border: 'none',
                cursor: 'pointer', fontWeight: isActive ? 600 : 500,
                backgroundColor: isActive ? 'var(--primary-bg)' : 'transparent',
                color: isActive ? gcfg.color : 'var(--text-secondary)',
                fontSize: '13px', display: 'inline-flex', alignItems: 'center', gap: '6px',
                transition: 'all 0.15s',
              }}
            >
              {gcfg.icon}
              {gcfg.label}
            </button>
          );
        })}
      </div>

      {/* ── Settings card ── */}
      <div className="card" style={{ maxWidth: '680px' }}>
        {/* Card header */}
        <div style={{ display: 'flex', alignItems: 'center', gap: '10px', marginBottom: '24px', paddingBottom: '16px', borderBottom: '1px solid var(--border)' }}>
          <div style={{ width: '36px', height: '36px', borderRadius: '10px', backgroundColor: cfg.color + '15', display: 'flex', alignItems: 'center', justifyContent: 'center', color: cfg.color }}>
            {cfg.icon}
          </div>
          <div>
            <h3 style={{ margin: 0, fontSize: '15px', fontWeight: 700, color: '#111827' }}>{cfg.label}</h3>
            <p style={{ margin: 0, fontSize: '12px', color: 'var(--text-muted)' }}>
              {activeFields.length} إعداد
            </p>
          </div>
        </div>

        {/* Fields */}
        {loading ? (
          [...Array(4)].map((_, i) => (
            <div key={i} className="skeleton" style={{ height: '56px', marginBottom: '16px', borderRadius: '8px' }} />
          ))
        ) : activeFields.length === 0 ? (
          <div style={{ textAlign: 'center', padding: '40px', color: 'var(--text-muted)', fontSize: '14px' }}>
            لا توجد إعدادات في هذا القسم
          </div>
        ) : (
          <>
            {activeFields.map(renderField)}

            {/* Save button */}
            <div style={{ display: 'flex', justifyContent: 'flex-end', alignItems: 'center', gap: '12px', paddingTop: '16px', borderTop: '1px solid var(--border)', marginTop: '8px' }}>
              {saved && (
                <span style={{ display: 'inline-flex', alignItems: 'center', gap: '5px', fontSize: '13px', color: '#16a34a' }}>
                  <CheckCircle size={14} />
                  تم الحفظ
                </span>
              )}
              <button
                className="btn"
                onClick={handleSave}
                disabled={saving}
                style={{ display: 'inline-flex', alignItems: 'center', gap: '7px', minWidth: '120px', justifyContent: 'center' }}
              >
                <Save size={14} />
                {saving ? 'جاري الحفظ…' : 'حفظ الإعدادات'}
              </button>
            </div>
          </>
        )}
      </div>
    </div>
  );
}
