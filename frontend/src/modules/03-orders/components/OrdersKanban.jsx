import React from 'react';
import { kanbanSkeletonGrid, ordersPanel } from '../ordersConstants';
import KanbanColumn from './KanbanColumn';

const OrdersKanban = ({
  loading,
  displayedOrders,
  navigate,
  filterStatus,
  search,
  openMsgModal,
}) => {
  if (loading) {
    return (
      <div style={kanbanSkeletonGrid}>
        {[...Array(8)].map((_, i) => <div key={i} className="skeleton" style={{ height: '350px', borderRadius: '14px' }} />)}
      </div>
    );
  }

  const allStages = [
    { id: 'intake',     name: 'الاستلام (Intake)', statuses: ['new', 'duplicate'], color: '#0ea5e9', perm: 'orders.intake' },
    { id: 'hold',       name: 'الانتظار والتأجيل', statuses: ['on_hold', 'postponed_by_customer'], color: '#f59e0b', perm: 'orders.intake' },
    { id: 'confirm',    name: 'تأكيد المخزون', statuses: ['confirmed', 'reserved_confirmed'], color: '#10b981', perm: 'orders.processing' },
    { id: 'prep',       name: 'تجهيز بالمخزن', statuses: ['preparing'], color: '#d97706', perm: 'orders.processing' },
    { id: 'ready',      name: 'جاهز للشحن', statuses: ['ready_for_shipping', 'shipment_created'], color: '#06b6d4', perm: 'orders.shipping' },
    { id: 'handoff',    name: 'تم التسليم لشركة الشحن', statuses: ['shipped'], color: '#0277BD', perm: 'orders.shipping' },
    { id: 'complete',   name: 'التسليم والتحصيل', statuses: ['delivered'], color: '#059669', perm: 'orders.completion' },
    { id: 'returns',    name: 'مرتجع وإلغاء', statuses: ['returned', 'not_delivered_return', 'return_approved', 'return_completed', 'exchange_approved', 'exchange_completed', 'cancelled_before_shipping'], color: '#f43f5e', perm: 'orders.returns' },
  ];

  return (
    <div style={ordersPanel}>
      <div style={{ display: 'flex', flexDirection: 'column', gap: '32px' }}>
        {allStages.map(stage => (
          <KanbanColumn
            key={stage.id}
            stage={stage}
            orders={displayedOrders}
            navigate={navigate}
            filterStatus={filterStatus}
            search={search}
            openMsgModal={openMsgModal}
          />
        ))}
      </div>
    </div>
  );
};

export default OrdersKanban;
