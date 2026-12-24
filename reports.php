<?php
require_once __DIR__ . '/includes/auth.php';
$companyId = require_tenant();

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

$stmtP = $pdo->prepare("SELECT COALESCE(SUM(p.weight_kg),0) kg, COALESCE(SUM(p.total_amount),0) amt FROM purchases p JOIN trips t ON t.id = p.trip_id WHERE p.company_id = ? AND t.trip_date BETWEEN ? AND ?");
$stmtP->execute([$companyId, $from, $to]);
$purchase = $stmtP->fetch();

$stmtS = $pdo->prepare("SELECT COALESCE(SUM(s.kanda_weight_kg),0) kg, COALESCE(SUM(s.total_amount),0) amt FROM sales s JOIN trips t ON t.id = s.trip_id WHERE s.company_id = ? AND t.trip_date BETWEEN ? AND ?");
$stmtS->execute([$companyId, $from, $to]);
$sale = $stmtS->fetch();

$stmtE = $pdo->prepare("SELECT COALESCE(SUM(amount),0) amt FROM expenses WHERE company_id = ? AND expense_date BETWEEN ? AND ?");
$stmtE->execute([$companyId, $from, $to]);
$expense = (float) $stmtE->fetchColumn();

$wDiff = (float)$sale['kg'] - (float)$purchase['kg'];
$netProfit = (float)$sale['amt'] - (float)$purchase['amt'] - $expense;

// Day-wise breakdown
$dailyStmt = $pdo->prepare("
    SELECT t.trip_date,
        COUNT(DISTINCT t.id) AS total_trips,
        COALESCE((SELECT SUM(p.weight_kg) FROM purchases p JOIN trips t2 ON t2.id = p.trip_id WHERE t2.company_id = ? AND t2.trip_date = t.trip_date), 0) AS p_kg,
        COALESCE((SELECT SUM(p.total_amount) FROM purchases p JOIN trips t2 ON t2.id = p.trip_id WHERE t2.company_id = ? AND t2.trip_date = t.trip_date), 0) AS p_amt,
        COALESCE((SELECT SUM(s.kanda_weight_kg) FROM sales s JOIN trips t2 ON t2.id = s.trip_id WHERE t2.company_id = ? AND t2.trip_date = t.trip_date), 0) AS s_kg,
        COALESCE((SELECT SUM(s.total_amount) FROM sales s JOIN trips t2 ON t2.id = s.trip_id WHERE t2.company_id = ? AND t2.trip_date = t.trip_date), 0) AS s_amt,
        COALESCE((SELECT SUM(e.amount) FROM expenses e WHERE e.company_id = ? AND e.expense_date = t.trip_date), 0) AS exp_amt
    FROM trips t
    WHERE t.company_id = ? AND t.trip_date BETWEEN ? AND ?
    GROUP BY t.trip_date
    ORDER BY t.trip_date DESC
");
$dailyStmt->execute([$companyId, $companyId, $companyId, $companyId, $companyId, $companyId, $from, $to]);
$dailyRows = $dailyStmt->fetchAll();

$pageTitle = 'Daily Reports';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h5 class="fw-bold mb-0"><?= e(t('reports_title')) ?></h5>
        <small class="text-muted"><?= e(t('reports_sub')) ?></small>
    </div>
    <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
        <input type="date" name="from" value="<?= e($from) ?>" class="form-control form-control-sm" style="width:140px;">
        <span class="small text-muted">to</span>
        <input type="date" name="to" value="<?= e($to) ?>" class="form-control form-control-sm" style="width:140px;">
        <button class="btn btn-primary btn-sm"><?= e(t('show')) ?></button>
    </form>
</div>

<div class="row g-2 g-md-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card p-3">
            <small class="text-muted"><?= e(t('total_purchase')) ?></small>
            <h5 class="fw-bold text-primary mb-0"><?= format_rs((float)$purchase['amt']) ?></h5>
            <small class="text-secondary"><?= format_kg((float)$purchase['kg']) ?></small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card p-3">
            <small class="text-muted"><?= e(t('total_sale')) ?></small>
            <h5 class="fw-bold text-success mb-0"><?= format_rs((float)$sale['amt']) ?></h5>
            <small class="text-secondary"><?= format_kg((float)$sale['kg']) ?> (Diff: <?= ($wDiff >= 0 ? '+' : '') . number_format($wDiff, 1) ?> kg)</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card p-3">
            <small class="text-muted"><?= e(t('total_expense')) ?></small>
            <h5 class="fw-bold text-danger mb-0"><?= format_rs($expense) ?></h5>
            <small class="text-secondary">Gaadi + Mazdoori</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card p-3">
            <small class="text-muted"><?= e(t('net_profit')) ?></small>
            <h5 class="fw-bold <?= $netProfit >= 0 ? 'text-success' : 'text-danger' ?> mb-0"><?= format_rs($netProfit) ?></h5>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white py-3">
        <h6 class="fw-bold mb-0"><?= e(t('daily_breakdown')) ?></h6>
    </div>
    <div class="card-body p-0">
        <?php if (empty($dailyRows)): ?>
            <div class="p-4 text-center text-muted">Is date range mein koi data nahi mila.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th><?= e(t('date')) ?></th>
                            <th><?= e(t('trips_short')) ?></th>
                            <th><?= e(t('picked_kg')) ?></th>
                            <th><?= e(t('kanda_kg')) ?></th>
                            <th><?= e(t('expense')) ?></th>
                            <th><?= e(t('profit')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($dailyRows as $r):
                        $dayProfit = (float)$r['s_amt'] - (float)$r['p_amt'] - (float)$r['exp_amt'];
                    ?>
                        <tr>
                            <td class="fw-semibold"><?= date('d M Y', strtotime($r['trip_date'])) ?></td>
                            <td><?= (int)$r['total_trips'] ?></td>
                            <td><?= format_kg((float)$r['p_kg']) ?><br><span class="text-muted"><?= format_rs((float)$r['p_amt']) ?></span></td>
                            <td><?= format_kg((float)$r['s_kg']) ?><br><span class="text-muted"><?= format_rs((float)$r['s_amt']) ?></span></td>
                            <td class="text-danger"><?= format_rs((float)$r['exp_amt']) ?></td>
                            <td class="fw-bold <?= $dayProfit >= 0 ? 'text-success' : 'text-danger' ?>"><?= format_rs($dayProfit) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
