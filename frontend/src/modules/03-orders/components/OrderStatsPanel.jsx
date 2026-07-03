import React from 'react';
import {
  ShoppingCart,
  Clock,
  RefreshCcw,
  AlertTriangle,
  Truck,
  CheckCircle,
  Package,
  RotateCcw,
  XCircle,
} from 'lucide-react';
import {
  statsSectionGrid,
  statsCategoryCard,
  statsCategoryIcon,
} from '../ordersConstants';

const OrderStatsPanel = ({ orders = [] }) => {
  const total = orders.length;
  const newCount = orders.filter(o => o.current_status === 'new').length;
  const confirmedCount = orders.filter(o => o.current_status === 'confirmed').length;
  const preparingCount = orders.filter(o => ['preparing', 'ready_for_shipping'].includes(o.current_status)).length;
  const shippedCount = orders.filter(o => ['shipped', 'out_for_delivery'].includes(o.current_status)).length;
  const deliveredCount = orders.filter(o => o.current_status === 'delivered').length;
  const returnedCount = orders.filter(o => [
    'returned', 'not_delivered_return', 'return_approved', 'return_completed',
    'exchange', 'refund', 'exchanged', 'refunded', 'exchange_approved', 'exchange_completed',
  ].includes(o.current_status)).length;
  const cancelledCount = orders.filter(o => o.current_status === 'cancelled_before_shipping').length;
  const postponedCount = orders.filter(o => o.current_status === 'postponed_by_customer').length;
  const onHoldCount = orders.filter(o => o.current_status === 'on_hold').length;
  const duplicateCount = orders.filter(o => o.current_status === 'duplicate').length;
  const reservedCount = orders.filter(o => o.current_status === 'reserved_confirmed').length;
  const shipmentCreatedCount = orders.filter(o => o.current_status === 'shipment_created').length;
  const collectedCount = orders.filter(o => o.collection_status === 'collected').length;

  const sections = [
    {
      id: 'intake',
      title: 'الاستلام (Intake)',
      color: '#0ea5e9',
      icon: <ShoppingCart size={19} />,
      total,
      items: [
        { label: 'الكل',   value: total,           color: '#0ea5e9', icon: <ShoppingCart size={16} /> },
        { label: 'جديد',   value: newCount,        color: '#6366f1', icon: <Clock size={16} /> },
        { label: 'مكرر',   value: duplicateCount,  color: '#94a3b8', icon: <RefreshCcw size={16} /> },
        { label: 'انتظار', value: onHoldCount,     color: '#71717a', icon: <AlertTriangle size={16} /> },
        { label: 'مؤجل',   value: postponedCount,  color: '#f59e0b', icon: <Clock size={16} /> },
      ],
    },
    {
      id: 'ops',
      title: 'التنفيذ والشحن (Operations)',
      color: '#10b981',
      icon: <Truck size={19} />,
      total: confirmedCount + reservedCount + preparingCount + shippedCount + shipmentCreatedCount,
      items: [
        { label: 'مؤكد',   value: confirmedCount,       color: '#10b981', icon: <CheckCircle size={16} /> },
        { label: 'محجوز',  value: reservedCount,        color: '#8b5cf6', icon: <Package size={16} /> },
        { label: 'تجهيز',  value: preparingCount,       color: '#d97706', icon: <Package size={16} /> },
        { label: 'شحن',    value: shippedCount,         color: '#06b6d4', icon: <Truck size={16} /> },
        { label: 'إنشاء',  value: shipmentCreatedCount, color: '#0891b2', icon: <Truck size={16} /> },
      ],
    },
    {
      id: 'success',
      title: 'التحصيل والنجاح',
      color: '#059669',
      icon: <CheckCircle size={19} />,
      total: deliveredCount + collectedCount,
      items: [
        { label: 'تم التسليم',  value: deliveredCount, color: '#10b981', icon: <CheckCircle size={16} /> },
        { label: 'تم التحصيل',  value: collectedCount, color: '#059669', icon: <ShoppingCart size={16} /> },
      ],
    },
    {
      id: 'returns',
      title: 'المرتجع والإلغاء',
      color: '#f43f5e',
      icon: <RotateCcw size={19} />,
      total: returnedCount + cancelledCount,
      items: [
        { label: 'مرتجع', value: returnedCount,  color: '#f43f5e', icon: <RotateCcw size={16} /> },
        { label: 'ملغي',  value: cancelledCount, color: '#94a3b8', icon: <XCircle size={16} /> },
      ],
    },
  ];

  return (
    <div style={statsSectionGrid}>
      {sections.map(section => {
        const visibleItems = section.items;
        return (
          <div key={section.id} style={statsCategoryCard(section.color)}>
            <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
              <div style={{ display: 'flex', alignItems: 'center', gap: '10px', minWidth: 0, flex: 1 }}>
                <span style={statsCategoryIcon(section.color)}>{section.icon}</span>
                <div style={{ minWidth: 0 }}>
                  <div style={{ fontSize: '14px', fontWeight: 900, color: '#0f172a', lineHeight: 1.25 }}>{section.title}</div>
                </div>
              </div>
              <div style={{ fontSize: '26px', fontWeight: 950, color: section.color, fontFamily: 'var(--font-mono)', lineHeight: 1 }}>
                {section.total}
              </div>
            </div>
            
            {visibleItems.length > 0 && (
              <div style={{ display: 'flex', flexWrap: 'wrap', gap: '6px', marginTop: '12px', paddingTop: '10px', borderTop: '1px solid #f1f5f9' }}>
                {visibleItems.map(it => (
                  <div
                    key={it.label}
                    style={{
                      display: 'inline-flex',
                      alignItems: 'center',
                      gap: '6px',
                      padding: '4px 10px',
                      borderRadius: '20px',
                      backgroundColor: `${it.color}0a`,
                      border: `1px solid ${it.color}1c`,
                      fontSize: '11px',
                      fontWeight: 800,
                      color: '#475569',
                    }}
                  >
                    <span style={{ color: it.color, display: 'flex' }}>
                      {React.cloneElement(it.icon, { size: 12 })}
                    </span>
                    <span>{it.label}</span>
                    <strong style={{ color: it.color, fontWeight: 900 }}>{it.value}</strong>
                  </div>
                ))}
              </div>
            )}
          </div>
        );
      })}
    </div>
  );
};

export default OrderStatsPanel;
