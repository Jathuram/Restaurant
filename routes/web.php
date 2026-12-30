<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeliveryController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\KdsController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OnlineMenuController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\PrintDesignerController;
use App\Http\Controllers\PurchasingController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\RetailStockController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\TableController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WaiterController;
use Illuminate\Support\Facades\Route;

// Public Landing & Digital Menu / QR Ordering (M17)
Route::get('/', fn () => auth()->check() ? redirect(auth()->user()->homeRoute()) : redirect()->route('online.menu'));
Route::get('/digital-menu', [OnlineMenuController::class, 'index'])->name('online.menu');
Route::get('/qr/{token}', [OnlineMenuController::class, 'qrTable'])->name('online.qr');
Route::post('/online/checkout', [OnlineMenuController::class, 'checkout'])->middleware('throttle:20,1')->name('online.checkout');
Route::get('/track-order', [OnlineMenuController::class, 'track'])->name('online.track');
Route::post('/feedback', [OnlineMenuController::class, 'storeFeedback'])->middleware('throttle:10,1')->name('online.feedback');

// Authentication (M01)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:15,1')->name('login.post');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/branch/switch', [DashboardController::class, 'switchBranch'])->name('branch.switch');

    // Profile & Security
    Route::get('/profile', [AuthController::class, 'editProfile'])->name('profile.edit');
    Route::put('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [AuthController::class, 'updatePassword'])->name('profile.password');
    Route::post('/profile/sessions/revoke', [AuthController::class, 'revokeOtherSessions'])->name('profile.sessions.revoke');

    // Dashboard (M02)
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('permission:dashboard.view')->name('dashboard');

    // Branches (M03)
    Route::get('/branches', [BranchController::class, 'index'])->middleware('permission:branches.view')->name('branches.index');
    Route::post('/branches', [BranchController::class, 'store'])->middleware('permission:branches.manage')->name('branches.store');
    Route::put('/branches/{branch}', [BranchController::class, 'update'])->middleware('permission:branches.manage')->name('branches.update');
    Route::post('/branches/{branch}/toggle', [BranchController::class, 'toggle'])->middleware('permission:branches.manage')->name('branches.toggle');

    // Users, Roles, Permissions & Audit Logs (M01)
    Route::middleware('permission:users.manage')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');
        Route::put('/roles/{role}/permissions', [UserController::class, 'updateRolePermissions'])->name('roles.permissions');
    });
    Route::get('/audit-logs', [UserController::class, 'auditLogs'])->middleware('permission:audit.view')->name('audit.index');

    // Menu (M04)
    Route::get('/menu', [MenuController::class, 'index'])->middleware('permission:menu.view')->name('menu.index');
    Route::middleware('permission:menu.manage')->group(function () {
        Route::post('/menu/categories', [MenuController::class, 'storeCategory'])->name('menu.categories.store');
        Route::post('/menu/items', [MenuController::class, 'storeItem'])->name('menu.items.store');
        Route::put('/menu/items/{menuItem}', [MenuController::class, 'updateItem'])->name('menu.items.update');
        Route::delete('/menu/items/{menuItem}', [MenuController::class, 'destroyItem'])->name('menu.items.destroy');
        Route::post('/menu/modifiers', [MenuController::class, 'storeModifier'])->name('menu.modifiers.store');
        Route::post('/menu/items/{menuItem}/variations', [MenuController::class, 'storeVariation'])->name('menu.variations.store');
        Route::post('/menu/items/{menuItem}/branch-pricing', [MenuController::class, 'saveBranchPricing'])->name('menu.branch-pricing.save');
        Route::post('/menu/items/{menuItem}/combos', [MenuController::class, 'storeComboComponent'])->name('menu.combos.store');
        Route::put('/menu/items/{menuItem}/combos/{comboItem}', [MenuController::class, 'updateComboComponent'])->name('menu.combos.update');
        Route::delete('/menu/items/{menuItem}/combos/{comboItem}', [MenuController::class, 'destroyComboComponent'])->name('menu.combos.destroy');
    });

    // Tables & Floor (M05)
    Route::get('/tables', [TableController::class, 'index'])->middleware('permission:tables.view')->name('tables.index');
    Route::get('/tables/{table}/qr', [TableController::class, 'qr'])->middleware('permission:tables.view')->name('tables.qr');
    Route::middleware('permission:tables.manage')->group(function () {
        Route::post('/tables/areas', [TableController::class, 'storeArea'])->name('tables.areas.store');
        Route::post('/tables', [TableController::class, 'storeTable'])->name('tables.store');
        Route::post('/tables/{table}/status', [TableController::class, 'updateStatus'])->name('tables.status');
        Route::post('/tables/merge', [TableController::class, 'merge'])->name('tables.merge');
        Route::post('/tables/{table}/unmerge', [TableController::class, 'unmerge'])->name('tables.unmerge');
        Route::delete('/tables/{table}', [TableController::class, 'destroy'])->name('tables.destroy');
    });

    // POS (M06)
    Route::middleware('permission:pos.access')->group(function () {
        Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
        Route::get('/pos/running-orders', [PosController::class, 'runningOrders'])->name('pos.running-orders');
        Route::get('/pos/customer-display', [PosController::class, 'customerDisplay'])->name('pos.customer-display');
        Route::post('/pos/orders', [PosController::class, 'store'])->name('pos.orders.store');
        Route::post('/pos/orders/{order}/resume', [PosController::class, 'resume'])->name('pos.orders.resume');
    });

    // Orders
    Route::middleware('permission:orders.view')->group(function () {
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/items', [OrderController::class, 'addItems'])->middleware('permission:orders.update')->name('orders.items.add');
        Route::post('/orders/{order}/status', [OrderController::class, 'updateStatus'])->middleware('permission:orders.update|kds.access')->name('orders.status');
        Route::post('/orders/{order}/transfer', [OrderController::class, 'transferTable'])->middleware('permission:orders.update')->name('orders.transfer');
        Route::post('/orders/{order}/merge', [OrderController::class, 'merge'])->middleware('permission:orders.split_merge')->name('orders.merge');
        Route::post('/orders/{order}/split', [OrderController::class, 'split'])->middleware('permission:orders.split_merge')->name('orders.split');
        Route::post('/orders/{order}/request-bill', [OrderController::class, 'requestBill'])->name('orders.request-bill');
    });

    // Kitchen Display System (M07)
    Route::middleware('permission:kds.access')->group(function () {
        Route::get('/kds', [KdsController::class, 'index'])->name('kds.index');
        Route::get('/kds/feed', [KdsController::class, 'feed'])->name('kds.feed');
        Route::post('/kds/tickets/{ticket}/status', [KdsController::class, 'updateTicketStatus'])->name('kds.tickets.status');
        Route::post('/kds/items/{item}/status', [KdsController::class, 'updateItemStatus'])->name('kds.items.status');
    });

    // Waiter Panel (M08)
    Route::middleware('permission:waiter.access')->group(function () {
        Route::get('/waiter', [WaiterController::class, 'index'])->name('waiter.index');
        Route::post('/waiter/orders/{order}/served', [WaiterController::class, 'markServed'])->name('waiter.orders.served');
    });

    // Billing, Payments, Refunds, Shifts, Printing (M09, M10)
    Route::get('/billing/invoices', [BillingController::class, 'invoices'])->middleware('permission:billing.view')->name('billing.invoices');
    Route::get('/billing/refunds', [BillingController::class, 'refunds'])->middleware('permission:billing.view')->name('billing.refunds');
    Route::post('/orders/{order}/payments', [BillingController::class, 'recordPayment'])->middleware('permission:payments.record')->name('orders.payments.store');
    Route::post('/orders/{order}/refunds', [BillingController::class, 'refund'])->middleware('permission:refunds.process')->name('orders.refunds.store');

    Route::middleware('permission:cash_shifts.manage')->group(function () {
        Route::get('/shifts', [BillingController::class, 'shifts'])->name('shifts.index');
        Route::post('/shifts/open', [BillingController::class, 'openShift'])->name('shifts.open');
        Route::post('/shifts/{shift}/movements', [BillingController::class, 'cashMovement'])->name('shifts.movements');
        Route::post('/shifts/{shift}/close', [BillingController::class, 'closeShift'])->name('shifts.close');
    });

    Route::middleware('permission:printers.print')->group(function () {
        Route::get('/print/receipt/{order}', [BillingController::class, 'printReceipt'])->name('print.receipt');
        Route::get('/print/kot/{order}', [BillingController::class, 'printKot'])->name('print.kot');
        Route::get('/print/invoice/{order}', [BillingController::class, 'printInvoice'])->name('print.invoice');
        Route::get('/print/closing/{shift}', [BillingController::class, 'printClosingReport'])->name('print.closing');
    });

    // Inventory & Transfers (M11)
    Route::get('/inventory', [InventoryController::class, 'index'])->middleware('permission:inventory.view')->name('inventory.index');
    Route::get('/inventory/retail', [RetailStockController::class, 'index'])->middleware('permission:inventory.view')->name('inventory.retail');
    Route::get('/transfers', [InventoryController::class, 'transfers'])->middleware('permission:inventory.view')->name('transfers.index');
    Route::middleware('permission:inventory.manage')->group(function () {
        Route::post('/inventory/ingredients', [InventoryController::class, 'storeIngredient'])->name('inventory.ingredients.store');
        Route::post('/inventory/adjust', [InventoryController::class, 'adjust'])->name('inventory.adjust');
        Route::post('/inventory/retail', [RetailStockController::class, 'store'])->name('inventory.retail.store');
        Route::post('/inventory/retail/{menuItem}/add-stock', [RetailStockController::class, 'addStock'])->name('inventory.retail.add-stock');
        Route::put('/inventory/retail/{menuItem}', [RetailStockController::class, 'update'])->name('inventory.retail.update');
        Route::post('/inventory/retail/{menuItem}/toggle', [RetailStockController::class, 'toggle'])->name('inventory.retail.toggle');
        Route::post('/transfers', [InventoryController::class, 'storeTransfer'])->name('transfers.store');
        Route::post('/transfers/{transfer}/receive', [InventoryController::class, 'receiveTransfer'])->name('transfers.receive');
    });

    // Recipes (M12)
    Route::get('/recipes', [RecipeController::class, 'index'])->middleware('permission:inventory.view')->name('recipes.index');
    Route::middleware('permission:recipes.manage')->group(function () {
        Route::post('/recipes', [RecipeController::class, 'store'])->name('recipes.store');
        Route::post('/recipes/{recipe}/ingredients', [RecipeController::class, 'addIngredient'])->name('recipes.ingredients.store');
        Route::delete('/recipes/{recipe}/ingredients/{ingredient}', [RecipeController::class, 'removeIngredient'])->name('recipes.ingredients.destroy');
        Route::post('/recipes/recalculate', [RecipeController::class, 'recalculateAll'])->name('recipes.recalculate');
    });

    // Suppliers & Purchasing (M13)
    Route::get('/suppliers', [PurchasingController::class, 'suppliers'])->middleware('permission:purchasing.view')->name('suppliers.index');
    Route::get('/purchases', [PurchasingController::class, 'index'])->middleware('permission:purchasing.view')->name('purchases.index');
    Route::middleware('permission:purchasing.manage')->group(function () {
        Route::post('/suppliers', [PurchasingController::class, 'storeSupplier'])->name('suppliers.store');
        Route::post('/suppliers/{supplier}/payments', [PurchasingController::class, 'storeSupplierPayment'])->name('suppliers.payments');
        Route::post('/purchases', [PurchasingController::class, 'storePo'])->name('purchases.store');
        Route::post('/purchases/{purchaseOrder}/receive', [PurchasingController::class, 'receivePo'])->name('purchases.receive');
        Route::post('/purchases/returns', [PurchasingController::class, 'storeReturn'])->name('purchases.returns');
    });
    Route::post('/purchases/{purchaseOrder}/approve', [PurchasingController::class, 'approvePo'])->middleware('permission:purchasing.approve')->name('purchases.approve');

    // Customers (M14)
    Route::get('/customers', [CustomerController::class, 'index'])->middleware('permission:customers.view')->name('customers.index');
    Route::get('/customers/{customer}', [CustomerController::class, 'show'])->middleware('permission:customers.view')->name('customers.show');
    Route::middleware('permission:customers.manage')->group(function () {
        Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
        Route::post('/customers/{customer}/loyalty', [CustomerController::class, 'adjustLoyalty'])->name('customers.loyalty');
    });

    // Reservations (M15)
    Route::middleware('permission:reservations.manage')->group(function () {
        Route::get('/reservations', [ReservationController::class, 'index'])->name('reservations.index');
        Route::post('/reservations', [ReservationController::class, 'store'])->name('reservations.store');
        Route::post('/reservations/{reservation}/status', [ReservationController::class, 'updateStatus'])->name('reservations.status');
    });

    // Delivery (M16)
    Route::middleware('permission:delivery.manage')->group(function () {
        Route::get('/delivery', [DeliveryController::class, 'index'])->name('delivery.index');
        Route::post('/delivery/zones', [DeliveryController::class, 'storeZone'])->name('delivery.zones.store');
        Route::post('/delivery/{delivery}', [DeliveryController::class, 'update'])->name('delivery.update');
    });

    // Expenses (M18)
    Route::get('/expenses', [ExpenseController::class, 'index'])->middleware('permission:expenses.view')->name('expenses.index');
    Route::post('/expenses', [ExpenseController::class, 'store'])->middleware('permission:expenses.manage')->name('expenses.store');
    Route::post('/expenses/categories', [ExpenseController::class, 'storeCategory'])->middleware('permission:expenses.manage')->name('expenses.categories.store');
    Route::post('/expenses/{expense}/approve', [ExpenseController::class, 'approve'])->middleware('permission:expenses.approve')->name('expenses.approve');

    // Staff & Attendance (M19)
    Route::get('/staff', [StaffController::class, 'index'])->middleware('permission:staff.view')->name('staff.index');
    Route::middleware('permission:staff.manage')->group(function () {
        Route::post('/staff/employees', [StaffController::class, 'storeEmployee'])->name('staff.employees.store');
        Route::post('/staff/employees/{employee}/clock', [StaffController::class, 'clockInOut'])->name('staff.clock');
        Route::post('/staff/shifts', [StaffController::class, 'storeShift'])->name('staff.shifts.store');
    });

    // Reports (M20), Notifications (M21), Settings (M22)
    Route::get('/reports', [ReportController::class, 'index'])->middleware('permission:reports.view')->name('reports.index');
    Route::get('/notifications', [NotificationController::class, 'index'])->middleware('permission:notifications.view')->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::get('/settings/print-designer', [PrintDesignerController::class, 'index'])->name('print-designer.index');
        Route::post('/settings/print-designer/save', [PrintDesignerController::class, 'save'])->name('print-designer.save');
        Route::post('/settings/print-designer/logo', [PrintDesignerController::class, 'uploadLogo'])->name('print-designer.logo');
        Route::delete('/settings/print-designer/logo', [PrintDesignerController::class, 'removeLogo'])->name('print-designer.logo.delete');
        Route::post('/settings/print-designer/reset', [PrintDesignerController::class, 'reset'])->name('print-designer.reset');
    });
});
