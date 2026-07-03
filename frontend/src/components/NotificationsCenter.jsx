import React, { useState, useEffect, useCallback } from 'react';
import { Bell, Check, CheckCheck, Trash2, X, Package, AlertTriangle, Clock, Truck, DollarSign, Users } from 'lucide-react';
import api from '../config/api';
import { getEcho } from '../config/echoClient';

const ICON_MAP = {
  order_new: <Package size={16} />,
  order_assigned: <Users size={16} />,
  order_confirmed: <Check size={16} />,
  follow_up: <Clock size={16} />,
  order_returned: <AlertTriangle size={16} />,
  stock_low: <AlertTriangle size={16} />,
  shipping_ready: <Truck size={16} />,
  shipping_diff: <DollarSign size={16} />,
  late_preparation: <Clock size={16} />,
  collection_pending: <DollarSign size={16} />,
  repeat_return: <AlertTriangle size={16} />,
  reserved_available: <Package size={16} />,
};

const COLOR_MAP = {
  order_new: '#0ea5e9',
  order_assigned: '#6366f1',
  order_confirmed: '#10b981',
  follow_up: '#f59e0b',
  order_returned: '#f43f5e',
  stock_low: '#f43f5e',
  shipping_ready: '#10b981',
  shipping_diff: '#f59e0b',
  late_preparation: '#f43f5e',
  collection_pending: '#f59e0b',
  repeat_return: '#f43f5e',
  reserved_available: '#8b5cf6',
};

