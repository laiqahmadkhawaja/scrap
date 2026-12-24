<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('DB_HOST', 'localhost');
define('DB_NAME', 'scrap_saas');
define('DB_USER', 'root');
define('DB_PASS', '');
define('APP_NAME', 'ScrapBook SaaS');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    die('<div style="font-family:sans-serif;padding:2rem;max-width:600px;margin:2rem auto;border:1px solid #f5c2c7;background:#f8d7da;color:#842029;border-radius:8px;">
        <h3>Database Connection Error</h3>
        <p>Make sure MySQL is running in XAMPP and <code>database.sql</code> is imported.</p>
        <small>' . htmlspecialchars($e->getMessage()) . '</small>
    </div>');
}

function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function normalize_phone(string $phone): string {
    return preg_replace('/[^0-9+]/', '', trim($phone));
}

function format_rs(float $amount): string {
    return 'Rs. ' . number_format($amount, 0);
}

function format_kg(float $kg): string {
    return number_format($kg, 1) . ' kg';
}

function set_flash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function get_flash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}
