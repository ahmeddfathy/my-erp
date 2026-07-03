import React from 'react';
import { ChevronLeft, ChevronRight } from 'lucide-react';

const Pagination = ({ 
  currentPage = 1, 
  totalPages = 1, 
  onPageChange = () => {}, 
  totalItems = 0,
  itemsPerPage = 20,
  loading = false 
}) => {
  const startItem = (currentPage - 1) * itemsPerPage + 1;
  const endItem = Math.min(currentPage * itemsPerPage, totalItems);

  const handlePrevious = () => {
    if (currentPage > 1 && !loading) {
      onPageChange(currentPage - 1);
    }
  };

  const handleNext = () => {
    if (currentPage < totalPages && !loading) {
      onPageChange(currentPage + 1);
    }
  };

  const handlePageClick = (page) => {
    if (!loading) {
      onPageChange(page);
    }
  };

  // Generate page numbers to display
  const getPageNumbers = () => {
    const pages = [];
    const maxVisible = 5;
    
    if (totalPages <= maxVisible) {
      for (let i = 1; i <= totalPages; i++) {
        pages.push(i);
      }
    } else {
      pages.push(1);
      
      if (currentPage > 3) {
        pages.push('...');
      }
      
      const start = Math.max(2, currentPage - 1);
      const end = Math.min(totalPages - 1, currentPage + 1);
      
      for (let i = start; i <= end; i++) {
        pages.push(i);
      }
      
      if (currentPage < totalPages - 2) {
        pages.push('...');
      }
      
      pages.push(totalPages);
    }
    
    return pages;
  };

  if (totalPages <= 1) return null;

  return (
    <div style={{
      display: 'flex',
      justifyContent: 'space-between',
      alignItems: 'center',
      padding: '20px 24px',
      borderTop: '1px solid var(--border)',
      backgroundColor: 'var(--bg)',
      borderRadius: '0 0 var(--radius-lg) var(--radius-lg)',
      flexWrap: 'wrap',
      gap: '16px',
    }}>
      {/* Info */}
      <div style={{
        fontSize: '13px',
        color: 'var(--text-muted)',
        fontWeight: 500,
      }}>
        عرض {startItem} إلى {endItem} من {totalItems} عنصر
      </div>

      {/* Controls */}
      <div style={{
        display: 'flex',
        alignItems: 'center',
        gap: '8px',
      }}>
        {/* Previous Button */}
        <button
          onClick={handlePrevious}
          disabled={currentPage === 1 || loading}
          style={{
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            width: '36px',
            height: '36px',
            borderRadius: 'var(--radius-md)',
            border: '1px solid var(--border)',
            background: 'var(--card-bg)',
            cursor: currentPage === 1 || loading ? 'not-allowed' : 'pointer',
            opacity: currentPage === 1 || loading ? 0.5 : 1,
            transition: 'all var(--transition)',
            color: 'var(--text-secondary)',
          }}
          onMouseEnter={(e) => {
            if (currentPage > 1 && !loading) {
              e.target.style.background = 'var(--primary-bg)';
              e.target.style.borderColor = 'var(--primary)';
              e.target.style.color = 'var(--primary)';
            }
          }}
          onMouseLeave={(e) => {
            e.target.style.background = 'var(--card-bg)';
            e.target.style.borderColor = 'var(--border)';
            e.target.style.color = 'var(--text-secondary)';
          }}
        >
          <ChevronRight size={18} />
        </button>

        {/* Page Numbers */}
        <div style={{
          display: 'flex',
          gap: '4px',
          alignItems: 'center',
        }}>
          {getPageNumbers().map((page, idx) => (
            page === '...' ? (
              <span key={`dots-${idx}`} style={{
                padding: '0 8px',
                color: 'var(--text-muted)',
                fontSize: '12px',
              }}>
                ...
              </span>
            ) : (
              <button
                key={page}
                onClick={() => handlePageClick(page)}
                disabled={loading}
                style={{
                  width: '36px',
                  height: '36px',
                  borderRadius: 'var(--radius-md)',
                  border: page === currentPage ? 'none' : '1px solid var(--border)',
                  background: page === currentPage 
                    ? 'linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%)'
                    : 'var(--card-bg)',
                  color: page === currentPage ? '#fff' : 'var(--text-secondary)',
                  cursor: loading ? 'not-allowed' : 'pointer',
                  fontWeight: page === currentPage ? 700 : 500,
                  fontSize: '13px',
                  transition: 'all var(--transition)',
                  opacity: loading ? 0.6 : 1,
                }}
                onMouseEnter={(e) => {
                  if (page !== currentPage && !loading) {
                    e.target.style.background = 'var(--primary-bg)';
                    e.target.style.borderColor = 'var(--primary)';
                    e.target.style.color = 'var(--primary)';
                  }
                }}
                onMouseLeave={(e) => {
                  if (page !== currentPage) {
                    e.target.style.background = 'var(--card-bg)';
                    e.target.style.borderColor = 'var(--border)';
                    e.target.style.color = 'var(--text-secondary)';
                  }
                }}
              >
                {page}
              </button>
            )
          ))}
        </div>

        {/* Next Button */}
        <button
          onClick={handleNext}
          disabled={currentPage === totalPages || loading}
          style={{
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            width: '36px',
            height: '36px',
            borderRadius: 'var(--radius-md)',
            border: '1px solid var(--border)',
            background: 'var(--card-bg)',
            cursor: currentPage === totalPages || loading ? 'not-allowed' : 'pointer',
            opacity: currentPage === totalPages || loading ? 0.5 : 1,
            transition: 'all var(--transition)',
            color: 'var(--text-secondary)',
          }}
          onMouseEnter={(e) => {
            if (currentPage < totalPages && !loading) {
              e.target.style.background = 'var(--primary-bg)';
              e.target.style.borderColor = 'var(--primary)';
              e.target.style.color = 'var(--primary)';
            }
          }}
          onMouseLeave={(e) => {
            e.target.style.background = 'var(--card-bg)';
            e.target.style.borderColor = 'var(--border)';
            e.target.style.color = 'var(--text-secondary)';
          }}
        >
          <ChevronLeft size={18} />
        </button>
      </div>
    </div>
  );
};

export default Pagination;
