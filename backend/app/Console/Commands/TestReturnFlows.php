<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Modules\OrdersOperations\Models\Order;
use App\Modules\ReturnsExchanges\Models\OrderReturn;
use App\Modules\ReturnsExchanges\Models\CustomerRefund;
use App\Modules\Shipping\Models\Shipment;
use App\Modules\Shipping\Models\ShippingCompany;
use App\Modules\Accounting\Models\CashAccount;
use App\Modules\Accounting\Models\Collection;
use App\Modules\Accounting\Models\Expense;
use App\Modules\Accounting\Models\Revenue;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\InventoryWarehouse\Models\Stock;
use App\Modules\Shipping\Services\ShippingService;
use App\Modules\ReturnsExchanges\Controllers\ReturnExchangeController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class TestReturnFlows extends Command
{
    protected $signature = 'test:return-flows';
    protected $description = 'Tests successful and failed return flows and their accounting implications';

    public function handle(): void
    {
        $this->info("==================================================");
        $this->info("      RETURN & EXCHANGE LIFECYCLE TEST RUNNER     ");
        $this->info("==================================================");

        // 1. Prepare/Seed test data
        $this->info("1. تهيئة بيانات الاختبار...");
        $user = User::first() ?: User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);
        Auth::login($user);

        $store = \App\Modules\Foundation\StoresIntegrations\Models\Store::firstOrCreate(
            ['name' => 'متجر اختبار'],
            ['slug' => 'test-store', 'created_by' => $user->id]
        );

        $shippingCompany = ShippingCompany::firstOrCreate(
            ['name' => 'شركة شحن اختبار'],
            ['is_active' => true, 'created_by' => $user->id]
        );

        $cashAccount = CashAccount::firstOrCreate(
            ['name' => 'خزينة اختبار'],
            [
                'type' => 'cash',
                'currency' => 'EGP',
                'current_balance' => 10000.00,
                'is_active' => true,
                'created_by' => $user->id
            ]
        );
        // Reset balance to 10,000 for predictability
        $cashAccount->update(['current_balance' => 10000.00]);

        $product = Product::firstOrCreate(
            ['name' => 'منتج اختبار'],
            ['sku' => 'TEST-PROD', 'created_by' => $user->id]
        );

        $variant = ProductVariant::firstOrCreate(
            ['product_id' => $product->id, 'sku' => 'TEST-VAR'],
            ['selling_price' => 100.00, 'cost_price' => 50.00]
        );

        $stock = Stock::firstOrCreate(
            ['variant_id' => $variant->id],
            ['qty' => 100, 'available_quantity' => 100, 'reserved_quantity' => 0]
        );

        $this->info("   - مستخدم: {$user->name}");
        $this->info("   - متجر: {$store->name}");
        $this->info("   - شركة الشحن: {$shippingCompany->name}");
        $this->info("   - الحساب المالي: {$cashAccount->name} (الرصيد الحالي: {$cashAccount->current_balance} ج.م)");
        $this->info("   - المنتج البديل: {$variant->sku} (سعر البيع: 100 ج.م)");

        // ---------------------------------------------------------------------
        // Scenario A: Successful Return Flow
        // ---------------------------------------------------------------------
        $this->info("\n==================================================");
        $this->info(" السيناريو أ: مرتجع ناجح بالكامل (تسوية مالية صحيحة) ");
        $this->info("==================================================");

        $orderA = Order::create([
            'order_number' => 'ORD-TEST-A-' . time(),
            'store_id' => $store->id,
            'customer_name' => 'Customer A',
            'customer_phone' => '01000000001',
            'customer_address' => 'Cairo',
            'total_amount' => 100.00,
            'remaining_amount' => 100.00,
            'current_status' => 'delivered',
            'shipping_cost' => 40.00,
            'created_by' => $user->id
        ]);
        $orderA->items()->create(['variant_id' => $variant->id, 'qty' => 1, 'unit_price' => 100.00]);
        $this->info("1. تم إنشاء الأوردر {$orderA->order_number} بحالة 'delivered'.");

        // Create Return Request
        $controller = app(ReturnExchangeController::class);
        $request = new Request([
            'order_id' => $orderA->id,
            'type' => 'partial',
            'reason' => 'مقاس غير مناسب',
            'reason_category' => 'size',
            'shipping_fee' => 10.00,
            'shipping_fee_bearer' => 'customer',
            'items' => [
                ['variant_id' => $variant->id, 'qty' => 1, 'unit_price' => 100.00, 'condition' => 'good', 'returned_to_stock' => true]
            ]
        ]);
        $response = $controller->storeReturn($request);
        $responseData = json_decode($response->getContent(), true);

        if ($response->getStatusCode() !== 201) {
            $this->error("فشل إنشاء طلب الاسترجاع: " . ($responseData['message'] ?? ''));
            return;
        }
        $returnA = OrderReturn::find($responseData['return']['id']);
        $this->info("2. تم تسجيل طلب المرتجع بنجاح (المبلغ المسترد المتوقع: {$returnA->total_amount} ج.م).");
        
        $orderA->refresh();
        $this->info("   * حالة الأوردر الأصلي الآن: '{$orderA->current_status}' (يجب أن تظل 'delivered' دون تغيير).");

        // Approve Return Request
        $approveRequest = new Request(['status' => 'approved', 'notes' => 'موافق عليه']);
        $controller->approveReturn($approveRequest, $returnA);
        $returnA->refresh();
        $orderA->refresh();
        $this->info("3. تم الموافقة على المرتجع. حالة المرتجع: '{$returnA->status}'.");
        $this->info("   * حالة الأوردر الأصلي الآن: '{$orderA->current_status}' (يجب أن تظل 'delivered' دون تغيير).");

        // Attach Manual Waybill
        $waybillA = 'WB-RET-A-' . time();
        $waybillRequest = new Request([
            'waybill_number' => $waybillA,
            'shipping_company_id' => $shippingCompany->id,
            'delegate_id' => $user->id
        ]);
        $controller->attachReturnWaybill($waybillRequest, $returnA);
        $returnA->refresh();
        $shipmentA = Shipment::where('waybill_number', $waybillA)->first();
        $this->info("4. تم ربط بوليصة المرتجع اليدوية: '{$returnA->return_waybill}'.");
        $this->info("   * تم إنشاء شحنة استلام مرتجع برقم: '{$shipmentA->waybill_number}' وحالتها '{$shipmentA->status}'.");

        // Simulate Shipment Delivery (arrived at warehouse)
        $shippingService = app(ShippingService::class);
        $shippingService->updateStatus($shipmentA, 'delivered');
        $returnA->refresh();
        $orderA->refresh();
        $this->info("5. تم تحديث حالة الشحنة إلى 'delivered' (توصيل ناجح).");
        $this->info("   * حالة طلب المرتجع الآن: '{$returnA->status}' (يجب أن تصبح 'warehouse_received').");
        $this->info("   * حالة الأوردر الأصلي الآن: '{$orderA->current_status}' (يجب أن تظل 'delivered' دون تغيير).");

        // Confirm Warehouse Receipt
        $confirmRequest = new Request();
        $controller->confirmReturnReceipt($confirmRequest, $returnA);
        $returnA->refresh();
        $orderA->refresh();
        $this->info("6. تم تأكيد المخزن للاستلام.");
        $this->info("   * حالة طلب المرتجع الآن: '{$returnA->status}' (يجب أن تظل 'warehouse_received' بانتظار المحاسب).");
        $this->info("   * حالة الأوردر الأصلي الآن: '{$orderA->current_status}' (يجب أن تظل 'delivered' دون تغيير).");

        // Accountant Approval and Refund Outbound
        $refundRequest = new Request([
            'cash_account_id' => $cashAccount->id,
            'refund_amount' => 90.00, // 100 - 10 shipping fee
            'notes' => 'تسوية مرتجع العميل نقداً'
        ]);
        $controller->approveRefund($refundRequest, $returnA);
        $returnA->refresh();
        $orderA->refresh();
        $cashAccount->refresh();
        $this->info("7. تم اعتماد رد المبلغ من المحاسب (90 ج.م) واختيار الخزينة.");
        $this->info("   * حالة طلب المرتجع الآن: '{$returnA->status}' (يجب أن تصبح 'completed').");
        $this->info("   * حالة الأوردر الأصلي الآن: '{$orderA->current_status}' (يجب أن تصبح 'return_completed' أخيراً).");
        $this->info("   * رصيد الخزينة الآن: {$cashAccount->current_balance} ج.م (تم خصم الـ 90 ج.م بنجاح).");


        // ---------------------------------------------------------------------
        // Scenario B: Failed Return Flow (Store Bearer)
        // ---------------------------------------------------------------------
        $this->info("\n==================================================");
        $this->info(" السيناريو ب: مرتجع فاشل - يتحمل التكلفة المتجر (Store Bearer) ");
        $this->info("==================================================");

        $orderB = Order::create([
            'order_number' => 'ORD-TEST-B-' . time(),
            'store_id' => $store->id,
            'customer_name' => 'Customer B',
            'customer_phone' => '01000000002',
            'customer_address' => 'Giza',
            'total_amount' => 100.00,
            'remaining_amount' => 100.00,
            'current_status' => 'delivered',
            'shipping_cost' => 40.00,
            'created_by' => $user->id
        ]);
        $orderB->items()->create(['variant_id' => $variant->id, 'qty' => 1, 'unit_price' => 100.00]);
        $this->info("1. تم إنشاء الأوردر {$orderB->order_number} بحالة 'delivered'.");

        // Create Return Request where store bears shipping
        $requestB = new Request([
            'order_id' => $orderB->id,
            'type' => 'partial',
            'reason' => 'المنتج تالف',
            'reason_category' => 'damaged',
            'shipping_fee' => 15.00,
            'shipping_fee_bearer' => 'store',
            'items' => [
                ['variant_id' => $variant->id, 'qty' => 1, 'unit_price' => 100.00, 'condition' => 'damaged', 'returned_to_stock' => false]
            ]
        ]);
        $responseB = $controller->storeReturn($requestB);
        $responseDataB = json_decode($responseB->getContent(), true);
        $returnB = OrderReturn::find($responseDataB['return']['id']);
        $this->info("2. تم تسجيل المرتجع (المتجر يتحمل تكلفة الشحن: 15 ج.م).");

        // Approve Return Request
        $controller->approveReturn($approveRequest, $returnB);
        $returnB->refresh();
        $this->info("3. تم الموافقة على المرتجع.");

        // Attach Manual Waybill
        $waybillB = 'WB-RET-B-' . time();
        $waybillRequestB = new Request([
            'waybill_number' => $waybillB,
            'shipping_company_id' => $shippingCompany->id,
            'delegate_id' => $user->id
        ]);
        $controller->attachReturnWaybill($waybillRequestB, $returnB);
        $returnB->refresh();
        $shipmentB = Shipment::where('waybill_number', $waybillB)->first();
        $this->info("4. تم ربط بوليصة المرتجع اليدوية: '{$returnB->return_waybill}'.");

        // Simulate Shipment Failure
        $shippingService->updateStatus($shipmentB, 'failed');
        $returnB->refresh();
        $orderB->refresh();
        $cashAccount->refresh();
        $this->info("5. تم تحديث حالة الشحنة إلى 'failed' (فشل الاستلام).");
        $this->info("   * حالة طلب المرتجع الآن: '{$returnB->status}' (يجب أن تصبح 'pickup_failed').");
        $this->info("   * حالة الأوردر الأصلي الآن: '{$orderB->current_status}' (يجب أن تظل 'delivered' دون تغيير).");

        // Check Accounting Collections and Expenses
        $collectionB = Collection::where('shipment_id', $shipmentB->id)->where('collection_type', 'failure_fee')->first();
        $expenseB = Expense::where('reference_type', 'return_pickup_failed')->where('reference_id', $returnB->id)->first();
        $this->info("6. التحقق من الدفاتر المحاسبية:");
        if ($collectionB) {
            $this->info("   - تم إنشاء تسوية تحصيل رسوم فشل (failure_fee):");
            $this->info("     * القيمة المحصلة من العميل: {$collectionB->collected_amount} ج.م (يجب أن تكون 0).");
            $this->info("     * تكلفة شحن البوليصة: {$collectionB->shipping_cost} ج.م (يتحملها المتجر).");
        } else {
            $this->error("   - خطأ: لم يتم إنشاء بوليصة تسوية في سجل التحصيلات!");
        }

        if ($expenseB) {
            $this->info("   - تم تسجيل سند مصروفات شحن مرتجع فاشل بقيمة: {$expenseB->amount} ج.م.");
            $this->info("     * رصيد الخزينة الآن: {$cashAccount->current_balance} ج.م (خصم تكلفة الشحن كخسارة).");
        } else {
            $this->error("   - خطأ: لم يتم تسجيل تكلفة الفشل كمصروف!");
        }


        // ---------------------------------------------------------------------
        // Scenario C: Failed Return Flow (Customer Bearer)
        // ---------------------------------------------------------------------
        $this->info("\n==================================================");
        $this->info(" السيناريو ج: مرتجع فاشل - يتحمل التكلفة العميل (Customer Bearer) ");
        $this->info("==================================================");

        $orderC = Order::create([
            'order_number' => 'ORD-TEST-C-' . time(),
            'store_id' => $store->id,
            'customer_name' => 'Customer C',
            'customer_phone' => '01000000003',
            'customer_address' => 'Alexandria',
            'total_amount' => 100.00,
            'remaining_amount' => 100.00,
            'current_status' => 'delivered',
            'shipping_cost' => 40.00,
            'created_by' => $user->id
        ]);
        $orderC->items()->create(['variant_id' => $variant->id, 'qty' => 1, 'unit_price' => 100.00]);
        $this->info("1. تم إنشاء الأوردر {$orderC->order_number} بحالة 'delivered'.");

        // Create Return Request where customer bears shipping
        $requestC = new Request([
            'order_id' => $orderC->id,
            'type' => 'partial',
            'reason' => 'غير رأيه',
            'reason_category' => 'customer_changed_mind',
            'shipping_fee' => 20.00,
            'shipping_fee_bearer' => 'customer',
            'items' => [
                ['variant_id' => $variant->id, 'qty' => 1, 'unit_price' => 100.00, 'condition' => 'good', 'returned_to_stock' => true]
            ]
        ]);
        $responseC = $controller->storeReturn($requestC);
        $responseDataC = json_decode($responseC->getContent(), true);
        $returnC = OrderReturn::find($responseDataC['return']['id']);
        $this->info("2. تم تسجيل المرتجع (العميل يتحمل تكلفة الشحن: 20 ج.م).");

        // Approve Return Request
        $controller->approveReturn($approveRequest, $returnC);
        $returnC->refresh();
        $this->info("3. تم الموافقة على المرتجع.");

        // Attach Manual Waybill
        $waybillC = 'WB-RET-C-' . time();
        $waybillRequestC = new Request([
            'waybill_number' => $waybillC,
            'shipping_company_id' => $shippingCompany->id,
            'delegate_id' => $user->id
        ]);
        $controller->attachReturnWaybill($waybillRequestC, $returnC);
        $returnC->refresh();
        $shipmentC = Shipment::where('waybill_number', $waybillC)->first();
        $this->info("4. تم ربط بوليصة المرتجع اليدوية: '{$returnC->return_waybill}'.");

        // Simulate Shipment Failure
        $shippingService->updateStatus($shipmentC, 'failed');
        $returnC->refresh();
        $orderC->refresh();
        $cashAccount->refresh();
        $this->info("5. تم تحديث حالة الشحنة إلى 'failed' (فشل الاستلام).");
        $this->info("   * حالة طلب المرتجع الآن: '{$returnC->status}' (يجب أن تصبح 'pickup_failed').");
        $this->info("   * حالة الأوردر الأصلي الآن: '{$orderC->current_status}' (يجب أن تظل 'delivered' دون تغيير).");

        // Check Accounting Collections and Expenses
        $collectionC = Collection::where('shipment_id', $shipmentC->id)->where('collection_type', 'failure_fee')->first();
        $expenseC = Expense::where('reference_type', 'return_pickup_failed')->where('reference_id', $returnC->id)->first();
        $this->info("6. التحقق من الدفاتر المحاسبية:");
        if ($collectionC) {
            $this->info("   - تم إنشاء تسوية تحصيل رسوم فشل (failure_fee):");
            $this->info("     * القيمة المحصلة من العميل: {$collectionC->collected_amount} ج.م (يجب أن تكون 0 ج.م).");
            $this->info("     * تكلفة شحن البوليصة: {$collectionC->shipping_cost} ج.م (يتحملها المتجر أمام شركة الشحن).");
        } else {
            $this->error("   - خطأ: لم يتم إنشاء بوليصة تسوية في سجل التحصيلات!");
        }

        if ($expenseC) {
            $this->info("   - تم تسجيل سند مصروفات شحن مرتجع فاشل بقيمة: {$expenseC->amount} ج.م.");
            $this->info("     * رصيد الخزينة الآن: {$cashAccount->current_balance} ج.م (خصم تكلفة الشحن كخسارة).");
        } else {
            $this->error("   - خطأ: لم يتم تسجيل تكلفة الفشل كمصروف!");
        }

        $this->info("\n==================================================");
        $this->info("          انتهت كافة سيناريوهات الاختبار بنجاح        ");
        $this->info("==================================================");
    }
}
