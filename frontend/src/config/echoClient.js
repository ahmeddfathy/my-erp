/**
 * echoClient.js — Standalone Laravel Echo singleton
 *
 * ✅ Per the guide: imports Echo directly, does NOT rely on window.Echo
 * ✅ Single instance reused across the entire SPA
 * ✅ Gracefully returns null if VITE_REVERB_APP_KEY is not configured
 */
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

let echoInstance = null;

export function getEcho() {
  // Return existing instance if already created
  if (echoInstance) return echoInstance;

  const key = import.meta.env.VITE_REVERB_APP_KEY;

  // Guard: if Reverb is not configured yet, return null silently
  if (!key) {
    console.warn('[Echo] VITE_REVERB_APP_KEY not set — real-time disabled.');
    return null;
  }

  window.Pusher = Pusher;

  // Silence Pusher connection logs when Reverb is offline
  Pusher.logToConsole = false;

  const apiBase = import.meta.env.VITE_API_URL ?? 'http://localhost:8000/api';

  echoInstance = new Echo({
    broadcaster:       'reverb',
    key,
    wsHost:            import.meta.env.VITE_REVERB_HOST    ?? '127.0.0.1',
    wsPort:            import.meta.env.VITE_REVERB_PORT    ?? 8080,
    wssPort:           import.meta.env.VITE_REVERB_PORT    ?? 8080,
    forceTLS:          (import.meta.env.VITE_REVERB_SCHEME ?? 'http') === 'https',
    enabledTransports: ['ws', 'wss'],
    // Prevent infinite reconnect loops when Reverb is offline
    disableStats:      true,
    activityTimeout:   10000,
    pongTimeout:       5000,
    // 🔑 Dynamic authorizer: reads the token fresh on every private-channel auth request
    authorizer: (channel) => ({
      authorize: (socketId, callback) => {
        const token = localStorage.getItem('access_token') ?? '';
        fetch(`${apiBase}/broadcasting/auth`, {
          method:  'POST',
          headers: {
            'Content-Type':  'application/json',
            'Accept':        'application/json',
            'Authorization': `Bearer ${token}`,
          },
          body: JSON.stringify({
            socket_id:    socketId,
            channel_name: channel.name,
          }),
        })
          .then(r => r.json())
          .then(data => callback(false, data))
          .catch(err => callback(true, err));
      },
    }),
  });

  // Suppress console errors when Reverb is offline — app works without real-time
  echoInstance.connector?.pusher?.connection?.bind('failed', () => {
    console.warn('[Echo] Reverb unavailable — real-time disabled, app continues normally.');
    disconnectEcho();
  });

  echoInstance.connector?.pusher?.connection?.bind('error', (err) => {
    if (err?.error?.data?.code === 4004) {
      console.warn('[Echo] Reverb: invalid app key.');
      disconnectEcho();
    }
  });

  return echoInstance;
}

/** Disconnect and reset (call on logout) */
export function disconnectEcho() {
  if (echoInstance) {
    echoInstance.disconnect();
    echoInstance = null;
  }
}
