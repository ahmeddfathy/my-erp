import React, { useState, useEffect, useMemo } from 'react';
import { createPortal } from 'react-dom';
import {
  TrendingDown, Plus, Search, Edit, Trash2, X, Calendar,
  Filter, Building2, Briefcase, Megaphone, Truck, Package,
  Home, MoreHorizontal, RefreshCw, Settings, DollarSign,
  Monitor, Circle, Activity, Wrench, AlertCircle, ShoppingCart, Users
} from 'lucide-react';
import { PieChart, Pie, Cell, Tooltip as RechartsTooltip, ResponsiveContainer, BarChart, Bar, XAxis, YAxis, CartesianGrid } from 'recharts';
import api from '../../config/api';
import { useToast } from '../../components/ToastNotification';
import { useConfirm } from '../../components/ConfirmDialog';
import { useAuth } from '../01-foundation/app-shell-auth/AuthContext';
import { useOrdersRealTime } from '../../hooks/useOrdersRealTime';
import { useAccountingRealTime } from '../../hooks/useAccountingRealTime';

const ICONS = {
  home: <Home size={16} />,
  briefcase: <Briefcase size={16} />,
  megaphone: <Megaphone size={16} />,
  truck: <Truck size={16} />,
  package: <Package size={16} />,
  building: <Building2 size={16} />,
  more: <MoreHorizontal size={16} />,
  dollar: <DollarSign size={16} />,
  monitor: <Monitor size={16} />,
  activity: <Activity size={16} />,
  tool: <Wrench size={16} />,
  circle: <Circle size={16} />,
  shoppingCart: <ShoppingCart size={16} />,
  users: <Users size={16} />
};

const COLORS = [
  '#0284c7', // blue
  '#16a34a', // green
  '#dc2626', // red
  '#ea580c', // orange
  '#d97706', // yellow/amber
  '#7c3aed', // violet
  '#c026d3', // fuchsia
  '#475569', // slate
  '#0f766e', // teal
  '#b91c1c'  // dark red
];

const EMPTY_FORM = {
  category_id: '', sub_category: '', amount: '', description: '',
  store_id: '', expense_date: new Date().toISOString().slice(0, 10),
  cash_account_id: '',
};

const EMPTY_CAT_FORM = {
  name: '', color: '#0284c7', icon: 'circle'
};
const NEW_SUB_CATEGORY_VALUE = '__new_sub_category__';

