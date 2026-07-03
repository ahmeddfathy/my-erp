import { useEffect, useRef, useCallback } from 'react';
import { createPortal } from 'react-dom';
import { X } from 'lucide-react';
import { motion, AnimatePresence } from 'framer-motion';

/**
 * AppModal — الـ modal الموحد للـ app كله
 *
 * Props:
 *   isOpen    — boolean
 *   onClose   — function
 *   title     — string
 *   subtitle  — string (optional)
 *   children  — body content
 *   footer    — footer content (optional)
 *   width     — default '500px'
 *   headerColor — gradient color for header (optional, e.g. '#6366f1')
 *   headerIcon  — React element (optional)
 */
const AppModal = ({
  isOpen,
  onClose,
  title,
  subtitle,
  children,
  footer,
  width = '500px',
  headerColor,
  headerIcon,
  zIndex = 1000,
}) => {
  const modalRef = useRef(null);

  const handleKeyDown = useCallback((e) => {
    if (e.key === 'Escape') onClose();
  }, [onClose]);

  useEffect(() => {
    if (isOpen) {
      document.addEventListener('keydown', handleKeyDown);
      document.body.style.overflow = 'hidden';
      setTimeout(() => modalRef.current?.focus(), 60);
    }
    return () => {
      document.removeEventListener('keydown', handleKeyDown);
      document.body.style.overflow = '';
    };
  }, [isOpen, handleKeyDown]);

  return createPortal(
    <AnimatePresence>
      {isOpen && (
        <>
          {/* Backdrop */}
          <motion.div
            role="dialog"
            data-modal="true"
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            transition={{ duration: 0.18 }}
            onClick={onClose}
            style={{
              position: 'fixed', inset: 0, zIndex: zIndex,
              background: 'rgba(15,23,42,0.48)',
              backdropFilter: 'blur(5px)',
            }}
          />

          {/* Box Wrapper for Centering */}
          <div
            onClick={onClose}
            style={{
              position: 'fixed',
              inset: 0,
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
              zIndex: zIndex + 1,
              padding: '20px',
            }}
          >
            {/* Box */}
            <motion.div
              ref={modalRef}
              role="dialog"
              data-modal="true"
              initial={{ opacity: 0, scale: 0.95, y: -16 }}
              animate={{ opacity: 1, scale: 1, y: 0 }}
              exit={{ opacity: 0, scale: 0.95, y: -10 }}
              transition={{ type: 'spring', stiffness: 400, damping: 28 }}
              tabIndex={-1}
              onClick={e => e.stopPropagation()}
              style={{
                width, maxWidth: '100%',
                maxHeight: '90vh',
                background: '#fff',
                borderRadius: '18px',
                boxShadow: '0 24px 64px rgba(0,0,0,0.18), 0 0 0 1px rgba(0,0,0,0.05)',
                display: 'flex',
                flexDirection: 'column',
                overflow: 'hidden',
                outline: 'none',
              }}
            >
            {/* Header */}
            {headerColor ? (
              /* Gradient header */
              <div style={{
                background: `linear-gradient(135deg, ${headerColor}, ${headerColor}cc)`,
                padding: '18px 20px',
                display: 'flex', alignItems: 'center', justifyContent: 'space-between',
                gap: '12px', flexShrink: 0, position: 'relative', overflow: 'hidden',
              }}>
                {/* decorative circles */}
                <div style={{ position: 'absolute', top: '-30px', right: '-30px', width: '120px', height: '120px', background: 'rgba(255,255,255,0.08)', borderRadius: '50%', pointerEvents: 'none' }} />
                <div style={{ position: 'absolute', bottom: '-20px', left: '-20px', width: '90px', height: '90px', background: 'rgba(255,255,255,0.06)', borderRadius: '50%', pointerEvents: 'none' }} />

                <div style={{ display: 'flex', alignItems: 'center', gap: '12px', position: 'relative' }}>
                  {headerIcon && (
                    <div style={{ width: '40px', height: '40px', borderRadius: '11px', background: 'rgba(255,255,255,0.18)', border: '1.5px solid rgba(255,255,255,0.28)', display: 'flex', alignItems: 'center', justifyContent: 'center', flexShrink: 0 }}>
                      {headerIcon}
                    </div>
                  )}
                  <div>
                    <h3 style={{ margin: 0, fontSize: '16px', fontWeight: 800, color: '#fff', letterSpacing: '-0.2px' }}>{title}</h3>
                    {subtitle && <p style={{ margin: '2px 0 0', fontSize: '12px', color: 'rgba(255,255,255,0.72)', fontWeight: 500 }}>{subtitle}</p>}
                  </div>
                </div>

                <CloseBtn onClose={onClose} light />
              </div>
            ) : (
              /* Plain header */
              <div style={{
                padding: '16px 20px',
                borderBottom: '1px solid #f1f5f9',
                display: 'flex', alignItems: 'center', justifyContent: 'space-between',
                gap: '12px', flexShrink: 0,
              }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '10px' }}>
                  {headerIcon && (
                    <div style={{ width: '36px', height: '36px', borderRadius: '10px', background: '#f1f5f9', display: 'flex', alignItems: 'center', justifyContent: 'center', flexShrink: 0 }}>
                      {headerIcon}
                    </div>
                  )}
                  <div>
                    <h3 style={{ margin: 0, fontSize: '16px', fontWeight: 800, color: '#0f172a' }}>{title}</h3>
                    {subtitle && <p style={{ margin: '1px 0 0', fontSize: '12px', color: '#94a3b8', fontWeight: 500 }}>{subtitle}</p>}
                  </div>
                </div>
                <CloseBtn onClose={onClose} />
              </div>
            )}

            {/* Body */}
            <div style={{ padding: '20px', overflowY: 'auto', flex: 1 }} className="hide-scrollbar">
              {children}
            </div>

            {/* Footer */}
            {footer && (
              <div style={{
                padding: '14px 20px',
                borderTop: '1px solid #f1f5f9',
                display: 'flex', justifyContent: 'flex-end', gap: '8px',
                flexShrink: 0, background: '#fafbff',
              }}>
                {footer}
              </div>
            )}
            </motion.div>
          </div>
        </>
      )}
    </AnimatePresence>,
    document.body
  );
};

/* ── Close button ─────────────────────────────────────────────────────────── */
const CloseBtn = ({ onClose, light }) => (
  <button
    onClick={onClose}
    aria-label="إغلاق"
    style={{
      width: '30px', height: '30px', borderRadius: '9px', flexShrink: 0,
      background: light ? 'rgba(255,255,255,0.15)' : '#f1f5f9',
      border: light ? '1.5px solid rgba(255,255,255,0.25)' : '1px solid #e2e8f0',
      color: light ? '#fff' : '#64748b',
      cursor: 'pointer', display: 'flex', alignItems: 'center', justifyContent: 'center',
      transition: 'background 0.15s, color 0.15s',
    }}
    onMouseEnter={e => {
      e.currentTarget.style.background = light ? 'rgba(255,255,255,0.28)' : '#fee2e2';
      e.currentTarget.style.color = light ? '#fff' : '#dc2626';
      if (!light) e.currentTarget.style.borderColor = '#fecaca';
    }}
    onMouseLeave={e => {
      e.currentTarget.style.background = light ? 'rgba(255,255,255,0.15)' : '#f1f5f9';
      e.currentTarget.style.color = light ? '#fff' : '#64748b';
      if (!light) e.currentTarget.style.borderColor = '#e2e8f0';
    }}
  >
    <X size={15} strokeWidth={2.5} />
  </button>
);

export default AppModal;
