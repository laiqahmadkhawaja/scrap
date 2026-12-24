<?php
require_once __DIR__ . '/includes/auth.php';
$companyId = require_tenant();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_payment') {
    require_valid_csrf();
    $txId = $_POST['client_tx_id'] ?? null;
    if (is_duplicate_tx($pdo, 'payments', $companyId, $txId)) {
        set_flash('info', 'Duplicate payment prevented.');
        header('Location: payments.php');
        exit;
    }

    $partyId = (int) $_POST['party_id'];
    $date = $_POST['payment_date'] ?: date('Y-m-d');
    $direction = ($_POST['direction'] ?? '') === 'received' ? 'received' : 'paid';
    $amount = (float) ($_POST['amount'] ?? 0);
    $method = in_array($_POST['method'] ?? '', ['cash', 'jazzcash', 'easypaisa', 'bank'], true) ? $_POST['method'] : 'cash';
    $notes = trim($_POST['notes'] ?? '');

    $chkP = $pdo->prepare("SELECT id FROM parties WHERE id = ? AND company_id = ?");
    $chkP->execute([$partyId, $companyId]);
    if ($chkP->fetch() && $amount > 0) {
        $pdo->prepare("INSERT INTO payments (company_id, party_id, payment_date, direction, amount, method, notes, client_tx_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$companyId, $partyId, $date, $direction, $amount, $method, $notes, $txId]);
        set_flash('success', 'Payment entry save ho gayi.');
    } else {
        set_flash('danger', 'Valid party aur amount darj karein.');
    }
    header('Location: payments.php');
    exit;
}

$dirFilter = $_GET['dir'] ?? '';
$methodFilter = $_GET['method'] ?? '';
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';
$search = trim($_GET['q'] ?? '');

$where = " WHERE pm.company_id = ?";
$params = [$companyId];

if (in_array($dirFilter, ['received', 'paid'], true)) {
    $where .= " AND pm.direction = ?";
    $params[] = $dirFilter;
}
if (in_array($methodFilter, ['cash', 'jazzcash', 'easypaisa', 'bank'], true)) {
    $where .= " AND pm.method = ?";
    $params[] = $methodFilter;
}
if ($from !== '') {
    $where .= " AND pm.payment_date >= ?";
    $params[] = $from;
}
if ($to !== '') {
    $where .= " AND pm.payment_date <= ?";
    $params[] = $to;
}
if ($search !== '') {
    $where .= " AND (pt.name LIKE ? OR pm.notes LIKE ?)";
    $like = '%' . $search . '%';
    array_push($params, $like, $like);
}

