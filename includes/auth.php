<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/lang.php';

function base_url(string $path = ''): string {
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    if (in_array(basename($scriptDir), ['admin', 'api'], true)) {
        $scriptDir = dirname($scriptDir);
    }
    $scriptDir = rtrim($scriptDir, '/');
    return $scriptDir . '/' . ltrim($path, '/');
}

function require_login(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . base_url('login.php'));
        exit;
    }
}

function require_tenant(): int {
    require_login();
    if (($_SESSION['role'] ?? '') === 'super_admin') {
        header('Location: ' . base_url('admin/companies.php'));
        exit;
    }
    global $pdo;
    $stmt = $pdo->prepare("SELECT status, expiry_date, name, plan, phone, city, address, currency, weight_unit, receipt_footer FROM companies WHERE id = ?");
    $stmt->execute([$_SESSION['company_id']]);
    $company = $stmt->fetch();

    if (!$company || $company['status'] !== 'active') {
        session_destroy();
        die('<div style="font-family:sans-serif;padding:2rem;max-width:500px;margin:3rem auto;text-align:center;border:1px solid #f5c2c7;background:#f8d7da;color:#842029;border-radius:10px;">
            <h4>Account Suspended</h4>
            <p>Aapka company account suspend ya inactive hai. Admin se rabta karein.</p>
            <a href="' . base_url('login.php') . '">Back to Login</a>
        </div>');
    }

    if (!empty($company['expiry_date']) && $company['expiry_date'] < date('Y-m-d')) {
        session_destroy();
        die('<div style="font-family:sans-serif;padding:2rem;max-width:500px;margin:3rem auto;text-align:center;border:1px solid #ffecb5;background:#fff3cd;color:#664d03;border-radius:10px;">
            <h4>Subscription Expired</h4>
            <p>Aapka SaaS plan expire ho chuka hai. Renew karwane ke liye admin se rabta karein.</p>
            <a href="' . base_url('login.php') . '">Back to Login</a>
        </div>');
    }

    $_SESSION['company_name'] = $company['name'];
    $_SESSION['company_plan'] = $company['plan'];
    $_SESSION['company_phone'] = $company['phone'];
    $_SESSION['company_city'] = $company['city'] ?? '';
    $_SESSION['company_address'] = $company['address'] ?? '';
    $_SESSION['company_currency'] = $company['currency'] ?: 'Rs.';
    $_SESSION['company_weight_unit'] = $company['weight_unit'] ?: 'kg';
    $_SESSION['company_receipt_footer'] = $company['receipt_footer'] ?? '';
    return (int) $_SESSION['company_id'];
}

function require_super_admin(): void {
    require_login();
    if (($_SESSION['role'] ?? '') !== 'super_admin') {
        header('Location: ' . base_url('index.php'));
        exit;
    }
}
