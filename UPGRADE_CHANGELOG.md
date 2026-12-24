# ScrapBook SaaS — Upgrade Changelog (`UPGRADE_CHANGELOG.md`)

**Date:** 2026-12-24  
**Version:** v2.0 (Commercial ERP & UI/UX Upgrade)

---

## Summary of Changes

### 1. Design System & Application Shell
- **`assets/css/style.css`:** Implemented the Financial SaaS palette (`#14243A` Primary Navy, `#1D3557` Secondary Navy, `#2563EB` Accent Blue, `#F5F7FB` Background, `#16A36A` Success, `#DC4545` Danger, `#E8A33A` Warning, `#E5EAF1` Borders). Added desktop sticky sidebar, compact topbar, KPI card styling, print rules (`@media print`), and compact Urdu Nastaleeq typography (`20px` base, `1.35` line-height).
- **`includes/header.php` & `includes/footer.php`:** Added desktop left sidebar, mobile offcanvas sidebar, compact topbar with online/offline status badge, language switcher (`EN` / `اردو`), user profile dropdown, Chart.js 4.4.4, and mobile bottom navigation.

### 2. Security, Idempotency & Database Migration
- **`database_migration_v2.sql`:** Added `address`, `currency`, `weight_unit`, `receipt_footer` to `companies`, and `client_tx_id` unique indexes (`uq_*_tx`) to `trips`, `purchases`, `sales`, `expenses`, and `payments` with a documented rollback script.
- **`config/db.php` & `includes/auth.php`:** Added CSRF token helpers (`csrf_token()`, `csrf_field()`, `verify_csrf()`, `require_valid_csrf()`), idempotency helpers (`generate_tx_id()`, `tx_field()`, `is_duplicate_tx()`), configurable currency/weight formatting, and `error_log()` error handling.

### 3. Premium Dashboard (`index.php`)
- Added Welcome banner with quick-add actions.
- Added 6 live-DB KPI cards: Today's Purchase, Today's Sale, Today's Net Profit, Today's Expenses, Total Receivables, Total Payables.
- Added 3 Chart.js charts: Purchase vs Sales (7D/30D), Profit Trend, and Expense Breakdown (30D).
- Added Quick Actions grid, Outstanding Summary, clickable Recent Trips table, and Recent Transactions feed.

### 4. Trips, Weight Formula & Digital Kanda Parchi
- **`trips.php`:** Added search by vehicle/driver/route, date-range & status filters, pagination (15/page), CSRF, and `client_tx_id` protection.
- **`trip_detail.php`:** Updated Weight Difference formula to `Source Weight - Kanda Weight` and `Weight Diff % = (Diff / Source) * 100` (safe zero-division handling), added 5 summary cards, Sections A–D including transparent Profit Summary, trip status toggle, and print links.
- **`kanda_parchi.php`:** Created printable Digital Kanda Parchi (A4 & compact receipt modes) with company branding, weights, rate, total, and signature blocks.

### 5. Parties, Ledger, Payments, Expenses & Reporting Center
- **`parties.php` & `party_ledger.php`:** Added search, type filter, Opening/Current balance, Debit/Credit/Running Balance ledger, date-range filter, Print, and URL-encoded WhatsApp share.
- **`payments.php`:** Added Received/Paid/Net Cash summary cards, direction & method filters, search, Print, and duplicate-submission protection.
- **`expenses.php`:** Created dedicated Expense Management page with Today/Week/Month/Custom filters, category breakdown chart, and optional trip linking.
- **`reports.php`:** Upgraded into a 9-report center (Daily, Monthly, Trip Profit, Purchase, Sales, Expense, Party Outstanding, Weight Diff, Payment) with Print and UTF-8 BOM CSV export.

### 6. Offline PWA, Settings & Super Admin
- **`assets/js/offline-sync.js`, `api/sync.php`, `sw.js`, `logout.php`:** Added unique `client_tx_id` per queued entry, server-side tenant ownership checks on `trip_id`/`party_id`, duplicate skipping, last-sync timestamp, retry UI, and cache cleanup on logout.
- **`settings.php`:** Created Global Company Settings page.
- **`admin/companies.php`:** Added 5 SaaS KPI cards (Total, Active, Trial, Expired, Suspended), CSRF protection, and confirmation prompts.
