import React from 'react';
import { Box, Zap, Building2 } from 'lucide-react';

export const STATUS_STYLE = {
  created:          { bg: '#E3F2FD', col: '#1565C0', label: 'جديد' },
  in_transit:       { bg: '#E1F5FE', col: '#0277BD', label: 'قيد التنفيذ' },
  out_for_delivery: { bg: '#FFF3E0', col: '#E65100', label: 'متجه للعميل' },
  delivered:        { bg: '#E8F5E9', col: '#2D6A4F', label: 'تم التسليم' },
  returned:         { bg: '#FCE4EC', col: '#880E4F', label: 'مرتجع' },
  failed:           { bg: '#FFEBEE', col: '#C62828', label: 'فشل' },
  exception:        { bg: '#FFFBEB', col: '#D97706', label: 'في انتظار متابعتك' },
  collected:        { bg: '#E8F5E9', col: '#1B5E20', label: 'تم التحصيل' },
  exchange:         { bg: '#F3E5F5', col: '#6A1B9A', label: 'استبدال' },
};

export const ORDER_STATUS_LABELS = {
  new: 'جديد',
  confirmed: 'تم التأكيد',
  duplicate: 'مكرر',
  cancelled_before_shipping: 'ملغي قبل الشحن',
  postponed_by_customer: 'مؤجل',
  on_hold: 'قيد الانتظار',
  reserved_confirmed: 'محجوز مؤكد',
  preparing: 'قيد التجهيز',
  ready_for_shipping: 'جاهز للشحن',
  shipment_created: 'بوليصة منشأة',
  shipped: 'تم الشحن',
  delivered: 'تم التسليم',
  exchanged: 'تم الاستبدال',
  refunded: 'تم الاسترجاع',
  returned: 'مرتجع'
};

export const ORDER_STATUS_COLORS = {
  new: '#4338ca', confirmed: '#16a34a', duplicate: '#64748b',
  cancelled_before_shipping: '#dc2626', postponed_by_customer: '#ea580c',
  on_hold: '#a16207', reserved_confirmed: '#7c3aed', preparing: '#d97706',
  ready_for_shipping: '#0891b2', shipment_created: '#0e7490',
  shipped: '#7c3aed', delivered: '#059669',
  exchanged: '#9333ea', refunded: '#e11d48',
  returned: '#991b1b',
};

export const GOVERNORATES = [
  'القاهرة', 'الجيزة', 'الإسكندرية', 'المنصورة', 'طنطا', 'أسيوط',
  'الإسماعيلية', 'بورسعيد', 'السويس', 'الأقصر', 'أسوان', 'الدقهلية',
  'الشرقية', 'الغربية', 'المنوفية', 'البحيرة', 'كفر الشيخ', 'دمياط',
  'بني سويف', 'الفيوم', 'المنيا', 'سوهاج', 'قنا', 'الوادي الجديد',
  'مطروح', 'شمال سيناء', 'جنوب سيناء', 'البحر الأحمر', 'السادات',
];

/** Must match Bosta API — backend BostaService::PACKAGE_TYPES */
export const BOSTA_PACKAGE_TYPES = [
  { value: 'Parcel', label: 'طرد (Parcel)' },
  { value: 'Document', label: 'مستندات (Document)' },
  { value: 'Small', label: 'صغير (Small)' },
  { value: 'Medium', label: 'متوسط (Medium)' },
  { value: 'Large', label: 'كبير (Large)' },
  { value: 'Light Bulky', label: 'حجم ضخم خفيف' },
  { value: 'Heavy Bulky', label: 'حجم ضخم ثقيل' },
];

export const TABS = [
  { key: 'shipments', label: 'الشحنات', icon: <Box size={16} /> },
  { key: 'ready', label: 'بانتظار الشحن', icon: <Zap size={16} /> },
  { key: 'companies', label: 'الشركات', icon: <Building2 size={16} /> },
];

export const OVL = { position: 'fixed', inset: 0, backgroundColor: 'rgba(0,0,0,0.5)', display: 'flex', alignItems: 'center', justifyContent: 'center', zIndex: 1000 };
export const MDL = { backgroundColor: '#fff', borderRadius: '12px', padding: '28px', width: '500px', maxHeight: '90vh', overflowY: 'auto', boxShadow: '0 20px 60px rgba(0,0,0,0.2)' };
export const LBL = { fontSize: '12px', fontWeight: 600, display: 'block', marginBottom: '4px', color: '#444' };
export const ERR = { backgroundColor: '#FFF0F0', border: '1px solid #FFCDD2', borderRadius: '6px', padding: '10px 14px', marginBottom: '16px', color: '#C62828', fontSize: '14px' };
export const SUCC = { backgroundColor: '#f0fdf4', border: '1px solid #bbf7d0', borderRadius: '6px', padding: '10px 14px', marginBottom: '16px', color: '#15803d', fontSize: '14px', fontWeight: 700 };