$rows = $pdo->prepare("
    SELECT pm.*, pt.name AS party_name, pt.type AS party_type
    FROM payments pm
    JOIN parties pt ON pt.id = pm.party_id
    {$where}
    ORDER BY pm.payment_date DESC, pm.id DESC
    LIMIT 100
");
$rows->execute($params);
$payments = $rows->fetchAll();

$totalReceived = 0.0;
$totalPaid = 0.0;
foreach ($payments as $pm) {
    if ($pm['direction'] === 'received') $totalReceived += (float) $pm['amount'];
    else $totalPaid += (float) $pm['amount'];
}
$netCash = $totalReceived - $totalPaid;

$parties = $pdo->prepare("SELECT id, name, type FROM parties WHERE company_id = ? ORDER BY name");
$parties->execute([$companyId]);
$parties = $parties->fetchAll();

$pageTitle = t('payments');
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
    <div>
        <h4 class="fw-bold text-navy mb-0"><?= e(t('payments_title')) ?></h4>
        <small class="text-muted"><?= e(t('payments_sub')) ?></small>
    </div>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i> <?= e(t('print')) ?></button>
        <button class="btn btn-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#addPayModal"><?= e(t('add_payment')) ?></button>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-2 g-md-3 mb-3">
    <div class="col-4">
        <div class="kpi-card">
            <small class="text-muted"><?= e(t('total_received')) ?></small>
            <div class="fs-5 fw-bold text-success mt-1"><?= format_rs($totalReceived) ?></div>
        </div>
    </div>
    <div class="col-4">
        <div class="kpi-card">
            <small class="text-muted"><?= e(t('total_paid')) ?></small>
            <div class="fs-5 fw-bold text-danger mt-1"><?= format_rs($totalPaid) ?></div>
        </div>
    </div>
    <div class="col-4">
        <div class="kpi-card">
            <small class="text-muted"><?= e(t('net_cash_move')) ?></small>
            <div class="fs-5 fw-bold <?= $netCash >= 0 ? 'text-success' : 'text-danger' ?> mt-1"><?= format_rs($netCash) ?></div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card p-3 mb-3 no-print">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-12 col-md-3">
            <input type="text" name="q" value="<?= e($search) ?>" class="form-control form-control-sm" placeholder="Search party or notes...">
        </div>
        <div class="col-6 col-md-2">
            <select name="dir" class="form-select form-select-sm">
                <option value="">All Types</option>
                <option value="received" <?= $dirFilter === 'received' ? 'selected' : '' ?>><?= e(t('received_in')) ?></option>
                <option value="paid" <?= $dirFilter === 'paid' ? 'selected' : '' ?>><?= e(t('paid_out')) ?></option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <select name="method" class="form-select form-select-sm">
                <option value="">All Methods</option>
                <option value="cash" <?= $methodFilter === 'cash' ? 'selected' : '' ?>>Cash</option>
                <option value="jazzcash" <?= $methodFilter === 'jazzcash' ? 'selected' : '' ?>>JazzCash</option>
                <option value="easypaisa" <?= $methodFilter === 'easypaisa' ? 'selected' : '' ?>>EasyPaisa</option>
                <option value="bank" <?= $methodFilter === 'bank' ? 'selected' : '' ?>>Bank</option>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <input type="date" name="from" value="<?= e($from) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-6 col-md-3 d-flex gap-1">
            <input type="date" name="to" value="<?= e($to) ?>" class="form-control form-control-sm">
            <button class="btn btn-primary btn-sm"><?= e(t('filter')) ?></button>
            <a href="payments.php" class="btn btn-outline-secondary btn-sm"><?= e(t('clear')) ?></a>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if (empty($payments)): ?>
            <div class="p-4 text-center text-muted">Koi payment entry nahi mili.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr><th>#TX</th><th>Date</th><th>Party</th><th>Type</th><th>Method</th><th>Amount</th><th>Notes</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($payments as $pm): ?>
                        <tr>
                            <td class="text-muted">TX-<?= (int) $pm['id'] ?></td>
                            <td><?= date('d M Y', strtotime($pm['payment_date'])) ?></td>
                            <td class="fw-semibold text-navy"><?= e($pm['party_name']) ?></td>
                            <td>
                                <span class="badge bg-<?= $pm['direction'] === 'received' ? 'soft-green' : 'soft-red' ?>">
                                    <?= $pm['direction'] === 'received' ? e(t('received_in')) : e(t('paid_out')) ?>
                                </span>
                            </td>
                            <td class="text-uppercase"><?= e($pm['method']) ?></td>
                            <td class="fw-bold"><?= format_rs((float)$pm['amount']) ?></td>
                            <td class="text-muted"><?= e($pm['notes']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Payment Modal -->
<div class="modal fade" id="addPayModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <?= csrf_field() ?>
            <?= tx_field() ?>
            <input type="hidden" name="action" value="add_payment">
            <div class="modal-header"><h5 class="modal-title fw-bold">Payment Entry</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Party (Dukaan / Godown)</label>
                    <select name="party_id" class="form-select" required>
                        <option value="">-- Select Party --</option>
                        <?php foreach ($parties as $pt): ?>
                            <option value="<?= $pt['id'] ?>"><?= e($pt['name']) ?> (<?= $pt['type'] === 'supplier' ? 'Dukaan' : 'Godown' ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Lena / Dena</label>
                        <select name="direction" class="form-select">
                            <option value="paid" <?= ($_GET['dir'] ?? '') === 'paid' ? 'selected' : '' ?>>Diye (Paid to Dukaan)</option>
                            <option value="received" <?= ($_GET['dir'] ?? '') === 'received' ? 'selected' : '' ?>>Wasool (Received from Godown)</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Date</label>
                        <input type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Amount</label>
                        <input type="number" step="0.01" min="1" name="amount" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Method</label>
                        <select name="method" class="form-select">
                            <option value="cash">Cash</option>
                            <option value="jazzcash">JazzCash</option>
                            <option value="easypaisa">EasyPaisa</option>
                            <option value="bank">Bank Transfer</option>
                        </select>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Notes</label>
                    <input type="text" name="notes" class="form-control">
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary w-100">Save Payment</button></div>
        </form>
    </div>
</div>

<?php if (!empty($_GET['new'])): ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        new bootstrap.Modal(document.getElementById('addPayModal')).show();
    });
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
