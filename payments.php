<?php
require_once __DIR__ . '/includes/auth.php';
$companyId = require_tenant();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_payment') {
    $partyId = (int) $_POST['party_id'];
    $date = $_POST['payment_date'] ?: date('Y-m-d');
    $direction = $_POST['direction'] === 'received' ? 'received' : 'paid';
    $amount = (float) ($_POST['amount'] ?? 0);
    $method = in_array($_POST['method'], ['cash', 'jazzcash', 'easypaisa', 'bank'], true) ? $_POST['method'] : 'cash';
    $notes = trim($_POST['notes'] ?? '');

    if ($partyId && $amount > 0) {
        $pdo->prepare("INSERT INTO payments (company_id, party_id, payment_date, direction, amount, method, notes) VALUES (?, ?, ?, ?, ?, ?, ?)")
            ->execute([$companyId, $partyId, $date, $direction, $amount, $method, $notes]);
        set_flash('success', 'Payment entry save ho gayi.');
    }
    header('Location: payments.php');
    exit;
}

$parties = $pdo->prepare("SELECT id, name, type FROM parties WHERE company_id = ? ORDER BY name");
$parties->execute([$companyId]);
$parties = $parties->fetchAll();

$rows = $pdo->prepare("
    SELECT pm.*, pt.name AS party_name, pt.type AS party_type
    FROM payments pm
    JOIN parties pt ON pt.id = pm.party_id
    WHERE pm.company_id = ?
    ORDER BY pm.payment_date DESC, pm.id DESC
    LIMIT 50
");
$rows->execute([$companyId]);
$payments = $rows->fetchAll();

$pageTitle = 'Payments';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h5 class="fw-bold mb-0"><?= e(t('payments_title')) ?></h5>
        <small class="text-muted"><?= e(t('payments_sub')) ?></small>
    </div>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addPayModal"><?= e(t('add_payment')) ?></button>
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if (empty($payments)): ?>
            <div class="p-4 text-center text-muted">Abhi koi payment entry nahi hai.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr><th>Date</th><th>Party</th><th>Type</th><th>Method</th><th>Amount</th><th>Notes</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($payments as $pm): ?>
                        <tr>
                            <td><?= date('d M Y', strtotime($pm['payment_date'])) ?></td>
                            <td class="fw-semibold"><?= e($pm['party_name']) ?></td>
                            <td>
                                <span class="badge bg-<?= $pm['direction'] === 'received' ? 'success' : 'danger' ?>">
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
            <input type="hidden" name="action" value="add_payment">
            <div class="modal-header"><h5 class="modal-title">Payment Entry</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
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
                            <option value="paid">Diye (Paid to Dukaan)</option>
                            <option value="received">Wasool (Received from Godown)</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Date</label>
                        <input type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Amount (Rs)</label>
                        <input type="number" step="0.01" name="amount" class="form-control" required>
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

<?php require_once __DIR__ . '/includes/footer.php'; ?>
