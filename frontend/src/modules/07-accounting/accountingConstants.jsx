import React from 'react';
import {
  Home, Briefcase, Megaphone, Truck, Package, Building2, MoreHorizontal,
  DollarSign, Monitor, Activity, Wrench, Circle, ShoppingCart, Users
} from 'lucide-react';

export const NEW_EXPENSE_SUB_CATEGORY = '__new_sub_category__';

export const EXP_ICONS = {
  home: <Home size={16} />, briefcase: <Briefcase size={16} />, megaphone: <Megaphone size={16} />,
  truck: <Truck size={16} />, package: <Package size={16} />, building: <Building2 size={16} />,
  more: <MoreHorizontal size={16} />, dollar: <DollarSign size={16} />, monitor: <Monitor size={16} />,
  activity: <Activity size={16} />, tool: <Wrench size={16} />, circle: <Circle size={16} />,
  shoppingCart: <ShoppingCart size={16} />, users: <Users size={16} />,
};

export const EXP_COLORS = ['#0284c7','#16a34a','#dc2626','#ea580c','#d97706','#7c3aed','#c026d3','#475569','#0f766e','#b91c1c'];

export const EXP_CAT_EMPTY = { name: '', color: '#0284c7', icon: 'circle', requires_product: false, allocation_method: 'equal', is_salary: false };

export const VALID_TABS = ['revenue', 'expenses', 'collections', 'refunds', 'campaigns', 'profitability'];

// Style constants
export const OVL = { position: 'fixed', inset: 0, backgroundColor: 'rgba(0,0,0,0.5)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 1000 };
export const MDL = { backgroundColor: '#fff', borderRadius: '12px', padding: '28px', width: '520px', maxHeight: '90vh', overflowY: 'auto', boxShadow: '0 20px 60px rgba(0,0,0,0.2)' };
export const LBL = { fontSize: '12px', fontWeight: 600, display: 'block', marginBottom: '4px', marginTop: '12px', color: '#444' };
export const ERR = { backgroundColor: '#FFF0F0', border: '1px solid #FFCDD2', borderRadius: '6px', padding: '10px 14px', marginBottom: '16px', color: '#C62828', fontSize: '14px' };
