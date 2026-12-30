# Restaurant365 — Role & Permission Matrix

Enforced server-side by `App\Http\Middleware\CheckPermission`, `App\Models\User::hasPermission()`, and `App\Services\BranchContextService`.

## Branch-Level Data Isolation
- **Global Scope (`super_admin`, `owner`):** May access all branches and switch active branch context via `/branch/switch`.
- **Assigned-Branch Scope (`branch_manager`, `cashier`, `waiter`, `chef`, `inventory_manager`, `accountant`):** Strictly restricted to branches listed in `branch_user` / `default_branch_id`. Cross-branch requests return HTTP `403`.
- **Public / Customer (`customer`):** Limited to `/digital-menu`, `/qr/{token}`, `/online/checkout`, `/track-order`, and `/feedback`.

## Role Overview
| Role | Slug | Default Home | Scope |
|---|---|---|---|
| Super Administrator | `super_admin` | `/dashboard` | All branches (retains all permissions) |
| Restaurant Owner | `owner` | `/dashboard` | All branches |
| Branch Manager | `branch_manager` | `/dashboard` | Assigned branches |
| Cashier | `cashier` | `/pos` | Assigned branches |
| Waiter | `waiter` | `/waiter` | Assigned branches |
| Chef | `chef` | `/kds` | Assigned branches |
| Inventory Manager | `inventory_manager` | `/dashboard` | Assigned branches |
| Accountant | `accountant` | `/dashboard` | Assigned branches |
| Customer | `customer` | `/digital-menu` | Public / own orders |

## Module Permission Matrix
Legend: **✓** Granted by default | **—** Denied (HTTP 403)

| Module / Permission Slug | Super Admin | Owner | Branch Mgr | Cashier | Waiter | Chef | Inv. Mgr | Accountant | Customer |
|---|---|---|---|---|---|---|---|---|---|
| `dashboard.view` | ✓ | ✓ | ✓ | ✓ | — | — | ✓ | ✓ | — |
| `branches.view` | ✓ | ✓ | ✓ | — | — | — | — | — | — |
| `branches.manage` | ✓ | ✓ | — | — | — | — | — | — | — |
| `users.manage` | ✓ | ✓ | — | — | — | — | — | — | — |
| `audit.view` | ✓ | ✓ | ✓ | — | — | — | — | ✓ | — |
| `menu.view` | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | — | — |
| `menu.manage` | ✓ | ✓ | ✓ | — | — | — | — | — | — |
| `tables.view` | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — |
| `tables.manage` | ✓ | ✓ | ✓ | — | — | — | — | — | — |
| `pos.access` | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — |
| `orders.view` | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — |
| `orders.create` | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — |
| `orders.update` | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — |
| `orders.cancel` | ✓ | ✓ | ✓ | — | — | — | — | — | — |
| `orders.discount` | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — |
| `orders.split_merge` | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — |
| `kds.access` | ✓ | ✓ | ✓ | — | — | ✓ | — | — | — |
| `waiter.access` | ✓ | ✓ | ✓ | — | ✓ | — | — | — | — |
| `billing.view` | ✓ | ✓ | ✓ | ✓ | — | — | — | ✓ | — |
| `payments.record` | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — |
| `refunds.process` | ✓ | ✓ | ✓ | — | — | — | — | ✓ | — |
| `cash_shifts.manage` | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — |
| `printers.print` | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — |
| `inventory.view` | ✓ | ✓ | ✓ | — | — | ✓ | ✓ | — | — |
| `inventory.manage` | ✓ | ✓ | ✓ | — | — | — | ✓ | — | — |
| `recipes.manage` | ✓ | ✓ | ✓ | — | — | — | ✓ | — | — |
| `purchasing.view` | ✓ | ✓ | ✓ | — | — | — | ✓ | ✓ | — |
| `purchasing.manage` | ✓ | ✓ | ✓ | — | — | — | ✓ | — | — |
| `purchasing.approve` | ✓ | ✓ | ✓ | — | — | — | — | — | — |
| `customers.view` | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — |
| `customers.manage` | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — |
| `reservations.manage` | ✓ | ✓ | ✓ | ✓ | ✓ | — | — | — | — |
| `delivery.manage` | ✓ | ✓ | ✓ | ✓ | — | — | — | — | — |
| `expenses.view` | ✓ | ✓ | ✓ | — | — | — | — | ✓ | — |
| `expenses.manage` | ✓ | ✓ | ✓ | — | — | — | — | ✓ | — |
| `expenses.approve` | ✓ | ✓ | ✓ | — | — | — | — | ✓ | — |
| `staff.view` | ✓ | ✓ | ✓ | — | — | — | — | — | — |
| `staff.manage` | ✓ | ✓ | ✓ | — | — | — | — | — | — |
| `reports.view` | ✓ | ✓ | ✓ | — | — | — | ✓ | ✓ | — |
| `notifications.view` | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | ✓ | — |
| `settings.manage` | ✓ | ✓ | — | — | — | — | — | — | — |

Permissions (except `super_admin`) can be customized live under **Administration → Users & Roles → Role Permissions Matrix**.
