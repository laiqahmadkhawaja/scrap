<?php
require_once __DIR__ . '/../includes/auth.php';
require_super_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'toggle_status') {
        $cid = (int) $_POST['company_id'];
        $newStatus = $_POST['new_status'] === 'active' ? 'active' : 'suspended';
        $pdo->prepare("UPDATE companies SET status = ? WHERE id = ?")->execute([$newStatus, $cid]);
        set_flash('success', 'Company status update ho gaya.');
    } elseif ($action === 'update_plan') {
        $cid = (int) $_POST['company_id'];
        $plan = in_array($_POST['plan'], ['trial', 'basic', 'pro']) ? $_POST['plan'] : 'basic';
        $expiry = $_POST['expiry_date'] ?: null;
        $pdo->prepare("UPDATE companies SET plan = ?, expiry_date = ? WHERE id = ?")->execute([$plan, $expiry, $cid]);
        set_flash('success', 'Plan aur expiry date update ho gayi.');
    } elseif ($action === 'add_company') {
        $name = trim($_POST['name'] ?? '');
        $owner = trim($_POST['owner_name'] ?? '');
        $phone = normalize_phone($_POST['phone'] ?? '');
        $city = trim($_POST['city'] ?? 'Lahore');
        $plan = in_array($_POST['plan'], ['trial', 'basic', 'pro']) ? $_POST['plan'] : 'basic';
        $expiry = $_POST['expiry_date'] ?: date('Y-m-d', strtotime('+30 days'));
        $pass = $_POST['password'] ?? '123456';

        if ($name && $owner && $phone) {
            $check = $pdo->prepare("SELECT id FROM users WHERE phone = ?");
            $check->execute([$phone]);
            if ($check->fetch()) {
                set_flash('danger', 'Yeh phone number pehle se maujood hai.');
            } else {
                $pdo->beginTransaction();
                $pdo->prepare("INSERT INTO companies (name, owner_name, phone, city, plan, status, expiry_date) VALUES (?, ?, ?, ?, ?, 'active', ?)")
                    ->execute([$name, $owner, $phone, $city, $plan, $expiry]);
                $cid = (int) $pdo->lastInsertId();
                $pdo->prepare("INSERT INTO users (company_id, name, phone, password, role, status) VALUES (?, ?, ?, ?, 'admin', 'active')")
                    ->execute([$cid, $owner, $phone, password_hash($pass, PASSWORD_BCRYPT)]);
                $pdo->commit();
                set_flash('success', 'Nayi company aur user create ho gaya.');
            }
        }
    }
    header('Location: companies.php');
    exit;
}

