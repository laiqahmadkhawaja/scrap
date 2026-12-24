<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'ur'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
    $url = strtok($_SERVER['REQUEST_URI'], '?');
    $params = $_GET;
    unset($params['lang']);
    if (!empty($params)) {
        $url .= '?' . http_build_query($params);
    }
    header('Location: ' . $url);
    exit;
}

$CURRENT_LANG = $_SESSION['lang'] ?? 'en';

function is_rtl(): bool {
    global $CURRENT_LANG;
    return $CURRENT_LANG === 'ur';
}

function lang_switch_url(string $targetLang): string {
    $params = $_GET;
    $params['lang'] = $targetLang;
    return htmlspecialchars($_SERVER['PHP_SELF'] . '?' . http_build_query($params), ENT_QUOTES, 'UTF-8');
}

$TRANS = [
    // App & Nav
    'app_name'        => ['en' => 'ScrapBook SaaS', 'ur' => 'اسکریپ بک سافٹ ویئر'],
    'dashboard'       => ['en' => 'Dashboard', 'ur' => 'ڈیش بورڈ'],
    'trips'           => ['en' => 'Trips / Gaadiyan', 'ur' => 'گاڑیاں / چکر'],
    'purchases'       => ['en' => 'Purchases', 'ur' => 'خریداری'],
    'sales'           => ['en' => 'Sales / Kanda Parchi', 'ur' => 'فروخت / کانٹا پرچی'],
    'parties'         => ['en' => 'Parties', 'ur' => 'پارٹیاں (دکانیں/گودام)'],
    'party_khata'     => ['en' => 'Party Khata', 'ur' => 'پارٹی کھاتہ'],
    'payments'        => ['en' => 'Payments', 'ur' => 'پیمنٹس / نقدی'],
    'expenses'        => ['en' => 'Expenses', 'ur' => 'اخراجات'],
    'reports'         => ['en' => 'Reports', 'ur' => 'رپورٹس'],
    'settings'        => ['en' => 'Settings', 'ur' => 'سیٹنگز'],
    'logout'          => ['en' => 'Logout', 'ur' => 'لاگ آؤٹ'],
    'home_short'      => ['en' => 'Home', 'ur' => 'ہوم'],
    'trips_short'     => ['en' => 'Trips', 'ur' => 'گاڑیاں'],
    'khata_short'     => ['en' => 'Khata', 'ur' => 'کھاتہ'],
    'cash_short'      => ['en' => 'Cash', 'ur' => 'نقدی'],
    'reports_short'   => ['en' => 'Reports', 'ur' => 'رپورٹ'],
    'online'          => ['en' => 'Online', 'ur' => 'آن لائن'],
    'offline'         => ['en' => 'Offline', 'ur' => 'آف لائن'],

    // Login / Register
    'login_subtitle'  => ['en' => 'Sign in with your phone number', 'ur' => 'اپنے فون نمبر سے لاگ ان کریں'],
    'phone_number'    => ['en' => 'Phone Number', 'ur' => 'فون نمبر'],
    'password'        => ['en' => 'Password', 'ur' => 'پاس ورڈ'],
    'login_btn'       => ['en' => 'Sign In', 'ur' => 'لاگ ان کریں'],
    'no_account'      => ['en' => 'New to ScrapBook?', 'ur' => 'نیا اکاؤنٹ بنانا ہے؟'],
    'register_link'   => ['en' => 'Start 14-Day Free Trial', 'ur' => '14 دن کا فری ٹرائل شروع کریں'],
    'create_account'  => ['en' => 'Create Business Account', 'ur' => 'نیا کاروباری اکاؤنٹ بنائیں'],
    'trial_sub'       => ['en' => '14-day Free Trial • Instant Setup', 'ur' => '14 دن کا مفت ٹرائل'],
    'business_name'   => ['en' => 'Business / Godown Name', 'ur' => 'کاروبار / گودام کا نام'],
    'owner_name'      => ['en' => 'Owner Name', 'ur' => 'مالک کا نام'],
    'city'            => ['en' => 'City', 'ur' => 'شہر'],
    'start_trial'     => ['en' => 'Start Free Trial', 'ur' => 'اکاؤنٹ بنائیں'],
    'already_account' => ['en' => 'Already have an account? Sign in', 'ur' => 'پہلے سے اکاؤنٹ ہے؟ لاگ ان کریں'],

    // Dashboard
    'welcome_back'    => ['en' => 'Welcome back', 'ur' => 'خوش آمدید'],
    'today_summary'   => ['en' => "Today's Business Overview", 'ur' => 'آج کے کاروبار کا خلاصہ'],
    'new_trip_btn'    => ['en' => 'New Trip', 'ur' => 'نئی گاڑی / چکر'],
    'quick_actions'   => ['en' => 'Quick Actions', 'ur' => 'فوری اندراج'],
    'today_purchase'  => ['en' => "Today's Purchase", 'ur' => 'آج کی خریداری'],
    'today_sale'      => ['en' => "Today's Sale", 'ur' => 'آج کی فروخت'],
    'today_expense'   => ['en' => "Today's Expenses", 'ur' => 'آج کے اخراجات'],
    'today_profit'    => ['en' => "Today's Net Profit", 'ur' => 'آج کا خالص منافع'],
    'total_receivable'=> ['en' => 'Total Receivables', 'ur' => 'کل وصولی (لینا ہے)'],
    'total_payable'   => ['en' => 'Total Payables', 'ur' => 'کل ادائیگی (دینا ہے)'],
    'recent_trips'    => ['en' => 'Recent Trips / Gaadiyan', 'ur' => 'حالیہ گاڑیاں / چکر'],
    'recent_tx'       => ['en' => 'Recent Transactions', 'ur' => 'حالیہ لین دین'],
    'outstanding_sum' => ['en' => 'Outstanding Summary', 'ur' => 'بقایا جات کا خلاصہ'],
    'view_all'        => ['en' => 'View All', 'ur' => 'سب دیکھیں'],
    'trip_entry'      => ['en' => 'New Trip', 'ur' => 'گاڑی انٹری'],
    'cash_in_out'     => ['en' => 'Cash In / Out', 'ur' => 'نقدی لینا دینا'],
    'add_purchase'    => ['en' => 'Add Purchase', 'ur' => 'خریداری ڈالیں'],
    'add_kanda_sale'  => ['en' => 'Add Kanda Sale', 'ur' => 'کانٹا فروخت'],
    'add_expense_btn' => ['en' => 'Add Expense', 'ur' => 'خرچہ ڈالیں'],
    'receive_payment' => ['en' => 'Receive Payment', 'ur' => 'پیسے وصول کریں'],
    'pay_supplier'    => ['en' => 'Pay Supplier', 'ur' => 'دکاندار کو ادائیگی'],

    // Table Headers & Common
    'date_vehicle'    => ['en' => 'Date / Vehicle', 'ur' => 'تاریخ / گاڑی'],
    'vehicle_no'      => ['en' => 'Vehicle No', 'ur' => 'گاڑی نمبر'],
    'driver'          => ['en' => 'Driver', 'ur' => 'ڈرائیور'],
    'picked_kg'       => ['en' => 'Purchase (kg)', 'ur' => 'خرید وزن'],
    'kanda_kg'        => ['en' => 'Kanda (kg)', 'ur' => 'کانٹا وزن'],
    'expense'         => ['en' => 'Expenses', 'ur' => 'خرچہ'],
    'profit'          => ['en' => 'Net Profit', 'ur' => 'خالص بچت'],
    'status'          => ['en' => 'Status', 'ur' => 'اسٹیٹس'],
    'open'            => ['en' => 'Open', 'ur' => 'کھولیں'],
    'manage'          => ['en' => 'Manage', 'ur' => 'تفصیل'],
    'weight_diff'     => ['en' => 'Weight Diff', 'ur' => 'وزن کا فرق'],
    'date'            => ['en' => 'Date', 'ur' => 'تاریخ'],
    'filter'          => ['en' => 'Filter', 'ur' => 'فلٹر'],
    'clear'           => ['en' => 'Reset', 'ur' => 'صاف کریں'],
    'search'          => ['en' => 'Search', 'ur' => 'تلاش کریں'],
    'print'           => ['en' => 'Print', 'ur' => 'پرنٹ'],
    'export_csv'      => ['en' => 'Export CSV', 'ur' => 'CSV ڈاؤن لوڈ'],
    'new_trip'        => ['en' => 'New Trip', 'ur' => 'نیا چکر'],

    // Trip Detail
    'back_trips'      => ['en' => 'Back to Trips', 'ur' => 'واپس گاڑیوں پر'],
    'purchases_title' => ['en' => 'Section A: Purchases (From Shops)', 'ur' => 'حصہ اول: دکانوں سے خریداری'],
    'sales_title'     => ['en' => 'Section B: Kanda / Sales (At Godowns)', 'ur' => 'حصہ دوم: گودام / کانٹا فروخت'],
    'expenses_title'  => ['en' => 'Section C: Trip Expenses', 'ur' => 'حصہ سوم: گاڑی اور مزدوری اخراجات'],
    'profit_summary'  => ['en' => 'Section D: Profit Summary', 'ur' => 'حصہ چہارم: منافع کا حساب'],
    'add_btn'         => ['en' => '+ Add Purchase', 'ur' => '+ خرید شامل کریں'],
    'add_parchi'      => ['en' => '+ Add Kanda Sale', 'ur' => '+ کانٹا پرچی ڈالیں'],
    'add_expense'     => ['en' => '+ Add Expense', 'ur' => '+ خرچہ ڈالیں'],
    'net_profit'      => ['en' => 'Net Trip Profit', 'ur' => 'خالص بچت'],
    'kanda_parchi'    => ['en' => 'Kanda Parchi', 'ur' => 'کانٹا پرچی'],

    // Parties
    'parties_title'   => ['en' => 'Parties (Suppliers & Buyers)', 'ur' => 'پارٹیاں (دکانیں اور گودام)'],
    'parties_sub'     => ['en' => 'Manage shopkeepers and godown buyers with balances', 'ur' => 'ہر پارٹی کا لینا دینا اور کھاتہ'],
    'all'             => ['en' => 'All', 'ur' => 'سب'],
    'shops'           => ['en' => 'Suppliers (Dukans)', 'ur' => 'دکانیں'],
    'godowns'         => ['en' => 'Buyers (Godowns)', 'ur' => 'گودام'],
    'add_party'       => ['en' => '+ Add Party', 'ur' => '+ نئی پارٹی'],
    'ledger'          => ['en' => 'Khata / Ledger', 'ur' => 'کھاتہ'],
    'balance'         => ['en' => 'Current Balance', 'ur' => 'موجودہ بقایا'],
    'opening_bal'     => ['en' => 'Opening Balance', 'ur' => 'سابقہ بقایا'],

    // Payments
    'payments_title'  => ['en' => 'Payments & Cash Flow', 'ur' => 'پیمنٹس اور نقدی لین دین'],
    'payments_sub'    => ['en' => 'Track money received from buyers and paid to suppliers', 'ur' => 'دکانوں کو ادائیگی اور گوداموں سے وصولی'],
    'add_payment'     => ['en' => '+ Record Payment', 'ur' => '+ نئی پیمنٹ'],
    'received_in'     => ['en' => 'Received (In)', 'ur' => 'وصول ہوئے'],
    'paid_out'        => ['en' => 'Paid (Out)', 'ur' => 'ادا کیے'],
    'total_received'  => ['en' => 'Total Received', 'ur' => 'کل وصولی'],
    'total_paid'      => ['en' => 'Total Paid', 'ur' => 'کل ادائیگی'],
    'net_cash_move'   => ['en' => 'Net Cash Movement', 'ur' => 'خالص نقدی فرق'],

    // Expenses
    'expenses_page'   => ['en' => 'Expense Management', 'ur' => 'اخراجات کا ریکارڈ'],
    'expenses_sub'    => ['en' => 'Vehicle rent, labour, fuel, kanda fee & daily expenses', 'ur' => 'گاڑی کرایہ، مزدوری، ڈیزل اور روزانہ کے اخراجات'],

    // Reports
    'reports_title'   => ['en' => 'Reporting Center', 'ur' => 'رپورٹنگ سینٹر'],
    'reports_sub'     => ['en' => 'Comprehensive business, trip, weight, party & payment reports', 'ur' => 'کاروبار، گاڑی، وزن، کھاتہ اور نقدی کی مکمل رپورٹس'],
    'show'            => ['en' => 'Apply Filter', 'ur' => 'رپورٹ دیکھیں'],
    'total_purchase'  => ['en' => 'Total Purchase', 'ur' => 'کل خریداری'],
    'total_sale'      => ['en' => 'Total Sale (Kanda)', 'ur' => 'کل فروخت (کانٹا)'],
    'total_expense'   => ['en' => 'Total Expenses', 'ur' => 'کل اخراجات'],
    'daily_breakdown' => ['en' => 'Daily Breakdown', 'ur' => 'روزانہ کی تفصیل'],
];

function t(string $key): string {
    global $TRANS, $CURRENT_LANG;
    return $TRANS[$key][$CURRENT_LANG] ?? $TRANS[$key]['en'] ?? $key;
}
