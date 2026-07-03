import React from 'react';

const PageHeader = ({ title, icon, action, actions, subtitle }) => {
  return (
    <div style={{
      display: 'flex',
      alignItems: 'center',
      justifyContent: 'space-between',
      flexWrap: 'wrap',
      gap: '16px',
      marginBottom: '24px',
      animation: 'slide-up 0.5s cubic-bezier(0.22, 1, 0.36, 1)',
    }}>
      <div style={{ display: 'flex', alignItems: 'center', gap: '16px', flex: 1 }}>
        {icon && (
          <div style={{
            width: '48px',
            height: '48px',
            borderRadius: '12px',
            background: 'var(--primary-bg)',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            color: 'var(--primary)',
            flexShrink: 0,
          }}>
            {icon}
          </div>
        )}
        <div>
          <h1 style={{
            margin: 0,
            fontSize: '28px',
            fontWeight: 900,
            color: 'var(--text)',
            letterSpacing: '-0.5px',
          }}>
            {title}
          </h1>
          {subtitle && (
            <p style={{
              margin: '4px 0 0',
              fontSize: '13px',
              color: 'var(--text-muted)',
              fontWeight: 500,
            }}>
              {subtitle}
            </p>
          )}
        </div>
      </div>
      {actions}
      {action && (
        <button
          className="btn"
          style={{
            display: 'flex',
            alignItems: 'center',
            gap: '8px',
            fontSize: '14px',
            fontWeight: 600,
            padding: '10px 18px',
            borderRadius: '10px',
            border: 'none',
            background: 'var(--primary)',
            color: '#fff',
            cursor: 'pointer',
            transition: 'all 0.3s cubic-bezier(0.22, 1, 0.36, 1)',
            boxShadow: '0 4px 12px rgba(67, 56, 202, 0.3)',
          }}
          onMouseEnter={(e) => {
            e.currentTarget.style.transform = 'translateY(-2px)';
            e.currentTarget.style.boxShadow = '0 8px 20px rgba(67, 56, 202, 0.4)';
          }}
          onMouseLeave={(e) => {
            e.currentTarget.style.transform = 'translateY(0)';
            e.currentTarget.style.boxShadow = '0 4px 12px rgba(67, 56, 202, 0.3)';
          }}
        >
          {action.icon}
          {action.label}
        </button>
      )}
    </div>
  );
};

export default PageHeader;
