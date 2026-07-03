import React, { useState, useEffect, useRef, useCallback } from 'react';
import { createPortal } from 'react-dom';
import { MessageCircle, Send, Loader } from 'lucide-react';
import api from '../../config/api';

const WhatsAppButton = ({ orderId, phone, size = 'normal' }) => {
  const [open, setOpen] = useState(false);
  const [categories, setCategories] = useState([]);
  const [templates, setTemplates] = useState([]);
  const [loading, setLoading] = useState(false);
  const [rendering, setRendering] = useState(null);
  const [search, setSearch] = useState('');
  const [menuMode, setMenuMode] = useState('manual');
  const [dropdownPos, setDropdownPos] = useState({ top: 0, left: 0 });

  const triggerRef = useRef(null);
  const dropdownRef = useRef(null);
  const searchRef = useRef(null);

  // Close on outside click
  useEffect(() => {
    if (!open) return;
    const handleClick = (e) => {
      if (
        triggerRef.current && !triggerRef.current.contains(e.target) &&
        dropdownRef.current && !dropdownRef.current.contains(e.target)
      ) {
        setOpen(false);
      }
    };
    document.addEventListener('mousedown', handleClick);
    return () => document.removeEventListener('mousedown', handleClick);
  }, [open]);

  // Recalculate position on scroll/resize
  const calcPos = useCallback(() => {
    if (!triggerRef.current) return;
    const rect = triggerRef.current.getBoundingClientRect();
    const dropW = 340;
    const dropH = 380; // max expected height
    let left = rect.left;
    if (left + dropW > window.innerWidth - 8) left = window.innerWidth - dropW - 8;
    const spaceBelow = window.innerHeight - rect.bottom;
    const top = spaceBelow >= dropH
      ? rect.bottom + 6
      : rect.top - dropH - 6;
    setDropdownPos({ top, left });
  }, []);

  useEffect(() => {
    if (!open) return;
    calcPos();
    window.addEventListener('scroll', calcPos, true);
    window.addEventListener('resize', calcPos);
    return () => {
      window.removeEventListener('scroll', calcPos, true);
      window.removeEventListener('resize', calcPos);
    };
  }, [open, calcPos]);

  const loadTemplates = async (e) => {
    e.stopPropagation();
    calcPos();
    if (templates.length > 0) {
      setOpen(true);
      setSearch('');
      setMenuMode('manual');
      setTimeout(() => searchRef.current?.focus(), 50);
      return;
    }
    setLoading(true);
    try {
      const [catRes, tplRes] = await Promise.allSettled([
        api.get('/messaging/whatsapp-categories'),
        api.get('/messaging/whatsapp-templates'),
      ]);
      if (catRes.status === 'fulfilled') setCategories(catRes.value.data ?? []);
      if (tplRes.status === 'fulfilled') setTemplates(tplRes.value.data ?? []);
      setOpen(true);
      setSearch('');
      setMenuMode('manual');
      setTimeout(() => searchRef.current?.focus(), 50);
    } catch { /* ignore */ }
    finally { setLoading(false); }
  };

  const handleSend = async (template) => {
    setRendering(template.id);
    try {
      const res = await api.post(`/messaging/whatsapp-templates/${template.id}/render`, { order_id: orderId });
      const { whatsapp_url } = res.data;
      window.open(whatsapp_url, '_blank');
      setOpen(false);
    } catch (err) {
      alert(err.response?.data?.message || 'فشل إنشاء الرسالة');
    } finally { setRendering(null); }
  };

  const quickWhatsApp = () => {
    let p = (phone || '').replace(/[^0-9]/g, '');
    if (p.startsWith('01')) p = '2' + p;
    else if (!p.startsWith('20')) p = '2' + p;
    window.open(`https://wa.me/${p}`, '_blank');
  };

  const isSmall = size === 'small';

  const dropdown = open ? createPortal(
    <div
      ref={dropdownRef}
      style={{
        position: 'fixed',
        top: dropdownPos.top,
        left: dropdownPos.left,
        width: '340px',
        backgroundColor: '#fff',
        borderRadius: '14px',
        boxShadow: '0 12px 40px rgba(0,0,0,0.18)',
        border: '1px solid #e2e8f0',
        zIndex: 99999,
        overflow: 'hidden',
      }}
    >
      <div style={{ padding: '12px 14px', borderBottom: '1px solid #e2e8f0' }}>
        <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '8px', marginBottom: '10px' }}>
          <button
            onClick={() => { setMenuMode('auto'); setSearch(''); }}
            style={menuMode === 'auto' ? ACTION_BTN : { ...ACTION_BTN, backgroundColor: '#f8fafc', color: '#334155', borderColor: '#e2e8f0' }}
          >
            <Send size={14} />
            تلقائية من الطلب
          </button>
          <button
            onClick={() => { setMenuMode('manual'); setSearch(''); }}
            style={menuMode === 'manual' ? ACTION_BTN : { ...ACTION_BTN, backgroundColor: '#f8fafc', color: '#334155', borderColor: '#e2e8f0' }}
          >
            <MessageCircle size={14} />
            يدوي
          </button>
        </div>
        <input
          ref={searchRef}
          type="text"
          placeholder="🔍 ابحث عن رسالة..."
          value={search}
          onChange={e => setSearch(e.target.value)}
          style={{
            width: '100%',
            padding: '8px 12px',
            border: '1px solid #e2e8f0',
            borderRadius: '10px',
            fontSize: '13px',
            fontWeight: 600,
            outline: 'none',
            fontFamily: 'inherit',
            direction: 'rtl',
            boxSizing: 'border-box',
          }}
        />
        {categories.filter(c => c.is_active).length > 0 && (
          <div style={{ display: 'flex', gap: '4px', flexWrap: 'wrap', marginTop: '8px' }}>
            {categories.filter(c => c.is_active).map(cat => {
              const isActive = search.trim().toLowerCase() === `cat:${cat.name.toLowerCase()}`;
              return (
                <button
                  key={cat.id}
                  onClick={() => setSearch(isActive ? '' : `cat:${cat.name}`)}
                  style={{
                    padding: '4px 10px',
                    borderRadius: '8px',
                    border: '1px solid',
                    borderColor: isActive ? '#25D366' : '#e2e8f0',
                    backgroundColor: isActive ? 'rgba(37,211,102,0.1)' : '#f8fafc',
                    color: isActive ? '#25D366' : '#64748b',
                    fontSize: '11px',
                    fontWeight: 700,
                    cursor: 'pointer',
                    fontFamily: 'inherit',
                  }}
                >
                  {cat.name}
                </button>
              );
            })}
          </div>
        )}
      </div>

      <div style={{ maxHeight: '300px', overflowY: 'auto' }}>
        {(() => {
          const q = search.trim().toLowerCase();
          const modeTemplates = templates.filter(t => (t.message_type || 'manual') === menuMode);
          let filtered;
          if (q.startsWith('cat:')) {
            const catName = q.slice(4).trim();
            const matchedCat = categories.find(c => c.name.toLowerCase() === catName);
            filtered = matchedCat
              ? modeTemplates.filter(t => t.is_active && t.category_id === matchedCat.id)
              : [];
          } else if (q) {
            filtered = modeTemplates.filter(t =>
              t.is_active && (t.name?.toLowerCase().includes(q) || t.body?.toLowerCase().includes(q))
            );
          } else {
            filtered = modeTemplates.filter(t => t.is_active);
          }

          if (filtered.length === 0) {
            return (
              <div style={{ padding: '20px', textAlign: 'center', color: '#94a3b8', fontSize: '13px' }}>
                {templates.length === 0 ? 'لا توجد رسائل جاهزة — أضفها من الإعدادات' : 'لا توجد نتائج'}
              </div>
            );
          }

          if (q) {
            return filtered.map(tpl => (
              <TemplateBtn key={tpl.id} tpl={tpl} rendering={rendering} onSend={handleSend} />
            ));
          }

          return categories.filter(c => c.is_active).map(cat => {
            const catTemplates = filtered.filter(t => t.category_id === cat.id);
            if (catTemplates.length === 0) return null;
            return (
              <div key={cat.id}>
                <div style={{ padding: '8px 14px', fontSize: '11px', fontWeight: 700, color: '#64748b', backgroundColor: '#f8fafc', textTransform: 'uppercase' }}>
                  {cat.name}
                </div>
                {catTemplates.map(tpl => (
                  <TemplateBtn key={tpl.id} tpl={tpl} rendering={rendering} onSend={handleSend} />
                ))}
              </div>
            );
          });
        })()}
      </div>
    </div>,
    document.body
  ) : null;

  return (
    <div ref={triggerRef} style={{ position: 'relative', display: 'inline-block' }}>
      <div style={{ display: 'flex', gap: isSmall ? '6px' : '2px' }}>
        <button
          onClick={quickWhatsApp}
          title="فتح واتساب"
          style={{
            width: isSmall ? '32px' : undefined,
            height: isSmall ? '32px' : undefined,
            padding: isSmall ? 0 : '6px 12px',
            fontSize: isSmall ? '11px' : '13px',
            fontWeight: 600,
            backgroundColor: '#25D366',
            color: '#fff',
            border: 'none',
            borderRadius: isSmall ? '10px' : '8px 0 0 8px',
            cursor: 'pointer',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            gap: '4px',
            transition: 'all 0.15s',
            boxShadow: isSmall ? '0 1px 0 rgba(15, 23, 42, 0.05)' : undefined,
          }}
          onMouseEnter={e => e.currentTarget.style.backgroundColor = '#1da851'}
          onMouseLeave={e => e.currentTarget.style.backgroundColor = '#25D366'}
        >
          <MessageCircle size={isSmall ? 16 : 14} />
          {!isSmall && 'واتساب'}
        </button>

        <button
          onClick={loadTemplates}
          title="اختر رسالة جاهزة"
          style={{
            width: isSmall ? '32px' : undefined,
            height: isSmall ? '32px' : undefined,
            padding: isSmall ? 0 : '6px 6px',
            backgroundColor: '#25D366',
            color: '#fff',
            border: 'none',
            borderLeft: isSmall ? 'none' : '1px solid rgba(255,255,255,0.3)',
            borderRadius: isSmall ? '10px' : '0 8px 8px 0',
            cursor: 'pointer',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            boxShadow: isSmall ? '0 1px 0 rgba(15, 23, 42, 0.05)' : undefined,
          }}
          onMouseEnter={e => e.currentTarget.style.backgroundColor = '#1da851'}
          onMouseLeave={e => e.currentTarget.style.backgroundColor = '#25D366'}
        >
          {loading ? <Loader size={15} style={{ animation: 'spin 1s linear infinite' }} /> : <Send size={15} />}
        </button>
      </div>

      {dropdown}
    </div>
  );
};

