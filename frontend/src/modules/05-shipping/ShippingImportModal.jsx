import React, { useState, useRef, useEffect } from 'react';
import api from '../../config/api';
import { useToast } from '../../components/ToastNotification';
import { Upload, ChevronRight, ChevronLeft, RotateCcw, CheckCircle, AlertCircle, AlertTriangle, FileSpreadsheet, History, X, Eye, Link2, ShieldCheck } from 'lucide-react';

// Optional sheet columns the operator can map. tracking_number is required for status imports only.
const SYSTEM_FIELD_LABELS = {
  tracking_number:  { label: 'رقم التتبع',          required: true,  desc: 'يُستخدم لإيجاد الشحنة في النظام' },
  delivery_state:   { label: 'حالة الشحنة',         required: false, desc: 'حالة الشحنة كما تظهر في الشيت' },
  event_date:       { label: 'تاريخ الحدث',         required: false, desc: 'تاريخ تحديث الحالة — يستخدم لمنع تطبيق حدث أقدم من المسجل' },
  exception_reason: { label: 'سبب الإرجاع/المشكلة', required: false, desc: 'يحفظ سبب فشل التوصيل أو NDR' },
  attempts:         { label: 'عدد المحاولات',       required: false, desc: 'يحفظ عدد محاولات التوصيل' },
};

const FINANCIAL_FIELD_LABELS = {
  order_id: { label: 'Order Id / Provider Id', required: false, desc: 'يستخدم في شيت التقفيل المالي لمطابقة الشحنة أو الأوردر' },
  business_name: { label: 'Business Name', required: false, desc: 'اسم البراند أو الحساب عند شركة الشحن' },
  shipping_fees: { label: 'Shipping Fees', required: false, desc: 'رسوم الشحن' },
  total_fees: { label: 'Total Fees', required: false, desc: 'إجمالي خصومات شركة الشحن' },
  net_value: { label: 'Net Value', required: false, desc: 'صافي التسوية الفعلي' },
  cashout_id: { label: 'Cash-out ID', required: false, desc: 'معرف التقفيل الأسبوعي' },
  payment_status: { label: 'Payment Status', required: false, desc: 'حالة دفع التقفيل من شركة الشحن' },
  completed_at: { label: 'Completed At', required: false, desc: 'تاريخ اكتمال الأوردر عند شركة الشحن' },
  confirmed_at: { label: 'Confirmed At', required: false, desc: 'تاريخ تأكيد الأوردر عند شركة الشحن' },
  paid_at: { label: 'Paid At', required: false, desc: 'تاريخ دفع التقفيل من شركة الشحن' },
};

const AWB_FIELD_LABELS = {
  order_number: { label: 'رقم الطلب / الريفيرنس', required: true, desc: 'هيتستخدم للعثور على الطلب في النظام' },
  awb: { label: 'رقم البوليصة AWB', required: true, desc: 'هيتخزن في shipments.waybill_number و shipments.external_waybill' },
};

const ALL_FIELD_LABELS = { ...SYSTEM_FIELD_LABELS, ...FINANCIAL_FIELD_LABELS, ...AWB_FIELD_LABELS };

const apiErrorMessage = (err, fallback) =>
  err.response?.data?.errors?.file?.[0]
  || err.response?.data?.message
  || fallback;

const STATUS_LABELS = {
  skip:                     'تجاهل (لا تغيير)',
  out_for_delivery:         'خرج للتسليم',
  delivered:                'تم التسليم',
  returned:                 'مرتجع',
  cancelled_before_shipping:'ملغي',
  on_hold:                  'قيد الانتظار',
  shipped:                  'تم الشحن',
  shipment_created:         'تم الإنشاء (شحن)',
};

const STEPS = ['رفع الملف', 'تأكيد الأعمدة', 'ربط الحالات', 'معاينة'];

const translateDatabaseField = (field) => {
  const map = {
    'shipments.waybill_number': 'رقم البوليصة',
    'shipments.external_waybill': 'البوليصة الخارجية',
    'shipments.shipping_company_id': 'ربط بشركة الشحن',
    'shipments.delegate_id': 'ربط بالمندوب',
    'orders.shipment_id': 'ربط الطلب بالشحنة',
    'orders.current_status': 'تحديث حالة الطلب',
    'shipments.status': 'تحديث حالة الشحنة',
    'shipments.actual_cost': 'التكلفة الفعلية',
    'shipments.shipping_cost': 'تكلفة الشحن المتوقعة',
    'shipments.bosta_cod': 'قيمة COD بوسطة',
    'shipments.bosta_state': 'حالة بوسطة',
    'shipments.bosta_attempts': 'عدد محاولات بوسطة',
  };
  return map[field] || field;
};

// ─── Styles ──────────────────────────────────────────────────────────────────
const overlay  = { position:'fixed', inset:0, background:'rgba(15, 23, 42, 0.55)', backdropFilter:'blur(4px)', WebkitBackdropFilter:'blur(4px)', zIndex:1000, display:'flex', alignItems:'center', justifyContent:'center', padding:'20px', animation:'fadeIn 0.2s ease' };
const modal    = { background:'var(--card-bg)', borderRadius:'var(--radius-xl)', width:'min(880px,100%)', maxHeight:'90vh', display:'flex', flexDirection:'column', overflow:'hidden', boxShadow:'var(--shadow-premium)', animation:'slideUp 0.25s cubic-bezier(0.22, 1, 0.36, 1)', outline:'none' };
const modalHdr = { padding:'24px 28px', borderBottom:'1px solid var(--border)', display:'flex', justifyContent:'space-between', alignItems:'center', flexShrink:0, background:'var(--card-bg)', borderRadius:'var(--radius-xl) var(--radius-xl) 0 0' };
const modalBdy = { padding:'24px 28px', overflowY:'auto', flex:1 };
const modalFtr = { padding:'16px 28px 24px', borderTop:'1px solid var(--border)', display:'flex', justifyContent:'space-between', gap:'10px', flexShrink:0, background:'var(--card-bg)', borderRadius:'0 0 var(--radius-xl) var(--radius-xl)' };
const btn      = { padding:'10px 20px', borderRadius:'var(--radius-md)', fontSize:'13px', fontWeight:700, cursor:'pointer', border:'none', display:'flex', alignItems:'center', gap:'6px', transition:'all 0.15s ease', fontFamily:'var(--font)' };
const btnPri   = { ...btn, background:'linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%)', color:'#fff', boxShadow:'0 4px 12px rgba(37,99,235,0.15)' };
const btnSec   = { ...btn, background:'#fff', color:'var(--text-secondary)', border:'1px solid var(--border)' };
const btnDang  = { ...btn, background:'var(--danger-bg)', color:'var(--danger)', border:'1px solid var(--danger-border)' };
const inputCls = { width:'100%', padding:'10px 14px', borderRadius:'var(--radius-md)', border:'1px solid var(--border)', fontSize:'13px', background:'#fff', outline:'none', boxSizing:'border-box', transition:'border-color 0.2s, box-shadow 0.2s' };
const lbl      = { fontSize:'12.5px', fontWeight:700, color:'#334155', marginBottom:'6px', display:'block', fontFamily:'var(--font)' };

// ─── Step Bar ─────────────────────────────────────────────────────────────────
function StepBar({ current }) {
  return (
    <div style={{ display:'flex', alignItems:'center', gap:'0', marginBottom:'24px' }}>
      {STEPS.map((s, i) => (
        <React.Fragment key={i}>
          <div style={{ display:'flex', flexDirection:'column', alignItems:'center', gap:'5px', minWidth:'76px' }}>
            <div style={{
              width:'32px', height:'32px', borderRadius:'50%', display:'flex', alignItems:'center', justifyContent:'center',
              fontSize:'13px', fontWeight:800,
              background: i < current ? '#4338ca' : i === current ? '#e0e7ff' : '#f1f5f9',
              color: i < current ? '#fff' : i === current ? '#4338ca' : '#94a3b8',
              border: i === current ? '2px solid #4338ca' : '2px solid transparent',
              transition:'all 0.3s',
            }}>
              {i < current ? '✓' : i + 1}
            </div>
            <span style={{ fontSize:'11px', fontWeight: i === current ? 700 : 400, color: i === current ? '#4338ca' : '#94a3b8', whiteSpace:'nowrap' }}>{s}</span>
          </div>
          {i < STEPS.length - 1 && (
            <div style={{ flex:1, height:'2px', background: i < current ? '#4338ca' : '#e2e8f0', marginBottom:'20px', transition:'background 0.3s' }} />
          )}
        </React.Fragment>
      ))}
    </div>
  );
}

