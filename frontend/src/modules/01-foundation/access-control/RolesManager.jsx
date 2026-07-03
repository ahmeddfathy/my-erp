import React, { useState, useEffect } from 'react';
import api from '../../../config/api';
import PageNavbar from '../../../components/PageNavbar';
import StatCard from '../../../components/StatCard';
import { Shield, Key, Users } from 'lucide-react';
import { useToast } from '../../../components/ToastNotification';


const RolesManager = () => {
  const [roles, setRoles]         = useState([]);
  const [selected, setSelected]   = useState(null); // role being edited
  const [loading, setLoading]     = useState(true);
  const [saving, setSaving]       = useState(false);
  const [error, setError]         = useState('');
  const [successMsg, setSuccess]  = useState('');
  const toast = useToast();

  const fetchRoles = async () => {
    try {
      setLoading(true);
      const res = await api.get('/roles');
      setRoles(res.data.data || res.data);
    } catch { setError('فشل تحميل الأدوار'); }
    finally { setLoading(false); }
  };

  useEffect(() => { fetchRoles(); }, []);

  // Group permissions by prefix (e.g. "users.view" → "users")
  const groupPermissions = (permissions) => {
    const groups = {};
    permissions.forEach(p => {
      const [group] = p.name.split('.');
      if (!groups[group]) groups[group] = [];
      groups[group].push(p);
    });
    return groups;
  };

  const togglePermission = (permName) => {
    if (!selected) return;
    setSelected(prev => ({
      ...prev,
      permissions: prev.permissions.some(p => p.name === permName)
        ? prev.permissions.filter(p => p.name !== permName)
        : [...prev.permissions, { name: permName }],
    }));
  };

  const savePermissions = async () => {
    if (!selected) return;
    setSaving(true);
    setSuccess('');
    try {
      await api.post(`/roles/${selected.id}/permissions`, {
        permissions: selected.permissions.map(p => p.name),
      });
      setSuccess('تم حفظ الصلاحيات بنجاح!');
      fetchRoles();
    } catch (err) {
      toast.error(err.response?.data?.message || 'فشل حفظ الصلاحيات');
    } finally { setSaving(false); }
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

  if (error) return (
    <div className="card" style={{ borderLeft: '4px solid var(--danger-color)' }}>
      <p className="text-danger">{error}</p>
      <button className="btn btn-secondary" onClick={fetchRoles}>إعادة محاولة</button>
    </div>
  );

  // Collect all permissions from all roles
  const allPermissions = [...new Map(roles.flatMap(r => r.permissions || []).map(p => [p.name, p])).values()];
  const groups = groupPermissions(allPermissions);

  return (
    <div>
      <PageNavbar
        title="إدارة الأدوار والصلاحيات"
        subtitle="نظام التحكم في الوصول"
        breadcrumbs={['الإعدادات', 'الأدوار والصلاحيات']}
      />

      <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(250px, 1fr))', gap: '16px', marginBottom: '24px' }}>
        <StatCard label="إجمالي الأدوار" value={roles.length} color="#3b82f6" icon={<Shield size={24} />} />
        <StatCard label="إجمالي الصلاحيات" value={allPermissions.length} color="#8b5cf6" icon={<Key size={24} />} />
        <StatCard label="أدوار مخصصة" value={roles.filter(r => r.permissions?.length > 0).length} color="#10b981" icon={<Users size={24} />} />
      </div>

      <div style={{ display: 'grid', gridTemplateColumns: selected ? '280px 1fr' : '1fr', gap: '16px' }}>
      {/* Roles List */}
      <div className="card" style={{ marginBottom: 0, height: 'fit-content' }}>
        <h2 style={{ margin: '0 0 16px', fontSize: '16px', fontWeight: 700 }}>الأدوار</h2>
        {roles.length === 0 ? (
          <p style={{ color: 'var(--text-muted)', fontSize: '14px' }}>لا توجد أدوار. قم بتشغيل <code>php artisan db:seed</code></p>
        ) : (
          <div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
            {roles.map(r => (
              <button
                key={r.id}
                onClick={() => { setSelected(r); setSuccess(''); }}
                style={{
                  textAlign: 'right', 
                  padding: '12px 14px', 
                  borderRadius: 'var(--radius-md)', 
                  border: '1px solid',
                  borderColor: selected?.id === r.id ? 'var(--primary)' : 'var(--border)',
                  backgroundColor: selected?.id === r.id ? 'var(--primary-bg)' : '#fff',
                  color: selected?.id === r.id ? 'var(--primary)' : 'var(--text)',
                  cursor: 'pointer', 
                  fontWeight: selected?.id === r.id ? 600 : 400,
                  display: 'flex', 
                  justifyContent: 'space-between', 
                  alignItems: 'center',
                  transition: 'all var(--transition)',
                }}
              >
                <span style={{ fontSize: '11px', color: 'var(--text-muted)', fontWeight: 400 }}>
                  {r.permissions?.length ?? 0} صلاحيات
                </span>
                <span>{r.name}</span>
              </button>
            ))}
          </div>
        )}
      </div>

      {/* Permissions Matrix */}
      {selected && (
        <div className="card" style={{ marginBottom: 0 }}>
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-start', marginBottom: '16px', flexDirection: 'row-reverse' }}>
            <div style={{ textAlign: 'right' }}>
              <h2 style={{ margin: 0, fontSize: '16px', fontWeight: 700 }}>الصلاحيات — <span style={{ color: 'var(--primary)' }}>{selected.name}</span></h2>
              <p style={{ margin: '4px 0 0', color: 'var(--text-muted)', fontSize: '13px' }}>{selected.permissions?.length || 0} صلاحيات معينة</p>
            </div>
            <div style={{ display: 'flex', gap: '8px', alignItems: 'center' }}>
              {successMsg && <span style={{ color: 'var(--success)', fontSize: '13px', fontWeight: 600 }}>✓ {successMsg}</span>}
              <button className="btn btn-secondary" onClick={() => setSelected(null)}>✕ إغلاق</button>
              <button className="btn" onClick={savePermissions} disabled={saving}>{saving ? 'جاري الحفظ…' : 'حفظ الصلاحيات'}</button>
            </div>
          </div>

          {allPermissions.length === 0 ? (
            <div style={{ textAlign: 'center', padding: '40px', color: 'var(--text-muted)' }}>
              <p>لم يتم تعريف أي صلاحيات في النظام حتى الآن.</p>
              <p style={{ fontSize: '13px' }}>قم بتشغيل <code>php artisan db:seed</code> لتعريف الصلاحيات الافتراضية.</p>
            </div>
          ) : (
            <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
              {Object.entries(groups).map(([group, perms]) => (
                <div key={group} style={{ border: '1px solid var(--border)', borderRadius: 'var(--radius-md)', overflow: 'hidden' }}>
                  <div style={{ backgroundColor: 'var(--bg)', padding: '10px 14px', fontWeight: 600, fontSize: '12px', textTransform: 'capitalize', borderBottom: '1px solid var(--border)', textAlign: 'right' }}>
                    {group}
                  </div>
                  <div style={{ display: 'flex', flexWrap: 'wrap', gap: '8px', padding: '12px 14px', justifyContent: 'flex-end' }}>
                    {perms.map(p => {
                      const has = selected.permissions?.some(sp => sp.name === p.name);
                      return (
                        <label key={p.name} style={{ display: 'flex', alignItems: 'center', gap: '6px', padding: '6px 12px', borderRadius: 'var(--radius-sm)', backgroundColor: has ? 'var(--primary-bg)' : 'var(--bg)', border: `1px solid ${has ? 'var(--primary-border)' : 'var(--border)'}`, cursor: 'pointer', fontSize: '13px', userSelect: 'none', transition: 'all var(--transition)' }}>
                          <input type="checkbox" checked={has} onChange={() => togglePermission(p.name)} style={{ accentColor: 'var(--primary)' }} />
                          {p.name.split('.')[1] || p.name}
                        </label>
                      );
                    })}
                  </div>
                </div>
              ))}
            </div>
          )}
        </div>
      )}
      </div>
    </div>
  );
};

export default RolesManager;
