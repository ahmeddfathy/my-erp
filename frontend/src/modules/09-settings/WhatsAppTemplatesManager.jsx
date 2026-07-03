import React, { useState, useEffect } from 'react';
import { MessageCircle, Plus, Edit, Trash2, Tag, Eye, Loader } from 'lucide-react';
import api from '../../config/api';
import PageNavbar from '../../components/PageNavbar';
import SidePanel from '../../components/SidePanel';
import { useConfirm } from '../../components/ConfirmDialog';
import { useToast } from '../../components/ToastNotification';

const AVAILABLE_VARS = [
  { key: 'customer_name', label: 'اسم العميل' },
  { key: 'order_number', label: 'رقم الطلب' },
  { key: 'total_amount', label: 'المبلغ الإجمالي' },
  { key: 'remaining_amount', label: 'المبلغ المتبقي' },
  { key: 'deposit_amount', label: 'الدفعة المقدمة' },
  { key: 'shipping_cost', label: 'سعر الشحن' },
  { key: 'products_summary', label: 'ملخص المنتجات' },
  { key: 'governorate', label: 'المحافظة' },
  { key: 'customer_address', label: 'العنوان' },
  { key: 'store_name', label: 'اسم المتجر' },
  { key: 'discount_amount', label: 'الخصم' },
  { key: 'order_details', label: 'بيانات الطلب التلقائية' },
];

const AUTO_FIELDS = [
  { key: 'customer_name', label: 'الاسم' },
  { key: 'order_number', label: 'رقم الطلب' },
  { key: 'governorate', label: 'المحافظة' },
  { key: 'customer_address', label: 'العنوان' },
  { key: 'store_name', label: 'اسم المتجر' },
  { key: 'products_summary', label: 'المنتجات' },
  { key: 'deposit_amount', label: 'الدفعة المقدمة' },
  { key: 'discount_amount', label: 'الخصم' },
  { key: 'shipping_cost', label: 'سعر الشحن' },
  { key: 'total_amount', label: 'المبلغ الإجمالي' },
  { key: 'remaining_amount', label: 'المبلغ المتبقي' },
];

const DEFAULT_AUTO_FIELDS = [
  'customer_name',
  'order_number',
  'governorate',
  'customer_address',
  'store_name',
  'products_summary',
  'deposit_amount',
  'discount_amount',
  'shipping_cost',
  'total_amount',
  'remaining_amount',
];

