# Restaurant365 — Database Design

Engine: **MySQL / MariaDB (InnoDB, `utf8mb4_unicode_ci`)**

## Domain Table Groups
1. **Identity, Access & Audit:** `roles`, `permissions`, `role_permission`, `users`, `branches`, `branch_user`, `login_activities`, `audit_logs`, `sessions`, `password_reset_tokens`
2. **Configuration & UI:** `restaurant_settings`, `notifications`
3. **Floor & Tables:** `dining_areas`, `restaurant_tables`
4. **Menu & Recipes:** `menu_categories`, `menu_items`, `menu_variations`, `menu_modifiers`, `menu_item_modifiers`, `branch_menu_items`, `combo_items`, `recipes`, `recipe_ingredients`
5. **POS, Kitchen & Delivery:** `orders`, `order_items`, `order_item_modifiers`, `kitchen_tickets`, `kitchen_ticket_items`, `delivery_zones`, `delivery_orders`
6. **Billing & Cash Management:** `invoices`, `payments`, `refunds`, `cash_registers`, `cashier_shifts`, `cash_movements`
7. **Inventory & Purchasing:** `measurement_units`, `unit_conversions`, `ingredient_categories`, `ingredients`, `inventory_stocks`, `inventory_batches`, `inventory_movements`, `stock_transfers`, `stock_transfer_items`, `suppliers`, `purchase_orders`, `purchase_order_items`, `goods_received_notes`, `goods_received_note_items`, `purchase_returns`, `purchase_return_items`, `supplier_payments`
8. **CRM & Reservations:** `customers`, `loyalty_transactions`, `reservations`, `customer_feedback`
9. **Expenses & HR:** `expense_categories`, `expenses`, `employees`, `staff_shifts`, `attendances`

## Accounting Basis
Financial reports use **Accrual-style Order Recognition** for sales revenue (completed/paid/served non-cancelled orders excluding refunded amounts), **Cash Basis** for cash drawer reconciliation (actual payments received by method less cash refunds), and **COGS** derived from recipe ingredient costs / recorded unit cost on inventory movements. Each report explicitly displays its basis.
