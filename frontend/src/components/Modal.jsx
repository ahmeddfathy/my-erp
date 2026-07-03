import { useEffect, useRef, useCallback } from 'react';
import { X } from 'lucide-react';

/**
 * Shared Modal component — replaces all inline OVL/MDL patterns.
 * 
 * Props:
 *   isOpen    — boolean, controls visibility
 *   onClose   — function, called on backdrop click, escape, or close button
 *   title     — string, modal header
 *   children  — modal body content
 *   width     — optional, default 520px
 *   footer    — optional, rendered below children
 */
const Modal = ({ isOpen, onClose, title, children, width = '520px', footer }) => {
  const modalRef = useRef(null);

  // Close on Escape key
  const handleKeyDown = useCallback((e) => {
    if (e.key === 'Escape') onClose();
  }, [onClose]);

  useEffect(() => {
    if (isOpen) {
      document.addEventListener('keydown', handleKeyDown);
      document.body.style.overflow = 'hidden';
      // Focus the modal
      modalRef.current?.focus();
    }
    return () => {
      document.removeEventListener('keydown', handleKeyDown);
      document.body.style.overflow = '';
    };
  }, [isOpen, handleKeyDown]);

  if (!isOpen) return null;

  return (
    <div
      className="modal-overlay"
      onClick={(e) => { if (e.target === e.currentTarget) onClose(); }}
      role="dialog"
      aria-modal="true"
      aria-label={title}
    >
      <div
        ref={modalRef}
        className="modal-box"
        style={{ width, maxWidth: 'calc(100vw - 32px)', maxHeight: '88vh', overflowY: 'auto' }}
        tabIndex={-1}
        onClick={(e) => e.stopPropagation()}
      >
        {/* Header */}
        <div className="modal-header">
          <h3 style={{ margin: 0, fontSize: '18px', fontWeight: 800 }}>{title}</h3>
          <button
            onClick={onClose}
            className="modal-close-btn"
            aria-label="إغلاق"
          >
            <X size={18} />
          </button>
        </div>

        {/* Body */}
        <div className="modal-body">
          {children}
        </div>

        {/* Footer */}
        {footer && (
          <div className="modal-footer">
            {footer}
          </div>
        )}
      </div>
    </div>
  );
};

export default Modal;
