<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Branch;
use App\Models\BranchMenuItem;
use App\Models\ComboItem;
use App\Models\DeliveryZone;
use App\Models\ExpenseCategory;
use App\Models\Ingredient;
use App\Models\InventoryStock;
use App\Models\KitchenTicket;
use App\Models\MeasurementUnit;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\PurchaseOrder;
use App\Models\PurchaseReturn;
use App\Models\RestaurantTable;
use App\Models\StockTransfer;
use App\Models\Supplier;
use App\Models\User;
use App\Services\InventoryService;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Restaurant365Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function admin(): User
    {
        return User::where('email', 'admin@restaurant365.lk')->firstOrFail();
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_authentication_login_and_logout(): void
    {
        $this->get('/login')->assertOk();

        $res = $this->post('/login', [
            'email' => 'admin@restaurant365.lk',
            'password' => 'Password@123',
        ]);
        $res->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_invalid_login_rejected(): void
    {
        $this->post('/login', [
            'email' => 'admin@restaurant365.lk',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_role_and_permission_restrictions_enforced(): void
    {
        $chef = $this->user('chef@restaurant365.lk');
        $this->actingAs($chef)->get('/kds')->assertOk();
        $this->actingAs($chef)->get('/settings')->assertForbidden();
        $this->actingAs($chef)->get('/users')->assertForbidden();
        $this->actingAs($chef)->get('/pos')->assertForbidden();

        $waiter = $this->user('waiter@restaurant365.lk');
        $this->actingAs($waiter)->get('/waiter')->assertOk();
        $this->actingAs($waiter)->get('/reports')->assertForbidden();
        $this->actingAs($waiter)->get('/settings')->assertForbidden();

        $item = MenuItem::firstOrFail();
        $this->actingAs($waiter)->put(route('menu.items.update', $item), ['name' => 'Hack'])->assertForbidden();
        $this->actingAs($waiter)->post(route('menu.combos.store', $item), [])->assertForbidden();
        $this->actingAs($waiter)->post(route('purchases.returns'), [])->assertForbidden();

        $order = Order::where('status', '!=', 'completed')->firstOrFail();
        $this->actingAs($waiter)->post(route('orders.split', $order), ['quantities' => []])->assertForbidden();
        $this->actingAs($waiter)->post(route('orders.refunds.store', $order), [])->assertForbidden();

        $customer = $this->user('customer@restaurant365.lk');
        $this->actingAs($customer)->get('/dashboard')->assertForbidden();
        $this->actingAs($customer)->get('/digital-menu')->assertOk();
    }

    public function test_branch_data_isolation_prevents_cross_branch_access(): void
    {
        $colomboManager = $this->user('manager@restaurant365.lk');
        $kandyBranch = Branch::where('code', 'KDY-01')->firstOrFail();

        $this->actingAs($colomboManager)
            ->post('/branch/switch', ['branch_id' => $kandyBranch->id])
            ->assertForbidden();

        $kandyOrder = Order::where('branch_id', $kandyBranch->id)->firstOrFail();
        $this->actingAs($colomboManager)
            ->get(route('orders.show', $kandyOrder))
            ->assertForbidden();

        // Colombo manager cannot update Kandy branch pricing
        $item = MenuItem::firstOrFail();
        $this->actingAs($colomboManager)
            ->post(route('menu.branch-pricing.save', $item), [
                'branches' => [$kandyBranch->id => ['custom_price' => 999, 'is_available' => 1]],
            ])->assertForbidden();
    }

    public function test_all_major_admin_pages_render_cleanly(): void
    {
        $admin = $this->admin();
        $routes = [
            '/dashboard', '/pos', '/kds', '/waiter', '/orders', '/tables',
            '/reservations', '/delivery', '/menu', '/billing/invoices',
            '/billing/refunds', '/shifts', '/inventory', '/recipes',
            '/suppliers', '/purchases', '/transfers', '/customers',
            '/expenses', '/staff', '/reports', '/branches', '/users',
            '/audit-logs', '/notifications', '/settings', '/profile',
            '/digital-menu', '/track-order',
        ];

        foreach ($routes as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_menu_item_edit_branch_pricing_and_combo_meal_builder(): void
    {
        $admin = $this->admin();
        $cmb = Branch::where('code', 'CMB-01')->firstOrFail();
        $kdy = Branch::where('code', 'KDY-01')->firstOrFail();
        $cat = MenuCategory::firstOrFail();

        // Create menu item
        $this->actingAs($admin)->post(route('menu.items.store'), [
            'category_id' => $cat->id,
            'name' => 'Test Special Lamprais',
            'base_price' => 1750,
            'cost_price' => 700,
            'kitchen_station' => 'Main Kitchen',
            'prep_time_minutes' => 20,
            'is_online_visible' => 1,
        ])->assertRedirect();

        $lamprais = MenuItem::where('name', 'Test Special Lamprais')->firstOrFail();

        // Edit menu item
        $this->actingAs($admin)->put(route('menu.items.update', $lamprais), [
            'category_id' => $cat->id,
            'name' => 'Updated Special Lamprais',
            'base_price' => 1850,
            'cost_price' => 750,
            'kitchen_station' => 'Main Kitchen',
            'prep_time_minutes' => 22,
            'is_available' => 1,
            'is_online_visible' => 1,
        ])->assertRedirect();
        $this->assertEquals('Updated Special Lamprais', $lamprais->fresh()->name);
        $this->assertEquals(1850.0, (float) $lamprais->fresh()->base_price);

        // Save multi-branch pricing & availability
        $this->actingAs($admin)->post(route('menu.branch-pricing.save', $lamprais), [
            'branches' => [
                $cmb->id => ['custom_price' => 1950, 'is_available' => 1],
                $kdy->id => ['custom_price' => 1650, 'is_available' => 0],
            ],
        ])->assertRedirect();

        $this->assertEquals(1950.0, $lamprais->fresh()->effectivePrice($cmb->id));
        $this->assertEquals(1650.0, $lamprais->fresh()->effectivePrice($kdy->id));
        $this->assertTrue($lamprais->fresh()->isAvailableForBranch($cmb->id));
        $this->assertFalse($lamprais->fresh()->isAvailableForBranch($kdy->id));

        // Combo Meal Builder: create combo, add component, update qty, remove component
        $burger = MenuItem::where('name', 'Classic Chicken Burger')->firstOrFail();
        $this->actingAs($admin)->post(route('menu.combos.store', $lamprais), [
            'component_menu_item_id' => $burger->id,
            'quantity' => 1,
        ])->assertRedirect();

        $this->assertTrue($lamprais->fresh()->is_combo);
        $comboRow = ComboItem::where('combo_menu_item_id', $lamprais->id)->firstOrFail();
        $this->assertEquals(1, $comboRow->quantity);

        $this->actingAs($admin)->put(route('menu.combos.update', [$lamprais, $comboRow]), [
            'quantity' => 3,
        ])->assertRedirect();
        $this->assertEquals(3, $comboRow->fresh()->quantity);

        $this->actingAs($admin)->delete(route('menu.combos.destroy', [$lamprais, $comboRow]))->assertRedirect();
        $this->assertFalse($lamprais->fresh()->is_combo);

        // Table creation
        $table = RestaurantTable::where('table_number', 'T01')->firstOrFail();
        $this->actingAs($admin)->post(route('tables.store'), [
            'dining_area_id' => $table->dining_area_id,
            'table_number' => 'T99',
            'capacity' => 6,
            'shape' => 'rectangle',
        ])->assertRedirect();
        $this->assertDatabaseHas('restaurant_tables', ['table_number' => 'T99']);
    }

    public function test_reservation_conflict_prevention(): void
    {
        $admin = $this->admin();
        $table = RestaurantTable::where('table_number', 'T05')->firstOrFail();

        $this->actingAs($admin)->post(route('reservations.store'), [
            'restaurant_table_id' => $table->id,
            'customer_name' => 'Conflict Guest',
            'customer_phone' => '+94 77 999 0000',
            'guest_count' => 4,
            'reservation_date' => today()->toDateString(),
            'start_time' => '20:00',
            'end_time' => '22:00',
        ])->assertSessionHasErrors('restaurant_table_id');

        $this->actingAs($admin)->post(route('reservations.store'), [
            'restaurant_table_id' => $table->id,
            'customer_name' => 'Lunch Guest',
            'customer_phone' => '+94 77 999 1111',
            'guest_count' => 4,
            'reservation_date' => today()->toDateString(),
            'start_time' => '12:00',
            'end_time' => '14:00',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('reservations', ['customer_name' => 'Lunch Guest']);
    }

    public function test_pos_dine_in_takeaway_delivery_and_kitchen_flow_with_single_stock_deduction(): void
    {
        $admin = $this->admin();
        $branch = Branch::where('code', 'CMB-01')->firstOrFail();
        $table = RestaurantTable::where('table_number', 'T03')->firstOrFail();
        $friedRice = MenuItem::where('name', 'Chicken Fried Rice')->firstOrFail();
        $chicken = Ingredient::where('name', 'Chicken Breast')->firstOrFail();
        $zone = DeliveryZone::where('branch_id', $branch->id)->firstOrFail();

        $beforeStock = (float) InventoryStock::where('branch_id', $branch->id)
            ->where('ingredient_id', $chicken->id)
            ->value('quantity');

        // Dine-in
        $res = $this->actingAs($admin)->postJson(route('pos.orders.store'), [
            'order_type' => 'dine_in',
            'table_id' => $table->id,
            'idempotency_key' => 'test-pos-key-001',
            'items' => [['menu_item_id' => $friedRice->id, 'quantity' => 2]],
        ]);
        $res->assertCreated()->assertJson(['ok' => true]);
        $orderId = $res->json('order.id');
        $order = Order::findOrFail($orderId);

        $this->assertEquals('occupied', $table->fresh()->status);
        $ticket = KitchenTicket::where('order_id', $orderId)->firstOrFail();

        $afterStock = (float) InventoryStock::where('branch_id', $branch->id)
            ->where('ingredient_id', $chicken->id)
            ->value('quantity');
        $this->assertEqualsWithDelta($beforeStock - 200.0, $afterStock, 0.01);

        // Idempotent re-deduction
        app(InventoryService::class)->deductForOrder($order);
        $this->assertEqualsWithDelta(
            $afterStock,
            (float) InventoryStock::where('branch_id', $branch->id)->where('ingredient_id', $chicken->id)->value('quantity'),
            0.01
        );

        // KDS -> Ready -> Waiter Served
        $chef = $this->user('chef@restaurant365.lk');
        $this->actingAs($chef)->postJson("/kds/tickets/{$ticket->id}/status", ['status' => 'preparing'])->assertOk();
        $this->actingAs($chef)->postJson("/kds/tickets/{$ticket->id}/status", ['status' => 'ready'])->assertOk();
        $this->assertEquals('ready', $order->fresh()->status);

        $waiter = $this->user('waiter@restaurant365.lk');
        $this->actingAs($waiter)->post(route('waiter.orders.served', $order))->assertRedirect();
        $this->assertEquals('served', $order->fresh()->status);

        // Duplicate POS idempotency key returns same order
        $dup = $this->actingAs($admin)->postJson(route('pos.orders.store'), [
            'order_type' => 'dine_in',
            'table_id' => $table->id,
            'idempotency_key' => 'test-pos-key-001',
            'items' => [['menu_item_id' => $friedRice->id, 'quantity' => 2]],
        ]);
        $this->assertEquals($orderId, $dup->json('order.id'));

        // Takeaway order
        $take = $this->actingAs($admin)->postJson(route('pos.orders.store'), [
            'order_type' => 'takeaway',
            'items' => [['menu_item_id' => $friedRice->id, 'quantity' => 1]],
        ]);
        $take->assertCreated()->assertJsonPath('order.order_type', 'takeaway');

        // Delivery order
        $del = $this->actingAs($admin)->postJson(route('pos.orders.store'), [
            'order_type' => 'delivery',
            'delivery_zone_id' => $zone->id,
            'delivery_address' => '15 Marine Drive, Colombo 03',
            'customer_name' => 'Delivery Tester',
            'customer_phone' => '+94 77 111 2222',
            'items' => [['menu_item_id' => $friedRice->id, 'quantity' => 1]],
        ]);
        $del->assertCreated()->assertJsonPath('order.order_type', 'delivery');
        $this->assertDatabaseHas('delivery_orders', ['delivery_address' => '15 Marine Drive, Colombo 03']);
    }

    public function test_split_merge_mixed_partial_payment_duplicate_prevention_and_refund(): void
    {
        $admin = $this->admin();
        $item = MenuItem::where('name', 'Chicken Kottu')->firstOrFail();
        $orderService = app(OrderService::class);
        $paymentService = app(PaymentService::class);
        $branch = Branch::where('code', 'CMB-01')->firstOrFail();

        $this->actingAs($admin);
        $order = $orderService->createOrder([
            'branch_id' => $branch->id,
            'order_type' => 'takeaway',
            'items' => [['menu_item_id' => $item->id, 'quantity' => 2]],
        ]);

        // Split via HTTP endpoint
        $firstItem = $order->items->first();
        $splitRes = $this->actingAs($admin)->post(route('orders.split', $order), [
            'quantities' => [$firstItem->id => 1],
        ]);
        $splitRes->assertRedirect();
        $child = Order::where('split_from_order_id', $order->id)->firstOrFail();
        $this->assertEquals(1, (int) $child->items->first()->quantity);
        $this->assertEquals(1, (int) $order->fresh()->items->first()->quantity);

        // Merge child back into order via HTTP endpoint
        $this->actingAs($admin)->post(route('orders.merge', $order), [
            'secondary_order_id' => $child->id,
        ])->assertRedirect();
        $this->assertEquals('cancelled', $child->fresh()->status);

        // Partial payment
        $half = round((float) $order->fresh()->grand_total / 2, 2);
        $paymentService->recordPayments($order->fresh(), [
            ['method' => 'cash', 'amount' => $half, 'tendered_amount' => $half + 100],
        ], 'pay-idem-1', false);
        $this->assertEquals('partial', $order->fresh()->payment_status);

        // Duplicate payment prevented
        $countBefore = $order->payments()->count();
        $paymentService->recordPayments($order->fresh(), [
            ['method' => 'cash', 'amount' => $half],
        ], 'pay-idem-1', false);
        $this->assertEquals($countBefore, $order->payments()->count());

        // Remaining via card (mixed payment)
        $due = (float) $order->fresh()->balance_due;
        $paymentService->recordPayments($order->fresh(), [
            ['method' => 'card', 'amount' => $due],
        ], 'pay-idem-2', true);
        $this->assertEquals('paid', $order->fresh()->payment_status);
        $this->assertNotNull($order->fresh()->invoice);

        // Refund partial amount
        $refund = $paymentService->processRefund($order->fresh(), 200, 'cash', 'Customer complaint', false);
        $this->assertEquals('partially_refunded', $order->fresh()->payment_status);
        $this->assertStringStartsWith('CN-', $refund->credit_note_number);
    }

    public function test_purchase_receiving_return_stock_transfer_and_low_stock_alert(): void
    {
        $admin = $this->admin();
        $cmb = Branch::where('code', 'CMB-01')->firstOrFail();
        $kdy = Branch::where('code', 'KDY-01')->firstOrFail();
        $supplier = Supplier::where('outstanding_balance', '>', 10000)->firstOrFail();
        $ing = Ingredient::where('name', 'Basmati Rice')->firstOrFail();
        $kg = MeasurementUnit::where('symbol', 'kg')->firstOrFail();

        $beforeCmb = (float) InventoryStock::where('branch_id', $cmb->id)->where('ingredient_id', $ing->id)->value('quantity');

        // PO -> Approve -> GRN Receive (10 kg = 10,000 g)
        $this->actingAs($admin)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'order_date' => today()->toDateString(),
            'items' => [['ingredient_id' => $ing->id, 'unit_id' => $kg->id, 'quantity_ordered' => 10, 'unit_cost' => 550]],
        ])->assertRedirect();

        $po = PurchaseOrder::latest('id')->firstOrFail();
        $this->actingAs($admin)->post(route('purchases.approve', $po))->assertRedirect();
        $this->actingAs($admin)->post(route('purchases.receive', $po))->assertRedirect();

        $afterReceive = (float) InventoryStock::where('branch_id', $cmb->id)->where('ingredient_id', $ing->id)->value('quantity');
        $this->assertEqualsWithDelta($beforeCmb + 10000.0, $afterReceive, 0.01);

        // Purchase Return (2 kg = 2,000 g, LKR 1,100) reduces stock AND supplier balance
        $balBeforeReturn = (float) $supplier->fresh()->outstanding_balance;
        $this->actingAs($admin)->post(route('purchases.returns'), [
            'supplier_id' => $supplier->id,
            'ingredient_id' => $ing->id,
            'unit_id' => $kg->id,
            'quantity' => 2,
            'unit_cost' => 550,
            'reason' => 'Damaged sacks',
        ])->assertRedirect();

        $this->assertDatabaseHas('purchase_returns', ['reason' => 'Damaged sacks', 'total_amount' => 1100.00]);
        $this->assertEqualsWithDelta(
            $afterReceive - 2000.0,
            (float) InventoryStock::where('branch_id', $cmb->id)->where('ingredient_id', $ing->id)->value('quantity'),
            0.01
        );
        $this->assertEqualsWithDelta($balBeforeReturn - 1100.0, (float) $supplier->fresh()->outstanding_balance, 0.01);

        // Transfer 2 kg from Colombo to Kandy
        $beforeKdy = (float) InventoryStock::where('branch_id', $kdy->id)->where('ingredient_id', $ing->id)->value('quantity');
        $this->actingAs($admin)->post(route('transfers.store'), [
            'from_branch_id' => $cmb->id,
            'to_branch_id' => $kdy->id,
            'ingredient_id' => $ing->id,
            'unit_id' => $kg->id,
            'quantity' => 2,
        ])->assertRedirect();

        $trf = StockTransfer::latest('id')->firstOrFail();
        $this->actingAs($admin)->post(route('transfers.receive', $trf))->assertRedirect();
        $this->assertEqualsWithDelta(
            $beforeKdy + 2000.0,
            (float) InventoryStock::where('branch_id', $kdy->id)->where('ingredient_id', $ing->id)->value('quantity'),
            0.01
        );

        // Low-stock alert trigger
        $lowIng = Ingredient::where('name', 'Black Pepper Ground')->firstOrFail();
        $notifCountBefore = AppNotification::where('type', 'low_stock')->count();
        app(InventoryService::class)->adjustStock($cmb->id, $lowIng->id, -1000, 'wastage', null, null, null, 'test-low-stock-alert', 'Test drop below min');
        $this->assertGreaterThan($notifCountBefore, AppNotification::where('type', 'low_stock')->count());
    }

    public function test_online_qr_ordering_expense_reports_and_print_templates(): void
    {
        $admin = $this->admin();
        $table = RestaurantTable::where('table_number', 'T06')->firstOrFail();
        $item = MenuItem::where('name', 'Margherita Pizza')->firstOrFail();

        $this->get('/qr/' . $table->qr_token)->assertOk();
        $checkout = $this->postJson('/online/checkout', [
            'branch_id' => $table->branch_id,
            'qr_token' => $table->qr_token,
            'order_type' => 'dine_in',
            'customer_name' => 'Online Guest',
            'customer_phone' => '+94 77 123 4567',
            'items' => [['menu_item_id' => $item->id, 'quantity' => 1]],
        ]);
        $checkout->assertCreated()->assertJson(['ok' => true]);
        $orderNumber = $checkout->json('order_number');
        $this->get('/track-order?order_number=' . $orderNumber)->assertOk()->assertSee($orderNumber);

        $cat = ExpenseCategory::firstOrFail();
        $this->actingAs($admin)->post(route('expenses.store'), [
            'category_id' => $cat->id,
            'title' => 'Test Gas Cylinder Refill',
            'amount' => 4500,
            'expense_date' => today()->toDateString(),
            'payment_method' => 'cash',
        ])->assertRedirect();
        $this->assertDatabaseHas('expenses', ['title' => 'Test Gas Cylinder Refill']);

        $order = Order::firstOrFail();
        $this->actingAs($admin)->get(route('print.receipt', ['order' => $order->id, 'width' => '80']))->assertOk();
        $this->actingAs($admin)->get(route('print.receipt', ['order' => $order->id, 'width' => '58']))->assertOk();
        $this->actingAs($admin)->get(route('print.kot', $order))->assertOk();
        $this->actingAs($admin)->get(route('print.invoice', $order))->assertOk();
        $this->actingAs($admin)->get(route('print.invoice', ['order' => $order->id, 'format' => 'pdf']))->assertOk();
        $this->actingAs($admin)->get('/reports?type=pnl&export=csv')->assertOk();
        $this->actingAs($admin)->get('/reports?type=pnl&export=pdf')->assertOk();
        $this->actingAs($admin)->get('/reports?type=by_payment')->assertOk();
        $this->actingAs($admin)->get('/reports?type=by_branch')->assertOk();
        $this->actingAs($admin)->get('/reports?type=inventory')->assertOk();
        $this->actingAs($admin)->get(route('tables.qr', $table))->assertOk();
    }
}
