/**
 * useAccountingRealTime.js
 *
 * Listens on the public 'accounting' channel for:
 *   - payment.received → fires when a collection/payment is recorded
 *   - expense.changed  → fires when an expense is created/updated/deleted
 *
 * Usage:
 *   useAccountingRealTime({ onPaymentReceived, onExpenseChanged });
 */
import { useEffect, useRef } from 'react';
import { getEcho } from '../config/echoClient';

export function useAccountingRealTime({ onPaymentReceived, onExpenseChanged } = {}) {
  const channelRef = useRef(null);

  const onPaymentReceivedRef = useRef(onPaymentReceived);
  const onExpenseChangedRef  = useRef(onExpenseChanged);

  useEffect(() => { onPaymentReceivedRef.current = onPaymentReceived; }, [onPaymentReceived]);
  useEffect(() => { onExpenseChangedRef.current  = onExpenseChanged; },  [onExpenseChanged]);

  useEffect(() => {
    const echo = getEcho();
    if (!echo) return;

    channelRef.current = echo
      .channel('accounting')
      .listen('.payment.received', (payload) => {
        onPaymentReceivedRef.current?.(payload);
      })
      .listen('.expense.changed', (payload) => {
        onExpenseChangedRef.current?.(payload);
      });

    return () => {
      if (channelRef.current) {
        echo.leave('accounting');
        channelRef.current = null;
      }
    };
  }, []);
}
