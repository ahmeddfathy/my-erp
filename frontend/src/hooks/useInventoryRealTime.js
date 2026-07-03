/**
 * useInventoryRealTime.js
 *
 * Listens on the public 'inventory' channel for:
 *   - stock.updated → fires whenever stock changes (reservation/release/restore/adjustment)
 *
 * Usage:
 *   const { lastChange } = useInventoryRealTime({ onStockChanged });
 */
import { useState, useEffect, useRef } from 'react';
import { getEcho } from '../config/echoClient';

export function useInventoryRealTime({ onStockChanged } = {}) {
  const [lastChange, setLastChange] = useState(null);
  const channelRef                   = useRef(null);
  const onStockChangedRef            = useRef(onStockChanged);

  useEffect(() => { onStockChangedRef.current = onStockChanged; }, [onStockChanged]);

  useEffect(() => {
    const echo = getEcho();
    if (!echo) return;

    channelRef.current = echo
      .channel('inventory')
      .listen('.stock.updated', (payload) => {
        setLastChange(payload);
        onStockChangedRef.current?.(payload);
      });

    return () => {
      if (channelRef.current) {
        echo.leave('inventory');
        channelRef.current = null;
      }
    };
  }, []);

  return { lastChange };
}