// ─── Column Preview Table ─────────────────────────────────────────────────────
function ColumnPreview({ columns, mapping, sampleRows }) {
  const mappedCols = Object.values(mapping).filter(Boolean);
  if (!mappedCols.length || !sampleRows?.length) return null;

  const fieldsByCol = {};
  Object.entries(mapping).forEach(([field, col]) => {
    if (col) fieldsByCol[col] = ALL_FIELD_LABELS[field]?.label || field;
  });

  return (
    <div style={{ marginTop:'20px', border:'1px solid #e2e8f0', borderRadius:'10px', overflow:'hidden' }}>
      <div style={{ padding:'10px 14px', background:'#f8fafc', borderBottom:'1px solid #e2e8f0', display:'flex', alignItems:'center', gap:'6px' }}>
        <Eye size={14} color="#4338ca" />
        <span style={{ fontSize:'12px', fontWeight:700, color:'#374151' }}>معاينة الداتا اللي هتتسجل (أول 3 صفوف)</span>
      </div>
      <div style={{ overflowX:'auto' }}>
        <table style={{ width:'100%', borderCollapse:'collapse', fontSize:'12px' }}>
          <thead>
            <tr style={{ background:'#f1f5f9' }}>
              {mappedCols.map(col => (
                <th key={col} style={{ padding:'8px 12px', textAlign:'right', fontWeight:700, color:'#374151', whiteSpace:'nowrap', borderBottom:'1px solid #e2e8f0' }}>
                  <div>{col}</div>
                  <div style={{ fontSize:'10px', color:'#4338ca', fontWeight:600 }}>← {fieldsByCol[col]}</div>
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {sampleRows.map((row, i) => (
              <tr key={i} style={{ borderBottom:'1px solid #f1f5f9' }}>
                {mappedCols.map(col => (
                  <td key={col} style={{ padding:'7px 12px', color:'#1e293b', whiteSpace:'nowrap', maxWidth:'200px', overflow:'hidden', textOverflow:'ellipsis' }}>
                    {row[col] ?? '—'}
                  </td>
                ))}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}

// ─── Preview Table (dry-run, per-row warnings) ────────────────────────────────
function RowPreviewTable({ rows, importType }) {
  if (!rows?.length) return null;
  const isAwb = importType === 'awb_batch';
  const isFinancial = importType === 'financial_settlement';
  if (isAwb) {
    return (
      <div style={{ border:'1px solid #e2e8f0', borderRadius:'10px', overflow:'hidden', maxHeight:'320px', overflowY:'auto', marginTop:'14px' }}>
        <table style={{ width:'100%', borderCollapse:'collapse', fontSize:'12px' }}>
          <thead style={{ position:'sticky', top:0, background:'#f8fafc' }}>
            <tr>
              <th style={{ padding:'8px 10px', textAlign:'right', borderBottom:'1px solid #e2e8f0' }}>الصف</th>
              <th style={{ padding:'8px 10px', textAlign:'right', borderBottom:'1px solid #e2e8f0' }}>رقم الطلب</th>
              <th style={{ padding:'8px 10px', textAlign:'right', borderBottom:'1px solid #e2e8f0' }}>البوليصة الحالية</th>
              <th style={{ padding:'8px 10px', textAlign:'right', borderBottom:'1px solid #e2e8f0' }}>البوليصة الجديدة</th>
              <th style={{ padding:'8px 10px', textAlign:'right', borderBottom:'1px solid #e2e8f0' }}>الحالة</th>
              <th style={{ padding:'8px 10px', textAlign:'right', borderBottom:'1px solid #e2e8f0' }}>ملاحظات</th>
            </tr>
          </thead>
          <tbody>
            {rows.map((r) => {
              const next = r.new?.shipment || {};
              const badge = r.outcome === 'success'
                ? { bg:'#dcfce7', color:'#15803d', label:'جاهز' }
                : r.outcome === 'skipped'
                  ? { bg:'#e2e8f0', color:'#475569', label:'تخطي' }
                  : { bg:'#fee2e2', color:'#be123c', label:'فشل' };
              return (
                <tr key={r.row_number} style={{ borderBottom:'1px solid #f1f5f9' }}>
                  <td style={{ padding:'8px 10px', color:'#475569' }}>{r.row_number}</td>
                  <td style={{ padding:'8px 10px', fontFamily:'monospace', color:'#1e293b' }}>{r.tracking_number}</td>
                  <td style={{ padding:'8px 10px', fontFamily:'monospace', color:'#64748b' }}>{r.old?.waybill_number || '—'}</td>
                  <td style={{ padding:'8px 10px', fontFamily:'monospace', color:'#1e293b', fontWeight:700 }}>{next.waybill_number || '—'}</td>
                  <td style={{ padding:'8px 10px' }}><span style={{ background:badge.bg, color:badge.color, fontSize:'11px', fontWeight:700, padding:'2px 8px', borderRadius:'10px' }}>{badge.label}</span></td>
                  <td style={{ padding:'8px 10px', color:'#be123c', fontSize:'11px' }}>{r.failure_reason || (r.warnings || []).join(' • ') || '—'}</td>
                </tr>
              );
            })}
          </tbody>
        </table>
      </div>
    );
  }
  const visibleRows = isFinancial
    ? [...rows].sort((a, b) => {
        const aRecord = a.new?.financial_record || {};
        const bRecord = b.new?.financial_record || {};
        const aShipment = a.new?.shipment || {};
        const bShipment = b.new?.shipment || {};
        const aPaid = String(aRecord.payment_status ?? aShipment.bosta_payment_status ?? '').toLowerCase() === 'paid';
        const bPaid = String(bRecord.payment_status ?? bShipment.bosta_payment_status ?? '').toLowerCase() === 'paid';
        return Number(bPaid) - Number(aPaid);
      })
    : rows;

  const badgeFor = (outcome) => {
    if (outcome === 'success') return { bg:'#dcfce7', color:'#15803d', label:'آمن' };
    if (outcome === 'warning') return { bg:'#fef3c7', color:'#b45309', label:'تحذير' };
    if (outcome === 'skipped') return { bg:'#e2e8f0', color:'#475569', label:'تخطي' };
    return { bg:'#fee2e2', color:'#be123c', label:'فشل' };
  };

  return (
    <div style={{ border:'1px solid #e2e8f0', borderRadius:'10px', overflow:'hidden', maxHeight:'320px', overflowY:'auto', marginTop:'14px' }}>
      <table style={{ width:'100%', borderCollapse:'collapse', fontSize:'12px' }}>
        <thead style={{ position:'sticky', top:0, background:'#f8fafc' }}>
          <tr>
            <th style={{ padding:'8px 10px', textAlign:'right', borderBottom:'1px solid #e2e8f0' }}>الصف</th>
            <th style={{ padding:'8px 10px', textAlign:'right', borderBottom:'1px solid #e2e8f0' }}>التتبع</th>
            <th style={{ padding:'8px 10px', textAlign:'right', borderBottom:'1px solid #e2e8f0' }}>{isFinancial ? 'صافي القيمة' : 'الشحنة'}</th>
            <th style={{ padding:'8px 10px', textAlign:'right', borderBottom:'1px solid #e2e8f0' }}>{isFinancial ? 'إجمالي الرسوم' : 'تحويل الأوردر'}</th>
            {isFinancial && (
              <th style={{ padding:'8px 10px', textAlign:'right', borderBottom:'1px solid #e2e8f0' }}>Cash-out</th>
            )}
            {isFinancial && (
              <th style={{ padding:'8px 10px', textAlign:'right', borderBottom:'1px solid #e2e8f0' }}>Payment Status</th>
            )}
            {isFinancial && (
              <th style={{ padding:'8px 10px', textAlign:'right', borderBottom:'1px solid #e2e8f0' }}>Paid At</th>
            )}
            <th style={{ padding:'8px 10px', textAlign:'right', borderBottom:'1px solid #e2e8f0' }}>الحالة</th>
            <th style={{ padding:'8px 10px', textAlign:'right', borderBottom:'1px solid #e2e8f0' }}>ملاحظات</th>
          </tr>
        </thead>
        <tbody>
          {visibleRows.map((r) => {
            const b = badgeFor(r.outcome);
            const shipmentChange = r.new?.shipment?.status
              ? `${r.old?.shipment_status ?? '—'} → ${r.new.shipment.status}`
              : '—';
            const orderChange = r.new?.order?.current_status
              ? `${r.old?.order_status ?? '—'} → ${r.new.order.current_status}`
              : '—';
            const financialRecord = r.new?.financial_record || {};
            const financialShipment = r.new?.shipment || {};
            const netValue = financialRecord.net_value ?? financialShipment.bosta_net_value;
            const totalFees = financialRecord.total_fees ?? financialShipment.bosta_total_fees;
            const cashoutId = financialRecord.cashout_id ?? financialShipment.bosta_cashout_id;
            const paymentStatus = financialRecord.payment_status ?? financialShipment.bosta_payment_status;
            const paidAt = financialRecord.paid_at ?? financialShipment.bosta_paid_at;
            return (
              <tr key={r.row_number} style={{ borderBottom:'1px solid #f1f5f9' }}>
                <td style={{ padding:'8px 10px', color:'#475569' }}>{r.row_number}</td>
                <td style={{ padding:'8px 10px', color:'#1e293b', fontFamily:'monospace' }}>{r.tracking_number}</td>
                <td style={{ padding:'8px 10px', color:'#1e293b' }}>{isFinancial ? (netValue ?? '—') : shipmentChange}</td>
                <td style={{ padding:'8px 10px', color:'#1e293b' }}>{isFinancial ? (totalFees ?? '—') : orderChange}</td>
                {isFinancial && (
                  <td style={{ padding:'8px 10px', color:'#1e293b', fontFamily:'monospace' }}>{cashoutId || '—'}</td>
                )}
                {isFinancial && (
                  <td style={{ padding:'8px 10px', color:paymentStatus ? '#047857' : '#94a3b8', fontWeight:700 }}>{paymentStatus || '—'}</td>
                )}
                {isFinancial && (
                  <td style={{ padding:'8px 10px', color:'#1e293b', fontFamily:'monospace' }}>{paidAt || '—'}</td>
                )}
                <td style={{ padding:'8px 10px' }}>
                  <span style={{ background:b.bg, color:b.color, fontSize:'11px', fontWeight:700, padding:'2px 8px', borderRadius:'10px' }}>{b.label}</span>
                </td>
                <td style={{ padding:'8px 10px', color:'#be123c', fontSize:'11px' }}>
                  {(r.warnings || []).join(' • ')}
                  {r.failure_reason && (
                    <div style={{ color:'#b45309' }}>{r.failure_reason}</div>
                  )}
                </td>
              </tr>
            );
          })}
        </tbody>
      </table>
    </div>
  );
}

// ─── Main Modal ───────────────────────────────────────────────────────────────
export default function ShippingImportModal({
  onClose,
  onImported,
  initialProviderKey = 'generic',
  lockProvider = false,
  initialTrackingType = 'waybill',
  allowedTemplates = ['awb', 'status', 'financial'],
  companies = [],
}) {
  const toast    = useToast();
  const fileRef  = useRef();

  const [step, setStep]           = useState(0);
  const [file, setFile]           = useState(null);
  const [analyzing, setAnalyzing] = useState(false);
  const [analysis, setAnalysis]   = useState(null);

  const [providers,    setProviders]    = useState([]);
  const [providerKey,  setProviderKey]  = useState(initialProviderKey);
  const [importType,   setImportType]   = useState(() => {
    if (allowedTemplates && allowedTemplates[0] === 'awb') return 'awb_batch';
    if (allowedTemplates && allowedTemplates[0] === 'financial') return 'financial_settlement';
    return 'status_update';
  });
  const [mapping,      setMapping]      = useState({});
  const [statusMap,    setStatusMap]    = useState({});
  const [trackingType, setTrackingType] = useState(initialTrackingType);
  const [company,      setCompany]      = useState('');
  const [shippingCompanyId, setShippingCompanyId] = useState('');
  const [notes,        setNotes]        = useState('');

  const [previewing,    setPreviewing]    = useState(false);
  const [preview,       setPreview]       = useState(null);
  const [forceUnsafe,   setForceUnsafe]   = useState(false);

  const [importing,    setImporting]    = useState(false);
  const [result,       setResult]       = useState(null);

  const hasMappedState = !!mapping['delivery_state'];
  const templateOnlyFlow = true;
  const visibleStep = Math.min(step, STEPS.length - 1);
  const fieldLabels = importType === 'awb_batch'
    ? AWB_FIELD_LABELS
    : importType === 'financial_settlement'
    ? {
        order_id: FINANCIAL_FIELD_LABELS.order_id,
        tracking_number: SYSTEM_FIELD_LABELS.tracking_number,
        shipping_fees: FINANCIAL_FIELD_LABELS.shipping_fees,
        total_fees: FINANCIAL_FIELD_LABELS.total_fees,
        net_value: FINANCIAL_FIELD_LABELS.net_value,
        cashout_id: FINANCIAL_FIELD_LABELS.cashout_id,
        payment_status: FINANCIAL_FIELD_LABELS.payment_status,
        completed_at: FINANCIAL_FIELD_LABELS.completed_at,
        confirmed_at: FINANCIAL_FIELD_LABELS.confirmed_at,
        paid_at: FINANCIAL_FIELD_LABELS.paid_at,
      }
    : SYSTEM_FIELD_LABELS;

  useEffect(() => {
    api.get('/shipping-imports/providers')
      .then(r => setProviders(r.data.providers || []))
      .catch(() => {
        // Backend without the new endpoint (older deploy) — fall back to hardcoded list
        setProviders([
          { key: 'bosta',   name: 'بوسطة',         supports_bosta_state: true  },
          { key: 'generic', name: 'شركة شحن عامة', supports_bosta_state: false },
        ]);
      });
  }, []);

  // ── Step 0: Analyze ───────────────────────────────────────────────────────
  const handleAnalyze = async () => {
    if (!file) return;
    setAnalyzing(true);
    try {
      const fd = new FormData();
      fd.append('file', file);
      fd.append('import_type', importType);
      const res = await api.post('/shipping-imports/analyze', fd, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });
      const suggestedMapping = res.data.suggested_mapping || {};
      const suggestedStatusMap = res.data.suggested_status_mapping || {};
      const templateType = res.data.template_type || 'status_update';
      const templateKey = templateType === 'awb_batch' ? 'awb' : (templateType === 'financial_settlement' ? 'financial' : 'status');

      if (!allowedTemplates.includes(templateKey)) {
        toast.error(templateKey === 'financial'
          ? 'قالب الدورة المالية يتم رفعه من شاشة التحصيلات في المحاسبة.'
          : 'قالب تحديث الحالات يتم رفعه من شاشة الشحن.');
        return;
      }

      setAnalysis(res.data);
      setImportType(templateType);
      setMapping(suggestedMapping);
      setStatusMap(suggestedStatusMap);
      setPreview(null);
      setStep(1);
    } catch (err) {
      toast.error(apiErrorMessage(err, 'فشل تحليل الملف'));
    } finally {
      setAnalyzing(false);
    }
  };

  // Build the multipart form payload shared by preview + execute.
  const buildFormData = () => {
    const fd = new FormData();
    fd.append('file', file);
    Object.entries(mapping).forEach(([field, col]) => {
      if (col) fd.append(`column_mapping[${field}]`, col);
    });
    Object.entries(statusMap).forEach(([state, status]) => {
      fd.append(`status_mapping[${state}]`, status);
    });
    fd.append('import_type', importType);
    fd.append('tracking_column_type', trackingType);
    fd.append('provider_key', providerKey);
    if (company)  fd.append('shipping_company', company);
    if (shippingCompanyId) fd.append('shipping_company_id', shippingCompanyId);
    if (notes)    fd.append('notes', notes);
    return fd;
  };

  const handlePreview = async () => {
    setPreviewing(true);
    try {
      const fd = buildFormData();
      const res = await api.post('/shipping-imports/preview', fd, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });
      setPreview(res.data);
      setStep(3);
    } catch (err) {
      toast.error(apiErrorMessage(err, 'فشل المعاينة'));
    } finally {
      setPreviewing(false);
    }
  };

  const handleImport = async () => {
    setImporting(true);
    try {
      const fd = buildFormData();
      if (forceUnsafe) fd.append('force_unsafe', '1');
      const res = await api.post('/shipping-imports', fd, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });
      setResult(res.data.import);
      onImported?.();
    } catch (err) {
      toast.error(apiErrorMessage(err, 'فشل الاستيراد'));
    } finally {
      setImporting(false);
    }
  };

  const downloadTemplate = async (kind) => {
    const endpoint = kind === 'financial'
      ? '/shipments/financial-settlement-template'
      : '/shipments/status-update-template';
    const filename = kind === 'financial'
      ? `financial_settlement_template_${Date.now()}.xlsx`
      : `order_status_update_template_${Date.now()}.xlsx`;

    try {
      const res = await api.get(endpoint, { responseType: 'blob' });
      const url = URL.createObjectURL(res.data);
      const a = document.createElement('a');
      a.href = url;
      a.download = filename;
      a.click();
      URL.revokeObjectURL(url);
    } catch {
      toast.error('فشل تنزيل القالب');
    }
  };

  const canNext = () => {
    if (step === 0) return !!file;
    if (step === 1 && importType === 'awb_batch') {
      return !!mapping['order_number'] && !!mapping['awb'];
    }
    if (step === 1 && importType === 'financial_settlement') {
      return !!(mapping['order_id'] || mapping['tracking_number']) && !!mapping['net_value'];
    }
    if (step === 1) return !!mapping['tracking_number'];
    return true;
  };

  const next = () => {
    // From mapping (step 1) skip status mapping if no state column is mapped.
    if (step === 1 && (importType === 'awb_batch' || importType === 'financial_settlement' || !hasMappedState)) { handlePreview(); return; }
    if (step === 2)                    { handlePreview(); return; }
    setStep(s => s + 1);
  };

  const back = () => {
    if (step === 3 && (importType === 'awb_batch' || importType === 'financial_settlement' || !hasMappedState)) { setStep(1); return; }
    setStep(s => Math.max(0, s - 1));
  };

  // ── Result ────────────────────────────────────────────────────────────────
  if (result) {
    return (
      <div className="modal-overlay" style={overlay}>
        <div className="modal-box" style={{ ...modal, maxWidth:'520px' }}>
          <div className="modal-header" style={modalHdr}>
            <span style={{ fontWeight:800, fontSize:'16px' }}>نتيجة الاستيراد</span>
            <button onClick={onClose} style={{ background:'none', border:'none', cursor:'pointer', color:'#94a3b8', padding:'4px' }}><X size={18}/></button>
          </div>
          <div className="modal-body" style={{ ...modalBdy, textAlign:'center', padding:'32px 24px' }}>
            <CheckCircle size={52} color="#16a34a" style={{ marginBottom:'14px' }} />
            <h3 style={{ margin:'0 0 6px', fontSize:'18px' }}>تم الاستيراد</h3>
            <p style={{ color:'#64748b', marginBottom:'24px', fontSize:'13px' }}>{result.original_filename}</p>
            <div style={{ display:'flex', gap:'10px', justifyContent:'center', marginBottom:'20px', flexWrap:'wrap' }}>
              {[
                { label:'إجمالي',  val:result.total_rows,   color:'#1d4ed8', bg:'#eff6ff' },
                { label:'تم بنجاح', val:result.success_rows, color:'#15803d', bg:'#f0fdf4' },
                { label:'بتحذير',   val:result.warning_rows ?? 0, color:'#b45309', bg:'#fef3c7' },
                { label:'تم تخطيه', val:result.skipped_rows, color:'#475569', bg:'#f1f5f9' },
                { label:'فشل',     val:result.failed_rows,  color:'#be123c', bg:'#fff1f2' },
              ].map(({ label: l, val, color, bg }) => (
                <div key={l} style={{ background:bg, borderRadius:'10px', padding:'10px 16px', minWidth:'70px' }}>
                  <div style={{ fontSize:'22px', fontWeight:800, color }}>{val}</div>
                  <div style={{ fontSize:'11px', color:'#64748b' }}>{l}</div>
                </div>
              ))}
            </div>
            <div style={{ display:'flex', gap:'10px', justifyContent:'center', flexWrap:'wrap' }}>
              <button style={btnSec} onClick={() => window.open(`/api/shipping-imports/${result.id}/logs`, '_blank')}>
                <Eye size={14}/> فتح السجل
              </button>
              {result.can_revert && (
                <span style={{ fontSize:'12px', color:'#94a3b8', alignSelf:'center' }}>يمكنك التراجع من سجل الاستيرادات</span>
              )}
            </div>
          </div>
          <div className="modal-footer" style={{ ...modalFtr, justifyContent:'center' }}>
            <button style={btnPri} onClick={onClose}>إغلاق</button>
          </div>
        </div>
      </div>
    );
  }

  return (
    <div className="modal-overlay" style={overlay}>
      <div className="modal-box" style={modal}>

        {/* Header */}
        <div className="modal-header" style={modalHdr}>
          <div style={{ display:'flex', alignItems:'center', gap:'10px', flexWrap:'wrap' }}>
            <FileSpreadsheet size={18} color="#2563eb" />
            <span style={{ fontWeight:800, fontSize:'15px' }}>استيراد قالب من السيستم</span>
          </div>
          <button onClick={onClose} style={{ background:'none', border:'none', cursor:'pointer', color:'#94a3b8', padding:'4px' }}><X size={18}/></button>
        </div>

        {/* Body */}
        <div className="modal-body" style={modalBdy}>
          {step === 0 && (
            <div style={{ display:'grid', gridTemplateColumns:'repeat(auto-fit, minmax(220px, 1fr))', gap:'12px', marginBottom:'18px' }}>
              {allowedTemplates.includes('status') && (
                <button
                  type="button"
                  style={{ ...btnSec, justifyContent:'center', padding:'14px 16px', border:'1px solid #c7d2fe', background:'#eef2ff', color:'#4338ca' }}
                  onClick={() => downloadTemplate('status')}
                >
                  <FileSpreadsheet size={16} /> تنزيل قالب تحديث الحالات
                </button>
              )}
              {allowedTemplates.includes('financial') && (
                <button
                  type="button"
                  style={{ ...btnSec, justifyContent:'center', padding:'14px 16px', border:'1px solid #bbf7d0', background:'#f0fdf4', color:'#047857' }}
                  onClick={() => downloadTemplate('financial')}
                >
                  <FileSpreadsheet size={16} /> تنزيل قالب الدورة المالية
                </button>
              )}
            </div>
          )}

          <StepBar current={visibleStep} />

          {/* ════ Step 0: Upload ════ */}
          {step === 0 && (
            <div>
              <div style={{ marginBottom:'16px' }}>
                <span style={lbl}>نوع الاستيراد</span>
                <div style={{ display:'grid', gridTemplateColumns:`repeat(${allowedTemplates.length}, 1fr)`, gap:'8px' }}>
                  {allowedTemplates.includes('awb') && (
                    <button type="button" style={{ ...btnSec, justifyContent:'center', background: importType === 'awb_batch' ? '#eef2ff' : '#fff', color: importType === 'awb_batch' ? '#4338ca' : '#334155', border:'1px solid #cbd5e1' }} onClick={() => { setImportType('awb_batch'); setMapping({}); setAnalysis(null); }}>
                      البوالص
                    </button>
                  )}
                  {allowedTemplates.includes('status') && (
                    <button type="button" style={{ ...btnSec, justifyContent:'center', background: importType === 'status_update' ? '#eef2ff' : '#fff', color: importType === 'status_update' ? '#4338ca' : '#334155', border:'1px solid #cbd5e1' }} onClick={() => { setImportType('status_update'); setMapping({}); setAnalysis(null); }}>
                      الحالات
                    </button>
                  )}
                  {allowedTemplates.includes('financial') && (
                    <button type="button" style={{ ...btnSec, justifyContent:'center', background: importType === 'financial_settlement' ? '#eef2ff' : '#fff', color: importType === 'financial_settlement' ? '#4338ca' : '#334155', border:'1px solid #cbd5e1' }} onClick={() => { setImportType('financial_settlement'); setMapping({}); setAnalysis(null); }}>
                      التسويات
                    </button>
                  )}
                </div>
              </div>

              {importType === 'awb_batch' && companies.length > 0 && (
                <div style={{ marginBottom:'16px' }}>
                  <span style={lbl}>شركة الشحن التي ستتخزن على الشحنات</span>
                  <select style={inputCls} value={shippingCompanyId} onChange={e => setShippingCompanyId(e.target.value)}>
                    <option value="">بدون تغيير / حسب الموجود</option>
                    {companies.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}
                  </select>
                </div>
              )}

              <div
                onClick={() => fileRef.current?.click()}
                style={{ border:`2px dashed ${file ? '#86efac' : '#c7d2fe'}`, borderRadius:'12px', padding:'36px', textAlign:'center', cursor:'pointer', background: file ? '#f0fdf4' : '#fafbff', transition:'all 0.2s', marginBottom:'20px' }}
              >
                <Upload size={32} color={file ? '#15803d' : '#4338ca'} style={{ marginBottom:'10px' }} />
                {file
                  ? <><p style={{ fontWeight:700, color:'#15803d', margin:'0 0 4px' }}>{file.name}</p><p style={{ fontSize:'12px', color:'#64748b', margin:0 }}>اضغط لاختيار ملف آخر</p></>
                  : <><p style={{ fontWeight:700, color:'#1e293b', margin:'0 0 4px' }}>اضغط لرفع قالب السيستم</p><p style={{ fontSize:'12px', color:'#94a3b8', margin:0 }}>xlsx أو xls — حتى 10MB</p></>
                }
                <input ref={fileRef} type="file" accept=".xlsx,.xls" onChange={e => { if (e.target.files?.[0]) setFile(e.target.files[0]); }} style={{ display:'none' }} />
              </div>

              <div style={{ marginBottom:'16px', background:'#fff7ed', border:'1px solid #fed7aa', borderRadius:'10px', padding:'12px 14px', display:'flex', gap:'10px', color:'#9a3412', fontSize:'13px', lineHeight:1.7 }}>
                <AlertTriangle size={16} style={{ flexShrink:0, marginTop:'2px' }} />
                <div>
                  اقفل ملف الإكسيل بعد ما تخلص تعديل وقبل ما ترفعه هنا. ممكن ترفع قالب السيستم، أو شيت شركة الشحن بعد ما تنسخ عليه نفس هيدرز السيستم.
                </div>
              </div>

              {!templateOnlyFlow && (
                <>
              <div style={{ marginBottom:'14px' }}>
                <span style={lbl}>نوع الاستيراد</span>
                <select style={inputCls} value={importType} onChange={e => setImportType(e.target.value)}>
                  <option value="status_update">تحديث حالات الشحن</option>
                  <option value="financial_settlement">تقفيل مالي من شيت شركة الشحن</option>
                </select>
              </div>

              <div style={{ display:'grid', gridTemplateColumns:'1fr 1fr', gap:'12px', marginBottom:'14px' }}>
                <div>
                  <span style={lbl}>مزود الشحن</span>
                  {lockProvider ? (
                    <div style={{ ...inputCls, display:'flex', alignItems:'center', background:'#f8fafc', color:'#334155', fontWeight:700 }}>
                      {providers.find(p => p.key === providerKey)?.name || providerKey}
                    </div>
                  ) : (
                    <select
                      style={inputCls}
                      value={providerKey}
                      onChange={e => {
                        setProviderKey(e.target.value);
                        // Integrated providers may use their own tracking; generic imports usually use waybill.
                        if (e.target.value === 'bosta') setTrackingType('bosta_tracking');
                        else if (trackingType === 'bosta_tracking') setTrackingType('waybill');
                      }}
                    >
                      {providers.map(p => (
                        <option key={p.key} value={p.key}>{p.name}</option>
                      ))}
                    </select>
                  )}
                  <div style={{ fontSize:'11px', color:'#94a3b8', marginTop:'4px' }}>
                    {lockProvider
                      ? 'تم تحديد مزود الشحن تلقائياً من الباتش المفتوح.'
                      : 'اختار مزود الشحن لو موجود، أو "شركة شحن عامة" لأي شركة أخرى. كل الأعمدة يتم ربطها يدوياً من الشيت.'}
                  </div>
                </div>
                <div>
                  <span style={lbl}>اسم شركة الشحن (اختياري — للتسجيل فقط)</span>
                  <input style={inputCls} placeholder="أراميكس، فهد، بوسطة…" value={company} onChange={e => setCompany(e.target.value)} />
                </div>
              </div>

              <div style={{ display:'grid', gridTemplateColumns:'1fr 1fr', gap:'12px', marginBottom:'14px' }}>
                {importType !== 'financial_settlement' && (
                  <div>
                    <span style={lbl}>ربط رقم التتبع بـ</span>
                    <select style={inputCls} value={trackingType} onChange={e => setTrackingType(e.target.value)}>
                      <option value="bosta_tracking">رقم تتبع شركة الشحن</option>
                      <option value="waybill">رقم الباركود (Waybill)</option>
                    </select>
                  </div>
                )}
                <div style={{ gridColumn: importType === 'financial_settlement' ? '1 / -1' : undefined }}>
                  <span style={lbl}>ملاحظات (اختياري)</span>
                  <input style={inputCls} placeholder="وصف الدفعة أو سبب الاستيراد…" value={notes} onChange={e => setNotes(e.target.value)} />
                </div>
              </div>
                </>
              )}

              <div style={{ marginTop:'10px', background:'#eff6ff', borderRadius:'10px', padding:'14px 16px', display:'flex', gap:'10px' }}>
                <AlertCircle size={16} color="#1d4ed8" style={{ flexShrink:0, marginTop:'1px' }} />
                <div style={{ fontSize:'12px', color:'#1e40af' }}>
                  نزّل القالب المناسب أو انسخ نفس الهيدرز على شيت شركة الشحن. بعد الرفع راجع تأكيد الأعمدة، وبعدها السيستم هيعرض Preview قبل التنفيذ.
                </div>
              </div>
            </div>
          )}

          {/* ════ Step 1: Column mapping ════ */}
          {step === 1 && analysis && (
            <div>
              <div style={{ background:'#f8fafc', borderRadius:'10px', padding:'12px 16px', marginBottom:'20px', display:'flex', gap:'20px', flexWrap:'wrap' }}>
                <span style={{ fontSize:'13px', color:'#475569' }}>📂 <strong>{analysis.columns.length}</strong> عمود في الملف</span>
                <span style={{ fontSize:'13px', color:'#475569' }}>📋 <strong>{analysis.total_rows}</strong> صف</span>
                <span style={{ fontSize:'13px', color:'#4338ca' }}>✦ راجع إن هيدرز الملف متطابقة مع حقول السيستم قبل المعاينة</span>
              </div>

              <div style={{ display:'flex', flexDirection:'column', gap:'8px', marginBottom:'8px' }}>
                <div style={{ display:'grid', gridTemplateColumns:'1fr 20px 1fr', gap:'10px', alignItems:'center', padding:'0 4px' }}>
                  <span style={{ fontSize:'11px', fontWeight:700, color:'#94a3b8' }}>حقل النظام</span>
                  <span />
                  <span style={{ fontSize:'11px', fontWeight:700, color:'#94a3b8' }}>عمود الملف</span>
                </div>

                {Object.entries(fieldLabels).map(([field, info]) => {
                  const isRequired = info.required && !(importType === 'financial_settlement' && field === 'tracking_number');
                  const needsValue = isRequired && !mapping[field];

                  return (
                    <div key={field} style={{
                      display:'grid', gridTemplateColumns:'1fr 20px 1fr', gap:'10px', alignItems:'center',
                      padding:'10px 12px', borderRadius:'8px',
                      background: mapping[field] ? '#f0fdf4' : '#fafafa',
                      border: `1px solid ${mapping[field] ? '#86efac' : '#e2e8f0'}`,
                      transition:'all 0.2s',
                    }}>
                      <div>
                        <div style={{ fontSize:'13px', fontWeight:700, color:'#1e293b', display:'flex', alignItems:'center', gap:'5px' }}>
                          {info.label}
                          {isRequired && <span style={{ fontSize:'10px', color:'#dc2626', fontWeight:800 }}>مطلوب</span>}
                        </div>
                        <div style={{ fontSize:'11px', color:'#94a3b8', marginTop:'2px' }}>{info.desc}</div>
                      </div>
                      <Link2 size={14} color={mapping[field] ? '#4338ca' : '#cbd5e1'} />
                      <select
                        style={{ ...inputCls, borderColor: needsValue ? '#fca5a5' : '#e2e8f0' }}
                        value={mapping[field] || ''}
                        onChange={e => setMapping(m => {
                          const next = { ...m };
                          if (e.target.value) next[field] = e.target.value;
                          else delete next[field];
                          return next;
                        })}
                      >
                        <option value="">— لا تستخدم —</option>
                        {analysis.columns.map(col => (
                          <option key={col} value={col}>{col}</option>
                        ))}
                      </select>
                    </div>
                  );
                })}
              </div>

              {importType === 'status_update' && !mapping['tracking_number'] && (
                <div style={{ padding:'10px 14px', background:'#fff7ed', borderRadius:'8px', fontSize:'12px', color:'#c2410c', display:'flex', gap:'8px', marginTop:'8px' }}>
                  <AlertCircle size={14} style={{ flexShrink:0 }} /> يجب اختيار عمود <strong>رقم التتبع</strong> للمتابعة
                </div>
              )}
              {importType === 'awb_batch' && (!mapping['order_number'] || !mapping['awb']) && (
                <div style={{ padding:'10px 14px', background:'#fff7ed', borderRadius:'8px', fontSize:'12px', color:'#c2410c', display:'flex', gap:'8px', marginTop:'8px' }}>
                  <AlertCircle size={14} style={{ flexShrink:0 }} /> يجب اختيار عمود <strong>رقم الطلب</strong> وعمود <strong>رقم البوليصة AWB</strong>.
                </div>
              )}
              {importType === 'financial_settlement' && !(mapping['order_id'] || mapping['tracking_number']) && (
                <div style={{ padding:'10px 14px', background:'#fff7ed', borderRadius:'8px', fontSize:'12px', color:'#c2410c', display:'flex', gap:'8px', marginTop:'8px' }}>
                  <AlertCircle size={14} style={{ flexShrink:0 }} /> اختار <strong>Order Id</strong> أو <strong>رقم التتبع</strong> عشان نطابق صفوف التقفيل المالي.
                </div>
              )}

              <ColumnPreview columns={analysis.columns} mapping={mapping} sampleRows={analysis.sample_rows} />
            </div>
          )}

          {/* ════ Step 2: Status mapping ════ */}
          {step === 2 && analysis && (
            <div>
              <div style={{ background:'#eff6ff', borderRadius:'10px', padding:'12px 16px', marginBottom:'16px', fontSize:'12px', color:'#1e40af', lineHeight:1.7 }}>
                {providerKey === 'bosta'
                  ? <><strong>بوسطة:</strong> لو ربطت <em>كود الحالة</em> هنترجم تلقائياً (45=تسليم، 46=مرتجع، 47=NDR…). الـ mapping اليدوي هنا يستخدم فقط لو ربطت <em>اسم الحالة</em> بدل الكود.</>
                  : <><strong>شركة شحن عامة:</strong> اربط كل حالة من الشيت بحالة الأوردر في النظام. الأنواع المهمة:
                      <span style={{ marginRight:'8px' }}>
                        <span style={{ background:'#dcfce7', color:'#15803d', padding:'2px 8px', borderRadius:'4px', fontWeight:700, marginLeft:'4px' }}>تم التسليم</span>
                        <span style={{ background:'#fef9c3', color:'#92400e', padding:'2px 8px', borderRadius:'4px', fontWeight:700, marginLeft:'4px' }}>خرج للتسليم</span>
                        <span style={{ background:'#fee2e2', color:'#be123c', padding:'2px 8px', borderRadius:'4px', fontWeight:700 }}>مرتجع</span>
                      </span></>}
              </div>

              <div style={{ display:'flex', flexDirection:'column', gap:'6px' }}>
                {analysis.unique_states && analysis.unique_states.length > 0 && (
                  <div style={{ display:'flex', alignItems:'center', gap:'10px', padding:'0 12px 6px', marginBottom:'4px' }}>
                    <div style={{ width:8, height:8 }} />
                    <div style={{ flex:'0 0 auto', minWidth:'160px', fontSize:'11px', fontWeight:700, color:'#94a3b8', textAlign:'center' }}>
                      الحالة في شيت الشحن
                    </div>
                    <span style={{ color:'transparent', fontSize:'12px', userSelect:'none' }}>→</span>
                    <div style={{ flex:1, fontSize:'11px', fontWeight:700, color:'#94a3b8' }}>
                      الحالة المقابلة في السيستم
                    </div>
                    <span style={{ color:'transparent', fontSize:'12px', userSelect:'none' }}>←</span>
                    <div style={{ flex:'0 0 auto', minWidth:'130px', fontSize:'11px', fontWeight:700, color:'#94a3b8', textAlign:'center' }}>
                      حالة الأوردر المتوقعة
                    </div>
                  </div>
                )}
                {(analysis.unique_states || []).map(state => {
                  const mapped = statusMap[state] || 'skip';
                  const isActive = mapped !== 'skip';
                  const dotColor = {
                    delivered: '#16a34a', out_for_delivery: '#d97706',
                    returned: '#be123c', cancelled_before_shipping: '#64748b',
                    on_hold: '#7c3aed', shipped: '#0369a1', skip: '#cbd5e1',
                  }[mapped] || '#cbd5e1';

                  const getOrderEffect = (m) => {
                    if (m === 'skip' || m === 'exception') return 'لا تتغير';
                    if (m === 'delivered') return 'تم التسليم';
                    if (m === 'returned' || m === 'failed_shipping') return 'مرتجع / فشل شحن';
                    if (m === 'exchanged') return 'تم الاستبدال';
                    if (m === 'out_for_delivery') return 'خرج للتسليم';
                    if (m === 'shipped') return 'تم الشحن';
                    if (m === 'on_hold') return 'قيد الانتظار';
                    if (m === 'cancelled_before_shipping') return 'ملغي';
                    if (m === 'shipment_created') return 'تم الإنشاء';
                    if (m === 'return_completed') return 'تم الاسترجاع';
                    return '—';
                  };

                  return (
                    <div key={state} style={{
                      display:'flex', alignItems:'center', gap:'10px',
                      padding:'9px 12px', borderRadius:'8px',
                      background: isActive ? '#f0fdf4' : '#fafafa',
                      border:`1px solid ${isActive ? '#86efac' : '#e2e8f0'}`,
                      transition:'all 0.2s',
                    }}>
                      <div style={{ width:8, height:8, borderRadius:'50%', background:dotColor, flexShrink:0 }} />
                      <div style={{ flex:'0 0 auto', minWidth:'160px', fontSize:'13px', fontWeight:600, color:'#1e293b', background:'#f1f5f9', padding:'4px 12px', borderRadius:'6px', textAlign:'center' }}>
                        {state}
                      </div>
                      <span style={{ color:'#94a3b8', fontSize:'12px' }}>→</span>
                      <select
                        style={{ flex:1, padding:'6px 10px', borderRadius:'7px', border:'1px solid #e2e8f0', fontSize:'13px', background:'#fff', outline:'none', color: isActive ? '#1e293b' : '#94a3b8' }}
                        value={mapped}
                        onChange={e => setStatusMap(m => ({ ...m, [state]: e.target.value }))}
                      >
                        {Object.entries(STATUS_LABELS).map(([val, label]) => (
                          <option key={val} value={val}>{label}</option>
                        ))}
                      </select>
                      <span style={{ color:'#94a3b8', fontSize:'12px' }}>←</span>
                      <div style={{ flex: '0 0 auto', minWidth: '130px', fontSize:'11px', fontWeight:800, color: isActive ? '#047857' : '#94a3b8', background: isActive ? '#d1fae5' : '#f1f5f9', padding:'6px 10px', borderRadius:'6px', textAlign:'center', border: `1px dashed ${isActive ? '#a7f3d0' : '#e2e8f0'}` }}>
                        {getOrderEffect(mapped)}
                      </div>
                    </div>
                  );
                })}
              </div>
            </div>
          )}

          {/* ════ Step 3: Preview ════ */}
          {step === 3 && preview && (
            <div>
              <h4 style={{ margin:'0 0 12px', fontSize:'14px', fontWeight:700, color:'#1e293b' }}>معاينة التغييرات قبل التنفيذ</h4>

              <div style={{ display:'grid', gridTemplateColumns:'repeat(auto-fit,minmax(100px,1fr))', gap:'8px', marginBottom:'14px' }}>
                {[
                  { l:'إجمالي',     v:preview.summary.total,      bg:'#eff6ff', c:'#1d4ed8' },
                  { l:'آمن',        v:preview.summary.safe,       bg:'#f0fdf4', c:'#15803d' },
                  { l:'بتحذير',     v:preview.summary.warning,    bg:'#fef3c7', c:'#b45309' },
                  { l:'تخطي',       v:preview.summary.skipped,    bg:'#f1f5f9', c:'#475569' },
                  { l:'فشل',        v:preview.summary.failed,     bg:'#fff1f2', c:'#be123c' },
                  { l:'مكرر بالشيت', v:preview.summary.duplicates, bg:'#fdf2f8', c:'#a21caf' },
                ].map(s => (
                  <div key={s.l} style={{ background:s.bg, color:s.c, borderRadius:'8px', padding:'8px', textAlign:'center' }}>
                    <div style={{ fontSize:'18px', fontWeight:800 }}>{s.v}</div>
                    <div style={{ fontSize:'10px', color:'#64748b' }}>{s.l}</div>
                  </div>
                ))}
              </div>

              <div style={{ background:'#f8fafc', border:'1px solid #e2e8f0', borderRadius:'10px', padding:'10px 14px', fontSize:'12px', color:'#475569', display:'flex', gap:'10px', alignItems:'center', marginBottom:'12px' }}>
                <ShieldCheck size={14} color="#4338ca" />
                <span>مزود: <strong>{preview.summary.provider?.name || providerKey}</strong></span>
                {file && <span>• ملف: {file.name}</span>}
              </div>

              {preview.has_warnings && (
                <div style={{ background:'#fef3c7', color:'#92400e', borderRadius:'10px', padding:'10px 14px', fontSize:'12px', display:'flex', gap:'10px', alignItems:'flex-start', marginBottom:'12px' }}>
                  <AlertTriangle size={14} color="#b45309" />
                  <div>
                    يوجد صفوف بتحذيرات. لتنفيذها (تحويل من حالة نهائية للوراء، حدث أقدم من المسجل، إلخ) فعِّل <strong>"تنفيذ التحذيرات (force)"</strong> بالأسفل.
                  </div>
                </div>
              )}
              {preview.has_blocking && (
                <div style={{ background:'#fee2e2', color:'#be123c', borderRadius:'10px', padding:'10px 14px', fontSize:'12px', display:'flex', gap:'10px', alignItems:'flex-start', marginBottom:'12px' }}>
                  <AlertCircle size={14} color="#be123c" />
                  <div>هناك صفوف بفشل (شحنات غير موجودة، تكرار، تتبع غامض). راجعها قبل الاستمرار.</div>
                </div>
              )}

              <RowPreviewTable rows={preview.rows} importType={importType} />

              {importType === 'status_update' && (
                <div style={{ marginTop:'14px', padding:'10px 14px', background:'#fff7ed', borderRadius:'8px', display:'flex', alignItems:'center', gap:'10px' }}>
                  <input
                    type="checkbox"
                    id="force-unsafe"
                    checked={forceUnsafe}
                    onChange={e => setForceUnsafe(e.target.checked)}
                    style={{ width:'16px', height:'16px', cursor:'pointer' }}
                  />
                  <label htmlFor="force-unsafe" style={{ fontSize:'13px', color:'#9a3412', cursor:'pointer' }}>
                    <strong>تنفيذ التحذيرات (force)</strong> — اقبل التراجع للحالات النهائية وتطبيق أحداث قديمة. استخدم بحذر.
                  </label>
                </div>
              )}
            </div>
          )}

        </div>

        {/* Footer */}
        <div className="modal-footer" style={modalFtr}>
          <button style={btnSec} onClick={step === 0 ? onClose : back} disabled={importing || previewing}>
            {step === 0 ? 'إلغاء' : <><ChevronRight size={15}/>السابق</>}
          </button>

          {step < 3 && (
            <button
              style={{ ...btnPri, opacity: canNext() ? 1 : 0.5 }}
              onClick={step === 0 ? handleAnalyze : next}
              disabled={!canNext() || analyzing || previewing}
            >
              {analyzing
                ? 'جاري تحليل الملف…'
                : previewing
                  ? 'جاري المعاينة…'
                  : step === 0
                    ? <><Upload size={15}/> تحليل القالب وعرض المعاينة</>
                    : step === 2 || (step === 1 && (importType === 'awb_batch' || importType === 'financial_settlement' || !hasMappedState))
                      ? <><Eye size={15}/> معاينة</>
                      : <><ChevronLeft size={15}/> التالي</>
              }
            </button>
          )}

          {step === 3 && (
            <button style={{ ...btnPri, minWidth:'180px', justifyContent:'center' }} onClick={handleImport} disabled={importing}>
              {importing ? 'جاري الاستيراد…' : forceUnsafe ? '⚠ تنفيذ مع force' : '✓ تنفيذ الاستيراد'}
            </button>
          )}
        </div>
      </div>
    </div>
  );
}

// ─── Import History ───────────────────────────────────────────────────────────
export function ShippingImportHistory({ open, onClose }) {
  const toast = useToast();
  const [imports,   setImports]   = useState([]);
  const [loading,   setLoading]   = useState(false);
  const [reverting, setReverting] = useState(null);
  const [page,      setPage]      = useState(1);
  const [meta,      setMeta]      = useState(null);

  // Expanded detailed logs state
  const [expandedId, setExpandedId] = useState(null);
  const [rowLogs, setRowLogs] = useState([]);
  const [logsLoading, setLogsLoading] = useState(false);
  const [logsPage, setLogsPage] = useState(1);
  const [logsMeta, setLogsMeta] = useState(null);

  const load = async (p = 1) => {
    setLoading(true);
    try {
      const res = await api.get(`/shipping-imports?page=${p}`);
      setImports(res.data.data);
      setMeta(res.data.meta);
      setPage(p);
    } catch (_e) {
      toast.error('فشل تحميل السجلات');
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => { if (open) load(); }, [open]);

  const loadLogs = async (impId, p = 1) => {
    setLogsLoading(true);
    try {
      const res = await api.get(`/shipping-imports/${impId}/logs?page=${p}`);
      setRowLogs(res.data.data);
      setLogsMeta(res.data.meta);
      setLogsPage(p);
    } catch (_e) {
      toast.error('فشل تحميل تفاصيل السجل');
    } finally {
      setLogsLoading(false);
    }
  };

  const handleToggleExpand = (impId) => {
    if (expandedId === impId) {
      setExpandedId(null);
      setRowLogs([]);
      setLogsMeta(null);
    } else {
      setExpandedId(impId);
      setRowLogs([]);
      setLogsMeta(null);
      loadLogs(impId, 1);
    }
  };

  const handleRevert = async (imp) => {
    if (!window.confirm(`هل أنت متأكد من التراجع عن استيراد "${imp.original_filename}"؟\nسيتم استعادة حالات ${imp.success_rows} شحنة.`)) return;
    setReverting(imp.id);
    try {
      await api.post(`/shipping-imports/${imp.id}/revert`);
      toast.success('تم التراجع بنجاح');
      load(page);
    } catch (err) {
      toast.error(err.response?.data?.message || 'فشل التراجع');
    } finally {
      setReverting(null);
    }
  };

  if (!open) return null;

  const sc = {
    completed:  { bg:'#f0fdf4', col:'#15803d', label:'مكتمل' },
    reverted:   { bg:'#fff7ed', col:'#c2410c', label:'تم التراجع' },
    failed:     { bg:'#fff1f2', col:'#be123c', label:'فشل' },
    processing: { bg:'#eff6ff', col:'#1d4ed8', label:'جاري…' },
    pending:    { bg:'#f8fafc', col:'#475569', label:'انتظار' },
  };

  return (
    <div style={overlay}>
      <div style={{ ...modal, width:'min(820px,100%)' }}>
        <div style={modalHdr}>
          <div style={{ display:'flex', alignItems:'center', gap:'10px' }}>
            <History size={18} color="#4338ca" />
            <span style={{ fontWeight:800, fontSize:'15px' }}>سجل الاستيرادات</span>
          </div>
          <button onClick={onClose} style={{ background:'none', border:'none', cursor:'pointer', color:'#94a3b8', padding:'4px' }}><X size={18}/></button>
        </div>

        <div style={modalBdy}>
          {loading && <p style={{ textAlign:'center', color:'#94a3b8', padding:'40px 0' }}>جاري التحميل…</p>}
          {!loading && imports.length === 0 && (
            <p style={{ textAlign:'center', color:'#94a3b8', padding:'40px 0' }}>لا توجد استيرادات سابقة</p>
          )}
          {!loading && imports.map(imp => {
            const s = sc[imp.status] || sc.pending;
            return (
              <div key={imp.id} style={{ border:'1px solid #e2e8f0', borderRadius:'12px', padding:'14px 16px', marginBottom:'10px' }}>
                <div style={{ display:'flex', justifyContent:'space-between', alignItems:'flex-start', gap:'12px' }}>
                  <div style={{ flex:1 }}>
                    <div style={{ display:'flex', alignItems:'center', gap:'8px', marginBottom:'5px', flexWrap:'wrap' }}>
                      <span style={{ fontWeight:700, fontSize:'13px', color:'#1e293b' }}>{imp.original_filename}</span>
                      <span style={{ fontSize:'10px', fontWeight:700, padding:'2px 8px', borderRadius:'20px', background:s.bg, color:s.col }}>{s.label}</span>
                      {imp.provider_key && (
                        <span style={{ fontSize:'10px', fontWeight:700, padding:'2px 8px', borderRadius:'20px', background:'#eef2ff', color:'#4338ca' }}>
                          {imp.provider_key}
                        </span>
                      )}
                      {imp.force_unsafe && (
                        <span style={{ fontSize:'10px', fontWeight:700, padding:'2px 8px', borderRadius:'20px', background:'#fef3c7', color:'#b45309' }} title="تم التنفيذ مع force">
                          ⚠ force
                        </span>
                      )}
                    </div>
                    <div style={{ fontSize:'12px', color:'#64748b', display:'flex', gap:'14px', flexWrap:'wrap' }}>
                      {imp.shipping_company && <span>🚚 {imp.shipping_company}</span>}
                      <span>📋 {imp.total_rows} صف</span>
                      <span style={{ color:'#15803d' }}>✓ {imp.success_rows} تحديث</span>
                      {imp.warning_rows > 0 && <span style={{ color:'#b45309' }}>⚠ {imp.warning_rows} تحذير</span>}
                      <span style={{ color:'#475569' }}>⏭ {imp.skipped_rows} تخطي</span>
                      {imp.failed_rows > 0 && <span style={{ color:'#be123c' }}>✗ {imp.failed_rows} فشل</span>}
                      <span>👤 {imp.created_by}</span>
                      <span>{new Date(imp.created_at).toLocaleDateString('ar-EG', { day:'2-digit', month:'2-digit', year:'numeric' })}</span>
                    </div>
                    {imp.reverted_at && (
                      <div style={{ fontSize:'11px', color:'#c2410c', marginTop:'4px' }}>
                        تم التراجع بواسطة {imp.reverted_by}
                      </div>
                    )}
                  </div>
                  <div style={{ display:'flex', gap:'6px' }}>
                    <button
                      style={{ ...btnSec, fontSize:'12px', padding:'6px 12px', whiteSpace:'nowrap' }}
                      onClick={() => handleToggleExpand(imp.id)}
                    >
                      <Eye size={13}/>
                      {expandedId === imp.id ? 'إخفاء التفاصيل' : 'تفاصيل السجل'}
                    </button>
                    {imp.can_revert && (
                      <button
                        style={{ ...btnDang, fontSize:'12px', padding:'6px 12px', whiteSpace:'nowrap' }}
                        onClick={() => handleRevert(imp)}
                        disabled={!!reverting}
                      >
                        <RotateCcw size={13}/>
                        {reverting === imp.id ? 'جاري التراجع…' : 'تراجع'}
                      </button>
                    )}
                  </div>
                </div>

                {/* Expanded Row logs table */}
                {expandedId === imp.id && (
                  <div style={{ marginTop: '14px', borderTop: '1px solid #e2e8f0', paddingTop: '14px' }}>
                    <h4 style={{ fontSize: '13px', fontWeight: 800, color: '#1e293b', marginBottom: '10px' }}>الأوردرات والتعديلات الحاصلة بالملف:</h4>
                    {logsLoading && <p style={{ textAlign: 'center', color: '#94a3b8', fontSize: '12px' }}>جاري تحميل التفاصيل...</p>}
                    {!logsLoading && rowLogs.length === 0 && (
                      <p style={{ textAlign: 'center', color: '#94a3b8', fontSize: '12px' }}>لا توجد تفاصيل أو تعديلات مسجلة لهذا الملف.</p>
                    )}
                    {!logsLoading && rowLogs.length > 0 && (
                      <>
                        <div style={{ overflowX: 'auto', border: '1px solid #e2e8f0', borderRadius: '8px' }}>
                          <table style={{ width: '100%', borderCollapse: 'collapse', fontSize: '12px', textAlign: 'right' }}>
                            <thead>
                              <tr style={{ background: '#f8fafc', borderBottom: '1px solid #e2e8f0' }}>
                                <th style={{ padding: '8px 10px', fontWeight: 700, color: '#475569' }}>الصف</th>
                                <th style={{ padding: '8px 10px', fontWeight: 700, color: '#475569' }}>رقم التتبع</th>
                                <th style={{ padding: '8px 10px', fontWeight: 700, color: '#475569' }}>رقم الأوردر</th>
                                <th style={{ padding: '8px 10px', fontWeight: 700, color: '#475569' }}>التعديل</th>
                                <th style={{ padding: '8px 10px', fontWeight: 700, color: '#475569' }}>النتيجة</th>
                                <th style={{ padding: '8px 10px', fontWeight: 700, color: '#475569' }}>ملاحظات / تحذيرات</th>
                              </tr>
                            </thead>
                            <tbody>
                              {rowLogs.map((log) => {
                                const isFin = imp.import_type === 'financial_settlement';
                                
                                let transitionText = '—';
                                if (!isFin) {
                                  const oldSt = log.old_data?.order_status;
                                  const newSt = log.new_data?.order?.current_status;
                                  if (oldSt || newSt) {
                                    transitionText = `حالة الطلب: ${STATUS_LABELS[oldSt] || oldSt || 'بدون'} ← ${STATUS_LABELS[newSt] || newSt || 'بدون'}`;
                                  }
                                } else {
                                  const netVal = log.new_data?.financial_record?.net_value ?? log.new_data?.shipment?.bosta_net_value;
                                  const fees = log.new_data?.financial_record?.total_fees ?? log.new_data?.shipment?.bosta_total_fees;
                                  if (netVal !== undefined || fees !== undefined) {
                                    transitionText = `صافي: ${netVal ?? 0} ج.م | الرسوم: ${fees ?? 0} ج.م`;
                                  }
                                }

                                const badge = {
                                  success: { bg: '#dcfce7', col: '#15803d', label: 'نجاح' },
                                  warning: { bg: '#fef3c7', col: '#b45309', label: 'تحذير' },
                                  skipped: { bg: '#f1f5f9', col: '#475569', label: 'تخطي' },
                                  failed:  { bg: '#fee2e2', col: '#be123c', label: 'فشل' },
                                }[log.result] || { bg: '#f1f5f9', col: '#475569', label: log.result };

                                return (
                                  <tr key={log.id} style={{ borderBottom: '1px solid #f1f5f9' }}>
                                    <td style={{ padding: '8px 10px', color: '#64748b' }}>{log.row_number}</td>
                                    <td style={{ padding: '8px 10px', fontFamily: 'monospace', fontWeight: 600 }}>{log.tracking_number}</td>
                                    <td style={{ padding: '8px 10px', fontWeight: 600, color: '#4338ca' }}>
                                      {log.order?.order_number || '—'}
                                    </td>
                                    <td style={{ padding: '8px 10px', color: '#1e293b' }}>{transitionText}</td>
                                    <td style={{ padding: '8px 10px' }}>
                                      <span style={{ background: badge.bg, color: badge.col, padding: '2px 6px', borderRadius: '4px', fontWeight: 700, fontSize: '11px' }}>
                                        {badge.label}
                                      </span>
                                    </td>
                                    <td style={{ padding: '8px 10px', color: '#be123c', maxWidth: '200px', whiteSpace: 'normal', wordBreak: 'break-word' }}>
                                      {log.failure_reason}
                                      {log.warnings && log.warnings.length > 0 && (
                                        <div style={{ color: '#b45309' }}>{log.warnings.join(' | ')}</div>
                                      )}
                                    </td>
                                  </tr>
                                );
                              })}
                            </tbody>
                          </table>
                        </div>
                        {logsMeta && logsMeta.last_page > 1 && (
                          <div style={{ display: 'flex', justifyContent: 'center', gap: '4px', marginTop: '10px' }}>
                            {Array.from({ length: logsMeta.last_page }, (_, idx) => (
                              <button
                                key={idx}
                                style={{
                                  padding: '4px 10px',
                                  borderRadius: '4px',
                                  border: 'none',
                                  fontSize: '11px',
                                  fontWeight: 700,
                                  cursor: 'pointer',
                                  background: logsPage === idx + 1 ? '#4338ca' : '#f1f5f9',
                                  color: logsPage === idx + 1 ? '#fff' : '#475569',
                                }}
                                onClick={() => loadLogs(imp.id, idx + 1)}
                              >
                                {idx + 1}
                              </button>
                            ))}
                          </div>
                        )}
                      </>
                    )}
                  </div>
                )}
              </div>
            );
          })}

          {meta && meta.last_page > 1 && (
            <div style={{ display:'flex', justifyContent:'center', gap:'6px', marginTop:'14px' }}>
              {Array.from({ length: meta.last_page }, (_, i) => (
                <button
                  key={i}
                  style={{ ...btn, padding:'5px 12px', background: page === i+1 ? '#4338ca' : '#f1f5f9', color: page === i+1 ? '#fff' : '#374151' }}
                  onClick={() => load(i+1)}
                >
                  {i+1}
                </button>
              ))}
            </div>
          )}
        </div>

        <div style={{ ...modalFtr, justifyContent:'flex-end' }}>
          <button style={btnSec} onClick={onClose}>إغلاق</button>
        </div>
      </div>
    </div>
  );
}
