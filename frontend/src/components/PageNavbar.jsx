import React from 'react';
import { ChevronRight, Home } from 'lucide-react';

const PageNavbar = ({ title, subtitle, breadcrumbs, actions, icon, accent = '#2563eb' }) => {
  return (
    <div style={{
      background: '#ffffff',
      border: '1px solid rgba(226,232,240,0.8)',
      borderRadius: '16px',
      marginBottom: '28px',
      boxShadow: '0 2px 8px rgba(0,0,0,0.04)',
      overflow: 'hidden',
      position: 'relative',
    }}>
      <div style={{ padding: '20px 28px' }}>
        {/* Breadcrumbs */}
        {breadcrumbs && breadcrumbs.length > 0 && (
          <div style={{
            display: 'flex', alignItems: 'center', gap: '5px',
            marginBottom: '12px', fontSize: '12px',
          }}>
            <Home size={12} color="#cbd5e1" />
            {breadcrumbs.map((crumb, idx) => (
              <React.Fragment key={idx}>
                <ChevronRight size={12} style={{ color: '#e2e8f0', flexShrink: 0 }} />
                <span style={{
                  color: idx === breadcrumbs.length - 1 ? 'var(--text-secondary)' : '#cbd5e1',
                  fontWeight: idx === breadcrumbs.length - 1 ? 700 : 500,
                  whiteSpace: 'nowrap',
                }}>
                  {crumb}
                </span>
              </React.Fragment>
            ))}
          </div>
        )}

        {/* Main row */}
        <div style={{
          display: 'flex',
          justifyContent: 'space-between',
          alignItems: 'center',
          gap: '16px',
        }}>
          {/* Left: icon + title */}
          <div style={{ display: 'flex', alignItems: 'center', gap: '14px', minWidth: 0 }}>
            {icon && (
              <div style={{
                width: '44px', height: '44px', borderRadius: '12px',
                background: `linear-gradient(135deg, ${accent}20, ${accent}08)`,
                border: `1px solid ${accent}25`,
                display: 'flex', alignItems: 'center', justifyContent: 'center',
                flexShrink: 0,
                color: accent,
              }}>
                {React.isValidElement(icon) ? React.cloneElement(icon, { size: 20, color: accent }) : icon}
              </div>
            )}
            <div style={{ minWidth: 0 }}>
              <h1 style={{
                margin: 0,
                fontSize: '1.5rem',
                fontWeight: 900,
                color: 'var(--text)',
                letterSpacing: '-0.03em',
                lineHeight: 1.2,
                whiteSpace: 'nowrap',
                overflow: 'hidden',
                textOverflow: 'ellipsis',
              }}>
                {title}
              </h1>
              {subtitle && (
                <p style={{
                  margin: '3px 0 0',
                  fontSize: '13px',
                  color: 'var(--text-muted)',
                  fontWeight: 500,
                  whiteSpace: 'nowrap',
                  overflow: 'hidden',
                  textOverflow: 'ellipsis',
                }}>
                  {subtitle}
                </p>
              )}
            </div>
          </div>

          {/* Right: actions */}
          {actions && (
            <div style={{
              display: 'flex', gap: '8px', alignItems: 'center', flexShrink: 0,
            }}>
              {actions}
            </div>
          )}
        </div>
      </div>
    </div>
  );
};

export default PageNavbar;
