<?php
require_once __DIR__ . '/includes/auth.php';
$companyId = require_tenant();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $name = trim($_POST['name'] ?? '');
    $owner = trim($_POST['owner_name'] ?? '');
    $phone = normalize_phone($_POST['phone'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $currency = trim($_POST['currency'] ?? 'Rs.');
    $weightUnit = trim($_POST['weight_unit'] ?? 'kg');
    $footer = trim($_POST['receipt_footer'] ?? '');

    if ($name !== '' && $owner !== '') {
        $pdo->prepare("UPDATE companies SET name = ?, owner_name = ?, phone = ?, city = ?, address = ?, currency = ?, weight_unit = ?, receipt_footer = ? WHERE id = ?")
            ->execute([$name, $owner, $phone, $city, $address, $currency, $weightUnit, $footer, $companyId]);
        set_flash('success', 'Company settings update ho gayin.');
    }
    header('Location: settings.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM companies WHERE id = ?");
$stmt->execute([$companyId]);
$company = $stmt->fetch();

$pageTitle = t('settings');
require_once __DIR__ . '/includes/header.php';
?>

<div class="mb-3">
    <h4 class="fw-bold text-navy mb-0"><?= e(t('settings')) ?></h4>
    <small class="text-muted">Company profile, currency, weight unit aur Kanda Parchi branding</small>
</div>

<div class="card p-4" style="max-width: 720px;">
    <form method="POST">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label class="form-label small fw-semibold">Company / Business Name</label>
                <input type="text" name="name" class="form-control" value="<?= e($company['name']) ?>" required>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label small fw-semibold">Owner Name</label>
                <input type="text" name="owner_name" class="form-control" value="<?= e($company['owner_name']) ?>" required>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label small fw-semibold">Contact Phone</label>
                <input type="text" name="phone" class="form-control" value="<?= e($company['phone']) ?>">
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label small fw-semibold">City</label>
                <input type="text" name="city" class="form-control" value="<?= e($company['city'] ?? '') ?>">
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Godown / Office Address</label>
                <input type="text" name="address" class="form-control" value="<?= e($company['address'] ?? '') ?>" placeholder="e.g. Plot 14, Misri Shah, Lahore">
            </div>
            <div class="col-6 col-md-4">
                <label class="form-label small fw-semibold">Currency Symbol</label>
                <select name="currency" class="form-select">
                    <option value="Rs." <?= ($company['currency'] ?? 'Rs.') === 'Rs.' ? 'selected' : '' ?>>Rs.</option>
                    <option value="PKR" <?= ($company['currency'] ?? '') === 'PKR' ? 'selected' : '' ?>>PKR</option>
                </select>
            </div>
            <div class="col-6 col-md-4">
                <label class="form-label small fw-semibold">Weight Unit</label>
                <select name="weight_unit" class="form-select">
                    <option value="kg" <?= ($company['weight_unit'] ?? 'kg') === 'kg' ? 'selected' : '' ?>>kg</option>
                    <option value="mann" <?= ($company['weight_unit'] ?? '') === 'mann' ? 'selected' : '' ?>>mann</option>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label small fw-semibold">Kanda Parchi Footer Note</label>
                <input type="text" name="receipt_footer" class="form-control" value="<?= e($company['receipt_footer'] ?? '') ?>" placeholder="e.g. Shukriya! Maal check kar ke tasalli kar lein.">
            </div>
            <div class="col-12 mt-3">
                <button type="submit" class="btn btn-primary fw-semibold px-4">Save Settings</button>
            </div>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
