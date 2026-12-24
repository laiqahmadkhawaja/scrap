# ScrapBook SaaS — Project Current State

**Last Updated:** 2026-12-24  
**Tech Stack:** Core PHP 8.2 (Non-MVC), MySQL (PDO), Bootstrap 5 (LTR + RTL), Vanilla JS, PWA (Service Worker + Offline Queue)

---

## 1. Implemented Features
- **Multi-Tenant SaaS Architecture:** Single MySQL database (`scrap_saas`) with `company_id` isolation across all tenant tables.
- **Phone Number Authentication:** Login and 14-day free trial self-registration using phone number (`login.php`, `register.php`).
- **SaaS Super Admin Panel:** Manage tenant companies, plans (`trial`, `basic`, `pro`), expiry dates, and account status (`active` / `suspended`) via `admin/companies.php`.
- **Scrap Business Workflow:**
  - **Trips / Gaadiyan (`trips.php`, `trip_detail.php`):** Track each vehicle load with 3 sections:
    1. *Purchases:* Scrap picked up from neighborhood shops (suppliers).
    2. *Sales / Kanda Parchi:* Material unloaded at big godowns/markets (e.g., Misri Shah) with source vs. kanda weight comparison.
    3. *Expenses:* Vehicle rent, labor/mazdoori, fuel, kanda fee, etc.
  - **Parties & Khata (`parties.php`, `party_ledger.php`):** Manage suppliers (dukans) and buyers (godowns) with running balance ledgers.
  - **Payments (`payments.php`):** Record cash/JazzCash/EasyPaisa/Bank receipts and payouts.
  - **Daily Reports (`reports.php`):** Date-range summary and day-by-day breakdown of purchases, kanda sales, weight differences, expenses, and net profit.
- **Bilingual UI (English + Urdu RTL):**
  - Instant language toggle (`includes/lang.php`) supporting English/Roman and Urdu (`dir="rtl"`, `bootstrap.rtl.min.css`, `'Alvi Nastaleeq' / 'Jameel Noori Nastaleeq' / 'Gulzar'` font stack, `21px` base font size with compact `1.35` line-height).
- **Offline-Ready Mobile PWA:**
  - Installable via `manifest.json` + `assets/icons/icon.svg`.
  - Page/asset caching via `sw.js` (`scrapbook-pwa-v2`).
  - Offline form queue in `localStorage` (`assets/js/offline-sync.js`) with automatic background sync to `api/sync.php` when internet reconnects.

---

## 2. Project File Structure

```text
c:\xampp\htdocs\Scrape\
├── database.sql               # Full SaaS + Scrap schema & demo seed data
├── config/
│   └── db.php                 # PDO connection, helpers (e, format_rs, format_kg, flash)
├── includes/
│   ├── auth.php               # Session, tenant & subscription expiry checks, super admin guard
│   ├── lang.php               # EN/UR translation dictionary & RTL helper
│   ├── header.php             # Responsive navbar, language switcher, offline status bar
│   └── footer.php             # Mobile bottom nav, Bootstrap & offline-sync scripts
├── admin/
│   └── companies.php          # Super Admin SaaS tenant management
├── api/
│   └── sync.php               # Offline queue batch sync endpoint
├── assets/
│   ├── css/style.css          # Responsive + Urdu RTL typography & mobile bottom nav styles
│   ├── icons/icon.svg         # PWA app icon
│   └── js/offline-sync.js     # Service worker registration, offline form interception & sync
├── index.php                  # Daily dashboard
├── login.php                  # Phone number login
├── register.php               # New tenant 14-day trial signup
├── logout.php                 # Session destroy
├── trips.php                  # Trips list & create trip modal
├── trip_detail.php            # Trip purchases, kanda sales, expenses & profit
├── parties.php                # Suppliers (Dukans) & Buyers (Godowns) list
├── party_ledger.php           # Party-wise running khata / ledger
├── payments.php               # Cash in / cash out entries
├── reports.php                # Date-range & daily profit reports
├── manifest.json              # PWA manifest
└── sw.js                      # Service worker (cache v2)
```

---

## 3. Database Schema (`scrap_saas`)
1. `companies` — Tenant accounts, plan, status, expiry_date
2. `users` — Phone-number login accounts (`super_admin`, `admin`, `staff`)
3. `parties` — Suppliers (`supplier`) & Buyers (`buyer`) with `opening_balance`
4. `trips` — Vehicle trips (`trip_date`, `vehicle_no`, `driver_name`, `route_note`)
5. `purchases` — Scrap bought from shops per trip
6. `sales` — Scrap sold at godowns with `kanda_parchi_no`, `source_weight_kg`, `kanda_weight_kg`
7. `expenses` — Trip & daily expenses (transport, labor, fuel, etc.)
8. `payments` — Cash/bank transactions (`paid` / `received`)

---

## 4. Demo Credentials (Local XAMPP)
- **Client (Scrap Dealer):** Phone `03001234567` | Password `123456`
- **Super Admin (SaaS Owner):** Phone `03000000000` | Password `123456`

---

## 5. Pending / Live Server Deployment Notes
- On live hosting (e.g., `mobile.darearqamgrw.io/scrape/`):
  1. Create a MySQL database & user in cPanel/hosting panel.
  2. Import `database.sql` into that database via phpMyAdmin (remove `CREATE DATABASE` / `USE` lines if shared hosting restricts them).
  3. Update `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` in `config/db.php`.
  4. Ensure **HTTPS** is enabled so the PWA Service Worker (`sw.js`) and offline mode work on mobile devices.