const NotificationsCenter = ({ isOpen, onClose, onCountUpdate }) => {
  const [notifications, setNotifications] = useState([]);
  const [loading, setLoading] = useState(true);
  const [filterType, setFilterType] = useState('all');
  const [types, setTypes] = useState([]);

  const fetchNotifications = useCallback(async () => {
    setLoading(true);
    try {
      const params = filterType !== 'all' ? `?type=${filterType}` : '';
      const [nRes, tRes] = await Promise.allSettled([
        api.get(`/notifications${params}`),
        api.get('/notifications/types'),
      ]);
      if (nRes.status === 'fulfilled') setNotifications(nRes.value.data?.data ?? nRes.value.data ?? []);
      if (tRes.status === 'fulfilled') setTypes(tRes.value.data?.data ?? tRes.value.data ?? []);
    } finally { setLoading(false); }
  }, [filterType]);

  useEffect(() => {
    if (isOpen) fetchNotifications();
  }, [isOpen, fetchNotifications]);

  // 🔴 Real-Time: listen for push notifications and prepend to list
  useEffect(() => {
    // We get the userId from the notifications list (first item) or skip if panel not opened yet
    const echo = getEcho();
    if (!echo || !isOpen) return;

    // We don't know the userId here — AppShell owns the channel.
    // We just re-fetch the unread count from cache when panel opens.
    // The actual WebSocket badge increment happens in useNotificationsRealTime (AppShell).
    // When the panel is open and a new notification arrives, we re-fetch the list.
    let channelUserId = null;
    try {
      // Extract userId from the first notification's user_id, or from localStorage
      const token = localStorage.getItem('access_token');
      if (token) {
        const payload = JSON.parse(atob(token.split('.')[1]));
        channelUserId = payload?.sub ?? payload?.id ?? null;
      }
    } catch { /* silent */ }

    if (!channelUserId) return;

    const channel = echo.private(`notifications.${channelUserId}`);
    channel.listen('.notification.new', (payload) => {
      // If panel is open, prepend the new notification to the list
      if (payload.notificationId && payload.notificationId > 0) {
        const newNotif = {
          id:         payload.notificationId,
          type:       payload.type,
          title:      payload.title,
          body:       payload.body,
          data:       { message: payload.body, type: payload.type, ...payload.data },
          is_read:    false,
          read_at:    null,
          created_at: payload.createdAt,
        };
        setNotifications(prev => [newNotif, ...prev]);
      } else {
        // Bulk notification (notificationId === 0) — re-fetch list
        fetchNotifications();
      }
      // Update count
      onCountUpdate?.(prev => (typeof prev === 'number' ? prev + 1 : 1));
    });

    return () => {
      // Don't leave the channel here — AppShell owns it
      // Just stop this local listener
      channel.stopListening('.notification.new');
    };
  }, [isOpen]); // eslint-disable-line react-hooks/exhaustive-deps


  const markAsRead = async (id) => {
    try {
      await api.post(`/notifications/${id}/read`);
      setNotifications(prev => prev.map(n => n.id === id ? { ...n, read_at: new Date().toISOString() } : n));
      // Refresh unread count
      try {
        const res = await api.get('/notifications/unread-count');
        onCountUpdate?.(res.data?.count ?? res.data?.unread_count ?? 0);
      } catch { /* silent */ }
    } catch { /* silent */ }
  };

  const markAllAsRead = async () => {
    try {
      await api.post('/notifications/read-all');
      setNotifications(prev => prev.map(n => ({ ...n, read_at: n.read_at || new Date().toISOString() })));
      onCountUpdate?.(0);
    } catch { /* silent */ }
  };

  const deleteNotification = async (id) => {
    try {
      await api.delete(`/notifications/${id}`);
      setNotifications(prev => prev.filter(n => n.id !== id));
    } catch { /* silent */ }
  };

  const unreadCount = notifications.filter(n => !n.read_at).length;

  if (!isOpen) return null;

  return (
    <>
      {/* Backdrop */}
      <div onClick={onClose} style={{
        position: 'fixed', inset: 0,
        backgroundColor: 'rgba(15, 23, 42, 0.4)', backdropFilter: 'blur(8px)',
        zIndex: 2000, transition: 'all 0.4s cubic-bezier(0.4, 0, 0.2, 1)'
      }} />

      {/* Panel */}
      <div style={{
        position: 'fixed', top: '16px', right: '16px', bottom: '16px',
        width: '440px', backgroundColor: 'rgba(255, 255, 255, 0.85)',
        backdropFilter: 'blur(20px)', border: '1px solid rgba(255, 255, 255, 0.5)',
        borderRadius: '32px', zIndex: 2001, display: 'flex', flexDirection: 'column',
        boxShadow: '-10px 0 40px rgba(0,0,0,0.1)',
        animation: 'slideInNotif 0.5s cubic-bezier(0.22, 1, 0.36, 1)',
        overflow: 'hidden'
      }}>
        <style>{`
          @keyframes slideInNotif { from { transform: translateX(120%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }
          .notif-item:hover { transform: scale(1.02); background: rgba(255,255,255,0.6) !important; }
        `}</style>

        {/* Header */}
        <div style={{ padding: '32px', borderBottom: '1px solid rgba(0,0,0,0.05)', display: 'flex', justifyContent: 'space-between', alignItems: 'center', flexShrink: 0 }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
            <div style={{ width: '42px', height: '42px', borderRadius: '14px', background: 'rgba(14, 165, 233, 0.1)', color: '#0ea5e9', display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
              <Bell size={22} />
            </div>
            <div>
              <h3 style={{ margin: 0, fontSize: '18px', fontWeight: 900, color: '#1e293b' }}>الإشعارات</h3>
              <div style={{ fontSize: '12px', color: '#64748b', fontWeight: 600 }}>لديك {unreadCount} إشعار جديد</div>
            </div>
          </div>
          <div style={{ display: 'flex', gap: '12px', alignItems: 'center' }}>
            {unreadCount > 0 && (
              <button onClick={markAllAsRead} className="btn-ghost" style={{ fontSize: '12px', fontWeight: 800, color: '#0ea5e9', display: 'flex', alignItems: 'center', gap: '6px', padding: '8px 12px', borderRadius: '12px' }}>
                <CheckCheck size={16} /> قراءة الكل
              </button>
            )}
            <button onClick={onClose} style={{ width: '36px', height: '36px', borderRadius: '12px', border: '1px solid rgba(0,0,0,0.05)', background: 'white', cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center', color: '#64748b' }}>
              <X size={20} />
            </button>
          </div>
        </div>

        {/* Filter */}
        <div style={{ padding: '16px 32px', borderBottom: '1px solid rgba(0,0,0,0.05)', display: 'flex', gap: '8px', flexWrap: 'wrap', background: 'rgba(255,255,255,0.3)' }}>
          <button
            onClick={() => setFilterType('all')}
            style={{
              padding: '6px 16px', borderRadius: '12px', border: '1px solid transparent', cursor: 'pointer', fontSize: '12px', fontWeight: 800,
              backgroundColor: filterType === 'all' ? '#0ea5e9' : 'white',
              color: filterType === 'all' ? '#fff' : '#64748b',
              boxShadow: filterType === 'all' ? '0 4px 12px rgba(14, 165, 233, 0.3)' : '0 2px 6px rgba(0,0,0,0.03)',
              transition: 'all 0.3s ease'
            }}
          >الكل</button>
          {(Array.isArray(types) ? types : []).slice(0, 5).map(t => (
            <button
              key={t}
              onClick={() => setFilterType(t)}
              style={{
                padding: '6px 16px', borderRadius: '12px', border: '1px solid transparent', cursor: 'pointer', fontSize: '12px', fontWeight: 800,
                backgroundColor: filterType === t ? '#0ea5e9' : 'white',
                color: filterType === t ? '#fff' : '#64748b',
                boxShadow: filterType === t ? '0 4px 12px rgba(14, 165, 233, 0.3)' : '0 2px 6px rgba(0,0,0,0.03)',
                transition: 'all 0.3s ease'
              }}
            >{t.replace(/_/g, ' ')}</button>
          ))}
        </div>

        {/* Notifications List */}
        <div style={{ flex: 1, overflowY: 'auto', padding: '16px' }} className="hide-scrollbar">
          {loading ? (
            [...Array(5)].map((_, i) => <div key={i} className="skeleton" style={{ height: '80px', margin: '0 0 12px', borderRadius: '20px' }} />)
          ) : notifications.length === 0 ? (
            <div style={{ textAlign: 'center', padding: '100px 32px', color: '#94a3b8' }}>
              <div style={{ width: '80px', height: '80px', borderRadius: '50%', background: 'rgba(0,0,0,0.03)', display: 'flex', alignItems: 'center', justifyContent: 'center', margin: '0 auto 20px' }}>
                <Bell size={40} style={{ opacity: 0.2 }} />
              </div>
              <p style={{ fontWeight: 700, fontSize: '16px', margin: 0 }}>لا توجد إشعارات حالياً</p>
              <p style={{ fontSize: '13px', marginTop: '8px' }}>سنقوم بإخطارك عند حدوث أي جديد</p>
            </div>
          ) : (
            notifications.map(n => {
              const type = n.type || n.data?.type || 'order_new';
              const icon = ICON_MAP[type] || <Bell size={16} />;
              const color = COLOR_MAP[type] || '#64748b';
              const isUnread = !n.read_at;
              return (
                <div
                  key={n.id}
                  onClick={() => !n.read_at && markAsRead(n.id)}
                  className="notif-item"
                  style={{
                    padding: '20px',
                    display: 'flex', gap: '16px', alignItems: 'flex-start',
                    borderRadius: '24px',
                    marginBottom: '12px',
                    backgroundColor: isUnread ? 'rgba(255, 255, 255, 0.8)' : 'transparent',
                    border: isUnread ? '1px solid rgba(14, 165, 233, 0.1)' : '1px solid transparent',
                    cursor: isUnread ? 'pointer' : 'default',
                    transition: 'all 0.3s cubic-bezier(0.22, 1, 0.36, 1)',
                  }}
                >
                  {/* Icon */}
                  <div style={{ width: '44px', height: '44px', borderRadius: '14px', backgroundColor: `${color}15`, display: 'flex', alignItems: 'center', justifyContent: 'center', color, flexShrink: 0, boxShadow: `0 4px 12px ${color}10` }}>
                    {icon}
                  </div>

                  {/* Content */}
                  <div style={{ flex: 1, minWidth: 0 }}>
                    <div style={{ fontSize: '14px', fontWeight: isUnread ? 800 : 600, color: '#1e293b', lineHeight: 1.5 }}>
                      {n.title || n.data?.message || n.data?.title || n.body || 'إشعار جديد'}
                    </div>
                    {n.body && n.title && (
                      <div style={{ fontSize: '12px', color: '#64748b', marginTop: '4px', lineHeight: 1.4 }}>
                        {n.body}
                      </div>
                    )}
                    <div style={{ fontSize: '11px', color: '#94a3b8', marginTop: '6px', fontWeight: 600 }}>
                      {new Date(n.created_at).toLocaleString('ar-EG', { hour: '2-digit', minute: '2-digit', day: 'numeric', month: 'short' })}
                    </div>
                  </div>

                  {/* Unread dot + Delete */}
                  <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center', gap: '12px', flexShrink: 0 }}>
                    {isUnread && <div style={{ width: '10px', height: '10px', borderRadius: '50%', backgroundColor: color, boxShadow: `0 0 10px ${color}` }} />}
                    <button onClick={(e) => { e.stopPropagation(); deleteNotification(n.id); }} style={{ background: 'none', border: 'none', cursor: 'pointer', color: '#cbd5e1', padding: '4px', transition: 'color 0.2s' }} onMouseEnter={e => e.currentTarget.style.color = '#f43f5e'} onMouseLeave={e => e.currentTarget.style.color = '#cbd5e1'}>
                      <Trash2 size={16} />
                    </button>
                  </div>
                </div>
              );
            })
          )}
        </div>
      </div>
    </>
  );
};

export default NotificationsCenter;
