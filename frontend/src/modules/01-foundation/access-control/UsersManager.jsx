import { useState, useEffect, useRef } from 'react';
import { Plus, Users, ShieldCheck, Mail, Loader } from 'lucide-react';
import api from '../../../config/api';
import { dashboardRoleDisplayName } from '../../../utils/dashboardRole';

import StatCard from '../../../components/StatCard';
import PageNavbar from '../../../components/PageNavbar';
import SidePanel from '../../../components/SidePanel';

const EMPTY_FORM = { name: '', email: '', password: '', is_active: true, assigned_store_id: '' };

const UsersManager = () => {
  const [users, setUsers]       = useState([]);
  const [roles, setRoles]       = useState([]);
  const [loading, setLoading]   = useState(true);
  const [error, setError]       = useState('');
  const [showPanel, setShowPanel] = useState(false);
  const [editUser, setEditUser]   = useState(null);
  const [form, setForm]           = useState(EMPTY_FORM);
  const [selectedRoleNames, setSelectedRoleNames] = useState([]);
  const [primaryRoleName, setPrimaryRoleName] = useState('');
  const [saving, setSaving]       = useState(false);
  const [formError, setFormError] = useState('');

  const addBtnRef  = useRef(null);
  const editBtnRef = useRef(null);
  const activeTriggerRef = useRef(null);

  // Drag to scroll table functionality
  const tableWrapperRef = useRef(null);
  const isDown = useRef(false);
  const startX = useRef(0);
  const scrollLeft = useRef(0);

  const handleMouseDown = (e) => {
    if (e.button !== 0) return; // Only drag with left click
    if (e.target.closest('button') || e.target.closest('a') || e.target.closest('input')) {
      return;
    }
    isDown.current = true;
    tableWrapperRef.current.classList.add('active');
    startX.current = e.pageX - tableWrapperRef.current.offsetLeft;
    scrollLeft.current = tableWrapperRef.current.scrollLeft;
  };

  const handleMouseLeave = () => {
    isDown.current = false;
    tableWrapperRef.current?.classList.remove('active');
  };

  const handleMouseUp = () => {
    isDown.current = false;
    tableWrapperRef.current?.classList.remove('active');
  };

  const handleMouseMove = (e) => {
    if (!isDown.current) return;
    e.preventDefault();
    const x = e.pageX - tableWrapperRef.current.offsetLeft;
    const walk = (x - startX.current) * 1.5;
    tableWrapperRef.current.scrollLeft = scrollLeft.current - walk;
  };

  const fetchAll = async () => {
    try {
      setLoading(true);
      const [uRes, rRes] = await Promise.all([api.get('/users'), api.get('/roles')]);
      setUsers(uRes.data.data || uRes.data);
      setRoles(rRes.data.data || rRes.data);
    } catch { setError('فشل تحميل البيانات'); }
    finally { setLoading(false); }
  };

  useEffect(() => { fetchAll(); }, []);

  useEffect(() => {
    if (selectedRoleNames.length === 0) {
      setPrimaryRoleName('');
      return;
    }
    if (!selectedRoleNames.includes(primaryRoleName)) {
      setPrimaryRoleName(selectedRoleNames[0]);
    }
  }, [selectedRoleNames, primaryRoleName]);

  const openCreate = () => {
    activeTriggerRef.current = addBtnRef.current;
    setEditUser(null);
    setForm(EMPTY_FORM);
    setSelectedRoleNames([]);
    setPrimaryRoleName('');
    setFormError('');
    setShowPanel(true);
  };

  const openEdit = (user) => {
    activeTriggerRef.current = editBtnRef.current;
    setEditUser(user);
    const names = (user.roles || []).map((r) => r.name);
    setForm({
      name: user.name,
      email: user.email,
      password: '',
      is_active: user.is_active,
      assigned_store_id: user.assigned_store_id || '',
    });
    setSelectedRoleNames(names);
    setPrimaryRoleName(dashboardRoleDisplayName(user) || names[0] || '');
    setFormError('');
    setShowPanel(true);
  };

  const toggleRoleName = (name) => {
    setSelectedRoleNames((prev) => (prev.includes(name) ? prev.filter((x) => x !== name) : [...prev, name]));
  };

  const handleToggleActive = async (user) => {
    try { await api.put(`/users/${user.id}`, { is_active: !user.is_active }); fetchAll(); }
    catch { alert('فشل تحديث حالة المستخدم'); }
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setSaving(true);
    setFormError('');
    if (selectedRoleNames.length === 0) {
      setFormError('اختر دورًا واحدًا على الأقل.');
      setSaving(false);
      return;
    }
    const primary = selectedRoleNames.length > 1 ? primaryRoleName : selectedRoleNames[0];
    if (!primary || !selectedRoleNames.includes(primary)) {
      setFormError('اختر الدور المعروض في الداشبورد.');
      setSaving(false);
      return;
    }
    try {
      const payload = {
        name: form.name,
        email: form.email,
        is_active: form.is_active,
        assigned_store_id: form.assigned_store_id || null,
        roles: selectedRoleNames,
        primary_role: primary,
      };
      if (form.password) payload.password = form.password;
      if (editUser) await api.put(`/users/${editUser.id}`, payload);
      else await api.post('/users', payload);
      setShowPanel(false);
      fetchAll();
    } catch (err) { setFormError(err.response?.data?.message || 'فشل حفظ المستخدم'); }
    finally { setSaving(false); }
  };

  if (error)   return <div className="card" style={{ color: 'var(--danger)' }}>{error}</div>;

  const activeCount = users.filter(u => u.is_active).length;
  const adminCount  = users.filter(u => u.roles?.some(r => r.name.toLowerCase().includes('admin'))).length;

  // Skeleton rows while loading
  const SkeletonRows = () => (
    <>
      {[...Array(5)].map((_, i) => (
        <tr key={i} className="premium-tr" style={{ opacity: 1 - i * 0.15 }}>
          {/* الاسم */}
          <td className="premium-td">
            <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
              <div className="skeleton" style={{ width: '42px', height: '42px', borderRadius: '14px', flexShrink: 0 }} />
              <div style={{ display: 'flex', flexDirection: 'column', gap: '6px' }}>
                <div className="skeleton" style={{ width: '100px', height: '14px', borderRadius: '4px' }} />
                <div className="skeleton" style={{ width: '60px', height: '10px', borderRadius: '3px' }} />
              </div>
            </div>
          </td>
          
          {/* البريد الإلكتروني */}
          <td className="premium-td">
            <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
              <div className="skeleton" style={{ width: '13px', height: '13px', borderRadius: '3px', flexShrink: 0 }} />
              <div className="skeleton" style={{ width: '150px', height: '12px', borderRadius: '4px' }} />
            </div>
          </td>
          
          {/* الأدوار */}
          <td className="premium-td">
            <div className="skeleton" style={{ width: '80px', height: '22px', borderRadius: '8px' }} />
          </td>
          
          {/* الحالة */}
          <td className="premium-td">
            <div className="skeleton" style={{ width: '65px', height: '24px', borderRadius: '12px' }} />
          </td>
          
          {/* الإجراءات */}
          <td className="premium-td">
            <div className="skeleton" style={{ width: '64px', height: '32px', borderRadius: '8px' }} />
          </td>
        </tr>
      ))}
    </>
  );

  return (
    <div>
      <style>{`
        .skeleton {
          background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%) !important;
          background-size: 200% 100% !important;
          animation: premium-shimmer 0.75s linear infinite !important;
        }

        @keyframes premium-shimmer {
          0% { background-position: 200% 0; }
          100% { background-position: -200% 0; }
        }

        .premium-card {
          background: #ffffff;
          border-radius: 24px;
          border: 1px solid rgba(226, 232, 240, 0.8);
          box-shadow: 0 10px 30px rgba(0, 0, 0, 0.03);
          overflow: hidden;
          transition: all 0.3s ease;
        }
        
        .premium-table-wrapper {
          overflow-x: auto;
          cursor: grab;
          user-select: none;
          position: relative;
          width: 100%;
          scrollbar-width: thin;
          scrollbar-color: rgba(99, 102, 241, 0.3) transparent;
          padding-bottom: 8px;
        }
        
        .premium-table-wrapper.active {
          cursor: grabbing;
        }
        
        .premium-table-wrapper::-webkit-scrollbar {
          height: 6px;
        }
        
        .premium-table-wrapper::-webkit-scrollbar-track {
          background: transparent;
        }
        
        .premium-table-wrapper::-webkit-scrollbar-thumb {
          background: rgba(99, 102, 241, 0.2);
          border-radius: 10px;
          transition: background 0.2s ease;
        }
        
        .premium-table-wrapper:hover::-webkit-scrollbar-thumb {
          background: rgba(99, 102, 241, 0.4);
        }
        
        .premium-table {
          width: 100%;
          border-collapse: separate;
          border-spacing: 0 8px;
          margin-top: -8px;
          text-align: right;
        }
        
        .premium-table thead tr {
          background: linear-gradient(180deg, #f0f7ff 0%, #dbeafe 55%, #cfe8fc 100%);
        }
        
        .premium-table th {
          background: transparent;
          color: #1e3a8a;
          font-weight: 800;
          font-size: 13px;
          padding: 18px 24px;
          border-bottom: 2px solid #93c5fd;
          text-transform: uppercase;
          letter-spacing: 0.5px;
          border-radius: 0;
        }

        .premium-table th:first-child {
          border-top-right-radius: 12px;
          border-bottom-right-radius: 12px;
        }

        .premium-table th:last-child {
          border-top-left-radius: 12px;
          border-bottom-left-radius: 12px;
        }
        
        .premium-tr {
          background: #ffffff;
          transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .premium-tr:hover {
          background: linear-gradient(90deg, rgba(99, 102, 241, 0.02) 0%, rgba(139, 92, 246, 0.02) 100%);
          box-shadow: 0 5px 15px rgba(99, 102, 241, 0.05);
        }
        
        .premium-td {
          padding: 16px 24px;
          border-top: 1px solid rgba(241, 245, 249, 0.8);
          border-bottom: 1px solid rgba(241, 245, 249, 0.8);
          font-size: 14px;
          color: #1f2937;
        }
        
        .premium-td:first-child {
          border-left: 1px solid rgba(241, 245, 249, 0.8);
          border-top-left-radius: 16px;
          border-bottom-left-radius: 16px;
        }
        
        .premium-td:last-child {
          border-right: 1px solid rgba(241, 245, 249, 0.8);
          border-top-right-radius: 16px;
          border-bottom-right-radius: 16px;
        }
        
        .premium-avatar {
          width: 42px;
          height: 42px;
          border-radius: 14px;
          background: linear-gradient(135deg, #6366f1, #8b5cf6);
          color: #ffffff;
          display: flex;
          align-items: center;
          justify-content: center;
          font-weight: 800;
          font-size: 16px;
          box-shadow: 0 4px 12px rgba(99, 102, 241, 0.2);
          transition: all 0.3s ease;
        }
        
        .premium-tr:hover .premium-avatar {
          transform: scale(1.08) rotate(5deg);
          box-shadow: 0 6px 16px rgba(99, 102, 241, 0.3);
        }

        .role-badge {
          background: rgba(99, 102, 241, 0.08);
          color: #4f46e5;
          padding: 4px 10px;
          border-radius: 8px;
          font-size: 12px;
          font-weight: 800;
          display: inline-block;
          border: 1px solid rgba(99, 102, 241, 0.15);
        }

        .status-badge-active {
          background: rgba(16, 185, 129, 0.1);
          color: #059669;
          padding: 6px 14px;
          border-radius: 12px;
          font-size: 12px;
          font-weight: 800;
          border: 1px solid rgba(16, 185, 129, 0.2);
          display: inline-flex;
          align-items: center;
          gap: 6px;
          cursor: pointer;
          transition: all 0.2s ease;
        }

        .status-badge-active:hover {
          background: rgba(16, 185, 129, 0.18);
          transform: scale(1.05);
        }

        .status-badge-inactive {
          background: rgba(239, 68, 68, 0.1);
          color: #dc2626;
          padding: 6px 14px;
          border-radius: 12px;
          font-size: 12px;
          font-weight: 800;
          border: 1px solid rgba(239, 68, 68, 0.2);
          display: inline-flex;
          align-items: center;
          gap: 6px;
          cursor: pointer;
          transition: all 0.2s ease;
        }

        .status-badge-inactive:hover {
          background: rgba(239, 68, 68, 0.18);
          transform: scale(1.05);
        }

        .btn-edit-premium {
          background: linear-gradient(135deg, #6366f1, #4f46e5);
          color: #ffffff;
          border: none;
          padding: 8px 16px;
          border-radius: 12px;
          font-size: 12px;
          font-weight: 800;
          cursor: pointer;
          display: inline-flex;
          align-items: center;
          gap: 6px;
          box-shadow: 0 4px 10px rgba(99, 102, 241, 0.15);
          transition: all 0.2s ease;
        }

        .btn-edit-premium:hover {
          transform: translateY(-1px);
          box-shadow: 0 6px 14px rgba(99, 102, 241, 0.25);
          filter: brightness(1.05);
        }
      `}</style>

      <PageNavbar
        title="مستخدمو النظام"
        subtitle={`${users.length} مستخدم مسجل`}
        breadcrumbs={['الإعدادات', 'المستخدمين']}
        actions={<button ref={addBtnRef} className="btn-magic" onClick={openCreate}><Plus size={16} /> إضافة مستخدم</button>}
      />

      {/* Stats */}
      <div className="stats-grid">
        <StatCard label="إجمالي المستخدمين"   value={users.length}  color="#4338ca" icon={<Users size={22} />} />
        <StatCard label="المستخدمون النشطون"  value={activeCount}   color="#16a34a" icon={<ShieldCheck size={22} />} />
        <StatCard label="المسؤولون"           value={adminCount}    color="#0284c7" icon={<ShieldCheck size={22} />} />
      </div>

      {/* Table */}
      <div className="premium-card">
        {!loading && users.length === 0 ? (
          <div style={{ textAlign: 'center', padding: '60px 40px', color: 'var(--text-muted)' }}>لا يوجد مستخدمون</div>
        ) : (
          <div 
            ref={tableWrapperRef}
            className="premium-table-wrapper"
            onMouseDown={handleMouseDown}
            onMouseLeave={handleMouseLeave}
            onMouseUp={handleMouseUp}
            onMouseMove={handleMouseMove}
          >
            <table className="premium-table">
              <thead>
                <tr>
                  <th>الاسم</th>
                  <th>البريد الإلكتروني</th>
                  <th>الأدوار</th>
                  <th>الحالة</th>
                  <th>الإجراءات</th>
                </tr>
              </thead>
              <tbody>
                {loading ? <SkeletonRows /> : users.map((user) => {
                  const dash = dashboardRoleDisplayName(user);
                  return (
                  <tr key={user.id} className="premium-tr">
                    <td className="premium-td">
                      <div style={{ display: 'flex', alignItems: 'center', gap: '12px' }}>
                        <div className="premium-avatar">
                          {user.name?.charAt(0)?.toUpperCase()}
                        </div>
                        <div>
                          <div style={{ fontWeight: 800, fontSize: '15px', color: '#1e293b' }}>{user.name}</div>
                          <div style={{ fontSize: '11px', color: '#94a3b8', marginTop: '2px', fontWeight: 600 }}>مستخدم رقم #{user.id}</div>
                        </div>
                      </div>
                    </td>
                    <td className="premium-td" style={{ color: '#475569', fontSize: '13px', fontWeight: 600 }}>
                      <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                        <Mail size={13} style={{ color: '#94a3b8' }} />
                        {user.email}
                      </div>
                    </td>
                    <td className="premium-td">
                      {dash ? <span className="role-badge">{dash}</span> : <span style={{ color: '#94a3b8' }}>—</span>}
                      {(user.roles?.length || 0) > 1 && (
                        <div style={{ fontSize: '11px', color: '#94a3b8', marginTop: '6px', fontWeight: 600 }}>
                          الأدوار: {user.roles.map((r) => r.name).join('، ')}
                        </div>
                      )}
                    </td>
                    <td className="premium-td">
                      <button
                        onClick={() => handleToggleActive(user)}
                        className={user.is_active ? 'status-badge-active' : 'status-badge-inactive'}
                      >
                        <div style={{ width: '6px', height: '6px', borderRadius: '50%', backgroundColor: 'currentColor' }} />
                        {user.is_active ? 'نشط' : 'غير نشط'}
                      </button>
                    </td>
                    <td className="premium-td">
                      <button ref={editBtnRef} className="btn-edit-premium" onClick={() => openEdit(user)}>
                        تعديل
                      </button>
                    </td>
                  </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        )}
      </div>

      {/* ── Side Panel ── */}
      <SidePanel
        isOpen={showPanel}
        onClose={() => setShowPanel(false)}
        triggerRef={activeTriggerRef}
        variant="clean"
        width="500px"
        title={editUser ? 'تعديل المستخدم' : 'إضافة مستخدم جديد'}
        subtitle={editUser ? 'تحديث بيانات الحساب' : 'إنشاء حساب جديد في النظام'}
        icon={<Users />}
        accent="#6366f1"
        footer={
          <>
            <button type="button" className="btn-secondary" onClick={() => setShowPanel(false)} style={{ flex: 1 }}>
              إلغاء
            </button>
            <button
              form="user-form"
              type="submit"
              className="btn-magic"
              disabled={saving}
              style={{ flex: 2, display: 'flex', alignItems: 'center', justifyContent: 'center', gap: '8px', opacity: saving ? 0.65 : 1 }}
            >
              {saving
                ? <><Loader size={15} style={{ animation: 'spin 1s linear infinite' }} /> جاري الحفظ...</>
                : editUser ? '✓ حفظ التغييرات' : '+ إضافة المستخدم'}
            </button>
          </>
        }
      >
        {/* Error */}
        {formError && (
          <div style={{ backgroundColor: '#fef2f2', border: '1px solid #fecaca', color: '#dc2626', padding: '12px 14px', borderRadius: '12px', marginBottom: '20px', fontSize: '13px', fontWeight: 600, display: 'flex', alignItems: 'center', gap: '8px' }}>
            ⚠ {formError}
          </div>
        )}

        <form id="user-form" onSubmit={handleSubmit}>
          <div style={{ display: 'flex', flexDirection: 'column', gap: '18px' }}>

            {/* Avatar preview */}
            {form.name && (
              <div style={{ display: 'flex', justifyContent: 'center', marginBottom: '4px' }}>
                <div style={{ width: '64px', height: '64px', borderRadius: '50%', background: 'linear-gradient(135deg, #6366f1, #8b5cf6)', color: '#fff', display: 'flex', alignItems: 'center', justifyContent: 'center', fontWeight: 900, fontSize: '26px', boxShadow: '0 8px 20px rgba(99,102,241,0.3)' }}>
                  {form.name.charAt(0).toUpperCase()}
                </div>
              </div>
            )}

            {/* Name */}
            <div>
              <label style={LBL}>الاسم بالكامل *</label>
              <input
                className="input-field"
                style={{ marginBottom: 0 }}
                onFocus={e => e.target.style.borderColor = '#6366f1'}
                onBlur={e => e.target.style.borderColor = '#e2e8f0'}
                required
                value={form.name}
                onChange={e => setForm(p => ({ ...p, name: e.target.value }))}
                placeholder="أدخل الاسم الكامل"
              />
            </div>

            {/* Email */}
            <div>
              <label style={LBL}>البريد الإلكتروني *</label>
              <input
                type="email"
                className="input-field"
                style={{ marginBottom: 0 }}
                onFocus={e => e.target.style.borderColor = '#6366f1'}
                onBlur={e => e.target.style.borderColor = '#e2e8f0'}
                required
                value={form.email}
                onChange={e => setForm(p => ({ ...p, email: e.target.value }))}
                placeholder="email@example.com"
              />
            </div>

            {/* Password */}
            <div>
              <label style={LBL}>{editUser ? 'كلمة المرور (اتركها فارغة للإبقاء)' : 'كلمة المرور *'}</label>
              <input
                type="password"
                className="input-field"
                style={{ marginBottom: 0 }}
                onFocus={e => e.target.style.borderColor = '#6366f1'}
                onBlur={e => e.target.style.borderColor = '#e2e8f0'}
                required={!editUser}
                value={form.password}
                onChange={e => setForm(p => ({ ...p, password: e.target.value }))}
                placeholder="••••••••"
              />
            </div>

            {/* Roles (multi) */}
            <div>
              <label style={LBL}>الأدوار *</label>
              <p style={{ fontSize: '12px', color: '#64748b', margin: '0 0 10px' }}>يمكن اختيار أكثر من دور؛ صلاحيات كل الأدوار تُدمج للمستخدم.</p>
              <div style={{ display: 'flex', flexDirection: 'column', gap: '10px', padding: '12px 14px', border: '1px solid #e2e8f0', borderRadius: '12px', background: '#fafafa' }}>
                {roles.map((r) => (
                  <label key={r.id} style={{ display: 'flex', alignItems: 'center', gap: '10px', cursor: 'pointer', fontWeight: 600, fontSize: '14px' }}>
                    <input
                      type="checkbox"
                      checked={selectedRoleNames.includes(r.name)}
                      onChange={() => toggleRoleName(r.name)}
                    />
                    <span>{r.name}</span>
                  </label>
                ))}
              </div>
            </div>

            {selectedRoleNames.length > 1 && (
              <div>
                <label style={LBL}>الدور المعروض في الداشبورد *</label>
                <select
                  className="input-field"
                  style={{ marginBottom: 0 }}
                  value={primaryRoleName}
                  onChange={(e) => setPrimaryRoleName(e.target.value)}
                  onFocus={e => e.target.style.borderColor = '#6366f1'}
                  onBlur={e => e.target.style.borderColor = '#e2e8f0'}
                >
                  {selectedRoleNames.map((n) => (
                    <option key={n} value={n}>{n}</option>
                  ))}
                </select>
                <p style={{ fontSize: '12px', color: '#64748b', marginTop: '8px', marginBottom: 0 }}>
                  يحدد شكل الصفحة الرئيسية فقط؛ باقي الصلاحيات من كل الأدوار تبقى فعّالة.
                </p>
              </div>
            )}

            {/* Status */}
            <div>
              <label style={LBL}>حالة الحساب</label>
              <select
                className="input-field"
                style={{ marginBottom: 0 }}
                value={form.is_active ? 'true' : 'false'}
                onChange={e => setForm(p => ({ ...p, is_active: e.target.value === 'true' }))}
              >
                <option value="true">✓ نشط</option>
                <option value="false">○ غير نشط</option>
              </select>
            </div>

          </div>
        </form>
      </SidePanel>
    </div>
  );
};

const LBL = { fontSize: '12px', fontWeight: 700, display: 'block', marginBottom: '6px', color: '#374151' };

export default UsersManager;
