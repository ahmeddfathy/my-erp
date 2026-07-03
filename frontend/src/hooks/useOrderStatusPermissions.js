import { useAuth } from '../modules/01-foundation/app-shell-auth/AuthContext';

export const CONFIRMATION_STATUSES = [
  'new', 'confirmed', 'duplicate', 'cancelled_before_shipping',
  'postponed_by_customer', 'on_hold', 'reserved_confirmed',
];

export const MODERATION_STATUSES = [
  'refund', 'refunded', 'exchange', 'exchanged', 'returned',
  'not_delivered_return', 'return_approved', 'return_completed',
  'exchange_approved', 'exchange_completed',
];

export function useOrderStatusPermissions(order) {
  const { hasAnyPermission } = useAuth();

  const canConfirmationFlow = hasAnyPermission('orders.confirm');
  const isModerationOnly = hasAnyPermission('orders.create') && !canConfirmationFlow;
  const canAssign = hasAnyPermission('orders.assign');
  const canConfirm = canConfirmationFlow;
  const canChangeStatus = !!order && canConfirmationFlow;

  function getAllowedStatuses(currentStatus, statusTransitions = {}) {
    if (canConfirmationFlow) {
      const fromApi = statusTransitions[currentStatus];
      if (fromApi?.length > 0) return fromApi;
      const ALL_STATUS_KEYS = [
        'confirmed', 'reserved_confirmed', 'new', 'on_hold',
        'postponed_by_customer', 'duplicate', 'cancelled_before_shipping'
      ];
      return ALL_STATUS_KEYS.filter(s => s !== currentStatus);
    }
    if (isModerationOnly) return [];
    return [];
  }

  return { isModerationOnly, canAssign, canConfirm, canChangeStatus, getAllowedStatuses };
}
