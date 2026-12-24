<?php
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . base_url($_SESSION['role'] === 'super_admin' ? 'admin/companies.php' : 'index.php'));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = normalize_phone($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($phone === '' || $password === '') {
        $error = 'Phone number aur password dono darj karein.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE phone = ? AND status = 'active' LIMIT 1");
        $stmt->execute([$phone]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['company_id'] = $user['company_id'] ? (int) $user['company_id'] : null;
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_phone'] = $user['phone'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'super_admin') {
                header('Location: ' . base_url('admin/companies.php'));
            } else {
                header('Location: ' . base_url('index.php'));
            }
            exit;
        } else {
            $error = 'Ghalat phone number ya password.';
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
    <title><?= e(t('login_btn')) ?> - <?= e(t('app_name')) ?></title>
    <link href="<?= $bootstrapCss ?>" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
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
                            <i class="bi bi-translate"></i> <?= $rtl ? 'English' : 'اردو' ?>
                        </a>
                    </div>
                    <div class="text-center mb-4">
                        <div class="d-inline-flex align-items-center justify-content-center bg-success bg-opacity-10 text-success rounded-circle mb-2" style="width:56px;height:56px;">
                            <i class="bi bi-recycle fs-2"></i>
                        </div>
                        <h4 class="fw-bold mb-1"><?= e(t('app_name')) ?></h4>
                        <p class="text-muted small mb-0"><?= e(t('login_subtitle')) ?></p>
                    </div>

                    <?php if ($error): ?>
                        <div class="alert alert-danger py-2 small"><?= e($error) ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold"><?= e(t('phone_number')) ?></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                                <input type="tel" name="phone" class="form-control" placeholder="03001234567" required autofocus>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold"><?= e(t('password')) ?></label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                <input type="password" name="password" class="form-control" placeholder="******" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 fw-semibold py-2">
                            <?= e(t('login_btn')) ?> <i class="bi bi-arrow-right ms-1"></i>
                        </button>
                    </form>

                    <div class="text-center mt-3">
                        <span class="small text-muted"><?= e(t('no_account')) ?></span>
                        <a href="register.php" class="small fw-semibold text-decoration-none"><?= e(t('register_link')) ?></a>
                    </div>

                    <hr class="my-3">
                    <div class="bg-light rounded p-2 small text-muted">
                        <strong>Demo Login:</strong><br>
                        Client: <code>03001234567</code> / <code>123456</code><br>
                        Super Admin: <code>03000000000</code> / <code>123456</code>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
