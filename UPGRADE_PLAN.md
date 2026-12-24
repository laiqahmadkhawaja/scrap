# ScrapBook SaaS — Stage 2 Implementation Plan (`UPGRADE_PLAN.md`)

## Phase 1: Design System, Security & Application Layout
- **Files:** `database_migration_v2.sql`, `config/db.php`, `includes/auth.php`, `assets/css/style.css`, `includes/header.php`, `includes/footer.php`
- **Changes:**
  - Apply Navy (`#14243A`, `#1D3557`), Accent Blue (`#2563EB`), Background (`#F5F7FB`), Success (`#16A36A`), Danger (`#DC4545`), Warning (`#E8A33A`).
  - Desktop left sidebar (collapsible/responsive) + compact topbar (company name, language toggle, online/offline badge, user menu) + mobile bottom nav.
  - Add CSRF token helpers (`csrf_token()`, `csrf_field()`, `verify_csrf()`), `client_tx_id` idempotency helper, and clean error logging.
- **Acceptance:** Sidebar & topbar render cleanly on desktop and mobile in both LTR (EN) and RTL (UR) with zero horizontal scroll.

## Phase 2: Premium Dashboard (`index.php`)
- **Changes:**
  - Welcome banner with company name, current date, quick-add dropdown/buttons.
  - 6 KPI Cards from live DB: Today Purchase, Today Sale, Today Net Profit, Today Expenses, Total Receivables, Total Payables.
  - 3 Chart.js charts (Purchase vs Sales 7d/30d, Profit Trend, Expense Breakdown by category).
  - Recent Trips clickable table, Outstanding Summary, Quick Actions, Recent Transactions feed.
- **Acceptance:** All KPIs and chart datasets match actual MySQL sums for the authenticated `company_id`.

## Phase 3: Trips, Weight Formula & Digital Kanda Parchi
- **Files:** `trips.php`, `trip_detail.php`, `kanda_parchi.php`
- **Changes:**
  - `trips.php`: Search by vehicle/driver, date range filter, status filter, pagination.
  - `trip_detail.php`: Weight Difference = `Source Weight - Kanda Weight` and Weight Diff % (`(Diff / Source) * 100`, safe zero check), transparent Profit Summary card, link to printable Kanda Parchi.
  - `kanda_parchi.php`: A4 & compact print-friendly Digital Kanda Parchi with company branding, weights, rate, total, and signature area.
- **Acceptance:** Trips filter/paginate accurately; Kanda Parchi prints cleanly.

## Phase 4: Parties, Ledger & Payments
- **Files:** `parties.php`, `party_ledger.php`, `payments.php`
- **Changes:**
  - `parties.php`: Search, type filter, opening & current balance, status badge.
  - `party_ledger.php`: Date-range filter, Debit/Credit/Running Balance columns, Opening/Closing summary, Print button, WhatsApp share link.
  - `payments.php`: Summary cards (Received, Paid, Net Cash Movement), direction & method filters, search, print, duplicate-submission prevention.
- **Acceptance:** Ledger closing balance matches `parties.php` current balance; WhatsApp link encodes statement summary.

## Phase 5: Expenses & Reporting Center
- **Files:** `expenses.php`, `reports.php`
- **Changes:**
  - `expenses.php`: Standalone & trip-linked expense entry, period filters (Today, Week, Month, Custom), category summary cards & Chart.js breakdown.
  - `reports.php`: 9 report types (Daily, Monthly, Trip Profit, Purchase, Sales, Expense, Party Outstanding, Weight Difference, Payment) with Print and CSV export.
- **Acceptance:** Every report filters by `company_id` and exports valid UTF-8 CSV.

## Phase 6: Bilingual EN/UR & RTL Polish
- **Files:** `includes/lang.php`, `assets/css/style.css`
- **Changes:** Complete translation keys for all new modules, forms, charts, and reports while preserving Nastaleeq typography (`line-height: 1.35`, readable font sizes).

## Phase 7: Offline PWA & Sync Hardening
- **Files:** `assets/js/offline-sync.js`, `api/sync.php`, `sw.js`
- **Changes:** Unique `client_tx_id` per queued submission, server-side tenant ownership checks on `trip_id`/`party_id`, last sync timestamp, retry/error feedback, logout cache cleanup.

## Phase 8: Super Admin & Global Settings
- **Files:** `admin/companies.php`, `settings.php`
- **Changes:** SaaS KPI cards (Total, Active, Trial, Expired, Suspended), view company modal, confirmation dialogs; `settings.php` for company name, phone, address, currency, weight unit, receipt footer.
