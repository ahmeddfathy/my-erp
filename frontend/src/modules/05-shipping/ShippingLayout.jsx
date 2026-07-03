import React from 'react';
import { Outlet } from 'react-router-dom';
import './shipping.css';

/**
 * Shell for shipping routes. The `shipping-scope` class tones down global
 * table/button hovers inside this module (same idea as accounting-scope).
 */
export default function ShippingLayout() {
  return (
    <div className="shipping-scope">
      <Outlet />
    </div>
  );
}
