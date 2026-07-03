import React, { useState } from 'react';
import { Calendar, ChevronDown, X } from 'lucide-react';

const PRESETS = [
  { key: 'today',   label: 'اليوم' },
  { key: 'week',    label: 'هذا الأسبوع' },
  { key: 'month',   label: 'هذا الشهر' },
  { key: 'quarter', label: 'هذا الربع' },
  { key: 'year',    label: 'هذا العام' },
  { key: 'custom',  label: 'مخصص' },
];

const DateRangeFilter = ({ value, onChange }) => {
  const [open, setOpen] = useState(false);
  const [customFrom, setCustomFrom] = useState(value.from || '');
  const [customTo, setCustomTo]     = useState(value.to   || '');

  const activePreset = PRESETS.find(p => p.key === (value.preset || 'month'));

  const applyPreset = (key) => {
    if (key === 'custom') {
      onChange({ preset: 'custom', from: customFrom, to: customTo });
    } else {
      onChange({ preset: key, from: null, to: null });
    }
    if (key !== 'custom') setOpen(false);
  };

  const applyCustom = () => {
    if (!customFrom || !customTo) return;
    onChange({ preset: 'custom', from: customFrom, to: customTo });
    setOpen(false);
  };

  return (
    <div style={{ position: 'relative', zIndex: 100 }}>
      {/* Trigger Button */}
      <button
        onClick={() => setOpen(o => !o)}
        style={{
          display: 'flex', alignItems: 'center', gap: '8px',
          padding: '10px 18px', borderRadius: '12px',
          border: '1.5px solid #e2e8f0', background: '#fff',
          fontSize: '13px', fontWeight: 700, color: '#334155',
          cursor: 'pointer', boxShadow: '0 1px 4px rgba(0,0,0,.06)',
          transition: 'all .2s',
        }}
      >
        <Calendar size={15} color="#6366f1" />
        {activePreset?.label}
        {value.preset === 'custom' && value.from && (
          <span style={{ color: '#94a3b8', fontWeight: 600 }}>
            {value.from} ← {value.to}
          </span>
        )}
        <ChevronDown size={14} style={{ transition: 'transform .2s', transform: open ? 'rotate(180deg)' : 'none' }} />
      </button>

      {/* Dropdown */}
      {open && (
        <>
          {/* backdrop */}
          <div onClick={() => setOpen(false)} style={{ position: 'fixed', inset: 0, zIndex: 99 }} />
          <div style={{
            position: 'absolute', top: 'calc(100% + 8px)', left: 0,
            background: '#fff', borderRadius: '16px',
            boxShadow: '0 8px 32px rgba(0,0,0,.12)',
            border: '1px solid #f1f5f9',
            padding: '12px', minWidth: '220px', zIndex: 100,
          }}>
            {PRESETS.filter(p => p.key !== 'custom').map(p => (
              <button
                key={p.key}
                onClick={() => applyPreset(p.key)}
                style={{
                  display: 'block', width: '100%', textAlign: 'right',
                  padding: '10px 14px', borderRadius: '10px', border: 'none',
                  background: value.preset === p.key ? '#6366f110' : 'transparent',
                  color: value.preset === p.key ? '#6366f1' : '#334155',
                  fontSize: '13px', fontWeight: 700, cursor: 'pointer',
                  marginBottom: '2px',
                }}
              >
                {p.label}
              </button>
            ))}

            {/* Divider */}
            <div style={{ height: '1px', background: '#f1f5f9', margin: '8px 0' }} />

            {/* Custom range */}
            <div style={{ padding: '4px 6px' }}>
              <div style={{ fontSize: '11px', fontWeight: 800, color: '#94a3b8', marginBottom: '8px' }}>نطاق مخصص</div>
              <div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
                <input
                  type="date"
                  value={customFrom}
                  onChange={e => setCustomFrom(e.target.value)}
                  style={inputStyle}
                  placeholder="من"
                />
                <input
                  type="date"
                  value={customTo}
                  onChange={e => setCustomTo(e.target.value)}
                  style={inputStyle}
                  placeholder="إلى"
                />
                <button
                  onClick={applyCustom}
                  disabled={!customFrom || !customTo}
                  style={{
                    padding: '8px', borderRadius: '10px', border: 'none',
                    background: (!customFrom || !customTo) ? '#e2e8f0' : '#6366f1',
                    color: (!customFrom || !customTo) ? '#94a3b8' : '#fff',
                    fontSize: '13px', fontWeight: 800, cursor: (!customFrom || !customTo) ? 'not-allowed' : 'pointer',
                  }}
                >
                  تطبيق
                </button>
              </div>
            </div>
          </div>
        </>
      )}
    </div>
  );
};

const inputStyle = {
  padding: '8px 10px', borderRadius: '8px',
  border: '1.5px solid #e2e8f0', fontSize: '12px',
  fontWeight: 600, color: '#334155', outline: 'none',
  width: '100%', boxSizing: 'border-box',
};

export default DateRangeFilter;
