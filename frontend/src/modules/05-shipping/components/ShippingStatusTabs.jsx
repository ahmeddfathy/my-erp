import React from 'react';

const ShippingStatusTabs = ({
  filterPendingWaybill,
  setFilterPendingWaybill,
  filterStatus,
  setFilterStatus,
  filterShipmentType,
}) => {
  const tabs = [
    { key: '', label: 'الكل' },
    { key: 'created', label: 'جديد' },
    { key: 'pending_awb', label: 'بانتظار البوليصة' },
    { key: 'in_transit', label: 'قيد التنفيذ' },
    { key: 'out_for_delivery', label: 'خارج للتوصيل' },
    {
      key: 'delivered',
      label: filterShipmentType === 'exchange'
        ? 'استبدال ناجح'
        : filterShipmentType === 'return'
          ? 'استرجاع ناجح'
          : 'تم بنجاح',
    },
    {
      key: 'returned',
      label: filterShipmentType === 'exchange'
        ? 'استبدال مرتجع'
        : filterShipmentType === 'return'
          ? 'استرجاع عائد'
          : 'مرتجع عادي',
    },
    { key: 'exception', label: 'استثناء / NDR' },

  ];

  return (
    <div style={{ display: 'flex', gap: '4px', flexWrap: 'wrap', marginBottom: '16px', borderBottom: '2px solid #f1f5f9', paddingBottom: '8px' }}>
      {tabs.map(t => {
        const isActive = (filterPendingWaybill && t.key === 'pending_awb') || (!filterPendingWaybill && filterStatus === t.key);
        return (
          <button
            key={t.key}
            onClick={() => {
              if (t.key === 'pending_awb') {
                setFilterPendingWaybill(true);
                setFilterStatus('');
              } else {
                setFilterPendingWaybill(false);
                setFilterStatus(t.key);
              }
            }}
            style={{
              padding: '6px 14px',
              borderRadius: '6px',
              border: 'none',
              fontSize: '13px',
              fontWeight: isActive ? 700 : 500,
              cursor: 'pointer',
              backgroundColor: isActive ? '#4338ca' : 'transparent',
              color: isActive ? '#fff' : '#64748b',
              transition: 'all 0.15s',
            }}
          >
            {t.label}
          </button>
        );
      })}
    </div>
  );
};

export default ShippingStatusTabs;
