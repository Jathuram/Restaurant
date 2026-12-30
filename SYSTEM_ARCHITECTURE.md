# Restaurant365 — System Architecture

## 1. Architectural Pattern
Restaurant365 is implemented as a **modular monolithic Laravel 12 application** using clean separation of concerns:

```
HTTP Request -> Middleware (Auth, ActiveUser, BranchContext, Role/Permission, RateLimit)
             -> FormRequest / Server-side Validation
             -> Controller (thin orchestration)
             -> Domain Services (OrderService, PaymentService, InventoryService,
                                 RecipeCostService, ReservationService, KitchenService,
                                 ReportService, PrintingService, AuditLogService,
                                 NotificationService, QrCodeService, SettingService)
             -> Eloquent Models & Database Transactions (InnoDB, fixed decimals)
             -> Blade Views / JSON API / DomPDF / CSV Stream
```

## 2. Multi-Branch Data Isolation
- Every operational record carries a `branch_id` foreign key.
- `Super Administrator` and `Restaurant Owner` may access all branches and switch active branch context via the topbar selector (`session('active_branch_id')`).
- Branch-scoped roles (`Branch Manager`, `Cashier`, `Waiter`, `Chef`, `Inventory Manager`, `Accountant`) are restricted to branches assigned via `branch_user` / `default_branch_id`.
- Server-side middleware and service-level authorization reject cross-branch read/write attempts with HTTP 403.

## 3. Financial & Inventory Integrity
- All monetary columns use `DECIMAL(12,2)` (unit costs `DECIMAL(12,4)`, quantities `DECIMAL(14,4)`).
- Order creation, payment capture, split/merge, refund, GRN receiving, stock transfer, and recipe deduction execute inside `DB::transaction()` with row locking (`lockForUpdate()`) where balances or stock mutate.
- Idempotency keys protect:
  - `orders.idempotency_key`
  - `payments.idempotency_key`
  - `inventory_movements.idempotency_key` (guarantees recipe deduction runs exactly once per order).
- Finalized financial records (orders, invoices, payments, refunds, inventory movements) are never permanently deleted.

## 4. Real-Time / Live Refresh Design
- KDS and Waiter status views poll lightweight JSON endpoints every 5 seconds with ETags/timestamps and subtle audio/visual alerts for new orders and delayed tickets, requiring no external paid WebSocket SaaS to run locally.

## 5. Printer Integration Layer
- Browser-printable Blade templates for 80mm thermal receipt, 58mm thermal receipt, Kitchen Order Ticket (KOT), A4 tax invoice, and Cashier Closing Report.
- `App\Services\Printing\EscPosPrinterAdapter` interface with `BrowserPrintDriver` (active default) and `NetworkEscPosDriver` / `UsbEscPosDriver` configurable stubs ready for physical ESC/POS hardware.