$companies = $pdo->query("
    SELECT c.*,
           (SELECT COUNT(*) FROM trips t WHERE t.company_id = c.id) AS total_trips,
           (SELECT COUNT(*) FROM parties p WHERE p.company_id = c.id) AS total_parties
    FROM companies c
    ORDER BY c.id DESC
")->fetchAll();

$today = date('Y-m-d');
$totalCount = count($companies);
$activeCount = 0;
$trialCount = 0;
$expiredCount = 0;
$suspendedCount = 0;
foreach ($companies as $c) {
    if ($c['status'] === 'active') $activeCount++;
    if ($c['status'] === 'suspended') $suspendedCount++;
    if ($c['plan'] === 'trial') $trialCount++;
    if (!empty($c['expiry_date']) && $c['expiry_date'] < $today) $expiredCount++;
}

$pageTitle = 'SaaS Companies';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold text-navy mb-0">SaaS Administration</h4>
        <small class="text-muted">Apne tamam scrap clients aur unke plans manage karein</small>
    </div>
    <button class="btn btn-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#addCompanyModal">
        <i class="bi bi-plus-lg"></i> Add Client
    </button>
</div>

<!-- SaaS KPI Cards -->
<div class="row g-2 g-md-3 mb-4">
    <div class="col-6 col-md">
        <div class="kpi-card"><small class="text-muted">Total Companies</small><div class="fs-4 fw-bold text-navy"><?= $totalCount ?></div></div>
    </div>
    <div class="col-6 col-md">
        <div class="kpi-card"><small class="text-muted">Active</small><div class="fs-4 fw-bold text-success"><?= $activeCount ?></div></div>
    </div>
    <div class="col-6 col-md">
        <div class="kpi-card"><small class="text-muted">Trial</small><div class="fs-4 fw-bold text-primary"><?= $trialCount ?></div></div>
    </div>
    <div class="col-6 col-md">
        <div class="kpi-card"><small class="text-muted">Expired</small><div class="fs-4 fw-bold text-warning"><?= $expiredCount ?></div></div>
    </div>
    <div class="col-12 col-md">
        <div class="kpi-card"><small class="text-muted">Suspended</small><div class="fs-4 fw-bold text-danger"><?= $suspendedCount ?></div></div>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead>
                    <tr>
                        <th>Company</th>
                        <th>Owner / Phone</th>
                        <th>Plan & Expiry</th>
                        <th>Usage</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($companies as $c): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy"><?= e($c['name']) ?></div>
                            <small class="text-muted"><?= e($c['city']) ?> • Reg: <?= date('d M Y', strtotime($c['created_at'])) ?></small>
                        </td>
                        <td>
                            <div><?= e($c['owner_name']) ?></div>
                            <small class="text-muted"><?= e($c['phone']) ?></small>
                        </td>
                        <td>
                            <form method="POST" class="d-flex gap-1 align-items-center">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update_plan">
                                <input type="hidden" name="company_id" value="<?= $c['id'] ?>">
                                <select name="plan" class="form-select form-select-sm" style="width:90px;">
                                    <option value="trial" <?= $c['plan'] === 'trial' ? 'selected' : '' ?>>Trial</option>
                                    <option value="basic" <?= $c['plan'] === 'basic' ? 'selected' : '' ?>>Basic</option>
                                    <option value="pro" <?= $c['plan'] === 'pro' ? 'selected' : '' ?>>Pro</option>
                                </select>
                                <input type="date" name="expiry_date" value="<?= e($c['expiry_date'] ?? '') ?>" class="form-control form-control-sm" style="width:135px;">
                                <button class="btn btn-outline-primary btn-sm" title="Save Plan"><i class="bi bi-check2"></i></button>
                            </form>
                        </td>
                        <td>
                            <div><?= (int) $c['total_trips'] ?> trips</div>
                            <div class="text-muted"><?= (int) $c['total_parties'] ?> parties</div>
                        </td>
                        <td>
                            <span class="badge bg-<?= $c['status'] === 'active' ? 'soft-green' : 'soft-red' ?>">
                                <?= ucfirst(e($c['status'])) ?>
                            </span>
                        </td>
                        <td class="text-end">
                            <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to change status for <?= e($c['name']) ?>?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle_status">
                                <input type="hidden" name="company_id" value="<?= $c['id'] ?>">
                                <input type="hidden" name="new_status" value="<?= $c['status'] === 'active' ? 'suspended' : 'active' ?>">
                                <button class="btn btn-sm btn-outline-<?= $c['status'] === 'active' ? 'danger' : 'success' ?>">
                                    <?= $c['status'] === 'active' ? 'Suspend' : 'Activate' ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Company Modal -->
<div class="modal fade" id="addCompanyModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_company">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Add New Scrap Client</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Company Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Owner Name</label>
                    <input type="text" name="owner_name" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Phone (Login ID)</label>
                    <input type="tel" name="phone" class="form-control" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">City</label>
                        <input type="text" name="city" class="form-control" value="Lahore">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Plan</label>
                        <select name="plan" class="form-select">
                            <option value="trial">Trial</option>
                            <option value="basic" selected>Basic</option>
                            <option value="pro">Pro</option>
                        </select>
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Expiry Date</label>
                        <input type="date" name="expiry_date" class="form-control" value="<?= date('Y-m-d', strtotime('+30 days')) ?>">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Default Password</label>
                        <input type="text" name="password" class="form-control" value="123456">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary w-100">Create Client</button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
