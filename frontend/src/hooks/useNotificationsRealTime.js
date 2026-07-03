/**
 * useNotificationsRealTime.js
 *
 * Replaces the 30-second polling in NotificationsCenter.jsx with
 * a WebSocket subscription on the user's private channel.
 *
 * Usage:
 *   const { unreadCount, latestNotif } = useNotificationsRealTime(userId, onNewNotif);
 *
 * - onNewNotif(payload) — called every time a new notification arrives
 * - latestNotif         — the raw payload of the most recent push (for toasts etc.)
 */
import { useState, useEffect, useRef } from 'react';
import { getEcho } from '../config/echoClient';
import api from '../config/api';

export function useNotificationsRealTime(userId, onNewNotif) {
  const [unreadCount, setUnreadCount]     = useState(0);
  const [latestNotif, setLatestNotif]     = useState(null);
  const channelRef                         = useRef(null);
  const onNewNotifRef                      = useRef(onNewNotif);

  // Keep callback ref fresh to avoid stale closures
  useEffect(() => { onNewNotifRef.current = onNewNotif; }, [onNewNotif]);

  // ── Initial unread count fetch ───────────────────────────────────────────
  useEffect(() => {
    if (!userId) return;
    api.get('/notifications/unread-count')
      .then(res => setUnreadCount(res.data?.unread_count ?? res.data?.count ?? 0))
      .catch(() => {});
  }, [userId]);

  // ── WebSocket subscription ───────────────────────────────────────────────
  useEffect(() => {
    if (!userId) return;

    const echo = getEcho();
    if (!echo) return;

    channelRef.current = echo
      .private(`notifications.${userId}`)
      .listen('.notification.new', (payload) => {
        setUnreadCount(prev => prev + 1);
        setLatestNotif(payload);
        onNewNotifRef.current?.(payload);
      });

    return () => {
      if (channelRef.current) {
        echo.leave(`notifications.${userId}`);
        channelRef.current = null;
      }
    };
  }, [userId]);

  const resetCount = (count = 0) => setUnreadCount(count);

  return { unreadCount, latestNotif, setUnreadCount: resetCount };
}
