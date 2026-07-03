import React, { useState, useEffect, useCallback, useMemo } from 'react';
import api from '../../config/api';
import { useAuth } from '../01-foundation/app-shell-auth/AuthContext';

import PageNavbar from '../../components/PageNavbar';
import StatCard from '../../components/StatCard';
import Pagination from '../../components/Pagination';
import DebouncedSearch from '../../components/DebouncedSearch';
import LazyChart from '../../components/LazyChart';
import { EMOJIS } from '../../utils/emojis';
import { cacheManager } from '../../utils/cache';

import {
  ShoppingCart, Plus, Search, RefreshCw, Filter, LayoutGrid, List
} from 'lucide-react';

/**
 * Optimized Orders Manager
 * - Pagination for large datasets
 * - Debounced search
 * - Lazy loading for charts
 * - Caching for API responses
 */
const OrdersManagerOptimized = () => {
  const { hasPermission } = useAuth();
  const [view, setView] = useState('list'); // 'list' or 'kanban'
  const [page, setPage] = useState(1);
  const [search, setSearch] = useState('');
  const [orders, setOrders] = useState([]);
  const [total, setTotal] = useState(0);
  const [loading, setLoading] = useState(false);
  const [stats, setStats] = useState(null);
  const [filter, setFilter] = useState('all');

  const itemsPerPage = 20;

  // Fetch orders with pagination
  const fetchOrders = useCallback(async (pageNum, searchQuery, filterType) => {
    setLoading(true);
    try {
      const cacheKey = cacheManager.generateKey('/orders', {
        page: pageNum,
        search: searchQuery,
        filter: filterType,
        limit: itemsPerPage,
      });

      // Check cache first
      const cached = cacheManager.get(cacheKey);
      if (cached) {
        setOrders(cached.orders);
        setTotal(cached.total);
        setLoading(false);
        return;
      }

      // Fetch from API
      const params = new URLSearchParams({
        page: pageNum,
        limit: itemsPerPage,
      });

      if (searchQuery) params.append('search', searchQuery);
      if (filterType !== 'all') params.append('status', filterType);

      const response = await api.get(`/orders?${params}`);
      const data = {
        orders: response.data.data || [],
        total: response.data.total || 0,
      };

      // Cache the result
      cacheManager.set(cacheKey, data, 5 * 60 * 1000); // 5 minutes

      setOrders(data.orders);
      setTotal(data.total);
    } catch (error) {
      console.error('Failed to fetch orders:', error);
      setOrders([]);
    } finally {
      setLoading(false);
    }
  }, []);

  // Fetch stats
  const fetchStats = useCallback(async () => {
    try {
      const cacheKey = cacheManager.generateKey('/orders/stats');
      const cached = cacheManager.get(cacheKey);

      if (cached) {
        setStats(cached);
        return;
      }

      const response = await api.get('/orders/stats');
      cacheManager.set(cacheKey, response.data, 10 * 60 * 1000); // 10 minutes
      setStats(response.data);
    } catch (error) {
      console.error('Failed to fetch stats:', error);
    }
  }, []);

  // Initial load
  useEffect(() => {
    fetchOrders(page, search, filter);
    fetchStats();
  }, [page, search, filter, fetchOrders, fetchStats]);

  // Handle search
  const handleSearch = useCallback((value) => {
    setSearch(value);
    setPage(1); // Reset to first page
  }, []);

  // Handle filter
  const handleFilter = useCallback((filterType) => {
    setFilter(filterType);
    setPage(1); // Reset to first page
  }, []);

  // Handle refresh
  const handleRefresh = useCallback(() => {
    cacheManager.clearByPattern('/orders');
    fetchOrders(page, search, filter);
    fetchStats();
  }, [page, search, filter, fetchOrders, fetchStats]);

  // Calculate total pages
  const totalPages = Math.ceil(total / itemsPerPage);

  return (
    <div style={{ 
      maxWidth: '100%', 
      overflow: 'hidden',
      width: '100%'
    }}>
      {/* Page Header */}
      <PageNavbar
        title={`${EMOJIS.orders} الطلبات`}
        subtitle={`إدارة الطلبات والشحنات`}
        actions={
          <div style={{ display: 'flex', gap: '8px' }}>
            <button
              onClick={handleRefresh}
              disabled={loading}
              className="btn btn-secondary"
              style={{ fontSize: '13px', gap: '6px' }}
            >
              <RefreshCw size={14} /> تحديث
            </button>
            {hasPermission('orders.create') && (
              <button className="btn btn-primary" style={{ fontSize: '13px', gap: '6px' }}>
                <Plus size={14} /> طلب جديد
              </button>
            )}
          </div>
        }
      />

      {/* Stats */}
      {stats && (
        <div className="kpi-grid">
          <StatCard
            label="إجمالي الطلبات"
            value={stats.total_orders}
            color="#4338ca"
            bg="#eef2ff"
            icon={<ShoppingCart size={18} />}
          />
          <StatCard
            label="قيد الانتظار"
            value={stats.pending_orders}
            color="#f59e0b"
            bg="#fef3c7"
            icon={<span>{EMOJIS.pending}</span>}
          />
          <StatCard
            label="مسلمة"
            value={stats.delivered_orders}
            color="#10b981"
            bg="#d1fae5"
            icon={<span>{EMOJIS.delivered}</span>}
          />
        </div>
      )}

      {/* Filters & Search */}
      <div className="card" style={{ padding: '20px', marginBottom: '20px' }}>
        <div style={{
          display: 'grid',
          gridTemplateColumns: '1fr auto auto',
          gap: '16px',
          alignItems: 'end',
        }}>
          {/* Search */}
          <DebouncedSearch
            placeholder="ابحث عن رقم الطلب أو العميل..."
            onSearch={handleSearch}
            debounceMs={500}
            loading={loading}
          />

          {/* Filter */}
          <select
            value={filter}
            onChange={(e) => handleFilter(e.target.value)}
            disabled={loading}
            className="input-field"
            style={{ margin: 0, width: '150px' }}
          >
            <option value="all">جميع الحالات</option>
            <option value="new">جديد</option>
            <option value="confirmed">مؤكد</option>
            <option value="preparing">قيد التجهيز</option>
            <option value="delivered">مسلم</option>
          </select>

          {/* View Toggle */}
          <div style={{ display: 'flex', gap: '8px' }}>
            <button
              onClick={() => setView('list')}
              className={`btn ${view === 'list' ? 'btn-primary' : 'btn-secondary'}`}
              style={{ padding: '10px' }}
            >
              <List size={16} />
            </button>
            <button
              onClick={() => setView('kanban')}
              className={`btn ${view === 'kanban' ? 'btn-primary' : 'btn-secondary'}`}
              style={{ padding: '10px' }}
            >
              <LayoutGrid size={16} />
            </button>
          </div>
        </div>
      </div>

      {/* Orders Table */}
      {view === 'list' && (
        <div className="card" style={{ padding: 0, overflow: 'hidden', width: '100%' }}>
          <div className="table-wrapper" style={{ overflowX: 'auto', maxWidth: '100%' }}>
            <table style={{ width: '100%', tableLayout: 'auto' }}>
              <thead>
                <tr>
                  <th style={{ minWidth: '100px' }}>رقم الطلب</th>
                  <th style={{ minWidth: '120px' }}>العميل</th>
                  <th style={{ minWidth: '80px' }}>الحالة</th>
                  <th style={{ minWidth: '100px' }}>المبلغ</th>
                  <th style={{ minWidth: '100px' }}>التاريخ</th>
                  <th style={{ minWidth: '80px' }}>الإجراءات</th>
                </tr>
              </thead>
              <tbody>
                {loading && (
                  <tr>
                    <td colSpan="6" style={{ textAlign: 'center', padding: '40px' }}>
                      <div className="skeleton" style={{ height: '20px' }} />
                    </td>
                  </tr>
                )}
                {!loading && orders.length === 0 && (
                  <tr>
                    <td colSpan="6" style={{ textAlign: 'center', padding: '40px', color: 'var(--text-muted)' }}>
                      {EMOJIS.search} لا توجد طلبات
                    </td>
                  </tr>
                )}
                {orders.map((order) => (
                  <tr key={order.id}>
                    <td style={{ fontFamily: 'monospace', fontWeight: 700, color: 'var(--primary)', whiteSpace: 'nowrap' }}>
                      {order.order_number}
                    </td>
                    <td style={{ maxWidth: '150px', overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' }}>
                      {order.customer_name}
                    </td>
                    <td>
                      <span className="badge badge-info" style={{ whiteSpace: 'nowrap' }}>
                        {order.status}
                      </span>
                    </td>
                    <td style={{ fontWeight: 700, color: '#16a34a', whiteSpace: 'nowrap' }}>
                      {parseFloat(order.remaining_amount || 0).toLocaleString()} EGP
                    </td>
                    <td style={{ fontSize: '12px', color: 'var(--text-muted)', whiteSpace: 'nowrap' }}>
                      {new Date(order.created_at).toLocaleDateString('ar-EG')}
                    </td>
                    <td>
                      <button className="btn btn-ghost" style={{ fontSize: '12px', padding: '6px 12px', whiteSpace: 'nowrap' }}>
                        عرض
                      </button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          {/* Pagination */}
          <Pagination
            currentPage={page}
            totalPages={totalPages}
            onPageChange={setPage}
            totalItems={total}
            itemsPerPage={itemsPerPage}
            loading={loading}
          />
        </div>
      )}

      {/* Lazy loaded charts */}
      <div style={{ 
        display: 'grid', 
        gridTemplateColumns: 'repeat(auto-fit, minmax(300px, 1fr))', 
        gap: '20px', 
        marginTop: '20px',
        width: '100%',
        maxWidth: '100%'
      }}>
        <LazyChart height={300}>
          <div className="card" style={{ height: '300px', display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
            <p style={{ color: 'var(--text-muted)' }}>📊 رسم بياني للطلبات</p>
          </div>
        </LazyChart>
        <LazyChart height={300}>
          <div className="card" style={{ height: '300px', display: 'flex', alignItems: 'center', justifyContent: 'center' }}>
            <p style={{ color: 'var(--text-muted)' }}>📈 رسم بياني للإيرادات</p>
          </div>
        </LazyChart>
      </div>
    </div>
  );
};

export default OrdersManagerOptimized;
