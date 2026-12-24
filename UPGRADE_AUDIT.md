# ScrapBook SaaS — Stage 1 Full Project Audit (`UPGRADE_AUDIT.md`)

**Audit Date:** 2026-12-24  
**Scope:** Complete codebase inspection of `c:\xampp\htdocs\Scrape` (Core PHP 8.2 Non-MVC, MySQL PDO, Bootstrap 5, PWA).

---

## 1. Existing Architecture
- **Pattern:** Procedural Core PHP (Non-MVC) with shared includes (`config/db.php`, `includes/auth.php`, `includes/lang.php`, `includes/header.php`, `includes/footer.php`).
- **Database:** MySQL (`scrap_saas`) via PDO with prepared statements (`ATTR_EMULATE_PREPARES = false`).
- **Multi-Tenancy:** Single-database `company_id` tenant isolation across `parties`, `trips`, `purchases`, `sales`, `expenses`, `payments`.
- **Frontend:** Bootstrap 5.3.3 CDN (LTR + RTL), Bootstrap Icons 1.11.3, custom `assets/css/style.css`, Vanilla JS (`assets/js/offline-sync.js`).
- **PWA / Offline:** `manifest.json`, `sw.js` (`scrapbook-pwa-v2`), `localStorage` queue synced to `api/sync.php`.

---

## 2. Existing Features
1. Phone-number authentication (`login.php`) & 14-day free trial signup (`register.php`).
2. Super Admin SaaS tenant management (`admin/companies.php`).
3. Trips / Gaadiyan (`trips.php`, `trip_detail.php`) with purchases, Kanda sales, and expenses.
4. Weight comparison (`source_weight_kg` vs `kanda_weight_kg`).
5. Parties & running ledger (`parties.php`, `party_ledger.php`).
6. Cash, JazzCash, EasyPaisa, Bank payments (`payments.php`).
7. Daily & date-range reports (`reports.php`).
8. English & Urdu RTL interface (`includes/lang.php`).
9. Offline PWA & sync queue (`sw.js`, `assets/js/offline-sync.js`, `api/sync.php`).

---

## 3. Design & UX Problems Identified
1. **Layout Shell:** Uses a basic top navbar instead of a commercial-grade SaaS desktop sidebar + compact topbar + mobile bottom nav.
2. **Dashboard (`index.php`):** Only 4 basic KPI cards and a small recent trips table. Missing Receivables/Payables KPIs, Chart.js analytics (Purchase vs Sales, Profit Trend, Expense Breakdown), Outstanding Summary, Quick Actions for desktop, and Recent Transactions feed.
3. **Trips (`trips.php`, `trip_detail.php`):** Missing search by vehicle/driver, pagination, Weight Difference Percentage (`(Source - Kanda) / Source * 100`), transparent Profit Summary section, and printable **Digital Kanda Parchi**.
4. **Weight Sign Convention:** Previously `wDiff = kanda_weight - source_weight`. Prompt specifies: `Weight Difference = Source Weight - Kanda Weight` and `Weight Difference Percentage = (Weight Difference / Source Weight) * 100` (with safe zero-division handling).
5. **Parties & Ledger (`parties.php`, `party_ledger.php`):** Missing search/filter on party list, Debit/Credit columns, date-range filter on ledger, printable statement, and WhatsApp share button.
6. **Payments (`payments.php`):** Missing summary cards (Total Received, Total Paid, Net Cash Movement), method/direction filters, search, and print view.
7. **Expenses:** No dedicated `expenses.php` page for standalone daily expenses, category breakdown, and period filters (`Today`, `This Week`, `This Month`, `Custom`).
8. **Reports (`reports.php`):** Only has a single daily breakdown view. Missing tabbed/switched report views (Daily, Monthly, Trip Profit, Purchase, Sales, Expense, Party Outstanding, Weight Difference, Payment), Print, and CSV export.
9. **Settings:** No `settings.php` for configuring company name, phone, address, currency, weight unit, and receipt branding.
10. **Super Admin (`admin/companies.php`):** Missing SaaS KPI summary cards (Total, Active, Trial, Expired, Suspended) and confirmation prompts on suspend/activate.

---

## 4. Security & Data Integrity Concerns Identified
1. **CSRF Protection:** None of the POST forms or `api/sync.php` validate a CSRF token.
2. **Duplicate Financial Submissions:** Double-clicking submit on `payments.php`, `trip_detail.php`, or offline sync retries in `api/sync.php` can create duplicate rows. Need `client_tx_id` / idempotency token and submit-button disabling.
3. **Offline Sync Validation (`api/sync.php`):** Needs explicit verification that `trip_id` and `party_id` belong to `$_SESSION['company_id']` before inserting `purchases`, `sales`, or `payments`, plus per-item error reporting and `last_sync_at` tracking.
4. **Service Worker Caching (`sw.js`):** Caches authenticated PHP pages (`index.php`, `trips.php`, etc.) in `CACHE_NAME`. Should keep static shell cached and avoid exposing authenticated financial responses if user logs out (`logout.php` should clear dynamic cache or SW should be careful).
5. **Error Exposure:** `config/db.php` outputs raw `$e->getMessage()` on DB failure; should log errors and show a clean message in production.

---

## 5. Files to Create / Modify
- **New Files:**
  - `database_migration_v2.sql` (Company settings columns + `client_tx_id` idempotency columns + rollback SQL)
  - `expenses.php` (Dedicated Expense Management)
  - `kanda_parchi.php` (Printable Digital Kanda Parchi)
  - `settings.php` (Global Company Settings)
  - `UPGRADE_PLAN.md`, `UPGRADE_CHANGELOG.md`, `TESTING_REPORT.md`
- **Modified Files:**
  - `config/db.php`, `includes/auth.php`, `includes/lang.php`, `includes/header.php`, `includes/footer.php`, `assets/css/style.css`
  - `index.php`, `trips.php`, `trip_detail.php`, `parties.php`, `party_ledger.php`, `payments.php`, `reports.php`, `admin/companies.php`
  - `assets/js/offline-sync.js`, `api/sync.php`, `sw.js`
