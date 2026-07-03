import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { debounce, throttle } from './debounce.js';

describe('debounce', () => {
  beforeEach(() => {
    vi.useFakeTimers();
  });

  afterEach(() => {
    vi.useRealTimers();
  });

  it('delays function execution', () => {
    const fn = vi.fn();
    const debounced = debounce(fn, 300);

    debounced('arg1');
    expect(fn).not.toHaveBeenCalled();

    vi.advanceTimersByTime(300);
    expect(fn).toHaveBeenCalledOnce();
    expect(fn).toHaveBeenCalledWith('arg1');
  });

  it('only calls function once after multiple rapid calls', () => {
    const fn = vi.fn();
    const debounced = debounce(fn, 300);

    debounced('call1');
    debounced('call2');
    debounced('call3');

    vi.advanceTimersByTime(300);

    expect(fn).toHaveBeenCalledOnce();
    expect(fn).toHaveBeenCalledWith('call3'); // last call wins
  });

  it('resets timer on each call', () => {
    const fn = vi.fn();
    const debounced = debounce(fn, 300);

    debounced();
    vi.advanceTimersByTime(200);
    debounced(); // reset
    vi.advanceTimersByTime(200);

    expect(fn).not.toHaveBeenCalled(); // not yet — timer reset

    vi.advanceTimersByTime(100);
    expect(fn).toHaveBeenCalledOnce();
  });

  it('uses default wait of 500ms', () => {
    const fn = vi.fn();
    const debounced = debounce(fn); // no wait arg

    debounced();
    vi.advanceTimersByTime(499);
    expect(fn).not.toHaveBeenCalled();

    vi.advanceTimersByTime(1);
    expect(fn).toHaveBeenCalledOnce();
  });

  it('passes all arguments to the function', () => {
    const fn = vi.fn();
    const debounced = debounce(fn, 100);

    debounced('a', 'b', 'c');
    vi.advanceTimersByTime(100);

    expect(fn).toHaveBeenCalledWith('a', 'b', 'c');
  });
});

describe('throttle', () => {
  beforeEach(() => {
    vi.useFakeTimers();
  });

  afterEach(() => {
    vi.useRealTimers();
  });

  it('calls function immediately on first call', () => {
    const fn = vi.fn();
    const throttled = throttle(fn, 300);

    throttled('first');
    expect(fn).toHaveBeenCalledOnce();
    expect(fn).toHaveBeenCalledWith('first');
  });

  it('ignores calls within the limit period', () => {
    const fn = vi.fn();
    const throttled = throttle(fn, 300);

    throttled('first');
    throttled('second'); // ignored
    throttled('third');  // ignored

    expect(fn).toHaveBeenCalledOnce();
  });

  it('allows call after limit period expires', () => {
    const fn = vi.fn();
    const throttled = throttle(fn, 300);

    throttled('first');
    vi.advanceTimersByTime(300);
    throttled('second');

    expect(fn).toHaveBeenCalledTimes(2);
    expect(fn).toHaveBeenNthCalledWith(1, 'first');
    expect(fn).toHaveBeenNthCalledWith(2, 'second');
  });
});
