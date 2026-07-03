import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { render, screen, waitFor, act } from '@testing-library/react';
import { AuthProvider, useAuth } from './AuthContext.jsx';

// Mock the api module
vi.mock('../../../config/api.js', () => ({
  default: {
    get: vi.fn(),
    post: vi.fn(),
    interceptors: {
      request: { use: vi.fn() },
      response: { use: vi.fn() },
    },
  },
}));

import api from '../../../config/api.js';

// Test component that exposes auth context values
const TestConsumer = ({ onRender }) => {
  const auth = useAuth();
  onRender?.(auth);
  return (
    <div>
      <span data-testid="user">{auth.user ? auth.user.name : 'no-user'}</span>
      <span data-testid="loading">{auth.isLoading ? 'loading' : 'ready'}</span>
    </div>
  );
};

describe('AuthContext', () => {
  beforeEach(() => {
    localStorage.clear();
    vi.clearAllMocks();
  });

  // ── Initial State ──────────────────────────────────────────────────────────

  describe('Initial State', () => {
    it('starts with no user when no token in localStorage', async () => {
      api.get.mockRejectedValue(new Error('No token'));

      render(
        <AuthProvider>
          <TestConsumer />
        </AuthProvider>
      );

      await waitFor(() => {
        expect(screen.getByTestId('loading').textContent).toBe('ready');
      });

      expect(screen.getByTestId('user').textContent).toBe('no-user');
    });

    it('restores user from token in localStorage', async () => {
      localStorage.setItem('access_token', 'valid-token');

      api.get.mockResolvedValue({
        data: {
          id: 1,
          name: 'Admin User',
          email: 'admin@test.com',
          roles: [{ name: 'admin' }],
          all_permissions: ['orders.view_all'],
        },
      });

      render(
        <AuthProvider>
          <TestConsumer />
        </AuthProvider>
      );

      await waitFor(() => {
        expect(screen.getByTestId('user').textContent).toBe('Admin User');
      });
    });

    it('clears token when restore fails', async () => {
      localStorage.setItem('access_token', 'expired-token');
      api.get.mockRejectedValue({ response: { status: 401 } });

      render(
        <AuthProvider>
          <TestConsumer />
        </AuthProvider>
      );

      await waitFor(() => {
        expect(screen.getByTestId('loading').textContent).toBe('ready');
      });

      expect(localStorage.getItem('access_token')).toBeNull();
    });
  });

  // ── Login ──────────────────────────────────────────────────────────────────

  describe('login()', () => {
    it('stores token and sets user on successful login', async () => {
      api.get.mockRejectedValue(new Error('no token'));
      api.post.mockResolvedValue({
        data: {
          token: 'new-token-123',
          user: { id: 1, name: 'Admin', email: 'admin@test.com' },
        },
      });

      let authRef;
      render(
        <AuthProvider>
          <TestConsumer onRender={(auth) => { authRef = auth; }} />
        </AuthProvider>
      );

      await waitFor(() => {
        expect(screen.getByTestId('loading').textContent).toBe('ready');
      });

      await act(async () => {
        await authRef.login('admin@test.com', 'password');
      });

      expect(localStorage.getItem('access_token')).toBe('new-token-123');
      expect(screen.getByTestId('user').textContent).toBe('Admin');
    });

    it('throws error on failed login', async () => {
      api.get.mockRejectedValue(new Error('no token'));
      api.post.mockRejectedValue({
        response: { status: 401, data: { message: 'Invalid credentials' } },
      });

      let authRef;
      render(
        <AuthProvider>
          <TestConsumer onRender={(auth) => { authRef = auth; }} />
        </AuthProvider>
      );

      await waitFor(() => {
        expect(screen.getByTestId('loading').textContent).toBe('ready');
      });

      await expect(
        act(async () => authRef.login('wrong@test.com', 'wrong'))
      ).rejects.toBeDefined();

      expect(localStorage.getItem('access_token')).toBeNull();
    });
  });

  // ── Logout ─────────────────────────────────────────────────────────────────

  describe('logout()', () => {
    it('clears token and user on logout', async () => {
      localStorage.setItem('access_token', 'valid-token');
      api.get.mockResolvedValue({
        data: { id: 1, name: 'Admin', roles: [], all_permissions: [] },
      });
      api.post.mockResolvedValue({});

      let authRef;
      render(
        <AuthProvider>
          <TestConsumer onRender={(auth) => { authRef = auth; }} />
        </AuthProvider>
      );

      await waitFor(() => {
        expect(screen.getByTestId('user').textContent).toBe('Admin');
      });

      act(() => authRef.logout());

      await waitFor(() => {
        expect(screen.getByTestId('user').textContent).toBe('no-user');
      });

      expect(localStorage.getItem('access_token')).toBeNull();
    });
  });

  // ── Permission Checks ──────────────────────────────────────────────────────

  describe('hasPermission()', () => {
    it('returns true when user has permission', async () => {
      localStorage.setItem('access_token', 'token');
      api.get.mockResolvedValue({
        data: {
          id: 1,
          name: 'Admin',
          roles: [{ name: 'admin' }],
          all_permissions: ['orders.view_all', 'orders.create'],
        },
      });

      let authRef;
      render(
        <AuthProvider>
          <TestConsumer onRender={(auth) => { authRef = auth; }} />
        </AuthProvider>
      );

      await waitFor(() => {
        expect(screen.getByTestId('user').textContent).toBe('Admin');
      });

      expect(authRef.hasPermission('orders.view_all')).toBe(true);
      expect(authRef.hasPermission('orders.create')).toBe(true);
    });

    it('returns false when user lacks permission', async () => {
      localStorage.setItem('access_token', 'token');
      api.get.mockResolvedValue({
        data: {
          id: 2,
          name: 'Confirmation',
          roles: [{ name: 'confirmation' }],
          all_permissions: ['orders.view_own'],
        },
      });

      let authRef;
      render(
        <AuthProvider>
          <TestConsumer onRender={(auth) => { authRef = auth; }} />
        </AuthProvider>
      );

      await waitFor(() => {
        expect(screen.getByTestId('user').textContent).toBe('Confirmation');
      });

      expect(authRef.hasPermission('orders.view_all')).toBe(false);
      expect(authRef.hasPermission('users.delete')).toBe(false);
    });

    it('returns false when no user is logged in', async () => {
      api.get.mockRejectedValue(new Error('no token'));

      let authRef;
      render(
        <AuthProvider>
          <TestConsumer onRender={(auth) => { authRef = auth; }} />
        </AuthProvider>
      );

      await waitFor(() => {
        expect(screen.getByTestId('loading').textContent).toBe('ready');
      });

      expect(authRef.hasPermission('orders.view_all')).toBe(false);
    });
  });

  // ── Role Checks ────────────────────────────────────────────────────────────

  describe('hasRole()', () => {
    it('returns true for matching role', async () => {
      localStorage.setItem('access_token', 'token');
      api.get.mockResolvedValue({
        data: {
          id: 1,
          name: 'Admin',
          roles: [{ name: 'admin' }],
          all_permissions: [],
        },
      });

      let authRef;
      render(
        <AuthProvider>
          <TestConsumer onRender={(auth) => { authRef = auth; }} />
        </AuthProvider>
      );

      await waitFor(() => {
        expect(screen.getByTestId('user').textContent).toBe('Admin');
      });

      expect(authRef.hasRole('admin')).toBe(true);
      expect(authRef.isAdmin).toBe(true);
    });

    it('returns false for non-matching role', async () => {
      localStorage.setItem('access_token', 'token');
      api.get.mockResolvedValue({
        data: {
          id: 2,
          name: 'Confirmation',
          roles: [{ name: 'confirmation' }],
          all_permissions: [],
        },
      });

      let authRef;
      render(
        <AuthProvider>
          <TestConsumer onRender={(auth) => { authRef = auth; }} />
        </AuthProvider>
      );

      await waitFor(() => {
        expect(screen.getByTestId('user').textContent).toBe('Confirmation');
      });

      expect(authRef.hasRole('admin')).toBe(false);
      expect(authRef.isAdmin).toBe(false);
    });
  });

  // ── useAuth Hook ───────────────────────────────────────────────────────────

  describe('useAuth hook', () => {
    it('throws when used outside AuthProvider', () => {
      // Suppress console.error for this test
      const consoleSpy = vi.spyOn(console, 'error').mockImplementation(() => {});

      expect(() => {
        render(<TestConsumer />);
      }).toThrow('useAuth must be used inside <AuthProvider>');

      consoleSpy.mockRestore();
    });
  });
});
