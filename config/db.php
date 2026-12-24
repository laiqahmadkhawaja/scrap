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
    error_log('ScrapBook DB Error: ' . $e->getMessage());
    die('<div style="font-family:sans-serif;padding:2rem;max-width:560px;margin:2rem auto;border:1px solid #f5c2c7;background:#f8d7da;color:#842029;border-radius:10px;">
        <h3 style="margin-top:0;">Database Connection Error</h3>
        <p style="margin-bottom:0;">Unable to connect to the database. Please ensure MySQL is running and <code>database.sql</code> is imported.</p>
    </div>');
}

require_once __DIR__ . '/../includes/migrate.php';
run_auto_migrations($pdo);

function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function normalize_phone(string $phone): string {
    return preg_replace('/[^0-9+]/', '', trim($phone));
}

function format_rs(float $amount): string {
    $cur = $_SESSION['company_currency'] ?? 'Rs.';
    $prefix = $amount < 0 ? '-' : '';
    return $prefix . $cur . ' ' . number_format(abs($amount), 0);
}

function format_kg(float $kg): string {
    $unit = $_SESSION['company_weight_unit'] ?? 'kg';
    return number_format($kg, 1) . ' ' . $unit;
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

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return $token !== '' && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function require_valid_csrf(): void {
    if (!verify_csrf()) {
        set_flash('danger', 'Security token expired. Please try again.');
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
        exit;
    }
}

function generate_tx_id(): string {
    return bin2hex(random_bytes(16));
}

function tx_field(): string {
    return '<input type="hidden" name="client_tx_id" value="' . e(generate_tx_id()) . '">';
}

function is_duplicate_tx(PDO $pdo, string $table, int $companyId, ?string $txId): bool {
    if (empty($txId)) return false;
    $allowed = ['trips', 'purchases', 'sales', 'expenses', 'payments'];
    if (!in_array($table, $allowed, true)) return false;
    $stmt = $pdo->prepare("SELECT id FROM {$table} WHERE company_id = ? AND client_tx_id = ? LIMIT 1");
    $stmt->execute([$companyId, $txId]);
    return (bool) $stmt->fetchColumn();
}
