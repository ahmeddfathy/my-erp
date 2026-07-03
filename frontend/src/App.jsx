import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom';
import { AuthProvider, useAuth } from './modules/01-foundation/app-shell-auth/AuthContext';
import AppShell from './modules/01-foundation/app-shell-auth/AppShell';
import LoginScreen from './modules/01-foundation/app-shell-auth/LoginScreen';
import DashboardHome from './modules/00-dashboard/DashboardHome';
import UsersManager from './modules/01-foundation/access-control/UsersManager';
import RolesManager from './modules/01-foundation/access-control/RolesManager';
import StoresManager from './modules/01-foundation/stores-integrations/StoresManager';
import ProductsManager from './modules/02-catalog/ProductsManager';
import ColorsSizesManager from './modules/02-catalog/ColorsSizesManager';

import OrdersManager from './modules/03-orders/OrdersManager';
import OrderDetailPage from './modules/03-orders/OrderDetailPage';
import TeamQueueManager from './modules/03-orders/TeamQueueManager';
import InventoryManager from './modules/04-inventory/InventoryManager';
import WarehouseTasksManager from './modules/04-inventory/WarehouseTasksManager';
import ShippingLayout from './modules/05-shipping/ShippingLayout';
import ShippingManager from './modules/05-shipping/ShippingManager';
import ReturnsManager from './modules/06-returns/ReturnsManager';
import AccountingLayout from './modules/07-accounting/AccountingLayout';
import AccountingManager from './modules/07-accounting/AccountingManager';
import CashAccountsManager from './modules/07-accounting/CashAccountsManager';
import WhatsAppTemplatesManager from './modules/09-settings/WhatsAppTemplatesManager';
import SettingsManager from './modules/09-settings/SettingsManager';
// import HRManager from './modules/10-hr/HRManager'; // REMOVED: Simplified to focus on core store operations

import CRMManager from './modules/11-crm/CRMManager';
import FollowupManager from './modules/11-crm/FollowupManager';
import PermGuard from './components/PermGuard';
import ErrorBoundary from './components/ErrorBoundary';
import { ToastProvider } from './components/ToastNotification';
import { ConfirmProvider } from './components/ConfirmDialog';

const INVENTORY_ALLOWED_ROLES = ['admin', 'warehouse_manager'];
const WAREHOUSE_TASKS_ALLOWED_ROLES = ['admin', 'warehouse_manager'];
const STOCK_ITEMS_ALLOWED_ROLES = ['admin', 'warehouse_manager'];

const ProtectedRoute = ({ children }) => {
  const { user, isLoading } = useAuth();
  if (isLoading) return (
    <div style={{ display: 'flex', height: '100vh', justifyContent: 'center', alignItems: 'center', color: 'var(--text-muted)', fontFamily: 'var(--font)' }}>
      جاري التحميل…
    </div>
  );
  if (!user) return <Navigate to="/login" replace />;
  return children;
};

function App() {
  return (
    <AuthProvider>
      <ToastProvider>
        <ConfirmProvider>
          <BrowserRouter>
            <Routes>
              <Route path="/login" element={<LoginScreen />} />

              <Route
                path="/"
                element={
                  <ProtectedRoute>
                    <AppShell />
                  </ProtectedRoute>
                }
              >
                <Route index element={<DashboardHome />} />
                <Route path="users" element={<PermGuard perms="users.view"><UsersManager /></PermGuard>} />
                <Route path="roles" element={<PermGuard perms="roles.view"><RolesManager /></PermGuard>} />
                <Route path="stores" element={<PermGuard perms="stores.manage"><StoresManager /></PermGuard>} />

                <Route path="catalog" element={<ErrorBoundary><PermGuard perms="catalog.manage"><ProductsManager /></PermGuard></ErrorBoundary>} />
                <Route path="catalog/attributes" element={<ErrorBoundary><PermGuard perms="catalog.manage"><ColorsSizesManager /></PermGuard></ErrorBoundary>} />


                <Route path="orders" element={<ErrorBoundary><PermGuard perms={['orders.view_all', 'orders.view_own']}><OrdersManager /></PermGuard></ErrorBoundary>} />
                <Route path="orders/:id" element={<ErrorBoundary><PermGuard perms={['orders.view_all', 'orders.view_own']}><OrderDetailPage /></PermGuard></ErrorBoundary>} />
                <Route path="team-queue" element={<ErrorBoundary><PermGuard perms={['orders.assign', 'orders.confirm']}><TeamQueueManager /></PermGuard></ErrorBoundary>} />

                <Route path="inventory" element={<ErrorBoundary><PermGuard perms="inventory.view" allowRoles={INVENTORY_ALLOWED_ROLES}><InventoryManager /></PermGuard></ErrorBoundary>} />
                <Route path="warehouse-tasks" element={<ErrorBoundary><PermGuard perms="warehouse.view" allowRoles={WAREHOUSE_TASKS_ALLOWED_ROLES}><WarehouseTasksManager /></PermGuard></ErrorBoundary>} />


                <Route path="shipping" element={<ErrorBoundary><PermGuard perms={['shipping.view', 'shipping.manage']}><ShippingLayout /></PermGuard></ErrorBoundary>}>
                  <Route index element={<ShippingManager />} />
                </Route>

                <Route path="returns" element={<ErrorBoundary><PermGuard perms="returns.view"><ReturnsManager /></PermGuard></ErrorBoundary>} />

                <Route path="accounting" element={<ErrorBoundary><PermGuard perms="accounting.view"><AccountingLayout /></PermGuard></ErrorBoundary>}>
                  <Route index element={<AccountingManager />} />
                  <Route path="expenses" element={<Navigate to="/accounting" replace />} />
                  <Route path="cash" element={<CashAccountsManager />} />
                </Route>
                <Route path="expenses" element={<Navigate to="/accounting" replace />} />

                <Route path="reports" element={<Navigate to="/" replace />} />

                {/* REMOVED: HR module - Simplified to focus on core store operations */}
                {/* <Route path="hr" element={<ErrorBoundary><PermGuard perms={['hr.view','hr.manage']}><HRManager /></PermGuard></ErrorBoundary>} /> */}

                {/* CRM Module */}
                <Route path="crm" element={<ErrorBoundary><PermGuard perms={['crm.view','crm.manage']}><CRMManager /></PermGuard></ErrorBoundary>} />
                <Route path="crm/followups" element={<ErrorBoundary><PermGuard perms={['crm.view','crm.manage']}><FollowupManager /></PermGuard></ErrorBoundary>} />

                <Route path="whatsapp-templates" element={<ErrorBoundary><PermGuard perms="templates.manage"><WhatsAppTemplatesManager /></PermGuard></ErrorBoundary>} />
                <Route path="settings" element={<ErrorBoundary><PermGuard perms="settings.manage"><SettingsManager /></PermGuard></ErrorBoundary>} />
              </Route>

              <Route path="*" element={<Navigate to="/" replace />} />
            </Routes>
          </BrowserRouter>
        </ConfirmProvider>
      </ToastProvider>
    </AuthProvider>
  );
}

export default App;
