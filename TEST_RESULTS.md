# Restaurant365 — Test Results

Date: 2026-12-28 (Final Regression Pass)

## 1. Automated Backend Suite — PHPUnit 11.5
- **Command:** `php artisan test`
- **Result:** **PASS** (`13 passed`, `0 failed`, `138 assertions`, `64.97s`)
- **Covered Workflows:** Login/logout, invalid login rejection, RBAC 403 enforcement (Chef, Waiter, Customer, unauthorized menu edit/combo/split/return/refund), cross-branch isolation (including branch pricing 403), 29 page renders, menu create/edit/branch pricing/combo meal CRUD, table creation, reservation conflict prevention, POS dine-in/takeaway/delivery → KDS → Waiter served, idempotent single-time stock deduction, duplicate POS idempotency, HTTP split & merge bills, partial & mixed payments, duplicate payment guard, refunds & credit notes, PO → approve → GRN stock receive, purchase returns (stock + supplier balance), inter-branch stock transfer, low-stock notification alert, QR online checkout & order tracker, expenses, 80mm/58mm/KOT/A4/PDF receipts, CSV & PDF reports.

## 2. Automated Browser E2E Suite — Playwright (Headless Google Chrome)
- **Command:** `npx playwright test`
- **Result:** **PASS** (`6 passed`, `0 failed`, `1.5m`)
- **JSON Report:** `docs/playwright-results.json`
- **Tests Executed:**
  1. `01. Authentication: login & logout` — **PASS** (`8.7s`)
  2. `02. RBAC & branch data isolation` — **PASS** (`10.3s`)
  3. `03. UI fixes & all 7 responsive viewports (360..1920)` — **PASS** (`43.3s`) — verified Dashboard at `360px`, `390px`, `768px`, `1024px`, `1280px`, `1440px`, `1920px`; zero KPI truncation at `1280px`; search icon padding `>= 36px` on `/pos` and `/digital-menu`; zero broken images; zero horizontal overflow at `360px` & `1440px` across `/menu`, `/tables`, `/purchases`, `/inventory`, `/reports`, `/reservations`, `/settings`.
  4. `04. Menu Edit, Branch Pricing & Combo Builder modals` — **PASS** (`7.0s`)
  5. `05. POS -> KDS -> Order Detail (Split Bill UI) -> Receipt Preview` — **PASS** (`19.1s`) — verified live Takeaway order, Split Bill UI submission redirecting to child order, 80mm receipt preview, live KDS indicator, Purchase Return form & ledger, P&L report heading.
  6. `06. Desktop Login Hero visual check at 1280px` — **PASS** (`2.1s`)
- **Console Errors:** `0`
- **Failed Network Requests (unexpected HTTP >= 400):** `0`
- **Broken Images:** `0`

## 3. External / Unverified Integrations
- Physical USB / Network ESC/POS thermal printer hardware output (browser print verified; adapters ready).
- Live SMTP email delivery (`MAIL_MAILER=log` locally).
- External live payment gateway APIs (local payment ledger verified).
