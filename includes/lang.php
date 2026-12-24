<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'ur'], true)) {
    $_SESSION['lang'] = $_GET['lang'];
    // Redirect back without ?lang= param to keep URL clean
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
    'trips'           => ['en' => 'Gaadi / Trips', 'ur' => 'گاڑی / چکر'],
    'parties'         => ['en' => 'Dukanein & Godam', 'ur' => 'دکانیں اور گودام'],
    'payments'        => ['en' => 'Payments', 'ur' => 'پیمنٹس / نقدی'],
    'reports'         => ['en' => 'Daily Reports', 'ur' => 'روزانہ رپورٹ'],
    'logout'          => ['en' => 'Logout', 'ur' => 'لاگ آؤٹ'],
    'home_short'      => ['en' => 'Home', 'ur' => 'ہوم'],
    'trips_short'     => ['en' => 'Trips', 'ur' => 'گاڑیاں'],
    'khata_short'     => ['en' => 'Khata', 'ur' => 'کھاتہ'],
    'cash_short'      => ['en' => 'Cash', 'ur' => 'نقدی'],
    'reports_short'   => ['en' => 'Reports', 'ur' => 'رپورٹ'],

    // Login / Register
    'login_subtitle'  => ['en' => 'Apne phone number se login karein', 'ur' => 'اپنے فون نمبر سے لاگ ان کریں'],
    'phone_number'    => ['en' => 'Phone Number', 'ur' => 'فون نمبر'],
    'password'        => ['en' => 'Password', 'ur' => 'پاس ورڈ'],
    'login_btn'       => ['en' => 'Login', 'ur' => 'لاگ ان کریں'],
    'no_account'      => ['en' => 'Naya account banana hai?', 'ur' => 'نیا اکاؤنٹ بنانا ہے؟'],
    'register_link'   => ['en' => 'Free Trial Register Karein', 'ur' => 'فری ٹرائل رجسٹر کریں'],
    'create_account'  => ['en' => 'Naya Account Banayein', 'ur' => 'نیا اکاؤنٹ بنائیں'],
    'trial_sub'       => ['en' => '14-day Free Trial • No Credit Card', 'ur' => '14 دن کا مفت ٹرائل'],
    'business_name'   => ['en' => 'Business / Godown Name', 'ur' => 'کاروبار / گودام کا نام'],
    'owner_name'      => ['en' => 'Owner Name', 'ur' => 'مالک کا نام'],
    'city'            => ['en' => 'City', 'ur' => 'شہر'],
    'start_trial'     => ['en' => 'Start Free Trial', 'ur' => 'اکاؤنٹ بنائیں'],
    'already_account' => ['en' => 'Pehle se account hai? Login karein', 'ur' => 'پہلے سے اکاؤنٹ ہے؟ لاگ ان کریں'],

    // Dashboard
    'today_summary'   => ['en' => 'Aaj ka Hisaab', 'ur' => 'آج کا حساب'],
    'new_trip_btn'    => ['en' => 'Nayi Gaadi / Trip', 'ur' => 'نئی گاڑی / چکر'],
    'today_purchase'  => ['en' => 'Aaj Khareed (Dukano se)', 'ur' => 'آج کی خرید (دکانوں سے)'],
    'today_sale'      => ['en' => 'Aaj Farokht (Godown)', 'ur' => 'آج کی فروخت (گودام)'],
    'today_expense'   => ['en' => 'Aaj Kharcha (Gaadi/Labour)', 'ur' => 'آج کا خرچہ (گاڑی/مزدوری)'],
    'today_profit'    => ['en' => 'Aaj Bachat (Profit)', 'ur' => 'آج کی بچت (منافع)'],
    'recent_trips'    => ['en' => 'Haaliya Gaadiyan / Trips', 'ur' => 'حالیہ گاڑیاں / چکر'],
    'view_all'        => ['en' => 'Sab Dekhein', 'ur' => 'سب دیکھیں'],
    'trip_entry'      => ['en' => 'Gaadi Entry', 'ur' => 'گاڑی انٹری'],
    'cash_in_out'     => ['en' => 'Cash Lena/Dena', 'ur' => 'نقدی لینا دینا'],

    // Table Headers & Common
    'date_vehicle'    => ['en' => 'Date / Gaadi', 'ur' => 'تاریخ / گاڑی'],
    'picked_kg'       => ['en' => 'Uthaya (kg)', 'ur' => 'اٹھایا گیا مال'],
    'kanda_kg'        => ['en' => 'Kanda (kg)', 'ur' => 'کانٹا وزن'],
    'expense'         => ['en' => 'Kharcha', 'ur' => 'خرچہ'],
    'profit'          => ['en' => 'Bachat', 'ur' => 'بچت'],
    'open'            => ['en' => 'Open', 'ur' => 'کھولیں'],
    'manage'          => ['en' => 'Manage', 'ur' => 'تفصیل'],
    'weight_diff'     => ['en' => 'Wazan Farq', 'ur' => 'وزن کا فرق'],
    'date'            => ['en' => 'Date', 'ur' => 'تاریخ'],
    'filter'          => ['en' => 'Filter', 'ur' => 'فلٹر'],
    'clear'           => ['en' => 'Clear', 'ur' => 'صاف کریں'],
    'new_trip'        => ['en' => 'New Trip', 'ur' => 'نیا چکر'],

    // Trip Detail
    'back_trips'      => ['en' => 'Back to Trips', 'ur' => 'واپس گاڑیوں پر'],
    'purchases_title' => ['en' => '1. Dukano se Maal (Purchase)', 'ur' => '1. دکانوں سے مال (خرید)'],
    'sales_title'     => ['en' => '2. Godown / Kanda Parchi (Sale)', 'ur' => '2. گودام / کانٹا پرچی (فروخت)'],
    'expenses_title'  => ['en' => '3. Gaadi, Mazdoori aur Baaki Kharche', 'ur' => '3. گاڑی، مزدوری اور باقی خرچے'],
    'add_btn'         => ['en' => '+ Add', 'ur' => '+ شامل کریں'],
    'add_parchi'      => ['en' => '+ Add Parchi', 'ur' => '+ پرچی ڈالیں'],
    'add_expense'     => ['en' => '+ Add Kharcha', 'ur' => '+ خرچہ ڈالیں'],
    'net_profit'      => ['en' => 'Net Bachat', 'ur' => 'خالص بچت'],

    // Parties
    'parties_title'   => ['en' => 'Dukanein (Suppliers) & Godam (Buyers)', 'ur' => 'دکانیں اور گودام'],
    'parties_sub'     => ['en' => 'Har party ka lena-dena aur khata', 'ur' => 'ہر پارٹی کا لینا دینا اور کھاتہ'],
    'all'             => ['en' => 'All', 'ur' => 'سب'],
    'shops'           => ['en' => 'Dukanein', 'ur' => 'دکانیں'],
    'godowns'         => ['en' => 'Godam', 'ur' => 'گودام'],
    'add_party'       => ['en' => '+ Add Party', 'ur' => '+ نئی پارٹی'],
    'ledger'          => ['en' => 'Ledger', 'ur' => 'کھاتہ'],
    'balance'         => ['en' => 'Balance', 'ur' => 'بقایا'],
    'total_work'      => ['en' => 'Total Kaam', 'ur' => 'کل کام'],

    // Payments
    'payments_title'  => ['en' => 'Cash Lena / Dena (Payments)', 'ur' => 'نقدی لینا / دینا'],
    'payments_sub'    => ['en' => 'Dukano ko diye ya godown se wasool kiye paise', 'ur' => 'دکانوں کو دیے یا گودام سے وصول کیے پیسے'],
    'add_payment'     => ['en' => '+ Add Payment', 'ur' => '+ نئی پیمنٹ'],
    'received_in'     => ['en' => 'Wasool (In)', 'ur' => 'وصول ہوئے'],
    'paid_out'        => ['en' => 'Diye (Out)', 'ur' => 'ادا کیے'],

    // Reports
    'reports_title'   => ['en' => 'Daily Reports & Munafa', 'ur' => 'روزانہ رپورٹ اور منافع'],
    'reports_sub'     => ['en' => 'Rozana ka khareed, kanda wazan, kharcha aur bachat', 'ur' => 'روزانہ کی خرید، کانٹا وزن، خرچہ اور بچت'],
    'show'            => ['en' => 'Show', 'ur' => 'دیکھیں'],
    'total_purchase'  => ['en' => 'Total Khareed', 'ur' => 'کل خرید'],
    'total_sale'      => ['en' => 'Total Farokht (Kanda)', 'ur' => 'کل فروخت (کانٹا)'],
    'total_expense'   => ['en' => 'Total Kharche', 'ur' => 'کل خرچے'],
    'daily_breakdown' => ['en' => 'Rozana Breakdown (Day-by-Day)', 'ur' => 'روزانہ کی تفصیل'],
];

function t(string $key): string {
    global $TRANS, $CURRENT_LANG;
    return $TRANS[$key][$CURRENT_LANG] ?? $TRANS[$key]['en'] ?? $key;
}
