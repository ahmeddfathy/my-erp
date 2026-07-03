import React, { useState, useEffect, useRef } from 'react';

/**
 * Lazy Chart Component - Loads charts only when they become visible
 * Improves initial page load performance
 */
const LazyChart = ({ 
  children, 
  height = 300,
  fallback = null,
  threshold = 0.1,
}) => {
  const [isVisible, setIsVisible] = useState(false);
  const ref = useRef(null);

  useEffect(() => {
    const observer = new IntersectionObserver(
      ([entry]) => {
        if (entry.isIntersecting) {
          setIsVisible(true);
          observer.unobserve(entry.target);
        }
      },
      { threshold }
    );

    if (ref.current) {
      observer.observe(ref.current);
    }

    return () => {
      if (ref.current) {
        observer.unobserve(ref.current);
      }
    };
  }, [threshold]);

  return (
    <div
      ref={ref}
      style={{
        minHeight: height,
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
      }}
    >
      {isVisible ? (
        children
      ) : (
        fallback || (
          <div style={{
            width: '100%',
            height: height,
            background: 'linear-gradient(90deg, var(--bg) 25%, #ffffff 50%, var(--bg) 75%)',
            backgroundSize: '200% 100%',
            borderRadius: 'var(--radius-md)',
            animation: 'shimmer 1.5s infinite',
          }} />
        )
      )}
    </div>
  );
};

export default LazyChart;
