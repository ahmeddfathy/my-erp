import React, { useEffect, useCallback, useRef } from 'react';
import { createPortal } from 'react-dom';
import { X } from 'lucide-react';

/**
 * SidePanel — appears next to its trigger button, same glass style as NotificationsCenter.
 */
const SidePanel = ({
  isOpen,
  onClose,
  triggerRef,
  title,
  subtitle,
  icon,
  accent = '#6366f1',
  width = '420px',
  variant = 'glass',
  children,
  footer,
}) => {
  const isClean = variant === 'clean';
  const panelRef = useRef(null);

  /* ── Escape key ── */
  const handleKey = useCallback((e) => {
    if (e.key === 'Escape') {
      const hasOpenModal = document.querySelector('[role="dialog"], .modal-overlay, [data-modal="true"]');
      if (hasOpenModal) return;
      onClose();
    }
  }, [onClose]);

  /* ── Click outside ── */
  const handleClickOutside = useCallback((e) => {
    if (e.target.closest('[role="dialog"]') || e.target.closest('.modal-overlay') || e.target.closest('[data-modal]')) {
      return;
    }
    if (panelRef.current && !panelRef.current.contains(e.target)) {
      if (triggerRef?.current?.contains(e.target)) return;
      onClose();
    }
  }, [onClose, triggerRef]);

  useEffect(() => {
    if (!isOpen) return;
    document.addEventListener('keydown', handleKey);
    document.addEventListener('mousedown', handleClickOutside);
    return () => {
      document.removeEventListener('keydown', handleKey);
      document.removeEventListener('mousedown', handleClickOutside);
    };
  }, [isOpen, handleKey, handleClickOutside]);

  if (!isOpen) return null;

  const panelNode = (
    <>
      {/* Backdrop */}
      <div onClick={onClose} style={{
        position: 'fixed', inset: 0,
        backgroundColor: isClean ? 'rgba(15, 23, 42, 0.22)' : 'rgba(15, 23, 42, 0.4)',
        backdropFilter: 'blur(8px)',
        WebkitBackdropFilter: 'blur(8px)',
        zIndex: 3000,
        transition: 'all 0.4s cubic-bezier(0.4, 0, 0.2, 1)',
      }} />

      {/* Container */}
      <div style={{
        position: 'fixed',
        inset: 0,
        zIndex: 3001,
        display: 'flex',
        justifyContent: 'center',
        alignItems: 'center',
        padding: '24px 16px',
        overflow: 'hidden',
        overscrollBehavior: 'contain',
      }}>
        {/* Panel */}
        <div
          ref={panelRef}
          style={{
            width,
            maxWidth: 'min(100%, 720px)',
            maxHeight: 'calc(100vh - 40px)',
            backgroundColor: '#ffffff',
            backdropFilter: 'none',
            WebkitBackdropFilter: 'none',
            border: '1px solid #e2e8f0',
            borderRadius: '24px',
            display: 'flex',
            flexDirection: 'column',
            boxShadow: '0 10px 40px -10px rgba(15,23,42,0.12), 0 0 0 1px rgba(15,23,42,0.04)',
            animation: 'slideInPanel 0.45s cubic-bezier(0.22, 1, 0.36, 1)',
            overflow: 'hidden',
            direction: 'rtl',
            margin: '0 auto',
          }}
        >
        <style>{`
          @keyframes slideInPanel {
            from { opacity: 0; transform: translateY(-12px) scale(0.97); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
          }
        `}</style>

        {/* Header */}
        <div style={{
          padding: '22px 26px',
          borderBottom: '1px solid #f1f5f9',
          background: '#ffffff',
          display: 'flex',
          justifyContent: 'space-between',
          alignItems: 'center',
          flexShrink: 0,
        }}>
          <div style={{ display: 'flex', alignItems: 'center', gap: '14px' }}>
            {icon && (
              <div style={{
                width: '46px', height: '46px',
                borderRadius: '16px',
                background: `linear-gradient(145deg, ${accent}26, ${accent}12)`,
                border: `1px solid ${accent}35`,
                color: accent,
                display: 'flex', alignItems: 'center', justifyContent: 'center',
                boxShadow: `0 6px 16px ${accent}22`,
              }}>
                {React.isValidElement(icon)
                  ? React.cloneElement(icon, { size: 22, color: accent })
                  : icon}
              </div>
            )}
            <div>
              <h3 style={{ margin: 0, fontSize: '19px', fontWeight: 900, color: '#0f172a', letterSpacing: '-0.02em' }}>
                {title}
              </h3>
              {subtitle && (
                <div style={{ fontSize: '13px', color: '#64748b', fontWeight: 600, marginTop: '4px', lineHeight: 1.4 }}>
                  {subtitle}
                </div>
              )}
            </div>
          </div>

          <button
            onClick={onClose}
            style={{
              width: '36px', height: '36px',
              borderRadius: '12px',
              border: '1px solid rgba(0,0,0,0.05)',
              background: 'white',
              cursor: 'pointer',
              display: 'flex', alignItems: 'center', justifyContent: 'center',
              color: '#64748b',
              transition: 'all 0.2s',
            }}
            onMouseEnter={e => { e.currentTarget.style.background = '#fee2e2'; e.currentTarget.style.color = '#dc2626'; }}
            onMouseLeave={e => { e.currentTarget.style.background = 'white'; e.currentTarget.style.color = '#64748b'; }}
          >
            <X size={20} />
          </button>
        </div>

        {/* Body */}
        <div className="hide-scrollbar" style={{
          flex: 1,
          overflowY: 'auto',
          padding: '20px 28px 24px',
          WebkitOverflowScrolling: 'touch',
          scrollBehavior: 'smooth',
          overscrollBehavior: 'contain',
          scrollbarWidth: 'none',
          msOverflowStyle: 'none',
          background: '#ffffff',
        }}>
          {children}
        </div>

        {/* Footer */}
        {footer && (
          <div style={{
            padding: '16px 28px 22px',
            borderTop: '1px solid #f1f5f9',
            background: '#f8fafc',
            flexShrink: 0,
            display: 'flex', gap: '12px',
          }}>
            {footer}
          </div>
        )}
        </div>
      </div>
    </>
  );

  return createPortal(panelNode, document.body);
};

export default SidePanel;
