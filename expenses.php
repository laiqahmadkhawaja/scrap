<?php
require_once __DIR__ . '/includes/auth.php';
$companyId = require_tenant();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = $_POST['action'] ?? '';
    $txId = $_POST['client_tx_id'] ?? null;

    if ($action === 'add_expense') {
        if (is_duplicate_tx($pdo, 'expenses', $companyId, $txId)) {
            set_flash('info', 'Duplicate expense ignored.');
        } else {
            $category = trim($_POST['category'] ?? 'Other');
            $amount = (float) ($_POST['amount'] ?? 0);
            $expDate = $_POST['expense_date'] ?: date('Y-m-d');
            $tripId = !empty($_POST['trip_id']) ? (int) $_POST['trip_id'] : null;
            $notes = trim($_POST['notes'] ?? '');

            if ($tripId !== null) {
                $chkT = $pdo->prepare("SELECT id FROM trips WHERE id = ? AND company_id = ?");
                $chkT->execute([$tripId, $companyId]);
                if (!$chkT->fetch()) $tripId = null;
            }

            if ($amount > 0) {
                $pdo->prepare("INSERT INTO expenses (company_id, trip_id, expense_date, category, amount, notes, client_tx_id) VALUES (?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$companyId, $tripId, $expDate, $category, $amount, $notes, $txId]);
                set_flash('success', 'Kharcha save ho gaya.');
            } else {
                set_flash('danger', 'Valid amount darj karein.');
            }
        }
    } elseif ($action === 'delete_expense') {
        $eid = (int) ($_POST['expense_id'] ?? 0);
        if ($eid > 0) {
            $pdo->prepare("DELETE FROM expenses WHERE id = ? AND company_id = ?")->execute([$eid, $companyId]);
            set_flash('info', 'Expense delete ho gaya.');
        }
    }
    header('Location: expenses.php');
    exit;
}

$period = $_GET['period'] ?? 'month';
$today = date('Y-m-d');
if ($period === 'today') {
    $from = $today;
    $to = $today;
} elseif ($period === 'week') {
    $from = date('Y-m-d', strtotime('monday this week'));
    $to = $today;
} elseif ($period === 'custom') {
    $from = $_GET['from'] ?? date('Y-m-01');
    $to = $_GET['to'] ?? $today;
} else {
    $period = 'month';
    $from = date('Y-m-01');
    $to = $today;
}

$catFilter = $_GET['cat'] ?? '';
$where = " WHERE e.company_id = ? AND e.expense_date BETWEEN ? AND ?";
$params = [$companyId, $from, $to];
if ($catFilter !== '') {
    $where .= " AND e.category = ?";
    $params[] = $catFilter;
}

