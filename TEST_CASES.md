# Restaurant365 — Test Cases Matrix

| ID | Scenario | Verification Type | Status |
|---|---|---|---|
| TC-01 | User authentication (valid login & logout) | PHPUnit + Playwright | PASS |
| TC-02 | Invalid login rejected & logged | PHPUnit | PASS |
| TC-03 | Role & permission restrictions (Chef, Waiter, Customer, unauthorized mutations) | PHPUnit + Playwright | PASS |
| TC-04 | Branch data isolation (Colombo Manager blocked from Kandy orders, switch & pricing) | PHPUnit + Playwright | PASS |
| TC-05 | All 29 major web routes render HTTP 200 | PHPUnit | PASS |
| TC-06 | Menu item creation & Edit Menu Item modal | PHPUnit + Playwright | PASS |
| TC-07 | Multi-branch pricing & availability management | PHPUnit + Playwright | PASS |
| TC-08 | Combo Meal component builder (add, edit qty, remove, savings calc) | PHPUnit + Playwright | PASS |
| TC-09 | Table creation & visual floor plan | PHPUnit + Playwright | PASS |
| TC-10 | Reservation overlap conflict prevention | PHPUnit | PASS |
| TC-11 | POS Dine-in, Takeaway & Delivery order creation | PHPUnit + Playwright | PASS |
| TC-12 | POS → KDS live ticket → Ready → Waiter Served workflow | PHPUnit + Playwright | PASS |
| TC-13 | Idempotent single-time ingredient stock deduction | PHPUnit | PASS |
| TC-14 | Duplicate POS submission idempotency key prevention | PHPUnit | PASS |
| TC-15 | Split bill (UI + HTTP endpoint) into child order | PHPUnit + Playwright | PASS |
| TC-16 | Merge bill into primary order | PHPUnit | PASS |
| TC-17 | Partial payment & mixed payment (Cash + Card) | PHPUnit | PASS |
| TC-18 | Duplicate payment prevention (idempotency key) | PHPUnit | PASS |
| TC-19 | Refund & credit note issuance | PHPUnit | PASS |
| TC-20 | Purchase Order → Approval → GRN stock receive (`kg → g`) | PHPUnit | PASS |
| TC-21 | Purchase Return (UI + stock deduction + supplier balance reduction) | PHPUnit + Playwright | PASS |
| TC-22 | Inter-branch stock transfer dispatch & receive | PHPUnit | PASS |
| TC-23 | Low-stock notification alert trigger | PHPUnit | PASS |
| TC-24 | Public QR menu ordering & live order tracker | PHPUnit + Playwright | PASS |
| TC-25 | Expense registration, category creation & approval | PHPUnit | PASS |
| TC-26 | Thermal receipts (80mm / 58mm), KOT, A4 Invoice (HTML + PDF), QR stand | PHPUnit + Playwright | PASS |
| TC-27 | Reports & analytics (P&L, CSV & PDF exports) | PHPUnit + Playwright | PASS |
| TC-28 | Console errors, network failures (`>= 400`), & broken images | Playwright | PASS (0 errors) |
| TC-29 | Responsive layouts (`360px`, `390px`, `768px`, `1024px`, `1280px`, `1440px`, `1920px`) | Playwright | PASS (0 overflow) |
| TC-30 | Desktop `/login` hero visual & `/pos` / `/digital-menu` search icon padding | Playwright | PASS |
