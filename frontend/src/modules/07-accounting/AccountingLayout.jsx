import React from 'react';
import { Outlet } from 'react-router-dom';
import './accounting.css';

/**
 * Shell for nested accounting routes (/accounting, /accounting/expenses, /accounting/cash).
 * The `accounting-scope` class disables hover effects for this module only.
 */
export default function AccountingLayout() {
  return (
    <div className="accounting-scope">
      <Outlet />
    </div>
  );
}
