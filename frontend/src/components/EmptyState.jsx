import React from 'react';
import { Inbox } from 'lucide-react';

const EmptyState = ({
  icon,
  title = 'لا توجد بيانات',
  message = '',
  actionLabel,
  onAction,
}) => {
  return (
    <div style={{
      textAlign: 'center',
      padding: '60px 24px',
      display: 'flex',
      flexDirection: 'column',
      alignItems: 'center',
      gap: '12px',
      animation: 'fade-in 0.5s ease',
    }}>
      {/* Icon Circle */}
      <div style={{
        width: '80px',
        height: '80px',
        borderRadius: '24px',
        background: 'linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%)',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        color: '#6366f1',
        marginBottom: '8px',
        boxShadow: '0 4px 16px rgba(99, 102, 241, 0.1)',
      }}>
        {icon || <Inbox size={36} strokeWidth={1.5} />}
      </div>

      {/* Title */}
      <h4 style={{
        margin: 0,
        fontSize: '17px',
        fontWeight: 700,
        color: '#1e293b',
        letterSpacing: '-0.01em',
      }}>
        {title}
      </h4>

      {/* Message */}
      {message && (
        <p style={{
          margin: 0,
          fontSize: '13.5px',
          color: '#94a3b8',
          fontWeight: 500,
          maxWidth: '320px',
          lineHeight: 1.5,
        }}>
          {message}
        </p>
      )}

      {/* Action Button */}
      {actionLabel && onAction && (
        <button
          className="btn"
          onClick={onAction}
          style={{
            marginTop: '8px',
            fontSize: '13px',
            padding: '10px 24px',
          }}
        >
          {actionLabel}
        </button>
      )}
    </div>
  );
};

export default EmptyState;
