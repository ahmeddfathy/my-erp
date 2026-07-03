/**
 * useReturnsRealTime.js
 *
 * Listens on the public 'returns' channel for:
 *   - return.changed → fires for return/exchange create/approve/reject/complete
 *
 * Usage:
 *   useReturnsRealTime({ onReturnChanged });
 *
 * payload: { entityId, kind: 'return'|'exchange', action, orderId, orderNumber, newStatus }
 */
import { useEffect, useRef } from 'react';
import { getEcho } from '../config/echoClient';

export function useReturnsRealTime({ onReturnChanged } = {}) {
  const channelRef         = useRef(null);
  const onReturnChangedRef = useRef(onReturnChanged);

  useEffect(() => { onReturnChangedRef.current = onReturnChanged; }, [onReturnChanged]);

  useEffect(() => {
    const echo = getEcho();
    if (!echo) return;

    channelRef.current = echo
      .channel('returns')
      .listen('.return.changed', (payload) => {
        onReturnChangedRef.current?.(payload);
      });

    return () => {
      if (channelRef.current) {
        echo.leave('returns');
        channelRef.current = null;
      }
    };
  }, []);
}