const WhatsAppTemplatesManager = () => {
  const confirm = useConfirm();
  const toast = useToast();
  const [categories, setCategories] = useState([]);
  const [templates, setTemplates] = useState([]);
  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState('');

  // Category modal
  const [showCatModal, setShowCatModal] = useState(false);
  const [catForm, setCatForm] = useState({ name: '' });

  // Template modal
  const [showTplModal, setShowTplModal] = useState(false);
  const [editTpl, setEditTpl] = useState(null);
  const [tplForm, setTplForm] = useState({ category_id: '', name: '', body: '', message_type: 'manual', auto_fields: DEFAULT_AUTO_FIELDS });

  const [preview, setPreview] = useState(null);
  const [search, setSearch] = useState('');

  const fetchAll = async () => {
    setLoading(true);
    try {
      const [cRes, tRes] = await Promise.allSettled([
        api.get('/messaging/whatsapp-categories'),
        api.get('/messaging/whatsapp-templates'),
      ]);
      if (cRes.status === 'fulfilled') setCategories(cRes.value.data ?? []);
      if (tRes.status === 'fulfilled') setTemplates(tRes.value.data ?? []);
    } finally { setLoading(false); }
  };

  useEffect(() => { fetchAll(); }, []);

  // Category CRUD
  const handleCatSubmit = async (e) => {
    e.preventDefault(); setSaving(true); setError('');
    try {
      await api.post('/messaging/whatsapp-categories', catForm);
      setShowCatModal(false); setCatForm({ name: '' }); fetchAll();
    } catch (err) { setError(err.response?.data?.message || 'فشل'); }
    finally { setSaving(false); }
  };
  const handleCatDelete = async (id) => {
    const ok = await confirm({ title: 'حذف التصنيف', message: 'حذف التصنيف وكل الرسائل التابعة؟', type: 'danger' });
    if (!ok) return;
    try { await api.delete(`/messaging/whatsapp-categories/${id}`); fetchAll(); }
    catch (err) { toast.error(err.response?.data?.message || 'فشل حذف التصنيف'); }
  };

  // Template CRUD
  const openTplCreate = (catId = '') => {
    setEditTpl(null);
    setTplForm({ category_id: catId || (categories[0]?.id || ''), name: '', body: '', message_type: 'manual', auto_fields: DEFAULT_AUTO_FIELDS });
    setError(''); setShowTplModal(true);
  };
  const openTplEdit = (tpl) => {
    setEditTpl(tpl);
    setTplForm({
      category_id: tpl.category_id,
      name: tpl.name,
      body: tpl.body,
      message_type: tpl.message_type || 'manual',
      auto_fields: tpl.auto_fields?.length ? tpl.auto_fields : DEFAULT_AUTO_FIELDS,
    });
    setError(''); setShowTplModal(true);
  };
  const handleTplSubmit = async (e) => {
    e.preventDefault(); setSaving(true); setError('');
    try {
      // Extract variables from body
      const vars = [...tplForm.body.matchAll(/\{\{(\w+)\}\}/g)].map(m => m[1]);
      const payload = {
        ...tplForm,
        variables: vars,
        auto_fields: tplForm.message_type === 'auto' ? tplForm.auto_fields : null,
      };
      if (editTpl) {
        await api.put(`/messaging/whatsapp-templates/${editTpl.id}`, payload);
      } else {
        await api.post('/messaging/whatsapp-templates', payload);
      }
      setShowTplModal(false); fetchAll();
    } catch (err) { setError(err.response?.data?.message || 'فشل'); }
    finally { setSaving(false); }
  };
  const handleTplDelete = async (id) => {
    const ok = await confirm({ title: 'حذف الرسالة', message: 'حذف هذه الرسالة؟', type: 'danger' });
    if (!ok) return;
    try { await api.delete(`/messaging/whatsapp-templates/${id}`); toast.success('تم حذف الرسالة'); fetchAll(); }
    catch (err) { toast.error(err.response?.data?.message || 'فشل حذف الرسالة'); }
  };

  const insertVar = (key) => {
    setTplForm(f => ({ ...f, body: f.body + `{{${key}}}` }));
  };

  const toggleAutoField = (key) => {
    setTplForm(f => {
      const current = f.auto_fields || [];
      return {
        ...f,
        auto_fields: current.includes(key)
          ? current.filter(item => item !== key)
          : [...current, key],
      };
    });
  };

  // Preview render
  const previewMessage = (tpl) => {
    const sampleData = {
      customer_name: 'أحمد محمد',
      order_number: 'ORD-ABC123',
      total_amount: '1,500',
      remaining_amount: '1,200',
      deposit_amount: '300',
      shipping_cost: '50',
      discount_amount: '100',
      products_summary: 'حذاء جلد طبيعي (K204) × 1',
      governorate: 'القاهرة',
      customer_address: 'شارع التحرير، وسط البلد',
      store_name: 'متجر متفصلة',
    };
    const details = (tpl.auto_fields?.length ? tpl.auto_fields : DEFAULT_AUTO_FIELDS)
      .map(key => {
        const meta = AUTO_FIELDS.find(field => field.key === key);
        const value = sampleData[key];
        return meta && value && value !== '0' ? `${meta.label}: ${value}` : null;
      })
      .filter(Boolean)
      .join('\n');
    let msg = tpl.body;
    Object.entries(sampleData).forEach(([k, v]) => { msg = msg.replaceAll(`{{${k}}}`, v); });
    if ((tpl.message_type || 'manual') === 'auto') {
      msg = msg.includes('{{order_details}}') ? msg.replaceAll('{{order_details}}', details) : `${msg}\n${details}`;
    } else {
      msg = msg.replaceAll('{{order_details}}', details);
    }
    setPreview(msg);
  };

  return (
    <div>
      <style>{`
        .wa-no-hover-btn.btn,
        .wa-no-hover-btn.btn-magic,
        .wa-no-hover-btn.btn-primary,
        .wa-no-hover-btn.btn-secondary {
          transition: none !important;
        }
        .wa-no-hover-btn.btn:hover:not(:disabled),
        .wa-no-hover-btn.btn-magic:hover:not(:disabled),
        .wa-no-hover-btn.btn-primary:hover:not(:disabled) {
          opacity: 1 !important;
          transform: none !important;
          filter: none !important;
        }
        .wa-no-hover-btn.btn-secondary:hover:not(:disabled) {
          opacity: 1 !important;
          transform: none !important;
          background: var(--primary-bg) !important;
          border-color: var(--primary-border) !important;
          color: var(--primary-dark) !important;
        }
        .wa-no-hover-btn.btn.btn-secondary:hover:not(:disabled) {
          background: var(--primary-bg) !important;
          border: 2px solid var(--primary-border) !important;
          color: var(--primary-dark) !important;
        }
      `}</style>
      <PageNavbar
        title="رسائل WhatsApp"
        subtitle="إدارة التمبليتات والرسائل الجاهزة"
        breadcrumbs={['الإعدادات', 'رسائل WhatsApp']}
        actions={
          <div style={{ display: 'flex', gap: '8px' }}>
            <button type="button" className="wa-no-hover-btn btn btn-secondary" onClick={() => { setError(''); setShowCatModal(true); }} style={{ display: 'flex', alignItems: 'center', gap: '6px' }}><Tag size={14} /> تصنيف جديد</button>
            <button type="button" className="wa-no-hover-btn btn" onClick={() => openTplCreate()} style={{ display: 'flex', alignItems: 'center', gap: '6px' }}><Plus size={16} /> رسالة جديدة</button>
          </div>
        }
      />

      {/* Search + Category Filter */}
      <div style={{ marginBottom: '20px', display: 'flex', gap: '10px', flexWrap: 'wrap', alignItems: 'center' }}>
        <input
          type="text"
          placeholder="🔍 ابحث في الرسائل بالاسم أو المحتوى..."
          value={search}
          onChange={e => setSearch(e.target.value)}
          className="input-field"
          style={{ margin: 0, width: '320px', borderRadius: '14px' }}
        />
        <div style={{ display: 'flex', gap: '6px', flexWrap: 'wrap' }}>
          <button
            onClick={() => setSearch('')}
            style={{
              padding: '8px 14px',
              borderRadius: '10px',
              border: '2px solid',
              borderColor: !search.trim() ? '#0ea5e9' : '#e2e8f0',
              backgroundColor: !search.trim() ? 'rgba(14,165,233,0.08)' : '#fff',
              color: !search.trim() ? '#0ea5e9' : '#475569',
              fontSize: '12px',
              fontWeight: 800,
              cursor: 'pointer',
              fontFamily: 'inherit',
            }}
          >
            الكل
          </button>
          {categories.filter(c => c.is_active !== false).map(cat => {
            const isActive = search.trim().toLowerCase() === `cat:${cat.name.toLowerCase()}`;
            return (
              <button
                key={cat.id}
                onClick={() => setSearch(isActive ? '' : `cat:${cat.name}`)}
                style={{
                  padding: '8px 14px',
                  borderRadius: '10px',
                  border: '2px solid',
                  borderColor: isActive ? '#25D366' : '#e2e8f0',
                  backgroundColor: isActive ? 'rgba(37,211,102,0.08)' : '#fff',
                  color: isActive ? '#25D366' : '#475569',
                  fontSize: '12px',
                  fontWeight: 800,
                  cursor: 'pointer',
                  fontFamily: 'inherit',
                }}
              >
                {cat.name}
              </button>
            );
          })}
        </div>
      </div>

      {loading ? (
        [...Array(3)].map((_, i) => <div key={i} className="skeleton" style={{ height: '100px', marginBottom: '12px' }} />)
      ) : categories.length === 0 ? (
        <div className="card" style={{ textAlign: 'center', padding: '60px', color: 'var(--text-muted)' }}>
          <MessageCircle size={48} style={{ marginBottom: '16px', opacity: 0.3 }} />
          <h3>لا توجد تصنيفات بعد</h3>
          <p>ابدأ بإنشاء تصنيف ثم أضف الرسائل</p>
        </div>
      ) : (
        <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
          {(() => {
              const q = search.trim().toLowerCase();
              let filteredTemplates;

              if (q.startsWith('cat:')) {
                const catName = q.slice(4).trim();
                const matchedCat = categories.find(c => c.name.toLowerCase() === catName);
                filteredTemplates = matchedCat
                  ? templates.filter(t => t.category_id === matchedCat.id)
                  : [];
              } else if (q) {
                filteredTemplates = templates.filter(t => t.name?.toLowerCase().includes(q) || t.body?.toLowerCase().includes(q));
              } else {
                filteredTemplates = templates;
              }

            const orphans = filteredTemplates.filter(t => !categories.some(c => c.id === t.category_id));
            const hasResults = filteredTemplates.length > 0;

            if (!hasResults && q) {
              return (
                <div className="card" style={{ textAlign: 'center', padding: '40px', color: 'var(--text-muted)' }}>
                  <p style={{ fontWeight: 700 }}>لا توجد نتائج لـ "{search}"</p>
                </div>
              );
            }

            return (
              <>
                {/* Uncategorized templates */}
                {orphans.length > 0 && (
                  <div className="card" style={{overflow:'visible'}}>
                    <div style={{display:'flex',alignItems:'center',gap:'10px',marginBottom:'16px'}}>
                      <div style={{width:'36px',height:'36px',borderRadius:'10px',backgroundColor:'#64748b',display:'flex',alignItems:'center',justifyContent:'center'}}><MessageCircle size={18} style={{color:'#fff'}}/></div>
                      <div><h3 style={{margin:0,fontWeight:800,fontSize:'16px'}}>غير مصنّف</h3><span style={{fontSize:'12px',color:'var(--text-muted)'}}>{orphans.length} رسالة</span></div>
                    </div>
                <div style={{display:'grid',gridTemplateColumns:'repeat(auto-fill,minmax(340px,1fr))',gap:'12px'}}>
                  {orphans.map(tpl => (
                    <div key={tpl.id} style={{padding:'16px',borderRadius:'10px',backgroundColor:'var(--bg)',border:'1px solid var(--border)'}}>
                      <div style={{display:'flex',justifyContent:'space-between',alignItems:'flex-start',marginBottom:'10px'}}>
                        <h4 style={{margin:0,fontWeight:700,fontSize:'14px'}}>{tpl.name}</h4>
                        <div style={{display:'flex',gap:'4px'}}>
                          <button onClick={()=>previewMessage(tpl)} style={{background:'none',border:'none',cursor:'pointer',color:'#64748b',padding:'2px'}}><Eye size={14}/></button>
                          <button onClick={()=>openTplEdit(tpl)} style={{background:'none',border:'none',cursor:'pointer',color:'#4338ca',padding:'2px'}}><Edit size={14}/></button>
                          <button onClick={()=>handleTplDelete(tpl.id)} style={{background:'none',border:'none',cursor:'pointer',color:'#dc2626',padding:'2px'}}><Trash2 size={14}/></button>
                        </div>
                      </div>
                      <pre style={{margin:0,whiteSpace:'pre-wrap',fontSize:'12px',color:'#475569',lineHeight:'1.6',fontFamily:'inherit',maxHeight:'100px',overflow:'hidden'}}>{tpl.body}</pre>
                    </div>
                  ))}
                </div>
              </div>
            )}

          {/* Categorized templates */}
          {categories.map(cat => {
            const catTemplates = filteredTemplates.filter(t => t.category_id === cat.id);
            return (
              <div key={cat.id} className="card" style={{ overflow: 'visible' }}>
                <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '16px' }}>
                  <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                    <div style={{ width: '36px', height: '36px', borderRadius: '10px', backgroundColor: '#25D366', display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
                      <MessageCircle size={18} style={{ color: '#fff' }} />
                    </div>
                    <div>
                      <h3 style={{ margin: 0, fontWeight: 800, fontSize: '16px' }}>{cat.name}</h3>
                      <span style={{ fontSize: '12px', color: 'var(--text-muted)' }}>{catTemplates.length} رسالة</span>
                    </div>
                  </div>
                  <div style={{ display: 'flex', gap: '6px' }}>
                    <button type="button" className="wa-no-hover-btn btn btn-secondary" style={{ padding: '6px 12px', fontSize: '12px' }} onClick={() => openTplCreate(cat.id)}>+ رسالة</button>
                    <button type="button" className="wa-no-hover-btn btn btn-secondary" style={{ padding: '6px 10px', fontSize: '12px', color: '#dc2626' }} onClick={() => handleCatDelete(cat.id)}><Trash2 size={12} /></button>
                  </div>
                </div>

                {catTemplates.length === 0 ? (
                  <p style={{ textAlign: 'center', color: 'var(--text-muted)', fontSize: '13px', padding: '20px 0' }}>لا توجد رسائل في هذا التصنيف</p>
                ) : (
                  <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(340px, 1fr))', gap: '12px' }}>
                    {catTemplates.map(tpl => (
                      <div key={tpl.id} style={{ padding: '16px', borderRadius: '10px', backgroundColor: 'var(--bg)', border: '1px solid var(--border)' }}>
                        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', marginBottom: '10px' }}>
                          <h4 style={{ margin: 0, fontWeight: 700, fontSize: '14px' }}>{tpl.name}</h4>
                          <div style={{ display: 'flex', gap: '4px' }}>
                            <button onClick={() => previewMessage(tpl)} style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#64748b', padding: '2px' }} title="معاينة"><Eye size={14} /></button>
                            <button onClick={() => openTplEdit(tpl)} style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#4338ca', padding: '2px' }} title="تعديل"><Edit size={14} /></button>
                            <button onClick={() => handleTplDelete(tpl.id)} style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#dc2626', padding: '2px' }} title="حذف"><Trash2 size={14} /></button>
                          </div>
                        </div>
                        <pre style={{ margin: 0, whiteSpace: 'pre-wrap', fontSize: '12px', color: '#475569', lineHeight: '1.6', fontFamily: 'inherit', maxHeight: '100px', overflow: 'hidden' }}>{tpl.body}</pre>
                        {(tpl.variables ?? []).length > 0 && (
                          <div style={{ display: 'flex', flexWrap: 'wrap', gap: '4px', marginTop: '10px' }}>
                            {tpl.variables.map(v => <span key={v} style={{ fontSize: '10px', padding: '2px 6px', borderRadius: '4px', backgroundColor: '#dbeafe', color: '#1e40af', fontWeight: 600 }}>{`{{${v}}}`}</span>)}
                          </div>
                        )}
                      </div>
                    ))}
                  </div>
                )}
              </div>
            );
          })}
              </>
            );
          })()}
        </div>
      )}

      {/* Preview — same shell as product modal */}
      <SidePanel
        isOpen={preview !== null}
        onClose={() => setPreview(null)}
        variant="clean"
        title="معاينة الرسالة"
        subtitle="شكل الرسالة كما ستصل للعميل (بيانات تجريبية)"
        icon={<Eye />}
        accent="#25D366"
        width="460px"
        footer={
          <button type="button" className="wa-no-hover-btn btn-magic" onClick={() => setPreview(null)} style={{ flex: 1 }}>
            حسناً
          </button>
        }
      >
        <div style={{ padding: '18px', borderRadius: '14px', backgroundColor: '#dcf8c6', fontFamily: 'inherit', fontSize: '14px', lineHeight: 1.8, whiteSpace: 'pre-wrap', direction: 'rtl', border: '1px solid rgba(37,211,102,0.25)' }}>
          {preview}
        </div>
      </SidePanel>

      {/* Category Create */}
      <SidePanel
        isOpen={showCatModal}
        onClose={() => { setShowCatModal(false); setError(''); }}
        variant="clean"
        title="تصنيف جديد"
        subtitle="أضف تصنيفاً لتجميع رسائل WhatsApp"
        icon={<Tag />}
        accent="#6366f1"
        width="420px"
        footer={
          <>
            <button type="button" className="wa-no-hover-btn btn-secondary" onClick={() => { setShowCatModal(false); setError(''); }} style={{ flex: 1 }}>إلغاء</button>
            <button form="whatsapp-cat-form" type="submit" className="wa-no-hover-btn btn-magic" disabled={saving} style={{ flex: 2, display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '8px', opacity: saving ? 0.65 : 1 }}>
              {saving ? <><Loader size={15} style={{ animation: 'spin 1s linear infinite' }} /> جاري الحفظ...</> : '+ إضافة التصنيف'}
            </button>
          </>
        }
      >
        {error && showCatModal && (
          <div style={{ backgroundColor: '#fef2f2', border: '1px solid #fecaca', color: '#dc2626', padding: '12px 14px', borderRadius: '10px', marginBottom: '18px', fontSize: '13px', fontWeight: 600 }}>
            ⚠ {error}
          </div>
        )}
        <form id="whatsapp-cat-form" onSubmit={handleCatSubmit} style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
          <div>
            <label style={LBL}>اسم التصنيف <span style={{ color: '#dc2626' }}>*</span></label>
            <input
              className="input-field"
              style={{ marginBottom: 0 }}
              onFocus={e => { e.target.style.borderColor = '#6366f1'; }}
              onBlur={e => { e.target.style.borderColor = '#e2e8f0'; }}
              required
              value={catForm.name}
              onChange={e => setCatForm({ name: e.target.value })}
              placeholder="تأكيد، متابعة، شحن..."
            />
            {tplForm.message_type === 'auto' && (
              <div style={{ marginTop: '10px', padding: '12px', borderRadius: '12px', backgroundColor: '#f8fafc', border: '1px solid #e2e8f0' }}>
                <div style={{ fontSize: '12px', fontWeight: 900, color: '#334155', marginBottom: '8px' }}>الحقول التي تظهر تلقائياً من الطلب</div>
                <div style={{ display: 'flex', flexWrap: 'wrap', gap: '6px' }}>
                  {AUTO_FIELDS.map(field => {
                    const checked = (tplForm.auto_fields || []).includes(field.key);
                    return (
                      <button
                        key={field.key}
                        type="button"
                        onClick={() => toggleAutoField(field.key)}
                        style={{
                          padding: '6px 10px',
                          borderRadius: '9px',
                          border: '1px solid',
                          borderColor: checked ? '#25D366' : '#cbd5e1',
                          backgroundColor: checked ? 'rgba(37, 211, 102, 0.1)' : '#fff',
                          color: checked ? '#128c42' : '#475569',
                          cursor: 'pointer',
                          fontSize: '11px',
                          fontWeight: 800,
                          fontFamily: 'inherit',
                        }}
                      >
                        {checked ? '✓ ' : '+ '}{field.label}
                      </button>
                    );
                  })}
                </div>
              </div>
            )}
          </div>
        </form>
      </SidePanel>

      {/* Template Create/Edit */}
      <SidePanel
        isOpen={showTplModal}
        onClose={() => { setShowTplModal(false); setError(''); }}
        variant="clean"
        title={editTpl ? 'تعديل رسالة' : 'رسالة جديدة'}
        subtitle={editTpl ? 'تحديث نص الرسالة والتصنيف' : 'إنشاء قالب رسالة جاهزة للإرسال'}
        icon={<MessageCircle />}
        accent="#25D366"
        width="560px"
        footer={
          <>
            <button type="button" className="wa-no-hover-btn btn-secondary" onClick={() => { setShowTplModal(false); setError(''); }} style={{ flex: 1 }}>إلغاء</button>
            <button form="whatsapp-tpl-form" type="submit" className="wa-no-hover-btn btn-magic" disabled={saving} style={{ flex: 2, display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '8px', opacity: saving ? 0.65 : 1 }}>
              {saving ? <><Loader size={15} style={{ animation: 'spin 1s linear infinite' }} /> جاري الحفظ...</> : (editTpl ? '✓ حفظ التعديلات' : '+ إنشاء الرسالة')}
            </button>
          </>
        }
      >
        {error && showTplModal && (
          <div style={{ backgroundColor: '#fef2f2', border: '1px solid #fecaca', color: '#dc2626', padding: '12px 14px', borderRadius: '10px', marginBottom: '18px', fontSize: '13px', fontWeight: 600 }}>
            ⚠ {error}
          </div>
        )}
        <form id="whatsapp-tpl-form" onSubmit={handleTplSubmit} style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
          <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '14px' }}>
            <div>
              <label style={LBL}>التصنيف <span style={{ color: '#dc2626' }}>*</span></label>
              <div style={{ display: 'flex', gap: '6px' }}>
                <select
                  className="input-field"
                  style={{ marginBottom: 0, flex: 1 }}
                  onFocus={e => { e.target.style.borderColor = '#25D366'; }}
                  onBlur={e => { e.target.style.borderColor = '#e2e8f0'; }}
                  required
                  value={tplForm.category_id}
                  onChange={e => setTplForm(f => ({ ...f, category_id: e.target.value }))}
                >
                  <option value="">-- اختر --</option>
                  {categories.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}
                </select>
                <button type="button" className="wa-no-hover-btn btn-secondary" onClick={() => setShowCatModal(true)} style={{ padding: '0 12px', flexShrink: 0 }} title="تصنيف جديد">+</button>
              </div>
            </div>
            <div>
              <label style={LBL}>اسم الرسالة <span style={{ color: '#dc2626' }}>*</span></label>
              <input
                className="input-field"
                style={{ marginBottom: 0 }}
                onFocus={e => { e.target.style.borderColor = '#25D366'; }}
                onBlur={e => { e.target.style.borderColor = '#e2e8f0'; }}
                required
                value={tplForm.name}
                onChange={e => setTplForm(f => ({ ...f, name: e.target.value }))}
                placeholder="تأكيد الطلب..."
              />
            </div>
          </div>

          <div>
            <label style={LBL}>نوع الرسالة</label>
            <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '8px' }}>
              {[
                { id: 'manual', label: 'يدوي', desc: 'قالب عادي تكتب متغيراته بنفسك' },
                { id: 'auto', label: 'تلقائي من الطلب', desc: 'يضيف بيانات الطلب حسب الحقول المختارة' },
              ].map(option => {
                const active = tplForm.message_type === option.id;
                return (
                  <button
                    key={option.id}
                    type="button"
                    onClick={() => setTplForm(f => ({
                      ...f,
                      message_type: option.id,
                      body: f.body || (option.id === 'auto' ? 'السلام عليكم\n{{order_details}}' : ''),
                    }))}
                    style={{
                      padding: '12px',
                      borderRadius: '12px',
                      border: '2px solid',
                      borderColor: active ? '#25D366' : '#e2e8f0',
                      backgroundColor: active ? 'rgba(37, 211, 102, 0.08)' : '#fff',
                      color: active ? '#128c42' : '#334155',
                      cursor: 'pointer',
                      textAlign: 'right',
                      fontFamily: 'inherit',
                    }}
                  >
                    <div style={{ fontSize: '13px', fontWeight: 900 }}>{option.label}</div>
                    <div style={{ fontSize: '11px', marginTop: '4px', color: active ? '#128c42' : '#64748b' }}>{option.desc}</div>
                  </button>
                );
              })}
            </div>
          </div>

          <div>
            <label style={LBL}>نص الرسالة <span style={{ color: '#dc2626' }}>*</span></label>
            <div style={{ marginBottom: '10px', display: 'flex', flexWrap: 'wrap', gap: '6px' }}>
              {AVAILABLE_VARS.map(v => (
                <button
                  key={v.key}
                  type="button"
                  onClick={() => insertVar(v.key)}
                  style={{
                    padding: '4px 10px', borderRadius: '8px', fontSize: '11px', fontWeight: 600,
                    backgroundColor: '#ecfdf5', color: '#15803d', border: '1px solid #86efac',
                    cursor: 'pointer', fontFamily: 'inherit',
                  }}
                >
                  + {v.label}
                </button>
              ))}
            </div>
            <textarea
              className="input-field"
              rows={6}
              required
              value={tplForm.body}
              onChange={e => setTplForm(f => ({ ...f, body: e.target.value }))}
              onFocus={e => { e.target.style.borderColor = '#25D366'; }}
              onBlur={e => { e.target.style.borderColor = '#e2e8f0'; }}
              style={{ resize: 'vertical', fontFamily: 'inherit', lineHeight: 1.8, marginBottom: 0 }}
              placeholder={`السلام عليكم {{customer_name}}\nطلبك رقم {{order_number}} بمبلغ {{total_amount}} جنيه...`}
            />
          </div>
        </form>
      </SidePanel>
    </div>
  );
};

const LBL = { fontSize: '12px', fontWeight: 700, display: 'block', marginBottom: '6px', color: '#374151' };

export default WhatsAppTemplatesManager;
