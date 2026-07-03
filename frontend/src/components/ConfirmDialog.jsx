import React, { useState, useCallback, createContext, useContext } from 'react';
import { AlertTriangle, Trash2, CheckCircle, HelpCircle, X } from 'lucide-react';

const ConfirmContext = createContext();

const TYPE_CONFIG = {
  danger: {
    icon: <Trash2 size={28} strokeWidth={1.8} />,
    iconBg: '#fef2f2',
    iconColor: '#dc2626',
    btnBg: 'linear-gradient(135deg, #dc2626 0%, #b91c1c 100%)',
    btnShadow: '0 4px 12px rgba(220,38,38,0.3)',
    btnLabel: 'حذف',
  },
  warning: {
    icon: <AlertTriangle size={28} strokeWidth={1.8} />,
    iconBg: '#fffbeb',
    iconColor: '#d97706',
    btnBg: 'linear-gradient(135deg, #d97706 0%, #b45309 100%)',
    btnShadow: '0 4px 12px rgba(217,119,6,0.3)',
    btnLabel: 'تأكيد',
  },
  success: {
    icon: <CheckCircle size={28} strokeWidth={1.8} />,
    iconBg: '#ecfdf5',
    iconColor: '#059669',
    btnBg: 'linear-gradient(135deg, #059669 0%, #047857 100%)',
    btnShadow: '0 4px 12px rgba(5,150,105,0.3)',
    btnLabel: 'اعتماد',
  },
  info: {
    icon: <HelpCircle size={28} strokeWidth={1.8} />,
    iconBg: '#eff6ff',
    iconColor: '#2563eb',
    btnBg: 'linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%)',
    btnShadow: '0 4px 12px rgba(37,99,235,0.3)',
    btnLabel: 'تأكيد',
  },
};

export const ConfirmProvider = ({ children }) => {
  const [dialog, setDialog] = useState(null);

  const confirm = useCallback(({ title, message, type = 'danger', confirmLabel, onConfirm }) => {
    return new Promise((resolve) => {
      setDialog({
        title,
        message,
        type,
        confirmLabel,
        resolve: (result) => {
          setDialog(null);
          resolve(result);
          if (result && onConfirm) onConfirm();
        },
      });
    });
  }, []);

  return (
    <ConfirmContext.Provider value={confirm}>
      {children}
      {dialog && (
        <div
          style={{
            position: 'fixed', inset: 0,
            background: 'rgba(15, 23, 42, 0.6)',
            backdropFilter: 'blur(6px)',
            display: 'flex', alignItems: 'center', justifyContent: 'center',
            zIndex: 9998,
            padding: '24px',
            animation: 'fade-in 0.2s ease',
          }}
          onClick={() => dialog.resolve(false)}
        >
          <div
            style={{
              background: '#fff',
              borderRadius: '20px',
              padding: '32px',
              width: '100%',
              maxWidth: '420px',
              boxShadow: '0 25px 60px rgba(0,0,0,0.2)',
              animation: 'scale-in 0.25s cubic-bezier(0.16, 1, 0.3, 1)',
              direction: 'rtl',
            }}
            onClick={e => e.stopPropagation()}
          >
            {/* Icon */}
            <div style={{ display: 'flex', justifyContent: 'center', marginBottom: '20px' }}>
              <div style={{
                width: '64px', height: '64px', borderRadius: '18px',
                backgroundColor: TYPE_CONFIG[dialog.type].iconBg,
                display: 'flex', alignItems: 'center', justifyContent: 'center',
                color: TYPE_CONFIG[dialog.type].iconColor,
              }}>
                {TYPE_CONFIG[dialog.type].icon}
              </div>
            </div>

            {/* Title */}
            <h3 style={{
              margin: '0 0 8px', textAlign: 'center',
              fontWeight: 800, fontSize: '18px', color: '#1e293b',
            }}>
              {dialog.title || 'تأكيد العملية'}
            </h3>

            {/* Message */}
            <p style={{
              margin: '0 0 28px', textAlign: 'center',
              fontSize: '14px', color: '#64748b', fontWeight: 500, lineHeight: 1.6,
            }}>
              {dialog.message || 'هل أنت متأكد من هذا الإجراء؟'}
            </p>

            {/* Buttons */}
            <div style={{ display: 'flex', gap: '10px' }}>
              <button
                onClick={() => dialog.resolve(false)}
                style={{
                  flex: 1, padding: '12px 20px', borderRadius: '12px',
                  border: '1px solid #e2e8f0', background: '#fff',
                  color: '#475569', fontWeight: 600, fontSize: '14px',
                  cursor: 'pointer', fontFamily: 'var(--font)',
                  transition: 'all 0.2s ease',
                }}
                onMouseEnter={e => { e.currentTarget.style.borderColor = '#cbd5e1'; e.currentTarget.style.background = '#f8fafc'; }}
                onMouseLeave={e => { e.currentTarget.style.borderColor = '#e2e8f0'; e.currentTarget.style.background = '#fff'; }}
              >
                إلغاء
              </button>
              <button
                onClick={() => dialog.resolve(true)}
                style={{
                  flex: 1, padding: '12px 20px', borderRadius: '12px',
                  border: 'none',
                  background: TYPE_CONFIG[dialog.type].btnBg,
                  color: '#fff', fontWeight: 600, fontSize: '14px',
                  cursor: 'pointer', fontFamily: 'var(--font)',
                  boxShadow: TYPE_CONFIG[dialog.type].btnShadow,
                  transition: 'all 0.2s ease',
                }}
                onMouseEnter={e => { e.currentTarget.style.transform = 'translateY(-1px)'; e.currentTarget.style.boxShadow = TYPE_CONFIG[dialog.type].btnShadow.replace('0.3', '0.5'); }}
                onMouseLeave={e => { e.currentTarget.style.transform = 'translateY(0)'; e.currentTarget.style.boxShadow = TYPE_CONFIG[dialog.type].btnShadow; }}
              >
                {dialog.confirmLabel || TYPE_CONFIG[dialog.type].btnLabel}
              </button>
            </div>
          </div>
        </div>
      )}
    </ConfirmContext.Provider>
  );
};

export const useConfirm = () => {
  const ctx = useContext(ConfirmContext);
  if (!ctx) throw new Error('useConfirm must be used within ConfirmProvider');
  return ctx;
};

export default ConfirmProvider;