const TemplateBtn = ({ tpl, rendering, onSend }) => (
  <button
    onClick={() => onSend(tpl)}
    disabled={rendering === tpl.id}
    style={TPL_BTN}
    onMouseEnter={e => e.currentTarget.style.backgroundColor = '#f1f5f9'}
    onMouseLeave={e => e.currentTarget.style.backgroundColor = 'transparent'}
  >
    <span>{tpl.name}</span>
    {rendering === tpl.id
      ? <Loader size={14} style={{ animation: 'spin 1s linear infinite', color: '#25D366' }} />
      : <Send size={14} style={{ color: '#25D366', opacity: 0.7 }} />
    }
  </button>
);

const ACTION_BTN = {
  display: 'inline-flex',
  alignItems: 'center',
  justifyContent: 'center',
  gap: '6px',
  minHeight: '38px',
  padding: '8px 10px',
  borderRadius: '10px',
  border: '1px solid #25D366',
  backgroundColor: 'rgba(37, 211, 102, 0.1)',
  color: '#128c42',
  cursor: 'pointer',
  fontSize: '12px',
  fontWeight: 800,
  fontFamily: 'inherit',
};

const TPL_BTN = {
  display: 'flex',
  alignItems: 'center',
  justifyContent: 'space-between',
  width: '100%',
  padding: '10px 14px',
  border: 'none',
  backgroundColor: 'transparent',
  cursor: 'pointer',
  fontSize: '13px',
  fontWeight: 500,
  color: '#334155',
  textAlign: 'right',
  transition: 'background 0.15s',
  fontFamily: 'inherit',
};

export default WhatsAppButton;
