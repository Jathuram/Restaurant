<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Dashboard & Branches
            ['dashboard.view', 'View Dashboard', 'dashboard'],
            ['branches.view', 'View Branches', 'branches'],
            ['branches.manage', 'Manage Branches', 'branches'],
            // Users, Roles, Security
            ['users.manage', 'Manage Users & Roles', 'security'],
            ['audit.view', 'View Audit Logs', 'security'],
            // Menu
            ['menu.view', 'View Menu', 'menu'],
            ['menu.manage', 'Manage Menu & Pricing', 'menu'],
            // Tables & Floor
            ['tables.view', 'View Tables', 'tables'],
            ['tables.manage', 'Manage Tables & Areas', 'tables'],
            // POS & Orders
            ['pos.access', 'Access POS', 'pos'],
            ['orders.view', 'View Orders', 'orders'],
            ['orders.create', 'Create Orders', 'orders'],
            ['orders.update', 'Modify Orders', 'orders'],
            ['orders.cancel', 'Cancel Orders', 'orders'],
            ['orders.discount', 'Apply Discounts', 'orders'],
            ['orders.split_merge', 'Split & Merge Bills', 'orders'],
            // Kitchen & Waiter
            ['kds.access', 'Access Kitchen Display', 'kds'],
            ['waiter.access', 'Access Waiter Panel', 'waiter'],
            // Billing & Payments
            ['billing.view', 'View Invoices & Payments', 'billing'],
            ['payments.record', 'Record Payments', 'billing'],
            ['refunds.process', 'Process Refunds', 'billing'],
            ['cash_shifts.manage', 'Manage Cash Drawers & Shifts', 'billing'],
            ['printers.print', 'Print Receipts & KOT', 'billing'],
            // Inventory & Recipes
            ['inventory.view', 'View Inventory', 'inventory'],
            ['inventory.manage', 'Manage Ingredients & Stock', 'inventory'],
            ['recipes.manage', 'Manage Recipes & Costs', 'inventory'],
            // Suppliers & Purchasing
            ['purchasing.view', 'View Suppliers & POs', 'purchasing'],
            ['purchasing.manage', 'Manage Purchases & GRNs', 'purchasing'],
            ['purchasing.approve', 'Approve Purchase Orders', 'purchasing'],
            // CRM, Reservations, Delivery
            ['customers.view', 'View Customers', 'customers'],
            ['customers.manage', 'Manage Customers & Loyalty', 'customers'],
            ['reservations.manage', 'Manage Reservations', 'reservations'],
            ['delivery.manage', 'Manage Deliveries', 'delivery'],
            // Expenses & Staff
            ['expenses.view', 'View Expenses', 'expenses'],
            ['expenses.manage', 'Manage Expenses', 'expenses'],
            ['expenses.approve', 'Approve Expenses', 'expenses'],
            ['staff.view', 'View Staff & Attendance', 'staff'],
            ['staff.manage', 'Manage Staff & Shifts', 'staff'],
            // Reports, Notifications, Settings
            ['reports.view', 'View Reports & Analytics', 'reports'],
            ['notifications.view', 'View Notifications', 'notifications'],
            ['settings.manage', 'Manage System Settings', 'settings'],
        ];

        $permIdsBySlug = [];
        foreach ($permissions as [$slug, $name, $module]) {
            $perm = Permission::updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'module' => $module, 'description' => $name]
            );
            $permIdsBySlug[$slug] = $perm->id;
        }

        $roles = [
            'super_admin' => ['Super Administrator', 'Full unrestricted system access across all branches', array_keys($permIdsBySlug)],
            'owner' => ['Restaurant Owner', 'Full business oversight across all branches', array_keys($permIdsBySlug)],
            'branch_manager' => ['Branch Manager', 'Full operational management for assigned branches', [
                'dashboard.view', 'branches.view', 'menu.view', 'menu.manage', 'tables.view', 'tables.manage',
                'pos.access', 'orders.view', 'orders.create', 'orders.update', 'orders.cancel', 'orders.discount',
                'orders.split_merge', 'kds.access', 'waiter.access', 'billing.view', 'payments.record',
                'refunds.process', 'cash_shifts.manage', 'printers.print', 'inventory.view', 'inventory.manage',
                'recipes.manage', 'purchasing.view', 'purchasing.manage', 'purchasing.approve',
                'customers.view', 'customers.manage', 'reservations.manage', 'delivery.manage',
                'expenses.view', 'expenses.manage', 'expenses.approve', 'staff.view', 'staff.manage',
                'reports.view', 'notifications.view', 'audit.view',
            ]],
            'cashier' => ['Cashier', 'POS ordering, billing, payments, shifts and receipts', [
                'dashboard.view', 'menu.view', 'tables.view', 'pos.access', 'orders.view', 'orders.create',
                'orders.update', 'orders.discount', 'orders.split_merge', 'billing.view', 'payments.record',
                'cash_shifts.manage', 'printers.print', 'customers.view', 'customers.manage',
                'reservations.manage', 'delivery.manage', 'notifications.view',
            ]],
            'waiter' => ['Waiter', 'Table ordering, order serving and bill requests', [
                'menu.view', 'tables.view', 'waiter.access', 'orders.view', 'orders.create', 'orders.update',
                'reservations.manage', 'customers.view', 'printers.print', 'notifications.view',
            ]],
            'chef' => ['Chef', 'Kitchen Display System and recipe reference', [
                'kds.access', 'orders.view', 'menu.view', 'inventory.view', 'notifications.view',
            ]],
            'inventory_manager' => ['Inventory Manager', 'Stock, ingredients, recipes, suppliers and purchasing', [
                'dashboard.view', 'menu.view', 'inventory.view', 'inventory.manage', 'recipes.manage',
                'purchasing.view', 'purchasing.manage', 'reports.view', 'notifications.view',
            ]],
            'accountant' => ['Accountant', 'Financial billing, expenses, supplier payments and reports', [
                'dashboard.view', 'billing.view', 'refunds.process', 'expenses.view', 'expenses.manage',
                'expenses.approve', 'purchasing.view', 'reports.view', 'audit.view', 'notifications.view',
            ]],
            'customer' => ['Customer', 'Online ordering and personal order tracking', []],
        ];

        foreach ($roles as $slug => [$name, $desc, $permSlugs]) {
            $role = Role::updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'description' => $desc, 'is_system' => true]
            );
            $ids = array_values(array_filter(array_map(fn ($s) => $permIdsBySlug[$s] ?? null, $permSlugs)));
            $role->permissions()->sync($ids);
        }
    }
}
