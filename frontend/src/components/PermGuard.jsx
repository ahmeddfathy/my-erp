import React from 'react';
import { useAuth } from '../modules/01-foundation/app-shell-auth/AuthContext';

/**
 * Renders children only if user has at least one of the given permissions.
 * Props:
 *   perms  — string | string[]
 *   allowRoles — optional string | string[] (role whitelist)
 *   denyRoles  — optional string | string[] (role blacklist)
 *   fallback — optional ReactNode shown when access denied (default: locked card)
 */
const PermGuard = ({ perms, allowRoles, denyRoles, fallback, children }) => {
  const { hasAnyPermission, hasRole } = useAuth();
  const list = Array.isArray(perms) ? perms : [perms];

  const allowList = Array.isArray(allowRoles) ? allowRoles : (allowRoles ? [allowRoles] : []);
  const denyList  = Array.isArray(denyRoles) ? denyRoles : (denyRoles ? [denyRoles] : []);

  const roleAllowedByWhitelist = allowList.length === 0 || hasRole(allowList);
  const roleDeniedByBlacklist = denyList.length > 0 && hasRole(denyList);
  const allowed = roleAllowedByWhitelist && !roleDeniedByBlacklist && hasAnyPermission(...list);

  if (allowed) return children;

  if (fallback !== undefined) return fallback;

  return (
    <div className="card" style={{ textAlign: 'center', padding: '56px 24px', color: 'var(--text-muted)' }}>
      <div style={{ fontSize: '36px', marginBottom: '12px' }}>🔒</div>
      <h3 style={{ margin: '0 0 8px', color: 'var(--text)' }}>Access Denied</h3>
      <p style={{ margin: 0, fontSize: '13px' }}>You don't have permission to view this page.</p>
    </div>
  );
};

export default PermGuard;
