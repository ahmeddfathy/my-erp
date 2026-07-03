<?php

use App\Modules\Foundation\AccessControl\Controllers\UserController;
use App\Modules\Foundation\StoresIntegrations\Controllers\WooCommerceWebhookController;
use App\Modules\Foundation\StoresIntegrations\Controllers\StoreController;
use App\Modules\Accounting\Controllers\ProfitAnalysisController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [\App\Modules\Foundation\AccessControl\Controllers\AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('webhooks/woocommerce/orders', [WooCommerceWebhookController::class, 'handle']);
Route::post('webhooks/bosta/status', [\App\Modules\Shipping\Controllers\BostaWebhookController::class, 'handle']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [\App\Modules\Foundation\AccessControl\Controllers\AuthController::class, 'logout']);
    Route::post('/change-password', [\App\Modules\Foundation\AccessControl\Controllers\AuthController::class, 'changePassword']);

    // 🔴 Real-Time: Reverb private channel authentication
    // Echo sends Bearer token in Authorization header — Sanctum validates it
    Route::post('/broadcasting/auth', function (\Illuminate\Http\Request $request) {
        return \Illuminate\Support\Facades\Broadcast::auth($request);
    });

    Route::middleware('permission:reports.view|reports.financial|orders.assign|warehouse.reports|accounting.view|orders.create|orders.confirm|shipping.view')->group(function () {
        Route::get('/dashboard/stats', [\App\Modules\Foundation\Dashboard\Controllers\DashboardController::class, 'stats']);
    });
    Route::get('/user', function (Request $request) {
        $user = $request->user()->load('roles');
        $user->all_permissions = $user->getAllPermissions()->pluck('name');

        return $user->withApiRoleMetadata();
    });

    // Shared — any authenticated user
    // ── Access Control (users.view / roles.view / stores.manage) ─────────────
    Route::middleware('permission:users.view')->group(function () {
        Route::get('users-list', function () {
            $users = \App\Models\User::with('roles')->get()->map(fn (\App\Models\User $u) => $u->withApiRoleMetadata());

            return response()->json($users->values());
        });
        Route::get('users', [UserController::class, 'index']);
        Route::get('users/{user}', [UserController::class, 'show']);
    });
    Route::middleware('permission:users.create')->group(function () {
        Route::post('users', [UserController::class, 'store']);
    });
    Route::middleware('permission:users.edit')->group(function () {
        Route::put('users/{user}', [UserController::class, 'update']);
        Route::post('users/{user}/toggle-active', [UserController::class, 'toggleActive']);
    });
    Route::middleware('permission:users.delete')->group(function () {
        Route::delete('users/{user}', [UserController::class, 'destroy']);
    });
    Route::middleware('permission:roles.view')->group(function () {
        Route::get('roles', [\App\Modules\Foundation\AccessControl\Controllers\RoleController::class, 'index']);
        Route::get('roles/{role}', [\App\Modules\Foundation\AccessControl\Controllers\RoleController::class, 'show']);
    });
    Route::middleware('permission:roles.manage')->group(function () {
        Route::post('roles/{role}/permissions', [\App\Modules\Foundation\AccessControl\Controllers\RoleController::class, 'syncPermissions']);
    });

    Route::middleware('permission:stores.manage|orders.create|orders.edit|orders.confirm|catalog.view|procurement.view|procurement.manage|orders.view_all|orders.view_own|accounting.view|accounting.manage')->group(function () {
        Route::get('stores', [StoreController::class, 'index']);
    });

    Route::middleware('permission:stores.manage')->group(function () {
        Route::apiResource('stores', StoreController::class)->except(['index']);
        
        // WooCommerce specific routes
        Route::post('stores/{store}/woocommerce/test', [StoreController::class, 'testWooCommerceConnection']);
        Route::post('stores/{store}/woocommerce/sync-products', [StoreController::class, 'syncWooCommerceProducts']);
        Route::post('stores/{store}/woocommerce/sync-orders', [StoreController::class, 'syncWooCommerceOrders']);
    });

    // ── Catalog (catalog.view / catalog.manage) ───────────────────────────────
    // products read API is also used inside orders/procurement flows
    Route::middleware('permission:catalog.view|orders.create|orders.edit|orders.confirm|procurement.view|procurement.manage|accounting.view|accounting.manage')->group(function () {
        Route::get('products', [\App\Modules\Catalog\Controllers\ProductController::class, 'index']);
        Route::get('products/{product}', [\App\Modules\Catalog\Controllers\ProductController::class, 'show']);
    });
    Route::middleware('permission:catalog.view')->group(function () {
        Route::get('colors', [\App\Modules\Catalog\Controllers\ProductController::class, 'colors']);
        Route::get('sizes', [\App\Modules\Catalog\Controllers\ProductController::class, 'sizes']);
    });
    Route::middleware('permission:catalog.manage')->group(function () {
        Route::post('colors', [\App\Modules\Catalog\Controllers\ProductController::class, 'storeColor']);
        Route::put('colors/{color}', [\App\Modules\Catalog\Controllers\ProductController::class, 'updateColor']);
        Route::delete('colors/{color}', [\App\Modules\Catalog\Controllers\ProductController::class, 'destroyColor']);
        Route::post('sizes', [\App\Modules\Catalog\Controllers\ProductController::class, 'storeSize']);
        Route::put('sizes/{size}', [\App\Modules\Catalog\Controllers\ProductController::class, 'updateSize']);
        Route::delete('sizes/{size}', [\App\Modules\Catalog\Controllers\ProductController::class, 'destroySize']);
        Route::post('products', [\App\Modules\Catalog\Controllers\ProductController::class, 'store']);
        Route::put('products/{product}', [\App\Modules\Catalog\Controllers\ProductController::class, 'update']);
        Route::delete('products/{product}', [\App\Modules\Catalog\Controllers\ProductController::class, 'destroy']);
        Route::post('products/{product}/variants', [\App\Modules\Catalog\Controllers\ProductController::class, 'addVariant']);
        Route::put('products/{product}/variants/{variant}', [\App\Modules\Catalog\Controllers\ProductController::class, 'updateVariant']);
        Route::delete('products/{product}/variants/{variant}', [\App\Modules\Catalog\Controllers\ProductController::class, 'deleteVariant']);
    });



    // ── Orders (orders.view_all | orders.view_own | orders.create …) ──────────
    // Read — anyone with view_all or view_own
    Route::middleware('permission:orders.view_all|orders.view_own')->group(function () {
        Route::get('orders', [\App\Modules\OrdersOperations\Controllers\OrderController::class, 'index']);
        Route::get('orders/on-hold-followups', [\App\Modules\OrdersOperations\Controllers\OrderController::class, 'onHoldFollowups']);
        Route::get('orders/{order}', [\App\Modules\OrdersOperations\Controllers\OrderController::class, 'show']);
        Route::get('orders/{order}/status-log', [\App\Modules\OrdersOperations\Controllers\OrderController::class, 'statusLog']);
    });

    Route::middleware('permission:orders.create')->group(function () {
        Route::post('orders', [\App\Modules\OrdersOperations\Controllers\OrderController::class, 'store']);
    });
    Route::middleware('permission:orders.edit')->group(function () {
        Route::put('orders/{order}', [\App\Modules\OrdersOperations\Controllers\OrderController::class, 'update']);
        Route::post('orders/{order}/items', [\App\Modules\OrdersOperations\Controllers\OrderController::class, 'addItems']);
        Route::delete('orders/{order}/items/{item}', [\App\Modules\OrdersOperations\Controllers\OrderController::class, 'removeItem']);
    });
    Route::middleware('permission:orders.confirm')->group(function () {
        Route::put('orders/{order}/status', [\App\Modules\OrdersOperations\Controllers\OrderController::class, 'updateStatus']);
    });
    Route::middleware('permission:orders.add_notes')->group(function () {
        Route::post('orders/{order}/notes', [\App\Modules\OrdersOperations\Controllers\OrderController::class, 'addNote']);
        Route::delete('orders/{order}/notes/{note}', [\App\Modules\OrdersOperations\Controllers\OrderController::class, 'deleteNote']);
    });
    Route::middleware('permission:orders.assign')->group(function () {
        Route::post('orders/{order}/assign', [\App\Modules\OrdersOperations\Controllers\OrderController::class, 'assign']);
        Route::post('team-operations/assign', [\App\Modules\OrdersOperations\Controllers\TeamOperationsController::class, 'assign']);

        // Smart distribution — split orders among multiple team members
        Route::post('team-operations/distribute', [\App\Modules\OrdersOperations\Controllers\TeamOperationsController::class, 'distribute']);
        Route::get('team-operations/distribution-history', [\App\Modules\OrdersOperations\Controllers\TeamOperationsController::class, 'distributionHistory']);
        Route::get('team-operations/team-load', [\App\Modules\OrdersOperations\Controllers\TeamOperationsController::class, 'teamLoad']);
    });

    // Team operations — mixed permissions
    Route::middleware('permission:orders.view_all|orders.view_own')->group(function () {
        Route::get('team-operations/my-queue', [\App\Modules\OrdersOperations\Controllers\TeamOperationsController::class, 'myQueue']);
        Route::get('team-operations/unassigned-orders', [\App\Modules\OrdersOperations\Controllers\TeamOperationsController::class, 'unassignedOrders']);
    });
    Route::middleware('permission:shipping.view|shipping.manage')->group(function () {
        Route::get('team-operations/ready-for-shipping', [\App\Modules\OrdersOperations\Controllers\TeamOperationsController::class, 'readyForShipping']);
    });

    Route::middleware('permission:orders.confirm')->group(function () {
        Route::post('team-operations/confirm/{order}', [\App\Modules\OrdersOperations\Controllers\TeamOperationsController::class, 'confirmOrder']);
        Route::post('team-operations/claim/{order}', [\App\Modules\OrdersOperations\Controllers\TeamOperationsController::class, 'claimOrder']);
    });
    Route::middleware('permission:warehouse.manage')->group(function () {
        Route::post('team-operations/preparing/{order}', [\App\Modules\OrdersOperations\Controllers\TeamOperationsController::class, 'markPreparing']);
    });
    Route::middleware('permission:orders.follow_up|orders.edit')->group(function () {
        Route::post('team-operations/set-follow-up/{order}', [\App\Modules\OrdersOperations\Controllers\TeamOperationsController::class, 'setFollowUp']);
    });
    Route::middleware('permission:orders.confirm|orders.edit|orders.cancel')->group(function () {
        Route::post('team-operations/duplicate/{order}', [\App\Modules\OrdersOperations\Controllers\TeamOperationsController::class, 'markDuplicate']);
    });
    Route::middleware('permission:orders.cancel')->group(function () {
        Route::post('team-operations/cancel/{order}', [\App\Modules\OrdersOperations\Controllers\TeamOperationsController::class, 'cancelOrder']);
    });

    // ── Inventory (inventory.view / inventory.manage) ─────────────────────────
    Route::middleware(['permission:inventory.view', 'store_scope'])->group(function () {
        Route::get('inventory/balances', [\App\Modules\InventoryWarehouse\Controllers\InventoryController::class, 'balances']);
        Route::get('inventory/movements', [\App\Modules\InventoryWarehouse\Controllers\InventoryController::class, 'movements']);
        Route::get('inventory/warehouses', [\App\Modules\InventoryWarehouse\Controllers\InventoryController::class, 'warehouses']);
        Route::get('inventory/warehouses/{warehouse}', [\App\Modules\InventoryWarehouse\Controllers\InventoryController::class, 'showWarehouse']);
        Route::get('inventory/alerts/low-stock', [\App\Modules\InventoryWarehouse\Controllers\StockAlertController::class, 'lowStock']);
        Route::get('inventory/stock-items', [\App\Modules\InventoryWarehouse\Controllers\StockItemController::class, 'index']);
        Route::get('inventory/stock-items/stats', [\App\Modules\InventoryWarehouse\Controllers\StockItemController::class, 'stats']);
        Route::get('inventory/stock-items/print', [\App\Modules\InventoryWarehouse\Controllers\StockItemController::class, 'printItems']);
        Route::get('inventory/stock-items/by-qr/{qrCode}', [\App\Modules\InventoryWarehouse\Controllers\StockItemController::class, 'showByQr']);
        Route::get('inventory/stock-items/{stockItem}', [\App\Modules\InventoryWarehouse\Controllers\StockItemController::class, 'show']);
    });
    Route::middleware(['permission:inventory.manage', 'store_scope'])->group(function () {
        Route::post('inventory/warehouses', [\App\Modules\InventoryWarehouse\Controllers\InventoryController::class, 'storeWarehouse']);
        Route::put('inventory/warehouses/{warehouse}', [\App\Modules\InventoryWarehouse\Controllers\InventoryController::class, 'updateWarehouse']);
        Route::delete('inventory/warehouses/{warehouse}', [\App\Modules\InventoryWarehouse\Controllers\InventoryController::class, 'destroyWarehouse']);
        Route::post('inventory/adjust', [\App\Modules\InventoryWarehouse\Controllers\InventoryController::class, 'adjust']);
        
        // Returns
        Route::get('returns/order-info', [\App\Modules\InventoryWarehouse\Controllers\ReturnsController::class, 'getOrderInfo']);
        Route::post('returns/process', [\App\Modules\InventoryWarehouse\Controllers\ReturnsController::class, 'processReturn']);
        Route::post('inventory/reservations', [\App\Modules\InventoryWarehouse\Controllers\ReservationController::class, 'reserve']);
        Route::post('inventory/reservations/{id}/release', [\App\Modules\InventoryWarehouse\Controllers\ReservationController::class, 'release']);
        Route::post('inventory/scan', [\App\Modules\InventoryWarehouse\Controllers\ScanController::class, 'scan']);
        Route::put('inventory/alerts/threshold/{stock}', [\App\Modules\InventoryWarehouse\Controllers\StockAlertController::class, 'setThreshold']);
        Route::post('inventory/stock-items/generate', [\App\Modules\InventoryWarehouse\Controllers\StockItemController::class, 'generate']);
        Route::post('inventory/stock-items/mark-printed', [\App\Modules\InventoryWarehouse\Controllers\StockItemController::class, 'markPrinted']);
        Route::post('inventory/stock-items/scan', [\App\Modules\InventoryWarehouse\Controllers\StockItemController::class, 'scan']);
    });

    // ── Warehouse Tasks (warehouse.view / warehouse.manage) ───────────────────
    Route::middleware(['permission:warehouse.view', 'store_scope'])->group(function () {
        Route::get('warehouse/tasks', [\App\Modules\InventoryWarehouse\Controllers\WarehouseTaskController::class, 'index']);
        Route::post('warehouse/tasks/{id}/complete', [\App\Modules\InventoryWarehouse\Controllers\WarehouseTaskController::class, 'complete']);
        Route::post('warehouse/tasks/{id}/cancel-complete', [\App\Modules\InventoryWarehouse\Controllers\WarehouseTaskController::class, 'cancelComplete']);
    });
    Route::middleware(['permission:warehouse.manage', 'store_scope'])->group(function () {
        Route::post('warehouse/tasks/{id}/assign', [\App\Modules\InventoryWarehouse\Controllers\WarehouseTaskController::class, 'assign']);
        Route::post('warehouse/tasks/{id}/unassign', [\App\Modules\InventoryWarehouse\Controllers\WarehouseTaskController::class, 'unassign']);
        Route::get('warehouse/shipments-ready-handoff', [\App\Modules\InventoryWarehouse\Controllers\WarehouseTaskController::class, 'readyForHandoff']);
        Route::post('warehouse/shipments/{shipment}/handoff', [\App\Modules\InventoryWarehouse\Controllers\WarehouseTaskController::class, 'handoffShipment']);
    });

    // ── Shipping (shipping.view / shipping.manage) ────────────────────────────
    Route::middleware('permission:shipping.view')->group(function () {
        Route::get('shipping-companies', [\App\Modules\Shipping\Controllers\ShippingCompanyController::class, 'index']);
        Route::get('shipping-companies/{shipping_company}', [\App\Modules\Shipping\Controllers\ShippingCompanyController::class, 'show']);
        Route::get('shipments', [\App\Modules\Shipping\Controllers\ShipmentController::class, 'index']);
        Route::get('shipments/ready-to-ship', [\App\Modules\Shipping\Controllers\ShipmentController::class, 'readyToShip']);
        Route::get('shipments/export', [\App\Modules\Shipping\Controllers\ShipmentController::class, 'export']);
        Route::match(['get', 'post'], 'shipments/export-ready-bosta', [\App\Modules\Shipping\Controllers\ShipmentController::class, 'exportReadyBosta']);
        Route::get('shipments/{shipment}', [\App\Modules\Shipping\Controllers\ShipmentController::class, 'show']);
        Route::get('shipments/{shipment}/awb-meta', [\App\Modules\Shipping\Controllers\ShipmentController::class, 'awbMeta']);
    });
    Route::middleware('permission:shipping.manage')->group(function () {
        Route::post('shipping-companies', [\App\Modules\Shipping\Controllers\ShippingCompanyController::class, 'store']);
        Route::put('shipping-companies/{shippingCompany}', [\App\Modules\Shipping\Controllers\ShippingCompanyController::class, 'update']);
        Route::delete('shipping-companies/{shippingCompany}', [\App\Modules\Shipping\Controllers\ShippingCompanyController::class, 'destroy']);
        Route::post('shipments', [\App\Modules\Shipping\Controllers\ShipmentController::class, 'store']);
        Route::put('shipments/{shipment}', [\App\Modules\Shipping\Controllers\ShipmentController::class, 'update']);
        Route::post('shipments/bosta-awb', [\App\Modules\Shipping\Controllers\ShipmentController::class, 'bostaAwbPdf']);
        Route::post('shipments/preview', [\App\Modules\Shipping\Controllers\ShipmentController::class, 'previewShipments']);
        Route::post('shipments/bulk-create', [\App\Modules\Shipping\Controllers\ShipmentController::class, 'bulkCreateShipments']);
        Route::post('shipments/bulk-status', [\App\Modules\Shipping\Controllers\ShipmentController::class, 'bulkUpdateStatus']);
        Route::post('shipments/awb-batch', [\App\Modules\Shipping\Controllers\ShipmentController::class, 'awbBatch']);
        Route::put('shipments/{shipment}/status', [\App\Modules\Shipping\Controllers\ShipmentController::class, 'updateStatus']);
        Route::put('shipments/{shipment}/tracking', [\App\Modules\Shipping\Controllers\ShipmentController::class, 'updateTracking']);
        Route::post('shipments/{shipment}/cancel', [\App\Modules\Shipping\Controllers\ShipmentController::class, 'cancel']);
        Route::post('shipments/bulk-cancel', [\App\Modules\Shipping\Controllers\ShipmentController::class, 'bulkCancel']);

        // Shipping imports
        Route::get('shipping-imports/providers',                   [\App\Modules\Shipping\Controllers\ShippingImportController::class, 'providers']);
        Route::post('shipping-imports/analyze',                    [\App\Modules\Shipping\Controllers\ShippingImportController::class, 'analyze']);
        Route::post('shipping-imports/preview',                    [\App\Modules\Shipping\Controllers\ShippingImportController::class, 'preview']);
        Route::post('shipping-imports',                            [\App\Modules\Shipping\Controllers\ShippingImportController::class, 'store']);
        Route::get('shipping-imports',                             [\App\Modules\Shipping\Controllers\ShippingImportController::class, 'index']);
        Route::get('shipping-imports/{shippingImport}/logs',       [\App\Modules\Shipping\Controllers\ShippingImportController::class, 'logs']);
        Route::post('shipping-imports/{shippingImport}/revert',    [\App\Modules\Shipping\Controllers\ShippingImportController::class, 'revert']);
    });

    // ── Returns & Exchanges (returns.view / returns.manage) — PRD §16 ─────
    Route::middleware('permission:returns.view')->group(function () {
        Route::get('returns', [\App\Modules\ReturnsExchanges\Controllers\ReturnExchangeController::class, 'indexReturns']);
        Route::get('returns/for-refund-approval', [\App\Modules\ReturnsExchanges\Controllers\ReturnExchangeController::class, 'forRefundApprovalList']);
        Route::get('exchanges/pending-completion', [\App\Modules\ReturnsExchanges\Controllers\ReturnExchangeController::class, 'exchangesPendingCompletionList']);
        Route::get('returns/stats/reasons', [\App\Modules\ReturnsExchanges\Controllers\ReturnExchangeController::class, 'reasonsStats']);
        Route::get('returns/{return}', [\App\Modules\ReturnsExchanges\Controllers\ReturnExchangeController::class, 'showReturn']);
        Route::get('exchanges', [\App\Modules\ReturnsExchanges\Controllers\ReturnExchangeController::class, 'indexExchanges']);
        Route::get('exchanges/{exchange}', [\App\Modules\ReturnsExchanges\Controllers\ReturnExchangeController::class, 'showExchange']);
        Route::get('customer-refunds', [\App\Modules\ReturnsExchanges\Controllers\ReturnExchangeController::class, 'indexCustomerRefunds']);
    });
    Route::middleware('permission:returns.manage')->group(function () {
        Route::post('returns', [\App\Modules\ReturnsExchanges\Controllers\ReturnExchangeController::class, 'storeReturn']);
        Route::put('returns/{return}/approve', [\App\Modules\ReturnsExchanges\Controllers\ReturnExchangeController::class, 'approveReturn']);
        Route::put('returns/{return}/manual-waybill', [\App\Modules\ReturnsExchanges\Controllers\ReturnExchangeController::class, 'attachReturnWaybill']);
        Route::put('returns/{return}/confirm-receipt', [\App\Modules\ReturnsExchanges\Controllers\ReturnExchangeController::class, 'confirmReturnReceipt']);
        Route::post('returns/{return}/approve-refund', [\App\Modules\ReturnsExchanges\Controllers\ReturnExchangeController::class, 'approveRefund']);
        Route::put('returns/{return}/reset', [\App\Modules\ReturnsExchanges\Controllers\ReturnExchangeController::class, 'resetReturn']);
        
        Route::post('exchanges', [\App\Modules\ReturnsExchanges\Controllers\ReturnExchangeController::class, 'storeExchange']);
        Route::put('exchanges/{exchange}/approve', [\App\Modules\ReturnsExchanges\Controllers\ReturnExchangeController::class, 'approveExchange']);
        Route::put('exchanges/{exchange}/manual-waybill', [\App\Modules\ReturnsExchanges\Controllers\ReturnExchangeController::class, 'attachExchangeWaybill']);
        Route::put('exchanges/{exchange}/confirm-receipt', [\App\Modules\ReturnsExchanges\Controllers\ReturnExchangeController::class, 'confirmExchangeReceipt']);
        Route::post('exchanges/{exchange}/accountant-approve', [\App\Modules\ReturnsExchanges\Controllers\ReturnExchangeController::class, 'accountantApproveExchange']);
        Route::put('exchanges/{exchange}/confirm-warehouse-receipt', [\App\Modules\ReturnsExchanges\Controllers\ReturnExchangeController::class, 'confirmExchangeWarehouseReceipt']);
        Route::put('exchanges/{exchange}/approve-refund', [\App\Modules\ReturnsExchanges\Controllers\ReturnExchangeController::class, 'approveExchangeRefund']);
        Route::put('exchanges/{exchange}/reset', [\App\Modules\ReturnsExchanges\Controllers\ReturnExchangeController::class, 'resetExchange']);
    });

    // ── Accounting (accounting.view / accounting.manage) — PRD §17 ────────
    Route::middleware('permission:accounting.view')->group(function () {
        Route::get('accounting/revenues', [\App\Modules\Accounting\Controllers\RevenueController::class, 'index']);
        Route::get('accounting/revenues/summary', [\App\Modules\Accounting\Controllers\RevenueController::class, 'summary']);
        Route::get('accounting/revenues/{revenue}', [\App\Modules\Accounting\Controllers\RevenueController::class, 'show']);
        Route::get('accounting/expenses', [\App\Modules\Accounting\Controllers\ExpenseController::class, 'index']);
        Route::get('accounting/expenses/summary', [\App\Modules\Accounting\Controllers\ExpenseController::class, 'summary']);
        Route::get('accounting/expenses/{expense}', [\App\Modules\Accounting\Controllers\ExpenseController::class, 'show']);
        Route::get('accounting/expense-categories', [\App\Modules\Accounting\Controllers\ExpenseCategoryController::class, 'index']);
        Route::get('accounting/revenue-categories', [\App\Modules\Accounting\Controllers\RevenueCategoryController::class, 'index']);
        Route::get('accounting/supplier-payments', [\App\Modules\Accounting\Controllers\ExpenseController::class, 'supplierPayments']);
        Route::get('accounting/financial-summary', [\App\Modules\Accounting\Controllers\RevenueController::class, 'financialSummary']);
        Route::get('accounting/campaigns', [\App\Modules\Accounting\Controllers\CampaignController::class, 'index']);
        Route::get('accounting/campaigns/{campaign}', [\App\Modules\Accounting\Controllers\CampaignController::class, 'show']);
        Route::get('accounting/collections', [\App\Modules\Accounting\Controllers\CollectionController::class, 'index']);
        Route::get('accounting/collections/pending', [\App\Modules\Accounting\Controllers\CollectionController::class, 'pending']);
        Route::get('accounting/collections/{collection}', [\App\Modules\Accounting\Controllers\CollectionController::class, 'show']);
        Route::get('accounting/profitability/order/{orderId}', [\App\Modules\Accounting\Controllers\ProfitabilityController::class, 'forOrder']);
        Route::get('accounting/profitability/product/{productId}', [\App\Modules\Accounting\Controllers\ProfitabilityController::class, 'forProduct']);
        Route::get('accounting/profitability/store/{storeId}', [\App\Modules\Accounting\Controllers\ProfitabilityController::class, 'forStore']);
        Route::get('accounting/cash-accounts', [\App\Modules\Accounting\Controllers\CashAccountController::class, 'index']);
        Route::get('accounting/cash-accounts/{cashAccount}/transactions', [\App\Modules\Accounting\Controllers\CashAccountController::class, 'transactions']);
    });
    Route::middleware('permission:accounting.manage|accounting.reconcile')->group(function () {
        Route::post('accounting/collections', [\App\Modules\Accounting\Controllers\CollectionController::class, 'store']);
        Route::post('accounting/collections/bulk', [\App\Modules\Accounting\Controllers\CollectionController::class, 'bulkStore']);
        Route::put('accounting/collections/{collection}', [\App\Modules\Accounting\Controllers\CollectionController::class, 'update']);
        Route::delete('accounting/collections/{collection}', [\App\Modules\Accounting\Controllers\CollectionController::class, 'void']);
        Route::post('accounting/collections/{collection}/cancel', [\App\Modules\Accounting\Controllers\CollectionController::class, 'cancel']);
    });
    Route::middleware('permission:accounting.manage')->group(function () {
        Route::post('accounting/revenues', [\App\Modules\Accounting\Controllers\RevenueController::class, 'store']);
        Route::put('accounting/revenues/{revenue}', [\App\Modules\Accounting\Controllers\RevenueController::class, 'update']);
        Route::post('accounting/expenses', [\App\Modules\Accounting\Controllers\ExpenseController::class, 'store']);
        Route::put('accounting/expenses/{expense}', [\App\Modules\Accounting\Controllers\ExpenseController::class, 'update']);
        Route::delete('accounting/expenses/{expense}', [\App\Modules\Accounting\Controllers\ExpenseController::class, 'destroy']);
        Route::post('accounting/expense-categories', [\App\Modules\Accounting\Controllers\ExpenseCategoryController::class, 'store']);
        Route::put('accounting/expense-categories/{expenseCategory}', [\App\Modules\Accounting\Controllers\ExpenseCategoryController::class, 'update']);
        Route::delete('accounting/expense-categories/{expenseCategory}', [\App\Modules\Accounting\Controllers\ExpenseCategoryController::class, 'destroy']);
        Route::post('accounting/campaigns', [\App\Modules\Accounting\Controllers\CampaignController::class, 'store']);
        Route::put('accounting/campaigns/{campaign}', [\App\Modules\Accounting\Controllers\CampaignController::class, 'update']);
        Route::delete('accounting/campaigns/{campaign}', [\App\Modules\Accounting\Controllers\CampaignController::class, 'destroy']);
        Route::post('accounting/cash-accounts', [\App\Modules\Accounting\Controllers\CashAccountController::class, 'store']);
        Route::put('accounting/cash-accounts/{cashAccount}', [\App\Modules\Accounting\Controllers\CashAccountController::class, 'update']);
        Route::post('accounting/cash-accounts/{cashAccount}/adjust', [\App\Modules\Accounting\Controllers\CashAccountController::class, 'adjust']);
        Route::post('accounting/expense-categories/{expenseCategory}/items', [\App\Modules\Accounting\Controllers\ExpenseCategoryController::class, 'storeItem']);
        Route::put('accounting/expense-categories/{expenseCategory}/items/{expenseCategoryItem}', [\App\Modules\Accounting\Controllers\ExpenseCategoryController::class, 'updateItem']);
        Route::delete('accounting/expense-categories/{expenseCategory}/items/{expenseCategoryItem}', [\App\Modules\Accounting\Controllers\ExpenseCategoryController::class, 'destroyItem']);
        Route::post('accounting/revenue-categories', [\App\Modules\Accounting\Controllers\RevenueCategoryController::class, 'store']);
        Route::put('accounting/revenue-categories/{revenueCategory}', [\App\Modules\Accounting\Controllers\RevenueCategoryController::class, 'update']);
        Route::delete('accounting/revenue-categories/{revenueCategory}', [\App\Modules\Accounting\Controllers\RevenueCategoryController::class, 'destroy']);
        Route::post('accounting/revenue-categories/{revenueCategory}/items', [\App\Modules\Accounting\Controllers\RevenueCategoryController::class, 'storeItem']);
        Route::delete('accounting/revenue-categories/{revenueCategory}/items/{revenueCategoryItem}', [\App\Modules\Accounting\Controllers\RevenueCategoryController::class, 'destroyItem']);
        Route::put('customer-refunds/{id}/mark-paid', [\App\Modules\ReturnsExchanges\Controllers\ReturnExchangeController::class, 'markCustomerRefundPaid']);
        Route::put('exchanges/{exchange}/mark-refund-paid', [\App\Modules\ReturnsExchanges\Controllers\ReturnExchangeController::class, 'markExchangeRefundPaid']);
    });

    // ── Notifications — PRD §18 ──────────────────────────────────────────────
    Route::get('notifications', [\App\Modules\Notifications\Controllers\NotificationController::class, 'index']);
    Route::get('notifications/unread-count', [\App\Modules\Notifications\Controllers\NotificationController::class, 'unreadCount']);
    Route::get('notifications/types', [\App\Modules\Notifications\Controllers\NotificationController::class, 'types']);
    Route::post('notifications/{notification}/read', [\App\Modules\Notifications\Controllers\NotificationController::class, 'markAsRead']);
    Route::post('notifications/read-all', [\App\Modules\Notifications\Controllers\NotificationController::class, 'markAllAsRead']);
    Route::delete('notifications/{notification}', [\App\Modules\Notifications\Controllers\NotificationController::class, 'destroy']);

    // ── Reports (reports.view / reports.financial) — PRD §19 ─────────────────
    Route::middleware('permission:reports.view')->group(function () {
        Route::get('reports/operational', [\App\Modules\Reports\Controllers\ReportController::class, 'operational']);
        Route::get('reports/team-performance', [\App\Modules\Reports\Controllers\ReportController::class, 'teamPerformance']);
        Route::get('reports/inventory', [\App\Modules\Reports\Controllers\ReportController::class, 'inventory']);
        Route::get('reports/returns', [\App\Modules\Reports\Controllers\ReportController::class, 'returns']);
        Route::get('reports/delegates', [\App\Modules\Reports\Controllers\ReportController::class, 'delegates']);
        Route::get('reports/pending-orders', [\App\Modules\Reports\Controllers\ReportController::class, 'pendingOrders']);
    });
    Route::middleware('permission:reports.financial')->group(function () {
        Route::get('reports/financial', [\App\Modules\Reports\Controllers\ReportController::class, 'financial']);
        Route::get('reports/product-profitability', [\App\Modules\Reports\Controllers\ReportController::class, 'productProfitability']);
    });

    // ── HR / Payroll ──────────────────────────────────────────────────────────
    Route::middleware('permission:hr.view')->group(function () {
        Route::get('hr/employees', [\App\Modules\HR\Controllers\EmployeeController::class, 'index']);
        Route::get('hr/employees/{employee}', [\App\Modules\HR\Controllers\EmployeeController::class, 'show']);

        Route::get('hr/payroll', [\App\Modules\HR\Controllers\PayrollController::class, 'index']);
        Route::get('hr/payroll/{period}', [\App\Modules\HR\Controllers\PayrollController::class, 'show']);
    });
    Route::middleware('permission:hr.manage')->group(function () {
        Route::post('hr/employees', [\App\Modules\HR\Controllers\EmployeeController::class, 'store']);
        Route::put('hr/employees/{employee}', [\App\Modules\HR\Controllers\EmployeeController::class, 'update']);
        Route::delete('hr/employees/{employee}', [\App\Modules\HR\Controllers\EmployeeController::class, 'destroy']);

        // Payroll
        Route::post('hr/payroll', [\App\Modules\HR\Controllers\PayrollController::class, 'store']);
        Route::post('hr/payroll/{period}/calculate', [\App\Modules\HR\Controllers\PayrollController::class, 'calculate']);
        Route::put('hr/payroll/{period}/finalize', [\App\Modules\HR\Controllers\PayrollController::class, 'finalize']);
        Route::post('hr/payroll/{period}/pay', [\App\Modules\HR\Controllers\PayrollController::class, 'pay']);
        Route::put('hr/payroll-entries/{entry}', [\App\Modules\HR\Controllers\PayrollController::class, 'updateEntry']);
    });

    // ── HR Departments ────────────────────────────────────────────────────────
    Route::middleware('permission:hr.view')->group(function () {
        Route::get('hr/departments', [\App\Modules\HR\Controllers\DepartmentController::class, 'index']);
    });
    Route::middleware('permission:hr.manage')->group(function () {
        Route::post('hr/departments', [\App\Modules\HR\Controllers\DepartmentController::class, 'store']);
        Route::put('hr/departments/{department}', [\App\Modules\HR\Controllers\DepartmentController::class, 'update']);
        Route::delete('hr/departments/{department}', [\App\Modules\HR\Controllers\DepartmentController::class, 'destroy']);
    });

    Route::middleware('permission:crm.view|orders.create|orders.edit|orders.confirm')->group(function () {
        Route::post('crm/customers/find-by-phone', [\App\Modules\CRM\Controllers\CustomerController::class, 'findByPhone']);
    });

    // ── CRM / Customers ───────────────────────────────────────────────────────
    Route::middleware('permission:crm.view')->group(function () {
        Route::get('crm/customers', [\App\Modules\CRM\Controllers\CustomerController::class, 'index']);
        Route::get('crm/customers/stats', [\App\Modules\CRM\Controllers\CustomerController::class, 'stats']);
        Route::get('crm/customers/{customer}', [\App\Modules\CRM\Controllers\CustomerController::class, 'show']);
        Route::get('crm/customers/{customer}/detailed-stats', [\App\Modules\CRM\Controllers\CustomerController::class, 'detailedStats']);
    });
    Route::middleware('permission:crm.manage')->group(function () {
        Route::put('crm/customers/{customer}', [\App\Modules\CRM\Controllers\CustomerController::class, 'update']);
        Route::post('crm/customers/sync-legacy-orders', [\App\Modules\CRM\Controllers\CustomerController::class, 'syncLegacyOrders']);
    });



    // ── WhatsApp Templates ────────────────────────────────────────────────────
    Route::middleware('permission:templates.manage|crm.view|orders.view_all|orders.view_own')->group(function () {
        Route::get('messaging/whatsapp-categories', [\App\Modules\Messaging\Controllers\WhatsAppTemplateController::class, 'categories']);
        Route::get('messaging/whatsapp-templates', [\App\Modules\Messaging\Controllers\WhatsAppTemplateController::class, 'index']);
        Route::post('messaging/whatsapp-templates/{template}/render', [\App\Modules\Messaging\Controllers\WhatsAppTemplateController::class, 'render']);
        Route::post('messaging/orders/{order}/auto-whatsapp', [\App\Modules\Messaging\Controllers\WhatsAppTemplateController::class, 'renderAutoOrderMessage']);
        Route::get('orders/{order}/messages', [\App\Modules\Messaging\Controllers\WhatsAppTemplateController::class, 'orderMessages']);
        Route::delete('messaging/message-logs/{log}', [\App\Modules\Messaging\Controllers\WhatsAppTemplateController::class, 'deleteMessageLog']);
    });
    Route::middleware('permission:templates.manage')->group(function () {
        Route::post('messaging/whatsapp-categories', [\App\Modules\Messaging\Controllers\WhatsAppTemplateController::class, 'storeCategory']);
        Route::put('messaging/whatsapp-categories/{category}', [\App\Modules\Messaging\Controllers\WhatsAppTemplateController::class, 'updateCategory']);
        Route::delete('messaging/whatsapp-categories/{category}', [\App\Modules\Messaging\Controllers\WhatsAppTemplateController::class, 'destroyCategory']);
        Route::post('messaging/whatsapp-templates', [\App\Modules\Messaging\Controllers\WhatsAppTemplateController::class, 'store']);
        Route::put('messaging/whatsapp-templates/{template}', [\App\Modules\Messaging\Controllers\WhatsAppTemplateController::class, 'update']);
        Route::delete('messaging/whatsapp-templates/{template}', [\App\Modules\Messaging\Controllers\WhatsAppTemplateController::class, 'destroy']);
    });

    // ── Settings ─────────────────────────────────────────────────────────────
    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('settings', [\App\Modules\Foundation\AccessControl\Controllers\SettingController::class, 'index']);
        Route::get('settings/{key}', [\App\Modules\Foundation\AccessControl\Controllers\SettingController::class, 'show']);
        Route::put('settings', [\App\Modules\Foundation\AccessControl\Controllers\SettingController::class, 'bulkUpdate']);
        Route::put('settings/{key}', [\App\Modules\Foundation\AccessControl\Controllers\SettingController::class, 'update']);
    });

    // New Advanced Features Routes

    // Customer Followups
    Route::middleware('permission:crm.view')->group(function () {
        Route::get('customer-followups', [\App\Modules\CRM\Controllers\FollowupController::class, 'index']);
        Route::get('customer-followups/{id}', [\App\Modules\CRM\Controllers\FollowupController::class, 'show']);
        Route::get('customer-followups/{id}/logs', [\App\Modules\CRM\Controllers\FollowupController::class, 'logs']);
        Route::get('followup-types', [\App\Modules\CRM\Controllers\FollowupController::class, 'types']);
        Route::get('customer-followups/upcoming', [\App\Modules\CRM\Controllers\FollowupController::class, 'upcoming']);
        Route::get('customer-followups/statistics', [\App\Modules\CRM\Controllers\FollowupController::class, 'statistics']);
    });
    Route::middleware('permission:crm.manage')->group(function () {
        Route::post('customer-followups', [\App\Modules\CRM\Controllers\FollowupController::class, 'store']);
        Route::post('customer-followups/{id}/complete', [\App\Modules\CRM\Controllers\FollowupController::class, 'complete']);
        Route::post('customer-followups/{id}/cancel', [\App\Modules\CRM\Controllers\FollowupController::class, 'cancel']);
        Route::post('customer-followups/process-scheduled', [\App\Modules\CRM\Controllers\FollowupController::class, 'processScheduled']);
        Route::post('followup-types', [\App\Modules\CRM\Controllers\FollowupController::class, 'storeType']);
        Route::put('followup-types/{id}', [\App\Modules\CRM\Controllers\FollowupController::class, 'updateType']);
        Route::delete('followup-types/{id}', [\App\Modules\CRM\Controllers\FollowupController::class, 'destroyType']);
    });

    // Profit Analysis (تقارير الربحية — reports.financial)
    Route::middleware('permission:reports.financial')->group(function () {
        Route::get('profit-analysis/summary', [ProfitAnalysisController::class, 'summary']);
        Route::get('profit-analysis/order/{orderId}', [ProfitAnalysisController::class, 'orderProfit']);
        Route::get('profit-analysis/product/{productId}', [ProfitAnalysisController::class, 'productProfit']);
        Route::get('profit-analysis/store/{storeId}', [ProfitAnalysisController::class, 'storeProfit']);
        Route::get('profit-analysis/period', [ProfitAnalysisController::class, 'periodProfit']);
        Route::get('profit-analysis/trends', [ProfitAnalysisController::class, 'trends']);
        Route::get('profit-analysis/top-products', [ProfitAnalysisController::class, 'topProducts']);
        Route::get('profit-analysis/export', [ProfitAnalysisController::class, 'export']);
    });

    // WhatsApp Integration
    Route::middleware('permission:crm.view')->group(function () {
        Route::get('whatsapp/templates', [\App\Modules\Messaging\Controllers\WhatsAppTemplateController::class, 'index']);
        Route::get('whatsapp/categories', [\App\Modules\Messaging\Controllers\WhatsAppTemplateController::class, 'categories']);
        Route::post('whatsapp/templates/{template}/render', [\App\Modules\Messaging\Controllers\WhatsAppTemplateController::class, 'render']);
    });
    Route::middleware('permission:crm.manage')->group(function () {
        Route::post('whatsapp/templates', [\App\Modules\Messaging\Controllers\WhatsAppTemplateController::class, 'store']);
        Route::put('whatsapp/templates/{template}', [\App\Modules\Messaging\Controllers\WhatsAppTemplateController::class, 'update']);
        Route::delete('whatsapp/templates/{template}', [\App\Modules\Messaging\Controllers\WhatsAppTemplateController::class, 'destroy']);
        Route::post('whatsapp/categories', [\App\Modules\Messaging\Controllers\WhatsAppTemplateController::class, 'storeCategory']);
        Route::put('whatsapp/categories/{category}', [\App\Modules\Messaging\Controllers\WhatsAppTemplateController::class, 'updateCategory']);
        Route::delete('whatsapp/categories/{category}', [\App\Modules\Messaging\Controllers\WhatsAppTemplateController::class, 'destroyCategory']);
    });

});
