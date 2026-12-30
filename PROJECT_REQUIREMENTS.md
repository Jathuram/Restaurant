# Restaurant365 — Project Requirements Specification

## 1. Overview
**Restaurant365** is a commercial, production-oriented, modular monolithic Restaurant Management and Point of Sale (POS) system built with Laravel 12, PHP 8.3, MySQL/MariaDB, Blade, Tailwind CSS v4, Alpine.js, Chart.js, and Lucide Icons.

- **Default Currency:** LKR (Sri Lankan Rupee)
- **Default Time Zone:** Asia/Colombo
- **Default Language:** English
- **Architecture:** Modular monolith with multi-branch data isolation
- **Configurability:** Business info, logo, currency, tax rate, service charge, receipt footer, invoice prefix, and printer profiles are all database-configurable.

## 2. User Roles (9)
1. Super Administrator (`super_admin`)
2. Restaurant Owner (`owner`)
3. Branch Manager (`branch_manager`)
4. Cashier (`cashier`)
5. Waiter (`waiter`)
6. Chef (`chef`)
7. Inventory Manager (`inventory_manager`)
8. Accountant (`accountant`)
9. Customer (`customer`)

## 3. Core Modules (M01 – M22)
- **M01:** Authentication, Security, RBAC, Sessions, Login Activity & Audit Logs
- **M02:** Administration Dashboard (live DB KPIs, charts, filters)
- **M03:** Branch Management (multi-branch pricing, availability, stock, staff)
- **M04:** Menu Management (categories, subcategories, items, variations, modifiers, combos, offers, recipes)
- **M05:** Table & Floor Management (dining areas, visual floor map, status automation, transfer/merge/split, QR codes)
- **M06:** Restaurant POS (touchscreen-friendly, dine-in/takeaway/delivery/online, hold/resume, split/merge, discounts, partial & mixed payments)
- **M07:** Kitchen Display System (KDS) with station filters, timers, priorities, auto-polling refresh
- **M08:** Waiter Management (mobile-friendly table & order workflow, served status, bill request)
- **M09:** Billing & Payment Management (invoices, payments, refunds, credit notes, cash registers & shift reconciliation)
- **M10:** Thermal Printer Management (80mm, 58mm, KOT, A4 invoice, closing report templates + configurable ESC/POS adapter layer)
- **M11:** Inventory & Ingredient Management (categories, units & conversions, batches, expiry, wastage, transfers, ledger)
- **M12:** Recipe & Food Cost Management (ingredient costing, margins, idempotent single-time stock deduction & reversal)
- **M13:** Supplier & Purchase Management (suppliers, POs, approval, GRNs, returns, payments, balances)
- **M14:** Customer Management (profiles, order history, loyalty points, membership tiers, feedback, balances)
- **M15:** Reservation Management (calendar, table allocation, deposits, conflict prevention, no-show)
- **M16:** Delivery Management (zones, charges, driver assignment, tracking, COD reconciliation)
- **M17:** Online Ordering & Digital Menu (public storefront, QR table ordering, cart, checkout, order tracking, feedback)
- **M18:** Expense Management (categories, expenses, attachments, approvals, reports)
- **M19:** Staff Management (employees, shifts, attendance clock-in/out, performance)
- **M20:** Reports & Analytics (sales, tax, discounts, refunds, inventory, purchasing, P&L, occupancy, kitchen + CSV/PDF/print)
- **M21:** Notifications (new orders, KDS, ready, low-stock, expiry, reservations, payments, read/unread)
- **M22:** System Settings (general, branding, tax/service, receipts, printers, payment methods, stock stage, backups, logs)
