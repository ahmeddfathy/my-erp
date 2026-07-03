import React, { useState, useEffect } from 'react';
import api from '../../config/api';
import { useAuth } from '../01-foundation/app-shell-auth/AuthContext';
import { useToast } from '../../components/ToastNotification';
import { useConfirm } from '../../components/ConfirmDialog';
import ReadyShipmentsManager from './ReadyShipmentsManager';
import ShippingImportModal, { ShippingImportHistory } from './ShippingImportModal';

// Subcomponents and layout components
import ShippingStats from './components/ShippingStats';
import ShippingToolbar from './components/ShippingToolbar';
import ShippingStatusTabs from './components/ShippingStatusTabs';
import ShippingTable from './components/ShippingTable';
import CreateShipmentModal from './components/CreateShipmentModal';
import UpdateStatusModal from './components/UpdateStatusModal';
import ShippingDetailModal from './components/ShippingDetailModal';
import ShippingCompaniesList from './components/ShippingCompaniesList';
import ShippingCompanyModal from './components/ShippingCompanyModal';

// Constants and imports
import {
  STATUS_STYLE,
  TABS,
} from './shippingConstants';
import {
  History,
  FileSpreadsheet,
  Copy,
} from 'lucide-react';

const PER_PAGE = 200;

export default function ShippingManager() {
  const { hasPermission } = useAuth();
  const toast = useToast();
  const confirm = useConfirm();

  const handleCopyText = (text, typeLabel = 'رقم الطلب') => {
    if (!text) return;
    navigator.clipboard.writeText(text);
    toast.success(`تم نسخ ${typeLabel} بنجاح: ${text}`);
  };

  const allowedTabs = ['shipments', 'ready', 'companies'];
  
  const defaultTab = 'shipments';
  const [tab, setTabState] = useState(() => {
    const saved = localStorage.getItem('shipping_manager_tab');
    return (saved && allowedTabs.includes(saved)) ? saved : defaultTab;
  });
  const setTab = (newTab) => {
    if (allowedTabs.includes(newTab)) {
      localStorage.setItem('shipping_manager_tab', newTab);
      setTabState(newTab);
    }
  };
  const [shipments, setShipments] = useState([]);
  const [readyOrders, setReadyOrders] = useState([]);
  const [companies, setCompanies] = useState([]);
  const [loading, setLoading] = useState(true);
  const [carriersLoading, setCarriersLoading] = useState(true);

  const [filterStatus,    setFilterStatus]    = useState('');
  const [filterCompany,   setFilterCompany]   = useState('');
  const [filterGov,       setFilterGov]       = useState('');
  const [filterPendingWaybill, setFilterPendingWaybill] = useState(false);
  const [filterShipmentType, setFilterShipmentType] = useState('');
  const [searchTerm,      setSearchTerm]      = useState('');
  const [filterDateFrom,  setFilterDateFrom]  = useState('');
  const [filterDateTo,    setFilterDateTo]    = useState('');
  const [stats,           setStats]           = useState({ total: 0, created: 0, in_transit: 0, out_for_delivery: 0, delivered: 0, exception: 0, returned_failed: 0, pending_awb: 0 });

  // Pagination
  const [page,      setPage]      = useState(1);
  const [totalPages,setTotalPages]= useState(1);

  // Bulk selection
  const [selected, setSelected] = useState(new Set());

  // Detail modal
  const [showDetail, setShowDetail] = useState(null);

  const hasBostaAccounts = companies.some(c => c.is_bosta_account);
  const integratedCompanies = hasBostaAccounts ? companies.filter(c => c.is_bosta_account) : companies;
  // Create shipment modal
  const [showCreate, setShowCreate] = useState(false);
  const [createForm, setCreateForm] = useState({ order_id: '', type: 'manual', shipping_company_id: '', notes: '', bosta_package_type: 'Small' });
  const [saving, setSaving] = useState(false);
  const [createError, setCreateError] = useState('');

  // Status update
  const [updatingId, setUpdatingId] = useState(null);
  const [statusForm, setStatusForm] = useState({ status: '', actual_cost: '', notes: '' });
  const [showStatusModal, setShowStatusModal] = useState(false);

  // Company modal
  const [showCompanyModal, setShowCompanyModal] = useState(false);
  const [companyForm, setCompanyForm] = useState({
    name: '',
    phone: '',
    is_bosta_account: false,
    bosta_api_key: '',
    bosta_base_url: '',
    bosta_business_location_id: '',
    bosta_package_type: '',
    rates: []
  });
  const [editCompany, setEditCompany] = useState(null);

  const [showImportModal, setShowImportModal]   = useState(false);
  const [showImportHistory, setShowImportHistory] = useState(false);

  const [newWaybill, setNewWaybill] = useState('');

  // Inline waybill editing and bulk export selected
  const [waybillValues, setWaybillValues] = useState({});
  const [savingWaybill, setSavingWaybill] = useState(null);

  const handleWaybillChange = (id, val) => {
    setWaybillValues(prev => ({ ...prev, [id]: val }));
  };

  const handleSaveWaybill = async (id) => {
    const val = waybillValues[id];
    setSavingWaybill(id);
    try {
      await api.put(`/shipments/${id}`, { waybill_number: val });
      toast.success('تم تحديث رقم البوليصة بنجاح');
      fetchAll();
    } catch (err) {
      toast.error(err.response?.data?.message || 'فشل تحديث البوليصة');
    } finally {
      setSavingWaybill(null);
    }
  };

  const handleExportSelected = async () => {
    if (selected.size === 0) return;
    const params = new URLSearchParams();
    [...selected].forEach(id => params.append('shipment_ids[]', id));
    try {
      const res = await api.get(`/shipments/export?${params}`, { responseType: 'blob' });
      const url = URL.createObjectURL(res.data);
      const a = document.createElement('a'); a.href = url; a.download = `selected_shipments_${Date.now()}.xlsx`; a.click();
      URL.revokeObjectURL(url);
      toast.success('تم تصدير الشحنات المحددة بنجاح');
    } catch { toast.error('فشل تصدير الشحنات المحددة'); }
  };

  const [selectedCompanyId, setSelectedCompanyId] = useState(null);

  // Auto select first company if not selected yet
  useEffect(() => {
    if (companies.length > 0 && !selectedCompanyId) {
      setSelectedCompanyId(String(companies[0].id));
    }
  }, [companies, selectedCompanyId]);

  const fetchShipments = async (pg = 1) => {
    const params = new URLSearchParams({ page: pg, per_page: PER_PAGE });
    if (filterPendingWaybill) {
      params.set('status', 'pending_awb');
    } else if (filterStatus) {
      params.set('status', filterStatus);
    }
    if (filterCompany)       params.set('company_id',    filterCompany);
    if (filterGov)           params.set('governorate',   filterGov);
    if (filterShipmentType)  params.set('shipment_type', filterShipmentType);
    if (searchTerm)          params.set('search',         searchTerm);
    if (filterDateFrom)      params.set('date_from',     filterDateFrom);
    if (filterDateTo)        params.set('date_to',       filterDateTo);

    const res = await api.get(`/shipments?${params}`);
    const d = res.data;
    setShipments(d.data ?? d ?? []);
    setTotalPages(d.last_page ?? 1);
    setPage(d.current_page ?? pg);
    if (d.stats) {
      setStats(d.stats);
    }
  };

  const fetchAll = async () => {
    setLoading(true);
    try {
      const params = new URLSearchParams({ page: 1, per_page: PER_PAGE });
      if (filterPendingWaybill) {
        params.set('status', 'pending_awb');
      } else if (filterStatus) {
        params.set('status', filterStatus);
      }
      if (filterCompany)       params.set('company_id',    filterCompany);
      if (filterGov)           params.set('governorate',   filterGov);
      if (filterShipmentType)  params.set('shipment_type', filterShipmentType);
      if (searchTerm)          params.set('search',         searchTerm);
      if (filterDateFrom)      params.set('date_from',     filterDateFrom);
      if (filterDateTo)        params.set('date_to',       filterDateTo);

      const [shRes, rdRes] = await Promise.allSettled([
        api.get(`/shipments?${params}`),
        api.get('/shipments/ready-to-ship'),
      ]);
      if (shRes.status === 'fulfilled') {
        const d = shRes.value.data;
        setShipments(d.data ?? []);
        setTotalPages(d.last_page ?? 1);
        if (d.stats) {
          setStats(d.stats);
        }
      }
      if (rdRes.status === 'fulfilled') setReadyOrders(rdRes.value.data?.data ?? rdRes.value.data ?? []);
    } finally { setLoading(false); }

    setCarriersLoading(true);
    api.get('/shipping-companies')
      .then((coRes) => {
        setCompanies(coRes.value?.data ?? coRes.data ?? []);
      })
      .catch(() => {})
      .finally(() => setCarriersLoading(false));
  };

  // eslint-disable-next-line react-hooks/exhaustive-deps
  useEffect(() => { fetchAll(); }, []);
  // eslint-disable-next-line react-hooks/exhaustive-deps
  useEffect(() => { fetchShipments(1); }, [filterStatus, filterCompany, filterGov, filterPendingWaybill, filterShipmentType, searchTerm, filterDateFrom, filterDateTo]);

  // ── Cancel Shipment ───────────────────────────────────────────────────────
  const handleCancel = async (shipment) => {
    const ok = await confirm({ title: 'إلغاء الشحنة', message: `إلغاء شحنة ${shipment.waybill_number}?`, type: 'danger' });
    if (!ok) return;
    try {
      await api.post(`/shipments/${shipment.id}/cancel`, { reason: 'تم الإلغاء بواسطة المشغل' });
      toast.success('تم إلغاء الشحنة');
      fetchShipments(page);
    } catch (err) { toast.error(err.response?.data?.message || 'فشل الإلغاء'); }
  };

  // ── Show Detail ───────────────────────────────────────────────────────────
  const handleShowDetail = async (id) => {
    try {
      const res = await api.get(`/shipments/${id}`);
      setShowDetail(res.data);
      setNewWaybill(res.data.waybill_number || '');
    } catch {
      toast.error('فشل تحميل التفاصيل');
    }
  };

  const handlePrintBostaAwb = async (shipmentId) => {
    try {
      const res = await api.post('/shipments/bosta-awb', {
        shipment_ids: [shipmentId],
        type: 'A6'
      }, { responseType: 'blob' });

      if (res.headers['content-type']?.includes('application/json')) {
        const text = await res.data.text();
        const obj = JSON.parse(text);
        toast.info(obj.message);
      } else {
        const url = URL.createObjectURL(res.data);
        window.open(url, '_blank');
      }
    } catch (err) {
      let errMsg = 'فشل تحميل بوليصة بوسطة الرسمية';
      if (err.response?.data instanceof Blob) {
        try {
          const text = await err.response.data.text();
          const obj = JSON.parse(text);
          errMsg = obj.message || errMsg;
        } catch {
          /* ignore error reading blob text */
        }
      } else if (err.response?.data?.message) {
        errMsg = err.response.data.message;
      } else if (err.message) {
        errMsg = err.message;
      }
      toast.error(errMsg);
    }
  };

  const toggleSelect = (id) => setSelected(prev => { const n = new Set(prev); n.has(id) ? n.delete(id) : n.add(id); return n; });
  const toggleAll = () => setSelected(prev => prev.size === shipments.length ? new Set() : new Set(shipments.map(s => s.id)));

  // ── Create Shipment ────────────────────────────────────────────────────────
  const handleCreateShipment = async (e) => {
    e.preventDefault(); setSaving(true); setCreateError('');
    try {
      const orderId = Number(createForm.order_id);
      const payload = {
        order_id: orderId,
        type: createForm.type,
        shipping_company_id: createForm.shipping_company_id ? Number(createForm.shipping_company_id) : null,
        notes: createForm.notes || '',
        ...(createForm.type === 'integrated' ? { bosta_package_type: String(createForm.bosta_package_type || 'Small').replace(/[\u200B-\u200D\uFEFF]/g, '') } : {}),
      };
      const res = await api.post('/shipments', payload);
      toast.success(res?.data?.message || 'تم إنشاء الشحنة');
      setShowCreate(false);
      fetchAll();
    } catch (err) {
      setCreateError(err.response?.data?.error || err.response?.data?.message || 'فشل الإنشاء');
    } finally { setSaving(false); }
  };

  const openCreateFor = (order, options = {}) => {
    const preferredType = options?.preferredType === 'integrated' ? 'integrated' : 'manual';
    const carrierId = options?.shipping_company_id || '';
    setCreateForm({
      order_id: order.id,
      type: preferredType,
      shipping_company_id: carrierId,
      notes: '',
      bosta_package_type: 'Small',
    });
    setCreateError('');
    setShowCreate(true);
  };

  // ── Update Status ──────────────────────────────────────────────────────────
  const openStatusModal = (shipment) => {
    setUpdatingId(shipment.id);
    setStatusForm({ status: shipment.status, actual_cost: shipment.actual_cost || '', notes: '' });
    setShowStatusModal(true);
  };

  const handleUpdateStatus = async (e) => {
    e.preventDefault(); setSaving(true);
    try {
      await api.put(`/shipments/${updatingId}/status`, statusForm);
      setShowStatusModal(false);
      fetchAll();
    } catch (err) { toast.error(err.response?.data?.error || 'فشل التحديث'); }
    finally { setSaving(false); }
  };

  // ── Company CRUD ───────────────────────────────────────────────────────────
  const openCompanyModal = (co = null) => {
    setEditCompany(co);
    setCompanyForm(co ? {
      name: co.name,
      phone: co.phone || '',
      is_bosta_account: Boolean(co.is_bosta_account),
      bosta_api_key: '',
      bosta_base_url: co.bosta_base_url || '',
      bosta_business_location_id: co.bosta_business_location_id || '',
      bosta_package_type: co.bosta_package_type || '',
      rates: co.rates || []
    } : {
      name: '',
      phone: '',
      is_bosta_account: false,
      bosta_api_key: '',
      bosta_base_url: '',
      bosta_business_location_id: '',
      bosta_package_type: '',
      rates: []
    });
    setShowCompanyModal(true);
  };

  const handleCompanySubmit = async (e) => {
    e.preventDefault(); setSaving(true);
    try {
      const payload = {
        name: companyForm.name,
        phone: companyForm.phone,
        is_bosta_account: companyForm.is_bosta_account,
        bosta_api_key: companyForm.bosta_api_key,
        bosta_base_url: companyForm.bosta_base_url,
        bosta_business_location_id: companyForm.bosta_business_location_id,
        bosta_package_type: companyForm.bosta_package_type || null,
        rates: companyForm.rates
      };
      if (editCompany) {
        await api.put(`/shipping-companies/${editCompany.id}`, payload);
        if (companyForm.rates.length) await api.put(`/shipping-companies/${editCompany.id}/rates`, { rates: companyForm.rates });
      } else {
        await api.post('/shipping-companies', payload);
      }
      setShowCompanyModal(false); fetchAll();
    } catch (err) { toast.error(err.response?.data?.message || 'فشل الحفظ'); }
    finally { setSaving(false); }
  };

  return (
    <div>
      {/* Shipping Import Modals */}
      {showImportModal && (
        <ShippingImportModal
          onClose={() => setShowImportModal(false)}
          onImported={() => { fetchAll(); }}
          allowedTemplates={['awb', 'status']}
          companies={companies}
        />
      )}
      {showImportHistory && (
        <ShippingImportHistory
          open={showImportHistory}
          onClose={() => setShowImportHistory(false)}
        />
      )}

      {/* Create Shipment Modal */}
      <CreateShipmentModal
        showCreate={showCreate}
        setShowCreate={setShowCreate}
        createForm={createForm}
        setCreateForm={setCreateForm}
        createError={createError}
        saving={saving}
        carriersLoading={carriersLoading}
        companies={companies}
        integratedCompanies={integratedCompanies}
        handleCreateShipment={handleCreateShipment}
      />

      {/* Status Update Modal */}
      <UpdateStatusModal
        showStatusModal={showStatusModal}
        setShowStatusModal={setShowStatusModal}
        statusForm={statusForm}
        setStatusForm={setStatusForm}
        saving={saving}
        handleUpdateStatus={handleUpdateStatus}
      />

      {/* Company Modal */}
      <ShippingCompanyModal
        showCompanyModal={showCompanyModal}
        setShowCompanyModal={setShowCompanyModal}
        companyForm={companyForm}
        setCompanyForm={setCompanyForm}
        editCompany={editCompany}
        saving={saving}
        handleCompanySubmit={handleCompanySubmit}
      />

      {/* Header */}
      <div className="card" style={{ marginBottom: '16px', padding: '16px 24px', display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
        <div>
          <h2 style={{ margin: 0, fontSize: '1.875rem', fontWeight: 800, color: '#1e293b' }}>إدارة الشحنات</h2>
          <p style={{ margin: '4px 0 0', color: 'var(--text-muted)', fontSize: '14px', fontWeight: 600 }}>
            {shipments.length} شحنات · {readyOrders.length} بانتظار الشحن
          </p>
        </div>
        <div style={{ display:'flex', gap:'8px', alignItems:'center' }}>
          {hasPermission('shipping.manage') && (
            <>
              <button
                className="btn btn-secondary"
                onClick={() => setShowImportHistory(true)}
                style={{ fontSize:'13px', display:'flex', alignItems:'center', gap:'6px' }}
              >
                <History size={14} /> سجل الاستيرادات
              </button>
              <button
                className="btn btn-primary"
                onClick={() => setShowImportModal(true)}
                style={{ fontSize:'13px', display:'flex', alignItems:'center', gap:'6px' }}
              >
                <FileSpreadsheet size={14} /> استيراد ملف شحن
              </button>
            </>
          )}
          <button className="btn btn-secondary" onClick={fetchAll} style={{ fontSize: '13px' }}>↻ تحديث</button>
        </div>
      </div>

      {/* Tabs */}
      <div style={{ display: 'flex', gap: '4px', marginBottom: '16px', backgroundColor: 'var(--card-bg)', padding: '4px', borderRadius: 'var(--radius-md)', width: 'fit-content', border: '1px solid var(--border)' }}>
        {TABS.filter(t => {
          if (t.key === 'companies') return hasPermission('shipping.manage');
          return true;
        }).map(t => (
          <button
            key={t.key}
            onClick={() => setTab(t.key)}
            style={{
              padding: '8px 16px',
              borderRadius: 'var(--radius-sm)',
              border: 'none',
              cursor: 'pointer',
              fontWeight: tab === t.key ? 600 : 500,
              backgroundColor: tab === t.key ? 'var(--primary-bg)' : 'transparent',
              color: tab === t.key ? 'var(--primary)' : 'var(--text-secondary)',
              fontSize: '13px',
              display: 'inline-flex',
              alignItems: 'center',
              gap: '6px',
            }}
          >
            {t.icon}
            {t.label}
            {t.key === 'ready' && readyOrders.length > 0 && <span style={{ marginLeft: '4px', backgroundColor: 'var(--danger)', color: '#fff', borderRadius: '10px', padding: '2px 8px', fontSize: '11px', fontWeight: 700 }}>{readyOrders.length}</span>}
          </button>
        ))}
      </div>

      {/* ── Shipments Tab ── */}
      {tab === 'shipments' && (
        <div style={{ display: 'flex', flexDirection: 'column', gap: '16px' }}>
          {/* Dynamic title for stats */}
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '-4px' }}>
            <h4 style={{ margin: 0, fontSize: '15px', fontWeight: 700, color: '#475569' }}>
              {filterShipmentType === 'standard' && 'إحصائيات شحنات البيع'}
              {filterShipmentType === 'exchange' && 'إحصائيات شحنات الاستبدال'}
              {filterShipmentType === 'return' && 'إحصائيات شحنات الاسترجاع'}
              {(!filterShipmentType || filterShipmentType === '') && 'إحصائيات الشحن'}
            </h4>
          </div>

          {/* Stats Cards */}
          <ShippingStats stats={stats} />

          <div className="card">
            <ShippingToolbar
              shipmentsCount={shipments.length}
              searchTerm={searchTerm}
              setSearchTerm={setSearchTerm}
              filterShipmentType={filterShipmentType}
              setFilterShipmentType={setFilterShipmentType}
              filterGov={filterGov}
              setFilterGov={setFilterGov}
              filterCompany={filterCompany}
              setFilterCompany={setFilterCompany}
              companies={companies}
              filterDateFrom={filterDateFrom}
              setFilterDateFrom={setFilterDateFrom}
              filterDateTo={filterDateTo}
              setFilterDateTo={setFilterDateTo}
            />

            {/* ── Status Filter Tabs ── */}
            <ShippingStatusTabs
              filterPendingWaybill={filterPendingWaybill}
              setFilterPendingWaybill={setFilterPendingWaybill}
              filterStatus={filterStatus}
              setFilterStatus={setFilterStatus}
              filterShipmentType={filterShipmentType}
            />

            <ShippingTable
              loading={loading}
              filteredShipments={shipments}
              selected={selected}
              toggleAll={toggleAll}
              toggleSelect={toggleSelect}
              waybillValues={waybillValues}
              handleWaybillChange={handleWaybillChange}
              handleSaveWaybill={handleSaveWaybill}
              savingWaybill={savingWaybill}
              openStatusModal={openStatusModal}
              handleCancel={handleCancel}
              handlePrintBostaAwb={handlePrintBostaAwb}
              handleShowDetail={handleShowDetail}
              handleCopyText={handleCopyText}
              page={page}
              totalPages={totalPages}
              fetchShipments={fetchShipments}
            />
          </div>

          {/* Floating Action Bar for Bulk Shipment Export/Cancel */}
          {selected.size > 0 && (
            <div style={{
              position: 'fixed',
              bottom: '24px',
              right: '50%',
              transform: 'translateX(50%)',
              zIndex: 999,
              backgroundColor: '#fff',
              borderRadius: '12px',
              boxShadow: '0 10px 25px -5px rgba(0, 0, 0, 0.15), 0 8px 10px -6px rgba(0, 0, 0, 0.15)',
              border: '1px solid #cbd5e1',
              padding: '12px 24px',
              display: 'flex',
              alignItems: 'center',
              gap: '16px',
            }}>
              <span style={{ fontSize: '13px', fontWeight: 700, color: 'var(--text-muted)' }}>
                تم تحديد <strong style={{ color: '#4f46e5', fontSize: '15px' }}>{selected.size}</strong> شحنة
              </span>
              <button 
                className="btn btn-primary" 
                onClick={handleExportSelected} 
                style={{ 
                  display: 'inline-flex', 
                  alignItems: 'center', 
                  gap: '6px', 
                  backgroundColor: '#4f46e5', 
                  color: '#fff',
                  border: 'none',
                  padding: '8px 16px',
                  borderRadius: '8px',
                  fontWeight: 600,
                  boxShadow: '0 4px 6px -1px rgba(79, 70, 229, 0.2)'
                }}
              >
                <FileSpreadsheet size={14} /> تصدير الشحنات المحددة (Excel)
              </button>
              <button 
                className="btn btn-secondary" 
                onClick={() => setSelected(new Set())}
                style={{ padding: '8px 12px', fontSize: '12px' }}
              >
                إلغاء التحديد
              </button>
            </div>
          )}
        </div>
      )}

      {/* ── Ready to Ship Tab ── */}
      {tab === 'ready' && (
        <ReadyShipmentsManager
          readyOrders={readyOrders}
          companies={companies}
          carriersLoading={carriersLoading}
          onRefresh={fetchAll}
          onSingleCreate={openCreateFor}
        />
      )}

      {/* ── Companies Tab ── */}
      {tab === 'companies' && (
        <div className="card">
          <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '20px', flexWrap: 'wrap', gap: '12px' }}>
            <h3 style={{ margin: 0 }}>شركات الشحن</h3>
            <button className="btn" onClick={() => openCompanyModal()}>+ إضافة شركة جديدة</button>
          </div>

          <ShippingCompaniesList
            loading={loading}
            companies={companies}
            selectedCompanyId={selectedCompanyId}
            setSelectedCompanyId={setSelectedCompanyId}
            openCompanyModal={openCompanyModal}
          />
        </div>
      )}

      {/* Shipment Detail Modal */}
      <ShippingDetailModal
        showDetail={showDetail}
        setShowDetail={setShowDetail}
        newWaybill={newWaybill}
        setNewWaybill={setNewWaybill}
        saving={saving}
        setSaving={setSaving}
        toast={toast}
        fetchAll={fetchAll}
      />
    </div>
  );
}
