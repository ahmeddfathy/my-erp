import React from 'react';
import { GOVERNORATES } from '../shippingConstants';

const ShippingToolbar = ({
  shipmentsCount,
  searchTerm,
  setSearchTerm,
  filterShipmentType,
  setFilterShipmentType,
  filterGov,
  setFilterGov,
  filterCompany,
  setFilterCompany,
  companies = [],
  filterDateFrom,
  setFilterDateFrom,
  filterDateTo,
  setFilterDateTo,
}) => {
  return (
    <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '20px', flexWrap: 'wrap', gap: '12px' }}>
      <h3 style={{ margin: 0, fontSize: '1.5rem', fontWeight: 800, color: '#1e293b' }}>
        جميع الشحنات <span style={{ fontSize: '13px', color: 'var(--text-muted)', fontWeight: 500 }}>({shipmentsCount})</span>
      </h3>
      <div style={{ display: 'flex', gap: '8px', flexWrap: 'wrap' }}>
        <input
          type="text"
          className="input-field"
          style={{ margin: 0, width: '220px', fontSize: '12px' }}
          placeholder="بحث برقم الأوردر، البوليصة، الاسم، الهاتف..."
          value={searchTerm}
          onChange={e => setSearchTerm(e.target.value)}
        />
        <select
          className="input-field"
          style={{ margin: 0, width: '130px' }}
          value={filterShipmentType}
          onChange={e => setFilterShipmentType(e.target.value)}
        >
          <option value="">نوع الشحنة (الكل)</option>
          <option value="standard">شحنات بيع</option>
          <option value="exchange">شحنات استبدال</option>
          <option value="return">شحنات استرجاع</option>
        </select>
        <select className="input-field" style={{ margin: 0, width: '120px' }} value={filterGov} onChange={e => setFilterGov(e.target.value)}>
          <option value="">كل المحافظات</option>
          {GOVERNORATES.map(g => <option key={g} value={g}>{g}</option>)}
        </select>
        <select className="input-field" style={{ margin: 0, width: '130px' }} value={filterCompany} onChange={e => setFilterCompany(e.target.value)}>
          <option value="">كل الشركات</option>
          {companies.map(c => <option key={c.id} value={String(c.id)}>{c.name}</option>)}
        </select>
        <input 
          type="date" 
          className="input-field" 
          style={{ margin: 0, width: '130px', fontSize: '12px' }} 
          placeholder="من تاريخ"
          value={filterDateFrom}
          onChange={e => setFilterDateFrom(e.target.value)}
          title="تاريخ البدء"
        />
        <input 
          type="date" 
          className="input-field" 
          style={{ margin: 0, width: '130px', fontSize: '12px' }} 
          placeholder="إلى تاريخ"
          value={filterDateTo}
          onChange={e => setFilterDateTo(e.target.value)}
          title="تاريخ الانتهاء"
        />
      </div>
    </div>
  );
};

export default ShippingToolbar;
