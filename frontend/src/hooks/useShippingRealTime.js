/**
 * useShippingRealTime.js
 *
 * Listens on the public 'shipping' channel for:
 *   - order.ready_for_shipping  → triggers refresh of ShippingManager
 *   - shipment.status_changed   → fires when Bosta webhook updates shipment status
 *
 * Usage:
 *   const { newReadyCount, clearReady } = useShippingRealTime({ onOrderReady, onShipmentChanged });
 */
import { useState, useEffect, useRef, useCallback } from 'react';
import { getEcho } from '../config/echoClient';

export function useShippingRealTime({ onOrderReady, onShipmentChanged } = {}) {
  const [newReadyCount, setNewReadyCount] = useState(0);
  const channelRef                         = useRef(null);

  const onOrderReadyRef       = useRef(onOrderReady);
  const onShipmentChangedRef  = useRef(onShipmentChanged);

  useEffect(() => { onOrderReadyRef.current      = onOrderReady; },      [onOrderReady]);
  useEffect(() => { onShipmentChangedRef.current = onShipmentChanged; }, [onShipmentChanged]);

  const clearReady = useCallback(() => setNewReadyCount(0), []);

  useEffect(() => {
    const echo = getEcho();
    if (!echo) return;

    channelRef.current = echo
      .channel('shipping')
      .listen('.order.ready_for_shipping', (payload) => {
        setNewReadyCount(prev => prev + 1);
        onOrderReadyRef.current?.(payload);
      })
      .listen('.shipment.status_changed', (payload) => {
        onShipmentChangedRef.current?.(payload);
      });

    return () => {
      if (channelRef.current) {
        echo.leave('shipping');
        channelRef.current = null;
      }
    };
  }, []);

  return { newReadyCount, clearReady };
}
