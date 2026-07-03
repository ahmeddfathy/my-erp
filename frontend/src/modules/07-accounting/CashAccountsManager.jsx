import React, { useState, useEffect, useCallback } from 'react';
import { createPortal } from 'react-dom';
import { Link } from 'react-router-dom';
import api from '../../config/api';
import PageNavbar from '../../components/PageNavbar';
import { useToast } from '../../components/ToastNotification';
import { useAuth } from '../01-foundation/app-shell-auth/AuthContext';
import { Wallet, Plus, RefreshCw, X, Calendar } from 'lucide-react';

function boundsForMonth(monthOffset) {
  const d = new Date();
  d.setDate(1);
  d.setMonth(d.getMonth() + monthOffset);
  const y = d.getFullYear();
  const m = d.getMonth() + 1;
  const pad = (n) => String(n).padStart(2, '0');
  const last = new Date(y, m, 0).getDate();
  return { from: `${y}-${pad(m)}-01`, to: `${y}-${pad(m)}-${pad(last)}` };
}

const TYPE_LABELS = { cash: 'نقد', bank: 'بنك', e_wallet: 'محفظة إلكترونية', other: 'أخرى' };

function formatAccountDetails(a) {
  if (!a) return '—';
  const bits = [];
  if (a.institution) bits.push(a.institution);
  if (a.account_type === 'bank') {
    if (a.bank_account_number) bits.push(`حساب ${a.bank_account_number}`);
    if (a.iban) bits.push(`IBAN ${a.iban}`);
    if (a.branch) bits.push(`فرع ${a.branch}`);
  } else if (a.account_type === 'e_wallet') {
    if (a.account_identifier) bits.push(`رقم المحفظة ${a.account_identifier}`);
  } else if (a.account_identifier) {
    bits.push(a.account_identifier);
  }
  return bits.length ? bits.join(' · ') : '—';
}

