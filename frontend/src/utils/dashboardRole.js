/** Role name for dashboard / profile: explicit primary from API, else first assigned role. */
export function dashboardRoleDisplayName(user) {
  if (!user) return '';
  if (user.dashboard_role) return user.dashboard_role;
  return user.roles?.[0]?.name || '';
}
