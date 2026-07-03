/**
 * Debounce utility - Delays function execution
 * Useful for search, resize, scroll events
 */

export const debounce = (func, wait = 500) => {
  let timeout;
  
  return function executedFunction(...args) {
    const later = () => {
      clearTimeout(timeout);
      func(...args);
    };
    
    clearTimeout(timeout);
    timeout = setTimeout(later, wait);
  };
};

/**
 * Throttle utility - Limits function execution frequency
 * Useful for scroll, resize events
 */
export const throttle = (func, limit = 500) => {
  let inThrottle;
  
  return function(...args) {
    if (!inThrottle) {
      func.apply(this, args);
      inThrottle = true;
      setTimeout(() => inThrottle = false, limit);
    }
  };
};

/**
 * Request animation frame throttle
 * Best for scroll and resize events
 */
export const rafThrottle = (func) => {
  let rafId;
  
  return function(...args) {
    if (rafId) {
      cancelAnimationFrame(rafId);
    }
    rafId = requestAnimationFrame(() => {
      func.apply(this, args);
    });
  };
};

/**
 * Debounce with leading and trailing options
 */
export const advancedDebounce = (func, wait = 500, options = {}) => {
  const { leading = false, trailing = true, maxWait = null } = options;
  
  let timeout;
  let lastFunc;
  let lastRan;
  let maxTimeout;
  
  return function(...args) {
    const now = Date.now();
    
    if (!lastRan && leading) {
      func.apply(this, args);
    }
    
    lastFunc = () => {
      if (trailing) {
        func.apply(this, args);
      }
      lastRan = now;
    };
    
    clearTimeout(timeout);
    
    if (maxWait && now - lastRan > maxWait) {
      if (maxTimeout) clearTimeout(maxTimeout);
      func.apply(this, args);
      lastRan = now;
    } else {
      timeout = setTimeout(lastFunc, wait);
      if (maxWait && !maxTimeout) {
        maxTimeout = setTimeout(() => {
          lastRan = null;
          maxTimeout = null;
        }, maxWait);
      }
    }
  };
};

export default debounce;