export default function CashAccountsManager() {
  const toast = useToast();
  const { isAdmin } = useAuth();
  const [accounts, setAccounts] = useState([]);
  const [loading, setLoading] = useState(true);
  const [showModal, setShowModal] = useState(false);
  const [form, setForm] = useState({
    name: '',
    account_type: 'bank',
    opening_balance: '',
    institution: '',
    account_identifier: '',
    bank_account_number: '',
    iban: '',
    branch: '',
    notes: '',
  });
  const [saving, setSaving] = useState(false);
  const [txModal, setTxModal] = useState(null);
  const [txRows, setTxRows] = useState([]);
  const [txLoading, setTxLoading] = useState(false);
  const initTxPeriod = boundsForMonth(0);
  const [txDateFrom, setTxDateFrom] = useState(initTxPeriod.from);
  const [txDateTo, setTxDateTo] = useState(initTxPeriod.to);

  const fetchAccounts = useCallback(async () => {
    setLoading(true);
    try {
      const r = await api.get('/accounting/cash-accounts');
      const data = r.data?.data ?? (Array.isArray(r.data) ? r.data : []);
      setAccounts(data);
    } catch {
      toast.error('تعذر تحميل الحسابات');
    } finally {
      setLoading(false);
    }
  }, [toast]);

  useEffect(() => {
    fetchAccounts();
  }, [fetchAccounts]);

  useEffect(() => {
    if (!showModal && !txModal) return;
    const prev = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    return () => {
      document.body.style.overflow = prev;
    };
  }, [showModal, txModal]);

  useEffect(() => {
    if (!showModal && !txModal) return;
    const onKey = (e) => {
      if (e.key !== 'Escape') return;
      if (txModal) {
        setTxModal(null);
        setTxRows([]);
      } else if (showModal) {
        setShowModal(false);
      }
    };
    document.addEventListener('keydown', onKey);
    return () => document.removeEventListener('keydown', onKey);
  }, [showModal, txModal]);

  const loadTransactions = useCallback(async (acc) => {
    if (!acc?.id) return;
    setTxLoading(true);
    setTxRows([]);
    try {
      const params = new URLSearchParams();
      if (txDateFrom) params.set('date_from', txDateFrom);
      if (txDateTo) params.set('date_to', txDateTo);
      const qs = params.toString();
      const url = qs
        ? `/accounting/cash-accounts/${acc.id}/transactions?${qs}`
        : `/accounting/cash-accounts/${acc.id}/transactions`;
      const r = await api.get(url);
      setTxRows(Array.isArray(r.data) ? r.data : []);
    } catch {
      toast.error('تعذر تحميل الحركات');
    } finally {
      setTxLoading(false);
    }
    // toast intentionally omitted — stable behavior for reload; avoids effect churn
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [txDateFrom, txDateTo]);

  useEffect(() => {
    if (!txModal) return;
    loadTransactions(txModal);
  }, [txModal, txDateFrom, txDateTo, loadTransactions]);

  const openTx = (acc) => {
    const b = boundsForMonth(0);
    setTxDateFrom(b.from);
    setTxDateTo(b.to);
    setTxModal(acc);
  };

  const saveAccount = async (e) => {
    e.preventDefault();
    setSaving(true);
    try {
      await api.post('/accounting/cash-accounts', {
        name: form.name,
        account_type: form.account_type,
        institution: (form.institution || '').trim() || null,
        account_identifier: (form.account_identifier || '').trim() || null,
        bank_account_number: (form.bank_account_number || '').trim() || null,
        iban: (form.iban || '').trim() || null,
        branch: (form.branch || '').trim() || null,
        notes: form.notes || null,
        opening_balance: form.opening_balance === '' ? 0 : Number(form.opening_balance),
      });
      toast.success('تم إنشاء الحساب');
      setShowModal(false);
      setForm({
        name: '',
        account_type: 'bank',
        opening_balance: '',
        institution: '',
        account_identifier: '',
        bank_account_number: '',
        iban: '',
        branch: '',
        notes: '',
      });
      fetchAccounts();
    } catch (err) {
      toast.error(err.response?.data?.message || err.response?.data?.error || 'فشل الحفظ');
    } finally {
      setSaving(false);
    }
  };

  const LBL = { fontSize: '12px', fontWeight: 600, display: 'block', marginBottom: '4px', marginTop: '12px', color: '#444' };

  return (
    <div>
      <PageNavbar
        title="الخزائن والمحافظ"
        subtitle="تتبع الأرصدة النقدية والبنوك والمحافظ الإلكترونية"
        breadcrumbs={['المحاسبة', 'المحافظ النقدية']}
        actions={
          <div style={{ display: 'flex', gap: '8px', alignItems: 'center' }}>
            <button type="button" className="btn btn-secondary" onClick={fetchAccounts} style={{ display: 'inline-flex', alignItems: 'center', gap: '6px' }}>
              <RefreshCw size={16} /> تحديث
            </button>
            {isAdmin && (
              <button type="button" className="btn" onClick={() => setShowModal(true)} style={{ display: 'inline-flex', alignItems: 'center', gap: '6px' }}>
                <Plus size={16} /> حساب جديد
              </button>
            )}
          </div>
        }
      />

      <div className="card" style={{ padding: 0, overflow: 'hidden' }}>
        {loading ? (
          <div style={{ padding: '24px' }}>
            {[...Array(5)].map((_, i) => <div key={i} className="skeleton" style={{ height: '44px', marginBottom: '8px' }} />)}
          </div>
        ) : accounts.length === 0 ? (
          <div style={{ textAlign: 'center', padding: '48px', color: 'var(--text-muted)' }}>
            <Wallet size={40} style={{ opacity: 0.35, marginBottom: '12px' }} />
            <p style={{ fontWeight: 600 }}>لا توجد حسابات بعد</p>
            <p style={{ fontSize: '13px' }}>أنشئ حساباً نقدياً أو بنكياً لربط الإيرادات والمصروفات والدفعات.</p>
          </div>
        ) : (
          <div className="table-wrapper">
            <table>
              <thead>
                <tr>
                  <th>الاسم</th>
                  <th>النوع</th>
                  <th>الجهة / المرجع</th>
                  <th>الرصيد</th>
                  <th style={{ textAlign: 'center' }}>الحركة</th>
                </tr>
              </thead>
              <tbody>
                {accounts.map((a) => (
                  <tr key={a.id}>
                    <td><strong>{a.name}</strong>{a.is_active === false && <span style={{ fontSize: '11px', color: '#94a3b8', marginRight: '8px' }}>(موقوف)</span>}</td>
                    <td>{TYPE_LABELS[a.account_type] || a.account_type}</td>
                    <td style={{ fontSize: '12px', color: '#64748b' }}>{formatAccountDetails(a)}</td>
                    <td style={{ fontFamily: 'monospace', fontWeight: 800, color: parseFloat(a.current_balance) < 0 ? '#dc2626' : '#059669' }}>
                      {parseFloat(a.current_balance || 0).toLocaleString('ar-EG')} EGP
                    </td>
                    <td style={{ textAlign: 'center' }}>
                      <button type="button" className="btn btn-secondary" style={{ padding: '6px 12px', fontSize: '12px' }} onClick={() => openTx(a)}>
                        عرض الحركات
                      </button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      {showModal && isAdmin && createPortal(
        <>
          <div
            role="presentation"
            aria-hidden
            onClick={() => setShowModal(false)}
            style={MODAL_BACKDROP}
          />
          <div
            className="hide-scrollbar"
            role="dialog"
            aria-modal="true"
            aria-labelledby="cash-account-modal-title"
            onClick={(e) => e.stopPropagation()}
            style={{ ...MODAL_PANEL, width: 'min(520px, calc(100vw - 32px))' }}
          >
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '16px' }}>
              <h3 id="cash-account-modal-title" style={{ margin: 0 }}>حساب جديد</h3>
              <button type="button" onClick={() => setShowModal(false)} style={{ background: 'none', border: 'none', cursor: 'pointer' }}><X size={20} /></button>
            </div>
            <form onSubmit={saveAccount}>
              <label style={LBL}>الاسم *</label>
              <input className="input-field" required value={form.name} onChange={(e) => setForm((p) => ({ ...p, name: e.target.value }))} placeholder="مثال: خزينة الفرع، بنك CIB" />
              <label style={LBL}>نوع الحساب *</label>
              <select className="input-field" value={form.account_type} onChange={(e) => setForm((p) => ({ ...p, account_type: e.target.value }))}>
                <option value="bank">بنك</option>
                <option value="e_wallet">محفظة إلكترونية</option>
                <option value="other">أخرى</option>
              </select>

              {(form.account_type === 'bank' || form.account_type === 'e_wallet') && (
                <label style={LBL}>{form.account_type === 'bank' ? 'البنك / المؤسسة (اختياري)' : 'المزوّد / الخدمة (اختياري)'}</label>
              )}
              {(form.account_type === 'bank' || form.account_type === 'e_wallet') && (
                <input
                  className="input-field"
                  value={form.institution}
                  onChange={(e) => setForm((p) => ({ ...p, institution: e.target.value }))}
                  placeholder={form.account_type === 'bank' ? 'مثال: البنك الأهلي، CIB' : 'مثال: فودافون كاش، اتصالات كاش'}
                />
              )}

              {form.account_type === 'e_wallet' && (
                <>
                  <label style={LBL}>رقم المحفظة / الهاتف المسجّل *</label>
                  <input
                    className="input-field"
                    dir="ltr"
                    required
                    value={form.account_identifier}
                    onChange={(e) => setForm((p) => ({ ...p, account_identifier: e.target.value }))}
                    placeholder="010xxxxxxxx"
                  />
                </>
              )}

              {form.account_type === 'bank' && (
                <>
                  <label style={LBL}>رقم الحساب البنكي</label>
                  <input
                    className="input-field"
                    dir="ltr"
                    value={form.bank_account_number}
                    onChange={(e) => setForm((p) => ({ ...p, bank_account_number: e.target.value }))}
                    placeholder="رقم الحساب"
                  />
                  <label style={LBL}>IBAN</label>
                  <input
                    className="input-field"
                    dir="ltr"
                    value={form.iban}
                    onChange={(e) => setForm((p) => ({ ...p, iban: e.target.value }))}
                    placeholder="EGxx..."
                  />
                  <label style={LBL}>الفرع</label>
                  <input
                    className="input-field"
                    value={form.branch}
                    onChange={(e) => setForm((p) => ({ ...p, branch: e.target.value }))}
                    placeholder="اسم أو كود الفرع"
                  />
                </>
              )}

              {form.account_type === 'other' && (
                <>
                  <label style={LBL}>معرّف إضافي (اختياري)</label>
                  <input
                    className="input-field"
                    dir="ltr"
                    value={form.account_identifier}
                    onChange={(e) => setForm((p) => ({ ...p, account_identifier: e.target.value }))}
                    placeholder="لتمييز أكثر من خزينة أو حساب"
                  />
                </>
              )}
              <label style={LBL}>رصيد افتتاحي (اختياري)</label>
              <input type="number" className="input-field" min="0" step="0.01" value={form.opening_balance} onChange={(e) => setForm((p) => ({ ...p, opening_balance: e.target.value }))} placeholder="0" dir="ltr" />
              <label style={LBL}>ملاحظات</label>
              <textarea className="input-field" rows={2} value={form.notes} onChange={(e) => setForm((p) => ({ ...p, notes: e.target.value }))} style={{ resize: 'vertical' }} />
              <div style={{ display: 'flex', gap: '8px', justifyContent: 'flex-end', marginTop: '20px' }}>
                <button type="button" className="btn btn-secondary" onClick={() => setShowModal(false)}>إلغاء</button>
                <button type="submit" className="btn" disabled={saving}>{saving ? 'جاري الحفظ…' : 'حفظ'}</button>
              </div>
            </form>
          </div>
        </>,
        document.body,
      )}

      {txModal && createPortal(
        <>
          <div
            role="presentation"
            aria-hidden
            onClick={() => { setTxModal(null); setTxRows([]); }}
            style={MODAL_BACKDROP}
          />
          <div
            className="hide-scrollbar"
            role="dialog"
            aria-modal="true"
            aria-labelledby="cash-tx-modal-title"
            onClick={(e) => e.stopPropagation()}
            style={{ ...MODAL_PANEL, width: 'min(820px, calc(100vw - 32px))' }}
          >
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '12px' }}>
              <h3 id="cash-tx-modal-title" style={{ margin: 0 }}>حركات — {txModal.name}</h3>
              <button type="button" onClick={() => { setTxModal(null); setTxRows([]); }} style={{ background: 'none', border: 'none', cursor: 'pointer' }}><X size={20} /></button>
            </div>
            <p style={{ fontSize: '13px', color: '#64748b', marginBottom: '12px' }}>
              الرصيد الحالي:
              <strong style={{ color: parseFloat(txModal.current_balance || 0) < 0 ? '#dc2626' : '#059669', marginRight: '6px' }}>
                {parseFloat(txModal.current_balance || 0).toLocaleString('ar-EG')} EGP
              </strong>
            </p>

            <div style={{ display: 'flex', flexWrap: 'wrap', gap: '10px', alignItems: 'flex-end', marginBottom: '14px', padding: '12px', background: '#f8fafc', borderRadius: '10px', border: '1px solid #e2e8f0' }}>
              <Calendar size={18} color="#0284c7" style={{ alignSelf: 'center' }} />
              <div>
                <label style={{ fontSize: '11px', fontWeight: 600, display: 'block', marginBottom: '4px', color: '#475569' }}>من</label>
                <input type="date" className="input-field" style={{ margin: 0, width: '152px' }} value={txDateFrom} onChange={(e) => setTxDateFrom(e.target.value)} />
              </div>
              <div>
                <label style={{ fontSize: '11px', fontWeight: 600, display: 'block', marginBottom: '4px', color: '#475569' }}>إلى</label>
                <input type="date" className="input-field" style={{ margin: 0, width: '152px' }} value={txDateTo} onChange={(e) => setTxDateTo(e.target.value)} />
              </div>
              <button type="button" className="btn btn-secondary" style={{ padding: '8px 12px', fontSize: '12px' }} onClick={() => { const b = boundsForMonth(0); setTxDateFrom(b.from); setTxDateTo(b.to); }}>هذا الشهر</button>
              <button type="button" className="btn btn-secondary" style={{ padding: '8px 12px', fontSize: '12px' }} onClick={() => { const b = boundsForMonth(-1); setTxDateFrom(b.from); setTxDateTo(b.to); }}>الشهر الماضي</button>
              <button type="button" className="btn btn-secondary" style={{ padding: '8px 12px', fontSize: '12px' }} onClick={() => { setTxDateFrom(''); setTxDateTo(''); }}>كل الفترات</button>
            </div>
            <p style={{ fontSize: '11px', color: '#94a3b8', margin: '0 0 12px' }}>
              يُعرض كل ما يخص الفترة في قائمة واحدة (بدون صفحات). للأشهر الذين فيها حركات كثيرة استخدم الفلتر أعلاه.
            </p>

            {txLoading ? (
              <div className="skeleton" style={{ height: '200px' }} />
            ) : txRows.length === 0 ? (
              <p style={{ color: '#94a3b8', textAlign: 'center', padding: '24px' }}>لا توجد حركات في هذه الفترة</p>
            ) : (
              <div className="table-wrapper hide-scrollbar" style={{ maxHeight: 'min(520px, 62vh)', overflowY: 'auto' }}>
                <table>
                  <thead><tr><th>تاريخ</th><th>الاتجاه</th><th>المبلغ</th><th>بعد العملية</th><th>المرجع</th></tr></thead>
                  <tbody>
                    {txRows.map((t) => (
                      <tr key={t.id}>
                        <td>{t.created_at ? new Date(t.created_at).toLocaleString('ar-EG') : '—'}</td>
                        <td>{t.direction === 'in' ? <span style={{ color: '#059669', fontWeight: 700 }}>وارد</span> : <span style={{ color: '#dc2626', fontWeight: 700 }}>صادر</span>}</td>
                        <td style={{ fontFamily: 'monospace' }}>{parseFloat(t.amount).toLocaleString('ar-EG')}</td>
                        <td style={{ fontFamily: 'monospace', color: parseFloat(t.balance_after) < 0 ? '#dc2626' : undefined }}>{parseFloat(t.balance_after).toLocaleString('ar-EG')}</td>
                        <td style={{ fontSize: '12px', verticalAlign: 'top' }}>
                          <div style={{ color: '#334155', fontWeight: 600, lineHeight: 1.45 }}>
                            {t.reference_summary || `${t.reference_type || ''}${t.reference_id ? ` #${t.reference_id}` : ''}`}
                          </div>
                          {t.link_url && (
                            <Link to={t.link_url} style={{ fontSize: '12px', fontWeight: 600, color: '#4338ca', display: 'inline-block', marginTop: '6px' }}>
                              فتح السجل المرتبط →
                            </Link>
                          )}
                          {t.notes && (t.reference_type === 'adjustment' || t.reference_type === 'opening_balance') && (
                            <div style={{ fontSize: '11px', color: '#94a3b8', marginTop: '4px' }}>{t.notes}</div>
                          )}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            )}
          </div>
        </>,
        document.body,
      )}
    </div>
  );
}

/** يُعرَض عبر portal على document.body ليتجاوز overflow الـ shell ويُمركز مثل AppModal */
const MODAL_BACKDROP = {
  position: 'fixed',
  inset: 0,
  zIndex: 3000,
  background: 'rgba(15,23,42,0.48)',
  backdropFilter: 'blur(5px)',
  WebkitBackdropFilter: 'blur(5px)',
};
const MODAL_PANEL = {
  position: 'fixed',
  top: '50%',
  left: '50%',
  transform: 'translate(-50%, -50%)',
  zIndex: 3001,
  backgroundColor: '#fff',
  borderRadius: '18px',
  padding: '28px',
  maxHeight: 'min(90vh, 900px)',
  overflowY: 'auto',
  boxShadow: '0 24px 64px rgba(0,0,0,0.18), 0 0 0 1px rgba(0,0,0,0.05)',
};
