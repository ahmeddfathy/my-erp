import React, { useEffect, useRef, useState, useCallback } from 'react';

/**
 * Virtual List Component - Renders only visible items for better performance
 * Useful for long lists (1000+ items)
 */
const VirtualList = ({
  items = [],
  itemHeight = 60,
  containerHeight = 400,
  renderItem = (item, index) => <div>{item}</div>,
  overscan = 3,
  loading = false,
  onLoadMore = null,
  className = '',
  style = {},
}) => {
  const containerRef = useRef(null);
  const [scrollTop, setScrollTop] = useState(0);

  const startIndex = Math.max(0, Math.floor(scrollTop / itemHeight) - overscan);
  const endIndex = Math.min(
    items.length,
    Math.ceil((scrollTop + containerHeight) / itemHeight) + overscan
  );

  const visibleItems = items.slice(startIndex, endIndex);
  const offsetY = startIndex * itemHeight;

  const handleScroll = useCallback((e) => {
    setScrollTop(e.target.scrollTop);

    // Load more when scrolling near bottom
    if (onLoadMore && !loading) {
      const scrollPercentage = 
        (e.target.scrollTop + containerHeight) / (items.length * itemHeight);
      if (scrollPercentage > 0.8) {
        onLoadMore();
      }
    }
  }, [containerHeight, items.length, itemHeight, loading, onLoadMore]);

  return (
    <div
      ref={containerRef}
      className={className}
      style={{
        height: containerHeight,
        overflow: 'auto',
        position: 'relative',
        ...style,
      }}
      onScroll={handleScroll}
    >
      {/* Spacer for items before visible range */}
      <div style={{ height: offsetY }} />

      {/* Visible items */}
      {visibleItems.map((item, idx) => (
        <div key={startIndex + idx}>
          {renderItem(item, startIndex + idx)}
        </div>
      ))}

      {/* Spacer for items after visible range */}
      <div style={{ height: (items.length - endIndex) * itemHeight }} />

      {/* Loading indicator */}
      {loading && (
        <div style={{
          position: 'absolute',
          bottom: 0,
          left: 0,
          right: 0,
          padding: '16px',
          textAlign: 'center',
          background: 'linear-gradient(to top, var(--bg), transparent)',
          color: 'var(--text-muted)',
          fontSize: '12px',
        }}>
          جاري التحميل...
        </div>
      )}
    </div>
  );
};

export default VirtualList;
