import React, { useState, useEffect, useRef } from 'react';
import { Search, X } from 'lucide-react';

/**
 * Debounced Search Component
 * Prevents excessive API calls while typing
 */
const DebouncedSearch = ({
  placeholder = 'ابحث...',
  onSearch = () => {},
  debounceMs = 500,
  initialValue = '',
  loading = false,
  style = {},
}) => {
  const [value, setValue] = useState(initialValue);
  const debounceTimer = useRef(null);

  useEffect(() => {
    // Clear previous timer
    if (debounceTimer.current) {
      clearTimeout(debounceTimer.current);
    }

    // Set new timer
    debounceTimer.current = setTimeout(() => {
      onSearch(value);
    }, debounceMs);

    // Cleanup
    return () => {
      if (debounceTimer.current) {
        clearTimeout(debounceTimer.current);
      }
    };
  }, [value, debounceMs, onSearch]);

  const handleClear = () => {
    setValue('');
  };

  return (
    <div style={{
      position: 'relative',
      display: 'flex',
      alignItems: 'center',
      ...style,
    }}>
      <Search
        size={16}
        style={{
          position: 'absolute',
          right: '12px',
          color: 'var(--text-muted)',
          pointerEvents: 'none',
        }}
      />
      <input
        type="text"
        placeholder={placeholder}
        value={value}
        onChange={(e) => setValue(e.target.value)}
        disabled={loading}
        style={{
          width: '100%',
          padding: '10px 36px 10px 16px',
          border: '1px solid var(--border-strong)',
          borderRadius: 'var(--radius-md)',
          fontFamily: 'var(--font)',
          fontSize: '14px',
          color: 'var(--text)',
          background: 'var(--card-bg)',
          transition: 'all var(--transition)',
          outline: 'none',
          opacity: loading ? 0.6 : 1,
          cursor: loading ? 'not-allowed' : 'text',
        }}
        onFocus={(e) => {
          e.target.style.borderColor = 'var(--primary)';
          e.target.style.boxShadow = '0 0 0 4px rgba(99, 102, 241, 0.15)';
        }}
        onBlur={(e) => {
          e.target.style.borderColor = 'var(--border-strong)';
          e.target.style.boxShadow = 'none';
        }}
      />
      {value && (
        <button
          onClick={handleClear}
          disabled={loading}
          style={{
            position: 'absolute',
            left: '12px',
            background: 'none',
            border: 'none',
            cursor: loading ? 'not-allowed' : 'pointer',
            color: 'var(--text-muted)',
            padding: '4px',
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            transition: 'color var(--transition)',
          }}
          onMouseEnter={(e) => {
            e.target.style.color = 'var(--danger)';
          }}
          onMouseLeave={(e) => {
            e.target.style.color = 'var(--text-muted)';
          }}
        >
          <X size={16} />
        </button>
      )}
    </div>
  );
};

export default DebouncedSearch;
