/**
 * Simple cache utility for API responses
 * Reduces unnecessary API calls
 */

export class CacheManager {
  constructor(ttl = 5 * 60 * 1000) { // 5 minutes default
    this.cache = new Map();
    this.ttl = ttl;
  }

  /**
   * Generate cache key from URL and params
   */
  generateKey(url, params = {}) {
    const paramStr = Object.entries(params)
      .sort(([a], [b]) => a.localeCompare(b))
      .map(([k, v]) => `${k}=${v}`)
      .join('&');
    return `${url}${paramStr ? '?' + paramStr : ''}`;
  }

  /**
   * Get cached data
   */
  get(key) {
    const item = this.cache.get(key);
    if (!item) return null;

    // Check if expired
    if (Date.now() > item.expiry) {
      this.cache.delete(key);
      return null;
    }

    return item.data;
  }

  /**
   * Set cache data
   */
  set(key, data, ttl = this.ttl) {
    this.cache.set(key, {
      data,
      expiry: Date.now() + ttl,
    });
  }

  /**
   * Clear specific cache
   */
  clear(key) {
    this.cache.delete(key);
  }

  /**
   * Clear all cache
   */
  clearAll() {
    this.cache.clear();
  }

  /**
   * Clear cache by pattern
   */
  clearByPattern(pattern) {
    const regex = new RegExp(pattern);
    for (const key of this.cache.keys()) {
      if (regex.test(key)) {
        this.cache.delete(key);
      }
    }
  }

  /**
   * Get cache size
   */
  size() {
    return this.cache.size;
  }

  /**
   * Get cache stats
   */
  stats() {
    let totalSize = 0;
    for (const item of this.cache.values()) {
      totalSize += JSON.stringify(item.data).length;
    }
    return {
      items: this.cache.size,
      size: `${(totalSize / 1024).toFixed(2)} KB`,
    };
  }
}

// Create singleton instance
export const cacheManager = new CacheManager();

/**
 * Hook for using cache with API calls
 */
export const useCachedAPI = (url, params = {}, ttl = 5 * 60 * 1000) => {
  const key = cacheManager.generateKey(url, params);
  
  return {
    key,
    get: () => cacheManager.get(key),
    set: (data) => cacheManager.set(key, data, ttl),
    clear: () => cacheManager.clear(key),
  };
};

export default cacheManager;
