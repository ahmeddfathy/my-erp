import React, { useState, useEffect, useMemo, useCallback } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import {
  DollarSign, Plus, Search, Edit, Trash2, X, TrendingUp, TrendingDown, Wallet, Lock,
  Target, PieChart as PieIcon, Truck, Calendar, Layers, Settings, RefreshCw,
  ChevronDown, ChevronRight, FileSpreadsheet,
} from 'lucide-react';
import { PieChart, Pie, Cell, Tooltip as RechartsTooltip, ResponsiveContainer, BarChart, Bar, XAxis, YAxis, CartesianGrid } from 'recharts';
import api from '../../config/api';

import StatCard from '../../components/StatCard';
import PageNavbar from '../../components/PageNavbar';
import { useToast } from '../../components/ToastNotification';
import { useConfirm } from '../../components/ConfirmDialog';
import { useAuth } from '../01-foundation/app-shell-auth/AuthContext';

// Extracted Constants, Utils, Hook, and Component
import {
  NEW_EXPENSE_SUB_CATEGORY,
  EXP_ICONS,
  EXP_COLORS,
  EXP_CAT_EMPTY,
  VALID_TABS,
  OVL,
  MDL,
  LBL,
  ERR
} from './accountingConstants';
import { boundsForMonth } from './accountingUtils';
import RevenueTab from './components/RevenueTab';
import ExpensesTab from './components/ExpensesTab';
import CollectionsTab from './components/CollectionsTab';
import RefundsTab from './components/RefundsTab';
import CampaignsTab from './components/CampaignsTab';
import ProfitabilityTab from './components/ProfitabilityTab';





