import React, { useState, useEffect } from 'react';
import api from '../../config/api';
import { Plus, Palette, Ruler, Layers } from 'lucide-react';

import PageNavbar from '../../components/PageNavbar';
import StatCard from '../../components/StatCard';

const ColorsSizesManager = () => {
  const [colors, setColors] = useState([]);
  const [sizes, setSizes]   = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  const [colorForm, setColorForm] = useState({ name: '', hex_code: '#000000' });
  const [sizeForm, setSizeForm]   = useState({ name: '' });
  const [savingColor, setSavingColor] = useState(false);
  const [savingSize, setSavingSize] = useState(false);

  const fetchAll = async () => {
    try {
      setLoading(true);
      const [cRes, sRes] = await Promise.allSettled([
        api.get('/colors'),
        api.get('/sizes')
      ]);
      if (cRes.status === 'fulfilled') setColors(cRes.value.data.data || cRes.value.data);
      if (sRes.status === 'fulfilled') setSizes(sRes.value.data.data || sRes.value.data);
    } catch { setError('فشل تحميل الخصائص'); }
    finally { setLoading(false); }
  };

  useEffect(() => { fetchAll(); }, []);

  const handleAddColor = async (e) => {
    e.preventDefault();
    if (!colorForm.name) return;
    setSavingColor(true);
    const startTime = Date.now();
    try {
      await api.post('/colors', colorForm);
      const elapsed = Date.now() - startTime;
      const delay = Math.max(1000, Math.min(3000, 2000 - elapsed));
      await new Promise(r => setTimeout(r, delay));
      setColorForm({ name: '', hex_code: '#000000' });
      fetchAll();
    } catch (err) { 
      const msg = err.response?.data?.message || err.response?.data?.errors?.name?.[0] || 'فشل إضافة اللون';
      alert(msg);
    }
    finally { setSavingColor(false); }
  };

  const handleAddSize = async (e) => {
    e.preventDefault();
    if (!sizeForm.name) return;
    setSavingSize(true);
    const startTime = Date.now();
    try {
      await api.post('/sizes', sizeForm);
      const elapsed = Date.now() - startTime;
      const delay = Math.max(1000, Math.min(3000, 2000 - elapsed));
      await new Promise(r => setTimeout(r, delay));
      setSizeForm({ name: '' });
      fetchAll();
    } catch (err) { 
      const msg = err.response?.data?.message || err.response?.data?.errors?.name?.[0] || 'فشل إضافة الحجم';
      alert(msg);
    }
    finally { setSavingSize(false); }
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

  return (
    <div>
      <PageNavbar
        title="الخصائص"
        subtitle={`${colors.length + sizes.length} خاصية`}
        breadcrumbs={['المنتجات والموردين', 'الخصائص']}
      />

      <div className="stats-grid">
        <StatCard label="إجمالي الألوان" value={colors.length} color="#ec4899" icon={<Palette size={24} />} />
        <StatCard label="إجمالي الأحجام" value={sizes.length} color="#8b5cf6" icon={<Ruler size={24} />} />
        <StatCard label="إجمالي الخصائص" value={colors.length + sizes.length} color="#3b82f6" icon={<Layers size={24} />} />
      </div>

      <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '20px' }}>
      
      {/* Colors */}
      <div className="card">
        <div style={{ display: 'flex', alignItems: 'center', gap: '10px', marginBottom: '20px' }}>
          <div style={{ width: '40px', height: '40px', borderRadius: '12px', background: 'linear-gradient(135deg, #ec4899 0%, #f472b6 100%)', display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
            <Palette size={20} color='#fff' />
          </div>
          <h3 style={{ margin: 0, fontSize: '18px', fontWeight: 800 }}>إدارة الألوان</h3>
        </div>
        
        <form onSubmit={handleAddColor} style={{ display: 'flex', gap: '10px', marginBottom: '24px' }}>
          <input 
            type="color" 
            value={colorForm.hex_code} 
            onChange={e => setColorForm(f => ({...f, hex_code: e.target.value}))} 
            style={{ width: '50px', height: '50px', padding: 0, border: '2px solid #e2e8f0', borderRadius: '12px', cursor: 'pointer' }} 
          />
          <input 
            className="input-field" 
            style={{ margin: 0, flex: 1, padding: '14px 16px', fontSize: '15px', border: '2px solid #e2e8f0', borderRadius: '12px' }}
            onFocus={(e) => e.target.style.borderColor = '#ec4899'}
            onBlur={(e) => e.target.style.borderColor = '#e2e8f0'}
            placeholder="اسم اللون (مثال: أزرق داكن)" 
            value={colorForm.name} 
            onChange={e => setColorForm(f => ({...f, name: e.target.value}))} 
            required 
          />
          <button 
            type="submit" 
            className="btn-magic" 
            style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', padding: '14px 24px' }}
            disabled={savingColor}
          >
            <Plus size={16} />
            {savingColor ? 'جاري...' : 'إضافة'}
          </button>
        </form>

        {colors.length === 0 ? (
          <div style={{ textAlign: 'center', padding: '40px 20px', color: 'var(--text-muted)' }}>
            <Palette size={40} style={{ marginBottom: '12px', opacity: 0.3 }} />
            <p style={{ fontWeight: 600 }}>لا توجد ألوان معرفة</p>
          </div>
        ) : (
          <div style={{ display: 'flex', flexWrap: 'wrap', gap: '10px' }}>
            {colors.map(c => (
              <div key={c.id} style={{ display: 'flex', alignItems: 'center', gap: '10px', padding: '10px 16px', border: '2px solid #f1f5f9', borderRadius: '16px', fontSize: '14px', fontWeight: 600, backgroundColor: '#fafafa', transition: 'all 0.2s' }}
                onMouseEnter={e => { e.currentTarget.style.borderColor = '#ec4899'; e.currentTarget.style.backgroundColor = '#fff'; }}
                onMouseLeave={e => { e.currentTarget.style.borderColor = '#f1f5f9'; e.currentTarget.style.backgroundColor = '#fafafa'; }}
              >
                <div style={{ width: '18px', height: '18px', borderRadius: '50%', backgroundColor: c.hex_code || '#ccc', border: '2px solid #fff', boxShadow: '0 0 0 1px #e2e8f0' }} />
                {c.name}
              </div>
            ))}
          </div>
        )}
      </div>

      {/* Sizes */}
      <div className="card">
        <div style={{ display: 'flex', alignItems: 'center', gap: '10px', marginBottom: '20px' }}>
          <div style={{ width: '40px', height: '40px', borderRadius: '12px', background: 'linear-gradient(135deg, #8b5cf6 0%, #a78bfa 100%)', display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
            <Ruler size={20} color='#fff' />
          </div>
          <h3 style={{ margin: 0, fontSize: '18px', fontWeight: 800 }}>إدارة الأحجام</h3>
        </div>
        
        <form onSubmit={handleAddSize} style={{ display: 'flex', gap: '10px', marginBottom: '24px' }}>
          <input 
            className="input-field" 
            style={{ margin: 0, flex: 1, padding: '14px 16px', fontSize: '15px', border: '2px solid #e2e8f0', borderRadius: '12px' }}
            onFocus={(e) => e.target.style.borderColor = '#8b5cf6'}
            onBlur={(e) => e.target.style.borderColor = '#e2e8f0'}
            placeholder="اسم الحجم (مثال: XL، 42)" 
            value={sizeForm.name} 
            onChange={e => setSizeForm(f => ({...f, name: e.target.value}))} 
            required 
          />
          <button 
            type="submit" 
            className="btn-magic" 
            style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', padding: '14px 24px' }}
            disabled={savingSize}
          >
            <Plus size={16} />
            {savingSize ? 'جاري...' : 'إضافة'}
          </button>
        </form>

        {sizes.length === 0 ? (
          <div style={{ textAlign: 'center', padding: '40px 20px', color: 'var(--text-muted)' }}>
            <Ruler size={40} style={{ marginBottom: '12px', opacity: 0.3 }} />
            <p style={{ fontWeight: 600 }}>لا توجد أحجام معرفة</p>
          </div>
        ) : (
          <div style={{ display: 'flex', flexWrap: 'wrap', gap: '10px' }}>
            {sizes.map(s => (
              <div key={s.id} style={{ padding: '10px 16px', border: '2px solid #f3e8ff', borderRadius: '16px', fontSize: '14px', fontWeight: 700, backgroundColor: '#faf5ff', color: '#7c3aed', transition: 'all 0.2s' }}
                onMouseEnter={e => { e.currentTarget.style.borderColor = '#8b5cf6'; e.currentTarget.style.backgroundColor = '#fff'; }}
                onMouseLeave={e => { e.currentTarget.style.borderColor = '#f3e8ff'; e.currentTarget.style.backgroundColor = '#faf5ff'; }}
              >
                {s.name}
              </div>
            ))}
          </div>
        )}
      </div>
      </div>
    </div>
  );
};

export default ColorsSizesManager;
