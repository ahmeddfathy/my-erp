import React, { useEffect, useCallback } from 'react';
import { X } from 'lucide-react';
import { motion, AnimatePresence } from 'framer-motion';

/**
 * ModalShell — shared modal wrapper used across all modules.
 *
 * Props:
 *   isOpen    — boolean
 *   onClose   — function
 *   title     — string (modal header title)
 *   subtitle  — string (optional)
 *   icon      — ReactNode (optional, shown in header)
 *   accent    — hex color for header gradient (default indigo)
 *   width     — CSS width string (default '520px')
 *   children  — modal body
 *   footer    — ReactNode (optional, sticky footer)
 *   noPadding — skip body padding (for custom layouts)
 */
const ModalShell = ({
  isOpen,
  onClose,
  title,
  subtitle,
  icon,
  accent = '#6366f1',
  width = '520px',
  children,
  footer,
  noPadding = false,
}) => {
  /* ── Escape key ── */
  const handleKey = useCallback((e) => {
    if (e.key === 'Escape') onClose();
  }, [onClose]);

  useEffect(() => {
    if (!isOpen) return;
    document.addEventListener('keydown', handleKey);
    document.body.style.overflow = 'hidden';
    return () => {
      document.removeEventListener('keydown', handleKey);
      document.body.style.overflow = '';
    };
  }, [isOpen, handleKey]);

  return (
    <AnimatePresence>
      {isOpen && (
        <>
          {/* Backdrop */}
          <motion.div
            key="backdrop"
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            transition={{ duration: 0.18 }}
            onClick={onClose}
            style={{
              position: 'fixed', inset: 0, zIndex: 1000,
              background: 'rgba(15,23,42,0.48)',
              backdropFilter: 'blur(5px)',
            }}
          />

          {/* Box */}
          <motion.div
            key="box"
            initial={{ opacity: 0, scale: 0.95, y: 16 }}
            animate={{ opacity: 1, scale: 1, y: 0 }}
            exit={{ opacity: 0, scale: 0.95, y: 10 }}
            transition={{ type: 'spring', stiffness: 380, damping: 28 }}
            style={{
              position: 'fixed',
              top: '50%', left: '50%',
              transform: 'translate(-50%, -50%)',
              width, maxWidth: 'calc(100vw - 32px)',
              maxHeight: '90vh',
              zIndex: 1001,
              display: 'flex', flexDirection: 'column',
              borderRadius: '20px',
              background: '#fff',
              boxShadow: '0 24px 64px rgba(0,0,0,0.18)',
              overflow: 'hidden',
              direction: 'rtl',
            }}
            onClick={e => e.stopPropagation()}
          >
            {/* ── Header ── */}
            <div style={{
              background: `linear-gradient(135deg, ${accent}, ${accent}cc)`,
              padding: '20px 22px',
              flexShrink: 0,
              position: 'relative',
              overflow: 'hidden',
            }}>
              {/* decorative circles */}
              <div style={{ position: 'absolute', top: '-36px', right: '-36px', width: '140px', height: '140px', background: 'rgba(255,255,255,0.08)', borderRadius: '50%', pointerEvents: 'none' }} />
              <div style={{ position: 'absolute', bottom: '-24px', left: '-24px', width: '110px', height: '110px', background: 'rgba(255,255,255,0.06)', borderRadius: '50%', pointerEvents: 'none' }} />

              <div style={{ position: 'relative', display: 'flex', alignItems: 'center', justifyContent: 'space-between', gap: '12px' }}>
                <div style={{ display: 'flex', alignItems: 'center', gap: '12px', minWidth: 0 }}>
                  {icon && (
                    <div style={{
                      width: '40px', height: '40px', borderRadius: '11px',
                      background: 'rgba(255,255,255,0.18)',
                      border: '1.5px solid rgba(255,255,255,0.28)',
                      display: 'flex', alignItems: 'center', justifyContent: 'center',
                      flexShrink: 0,
                    }}>
                      {React.isValidElement(icon)
                        ? React.cloneElement(icon, { size: 20, color: '#fff' })
                        : icon}
                    </div>
                  )}
                  <div style={{ minWidth: 0 }}>
                    <h3 style={{
                      margin: 0, fontSize: '17px', fontWeight: 800,
                      color: '#fff', letterSpacing: '-0.3px',
                      whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis',
                    }}>
                      {title}
                    </h3>
                    {subtitle && (
                      <p style={{ margin: '2px 0 0', fontSize: '12px', color: 'rgba(255,255,255,0.72)', fontWeight: 500 }}>
                        {subtitle}
                      </p>
                    )}
                  </div>
                </div>

                {/* Close button */}
                <button
                  onClick={onClose}
                  aria-label="إغلاق"
                  style={{
                    width: '30px', height: '30px', borderRadius: '9px',
                    background: 'rgba(255,255,255,0.15)',
                    border: '1.5px solid rgba(255,255,255,0.22)',
                    color: '#fff', cursor: 'pointer',
                    display: 'flex', alignItems: 'center', justifyContent: 'center',
                    flexShrink: 0, transition: 'background 0.15s',
                    fontFamily: 'inherit',
                  }}
                  onMouseEnter={e => e.currentTarget.style.background = 'rgba(255,255,255,0.28)'}
                  onMouseLeave={e => e.currentTarget.style.background = 'rgba(255,255,255,0.15)'}
                >
                  <X size={15} />
                </button>
              </div>
            </div>

            {/* ── Body ── */}
            <div style={{
              flex: 1,
              overflowY: 'auto',
              padding: noPadding ? 0 : '22px',
              scrollbarWidth: 'thin',
              scrollbarColor: '#e2e8f0 transparent',
            }}>
              {children}
            </div>

            {/* ── Footer ── */}
            {footer && (
              <div style={{
                padding: '14px 22px',
                borderTop: '1px solid #f1f5f9',
                background: '#fafbff',
                flexShrink: 0,
                display: 'flex', gap: '10px', justifyContent: 'flex-end',
              }}>
                {footer}
              </div>
            )}
          </motion.div>
        </>
      )}
    </AnimatePresence>
  );
};

export default ModalShell;
