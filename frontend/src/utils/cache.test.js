import { describe, it, expect, beforeEach, vi } from 'vitest';
import { CacheManager, cacheManager } from './cache.js';

describe('CacheManager', () => {
  let cache;

  beforeEach(() => {
    cache = new CacheManager(1000); // 1 second TTL for tests
  });

  // ── generateKey ────────────────────────────────────────────────────────────

  describe('generateKey', () => {
    it('generates key from URL only', () => {
      expect(cache.generateKey('/api/orders')).toBe('/api/orders');
    });

    it('generates key from URL + params', () => {
      const key = cache.generateKey('/api/orders', { page: 1, status: 'new' });
      expect(key).toBe('/api/orders?page=1&status=new');
    });

    it('sorts params alphabetically for consistent keys', () => {
      const key1 = cache.generateKey('/api/orders', { status: 'new', page: 1 });
      const key2 = cache.generateKey('/api/orders', { page: 1, status: 'new' });
      expect(key1).toBe(key2);
    });

    it('handles empty params', () => {
      expect(cache.generateKey('/api/orders', {})).toBe('/api/orders');
    });
  });

  // ── get / set ──────────────────────────────────────────────────────────────

  describe('get / set', () => {
    it('returns null for missing key', () => {
      expect(cache.get('nonexistent')).toBeNull();
    });

    it('stores and retrieves data', () => {
      cache.set('key1', { data: [1, 2, 3] });
      expect(cache.get('key1')).toEqual({ data: [1, 2, 3] });
    });

    it('returns null for expired entry', async () => {
      cache.set('key1', 'value', 50); // 50ms TTL

      await new Promise(r => setTimeout(r, 100)); // wait 100ms

      expect(cache.get('key1')).toBeNull();
    });

    it('returns data before expiry', async () => {
      cache.set('key1', 'value', 500); // 500ms TTL

      await new Promise(r => setTimeout(r, 50)); // wait 50ms

      expect(cache.get('key1')).toBe('value');
    });

    it('uses custom TTL when provided', () => {
      cache.set('key1', 'value', 9999);
      expect(cache.get('key1')).toBe('value');
    });
  });

  // ── clear ──────────────────────────────────────────────────────────────────

  describe('clear', () => {
    it('clears specific key', () => {
      cache.set('key1', 'value1');
      cache.set('key2', 'value2');

      cache.clear('key1');

      expect(cache.get('key1')).toBeNull();
      expect(cache.get('key2')).toBe('value2');
    });

    it('clearAll removes all entries', () => {
      cache.set('key1', 'v1');
      cache.set('key2', 'v2');
      cache.set('key3', 'v3');

      cache.clearAll();

      expect(cache.size()).toBe(0);
    });

    it('clearByPattern removes matching keys', () => {
      cache.set('/api/orders?page=1', 'v1');
      cache.set('/api/orders?page=2', 'v2');
      cache.set('/api/products', 'v3');

      cache.clearByPattern('/api/orders');

      expect(cache.get('/api/orders?page=1')).toBeNull();
      expect(cache.get('/api/orders?page=2')).toBeNull();
      expect(cache.get('/api/products')).toBe('v3');
    });
  });

  // ── size / stats ───────────────────────────────────────────────────────────

  describe('size / stats', () => {
    it('returns correct size', () => {
      expect(cache.size()).toBe(0);
      cache.set('k1', 'v1');
      cache.set('k2', 'v2');
      expect(cache.size()).toBe(2);
    });

    it('stats returns items count and size string', () => {
      cache.set('k1', { name: 'test' });
      const stats = cache.stats();
      expect(stats.items).toBe(1);
      expect(stats.size).toMatch(/KB$/);
    });
  });

  // ── singleton ──────────────────────────────────────────────────────────────

  describe('singleton cacheManager', () => {
    it('is exported as singleton', () => {
      expect(cacheManager).toBeInstanceOf(CacheManager);
    });
  });
});
