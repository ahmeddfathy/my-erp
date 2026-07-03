/**
 * useOrdersRealTime.js
 *
 * Listens on the public 'orders' channel for:
 *   - order.created        → increment new orders count + toast
 *   - order.status_changed → trigger a refresh of the orders list
 *
 * Usage:
 *   const { newOrdersCount, clearNewOrders } = useOrdersRealTime({ onNewOrder, onStatusChange, onOrderReady });
 *   Note: onStatusChange and onStatusChanged are both supported.
 *
 * Uses useRef pattern to avoid stale closures — callbacks are always called
 * with the latest version from the parent component.
 */
import { useState, useEffect, useRef, useCallback } from 'react';
import { getEcho } from '../config/echoClient';

export function useOrdersRealTime({ onNewOrder, onStatusChange, onStatusChanged, onOrderReady } = {}) {
  const [newOrdersCount, setNewOrdersCount] = useState(0);
  const channelRef                           = useRef(null);

  // Keep latest callbacks in refs to avoid stale closures
  const onNewOrderRef       = useRef(onNewOrder);
  const onStatusChangeRef   = useRef(onStatusChange);
  const onStatusChangedRef  = useRef(onStatusChanged);
  const onOrderReadyRef     = useRef(onOrderReady);

  useEffect(() => { onNewOrderRef.current      = onNewOrder; },      [onNewOrder]);
  useEffect(() => { onStatusChangeRef.current  = onStatusChange; },  [onStatusChange]);
  useEffect(() => { onStatusChangedRef.current = onStatusChanged; }, [onStatusChanged]);
  useEffect(() => { onOrderReadyRef.current    = onOrderReady; },    [onOrderReady]);

  const clearNewOrders = useCallback(() => setNewOrdersCount(0), []);

  useEffect(() => {
    const echo = getEcho();
    if (!echo) return;

    channelRef.current = echo
      .channel('orders')
      .listen('.order.created', (payload) => {
        setNewOrdersCount(prev => prev + 1);
        onNewOrderRef.current?.(payload);
      })
      .listen('.order.status_changed', (payload) => {
        onStatusChangeRef.current?.(payload);
        onStatusChangedRef.current?.(payload);
        if (payload.newStatus === 'ready_for_shipping') {
          onOrderReadyRef.current?.(payload);
        }
      });

    return () => {
      if (channelRef.current) {
        echo.leave('orders');
        channelRef.current = null;
      }
    };
  }, []);

  return { newOrdersCount, clearNewOrders };
}
