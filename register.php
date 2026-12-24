<?php
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . base_url('index.php'));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $companyName = trim($_POST['company_name'] ?? '');
    $ownerName   = trim($_POST['owner_name'] ?? '');
    $phone       = normalize_phone($_POST['phone'] ?? '');
    $city        = trim($_POST['city'] ?? 'Lahore');
    $password    = $_POST['password'] ?? '';

    if ($companyName === '' || $ownerName === '' || $phone === '' || strlen($password) < 4) {
        $error = 'Tamam fields fill karein (password kam az kam 4 characters ka ho).';
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE phone = ?");
        $check->execute([$phone]);
        if ($check->fetch()) {
            $error = 'Yeh phone number pehle se register hai.';
        } else {
            $pdo->beginTransaction();
            try {
                $expiry = date('Y-m-d', strtotime('+14 days'));
                $stmtC = $pdo->prepare("INSERT INTO companies (name, owner_name, phone, city, plan, status, expiry_date) VALUES (?, ?, ?, ?, 'trial', 'active', ?)");
                $stmtC->execute([$companyName, $ownerName, $phone, $city, $expiry]);
                $companyId = (int) $pdo->lastInsertId();

                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmtU = $pdo->prepare("INSERT INTO users (company_id, name, phone, password, role, status) VALUES (?, ?, ?, ?, 'admin', 'active')");
                $stmtU->execute([$companyId, $ownerName, $phone, $hash]);
                $userId = (int) $pdo->lastInsertId();

                $pdo->commit();

                $_SESSION['user_id'] = $userId;
                $_SESSION['company_id'] = $companyId;
                $_SESSION['user_name'] = $ownerName;
                $_SESSION['user_phone'] = $phone;
                $_SESSION['role'] = 'admin';
                set_flash('success', 'Khushamdeed! Aapka 14-din ka free trial shuru ho gaya hai.');
                header('Location: ' . base_url('index.php'));
                exit;
            } catch (Exception $ex) {
                $pdo->rollBack();
                $error = 'Registration fail: ' . $ex->getMessage();
            }
        }
    }
}
$rtl = is_rtl();
$bootstrapCss = $rtl
    ? 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css'
    : 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css';
?>
<!DOCTYPE html>
<html lang="<?= $rtl ? 'ur' : 'en' ?>" dir="<?= $rtl ? 'rtl' : 'ltr' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(t('create_account')) ?> - <?= e(t('app_name')) ?></title>
    <link href="<?= $bootstrapCss ?>" rel="stylesheet">
    <?php if ($rtl): ?>
        <link href="https://fonts.googleapis.com/css2?family=Gulzar&display=swap" rel="stylesheet">
        <style>body { font-family: 'Alvi Nastaleeq', 'Jameel Noori Nastaleeq', 'Gulzar', system-ui, sans-serif; line-height: 1.35; }</style>
    <?php endif; ?>
</head>
<body class="bg-light d-flex align-items-center min-vh-100">
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-sm-8 col-md-5 col-lg-4">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-end mb-2">
                        <a href="<?= lang_switch_url($rtl ? 'en' : 'ur') ?>" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size:12px;">
                            <?= $rtl ? 'English' : 'اردو' ?>
                        </a>
                    </div>
                    <h4 class="fw-bold text-center mb-1"><?= e(t('create_account')) ?></h4>
                    <p class="text-muted small text-center mb-3"><?= e(t('trial_sub')) ?></p>

                    <?php if ($error): ?>
                        <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-2">
                            <label class="form-label small fw-semibold"><?= e(t('business_name')) ?></label>
                            <input type="text" name="company_name" class="form-control" placeholder="e.g. Bismillah Scrap" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold"><?= e(t('owner_name')) ?></label>
                            <input type="text" name="owner_name" class="form-control" placeholder="e.g. Haji Akram" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold"><?= e(t('phone_number')) ?></label>
                            <input type="tel" name="phone" class="form-control" placeholder="03001234567" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold"><?= e(t('city')) ?></label>
                            <input type="text" name="city" class="form-control" value="Lahore">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold"><?= e(t('password')) ?></label>
                            <input type="password" name="password" class="form-control" placeholder="Kam az kam 4 huroof" required>
                        </div>
                        <button type="submit" class="btn btn-success w-100 fw-semibold py-2"><?= e(t('start_trial')) ?></button>
                    </form>
                    <div class="text-center mt-3">
                        <a href="login.php" class="small text-decoration-none"><?= e(t('already_account')) ?></a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
