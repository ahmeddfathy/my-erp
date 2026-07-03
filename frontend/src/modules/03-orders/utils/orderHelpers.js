import { STATUS_FILTER_TABS } from '../ordersConstants';

export const getStatusFilterStatuses = (filterKey) => {
  const tab = STATUS_FILTER_TABS.find(item => item.key === filterKey);
  return tab?.statuses ?? (filterKey ? [filterKey] : []);
};

export const getOrderItemsSummary = (items = []) => {
  if (!Array.isArray(items) || items.length === 0) return [];

  return items.slice(0, 3).map((item) => {
    const productName = item?.variant?.product?.name || item?.product_name || item?.name || 'منتج';
    const variantParts = [
      item?.variant?.color?.name,
      item?.variant?.size?.name,
    ].filter(Boolean);
    const qty = Number(item?.qty || 0);
    const suffix = qty > 0 ? ` x${qty}` : '';

    return `${productName}${variantParts.length ? ` - ${variantParts.join(' / ')}` : ''}${suffix}`;
  });
};
