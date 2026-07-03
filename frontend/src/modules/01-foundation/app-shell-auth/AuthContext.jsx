import React, { createContext, useState, useEffect, useCallback, useContext } from 'react';
import api from '../../../config/api';

export const AuthContext = createContext(null);

/* ─── Provider ──────────────────────────────────────────────────────────────── */
export const AuthProvider = ({ children }) => {
  const [user,      setUser]      = useState(null);
  const [isLoading, setIsLoading] = useState(true);

  /* Restore session on mount */
  useEffect(() => {
    const restore = async () => {
      const token = localStorage.getItem('access_token');
      if (!token) { setIsLoading(false); return; }
      try {
        const res = await api.get('/user');
        setUser(res.data);
      } catch {
        localStorage.removeItem('access_token');
      } finally {
        setIsLoading(false);
      }
    };
    restore();
  }, []);

  /* Login */
  const login = async (email, password) => {
    const res = await api.post('/login', { email, password });
    if (res.data.token) {
      localStorage.setItem('access_token', res.data.token);
      setUser(res.data.user);
    }
    return res.data;
  };

  /* Logout */
  const logout = useCallback(() => {
    api.post('/logout').catch(() => {});
    localStorage.removeItem('access_token');
    setUser(null);
  }, []);

  /* Permission check — single perm */
  const hasPermission = useCallback((perm) => {
    if (!user) return false;
    return (user.all_permissions ?? []).includes(perm);
  }, [user]);

  /* Permission check — any of multiple perms */
  const hasAnyPermission = useCallback((...perms) => {
    if (!user) return false;
    const all = user.all_permissions ?? [];
    return perms.flat().some(p => all.includes(p));
  }, [user]);

  /* Role check */
  const hasRole = useCallback((...roles) => {
    if (!user) return false;
    const userRoles = user.roles?.map(r => r.name.toLowerCase()) ?? [];
    return roles.flat().some(r => userRoles.includes(r.toLowerCase()));
  }, [user]);

  const isManager    = hasRole('admin', 'super-admin');
  const isAdmin      = hasRole('admin', 'super-admin');

  /* Any Role check */
  const hasAnyRole = useCallback((...roles) => {
    return hasRole(roles.flat());
  }, [hasRole]);

  return (
    <AuthContext.Provider value={{
      user,
      isLoading,
      login,
      logout,
      hasPermission,
      hasAnyPermission,
      hasRole,
      hasAnyRole,
      isAdmin,
      isManager,
    }}>
      {children}
    </AuthContext.Provider>
  );
};

/* ─── Hook ──────────────────────────────────────────────────────────────────── */
export const useAuth = () => {
  const ctx = useContext(AuthContext);
  if (!ctx) throw new Error('useAuth must be used inside <AuthProvider>');
  return ctx;
};
