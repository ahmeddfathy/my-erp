import React from 'react';
import { List, LayoutGrid, Search, RefreshCw, Filter, ChevronDown } from 'lucide-react';
import { STATUS_FILTER_TABS, statusFilterRow, statusFilterLabel, statusFilterTabs, statusFilterButton } from '../ordersConstants';

const OrdersToolbar = ({
  viewStyle,
  setViewStyle,
  search,
  setSearch,
  fetchAll,
  filterStatus,
  setFilterStatus,
  showMsgFilters,
  setShowMsgFilters,
  hasMessageFilters,
  minMessages,
  setMinMessages,
  maxMessages,
  setMaxMessages,
  msgDateFrom,
  setMsgDateFrom,
  msgDateTo,
  setMsgDateTo,
  showHoldFilters,
  setShowHoldFilters,
  hasHoldFilters,
  holdDateFrom,
  setHoldDateFrom,
  holdDateTo,
  setHoldDateTo,
  followupDateFrom,
  setFollowupDateFrom,
  followupDateTo,
  setFollowupDateTo,
}) => {
  return (
    <div
      style={{
        marginBottom: '24px',
        padding: '16px 24px',
        display: 'flex',
        justifyContent: 'space-between',
        alignItems: 'center',
        flexWrap: 'wrap',
        gap: '16px',
        backgroundColor: '#ffffff',
        borderRadius: '18px',
        border: '1px solid #e2e8f0',
        boxShadow: '0 2px 10px rgba(15, 23, 42, 0.05)',
      }}
    >
      <div style={{ display: 'flex', gap: '6px', alignItems: 'center', background: 'rgba(0,0,0,0.03)', padding: '6px', borderRadius: '16px' }}>
        <button className={`btn-magic ${viewStyle === 'list' ? '' : 'btn-ghost'}`} onClick={() => setViewStyle('list')} style={{ padding: '8px 16px', borderRadius: '12px', fontSize: '13px', boxShadow: viewStyle === 'list' ? undefined : 'none' }}>
          <List size={18} style={{ marginLeft: '6px' }} /> قائمة
        </button>
        <button className={`btn-magic ${viewStyle === 'kanban' ? '' : 'btn-ghost'}`} onClick={() => setViewStyle('kanban')} style={{ padding: '8px 16px', borderRadius: '12px', fontSize: '13px', boxShadow: viewStyle === 'kanban' ? undefined : 'none' }}>
          <LayoutGrid size={18} style={{ marginLeft: '6px' }} /> كانبان
        </button>
      </div>

      <div style={{ display: 'flex', gap: '12px', flexWrap: 'wrap', alignItems: 'center' }}>
        <div style={{ position: 'relative' }}>
          <Search size={18} style={{ position: 'absolute', right: '14px', top: '14px', color: '#94a3b8' }} />
          <input
            className="input-field"
            style={{ margin: 0, width: '280px', paddingRight: '42px', borderRadius: '16px' }}
            placeholder="بحث برقم الطلب، الاسم أو الهاتف..."
            value={search}
            onChange={e => setSearch(e.target.value)}
          />
        </div>
        <button className="btn-secondary" onClick={() => fetchAll()} style={{ padding: '12px 16px', borderRadius: '14px', display: 'flex', gap: '8px', alignItems: 'center' }}>
          <RefreshCw size={16} /> تحديث
        </button>
      </div>

      <div style={statusFilterRow}>
        <div style={statusFilterLabel}>
          <Filter size={15} />
          <span>الحالة:</span>
        </div>
        <div style={statusFilterTabs}>
          {STATUS_FILTER_TABS.map(tab => {
            const active = filterStatus === tab.key;
            return (
              <button
                key={tab.key || 'all'}
                type="button"
                onClick={() => setFilterStatus(tab.key)}
                style={statusFilterButton(active)}
              >
                {tab.label}
              </button>
            );
          })}
        </div>
      </div>

      {/* Collapsible: Message filters */}
      <div style={{ width: '100%', paddingTop: '12px', borderTop: '1px solid #f1f5f9' }}>
        <button type="button" onClick={() => setShowMsgFilters(!showMsgFilters)}
          style={{ width: '100%', display: 'flex', alignItems: 'center', gap: '8px', padding: '8px 12px', borderRadius: '10px', border: 'none', background: showMsgFilters ? 'rgba(14,165,233,0.06)' : 'transparent', cursor: 'pointer', fontSize: '13px', fontWeight: 700, color: '#64748b' }}>
          <Filter size={15} />
          💬 فلتر الرسايل
          {hasMessageFilters && <span style={{ background: '#0ea5e9', color: '#fff', fontSize: '10px', borderRadius: '10px', padding: '2px 8px', fontWeight: 800 }}>مفعل</span>}
          <ChevronDown size={15} style={{ marginRight: 'auto', transform: showMsgFilters ? 'rotate(180deg)' : 'rotate(0deg)', transition: 'transform 0.2s' }} />
        </button>
        {showMsgFilters && (
          <div style={{ display: 'flex', gap: '10px', flexWrap: 'wrap', alignItems: 'center', padding: '12px 12px 4px' }}>
            <input type="number" min="0" placeholder="عدد رسايل من" value={minMessages} onChange={e => setMinMessages(e.target.value)} className="input-field" style={{ margin: 0, width: '120px', borderRadius: '12px', fontSize: '12px' }} />
            <input type="number" min="0" placeholder="إلى" value={maxMessages} onChange={e => setMaxMessages(e.target.value)} className="input-field" style={{ margin: 0, width: '80px', borderRadius: '12px', fontSize: '12px' }} />
            <span style={{ fontSize: '11px', fontWeight: 700, color: '#94a3b8' }}>تاريخ إرسال من:</span>
            <input type="date" value={msgDateFrom} onChange={e => setMsgDateFrom(e.target.value)} className="input-field" style={{ margin: 0, width: '140px', borderRadius: '12px', fontSize: '12px' }} />
            <input type="date" value={msgDateTo} onChange={e => setMsgDateTo(e.target.value)} className="input-field" style={{ margin: 0, width: '140px', borderRadius: '12px', fontSize: '12px' }} />
            {hasMessageFilters && (
              <button onClick={() => { setMinMessages(''); setMaxMessages(''); setMsgDateFrom(''); setMsgDateTo(''); }} style={{ padding: '6px 12px', borderRadius: '8px', border: '1px solid #fecaca', backgroundColor: '#fef2f2', color: '#ef4444', fontSize: '11px', fontWeight: 700, cursor: 'pointer' }}>مسح</button>
            )}
          </div>
        )}
      </div>

      {/* Collapsible: Hold/follow-up filters */}
      <div style={{ width: '100%', borderTop: '1px solid #f1f5f9' }}>
        <button type="button" onClick={() => setShowHoldFilters(!showHoldFilters)}
          style={{ width: '100%', display: 'flex', alignItems: 'center', gap: '8px', padding: '8px 12px', borderRadius: '10px', border: 'none', background: showHoldFilters ? 'rgba(14,165,233,0.06)' : 'transparent', cursor: 'pointer', fontSize: '13px', fontWeight: 700, color: '#64748b' }}>
          <Filter size={15} />
          📅 فلتر الانتظار والمؤجل
          {hasHoldFilters && <span style={{ background: '#0ea5e9', color: '#fff', fontSize: '10px', borderRadius: '10px', padding: '2px 8px', fontWeight: 800 }}>مفعل</span>}
          <ChevronDown size={15} style={{ marginRight: 'auto', transform: showHoldFilters ? 'rotate(180deg)' : 'rotate(0deg)', transition: 'transform 0.2s' }} />
        </button>
        {showHoldFilters && (
          <div style={{ display: 'flex', gap: '10px', flexWrap: 'wrap', alignItems: 'center', padding: '12px 12px 4px' }}>
            <span style={{ fontSize: '11px', fontWeight: 700, color: '#94a3b8' }}>تاريخ تغيير الحالة من:</span>
            <input type="date" value={holdDateFrom} onChange={e => setHoldDateFrom(e.target.value)} className="input-field" style={{ margin: 0, width: '140px', borderRadius: '12px', fontSize: '12px' }} />
            <input type="date" value={holdDateTo} onChange={e => setHoldDateTo(e.target.value)} className="input-field" style={{ margin: 0, width: '140px', borderRadius: '12px', fontSize: '12px' }} />
            <span style={{ fontSize: '11px', fontWeight: 700, color: '#94a3b8' }}>تاريخ المتابعة من:</span>
            <input type="date" value={followupDateFrom} onChange={e => setFollowupDateFrom(e.target.value)} className="input-field" style={{ margin: 0, width: '140px', borderRadius: '12px', fontSize: '12px' }} />
            <input type="date" value={followupDateTo} onChange={e => setFollowupDateTo(e.target.value)} className="input-field" style={{ margin: 0, width: '140px', borderRadius: '12px', fontSize: '12px' }} />
            {hasHoldFilters && (
              <button onClick={() => { setHoldDateFrom(''); setHoldDateTo(''); setFollowupDateFrom(''); setFollowupDateTo(''); }} style={{ padding: '6px 12px', borderRadius: '8px', border: '1px solid #fecaca', backgroundColor: '#fef2f2', color: '#ef4444', fontSize: '11px', fontWeight: 700, cursor: 'pointer' }}>مسح</button>
            )}
          </div>
        )}
      </div>
    </div>
  );
};

export default OrdersToolbar;
