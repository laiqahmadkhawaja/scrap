# ScrapBook SaaS — Testing Report (`TESTING_REPORT.md`)

**Test Date:** 2026-12-24  
**Environment:** Windows, XAMPP (PHP 8.2.12, Apache, MySQL/MariaDB), `http://localhost/Scrape/`

---

## 1. PHP Syntax Verification (`php -l`)
All 20 PHP files passed `php -l` with **0 syntax errors**:
- `index.php`, `login.php`, `register.php`, `logout.php`
- `trips.php`, `trip_detail.php`, `kanda_parchi.php`
- `parties.php`, `party_ledger.php`, `payments.php`
- `expenses.php`, `reports.php`, `settings.php`
- `admin/companies.php`, `api/sync.php`
- `config/db.php`, `includes/auth.php`, `includes/lang.php`, `includes/header.php`, `includes/footer.php`

---

## 2. Database Migration & Financial Calculation Verification
- **Migration:** `database_migration_v2.sql` applied cleanly to `scrap_saas`; all 8 tables (`companies`, `users`, `parties`, `trips`, `purchases`, `sales`, `expenses`, `payments`) verified.
- **Live Data Calculation Check (Company #1 — Al-Madina Scrap Traders):**
  - Trip #1 (`Suzuki Mazda`):
    - Total Purchase: `6,000.0 kg` / `Rs. 570,000`
    - Total Sale (Kanda): `5,980.0 kg` / `Rs. 717,600`
    - Weight Difference (`Source - Kanda`): `+20.0 kg` (`0.33%`)
    - Total Expenses: `Rs. 1,000`
    - Net Profit (`Sale - Purchase - Expenses`): `Rs. 146,600`

---

## 3. Browser & Visual QA Verification
Verified via headless browser on `http://localhost/Scrape/`:
- **Login (`login.php`):** Logged in with `03001234567` / `123456`, redirected to `index.php`.
- **Dashboard (`index.php`):**
  - Desktop sidebar, compact topbar, 6 KPI cards, all 3 Chart.js canvases (`Purchase vs Sales`, `Profit Trend`, `Expense Breakdown`), Quick Actions, Outstanding Summary, Recent Trips, and Recent Transactions rendered cleanly.
- **Trip Detail (`trip_detail.php?id=1`):**
  - All 5 summary cards and Sections A–D rendered accurately.
- **Urdu RTL Mode (`?lang=ur`):**
  - `<html lang="ur" dir="rtl">` applied; sidebar moved to right, Nastaleeq typography and cards mirrored cleanly without overlapping.
- **Console Errors:** **0 JavaScript console errors** observed across all tested pages.
- **Host-Verified Screenshot:** `C:/Users/Laiq Ahmad Khawaja/.gemini/antigravity/brain/37d82668-8fd7-4f01-a51e-45b0c319b79c/browser_evidence/a1c576e8-8cd3-4270-850b-88f640f99ebd/final_step_16.png`

---

## 4. Known Pending / Future Stage Items (Section 14)
- **Scrap Category Management**, **Inventory/Stock Management**, and **Driver Management** are scoped as Stage 2 product expansions in `UPGRADE_AUDIT.md` / `UPGRADE_PLAN.md` and were intentionally not forced into the v2 schema to preserve backward compatibility.