$stmt = $pdo->prepare("
    SELECT e.*, t.vehicle_no
    FROM expenses e
    LEFT JOIN trips t ON t.id = e.trip_id
    {$where}
    ORDER BY e.expense_date DESC, e.id DESC
");
$stmt->execute($params);
$expenses = $stmt->fetchAll();

$totalExp = (float) array_sum(array_column($expenses, 'amount'));

$catStmt = $pdo->prepare("SELECT category, COALESCE(SUM(amount),0) amt FROM expenses WHERE company_id = ? AND expense_date BETWEEN ? AND ? GROUP BY category ORDER BY amt DESC");
$catStmt->execute([$companyId, $from, $to]);
$catTotals = $catStmt->fetchAll();

$tripsStmt = $pdo->prepare("SELECT id, trip_date, vehicle_no FROM trips WHERE company_id = ? ORDER BY trip_date DESC, id DESC LIMIT 30");
$tripsStmt->execute([$companyId]);
$recentTrips = $tripsStmt->fetchAll();

$pageTitle = t('expenses');
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
    <div>
        <h4 class="fw-bold text-navy mb-0"><?= e(t('expenses_page')) ?></h4>
        <small class="text-muted"><?= e(t('expenses_sub')) ?></small>
    </div>
    <button class="btn btn-danger fw-semibold" data-bs-toggle="modal" data-bs-target="#addExpModal">
        <?= e(t('add_expense')) ?>
    </button>
</div>

<!-- Period Filter -->
<div class="card p-3 mb-3 no-print">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-12 col-md-5">
            <div class="btn-group btn-group-sm w-100">
                <a href="expenses.php?period=today" class="btn btn-outline-secondary <?= $period === 'today' ? 'active' : '' ?>">Today</a>
                <a href="expenses.php?period=week" class="btn btn-outline-secondary <?= $period === 'week' ? 'active' : '' ?>">This Week</a>
                <a href="expenses.php?period=month" class="btn btn-outline-secondary <?= $period === 'month' ? 'active' : '' ?>">This Month</a>
            </div>
        </div>
        <div class="col-5 col-md-2">
            <input type="date" name="from" value="<?= e($from) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-5 col-md-2">
            <input type="date" name="to" value="<?= e($to) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-2 col-md-3 d-flex gap-1">
            <input type="hidden" name="period" value="custom">
            <button class="btn btn-primary btn-sm flex-fill"><?= e(t('filter')) ?></button>
        </div>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <div class="kpi-card d-flex flex-column justify-content-center">
            <small class="text-muted">Total Expenses (<?= date('d M', strtotime($from)) ?> - <?= date('d M', strtotime($to)) ?>)</small>
            <div class="fs-3 fw-bold text-danger mt-1"><?= format_rs($totalExp) ?></div>
            <small class="text-muted"><?= count($expenses) ?> records</small>
        </div>
    </div>
    <div class="col-12 col-md-8">
        <div class="card p-3 h-100">
            <h6 class="fw-bold mb-2">Category Breakdown</h6>
            <?php if (empty($catTotals)): ?>
                <div class="text-muted small">No expenses in this period.</div>
            <?php else: ?>
                <div class="row g-2 align-items-center">
                    <div class="col-12 col-sm-6">
                        <?php foreach ($catTotals as $ct): ?>
                            <div class="d-flex justify-content-between small py-1 border-bottom">
                                <span><?= e($ct['category']) ?></span>
                                <strong class="text-danger"><?= format_rs((float)$ct['amt']) ?></strong>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="col-12 col-sm-6" style="max-height:170px;">
                        <canvas id="expCatChart" height="150"></canvas>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if (empty($expenses)): ?>
            <div class="p-4 text-center text-muted">Is period mein koi kharcha nahi mila.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr><th>Date</th><th>Category</th><th>Trip / Vehicle</th><th>Notes</th><th>Amount</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($expenses as $ex): ?>
                        <tr>
                            <td><?= date('d M Y', strtotime($ex['expense_date'])) ?></td>
                            <td class="fw-semibold"><?= e($ex['category']) ?></td>
                            <td>
                                <?php if ($ex['trip_id']): ?>
                                    <a href="trip_detail.php?id=<?= (int)$ex['trip_id'] ?>" class="badge bg-soft-blue text-decoration-none">
                                        #<?= (int)$ex['trip_id'] ?> <?= e($ex['vehicle_no'] ?? '') ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted">General</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-muted"><?= e($ex['notes'] ?: '-') ?></td>
                            <td class="fw-bold text-danger"><?= format_rs((float)$ex['amount']) ?></td>
                            <td class="text-end">
                                <form method="POST" onsubmit="return confirm('Delete this expense?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_expense">
                                    <input type="hidden" name="expense_id" value="<?= (int)$ex['id'] ?>">
                                    <button class="btn btn-link text-danger p-0 btn-sm"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Expense Modal -->
<div class="modal fade" id="addExpModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <?= csrf_field() ?>
            <?= tx_field() ?>
            <input type="hidden" name="action" value="add_expense">
            <div class="modal-header"><h5 class="modal-title fw-bold">Add Expense</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Category</label>
                        <select name="category" class="form-select">
                            <option value="Gaadi Kiraya">Gaadi Kiraya</option>
                            <option value="Labour / Mazdoori">Labour / Mazdoori</option>
                            <option value="Fuel / Diesel">Fuel / Diesel</option>
                            <option value="Kanda Fee">Kanda Fee</option>
                            <option value="Chai / Khana">Chai / Khana</option>
                            <option value="Godown Rent">Godown Rent</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Date</label>
                        <input type="date" name="expense_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Amount</label>
                    <input type="number" step="0.01" min="1" name="amount" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Link to Trip (Optional)</label>
                    <select name="trip_id" class="form-select">
                        <option value="">-- General / Daily Expense --</option>
                        <?php foreach ($recentTrips as $rt): ?>
                            <option value="<?= (int)$rt['id'] ?>">#<?= (int)$rt['id'] ?> • <?= e($rt['vehicle_no']) ?> (<?= date('d M', strtotime($rt['trip_date'])) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Notes</label>
                    <input type="text" name="notes" class="form-control">
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-danger w-100">Save Expense</button></div>
        </form>
    </div>
</div>

<?php if (!empty($_GET['new'])): ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        new bootstrap.Modal(document.getElementById('addExpModal')).show();
    });
</script>
<?php endif; ?>

<?php if (!empty($catTotals)): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;
    new Chart(document.getElementById('expCatChart'), {
        type: 'doughnut',
        data: {
            labels: <?= json_encode(array_column($catTotals, 'category')) ?>,
            datasets: [{
                data: <?= json_encode(array_map('floatval', array_column($catTotals, 'amt'))) ?>,
                backgroundColor: ['#14243A', '#2563EB', '#E8A33A', '#DC4545', '#16A36A', '#64748b']
            }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } } }
    });
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