const AccountingManager = () => {




  const [searchParams, setSearchParams] = useSearchParams();
  const activeTab = VALID_TABS.includes(searchParams.get('tab')) ? searchParams.get('tab') : 'revenue';
  const setActiveTab = (tab) => setSearchParams((prev) => { const next = new URLSearchParams(prev); next.set('tab', tab); return next; }, { replace: true });
  const toast = useToast();
  const confirm = useConfirm();
  const { hasPermission, hasAnyPermission, isAdmin } = useAuth();
  const canManage = hasPermission('accounting.manage');
  const canRecordCollection = hasAnyPermission('accounting.manage', 'accounting.reconcile');
  const [searchTerm, setSearchTerm] = useState('');
  const [loading, setLoading] = useState(true);

  const [revenues, setRevenues] = useState([]);
  const [expenses, setExpenses] = useState([]);
  const [collections, setCollections] = useState([]);
  const [expandedDates, setExpandedDates] = useState(new Set());

  const groupedCollections = useMemo(() => {
    const groups = {};
    collections.forEach((item) => {
      const dateStr = item.created_at
        ? new Date(item.created_at).toLocaleDateString('ar-EG', { day: 'numeric', month: 'long', year: 'numeric' })
        : 'بدون تاريخ';
      if (!groups[dateStr]) {
        groups[dateStr] = {
          date: dateStr,
          items: [],
          totalCollected: 0,
        };
      }
      groups[dateStr].items.push(item);
      groups[dateStr].totalCollected += parseFloat(item.collected_amount || 0);
    });
    return Object.values(groups);
  }, [collections]);

  useEffect(() => {
    if (groupedCollections.length > 0 && expandedDates.size === 0) {
      setExpandedDates(new Set([groupedCollections[0].date]));
    }
  }, [groupedCollections]);
  const [pendingCollections, setPendingCollections] = useState([]);
  const [pendingCollectionsTotal, setPendingCollectionsTotal] = useState(0);
  const [pendingCollectionsPage, setPendingCollectionsPage] = useState(1);
  const [pendingCollectionsHasMore, setPendingCollectionsHasMore] = useState(false);
  const [pendingStats, setPendingStats] = useState({
    total_remaining_overall: 0,
    paid_by_shipping_company_count: 0,
    paid_by_shipping_company_amount: 0,
  });
  const [loadingMorePending, setLoadingMorePending] = useState(false);
  const [campaigns, setCampaigns] = useState([]);
  const [financialSummary, setFinancialSummary] = useState(null);
  const [supplierPayments, setSupplierPayments] = useState([]);

  const [showModal, setShowModal] = useState(false);
  const [showSettlementImport, setShowSettlementImport] = useState(false);
  const [modalMode, setModalMode] = useState('create');
  const [saving, setSaving] = useState(false);
  const [modalError, setModalError] = useState('');

  const [revenueForm, setRevenueForm] = useState({ order_id: '', amount: '', description: '', type: 'order_payment', cash_account_id: '' });
  const [expenseForm, setExpenseForm] = useState({
    category: '', category_id: '', amount: '', description: '', spent_on: '', cash_account_id: '', expense_date: new Date().toISOString().slice(0, 10),
  });
  const [isCreatingNewExpenseSubCategory, setIsCreatingNewExpenseSubCategory] = useState(false);
  const [collectionForm, setCollectionForm] = useState({ order_id: '', financial_status: 'collected', collected_amount: '', shipping_cost: '', notes: '', cash_account_id: '' });
  const [profitTarget, setProfitTarget] = useState({ type: 'product', id: '' });
  const [profitResult, setProfitResult] = useState(null);

  const handleAnalyzeProfitability = async () => {
    if (!profitTarget.id) return;
    try {
      const r = await api.get(`/accounting/profitability/${profitTarget.type}/${profitTarget.id}`);
      setProfitResult(r.data);
    } catch {
      toast.error('فشل التحليل — تأكد من وجود بيانات كافية');
    }
  };

  const [campaignForm, setCampaignForm] = useState({ name: '', product_id: '', store_id: '', platform: 'facebook', budget: '', start_date: '', end_date: '', notes: '' });
  const [editId, setEditId] = useState(null);

  const [stores, setStores] = useState([]);
  const [products, setProducts] = useState([]);
  const [cashAccounts, setCashAccounts] = useState([]);
  const [expenseCategories, setExpenseCategories] = useState([]);
  const [revenueCategories, setRevenueCategories] = useState([]);
  const [showRevenueCatModal, setShowRevenueCatModal] = useState(false);
  const [revCatForm, setRevCatForm] = useState({ name: '', color: '#64748b', icon: 'circle' });
  const [revCatEditId, setRevCatEditId] = useState(null);
  const [revCatSaving, setRevCatSaving] = useState(false);
  const [newItemText, setNewItemText] = useState({});
  const [revFilterCategory, setRevFilterCategory] = useState('');
  const [revFilterItem, setRevFilterItem] = useState('');

  // ── Refunds ──
  const [refundsSubTab, setRefundsSubTab] = useState('pending');
  const [showRefundModal, setShowRefundModal] = useState(false);
  const [refundModalItem, setRefundModalItem] = useState(null);
  const [refundForm, setRefundForm] = useState({ cash_account_id: '', refund_amount: '', notes: '' });
  const [refundSaving, setRefundSaving] = useState(false);
  const [refundError, setRefundError] = useState('');
  const [pendingReturnRefunds, setPendingReturnRefunds] = useState([]);
  const [pendingExchangeRefunds, setPendingExchangeRefunds] = useState([]);
  const [paidReturnRefunds, setPaidReturnRefunds] = useState([]);
  const [paidExchangeRefunds, setPaidExchangeRefunds] = useState([]);

  // ── Collections-tab filters & bulk ──
  const [collFilterCompany, setCollFilterCompany] = useState('');
  const [collFilterType, setCollFilterType] = useState('');
  const [collectionsSubTab, setCollectionsSubTab] = useState('pending');
  const [expandedOrders, setExpandedOrders] = useState(new Set());
  const [expandedHistory, setExpandedHistory] = useState(new Set());

  // ── Expense-tab filters & category management ──
  const [expFilterCategory, setExpFilterCategory] = useState('');
  const [expFilterSubCategory, setExpFilterSubCategory] = useState('');
  const [showExpCatModal, setShowExpCatModal] = useState(false);
  const [expCatForm, setExpCatForm] = useState({ ...EXP_CAT_EMPTY });
  const [expEditCatId, setExpEditCatId] = useState(null);
  const [expManagedCatId, setExpManagedCatId] = useState(null);
  const [expNewCatItemName, setExpNewCatItemName] = useState('');
  const [expSavingCatItem, setExpSavingCatItem] = useState(false);
  const [expShowCatEditor, setExpShowCatEditor] = useState(true);

  const initMonth = boundsForMonth(0);
  const [periodFrom, setPeriodFrom] = useState(initMonth.from);
  const [periodTo, setPeriodTo] = useState(initMonth.to);

  const fetchAll = useCallback(async () => {
    setLoading(true);
    try {
      const listParams = new URLSearchParams({ per_page: '100' });
      if (periodFrom) listParams.set('date_from', periodFrom);
      if (periodTo) listParams.set('date_to', periodTo);
      const listQs = listParams.toString();

      const fsParams = new URLSearchParams();
      if (periodFrom) fsParams.set('from', periodFrom);
      if (periodTo) fsParams.set('to', periodTo);
      const fsQs = fsParams.toString();

      const spParams = new URLSearchParams({ per_page: '500' });
      if (periodFrom) spParams.set('date_from', periodFrom);
      if (periodTo) spParams.set('date_to', periodTo);

      // Eagerly load only the lookups and endpoints needed for the active tab to optimize performance
      const promises = {};

      if (['revenue', 'campaigns', 'profitability'].includes(activeTab)) {
        promises.stores = api.get('/stores');
        promises.products = api.get('/products');
      }
      if (['revenue', 'expenses', 'collections', 'refunds'].includes(activeTab)) {
        promises.cashAccounts = api.get('/accounting/cash-accounts');
      }

      if (activeTab === 'revenue') {
        promises.revenues = api.get(`/accounting/revenues?${listQs}`);
        promises.revenueCategories = api.get('/accounting/revenue-categories');
        promises.financialSummary = api.get(fsQs ? `/accounting/financial-summary?${fsQs}` : '/accounting/financial-summary');
      } else if (activeTab === 'expenses') {
        promises.expenses = api.get(`/accounting/expenses?${listQs}`);
        promises.expenseCategories = api.get('/accounting/expense-categories?active_only=1');
        promises.supplierPayments = api.get(`/accounting/supplier-payments?${spParams.toString()}`);
      } else if (activeTab === 'collections') {
        promises.financialSummary = api.get(fsQs ? `/accounting/financial-summary?${fsQs}` : '/accounting/financial-summary');
        if (collectionsSubTab === 'approved') {
          promises.collections = api.get(`/accounting/collections?${listQs}`);
        } else {
          promises.pendingCollections = api.get('/accounting/collections/pending');
        }
      } else if (activeTab === 'refunds') {
        if (refundsSubTab === 'pending') {
          promises.pendingReturnRefunds = api.get('/returns/for-refund-approval');
          promises.pendingExchangeRefunds = api.get('/exchanges?status=warehouse_received&per_page=200');
        } else {
          promises.paidReturnRefunds = api.get(`/returns?status=refund_approved&per_page=100&${listQs}`);
          promises.paidExchangeRefunds = api.get(`/exchanges?status=accountant_approved&per_page=100&${listQs}`);
        }
      } else if (activeTab === 'campaigns') {
        promises.campaigns = api.get(`/accounting/campaigns?${listQs}`);
      } else if (activeTab === 'profitability') {
        promises.financialSummary = api.get(fsQs ? `/accounting/financial-summary?${fsQs}` : '/accounting/financial-summary');
      }

      const keys = Object.keys(promises);
      const results = await Promise.allSettled(Object.values(promises));

      results.forEach((result, index) => {
        if (result.status === 'fulfilled') {
          const key = keys[index];
          const data = result.value.data;

          if (key === 'stores') setStores(data?.data ?? data ?? []);
          else if (key === 'products') setProducts(data?.data ?? data ?? []);
          else if (key === 'cashAccounts') setCashAccounts(Array.isArray(data) ? data : []);
          else if (key === 'revenues') setRevenues(data?.data ?? data ?? []);
          else if (key === 'revenueCategories') setRevenueCategories(Array.isArray(data) ? data : []);
          else if (key === 'expenses') setExpenses(data?.data ?? data ?? []);
          else if (key === 'expenseCategories') setExpenseCategories(Array.isArray(data) ? data : []);
          else if (key === 'supplierPayments') setSupplierPayments(Array.isArray(data?.data ?? data) ? (data.data ?? data) : []);
          else if (key === 'collections') setCollections(data?.data ?? data ?? []);
          else if (key === 'pendingCollections') {
            const items = data.data ?? data ?? [];
            setPendingCollections(items);
            setPendingCollectionsTotal(data.total ?? items.length);
            setPendingCollectionsPage(data.current_page ?? 1);
            setPendingCollectionsHasMore(data.current_page < data.last_page);
            if (data.stats) setPendingStats(data.stats);
          }
          else if (key === 'pendingReturnRefunds') setPendingReturnRefunds(data?.data ?? data ?? []);
          else if (key === 'pendingExchangeRefunds') {
            const raw = data?.data ?? data ?? [];
            setPendingExchangeRefunds(Array.isArray(raw) ? raw.filter(e => parseFloat(e.refund_amount || 0) > 0) : []);
          }
          else if (key === 'paidReturnRefunds') setPaidReturnRefunds(data?.data ?? data ?? []);
          else if (key === 'paidExchangeRefunds') {
            const raw = data?.data ?? data ?? [];
            setPaidExchangeRefunds(Array.isArray(raw) ? raw.filter(e => parseFloat(e.refund_amount || 0) > 0) : []);
          }
          else if (key === 'campaigns') setCampaigns(data?.data ?? data ?? []);
          else if (key === 'financialSummary') setFinancialSummary({ ...data, net_profit: data.net_profit ?? data.net ?? 0 });
        }
      });
    } catch (err) {
      console.error(err);
    } finally {
      setLoading(false);
    }
  }, [periodFrom, periodTo, activeTab, collectionsSubTab, refundsSubTab]);

  useEffect(() => { fetchAll(); }, [fetchAll]);

  const handleLoadMorePending = async () => {
    if (loadingMorePending || !pendingCollectionsHasMore) return;
    setLoadingMorePending(true);
    try {
      const nextPage = pendingCollectionsPage + 1;
      const res = await api.get(`/accounting/collections/pending?page=${nextPage}`);
      const d = res.data;
      const items = d.data ?? d ?? [];
      setPendingCollections((prev) => [...prev, ...items]);
      setPendingCollectionsPage(d.current_page ?? nextPage);
      setPendingCollectionsHasMore(d.current_page < d.last_page);
      if (d.stats) {
        setPendingStats(d.stats);
      }
    } catch {
      toast.error('فشل تحميل المزيد من الشحنات المعلقة');
    } finally {
      setLoadingMorePending(false);
    }
  };

  const refreshExpenseCategories = async () => {
    const res = await api.get('/accounting/expense-categories?active_only=1');
    const rows = Array.isArray(res.data) ? res.data : [];
    setExpenseCategories(rows);
    setExpManagedCatId((cur) => (cur && rows.some((c) => String(c.id) === String(cur))) ? cur : (rows[0]?.id || null));
  };

  const saveExpCategory = async (e) => {
    e.preventDefault();
    setSaving(true);
    try {
      if (expEditCatId) await api.put(`/accounting/expense-categories/${expEditCatId}`, expCatForm);
      else await api.post('/accounting/expense-categories', expCatForm);
      setExpCatForm({ ...EXP_CAT_EMPTY });
      setExpEditCatId(null);
      await refreshExpenseCategories();
    } catch (err) { toast.error(err.response?.data?.message || 'فشل حفظ التصنيف'); }
    finally { setSaving(false); }
  };

  const deleteExpCategory = async (id) => {
    const ok = await confirm({ title: 'حذف التصنيف', message: 'هل أنت متأكد؟', type: 'danger' });
    if (!ok) return;
    try { await api.delete(`/accounting/expense-categories/${id}`); await refreshExpenseCategories(); }
    catch { toast.error('فشل الحذف'); }
  };

  const addExpCatItem = async () => {
    if (!expManagedCatId || !expNewCatItemName.trim()) return;
    setExpSavingCatItem(true);
    try {
      await api.post(`/accounting/expense-categories/${expManagedCatId}/items`, { name: expNewCatItemName.trim() });
      setExpNewCatItemName('');
      await refreshExpenseCategories();
      toast.success('تم إضافة البند');
    } catch (err) { toast.error(err.response?.data?.message || 'فشل الإضافة'); }
    finally { setExpSavingCatItem(false); }
  };

  const removeExpCatItem = async (catId, itemId) => {
    const ok = await confirm({ title: 'حذف البند', message: 'هل أنت متأكد؟', type: 'danger' });
    if (!ok) return;
    setExpSavingCatItem(true);
    try { await api.delete(`/accounting/expense-categories/${catId}/items/${itemId}`); await refreshExpenseCategories(); }
    catch { toast.error('فشل الحذف'); }
    finally { setExpSavingCatItem(false); }
  };

  const openCreate = () => {
    setModalMode('create'); setEditId(null); setModalError('');
    if (activeTab === 'revenue') setRevenueForm({ category_id: '', amount: '', description: '', type: 'other', cash_account_id: '', revenue_scope: 'business' });
    if (activeTab === 'expenses') {
      setExpenseForm({ category: '', category_id: '', amount: '', description: '', spent_on: '', cash_account_id: '', expense_date: new Date().toISOString().slice(0, 10), expense_scope: 'business', product_id: '', product_ids: [], all_products: false });
      setIsCreatingNewExpenseSubCategory(false);
    }
    if (activeTab === 'collections') setCollectionForm({ order_id: '', financial_status: 'collected', collected_amount: '', shipping_cost: '', notes: '', cash_account_id: '' });
    if (activeTab === 'campaigns') setCampaignForm({ name: '', product_id: '', store_id: '', platform: 'facebook', budget: '', start_date: '', end_date: '', notes: '' });
    setShowModal(true);
  };

  const openEdit = (item) => {
    setModalMode('edit'); setEditId(item.id); setModalError('');
    if (activeTab === 'revenue') setRevenueForm({ category_id: item.category_id ? String(item.category_id) : '', amount: item.amount, description: item.description || item.notes || '', type: item.type || 'other', cash_account_id: item.cash_account_id ? String(item.cash_account_id) : '', revenue_scope: item.revenue_scope || 'business' });
    else if (activeTab === 'expenses') {
      setExpenseForm({
        category: item.category,
        category_id: item.category_id ? String(item.category_id) : '',
        amount: item.amount,
        description: item.description || '',
        spent_on: item.sub_category || '',
        cash_account_id: item.cash_account_id ? String(item.cash_account_id) : '',
        expense_date: item.expense_date ? String(item.expense_date).slice(0, 10) : new Date().toISOString().slice(0, 10),
        expense_scope: item.expense_scope || 'business',
        product_id: item.product_id ? String(item.product_id) : '',
        product_ids: item.product_ids || (item.product_id ? [String(item.product_id)] : []),
        all_products: item.all_products || false,
      });
      setIsCreatingNewExpenseSubCategory(false);
    }
    else if (activeTab === 'collections') setCollectionForm({ order_id: item.order_id || item.id || '', financial_status: item.financial_status || 'collected', collected_amount: item.collected_amount || '', shipping_cost: item.shipping_cost || '', notes: item.notes || '', cash_account_id: item.cash_account_id ? String(item.cash_account_id) : '' });
    else if (activeTab === 'campaigns') setCampaignForm({ name: item.name, product_id: item.product_id || '', store_id: item.store_id || '', platform: item.platform || 'facebook', budget: item.budget, start_date: item.start_date ? String(item.start_date).slice(0, 10) : '', end_date: item.end_date ? String(item.end_date).slice(0, 10) : '', notes: item.notes || '' });
    setShowModal(true);
  };

  const handleSubmit = async (e) => {
    e.preventDefault(); setSaving(true); setModalError('');
    try {
      if (activeTab === 'revenue') {
        const payload = {
          category_id: revenueForm.category_id ? Number(revenueForm.category_id) : null,
          type: revenueForm.type || 'other',
          amount: Number(revenueForm.amount),
          notes: revenueForm.description || null,
          cash_account_id: revenueForm.cash_account_id ? Number(revenueForm.cash_account_id) : null,
          revenue_scope: revenueForm.revenue_scope || 'business',
        };
        if (modalMode === 'edit') await api.put(`/accounting/revenues/${editId}`, payload);
        else await api.post('/accounting/revenues', payload);
      }
      else if (activeTab === 'expenses') {
        const selectedCategory = expenseCategories.find((c) => String(c.id) === String(resolvedExpenseCategoryId));
        const payload = {
          category: expenseForm.category || selectedCategory?.name || '',
          category_id: resolvedExpenseCategoryId ? Number(resolvedExpenseCategoryId) : undefined,
          amount: Number(expenseForm.amount),
          description: expenseForm.description,
          sub_category: expenseForm.spent_on || null,
          cash_account_id: expenseForm.cash_account_id ? Number(expenseForm.cash_account_id) : null,
          expense_date: expenseForm.expense_date || undefined,
          expense_scope: expenseForm.expense_scope || 'business',
          product_id: !expenseForm.all_products && expenseForm.product_ids?.length === 1 ? Number(expenseForm.product_ids[0]) : null,
          product_ids: expenseForm.all_products ? [] : (expenseForm.product_ids || []).map(Number),
          all_products: expenseForm.all_products || false,
        };
        if (modalMode === 'edit') await api.put(`/accounting/expenses/${editId}`, payload);
        else await api.post('/accounting/expenses', payload);
      }
      else if (activeTab === 'collections') {
        if (modalMode === 'edit') {
          await api.put(`/accounting/collections/${editId}`, {
            collected_amount: collectionForm.collected_amount === '' ? undefined : Number(collectionForm.collected_amount),
            shipping_cost: collectionForm.shipping_cost === '' ? undefined : Number(collectionForm.shipping_cost),
            notes: collectionForm.notes || undefined,
            cash_account_id: collectionForm.cash_account_id ? Number(collectionForm.cash_account_id) : undefined,
          });
        } else {
          await api.post('/accounting/collections', {
            order_id: Number(collectionForm.order_id),
            financial_status: collectionForm.financial_status,
            collected_amount: collectionForm.collected_amount === '' ? undefined : Number(collectionForm.collected_amount),
            shipping_cost: collectionForm.shipping_cost === '' ? undefined : Number(collectionForm.shipping_cost),
            notes: collectionForm.notes || undefined,
            cash_account_id: collectionForm.cash_account_id ? Number(collectionForm.cash_account_id) : undefined,
          });
        }
      }
      else if (activeTab === 'campaigns') { if (modalMode === 'edit') await api.put(`/accounting/campaigns/${editId}`, campaignForm); else await api.post('/accounting/campaigns', campaignForm); }
      setShowModal(false); toast.success('تم الحفظ بنجاح'); fetchAll();
    } catch (err) { setModalError(err.response?.data?.message || err.response?.data?.error || 'فشل الحفظ'); }
    finally { setSaving(false); }
  };

  const handleVoidCollection = async (item) => {
    const orderNum = item.order?.order_number || `#${item.order_id}`;
    const ok = await confirm({ title: 'إلغاء التحصيل', message: `هل تريد إلغاء تحصيل الأوردر ${orderNum}؟\nسيعود الأوردر إلى "مُسلَّم" ويُحذف الإيراد المرتبط.`, type: 'danger' });
    if (!ok) return;
    try {
      await api.delete(`/accounting/collections/${item.id}`);
      toast.success('تم إلغاء التحصيل — الأوردر عاد إلى "مُسلَّم"');
      fetchAll();
    } catch (err) { toast.error(err.response?.data?.error || 'فشل إلغاء التحصيل'); }
  };

  const openRefundModal = (item) => {
    setRefundModalItem(item);
    setRefundForm({ cash_account_id: item.cash_account_id ? String(item.cash_account_id) : '', refund_amount: String(item._amount || ''), notes: '' });
    setRefundError('');
    setShowRefundModal(true);
  };

  const handleApproveRefund = async (e) => {
    e.preventDefault();
    setRefundSaving(true);
    setRefundError('');
    try {
      if (refundModalItem._refundType === 'return') {
        await api.post(`/returns/${refundModalItem.id}/approve-refund`, {
          cash_account_id: Number(refundForm.cash_account_id),
          notes: refundForm.notes || undefined,
        });
      } else {
        await api.post(`/exchanges/${refundModalItem.id}/accountant-approve`, {
          refund_amount: Number(refundForm.refund_amount),
          cash_account_id: refundForm.cash_account_id ? Number(refundForm.cash_account_id) : undefined,
          notes: refundForm.notes || undefined,
        });
      }
      setShowRefundModal(false);
      toast.success('تم تسجيل الاسترداد بنجاح');
      fetchAll();
    } catch (err) {
      setRefundError(err.response?.data?.message || err.response?.data?.error || 'فشل تسجيل الاسترداد');
    } finally {
      setRefundSaving(false);
    }
  };

  const handleDelete = async (type, id) => {
    const ok = await confirm({ title: 'حذف العنصر', message: 'هل أنت متأكد من الحذف؟', type: 'danger' });
    if (!ok) return;
    try {
      if (type === 'expense') await api.delete(`/accounting/expenses/${id}`);
      if (type === 'campaign') await api.delete(`/accounting/campaigns/${id}`);
      toast.success('تم الحذف بنجاح');
      fetchAll();
    } catch { toast.error('فشل الحذف'); }
  };

  const expenseTableRows = useMemo(() => {
    const ex = (expenses || []).map((e) => ({
      ...e,
      _rowType: 'expense',
      _sortAt: e.expense_date || e.created_at,
      spent_on: [e.cash_account?.name && `محفظة: ${e.cash_account.name}`, e.sub_category].filter(Boolean).join(' · ') || '—',
    }));
    const sp = (supplierPayments || []).map((p) => ({
      _rowType: 'supplier_payment',
      id: p.id,
      _sortAt: p.payment_date,
      category: 'دفعة مورد',
      description: [
        p.supplier?.name && `مورد: ${p.supplier.name}`,
        p.invoice?.invoice_number && `فاتورة: ${p.invoice.invoice_number}`,
        p.notes,
      ].filter(Boolean).join(' · ') || 'دفعة مورد',
      spent_on: p.cash_account?.name || '—',
      amount: p.amount,
      created_at: p.payment_date,
    }));
    return [...ex, ...sp].sort((a, b) => new Date(b._sortAt) - new Date(a._sortAt));
  }, [expenses, supplierPayments]);

  const filteredExpenseRows = useMemo(() => {
    let result = expenseTableRows;
    if (expFilterCategory) {
      result = result.filter((r) => r._rowType === 'expense' && String(r.category_id) === String(expFilterCategory));
    }
    if (expFilterSubCategory) {
      result = result.filter((r) => r._rowType === 'expense' && String(r.sub_category || '').trim() === String(expFilterSubCategory));
    }
    const q = (searchTerm || '').trim().toLowerCase();
    if (q) {
      result = result.filter((row) => {
        if (row._rowType === 'supplier_payment') {
          return (row.description || '').toLowerCase().includes(q) || (row.category || '').toLowerCase().includes(q);
        }
        const catName = (expenseCategories.find((c) => String(c.id) === String(row.category_id))?.name || '').toLowerCase();
        return (row.description || '').toLowerCase().includes(q) || (row.sub_category || '').toLowerCase().includes(q) || catName.includes(q);
      });
    }
    return result;
  }, [expenseTableRows, expFilterCategory, expFilterSubCategory, searchTerm, expenseCategories]);

  const expByCategory = useMemo(() => {
    const map = {};
    (expenses || []).forEach((e) => {
      const k = e.category_id || 'unassigned';
      map[k] = (map[k] || 0) + parseFloat(e.amount || 0);
    });
    const spSum = (supplierPayments || []).reduce((s, p) => s + parseFloat(p.amount || 0), 0);
    if (spSum > 0) map.__sp__ = spSum;
    return Object.entries(map).sort((a, b) => b[1] - a[1]);
  }, [expenses, supplierPayments]);

  const expChartData = useMemo(() => expByCategory.map(([catId, total]) => {
    if (catId === '__sp__') {
      const count = (supplierPayments || []).length;
      return { id: '__sp__', name: 'دفعات موردين', value: total, color: '#7c3aed', count };
    }
    const cat = expenseCategories.find((c) => String(c.id) === String(catId));
    const count = (expenses || []).filter(e => String(e.category_id || 'unassigned') === String(catId)).length;
    return { id: catId, name: cat?.name || 'غير مصنف', value: total, color: cat?.color || '#94a3b8', count };
  }), [expByCategory, expenseCategories, expenses, supplierPayments]);

  const expChartTotal = useMemo(() => expChartData.reduce((s, e) => s + e.value, 0), [expChartData]);

  const filteredRevenueRows = useMemo(() => {
    let result = revenues || [];
    if (revFilterCategory) {
      result = result.filter((r) => String(r.category_id) === String(revFilterCategory));
    }
    if (revFilterItem) {
      result = result.filter((r) => String(r.notes || '').trim() === String(revFilterItem));
    }
    const q = (searchTerm || '').trim().toLowerCase();
    if (q) {
      result = result.filter((r) => {
        const catName = (revenueCategories.find((c) => String(c.id) === String(r.category_id))?.name || '').toLowerCase();
        return (r.notes || '').toLowerCase().includes(q) || catName.includes(q);
      });
    }
    return result;
  }, [revenues, revFilterCategory, revFilterItem, searchTerm, revenueCategories]);

  const revenueItemsSummary = useMemo(() => {
    if (!revFilterCategory) return [];
    const map = new Map();
    (revenues || [])
      .filter((r) => String(r.category_id) === String(revFilterCategory))
      .forEach((r) => {
        const key = String(r.notes || '').trim() || 'غير محدد';
        const cur = map.get(key) || { name: key, count: 0, total: 0 };
        cur.count += 1;
        cur.total += parseFloat(r.amount || 0);
        map.set(key, cur);
      });
    return Array.from(map.values()).sort((a, b) => b.total - a.total);
  }, [revenues, revFilterCategory]);

  const expenseSubCategoriesSummary = useMemo(() => {
    if (!expFilterCategory) return [];
    const map = new Map();
    (expenses || [])
      .filter((e) => String(e.category_id) === String(expFilterCategory))
      .forEach((e) => {
        const key = String(e.sub_category || '').trim() || 'غير محدد';
        const cur = map.get(key) || { name: key, count: 0, total: 0 };
        cur.count += 1;
        cur.total += parseFloat(e.amount || 0);
        map.set(key, cur);
      });
    return Array.from(map.values()).sort((a, b) => b.total - a.total);
  }, [expenses, expFilterCategory]);

  const revByCategory = useMemo(() => {
    const map = {};
    (revenues || []).forEach((r) => {
      const k = r.category_id || 'unassigned';
      map[k] = (map[k] || 0) + parseFloat(r.amount || 0);
    });
    return Object.entries(map).sort((a, b) => b[1] - a[1]);
  }, [revenues]);

  const revChartData = useMemo(() => revByCategory.map(([catId, total]) => {
    const cat = revenueCategories.find((c) => String(c.id) === String(catId));
    const count = (revenues || []).filter(r => String(r.category_id || 'unassigned') === String(catId)).length;
    return { id: catId, name: cat?.name || 'غير مصنف', value: total, color: cat?.color || '#94a3b8', count };
  }), [revByCategory, revenueCategories, revenues]);

  const revChartTotal = useMemo(() => revChartData.reduce((s, e) => s + e.value, 0), [revChartData]);

  const getPendingShippingCompany = (order) => order?.shipping_settlement?.shipping_company || order?.shipping_company || null;

  const pendingShippingCompanies = useMemo(() => {
    const seen = new Map();
    (pendingCollections || []).forEach((o) => {
      const company = getPendingShippingCompany(o);
      if (company?.id) seen.set(company.id, company.name);
    });
    return Array.from(seen.entries()).map(([id, name]) => ({ id, name }));
  }, [pendingCollections]);

  const filteredPending = useMemo(() => {
    let rows = pendingCollections || [];
    if (collFilterCompany) rows = rows.filter((o) => String(getPendingShippingCompany(o)?.id) === String(collFilterCompany));
    if (collFilterType) rows = rows.filter((o) => (o.movement_type || 'normal') === collFilterType);
    const q = (searchTerm || '').trim().toLowerCase();
    if (q) rows = rows.filter((o) =>
      (o.order_number || '').toLowerCase().includes(q) ||
      (o.customer_name || '').toLowerCase().includes(q) ||
      (o.governorate || '').toLowerCase().includes(q)
    );
    return [...rows].sort((a, b) => {
      const aPaid = String(a.shipping_settlement?.payment_status || '').toLowerCase() === 'paid';
      const bPaid = String(b.shipping_settlement?.payment_status || '').toLowerCase() === 'paid';
      return Number(bPaid) - Number(aPaid);
    });
  }, [pendingCollections, collFilterCompany, collFilterType, searchTerm]);

  const allPendingRefunds = useMemo(() => [
    ...pendingReturnRefunds.map(r => ({ ...r, _refundType: 'return', _amount: parseFloat(r.total_refund_amount || 0) })),
    ...pendingExchangeRefunds.map(e => ({ ...e, _refundType: 'exchange', _amount: parseFloat(e.refund_amount || 0) })),
  ].sort((a, b) => new Date(b.warehouse_received_at || b.created_at) - new Date(a.warehouse_received_at || a.created_at)),
  [pendingReturnRefunds, pendingExchangeRefunds]);

  const allPaidRefunds = useMemo(() => [
    ...paidReturnRefunds.map(r => ({ ...r, _refundType: 'return', _amount: parseFloat(r.total_refund_amount || 0), _paidAt: r.refund_approved_at })),
    ...paidExchangeRefunds.map(e => ({ ...e, _refundType: 'exchange', _amount: parseFloat(e.refund_amount || 0), _paidAt: e.refund_approved_at })),
  ].sort((a, b) => new Date(b._paidAt || b.updated_at) - new Date(a._paidAt || a.updated_at)),
  [paidReturnRefunds, paidExchangeRefunds]);

  const expManagedCategory = useMemo(
    () => expenseCategories.find((c) => String(c.id) === String(expManagedCatId)) || null,
    [expenseCategories, expManagedCatId],
  );

  const resolvedExpenseCategoryId = useMemo(() => {
    if (expenseForm.category_id) return String(expenseForm.category_id);
    const byName = expenseCategories.find((c) => String(c.name || '').trim() === String(expenseForm.category || '').trim());
    return byName ? String(byName.id) : '';
  }, [expenseForm.category_id, expenseForm.category, expenseCategories]);

  // Reuse previously entered sub-categories (spent_on) per expense category
  const historicalSubCategoriesByCategoryId = useMemo(() => {
    const grouped = {};
    (expenses || []).forEach((e) => {
      const cat = e.category_id ? String(e.category_id) : '';
      const sub = String(e.sub_category || '').trim();
      if (!cat || !sub) return;
      if (!grouped[cat]) grouped[cat] = new Set();
      grouped[cat].add(sub);
    });
    return Object.fromEntries(
      Object.entries(grouped).map(([cat, values]) => [cat, Array.from(values).sort((a, b) => a.localeCompare(b, 'ar'))]),
    );
  }, [expenses]);

  const configuredSubCategoriesByCategoryId = useMemo(() => {
    return Object.fromEntries(
      (expenseCategories || []).map((c) => [
        String(c.id),
        (c.items || [])
          .map((item) => String(item.name || '').trim())
          .filter(Boolean)
          .sort((a, b) => a.localeCompare(b, 'ar')),
      ]),
    );
  }, [expenseCategories]);

  const selectedSubCategoryOptions = useMemo(
    () => {
      const historical = historicalSubCategoriesByCategoryId[resolvedExpenseCategoryId] || [];
      const configured = configuredSubCategoriesByCategoryId[resolvedExpenseCategoryId] || [];
      return Array.from(new Set([...configured, ...historical]));
    },
    [historicalSubCategoriesByCategoryId, configuredSubCategoriesByCategoryId, resolvedExpenseCategoryId],
  );

  const selectedSpentOnOption = useMemo(() => {
    if (isCreatingNewExpenseSubCategory) return NEW_EXPENSE_SUB_CATEGORY;
    const current = String(expenseForm.spent_on || '').trim();
    if (!current) return '';
    return selectedSubCategoryOptions.includes(current) ? current : NEW_EXPENSE_SUB_CATEGORY;
  }, [expenseForm.spent_on, selectedSubCategoryOptions, isCreatingNewExpenseSubCategory]);

  const GET_STATUS_STYLE = (status) => {
    const map = {
      completed: { bg: '#dcfce7', color: '#16a34a', text: 'مكتمل' },
      collected: { bg: '#dcfce7', color: '#16a34a', text: 'تم التحصيل' },
      pending: { bg: '#fef3c7', color: '#d97706', text: 'قيد الانتظار' },
      active: { bg: '#dbeafe', color: '#0284c7', text: 'نشط' },
      ended: { bg: '#f3e8ff', color: '#7c3aed', text: 'منتهي' },
    };
    return map[status] || { bg: '#f5f5f5', color: '#666', text: status || '—' };
  };

  const GET_ORDER_STATUS_STYLE = (status) => {
    const map = {
      delivered: { bg: '#dcfce7', color: '#15803d', text: 'متسلم' },
      returned: { bg: '#fee2e2', color: '#b91c1c', text: 'مرتجع' },
      return_requested: { bg: '#fef3c7', color: '#b45309', text: 'طلب مرتجع' },
      return_completed: { bg: '#fee2e2', color: '#b91c1c', text: 'مرتجع مكتمل' },
      exchange_completed: { bg: '#dbeafe', color: '#1d4ed8', text: 'استبدال مكتمل' },
      exchanged: { bg: '#dbeafe', color: '#1d4ed8', text: 'استبدال' },
      refunded: { bg: '#fce7f3', color: '#be185d', text: 'مردود' },
    };
    return map[status] || { bg: '#f1f5f9', color: '#475569', text: status || '—' };
  };

  const tabs = [
    { id: 'revenue', label: 'الإيرادات', icon: <TrendingUp size={16} /> },
    { id: 'expenses', label: 'المصروفات', icon: <TrendingDown size={16} /> },
    { id: 'collections', label: 'التحصيلات', icon: <Wallet size={16} /> },
    { id: 'refunds', label: allPendingRefunds.length > 0 ? `رد مستحقات العملاء (${allPendingRefunds.length})` : 'رد مستحقات العملاء', icon: <RefreshCw size={16} /> },
    { id: 'campaigns', label: 'الحملات', icon: <Target size={16} /> },
    { id: 'profitability', label: 'الربحية', icon: <PieIcon size={16} /> },
  ];

  const totalOperatingExpenses = useMemo(
    () => Number(financialSummary?.total_expenses || 0) + Number(financialSummary?.total_supplier_payments || 0),
    [financialSummary],
  );
  const summary = financialSummary || {};

  return (
    <div>
      <PageNavbar
        title="المحاسبة والمالية"
        subtitle="إدارة الإيرادات والمصروفات والتحصيلات"
        breadcrumbs={['المالية', 'اللوحة الرئيسية']}
      />

      {/* Filter */}
      <div className="card" style={{ padding: '16px 20px', marginBottom: '16px' }}>
        <div style={{ display: 'flex', alignItems: 'flex-start', gap: '10px', marginBottom: '12px', flexWrap: 'wrap' }}>
          <Calendar size={20} color="#0284c7" style={{ flexShrink: 0, marginTop: '2px' }} />
          <div>
            <div style={{ fontWeight: 700, fontSize: '14px', marginBottom: '4px' }}>فترة العرض</div>
            <p style={{ margin: 0, fontSize: '12px', color: 'var(--text-muted)', lineHeight: 1.5 }}>
              البطاقات والقوائم أدناه تُفلتر بالتاريخ (إيرادات حسب تاريخ التحصيل، مصروفات حسب تاريخ المصروف، تحصيلات وحملات حسب تاريخ التسجيل).
              دفعات المودريتور تُعدّ مصروفاً: سجّلها من تبويب المصروفات واختر المستفيد (المودريتور) من القائمة.
            </p>
          </div>
        </div>
        <div style={{ display: 'flex', flexWrap: 'wrap', gap: '12px', alignItems: 'flex-end' }}>
          <div>
            <label style={{ fontSize: '12px', fontWeight: 600, display: 'block', marginBottom: '4px', color: '#444' }}>من</label>
            <input type="date" className="input-field" style={{ margin: 0, width: '168px' }} value={periodFrom} onChange={(e) => setPeriodFrom(e.target.value)} />
          </div>
          <div>
            <label style={{ fontSize: '12px', fontWeight: 600, display: 'block', marginBottom: '4px', color: '#444' }}>إلى</label>
            <input type="date" className="input-field" style={{ margin: 0, width: '168px' }} value={periodTo} onChange={(e) => setPeriodTo(e.target.value)} />
          </div>
          <button type="button" className="btn btn-secondary" style={{ padding: '8px 14px', fontSize: '12px' }} onClick={() => { setPeriodFrom(''); setPeriodTo(''); }}>كل الفترات</button>
        </div>
      </div>

      {/* Stats */}
      {(
        <div className="stats-grid" style={{ marginBottom: '16px', opacity: loading && !financialSummary ? 0.72 : 1, transition: 'opacity 0.2s ease' }}>
          <StatCard label="إجمالي الإيرادات" value={parseFloat(summary.total_revenue || 0).toLocaleString('en-US')} color="#16a34a" icon={<TrendingUp size={22} />} />
          <StatCard label="إجمالي المصروفات" value={parseFloat(totalOperatingExpenses || 0).toLocaleString('en-US')} color="#dc2626" icon={<TrendingDown size={22} />} />
          <StatCard label="صافي الربح" value={parseFloat(summary.net_profit || 0).toLocaleString('en-US')} color="#0284c7" icon={<DollarSign size={22} />} />
          <StatCard label="تحصيلات معلقة" value={pendingCollectionsTotal.toLocaleString()} color="#d97706" icon={<Wallet size={22} />} />
          {allPendingRefunds.length > 0 && <StatCard label="مبالغ مستردة معلقة" value={`${allPendingRefunds.reduce((s, r) => s + r._amount, 0).toLocaleString('en-US')} EGP`} color="#dc2626" icon={<RefreshCw size={22} />} />}
        </div>
      )}

      {/* Tabs + Search + Table in one white box */}
      <div
        className="card"
        style={{
          overflow: 'visible',
          padding: '18px',
          borderRadius: '16px',
          border: '1px solid #e7edf6',
          boxShadow: '0 2px 10px rgba(15,23,42,0.04)',
          width: 'calc(100% + 16px)',
          marginInline: '-8px',
          marginTop: '16px',
        }}
      >
        {/* Tabs Row */}
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '16px', flexWrap: 'wrap', gap: '12px' }}>
          {/* Tabs */}
          <div style={{ display: 'flex', gap: '4px', backgroundColor: 'var(--card-bg)', padding: '4px', borderRadius: '10px', width: 'fit-content', border: '1px solid var(--border)' }}>
            {tabs.map(tab => (
              <button key={tab.id} onClick={() => setActiveTab(tab.id)} style={{ padding: '10px 18px', borderRadius: '8px', border: 'none', cursor: 'pointer', fontWeight: activeTab === tab.id ? 600 : 500, backgroundColor: activeTab === tab.id ? 'var(--primary)' : 'transparent', color: activeTab === tab.id ? '#fff' : 'var(--text-secondary)', fontSize: '13px', display: 'flex', alignItems: 'center', gap: '6px', transition: 'all 0.2s ease' }}>
                {tab.icon} {tab.label}
              </button>
            ))}
          </div>

          {/* Add New Button */}
          {activeTab !== 'profitability' && activeTab !== 'collections' && canManage && (
            <button className="btn" onClick={openCreate} style={{ display: 'flex', alignItems: 'center', gap: '8px', padding: '10px 20px', fontSize: '13px' }}><Plus size={16} /> إضافة جديد</button>
          )}
          {loading && (
            <span style={{ fontSize: '12px', color: '#64748b', fontWeight: 700 }}>
              جاري تحديث البيانات...
            </span>
          )}
        </div>

        {/* Search */}
        <div style={{ marginBottom: '16px', position: 'relative', width: '100%' }}>
          <Search size={16} style={{ position: 'absolute', right: '12px', top: '12px', color: 'var(--text-muted)' }} />
          <input type="text" placeholder="ابحث..." value={searchTerm} onChange={(e) => setSearchTerm(e.target.value)} className="input-field" style={{ paddingRight: '36px', margin: 0, width: '100%' }} />
        </div>

        {/* Table */}
        <div style={{ backgroundColor: '#fff', border: '1px solid #e7edf6', borderRadius: '14px', padding: '12px', boxShadow: '0 1px 4px rgba(15,23,42,0.03)' }}>
          <>
            {activeTab === 'revenue' && (
              <RevenueTab
                revenueCategories={revenueCategories}
                revFilterCategory={revFilterCategory}
                setRevFilterCategory={setRevFilterCategory}
                revFilterItem={revFilterItem}
                setRevFilterItem={setRevFilterItem}
                canManage={canManage}
                revenueItemsSummary={revenueItemsSummary}
                revChartData={revChartData}
                revChartTotal={revChartTotal}
                filteredRevenueRows={filteredRevenueRows}
                openEdit={openEdit}
                setRevCatForm={setRevCatForm}
                setRevCatEditId={setRevCatEditId}
                setNewItemText={setNewItemText}
                setShowRevenueCatModal={setShowRevenueCatModal}
              />
            )}

            {activeTab === 'expenses' && (
              <ExpensesTab
                expenseCategories={expenseCategories}
                expFilterCategory={expFilterCategory}
                setExpFilterCategory={setExpFilterCategory}
                expFilterSubCategory={expFilterSubCategory}
                setExpFilterSubCategory={setExpFilterSubCategory}
                canManage={canManage}
                expenseSubCategoriesSummary={expenseSubCategoriesSummary}
                expChartData={expChartData}
                expChartTotal={expChartTotal}
                filteredExpenseRows={filteredExpenseRows}
                openEdit={openEdit}
                handleDelete={handleDelete}
                setExpCatForm={setExpCatForm}
                setExpEditCatId={setExpEditCatId}
                setExpNewCatItemName={setExpNewCatItemName}
                setExpShowCatEditor={setExpShowCatEditor}
                setExpManagedCatId={setExpManagedCatId}
                setShowExpCatModal={setShowExpCatModal}
              />
            )}

            {activeTab === 'collections' && (
              <CollectionsTab
                showSettlementImport={showSettlementImport}
                setShowSettlementImport={setShowSettlementImport}
                canRecordCollection={canRecordCollection}
                pendingCollections={pendingCollections}
                pendingStats={pendingStats}
                filteredPending={filteredPending}
                collectionsSubTab={collectionsSubTab}
                setCollectionsSubTab={setCollectionsSubTab}
                pendingCollectionsTotal={pendingCollectionsTotal}
                collections={collections}
                collFilterCompany={collFilterCompany}
                setCollFilterCompany={setCollFilterCompany}
                collFilterType={collFilterType}
                setCollFilterType={setCollFilterType}
                pendingShippingCompanies={pendingShippingCompanies}
                expandedOrders={expandedOrders}
                setExpandedOrders={setExpandedOrders}
                setCollectionForm={setCollectionForm}
                setModalMode={setModalMode}
                setShowModal={setShowModal}
                pendingCollectionsHasMore={pendingCollectionsHasMore}
                loadingMorePending={loadingMorePending}
                handleLoadMorePending={handleLoadMorePending}
                groupedCollections={groupedCollections}
                expandedDates={expandedDates}
                setExpandedDates={setExpandedDates}
                expandedHistory={expandedHistory}
                setExpandedHistory={setExpandedHistory}
                setEditId={setEditId}
                setModalError={setModalError}
                handleVoidCollection={handleVoidCollection}
                fetchAll={fetchAll}
              />
            )}

            {activeTab === 'refunds' && (
              <RefundsTab
                allPendingRefunds={allPendingRefunds}
                allPaidRefunds={allPaidRefunds}
                refundsSubTab={refundsSubTab}
                setRefundsSubTab={setRefundsSubTab}
                canRecordCollection={canRecordCollection}
                openRefundModal={openRefundModal}
              />
            )}

            {activeTab === 'campaigns' && (
              <CampaignsTab
                campaigns={campaigns}
                canManage={canManage}
                openEdit={openEdit}
                handleDelete={handleDelete}
              />
            )}

            {activeTab === 'profitability' && (
              <ProfitabilityTab
                financialSummary={financialSummary}
                profitTarget={profitTarget}
                setProfitTarget={setProfitTarget}
                products={products}
                stores={stores}
                profitResult={profitResult}
                onAnalyze={handleAnalyzeProfitability}
              />
            )}

            </>
        </div>
      </div>

      {/* Refund Approval Modal */}
      {showRefundModal && refundModalItem && (
        <div style={OVL}>
          <div style={{ ...MDL, width: '460px' }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '20px' }}>
              <h3 style={{ margin: 0, fontSize: '16px', fontWeight: 700 }}>تسجيل صرف مبلغ مسترد</h3>
              <button onClick={() => setShowRefundModal(false)} style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#888' }}><X size={20} /></button>
            </div>

            {/* Info card */}
            <div style={{ backgroundColor: '#f8fafc', borderRadius: '10px', padding: '14px', marginBottom: '16px', border: '1px solid #e2e8f0' }}>
              <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '8px', fontSize: '13px' }}>
                <div><span style={{ color: '#64748b' }}>العميل: </span><span style={{ fontWeight: 700 }}>{refundModalItem.order?.customer_name || '—'}</span></div>
                <div><span style={{ color: '#64748b' }}>الهاتف: </span><span style={{ fontWeight: 600, fontFamily: 'monospace' }}>{refundModalItem.order?.customer_phone || '—'}</span></div>
                <div><span style={{ color: '#64748b' }}>الأوردر: </span><span style={{ fontWeight: 700, color: '#4338ca' }}>{refundModalItem.order?.order_number || `#${refundModalItem.order_id}`}</span></div>
                <div>
                  <span style={{ color: '#64748b' }}>النوع: </span>
                  <span style={{ fontWeight: 700, color: refundModalItem._refundType === 'return' ? '#d97706' : '#1d4ed8' }}>
                    {refundModalItem._refundType === 'return' ? 'استرجاع' : 'استبدال'}
                  </span>
                </div>
                {refundModalItem.shipping_cost_payer && (
                  <div style={{ marginTop: '4px' }}>
                    <span style={{ color: '#64748b' }}>تحمل الشحن: </span>
                    <span style={{ fontWeight: 700, color: refundModalItem.shipping_cost_payer === 'company' ? '#dc2626' : '#16a34a' }}>
                      {refundModalItem.shipping_cost_payer === 'company' ? 'الشركة' : 'العميل'}
                      {refundModalItem.shipping_cost > 0 ? ` (تكلفة الشحن: ${refundModalItem.shipping_cost} ج.م)` : ''}
                    </span>
                  </div>
                )}
              </div>
            </div>

            {refundError && <div style={ERR}>{refundError}</div>}

            <form onSubmit={handleApproveRefund}>
              <label style={LBL}>المبلغ المسترد *</label>
              <input type="number" className="input-field" required min="0" step="0.01"
                value={refundForm.refund_amount}
                onChange={e => setRefundForm(p => ({ ...p, refund_amount: e.target.value }))}
                onWheel={e => e.target.blur()}
                onKeyDown={e => (e.key === 'ArrowUp' || e.key === 'ArrowDown') && e.preventDefault()} />
              <div style={{ fontSize: '11px', color: '#64748b', marginTop: '-6px', marginBottom: '8px' }}>
                المبلغ المحسوب تلقائياً: {refundModalItem._amount.toLocaleString('en-US')} EGP — (يمكنك تعديله لإجراء تسوية الشحن)
              </div>

              <label style={LBL}>خرج من محفظة *</label>
              <select className="input-field" required value={refundForm.cash_account_id}
                onChange={e => setRefundForm(p => ({ ...p, cash_account_id: e.target.value }))}>
                <option value="">— اختر المحفظة —</option>
                {cashAccounts.map(a => <option key={a.id} value={a.id}>{a.name}</option>)}
              </select>

              <label style={LBL}>ملاحظات (اختياري)</label>
              <textarea className="input-field" rows={2} value={refundForm.notes}
                onChange={e => setRefundForm(p => ({ ...p, notes: e.target.value }))}
                placeholder="مثال: تم التحويل على فودافون كاش" style={{ resize: 'vertical' }} />

              <div style={{ display: 'flex', gap: '8px', justifyContent: 'flex-end', marginTop: '20px' }}>
                <button type="button" className="btn btn-secondary" onClick={() => setShowRefundModal(false)}>إلغاء</button>
                <button type="submit" className="btn" disabled={refundSaving || !refundForm.cash_account_id}
                  style={{ backgroundColor: '#16a34a' }}>
                  {refundSaving ? 'جاري التسجيل...' : 'تأكيد الصرف'}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* Expense Categories Modal */}
      {showExpCatModal && (
        <div style={OVL}>
          <div style={{ ...MDL, width: 'min(1020px,95vw)' }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '14px' }}>
              <h3 style={{ margin: 0, fontWeight: 700 }}>إدارة تصنيفات المصاريف</h3>
              <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                <button type="button" className="btn btn-secondary" style={{ padding: '6px 10px', fontSize: '12px' }} onClick={() => setExpShowCatEditor((v) => !v)}>
                  {expShowCatEditor ? 'إخفاء نموذج الإضافة' : 'إظهار نموذج الإضافة'}
                </button>
                <button onClick={() => setShowExpCatModal(false)} style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#888' }}><X size={20} /></button>
              </div>
            </div>
            <div style={{ display: 'flex', gap: '14px', alignItems: 'stretch' }}>
              {expShowCatEditor && (
                <div style={{ width: '300px', flexShrink: 0, backgroundColor: '#f8fafc', padding: '16px', borderRadius: '12px', border: '1px solid #e2e8f0' }}>
                  <h4 style={{ margin: '0 0 14px', fontSize: '14px', color: '#475569' }}>{expEditCatId ? 'تعديل التصنيف' : 'إضافة تصنيف جديد'}</h4>
                  <form onSubmit={saveExpCategory}>
                    <label style={LBL}>اسم التصنيف</label>
                    <input className="input-field" required value={expCatForm.name} onChange={(e) => setExpCatForm((p) => ({ ...p, name: e.target.value }))} />
                    <label style={{ ...LBL, display: 'flex', alignItems: 'center', gap: '8px', cursor: 'pointer', marginBottom: '10px' }}>
                      <input type="checkbox" checked={expCatForm.requires_product || false} onChange={(e) => setExpCatForm((p) => ({ ...p, requires_product: e.target.checked }))} />
                      <span>مرتبط بمنتجات</span>
                    </label>
                    {expCatForm.requires_product && (
                      <div style={{ marginBottom: '10px' }}>
                        <label style={LBL}>طريقة توزيع التكلفة</label>
                        <select className="input-field" style={{ margin: 0, width: '100%' }} value={expCatForm.allocation_method || 'equal'} onChange={(e) => setExpCatForm((p) => ({ ...p, allocation_method: e.target.value }))}>
                          <option value="equal">تقسيم بالتساوي</option>
                          <option value="by_orders">نسبي حسب عدد الأوردرات</option>
                          <option value="by_quantity">نسبي حسب عدد القطع المباعة</option>
                        </select>
                      </div>
                    )}
                    <label style={{ ...LBL, display: 'flex', alignItems: 'center', gap: '8px', cursor: 'pointer', marginBottom: '12px', padding: '8px 10px', borderRadius: '8px', background: '#eef2ff', border: '1px solid #c7d2fe' }}>
                      <input type="checkbox" checked={expCatForm.is_salary || false} onChange={(e) => setExpCatForm((p) => ({ ...p, is_salary: e.target.checked }))} />
                      <span style={{ color: '#4338ca', fontWeight: 700, fontSize: '12px' }}>تصنيف مرتبات</span>
                    </label>
                    <label style={LBL}>اللون</label>
                    <div style={{ display: 'flex', gap: '6px', flexWrap: 'wrap', marginBottom: '10px' }}>
                      {EXP_COLORS.map((c) => <button key={c} type="button" onClick={() => setExpCatForm((p) => ({ ...p, color: c }))} style={{ width: '28px', height: '28px', borderRadius: '50%', backgroundColor: c, border: expCatForm.color === c ? '3px solid #1e293b' : 'none', cursor: 'pointer' }} />)}
                    </div>
                    <label style={LBL}>الأيقونة</label>
                    <div style={{ display: 'flex', gap: '6px', flexWrap: 'wrap', marginBottom: '14px' }}>
                      {Object.keys(EXP_ICONS).map((name) => <button key={name} type="button" onClick={() => setExpCatForm((p) => ({ ...p, icon: name }))} style={{ padding: '7px', borderRadius: '7px', cursor: 'pointer', backgroundColor: expCatForm.icon === name ? `${expCatForm.color}20` : '#fff', color: expCatForm.icon === name ? expCatForm.color : '#64748b', border: `1px solid ${expCatForm.icon === name ? expCatForm.color : '#e2e8f0'}` }}>{EXP_ICONS[name]}</button>)}
                    </div>
                    <div style={{ display: 'flex', gap: '8px' }}>
                      <button type="submit" className="btn" disabled={saving || !expCatForm.name} style={{ flex: 1 }}>{expEditCatId ? 'حفظ' : 'إضافة'}</button>
                      {expEditCatId && <button type="button" className="btn btn-secondary" onClick={() => { setExpEditCatId(null); setExpCatForm({ ...EXP_CAT_EMPTY }); }}>إلغاء</button>}
                    </div>
                  </form>
                </div>
              )}
              <div style={{ flex: 1, maxHeight: '500px', overflowY: 'auto', display: 'flex', flexDirection: 'column', gap: '6px' }}>
                {expenseCategories.length === 0 ? (
                  <div style={{ padding: '20px', textAlign: 'center', color: '#94a3b8' }}>لا توجد تصنيفات — أضف واحداً الآن.</div>
                ) : expenseCategories.map((c) => (
                  <div key={c.id} onClick={() => setExpManagedCatId(c.id)} style={{ display: 'flex', alignItems: 'center', justifyContent: 'space-between', padding: '10px 12px', borderRadius: '8px', border: String(expManagedCatId) === String(c.id) ? `2px solid ${c.color}` : '1px solid #e2e8f0', backgroundColor: String(expManagedCatId) === String(c.id) ? `${c.color}10` : '#fff', cursor: 'pointer' }}>
                    <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                      <span style={{ color: c.color }}>{EXP_ICONS[c.icon] || EXP_ICONS.circle}</span>
                      <span style={{ fontWeight: 600, fontSize: '14px' }}>{c.name}</span>
                      {c.is_salary && <span style={{ fontSize: '10px', backgroundColor: '#eef2ff', color: '#4338ca', padding: '2px 6px', borderRadius: '4px' }}>مرتبات</span>}
                    </div>
                    <div style={{ display: 'flex', gap: '4px' }}>
                      <button className="btn btn-secondary" style={{ padding: '3px 7px' }} onClick={(e) => { e.stopPropagation(); setExpShowCatEditor(true); setExpEditCatId(c.id); setExpCatForm({ name: c.name, color: c.color, icon: c.icon, requires_product: c.requires_product || false, allocation_method: c.allocation_method || 'equal', is_salary: c.is_salary || false }); }}><Edit size={13} /></button>
                      <button className="btn btn-secondary" style={{ padding: '3px 7px', color: '#dc2626' }} onClick={(e) => { e.stopPropagation(); deleteExpCategory(c.id); }}><Trash2 size={13} /></button>
                    </div>
                  </div>
                ))}
              </div>
              <div style={{ width: '260px', flexShrink: 0, backgroundColor: '#f8fafc', padding: '14px', borderRadius: '12px', border: '1px solid #e2e8f0', minHeight: '300px' }}>
                {expManagedCategory ? (
                  <>
                    <h4 style={{ margin: '0 0 10px', fontSize: '13px', color: '#334155' }}>بنود: {expManagedCategory.name}</h4>
                    <div style={{ display: 'flex', gap: '6px', marginBottom: '8px' }}>
                      <input className="input-field" style={{ margin: 0, flex: 1, fontSize: '12px' }} value={expNewCatItemName} onChange={(e) => setExpNewCatItemName(e.target.value)} placeholder="بند جديد مثل: إيجار محل" />
                      <button type="button" className="btn" style={{ padding: '6px 10px', fontSize: '12px' }} onClick={addExpCatItem} disabled={expSavingCatItem || !expNewCatItemName.trim()}>+</button>
                    </div>
                    <div style={{ display: 'flex', flexWrap: 'wrap', gap: '5px' }}>
                      {(expManagedCategory.items || []).length === 0 ? <span style={{ fontSize: '12px', color: '#94a3b8' }}>لا توجد بنود بعد.</span> : (expManagedCategory.items || []).map((item) => (
                        <span key={item.id} style={{ display: 'inline-flex', alignItems: 'center', gap: '4px', padding: '4px 8px', borderRadius: '999px', background: '#fff', border: '1px solid #e2e8f0', fontSize: '12px', fontWeight: 600, color: '#334155' }}>
                          {item.name}
                          <button type="button" onClick={() => removeExpCatItem(expManagedCategory.id, item.id)} style={{ border: 'none', background: 'none', color: '#dc2626', cursor: 'pointer', padding: 0, lineHeight: 1 }}><X size={11} /></button>
                        </span>
                      ))}
                    </div>
                  </>
                ) : <div style={{ color: '#94a3b8', fontSize: '13px' }}>اختر تصنيفاً لإدارة بنوده.</div>}
              </div>
            </div>
          </div>
        </div>
      )}

      {/* Revenue Categories Modal */}
      {showRevenueCatModal && (
        <div style={OVL}>
          <div style={{ ...MDL, width: 'min(600px, 92vw)' }}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '16px' }}>
              <h3 style={{ margin: 0 }}>إدارة تصنيفات الإيرادات</h3>
              <button onClick={() => setShowRevenueCatModal(false)} style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#888' }}><X size={20} /></button>
            </div>

            <div style={{ display: 'flex', gap: '8px', marginBottom: '16px' }}>
              <input className="input-field" style={{ flex: 1, margin: 0 }} placeholder="اسم التصنيف الجديد" value={revCatForm.name} onChange={e => setRevCatForm(p => ({ ...p, name: e.target.value }))} />
              <input type="color" style={{ width: '40px', height: '40px', borderRadius: '8px', border: '1px solid var(--border)', cursor: 'pointer', padding: 0 }} value={revCatForm.color} onChange={e => setRevCatForm(p => ({ ...p, color: e.target.value }))} />
              <button className="btn" style={{ padding: '8px 12px', fontSize: '12px' }} disabled={revCatSaving || !revCatForm.name.trim()} onClick={async () => {
                setRevCatSaving(true);
                try {
                  if (revCatEditId) await api.put(`/accounting/revenue-categories/${revCatEditId}`, revCatForm);
                  else await api.post('/accounting/revenue-categories', revCatForm);
                  const res = await api.get('/accounting/revenue-categories');
                  setRevenueCategories(Array.isArray(res.data) ? res.data : []);
                  setRevCatForm({ name: '', color: '#64748b', icon: 'circle' });
                  setRevCatEditId(null);
                } catch (err) { alert(err.response?.data?.message || 'فشل الحفظ'); }
                finally { setRevCatSaving(false); }
              }}>{revCatEditId ? 'تحديث' : 'إضافة'}</button>
            </div>

            {revenueCategories.length === 0 ? <div style={{ textAlign: 'center', padding: '24px', color: '#94a3b8', fontSize: '13px' }}>لا توجد تصنيفات — أضف تصنيفاً</div> : (
              <div style={{ display: 'flex', flexDirection: 'column', gap: '8px' }}>
                {revenueCategories.map(cat => (
                  <div key={cat.id} style={{ border: '1px solid var(--border)', borderRadius: '10px', overflow: 'hidden' }}>
                    <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', padding: '10px 14px', backgroundColor: '#f8fafc' }}>
                      <div style={{ display: 'flex', alignItems: 'center', gap: '8px' }}>
                        <div style={{ width: '14px', height: '14px', borderRadius: '4px', backgroundColor: cat.color || '#64748b' }} />
                        <span style={{ fontWeight: 600 }}>{cat.name}</span>
                        <span style={{ fontSize: '11px', color: '#94a3b8' }}>({cat.items?.length || 0} بنود)</span>
                      </div>
                      <div style={{ display: 'flex', gap: '6px' }}>
                        <button className="btn btn-secondary" style={{ padding: '4px 8px', fontSize: '11px' }} onClick={() => { setRevCatForm({ name: cat.name, color: cat.color || '#64748b', icon: cat.icon || 'circle' }); setRevCatEditId(cat.id); }}>تعديل</button>
                        <button className="btn btn-secondary" style={{ padding: '4px 8px', fontSize: '11px', color: '#dc2626' }} onClick={async () => {
                          if (!window.confirm('حذف هذا التصنيف؟')) return;
                          try {
                            await api.delete(`/accounting/revenue-categories/${cat.id}`);
                            setRevenueCategories(prev => prev.filter(c => c.id !== cat.id));
                            if (String(revCatEditId) === String(cat.id)) {
                              setRevCatEditId(null);
                              setRevCatForm({ name: '', color: '#64748b', icon: 'circle' });
                            }
                          } catch { alert('فشل الحذف'); }
                        }}>حذف</button>
                      </div>
                    </div>
                    <div style={{ padding: '8px 14px' }}>
                      <div style={{ display: 'flex', flexWrap: 'wrap', gap: '4px', marginBottom: '6px' }}>
                        {(cat.items || []).map(item => (
                          <span key={item.id} style={{ display: 'inline-flex', alignItems: 'center', gap: '4px', backgroundColor: '#f1f5f9', padding: '3px 10px', borderRadius: '20px', fontSize: '12px' }}>
                            {item.name}
                            <button style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#94a3b8', padding: 0, fontSize: '14px', lineHeight: 1 }} onClick={async () => {
                              try { await api.delete(`/accounting/revenue-categories/${cat.id}/items/${item.id}`); const res = await api.get('/accounting/revenue-categories'); setRevenueCategories(Array.isArray(res.data) ? res.data : []); }
                              catch { alert('فشل الحذف'); }
                            }}>×</button>
                          </span>
                        ))}
                      </div>
                      <div style={{ display: 'flex', gap: '4px' }}>
                        <input className="input-field" style={{ margin: 0, flex: 1, fontSize: '12px' }} placeholder="بند جديد..." value={newItemText[cat.id] || ''} onChange={e => setNewItemText(p => ({ ...p, [cat.id]: e.target.value }))} />
                        <button className="btn btn-secondary" style={{ padding: '4px 10px', fontSize: '11px' }} disabled={!newItemText[cat.id]?.trim()} onClick={async () => {
                          try {
                            await api.post(`/accounting/revenue-categories/${cat.id}/items`, { name: newItemText[cat.id] });
                            const res = await api.get('/accounting/revenue-categories');
                            setRevenueCategories(Array.isArray(res.data) ? res.data : []);
                            setNewItemText(p => ({ ...p, [cat.id]: '' }));
                          } catch { alert('فشل الإضافة'); }
                        }}>+</button>
                      </div>
                    </div>
                  </div>
                ))}
              </div>
            )}
          </div>
        </div>
      )}

      {/* Modal */}
      {showModal && (
        <div style={OVL}>
          <div style={MDL}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '20px' }}>
              <h3 style={{ margin: 0 }}>{modalMode === 'edit' ? 'تعديل' : 'إضافة'} {tabs.find(t => t.id === activeTab)?.label}</h3>
              <button onClick={() => setShowModal(false)} style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#888' }}><X size={20} /></button>
            </div>
            {modalError && <div style={ERR}>{modalError}</div>}
            <form onSubmit={handleSubmit}>
              {activeTab === 'revenue' && (<>{isAdmin && (<><label style={LBL}>نوع الإيراد *</label><div style={{ display: 'flex', gap: '8px', marginBottom: '12px' }}>{[{ v: 'business', label: 'إيراد تشغيلي', hint: 'يُحتسب في ملخص الربحية' },{ v: 'personal', label: 'إيراد شخصي', hint: 'لا يُحتسب في الإيرادات التشغيلية' }].map(opt => (<button key={opt.v} type="button" onClick={() => setRevenueForm(p => ({ ...p, revenue_scope: opt.v }))} style={{ flex: 1, padding: '10px 12px', borderRadius: '8px', border: `2px solid ${(revenueForm.revenue_scope || 'business') === opt.v ? 'var(--primary)' : 'var(--border)'}`, backgroundColor: (revenueForm.revenue_scope || 'business') === opt.v ? '#eef2ff' : '#fff', cursor: 'pointer', textAlign: 'center' }}><div style={{ fontWeight: 600, fontSize: '13px', color: (revenueForm.revenue_scope || 'business') === opt.v ? 'var(--primary)' : '#475569' }}>{opt.label}</div><div style={{ fontSize: '10px', color: '#94a3b8', marginTop: '2px' }}>{opt.hint}</div></button>))}</div></>)}<label style={LBL}>التصنيف *</label><select className="input-field" required value={revenueForm.category_id || ''} onChange={e => { const catId = e.target.value; setRevenueForm(p => ({ ...p, category_id: catId, type: 'other' })); }}><option value="">-- اختر تصنيف --</option>{revenueCategories.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}</select>{revenueForm.category_id && (revenueCategories.find(c => String(c.id) === String(revenueForm.category_id))?.items || []).length > 0 && (<><label style={LBL}>البند</label><select className="input-field" value={revenueForm.description || ''} onChange={e => setRevenueForm(p => ({ ...p, description: e.target.value }))}><option value="">-- اختياري --</option>{(revenueCategories.find(c => String(c.id) === String(revenueForm.category_id))?.items || []).map(item => <option key={item.id} value={item.name}>{item.name}</option>)}</select></>)}<label style={LBL}>المبلغ *</label><input type="number" className="input-field" required min="0" step="0.01" value={revenueForm.amount} onChange={e => setRevenueForm(p => ({ ...p, amount: e.target.value }))} onWheel={e => e.target.blur()} onKeyDown={e => (e.key === 'ArrowUp' || e.key === 'ArrowDown') && e.preventDefault()} /><label style={LBL}>محفظة / حساب (اختياري)</label><select className="input-field" value={revenueForm.cash_account_id} onChange={e => setRevenueForm(p => ({ ...p, cash_account_id: e.target.value }))}><option value="">— بدون —</option>{cashAccounts.map(a => <option key={a.id} value={a.id}>{a.name}</option>)}</select><label style={LBL}>ملاحظات</label><textarea className="input-field" rows={2} value={revenueForm.description} onChange={e => setRevenueForm(p => ({ ...p, description: e.target.value }))} style={{ resize: 'vertical' }} /></>)}
              {activeTab === 'expenses' && (
                <>
                  <label style={LBL}>نوع المصروف *</label>
                  {/* Scope buttons removed */}
                  <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'flex-end', marginBottom: '4px' }}>
                    <label style={{ ...LBL, marginBottom: 0 }}>التصنيف *</label>
                    {canManage && <button type="button" onClick={() => { setShowModal(false); setExpCatForm({ ...EXP_CAT_EMPTY }); setExpEditCatId(null); setExpNewCatItemName(''); setExpShowCatEditor(true); if (expenseCategories.length > 0) setExpManagedCatId(expenseCategories[0].id); setShowExpCatModal(true); }} style={{ border: 'none', background: 'none', color: 'var(--primary)', cursor: 'pointer', fontSize: '12px', fontWeight: 600 }}>إدارة التصنيفات</button>}
                  </div>
                  <div style={{ display: 'grid', gridTemplateColumns: 'repeat(auto-fill,minmax(120px,1fr))', gap: '7px', marginBottom: '12px' }}>
                    {expenseCategories.map((cat) => (
                      <button key={cat.id} type="button"
                        onClick={() => { const sel = expenseCategories.find((c) => String(c.id) === String(cat.id)); setExpenseForm((p) => ({ ...p, category_id: cat.id, category: sel?.name || '', spent_on: '' })); }}
                        style={{ padding: '9px 10px', borderRadius: '10px', border: `2px solid ${String(resolvedExpenseCategoryId) === String(cat.id) ? cat.color : '#e2e8f0'}`, backgroundColor: String(resolvedExpenseCategoryId) === String(cat.id) ? `${cat.color}15` : '#fff', color: String(resolvedExpenseCategoryId) === String(cat.id) ? cat.color : '#64748b', cursor: 'pointer', display: 'flex', alignItems: 'center', gap: '6px', fontWeight: String(resolvedExpenseCategoryId) === String(cat.id) ? 700 : 500, fontSize: '12px' }}>
                        {EXP_ICONS[cat.icon] || EXP_ICONS.circle} {cat.name}
                      </button>
                    ))}
                    {expenseCategories.length === 0 && <div style={{ fontSize: '12px', color: '#dc2626', gridColumn: '1/-1' }}>لا توجد تصنيفات — أضف تصنيفاً أولاً</div>}
                  </div>
                  <label style={LBL}>تاريخ المصروف</label>
                  <input type="date" className="input-field" value={expenseForm.expense_date} onChange={(e) => setExpenseForm((p) => ({ ...p, expense_date: e.target.value }))} />
                  {/* Show product picker if category requires it */}
                  {resolvedExpenseCategoryId && expenseCategories.find(c => String(c.id) === String(resolvedExpenseCategoryId))?.requires_product && (
                    <>
                      <label style={LBL}>المنتجات المرتبطة</label>
                      <div style={{ marginBottom: '12px' }}>
                        <label style={{ display: 'flex', alignItems: 'center', gap: '8px', cursor: 'pointer', fontSize: '13px', marginBottom: '8px' }}>
                          <input type="checkbox" checked={expenseForm.all_products || false} onChange={e => setExpenseForm(p => ({ ...p, all_products: e.target.checked, product_ids: [] }))} />
                          <span style={{ fontWeight: 600 }}>كل المنتجات</span>
                        </label>
                        {!expenseForm.all_products && (
                          <div style={{ display: 'flex', flexWrap: 'wrap', gap: '6px', padding: '10px', border: '1px solid #e2e8f0', borderRadius: '8px', maxHeight: '150px', overflowY: 'auto' }}>
                            {products.map(p => (
                              <label key={p.id} style={{ display: 'flex', alignItems: 'center', gap: '6px', cursor: 'pointer', fontSize: '12px', padding: '4px 8px', borderRadius: '6px', backgroundColor: (expenseForm.product_ids || []).includes(String(p.id)) ? '#eef2ff' : '#f8fafc', border: `1px solid ${(expenseForm.product_ids || []).includes(String(p.id)) ? 'var(--primary)' : '#e2e8f0'}` }}>
                                <input type="checkbox" checked={(expenseForm.product_ids || []).includes(String(p.id))} onChange={e => {
                                  const id = String(p.id);
                                  setExpenseForm(prev => ({
                                    ...prev,
                                    product_ids: e.target.checked
                                      ? [...(prev.product_ids || []), id]
                                      : (prev.product_ids || []).filter(x => x !== id)
                                  }));
                                }} />
                                {p.name}
                              </label>
                            ))}
                          </div>
                        )}
                      </div>
                    </>
                  )}
                  <label style={LBL}>المبلغ *</label>
                  <input type="number" className="input-field" required min="0" step="0.01" value={expenseForm.amount} onChange={(e) => setExpenseForm((p) => ({ ...p, amount: e.target.value }))} onWheel={e => e.target.blur()} onKeyDown={e => (e.key === 'ArrowUp' || e.key === 'ArrowDown') && e.preventDefault()} />
                  <label style={LBL}>محفظة الدفع (اختياري)</label>
                  <select className="input-field" value={expenseForm.cash_account_id} onChange={(e) => setExpenseForm((p) => ({ ...p, cash_account_id: e.target.value }))}>
                    <option value="">— بدون —</option>
                    {cashAccounts.map((a) => (
                      <option key={a.id} value={a.id}>{a.name}</option>
                    ))}
                  </select>
                  <label style={LBL}>البند (اختياري)</label>
                  <select
                    className="input-field"
                    value={selectedSpentOnOption}
                    onChange={(e) => {
                      const value = e.target.value;
                      if (value === NEW_EXPENSE_SUB_CATEGORY) {
                        setIsCreatingNewExpenseSubCategory(true);
                        setExpenseForm((p) => ({ ...p, spent_on: '' }));
                        return;
                      }
                      setIsCreatingNewExpenseSubCategory(false);
                      if (value === '') {
                        setExpenseForm((p) => ({ ...p, spent_on: '' }));
                        return;
                      }
                      setExpenseForm((p) => ({ ...p, spent_on: value }));
                    }}
                  >
                    <option value="">— بدون —</option>
                    {selectedSubCategoryOptions.map((opt) => (
                      <option key={opt} value={opt}>{opt}</option>
                    ))}
                    <option value={NEW_EXPENSE_SUB_CATEGORY}>+ بند جديد...</option>
                  </select>
                  {selectedSpentOnOption === NEW_EXPENSE_SUB_CATEGORY && (
                    <input
                      className="input-field"
                      value={expenseForm.spent_on}
                      onChange={(e) => setExpenseForm((p) => ({ ...p, spent_on: e.target.value }))}
                      placeholder="اكتب بند جديد مثل: إيجار محل"
                    />
                  )}
                  {expenseForm.category && selectedSubCategoryOptions.length > 0 && (
                    <div style={{ fontSize: '11px', color: 'var(--text-muted)', marginTop: '-6px', marginBottom: '6px' }}>
                      بنود محفوظة تحت "{expenseForm.category}": {selectedSubCategoryOptions.slice(0, 4).join('، ')}{selectedSubCategoryOptions.length > 4 ? ' ...' : ''}
                    </div>
                  )}
                  <label style={LBL}>الوصف *</label>
                  <textarea className="input-field" rows={2} required value={expenseForm.description} onChange={(e) => setExpenseForm((p) => ({ ...p, description: e.target.value }))} style={{ resize: 'vertical' }} />
                </>
              )}
              {activeTab === 'collections' && (() => {
                const currentOrderWithSettlement = filteredPending.find(o => String(o.id) === String(collectionForm.order_id) || String(o.order_number) === String(collectionForm.order_id));
                const hasSettlement = currentOrderWithSettlement?.shipping_settlement?.total_fees !== null && currentOrderWithSettlement?.shipping_settlement?.total_fees !== undefined;
                const editingCollection = collections.find(c => c.id === editId);
                const isSettled = hasSettlement || (editingCollection?.provider_total_fees !== null && editingCollection?.provider_total_fees !== undefined);

                return (
                  <>
                    {modalMode !== 'edit' && (
                      <>
                        <label style={LBL}>رقم الطلب (Order ID) *</label>
                        <input className="input-field" required value={collectionForm.order_id} onChange={e=>setCollectionForm(p=>({...p,order_id:e.target.value}))}/>
                      </>
                    )}
                    <>
                      <label style={LBL}>{collectionForm.financial_status === 'collected' ? 'محفظة التحصيل (اختياري)' : 'المحفظة المراد خصم الشحن منها (اختياري)'}</label>
                      <select className="input-field" value={collectionForm.cash_account_id} onChange={e=>setCollectionForm(p=>({...p,cash_account_id:e.target.value}))}>
                        <option value="">— بدون —</option>
                        {cashAccounts.map(a=><option key={a.id} value={a.id}>{a.name}</option>)}
                      </select>
                    </>
                    <label style={LBL}>المبلغ المحصل من العميل</label>
                    <input type="number" className="input-field" min="0" step="0.01" value={collectionForm.collected_amount} onChange={e=>setCollectionForm(p=>({...p,collected_amount:e.target.value}))} onWheel={e => e.target.blur()} onKeyDown={e => (e.key === 'ArrowUp' || e.key === 'ArrowDown') && e.preventDefault()}/>
                    
                    <label style={LBL}>تكلفة الشحن الفعلية</label>
                    <input
                      type="number"
                      className="input-field"
                      min="0"
                      step="0.01"
                      placeholder={isSettled ? "مؤكد من شركة الشحن" : "اتركه فارغًا للسعر المتفق"}
                      disabled={isSettled}
                      value={collectionForm.shipping_cost}
                      onChange={e=>setCollectionForm(p=>({...p,shipping_cost:e.target.value}))}
                      onWheel={e => e.target.blur()}
                      onKeyDown={e => (e.key === 'ArrowUp' || e.key === 'ArrowDown') && e.preventDefault()}
                    />
                    {isSettled && (
                      <div style={{ fontSize: '11px', color: '#4f46e5', marginTop: '-6px', marginBottom: '8px', display: 'flex', alignItems: 'center', gap: '4px', fontWeight: 600 }}>
                        <Lock size={11} /> تم تأكيد القيمة وتأمينها من شركة الشحن (غير قابلة للتعديل)
                      </div>
                    )}
                    
                    <label style={LBL}>ملاحظات</label>
                    <textarea className="input-field" rows={2} value={collectionForm.notes} onChange={e=>setCollectionForm(p=>({...p,notes:e.target.value}))}/>
                  </>
                );
              })()}
              {activeTab === 'campaigns' && (
                <>
                  <label style={LBL}>اسم الحملة *</label>
                  <input className="input-field" required value={campaignForm.name} onChange={e => setCampaignForm(p => ({ ...p, name: e.target.value }))} />

                  <label style={LBL}>المنصة الإعلانية *</label>
                  <div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap', marginBottom: '12px' }}>
                    {[
                      { v: 'facebook',  label: 'Facebook',  color: '#1877f2' },
                      { v: 'instagram', label: 'Instagram', color: '#e1306c' },
                      { v: 'tiktok',    label: 'TikTok',    color: '#010101' },
                      { v: 'google',    label: 'Google',    color: '#ea4335' },
                      { v: 'other',     label: 'أخرى',      color: '#64748b' },
                    ].map(opt => (
                      <button key={opt.v} type="button"
                        onClick={() => setCampaignForm(p => ({ ...p, platform: opt.v }))}
                        style={{ padding: '7px 14px', borderRadius: '8px', border: `2px solid ${campaignForm.platform === opt.v ? opt.color : '#e2e8f0'}`, backgroundColor: campaignForm.platform === opt.v ? `${opt.color}15` : '#fff', color: campaignForm.platform === opt.v ? opt.color : '#64748b', cursor: 'pointer', fontWeight: campaignForm.platform === opt.v ? 700 : 500, fontSize: '12px' }}>
                        {opt.label}
                      </button>
                    ))}
                  </div>

                  <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '12px' }}>
                    <div>
                      <label style={LBL}>المنتج</label>
                      <select className="input-field" style={{ marginBottom: 0 }} value={campaignForm.product_id} onChange={e => setCampaignForm(p => ({ ...p, product_id: e.target.value }))}>
                        <option value="">-- اختياري --</option>
                        {products.map(p => <option key={p.id} value={p.id}>{p.name}</option>)}
                      </select>
                    </div>
                    <div>
                      <label style={LBL}>المتجر</label>
                      <select className="input-field" style={{ marginBottom: 0 }} value={campaignForm.store_id} onChange={e => setCampaignForm(p => ({ ...p, store_id: e.target.value }))}>
                        <option value="">-- اختياري --</option>
                        {stores.map(s => <option key={s.id} value={s.id}>{s.name}</option>)}
                      </select>
                    </div>
                  </div>

                  <label style={LBL}>الميزانية *</label>
                  <input type="number" className="input-field" required min="0" step="0.01" value={campaignForm.budget} onChange={e => setCampaignForm(p => ({ ...p, budget: e.target.value }))} onWheel={e => e.target.blur()} onKeyDown={e => (e.key === 'ArrowUp' || e.key === 'ArrowDown') && e.preventDefault()} />

                  <div style={{ display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '12px' }}>
                    <div>
                      <label style={LBL}>تاريخ البداية *</label>
                      <input type="date" className="input-field" required style={{ marginBottom: 0 }} value={campaignForm.start_date} onChange={e => setCampaignForm(p => ({ ...p, start_date: e.target.value }))} />
                    </div>
                    <div>
                      <label style={LBL}>تاريخ النهاية *</label>
                      <input type="date" className="input-field" required style={{ marginBottom: 0 }} value={campaignForm.end_date} onChange={e => setCampaignForm(p => ({ ...p, end_date: e.target.value }))} />
                    </div>
                  </div>

                  <label style={LBL}>ملاحظات</label>
                  <textarea className="input-field" rows={2} value={campaignForm.notes} onChange={e => setCampaignForm(p => ({ ...p, notes: e.target.value }))} style={{ resize: 'vertical' }} />
                </>
              )}
              <div style={{ display: 'flex', gap: '8px', justifyContent: 'flex-end', marginTop: '20px' }}>
                <button type="button" className="btn btn-secondary" onClick={() => setShowModal(false)}>إلغاء</button>
                <button type="submit" className="btn" disabled={saving}>{saving ? 'جاري الحفظ...' : 'حفظ'}</button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
};



export default AccountingManager;
