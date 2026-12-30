# Restaurant365 — Restaurant Management & POS System

**Restaurant365** is a full-stack, multi-branch Restaurant Management and Point of Sale (POS) system built with **Laravel 12**, **PHP 8.3**, **MariaDB / MySQL**, **Blade**, **Tailwind CSS v4**, **Alpine.js**, **Chart.js**, **Lucide Icons**, **DomPDF**, and **Bacon QR Code**.

- **Default Currency:** LKR (Sri Lankan Rupee)
- **Default Time Zone:** Asia/Colombo
- **Default Language:** English
- **Application URL:** `http://127.0.0.1:8000`
- **Public Digital Menu:** `http://127.0.0.1:8000/digital-menu`

## Development Login Credentials (Local Only)
> ⚠️ **Security Warning:** Change or remove these seeded accounts before deploying to production.

Password for all development accounts: `Password@123`

| Role | Email | Default Home |
|---|---|---|
| Super Administrator | `admin@restaurant365.lk` | `/dashboard` |
| Restaurant Owner | `owner@restaurant365.lk` | `/dashboard` |
| Branch Manager (Colombo) | `manager@restaurant365.lk` | `/dashboard` |
| Branch Manager (Kandy) | `kandymanager@restaurant365.lk` | `/dashboard` |
| Cashier | `cashier@restaurant365.lk` | `/pos` |
| Waiter | `waiter@restaurant365.lk` | `/waiter` |
| Chef | `chef@restaurant365.lk` | `/kds` |
| Inventory Manager | `inventory@restaurant365.lk` | `/dashboard` |
| Accountant | `accountant@restaurant365.lk` | `/dashboard` |
| Customer | `customer@restaurant365.lk` | `/digital-menu` |

## Installation & Startup
```bash
composer install
cp .env.example .env
php artisan key:generate
# Configure DB_CONNECTION=mysql, DB_DATABASE=restaurant365, DB_USERNAME, DB_PASSWORD in .env
php artisan migrate --seed
php artisan storage:link
npm install && npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

## Running Automated Tests
```bash
php artisan test
```

## Key Features (M01–M22)
- Multi-branch RBAC with server-side branch isolation, login activity, and audit trail
- Live database-driven Admin Dashboard (Chart.js sales trends & payment breakdown)
- Menu Management (10 categories, 60 items, variations, modifiers, offers, branch overrides)
- Visual Floor & Table Management (status automation, merge/unmerge, printable QR stands)
- Touchscreen POS (Dine-in, Takeaway, Delivery, Online, hold/resume, split/merge, mixed & partial payments, change calc)
- Live Kitchen Display System (auto-refresh polling, station filters, timers, delayed indicators, priority rush orders)
- Waiter Panel, Billing, Invoices, Credit Notes/Refunds, Cash Drawer Shift Reconciliation
- Thermal Receipt (80mm/58mm), KOT, A4 Invoice (HTML + PDF), Closing Report + configurable ESC/POS adapter layer
- Inventory Ledger (kg↔g, L↔ml, box↔pcs conversions, FIFO batches, expiry alerts, wastage, inter-branch transfers)
- Recipes & Food Costing with **idempotent single-time order deduction & cancellation reversal**
- Suppliers, Purchase Orders, Approvals, Goods Received Notes (GRN), Returns, Supplier Payments
- Customers, Loyalty Points & Tiers, Conflict-checked Reservations, Delivery Zones & Tracking
- Public Digital Menu, Dine-In QR Ordering, Live Order Tracking, Guest Feedback
- Expenses (attachments + approval), Staff, Shifts, Clock-in/out Attendance
- Reports & Analytics (CSV, PDF, Print) with explicit accounting basis
- Notification Center & System Settings

## Known Limitations
- **Physical Thermal Printer Hardware:** Browser printing (80mm, 58mm, KOT, A4, Closing Report) is fully functional and tested. USB/Network ESC/POS drivers (`App\Services\Printing\NetworkEscPosDriver`, `UsbEscPosDriver`) are implemented as configurable integration adapters and have **not** been tested against physical printer hardware.
- **Email Delivery:** Local environment uses `MAIL_MAILER=log`; configure SMTP in `.env` for live password reset emails.
- **External Payment Gateways:** Core cash/card/bank/QR payment recording runs locally without paid external gateway subscriptions.