const ExpensesManager = ({ isEmbedded = false, dateFrom = '', dateTo = '' }) => {
  const toast = useToast();
  const confirm = useConfirm();
  const { hasPermission, isAdmin } = useAuth();
  const canManage = isAdmin || hasPermission('accounting.manage');
  const [expenses, setExpenses] = useState([]);
  const [categories, setCategories] = useState([]);
  const [stores, setStores] = useState([]);
  const [cashAccounts, setCashAccounts] = useState([]);
  const [loading, setLoading] = useState(true);
  const [_summary, setSummary] = useState(null);  

  // Filters: period=all يعرض كل المصاريف (بدون حدود شهر)
  const [filterCategory, setFilterCategory] = useState('');
  const [periodMode, setPeriodMode] = useState('month'); // month | all | range
  const [filterMonth, setFilterMonth] = useState(() => {
    const d = new Date();
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`;
  });
  const [rangeFrom, setRangeFrom] = useState(() => new Date().toISOString().slice(0, 10));
  const [rangeTo, setRangeTo] = useState(() => new Date().toISOString().slice(0, 10));
  const [searchTerm, setSearchTerm] = useState('');

  // Modals
  const [showModal, setShowModal] = useState(false);
  const [form, setForm] = useState({ ...EMPTY_FORM });
  const [editId, setEditId] = useState(null);
  /** true when user chose «+ بند جديد…» so the text field shows before typing */
  const [subCategoryNewMode, setSubCategoryNewMode] = useState(false);

  const [showCatModal, setShowCatModal] = useState(false);
  const [catForm, setCatForm] = useState({ ...EMPTY_CAT_FORM });
  const [editCatId, setEditCatId] = useState(null);
  const [showCategoryEditor, setShowCategoryEditor] = useState(true);
  const [managedCategoryId, setManagedCategoryId] = useState(null);
  const [newCategoryItemName, setNewCategoryItemName] = useState('');

  const [saving, setSaving] = useState(false);
  const [savingCategoryItem, setSavingCategoryItem] = useState(false);
  const [persistingSubItem, setPersistingSubItem] = useState(false);
  const [modalError, setModalError] = useState('');

  const fetchAll = async () => {
    setLoading(true);
    try {
      let resolvedDateFrom = dateFrom || '';
      let resolvedDateTo = dateTo || '';
      
      const isOverridden = isEmbedded;

      if (!isOverridden) {
        if (periodMode === 'month') {
          const [y, m] = filterMonth.split('-');
          const yi = Number(y);
          const mi = Number(m); // 1–12 من حقل الشهر
          resolvedDateFrom = `${y}-${m}-01`;
          const lastDay = new Date(yi, mi, 0).getDate();
          resolvedDateTo = `${y}-${m}-${String(lastDay).padStart(2, '0')}`;
        } else if (periodMode === 'range') {
          resolvedDateFrom = rangeFrom;
          resolvedDateTo = rangeTo;
        } else if (periodMode === 'all') {
          resolvedDateFrom = '';
          resolvedDateTo = '';
        }
      }

      const params = new URLSearchParams();
      params.set('per_page', '2000');
      
      const shouldApplyDate = isOverridden ? (resolvedDateFrom && resolvedDateTo) : (periodMode !== 'all' && resolvedDateFrom && resolvedDateTo);
      if (shouldApplyDate) {
        params.set('date_from', resolvedDateFrom);
        params.set('date_to', resolvedDateTo);
      }

      // Primary: مصاريف + تصنيفات
      const [eRes, cRes] = await Promise.allSettled([
        api.get(`/accounting/expenses?${params.toString()}`),
        api.get(`/accounting/expense-categories?active_only=1`),
      ]);
      if (eRes.status === 'fulfilled') {
        const raw = eRes.value.data;
        const data = Array.isArray(raw?.data) ? raw.data : (Array.isArray(raw) ? raw : []);
        setExpenses(data);
      } else {
        setExpenses([]);
      }
      if (cRes.status === 'fulfilled') {
        const catData = cRes.value.data?.data ?? (Array.isArray(cRes.value.data) ? cRes.value.data : []);
        setCategories(catData);
      }
      setLoading(false);

      // Secondary: stores + summary (non-blocking)
      const sumUrl = (isEmbedded ? (!dateFrom && !dateTo) : periodMode === 'all')
        ? '/accounting/expenses/summary'
        : `/accounting/expenses/summary?date_from=${encodeURIComponent(resolvedDateFrom)}&date_to=${encodeURIComponent(resolvedDateTo)}`;
      Promise.allSettled([
        api.get('/stores'),
        api.get(sumUrl),
        api.get('/accounting/cash-accounts'),
      ]).then(([sRes, sumRes, cashRes]) => {
        if (sRes.status === 'fulfilled') setStores(sRes.value.data?.data ?? sRes.value.data ?? []);
        if (sumRes.status === 'fulfilled') setSummary(sumRes.value.data);
        if (cashRes.status === 'fulfilled') {
          const cashData = cashRes.value.data?.data ?? (Array.isArray(cashRes.value.data) ? cashRes.value.data : []);
          setCashAccounts(cashData);
        }
      });
    } catch { setLoading(false); }
  };

  // eslint-disable-next-line react-hooks/exhaustive-deps
  useEffect(() => { fetchAll(); }, [filterMonth, periodMode, rangeFrom, rangeTo, dateFrom, dateTo]);

  // ✅ Real-Time: refresh لما يتغيّر أوردر/تحصيل/مصروف
  const debouncedRefresh = React.useCallback(() => {
    if (debouncedRefresh._t) clearTimeout(debouncedRefresh._t);
    debouncedRefresh._t = setTimeout(() => fetchAll(), 1500);
  // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  useOrdersRealTime({
    onStatusChange: debouncedRefresh,
  });
  useAccountingRealTime({
    onPaymentReceived: debouncedRefresh,
    onExpenseChanged:  debouncedRefresh,
  });

  useEffect(() => {
    if (!showCatModal && !showModal) return;
    const prev = document.body.style.overflow;
    document.body.style.overflow = 'hidden';
    return () => {
      document.body.style.overflow = prev;
    };
  }, [showCatModal, showModal]);

  useEffect(() => {
    if (!showCatModal && !showModal) return;
    const onKey = (e) => {
      if (e.key !== 'Escape') return;
      if (showCatModal) setShowCatModal(false);
      else if (showModal) setShowModal(false);
    };
    document.addEventListener('keydown', onKey);
    return () => document.removeEventListener('keydown', onKey);
  }, [showCatModal, showModal]);

  const refreshCategories = async () => {
    const res = await api.get('/accounting/expense-categories?active_only=1');
    const rows = res.data?.data ?? (Array.isArray(res.data) ? res.data : []);
    setCategories(rows);
    if (rows.length === 0) {
      setManagedCategoryId(null);
      return;
    }
    setManagedCategoryId((current) => {
      if (current && rows.some((c) => String(c.id) === String(current))) return current;
      return rows[0].id;
    });
  };

  // ── Expenses handlers ──
  const openCreate = () => {
    setEditId(null);
    setSubCategoryNewMode(false);
    setForm({ ...EMPTY_FORM });
    setModalError('');
    setShowModal(true);
  };

  const openEdit = (item) => {
    setEditId(item.id);
    const cat = categories.find((c) => String(c.id) === String(item.category_id));
    const items = (cat?.items || []).map((i) => String(i.name || '').trim()).filter(Boolean);
    const sub = String(item.sub_category || '').trim();
    setSubCategoryNewMode(Boolean(sub && !items.includes(sub)));
    setForm({
      category_id: item.category_id || '',
      sub_category: item.sub_category || '',
      amount: item.amount,
      description: item.description || '',
      store_id: item.store_id || '',
      expense_date: item.expense_date ? item.expense_date.slice(0, 10) : new Date().toISOString().slice(0, 10),
      cash_account_id: item.cash_account_id ? String(item.cash_account_id) : '',
    });
    setModalError('');
    setShowModal(true);
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    if (!form.category_id) {
       setModalError('الرجاء اختيار تصنيف');
       return;
    }
    setSaving(true);
    setModalError('');
    try {
      const normalizedSubCategory = String(form.sub_category || '').trim();
      if (
        form.category_id
        && normalizedSubCategory
        && !selectedCategoryItems.includes(normalizedSubCategory)
      ) {
        await api.post(`/accounting/expense-categories/${form.category_id}/items`, { name: normalizedSubCategory });
      }

      const payload = {
        ...form,
        store_id: form.store_id || null,
        sub_category: normalizedSubCategory || null,
        cash_account_id: form.cash_account_id ? Number(form.cash_account_id) : null,
      };
      if (editId) await api.put(`/accounting/expenses/${editId}`, payload);
      else await api.post('/accounting/expenses', payload);
      setShowModal(false);
      toast.success(editId ? 'تم تعديل المصروف' : 'تم تسجيل المصروف بنجاح');
      fetchAll();
      await refreshCategories();
    } catch (err) {
      setModalError(err.response?.data?.message || 'فشل الحفظ — تأكد من ملء جميع الحقول المطلوبة');
    } finally { setSaving(false); }
  };

  const handleDelete = async (id) => {
    const ok = await confirm({ title: 'حذف المصروف', message: 'هل أنت متأكد من حذف هذا المصروف؟', type: 'danger' });
    if (!ok) return;
    try {
      await api.delete(`/accounting/expenses/${id}`);
      toast.success('تم حذف المصروف');
      fetchAll();
    } catch { toast.error('فشل الحذف'); }
  };

  // ── Categories handlers ──
  const openCatModal = () => {
    setShowCatModal(true);
    setShowCategoryEditor(true);
    setCatForm({ ...EMPTY_CAT_FORM });
    setEditCatId(null);
    setNewCategoryItemName('');
    if (categories.length > 0) {
      setManagedCategoryId(categories[0].id);
    }
  };

  const saveCategory = async (e) => {
    e.preventDefault();
    setSaving(true);
    try {
      if (editCatId) await api.put(`/accounting/expense-categories/${editCatId}`, catForm);
      else await api.post('/accounting/expense-categories', catForm);
      
      setCatForm({ ...EMPTY_CAT_FORM });
      setEditCatId(null);
      await refreshCategories();
    } catch (err) {
      toast.error(err.response?.data?.message || 'فشل حفظ الفئة');
    } finally { setSaving(false); }
  };

  const deleteCategory = async (id) => {
    const ok = await confirm({ title: 'حذف التصنيف', message: 'هل أنت متأكد من حذف هذا التصنيف؟', type: 'danger' });
    if (!ok) return;
    try {
      await api.delete(`/accounting/expense-categories/${id}`);
      await refreshCategories();
    } catch { toast.error('فشل الحذف'); }
  };

  const addCategoryItem = async () => {
    if (!managedCategoryId) return;
    const name = String(newCategoryItemName || '').trim();
    if (!name) return;
    setSavingCategoryItem(true);
    try {
      await api.post(`/accounting/expense-categories/${managedCategoryId}/items`, { name });
      setNewCategoryItemName('');
      await refreshCategories();
      toast.success('تم إضافة البند');
    } catch (err) {
      toast.error(err.response?.data?.message || 'فشل إضافة البند');
    } finally {
      setSavingCategoryItem(false);
    }
  };

  /** حفظ بند فرعي في التصنيف الحالي مباشرة من نموذج المصروف */
  const persistSubCategoryFromExpenseForm = async () => {
    if (!form.category_id) {
      toast.error('اختر التصنيف الرئيسي أولاً');
      return;
    }
    if (!canManage) {
      toast.error('صلاحية «إدارة المحاسبة» مطلوبة لإضافة بند للتصنيف.');
      return;
    }
    const name = String(form.sub_category || '').trim();
    if (!name) {
      toast.error('اكتب اسم البند أولاً');
      return;
    }
    if (selectedCategoryItems.includes(name)) {
      toast.info('هذا البند موجود بالفعل في القائمة');
      setSubCategoryNewMode(false);
      return;
    }
    setPersistingSubItem(true);
    try {
      await api.post(`/accounting/expense-categories/${form.category_id}/items`, { name });
      await refreshCategories();
      setSubCategoryNewMode(false);
      setForm((p) => ({ ...p, sub_category: name }));
      toast.success('تمت إضافة البند إلى التصنيف');
    } catch (err) {
      toast.error(err.response?.data?.message || 'تعذر حفظ البند');
    } finally {
      setPersistingSubItem(false);
    }
  };

  const removeCategoryItem = async (categoryId, itemId) => {
    const ok = await confirm({ title: 'حذف البند', message: 'هل أنت متأكد من حذف هذا البند؟', type: 'danger' });
    if (!ok) return;
    setSavingCategoryItem(true);
    try {
      await api.delete(`/accounting/expense-categories/${categoryId}/items/${itemId}`);
      await refreshCategories();
      toast.success('تم حذف البند');
    } catch (err) {
      toast.error(err.response?.data?.message || 'فشل حذف البند');
    } finally {
      setSavingCategoryItem(false);
    }
  };

  /** صفوف مصاريف للعرض والتصفية */
  const mergedOutflowRows = useMemo(() => {
    const rows = [];
    expenses.forEach((e) => {
      rows.push({
        ...e,
        _rowType: 'expense',
        _sortAt: e.expense_date || e.created_at,
      });
    });
    rows.sort((a, b) => new Date(b._sortAt) - new Date(a._sortAt));
    return rows;
  }, [expenses]);

  // ── Derived Stats ──
  const filteredExpenses = useMemo(() => {
    let result = mergedOutflowRows;
    if (filterCategory) {
      result = result.filter(
        (e) => e._rowType === 'expense' && String(e.category_id) === String(filterCategory),
      );
    }
    if (searchTerm) {
      const s = searchTerm.toLowerCase();
      result = result.filter((e) => {
        const catName = (categories.find((c) => String(c.id) === String(e.category_id))?.name || '').toLowerCase();
        return (
          (e.description || '').toLowerCase().includes(s) ||
          (e.sub_category || '').toLowerCase().includes(s) ||
          catName.includes(s)
        );
      });
    }
    return result;
  }, [mergedOutflowRows, filterCategory, searchTerm, categories]);

  const totalExpenses = useMemo(() =>
    filteredExpenses.reduce((sum, e) => sum + parseFloat(e.amount || 0), 0), [filteredExpenses]);

  const byCategory = useMemo(() => {
    const map = {};
    expenses.forEach((e) => {
      const catId = e.category_id || 'unassigned';
      if (!map[catId]) map[catId] = 0;
      map[catId] += parseFloat(e.amount || 0);
    });
    return Object.entries(map).sort((a, b) => b[1] - a[1]);
  }, [expenses]);

  const periodDescription = useMemo(() => {
    if (isEmbedded) {
      if (!dateFrom && !dateTo) return 'كل الفترات';
      if (dateFrom && dateTo) {
        const [y1, m1, d1] = dateFrom.split('-');
        const [y2, m2, d2] = dateTo.split('-');
        if (d1 === '01') {
          const lastDay = new Date(Number(y1), Number(m1), 0).getDate();
          if (Number(d2) === lastDay && y1 === y2 && m1 === m2) {
            return new Date(Number(y1), Number(m1) - 1, 1).toLocaleDateString('ar-EG', { month: 'long', year: 'numeric' });
          }
        }
        return `من ${dateFrom} إلى ${dateTo}`;
      }
      return '';
    }
    if (periodMode === 'all') return 'كل الفترات';
    if (periodMode === 'range') return `من ${rangeFrom} إلى ${rangeTo}`;
    const [y, m] = filterMonth.split('-');
    return new Date(Number(y), Number(m) - 1, 1).toLocaleDateString('ar-EG', { month: 'long', year: 'numeric' });
  }, [isEmbedded, dateFrom, dateTo, periodMode, filterMonth, rangeFrom, rangeTo]);

  const monthLabel = periodDescription;
  const selectedCategoryForExpense = useMemo(
    () => categories.find((c) => String(c.id) === String(form.category_id)) || null,
    [categories, form.category_id],
  );

  const selectedCategoryItems = useMemo(
    () => (selectedCategoryForExpense?.items || []).map((item) => String(item.name || '').trim()).filter(Boolean),
    [selectedCategoryForExpense],
  );

  const selectedSubCategoryOption = useMemo(() => {
    if (subCategoryNewMode) return NEW_SUB_CATEGORY_VALUE;
    const current = String(form.sub_category || '').trim();
    if (!current) return '';
    return selectedCategoryItems.includes(current) ? current : NEW_SUB_CATEGORY_VALUE;
  }, [form.sub_category, selectedCategoryItems, subCategoryNewMode]);

  const managedCategory = useMemo(
    () => categories.find((c) => String(c.id) === String(managedCategoryId)) || null,
    [categories, managedCategoryId],
  );

  const chartData = useMemo(() => {
    return byCategory.map(([catId, total]) => {
      const cat = categories.find((c) => String(c.id) === String(catId));
      return {
        name: cat?.name || 'غير مصنف',
        value: total,
        color: cat?.color || '#94a3b8',
      };
    });
  }, [byCategory, categories]);

  const chartTotalForPeriod = useMemo(
    () => chartData.reduce((s, e) => s + parseFloat(e.value || 0), 0),
    [chartData],
  );

  // ── KPI cards from summary ──
  const kpiCards = [
    {
      label: filterCategory ? 'إجمالي فئة محددة' : (periodMode === 'all' ? 'إجمالي المصاريف' : 'إجمالي مصاريف الفترة'),
      value: totalExpenses,
      color: '#dc2626',
      icon: <TrendingDown size={20} />,
    },
    ...byCategory.slice(0, 3).map(([catId, total]) => {
      const cat = categories.find(c => String(c.id) === String(catId));
      return {
        label: cat?.name || 'غير منصف',
        value: total,
        color: cat?.color || '#64748b',
        icon: cat?.icon ? ICONS[cat.icon] : <MoreHorizontal size={20} />,
      };
    }),
  ];

  return (
    <div style={{ display: 'flex', flexDirection: 'column', gap: '20px' }}>

      {/* ── Category Management Modal ── */}
      {showCatModal && createPortal(
        <>
          <div role="presentation" aria-hidden onClick={() => setShowCatModal(false)} style={MODAL_BACKDROP} />
          <div
            className="hide-scrollbar"
            role="dialog"
            aria-modal="true"
            aria-labelledby="expenses-cat-modal-title"
            onClick={(e) => e.stopPropagation()}
            style={{ ...MODAL_PANEL, width: 'min(1040px, calc(100vw - 32px))' }}
          >
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '14px' }}>
              <h3 id="expenses-cat-modal-title" style={{ margin: 0, fontWeight: 700 }}>إدارة تصنيفات المصاريف</h3>
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                <button
                  type="button"
                  className="btn btn-secondary"
                  style={{ padding: '6px 10px', fontSize: '12px' }}
                  onClick={() => setShowCategoryEditor((v) => !v)}
                >
                  {showCategoryEditor ? 'إخفاء إضافة تصنيف' : 'إظهار إضافة تصنيف'}
                </button>
                <button onClick={() => setShowCatModal(false)} style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#888' }}><X size={20} /></button>
              </div>
            </div>
            
            <div style={{ display: 'flex', gap: '14px', alignItems: 'stretch' }}>
              {showCategoryEditor && (
              <div style={{ width: '320px', backgroundColor: '#f8fafc', padding: '16px', borderRadius: '12px', border: '1px solid #e2e8f0' }}>
                <h4 style={{ margin: '0 0 16px', fontSize: '14px', color: '#475569' }}>{editCatId ? 'تعديل التصنيف' : 'إضافة تصنيف جديد'}</h4>
                <form onSubmit={saveCategory}>
                  <label style={LBL}>اسم التصنيف</label>
                  <input className="input-field" required value={catForm.name} onChange={e => setCatForm(p => ({ ...p, name: e.target.value }))} />
                  
                  <label style={LBL}>اللون</label>
                  <div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap', marginBottom: '12px' }}>
                    {COLORS.map(c => (
                      <button key={c} type="button" onClick={() => setCatForm(p => ({...p, color: c}))}
                        style={{
                          width: '32px', height: '32px', borderRadius: '50%', backgroundColor: c, border: catForm.color === c ? '3px solid #1e293b' : 'none', cursor: 'pointer'
                        }}
                      />
                    ))}
                  </div>

                  <label style={LBL}>الأيقونة</label>
                  <div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap', marginBottom: '16px' }}>
                    {Object.keys(ICONS).map(iconName => (
                      <button key={iconName} type="button" onClick={() => setCatForm(p => ({...p, icon: iconName}))}
                        style={{
                          padding: '8px', borderRadius: '8px', cursor: 'pointer',
                          backgroundColor: catForm.icon === iconName ? `${catForm.color}20` : '#fff',
                          color: catForm.icon === iconName ? catForm.color : '#64748b',
                          border: `1px solid ${catForm.icon === iconName ? catForm.color : '#e2e8f0'}`
                        }}
                      >
                        {ICONS[iconName]}
                      </button>
                    ))}
                  </div>

                  <div style={{ display: 'flex', gap: '8px' }}>
                    <button type="submit" className="btn" disabled={saving || !catForm.name} style={{ flex: 1 }}>{editCatId ? 'حفظ' : 'إضافة'}</button>
                    {editCatId && <button type="button" className="btn btn-secondary" onClick={() => { setEditCatId(null); setCatForm({...EMPTY_CAT_FORM}); }}>إلغاء</button>}
                  </div>
                </form>
              </div>
              )}

              {/* List */}
              <div className="hide-scrollbar" style={{ flex: showCategoryEditor ? '0.95' : '0.8', maxHeight: '520px', overflowY: 'auto' }}>
                {categories.length === 0 ? (
                  <div style={{ padding: '20px', textAlign: 'center', color: '#94a3b8' }}>لا توجد تصنيفات، أضف واحد الآن.</div>
                ) : (
                  <div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
                    {categories.map(c => (
                      <div
                        key={c.id}
                        onClick={() => setManagedCategoryId(c.id)}
                        style={{
                          display: 'flex',
                          alignItems: 'center',
                          justifyContent: 'space-between',
                          padding: '12px',
                          border: String(managedCategoryId) === String(c.id) ? `2px solid ${c.color || '#0284c7'}` : '1px solid #e2e8f0',
                          borderRadius: '8px',
                          backgroundColor: String(managedCategoryId) === String(c.id) ? `${c.color || '#0284c7'}12` : '#fff',
                          cursor: 'pointer',
                        }}
                      >
                        <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                          <span style={{ color: c.color }}>{ICONS[c.icon] || ICONS.circle}</span>
                          <span style={{ fontWeight: 600, fontSize: '14px', color: '#1e293b' }}>{c.name}</span>
                        </div>
                        <div style={{ display: 'flex', gap: '4px' }}>
                          <button className="btn btn-secondary" style={{ padding: '4px 8px' }} onClick={(e) => { e.stopPropagation(); setShowCategoryEditor(true); setEditCatId(c.id); setCatForm({ name: c.name, color: c.color, icon: c.icon }); }}>
                            <Edit size={14} />
                          </button>
                          <button className="btn btn-secondary" style={{ padding: '4px 8px', color: '#dc2626' }} onClick={(e) => { e.stopPropagation(); deleteCategory(c.id); }}>
                            <Trash2 size={14} />
                          </button>
                        </div>
                      </div>
                    ))}
                  </div>
                )}
              </div>

              <div style={{ flex: '1.15', backgroundColor: '#f8fafc', padding: '16px', borderRadius: '12px', border: '1px solid #e2e8f0', minHeight: '520px' }}>
                {managedCategory ? (
                  <>
                    <h4 style={{ margin: '0 0 10px', fontSize: '14px', color: '#334155' }}>بنود التصنيف: {managedCategory.name}</h4>
                    <div style={{ display: 'flex', gap: '8px', marginBottom: '10px' }}>
                      <input
                        className="input-field"
                        style={{ margin: 0, flex: 1 }}
                        value={newCategoryItemName}
                        onChange={(e) => setNewCategoryItemName(e.target.value)}
                        placeholder="اكتب بند جديد مثل: إيجار محل"
                      />
                      <button type="button" className="btn" onClick={addCategoryItem} disabled={savingCategoryItem || !newCategoryItemName.trim()}>
                        إضافة
                      </button>
                    </div>
                    <div style={{ display: 'flex', flexWrap: 'wrap', gap: '6px', alignContent: 'flex-start' }}>
                      {(managedCategory.items || []).length === 0 ? (
                        <span style={{ fontSize: '12px', color: '#94a3b8' }}>لا توجد بنود لهذا التصنيف حتى الآن.</span>
                      ) : (managedCategory.items || []).map((item) => (
                        <span
                          key={item.id}
                          style={{
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '6px',
                            padding: '5px 8px',
                            borderRadius: '999px',
                            background: '#fff',
                            border: '1px solid #e2e8f0',
                            fontSize: '12px',
                            fontWeight: 600,
                            color: '#334155',
                          }}
                        >
                          {item.name}
                          <button
                            type="button"
                            onClick={() => removeCategoryItem(managedCategory.id, item.id)}
                            style={{ border: 'none', background: 'none', color: '#dc2626', cursor: 'pointer', padding: 0, lineHeight: 1 }}
                            title="حذف البند"
                          >
                            <X size={12} />
                          </button>
                        </span>
                      ))}
                    </div>
                  </>
                ) : (
                  <div style={{ color: '#94a3b8', fontSize: '13px' }}>اختار تصنيف من القائمة علشان تدير بنوده.</div>
                )}
              </div>
            </div>
          </div>
        </>,
        document.body,
      )}

      {/* ── Create/Edit Expense Modal ── */}
      {showModal && createPortal(
        <>
          <div role="presentation" aria-hidden onClick={() => setShowModal(false)} style={MODAL_BACKDROP} />
          <div
            className="hide-scrollbar"
            role="dialog"
            aria-modal="true"
            aria-labelledby="expenses-form-modal-title"
            onClick={(e) => e.stopPropagation()}
            style={{ ...MODAL_PANEL, width: 'min(600px, calc(100vw - 32px))' }}
          >
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '20px' }}>
              <h3 id="expenses-form-modal-title" style={{ margin: 0, fontWeight: 700 }}>{editId ? 'تعديل مصروف' : 'تسجيل مصروف جديد'}</h3>
              <button onClick={() => setShowModal(false)} style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#888' }}><X size={20} /></button>
            </div>
            {modalError && <div style={ERR}>{modalError}</div>}
            <form onSubmit={handleSubmit}>
              {/* Category */}
              <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-end', marginBottom: '4px' }}>
                <label style={{ ...LBL, marginBottom: 0 }}>التصنيف *</label>
                <button type="button" onClick={() => {setShowModal(false); openCatModal();}} style={{ border: 'none', background: 'none', color: 'var(--primary)', cursor: 'pointer', fontSize: '12px', fontWeight: 600 }}>إدارة التصنيفات</button>
              </div>
              <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(130px, 1fr))', gap: '8px', marginBottom: '12px' }}>
                {categories.map(cat => (
                  <button
                    key={cat.id}
                    type="button"
                    onClick={() => {
                      setSubCategoryNewMode(false);
                      setForm((p) => ({ ...p, category_id: cat.id, sub_category: '' }));
                    }}
                    style={{
                      padding: '10px 12px', borderRadius: '10px', border: '2px solid',
                      borderColor: String(form.category_id) === String(cat.id) ? cat.color : '#e2e8f0',
                      backgroundColor: String(form.category_id) === String(cat.id) ? `${cat.color}15` : '#fff',
                      color: String(form.category_id) === String(cat.id) ? cat.color : '#64748b',
                      cursor: 'pointer', display: 'flex', alignItems: 'center', gap: '6px',
                      fontWeight: String(form.category_id) === String(cat.id) ? 700 : 500, fontSize: '13px',
                      transition: 'all 0.2s',
                    }}
                  >
                    {ICONS[cat.icon] || ICONS.circle} {cat.name}
                  </button>
                ))}
                {categories.length === 0 && (
                  <div style={{ fontSize: '13px', color: '#dc2626', gridColumn: '1 / -1' }}>لا توجد تصنيفات! يرجى إضافة تصنيف أولاً.</div>
                )}
              </div>

              <label style={LBL}>تصنيف فرعي (اختياري)</label>
              <select
                className="input-field"
                value={selectedSubCategoryOption}
                onChange={(e) => {
                  const value = e.target.value;
                  if (value === NEW_SUB_CATEGORY_VALUE) {
                    setSubCategoryNewMode(true);
                    setForm((p) => ({ ...p, sub_category: '' }));
                    return;
                  }
                  setSubCategoryNewMode(false);
                  if (value === '') {
                    setForm((p) => ({ ...p, sub_category: '' }));
                    return;
                  }
                  setForm((p) => ({ ...p, sub_category: value }));
                }}
              >
                <option value="">— بدون —</option>
                {selectedCategoryItems.map((itemName) => (
                  <option key={itemName} value={itemName}>{itemName}</option>
                ))}
                <option value={NEW_SUB_CATEGORY_VALUE} disabled={!form.category_id}>
                  {form.category_id ? '+ بند جديد...' : '+ بند جديد (اختر تصنيفاً أولاً)'}
                </option>
              </select>
              {selectedSubCategoryOption === NEW_SUB_CATEGORY_VALUE && (
                <>
                  <input
                    className="input-field"
                    value={form.sub_category}
                    onChange={e => setForm((p) => ({ ...p, sub_category: e.target.value }))}
                    placeholder="اكتب بند جديد..."
                  />
                  <div style={{ marginTop: '10px', display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: '10px' }}>
                    {canManage && form.category_id && (
                      <button
                        type="button"
                        className="btn-secondary"
                        disabled={persistingSubItem || !String(form.sub_category || '').trim()}
                        onClick={persistSubCategoryFromExpenseForm}
                        style={{ fontSize: '13px', fontWeight: 700 }}
                      >
                        {persistingSubItem ? 'جاري الحفظ...' : '✓ حفظ البند في التصنيف'}
                      </button>
                    )}
                    <span style={{ fontSize: '12px', color: '#64748b', lineHeight: 1.5 }}>
                      {canManage
                        ? 'يمكن ترك هذا الزر: يُضاف البند تلقائياً مع «تسجيل المصروف» إذا كان اسماً جديداً.'
                        : 'بدون صلاحية الإدارة: يُسجَّل البند على المصروف فقط، ولن يُضاف للقائمة الدائمة.'}
                    </span>
                  </div>
                </>
              )}

              <label style={LBL}>محفظة الدفع (اختياري)</label>
              <select
                className="input-field"
                value={form.cash_account_id}
                onChange={e => setForm(p => ({ ...p, cash_account_id: e.target.value }))}
              >
                <option value="">— بدون ربط محفظة —</option>
                {cashAccounts.map(a => (
                  <option key={a.id} value={a.id}>{a.name}</option>
                ))}
              </select>

              {/* Amount + Date */}
              <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '12px' }}>
                <div>
                  <label style={LBL}>المبلغ (EGP) *</label>
                  <input type="number" className="input-field" style={{ marginBottom: 0 }} required min="0" step="0.01"
                    value={form.amount} onChange={e => setForm(p => ({ ...p, amount: e.target.value }))} placeholder="0.00" />
                </div>
                <div>
                  <label style={LBL}>تاريخ المصروف *</label>
                  <input type="date" className="input-field" style={{ marginBottom: 0 }} required
                    value={form.expense_date} onChange={e => setForm(p => ({ ...p, expense_date: e.target.value }))} />
                </div>
              </div>

              {/* Store */}
              {stores.length > 0 && (
                <>
                  <label style={LBL}>مرتبط بمتجر</label>
                  <select className="input-field" value={form.store_id} onChange={e => setForm(p => ({ ...p, store_id: e.target.value }))}>
                    <option value="">-- عام (غير مرتبط) --</option>
                    {stores.map(s => <option key={s.id} value={s.id}>{s.name}</option>)}
                  </select>
                </>
              )}

              {/* Description */}
              <label style={LBL}>الوصف / الملاحظات *</label>
              <textarea className="input-field" rows={3} required
                value={form.description} onChange={e => setForm(p => ({ ...p, description: e.target.value }))}
                placeholder="مثال: إيجار المكتب لشهر أبريل 2026"
                style={{ resize: 'vertical' }} />

              <div style={{ display: 'flex', gap: '8px', justifyContent: 'flex-end', marginTop: '20px' }}>
                <button type="button" className="btn btn-secondary" onClick={() => setShowModal(false)}>إلغاء</button>
                <button type="submit" className="btn" disabled={saving || !form.category_id}>
                  {saving ? 'جاري الحفظ...' : editId ? 'حفظ التعديلات' : 'تسجيل المصروف'}
                </button>
              </div>
            </form>
          </div>
        </>,
        document.body,
      )}

      {/* ── Header ── */}
      {!isEmbedded && (
        <div className="card" style={{ marginBottom: '0', padding: '16px 24px', display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
          <div>
            <h2 style={{ margin: 0, fontSize: '1.875rem', fontWeight: 800, color: '#1e293b' }}>إدارة المصاريف</h2>
            <p style={{ margin: '4px 0 0', color: 'var(--text-muted)', fontSize: '14px', fontWeight: 600 }}>
              عرض وتصفية المصاريف — <strong style={{ color: '#334155' }}>{monthLabel}</strong>
              {periodMode === 'month' && (
                <span> — إن لم تظهر بيانات، جرّب «كل الفترات» من شريط التصفية.</span>
              )}
            </p>

          </div>
          <div style={{ display: 'flex', gap: '8px' }}>
            {canManage && (
            <button className="btn btn-secondary" onClick={openCatModal} style={{ display: 'inline-flex', alignItems: 'center', gap: '8px' }}>
              <Settings size={16} />
              التصنيفات
            </button>
            )}
            {canManage && (
            <button className="btn" onClick={openCreate} style={{ display: 'inline-flex', alignItems: 'center', gap: '8px' }}>
              <Plus size={16} strokeWidth={2.5} />
              تسجيل مصروف
            </button>
            )}
          </div>
        </div>
      )}

      {/* ── Filters bar — تحت العنوان مباشرة ── */}
      <div className="card" style={{ padding: '16px 20px', marginBottom: '0' }}>
        <div style={{ fontSize: '13px', fontWeight: 800, color: '#334155', marginBottom: '14px', display: 'flex', flexWrap: 'wrap', alignItems: 'center', justifyContent: 'space-between', gap: '10px' }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
            <span style={{ display: 'inline-flex', alignItems: 'center', gap: '6px' }}>
              <Filter size={18} color="#64748b" />
              تصفية النتائج
            </span>
            <span style={{ fontWeight: 600, color: '#64748b', fontSize: '12px' }}>
              الفترة المعروضة: {periodDescription}
            </span>
          </div>
          {isEmbedded && canManage && (
            <div style={{ display: 'flex', gap: '8px' }}>
              <button type="button" className="btn btn-secondary" onClick={openCatModal} style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', padding: '8px 14px', fontSize: '13px' }}>
                <Settings size={16} />
                التصنيفات
              </button>
              <button type="button" className="btn" onClick={openCreate} style={{ display: 'inline-flex', alignItems: 'center', gap: '8px', padding: '8px 14px', fontSize: '13px' }}>
                <Plus size={16} strokeWidth={2.5} />
                تسجيل مصروف
              </button>
            </div>
          )}
        </div>
        <div style={{ display: 'flex', gap: '12px', flexWrap: 'wrap', alignItems: 'flex-end' }}>
          {!isEmbedded && (
            <>
              <div style={{ display: 'flex', flexDirection: 'column', gap: '4px', minWidth: '150px' }}>
                <span style={{ fontSize: '11px', fontWeight: 700, color: '#64748b' }}>نوع الفترة</span>
                <select className="input-field" style={{ margin: 0 }} value={periodMode} onChange={(e) => setPeriodMode(e.target.value)}>
                  <option value="month">شهر محدد</option>
                  <option value="range">من تاريخ إلى تاريخ</option>
                  <option value="all">كل الفترات</option>
                </select>
              </div>
              {periodMode === 'month' && (
                <div style={{ display: 'flex', flexDirection: 'column', gap: '4px' }}>
                  <span style={{ fontSize: '11px', fontWeight: 700, color: '#64748b' }}>الشهر</span>
                  <div style={{ display: 'flex', alignItems: 'center', gap: '6px' }}>
                    <Calendar size={16} color="#64748b" />
                    <input type="month" className="input-field" style={{ margin: 0, width: '180px' }}
                      value={filterMonth} onChange={(e) => setFilterMonth(e.target.value)} />
                  </div>
                </div>
              )}
              {periodMode === 'range' && (
                <>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: '4px' }}>
                    <span style={{ fontSize: '11px', fontWeight: 700, color: '#64748b' }}>من</span>
                    <input type="date" className="input-field" style={{ margin: 0 }} value={rangeFrom} onChange={(e) => setRangeFrom(e.target.value)} />
                  </div>
                  <div style={{ display: 'flex', flexDirection: 'column', gap: '4px' }}>
                    <span style={{ fontSize: '11px', fontWeight: 700, color: '#64748b' }}>إلى</span>
                    <input type="date" className="input-field" style={{ margin: 0 }} value={rangeTo} onChange={(e) => setRangeTo(e.target.value)} />
                  </div>
                </>
              )}
            </>
          )}
          <div style={{ position: 'relative', flex: '1', minWidth: '200px' }}>
            <Search size={16} style={{ position: 'absolute', left: '12px', top: '12px', color: 'var(--text-muted)' }} />
            <input type="text" placeholder="بحث: الوصف، التصنيف، أو اسم الفئة..."
              value={searchTerm} onChange={(e) => setSearchTerm(e.target.value)} className="input-field" style={{ paddingLeft: '36px', marginBottom: 0 }} />
          </div>
          <div style={{ display: 'flex', flexDirection: 'column', gap: '4px' }}>
            <span style={{ fontSize: '11px', fontWeight: 700, color: '#64748b' }}>التصنيف</span>
            <select className="input-field" style={{ margin: 0, minWidth: '160px' }}
              value={filterCategory} onChange={(e) => setFilterCategory(e.target.value)}>
              <option value="">كل التصنيفات</option>
              {categories.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
            </select>
          </div>
          <button type="button" className="btn btn-secondary" onClick={fetchAll} style={{ display: 'inline-flex', alignItems: 'center', gap: '6px', fontSize: '13px' }}>
            <RefreshCw size={14} /> تحديث القائمة
          </button>
        </div>
      </div>

      {/* ── KPI Cards ── */}
      <div className="card" style={{ padding: '16px', marginBottom: '24px' }}>
        <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fit, minmax(240px, 1fr))', gap: '16px' }}>
          {kpiCards.map((c, i) => (
            <div key={i} style={{
              backgroundColor: `${c.color}10`, borderRadius: '16px', padding: '24px',
              display: 'flex', alignItems: 'center', justifyContent: 'space-between',
              border: `1px solid ${c.color}30`,
            }}>
              <div>
                <div style={{ fontSize: '14px', color: c.color, fontWeight: 800, marginBottom: '8px' }}>{c.label}</div>
                <div style={{ fontSize: '36px', fontWeight: 900, color: c.color, lineHeight: 1 }}>
                  {parseFloat(c.value || 0).toLocaleString('ar-EG')}
                </div>
                <div style={{ fontSize: '12px', color: `${c.color}99`, fontWeight: 600, marginTop: '4px' }}>جنيه</div>
              </div>
              <div style={{
                width: '56px', height: '56px', borderRadius: '16px', backgroundColor: c.color,
                display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#fff',
                boxShadow: `0 8px 16px ${c.color}40`,
              }}>
                {c.icon}
              </div>
            </div>
          ))}
        </div>
      </div>

      {/* ── Category Breakdown Charts ── */}
      {byCategory.length > 0 && chartTotalForPeriod > 0 && !filterCategory && (
        <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '20px' }}>
          {/* Doughnut Chart */}
          <div className="card" style={{ padding: '20px' }}>
            <div style={{ fontSize: '15px', fontWeight: 700, marginBottom: '20px', color: '#1e293b' }}>توزيع المصاريف (نسبة مئوية)</div>
            <div style={{ height: '300px' }}>
              <ResponsiveContainer width="100%" height="100%">
                <PieChart>
                  <Pie
                    data={chartData}
                    cx="50%"
                    cy="50%"
                    innerRadius={80}
                    outerRadius={110}
                    paddingAngle={5}
                    dataKey="value"
                    stroke="none"
                  >
                    {chartData.map((entry, index) => (
                      <Cell key={`cell-${index}`} fill={entry.color} />
                    ))}
                  </Pie>
                  <RechartsTooltip 
                    formatter={(value) => [`${value.toLocaleString('ar-EG')} EGP`, 'المبلغ']}
                    contentStyle={{ borderRadius: '10px', border: 'none', boxShadow: '0 4px 12px rgba(0,0,0,0.1)', fontWeight: 600, direction: 'rtl' }}
                  />
                </PieChart>
              </ResponsiveContainer>
            </div>
            <div style={{ display: 'flex', flexWrap: 'wrap', gap: '16px', justifyContent: 'center', marginTop: '10px' }}>
              {chartData.map((entry, index) => (
                <div key={index} style={{ display: 'flex', alignItems: 'center', gap: '6px', fontSize: '13px', fontWeight: 600 }}>
                  <div style={{ width: '12px', height: '12px', borderRadius: '4px', backgroundColor: entry.color }} />
                  <span style={{ color: '#475569' }}>{entry.name}</span>
                  <span style={{ color: '#94a3b8' }}>({chartTotalForPeriod ? ((entry.value / chartTotalForPeriod) * 100).toFixed(0) : 0}%)</span>
                </div>
              ))}
            </div>
          </div>

          {/* Bar Chart */}
          <div className="card" style={{ padding: '20px' }}>
            <div style={{ fontSize: '15px', fontWeight: 700, marginBottom: '20px', color: '#1e293b' }}>المصاريف حسب التصنيف (المبلغ)</div>
            <div style={{ height: '300px' }}>
              <ResponsiveContainer width="100%" height="100%">
                <BarChart
                  data={chartData}
                  margin={{ top: 8, right: 16, left: 16, bottom: 60 }}
                >
                  <CartesianGrid strokeDasharray="3 3" vertical={false} stroke="#e2e8f0" />
                  <XAxis
                    dataKey="name"
                    axisLine={false}
                    tickLine={false}
                    tick={{ fontSize: 11, fontWeight: 600, fill: '#64748b' }}
                    angle={-35}
                    textAnchor="end"
                    interval={0}
                  />
                  <YAxis
                    axisLine={false}
                    tickLine={false}
                    tick={{ fontSize: 11, fill: '#94a3b8' }}
                    tickFormatter={(v) => v.toLocaleString('ar-EG')}
                    width={70}
                  />
                  <RechartsTooltip
                    formatter={(value) => [`${value.toLocaleString('ar-EG')} EGP`, 'المبلغ']}
                    contentStyle={{ borderRadius: '10px', border: 'none', boxShadow: '0 4px 12px rgba(0,0,0,0.1)', fontWeight: 600, direction: 'rtl' }}
                    cursor={{ fill: '#f1f5f9' }}
                  />
                  <Bar dataKey="value" radius={[6, 6, 0, 0]} barSize={32} maxBarSize={48}>
                    {chartData.map((entry, index) => (
                      <Cell key={`cell-${index}`} fill={entry.color} />
                    ))}
                  </Bar>
                </BarChart>
              </ResponsiveContainer>
            </div>
          </div>
        </div>
      )}

      {/* ── Expenses Table ── */}
      <div style={{
        background: '#fff',
        borderRadius: '20px',
        border: '1px solid #e7edf6',
        boxShadow: '0 4px 24px rgba(15,23,42,0.06)',
        overflow: 'hidden',
      }}>
        {loading ? (
          <div style={{ padding: '20px' }}>
            {[...Array(5)].map((_, i) => <div key={i} className="skeleton" style={{ height: '64px', marginBottom: '10px', borderRadius: '12px' }} />)}
          </div>
        ) : filteredExpenses.length === 0 ? (
          <div style={{ textAlign: 'center', padding: '80px 20px' }}>
            <div style={{ width: '72px', height: '72px', borderRadius: '20px', background: 'linear-gradient(135deg,#fee2e2,#fecaca)', display: 'flex', alignItems: 'center', justifyContent: 'center', margin: '0 auto 16px' }}>
              <TrendingDown size={32} color="#dc2626" />
            </div>
            <p style={{ fontSize: '16px', fontWeight: 700, color: '#1e293b', margin: '0 0 8px' }}>لا توجد مصاريف ضمن «{periodDescription}»</p>
            <p style={{ fontSize: '13px', color: '#64748b', maxWidth: '420px', margin: '0 auto', lineHeight: 1.7 }}>
              لا توجد مصاريف في النظام لهذه الفترة. جرّب «كل الفترات» من شريط التصفية أو سجّل مصروفاً جديداً.
              {canManage ? ' يمكنك التسجيل من الزر أعلى الصفحة.' : ''}
            </p>
          </div>
        ) : (
          <div style={{ overflowX: 'auto' }}>
            <table style={{ width: '100%', borderCollapse: 'separate', borderSpacing: 0, minWidth: '820px' }}>
              <thead>
                <tr>
                  {['التاريخ','التصنيف','التفاصيل','المتجر','المحفظة','المبلغ','الإجراءات'].map((h, i) => (
                    <th key={h} style={{
                      padding: '16px 20px',
                      textAlign: i === 6 ? 'center' : 'right',
                      fontWeight: 700,
                      fontSize: '12px',
                      color: 'rgba(255,255,255,0.9)',
                      letterSpacing: '0.5px',
                      whiteSpace: 'nowrap',
                      background: 'linear-gradient(135deg, #1e293b 0%, #334155 100%)',
                      borderBottom: 'none',
                    }}>{h}</th>
                  ))}
                </tr>
              </thead>
              <tbody>
                {filteredExpenses.map((item, rowIdx) => {
                  const cat = categories.find(c => String(c.id) === String(item.category_id)) || { name: 'غير مصنف', color: '#94a3b8', icon: 'circle' };
                  return (
                    <tr
                      key={`expense-${item.id}`}
                      style={{ background: rowIdx % 2 === 0 ? '#fff' : '#fafbfd', transition: 'all 0.15s ease', cursor: 'default' }}
                      onMouseEnter={e => { e.currentTarget.style.background = '#f0f7ff'; e.currentTarget.style.transform = 'scale(1.001)'; }}
                      onMouseLeave={e => { e.currentTarget.style.background = rowIdx % 2 === 0 ? '#fff' : '#fafbfd'; e.currentTarget.style.transform = 'scale(1)'; }}
                    >
                      {/* Date */}
                      <td style={{ padding: '14px 20px', borderBottom: '1px solid #f1f5f9', whiteSpace: 'nowrap' }}>
                        <div style={{
                          display: 'inline-flex', flexDirection: 'column', alignItems: 'center',
                          background: 'linear-gradient(135deg,#eff6ff,#dbeafe)', borderRadius: '12px',
                          padding: '8px 12px', border: '1px solid #bfdbfe',
                        }}>
                          <span style={{ fontSize: '15px', fontWeight: 800, color: '#1d4ed8', lineHeight: 1 }}>
                            {new Date(item.expense_date || item.created_at).toLocaleDateString('ar-EG', { day: 'numeric' })}
                          </span>
                          <span style={{ fontSize: '10px', fontWeight: 600, color: '#3b82f6', marginTop: '2px' }}>
                            {new Date(item.expense_date || item.created_at).toLocaleDateString('ar-EG', { month: 'short', year: '2-digit' })}
                          </span>
                        </div>
                      </td>

                      {/* Category */}
                      <td style={{ padding: '14px 20px', borderBottom: '1px solid #f1f5f9' }}>
                        <div style={{ display: 'inline-flex', alignItems: 'center', gap: '8px',
                          background: `${cat.color}10`, border: `1.5px solid ${cat.color}30`,
                          borderRadius: '12px', padding: '6px 12px',
                        }}>
                          <span style={{ color: cat.color, display: 'flex', alignItems: 'center' }}>{ICONS[cat.icon] || ICONS.circle}</span>
                          <div>
                            <div style={{ fontSize: '12px', fontWeight: 700, color: cat.color }}>{cat.name}</div>
                            {item.sub_category && (
                              <div style={{ fontSize: '10px', color: '#64748b', fontWeight: 500, marginTop: '1px' }}>{item.sub_category}</div>
                            )}
                          </div>
                        </div>
                      </td>

                      {/* Description */}
                      <td style={{ padding: '14px 20px', borderBottom: '1px solid #f1f5f9', maxWidth: '260px' }}>
                        <div style={{ fontSize: '13px', fontWeight: 500, color: '#1e293b', lineHeight: 1.5 }}>{item.description || '—'}</div>
                        {item.creator && (
                          <div style={{ fontSize: '11px', color: '#94a3b8', marginTop: '3px', display: 'flex', alignItems: 'center', gap: '4px' }}>
                            <span style={{ width: '14px', height: '14px', borderRadius: '50%', background: '#e2e8f0', display: 'inline-flex', alignItems: 'center', justifyContent: 'center', fontSize: '9px', color: '#64748b', fontWeight: 700 }}>م</span>
                            {item.creator.name}
                          </div>
                        )}
                      </td>

                      {/* Store */}
                      <td style={{ padding: '14px 20px', borderBottom: '1px solid #f1f5f9', whiteSpace: 'nowrap' }}>
                        {item.store ? (
                          <span style={{
                            display: 'inline-flex', alignItems: 'center', gap: '5px',
                            background: 'linear-gradient(135deg,#f0fdf4,#dcfce7)',
                            color: '#047857', padding: '5px 12px', borderRadius: '20px',
                            fontSize: '12px', fontWeight: 600, border: '1px solid #a7f3d0',
                          }}>
                            🏪 {item.store.name}
                          </span>
                        ) : (
                          <span style={{ fontSize: '12px', color: '#cbd5e1', fontStyle: 'italic' }}>عام</span>
                        )}
                      </td>

                      {/* Wallet */}
                      <td style={{ padding: '14px 20px', borderBottom: '1px solid #f1f5f9', whiteSpace: 'nowrap' }}>
                        {item.cash_account?.name ? (
                          <span style={{
                            display: 'inline-flex', alignItems: 'center', gap: '5px',
                            background: 'linear-gradient(135deg,#f0fdfa,#ccfbf1)',
                            color: '#0f766e', padding: '5px 12px', borderRadius: '20px',
                            fontSize: '12px', fontWeight: 600, border: '1px solid #99f6e4',
                          }}>
                            💳 {item.cash_account.name}
                          </span>
                        ) : (
                          <span style={{ fontSize: '12px', color: '#cbd5e1', fontStyle: 'italic' }}>—</span>
                        )}
                      </td>

                      {/* Amount */}
                      <td style={{ padding: '14px 20px', borderBottom: '1px solid #f1f5f9', whiteSpace: 'nowrap' }}>
                        <div style={{
                          display: 'inline-flex', alignItems: 'baseline', gap: '4px',
                          background: 'linear-gradient(135deg,#fff1f2,#ffe4e6)',
                          border: '1.5px solid #fecdd3', borderRadius: '12px',
                          padding: '6px 14px',
                        }}>
                          <span style={{ fontSize: '16px', fontWeight: 900, color: '#dc2626', fontVariantNumeric: 'tabular-nums' }}>
                            {parseFloat(item.amount).toLocaleString('ar-EG')}
                          </span>
                          <span style={{ fontSize: '10px', fontWeight: 600, color: '#ef4444' }}>EGP</span>
                        </div>
                      </td>

                      {/* Actions */}
                      <td style={{ padding: '14px 20px', borderBottom: '1px solid #f1f5f9', textAlign: 'center' }}>
                        {canManage ? (
                          <div style={{ display: 'flex', gap: '8px', justifyContent: 'center' }}>
                            <button
                              onClick={() => openEdit(item)}
                              style={{
                                width: '34px', height: '34px', borderRadius: '10px',
                                background: 'linear-gradient(135deg,#eff6ff,#dbeafe)',
                                border: '1px solid #bfdbfe', cursor: 'pointer',
                                display: 'flex', alignItems: 'center', justifyContent: 'center',
                                color: '#2563eb', transition: 'all 0.15s',
                              }}
                              onMouseEnter={e => { e.currentTarget.style.background = '#2563eb'; e.currentTarget.style.color = '#fff'; }}
                              onMouseLeave={e => { e.currentTarget.style.background = 'linear-gradient(135deg,#eff6ff,#dbeafe)'; e.currentTarget.style.color = '#2563eb'; }}
                              title="تعديل"
                            >
                              <Edit size={14} />
                            </button>
                            <button
                              onClick={() => handleDelete(item.id)}
                              style={{
                                width: '34px', height: '34px', borderRadius: '10px',
                                background: 'linear-gradient(135deg,#fff1f2,#ffe4e6)',
                                border: '1px solid #fecdd3', cursor: 'pointer',
                                display: 'flex', alignItems: 'center', justifyContent: 'center',
                                color: '#dc2626', transition: 'all 0.15s',
                              }}
                              onMouseEnter={e => { e.currentTarget.style.background = '#dc2626'; e.currentTarget.style.color = '#fff'; }}
                              onMouseLeave={e => { e.currentTarget.style.background = 'linear-gradient(135deg,#fff1f2,#ffe4e6)'; e.currentTarget.style.color = '#dc2626'; }}
                              title="حذف"
                            >
                              <Trash2 size={14} />
                            </button>
                          </div>
                        ) : <span style={{ fontSize: '12px', color: '#cbd5e1' }}>—</span>}
                      </td>
                    </tr>
                  );
                })}
              </tbody>
              <tfoot>
                <tr>
                  <td colSpan={5} style={{ padding: '16px 20px', fontSize: '13px', fontWeight: 700, color: 'rgba(255,255,255,0.75)', background: 'linear-gradient(135deg,#1e293b,#334155)', borderBottom: 'none' }}>
                    إجمالي الظاهر
                    <span style={{ marginRight: '6px', background: 'rgba(255,255,255,0.15)', borderRadius: '20px', padding: '2px 10px', fontSize: '12px' }}>
                      {filteredExpenses.length} حركة
                    </span>
                  </td>
                  <td style={{ padding: '16px 20px', whiteSpace: 'nowrap', background: 'linear-gradient(135deg,#1e293b,#334155)', borderBottom: 'none' }}>
                    <div style={{ display: 'inline-flex', alignItems: 'baseline', gap: '5px',
                      background: 'linear-gradient(135deg,#dc2626,#b91c1c)',
                      borderRadius: '12px', padding: '6px 14px', boxShadow: '0 4px 12px rgba(220,38,38,0.35)',
                    }}>
                      <span style={{ fontSize: '18px', fontWeight: 900, color: '#fff', fontVariantNumeric: 'tabular-nums' }}>
                        {totalExpenses.toLocaleString('ar-EG')}
                      </span>
                      <span style={{ fontSize: '11px', color: 'rgba(255,255,255,0.8)', fontWeight: 600 }}>EGP</span>
                    </div>
                  </td>
                  <td style={{ background: 'linear-gradient(135deg,#1e293b,#334155)', borderBottom: 'none' }} />
                </tr>
              </tfoot>
            </table>
          </div>
        )}
      </div>
    </div>
  );
};

const thStyle = {};
const tdStyle = {};
const trStyle = {};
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
const LBL = { fontSize: '12px', fontWeight: 600, display: 'block', marginBottom: '6px', marginTop: '14px', color: '#475569', textTransform: 'uppercase', letterSpacing: '0.02em' };
const ERR = { backgroundColor: '#FFF0F0', border: '1px solid #FFCDD2', borderRadius: '8px', padding: '10px 14px', marginBottom: '16px', color: '#C62828', fontSize: '13px' };

export default ExpensesManager;
