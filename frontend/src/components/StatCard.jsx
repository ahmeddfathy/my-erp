import { Link } from 'react-router-dom';
import React, { useEffect, useRef, useState } from 'react';
import { TrendingUp, TrendingDown, Minus } from 'lucide-react';

/* ── Animated counter hook ─────────────────────────────────────────────────── */
const useCountUp = (target, duration = 900) => {
  const [display, setDisplay] = useState(0);
  const raf = useRef(null);
  const prev = useRef(0);

  useEffect(() => {
    const num = typeof target === 'number' ? target : parseFloat(target);
    if (isNaN(num)) { setDisplay(target); return; }

    const start = prev.current;
    const diff  = num - start;
    const t0    = performance.now();

    const tick = (now) => {
      const elapsed = now - t0;
      const progress = Math.min(elapsed / duration, 1);
      // ease-out cubic
      const ease = 1 - Math.pow(1 - progress, 3);
      setDisplay(Math.round(start + diff * ease));
      if (progress < 1) raf.current = requestAnimationFrame(tick);
      else prev.current = num;
    };

    raf.current = requestAnimationFrame(tick);
    return () => cancelAnimationFrame(raf.current);
  }, [target, duration]);

  return display;
};

/* ── Trend badge ───────────────────────────────────────────────────────────── */
const TrendBadge = ({ trend }) => {
  if (trend == null) return null;
  const up   = trend > 0;
  const zero = trend === 0;
  const Icon = zero ? Minus : up ? TrendingUp : TrendingDown;
  const bg   = zero ? '#f1f5f9' : up ? '#ecfdf5' : '#fff1f2';
  const col  = zero ? '#94a3b8' : up ? '#10b981' : '#f43f5e';
  return (
    <div style={{
      display: 'inline-flex', alignItems: 'center', gap: '3px',
      padding: '3px 8px', borderRadius: '20px',
      background: bg, color: col,
      fontSize: '11px', fontWeight: 800,
      marginTop: '6px',
    }}>
      <Icon size={11} strokeWidth={2.5} />
      {zero ? '—' : `${up ? '+' : ''}${trend}%`}
    </div>
  );
};

/* ── Main StatCard ─────────────────────────────────────────────────────────── */
const StatCard = ({ label, value, color = '#2563eb', path, icon, compact, mini, trend, badge }) => {
  const isNum = typeof value === 'number';
  const animated = useCountUp(isNum ? value : 0, 800);

  const sizes = mini ? {
    padding: '12px 14px', iconSize: 32, iconBorderRadius: '6px',
    iconStrokeWidth: 2.5, labelSize: '10px', valueSize: '18px',
    gap: '10px', iconActualSize: 14,
  } : compact ? {
    padding: '16px 18px', iconSize: 40, iconBorderRadius: '8px',
    iconStrokeWidth: 2.5, labelSize: '11px', valueSize: '22px',
    gap: '12px', iconActualSize: 16,
  } : {
    padding: '24px 28px', iconSize: 56, iconBorderRadius: '14px',
    iconStrokeWidth: 2.5, labelSize: '12px', valueSize: '30px',
    gap: '18px', iconActualSize: 24,
  };

  const inner = (
    <div
      className="stat-card-inner"
      style={{
        cursor: path ? 'pointer' : 'default',
        padding: sizes.padding,
        display: 'flex',
        alignItems: mini || compact ? 'center' : 'flex-start',
        gap: sizes.gap,
        position: 'relative',
        minWidth: mini ? '110px' : compact ? '140px' : 'auto',
        flex: mini ? '1 1 auto' : 'initial',
        background: '#ffffff',
        borderRadius: '16px',
        border: '1px solid rgba(226,232,240,0.8)',
        overflow: 'hidden',
        transition: 'transform 0.22s cubic-bezier(0.22,1,0.36,1)',
      }}
      onMouseEnter={e => {
        if (mini) return;
        e.currentTarget.style.transform = 'translateY(-2px)';
      }}
      onMouseLeave={e => {
        if (mini) return;
        e.currentTarget.style.transform = 'translateY(0)';
      }}
    >


      {/* Icon */}
      <div style={{
        width: `${sizes.iconSize}px`,
        height: `${sizes.iconSize}px`,
        borderRadius: sizes.iconBorderRadius,
        display: 'flex', alignItems: 'center', justifyContent: 'center',
        background: `linear-gradient(135deg, ${color}18, ${color}08)`,
        border: `1px solid ${color}20`,
        flexShrink: 0,
        transition: 'transform 0.2s',
      }}>
        {icon && React.isValidElement(icon)
          ? React.cloneElement(icon, { size: sizes.iconActualSize, strokeWidth: sizes.iconStrokeWidth, color })
          : icon}
      </div>

      {/* Text */}
      <div style={{ flex: 1, minWidth: 0 }}>
        <div style={{
          fontSize: sizes.labelSize,
          color: 'var(--text-muted)',
          fontWeight: 700,
          marginBottom: mini ? '2px' : '5px',
          textTransform: 'uppercase',
          letterSpacing: '0.4px',
          whiteSpace: 'nowrap',
          overflow: 'hidden',
          textOverflow: 'ellipsis',
        }}>
          {label}
        </div>

        <div style={{
          fontSize: sizes.valueSize,
          fontWeight: 900,
          color: 'var(--text)',
          lineHeight: 1,
          letterSpacing: '-0.5px',
          fontVariantNumeric: 'tabular-nums',
        }}>
          {isNum ? animated.toLocaleString('ar-EG') : (value ?? '—')}
        </div>

        {/* Trend + badge row */}
        {!mini && (trend != null || badge) && (
          <div style={{ display: 'flex', alignItems: 'center', gap: '6px', marginTop: '6px', flexWrap: 'wrap' }}>
            {trend != null && <TrendBadge trend={trend} />}
            {badge && (
              <span style={{
                fontSize: '10px', fontWeight: 800, padding: '3px 8px',
                borderRadius: '20px', background: `${color}15`, color,
              }}>
                {badge}
              </span>
            )}
          </div>
        )}
      </div>
    </div>
  );

  if (path) {
    return (
      <Link to={path} style={{ textDecoration: 'none', display: 'block', height: '100%' }}>
        {inner}
      </Link>
    );
  }
  return inner;
};

export default StatCard;
