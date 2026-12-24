<?php
require_once __DIR__ . '/includes/auth.php';
$companyId = require_tenant();

$today = date('Y-m-d');

// Today's summary
$stmtP = $pdo->prepare("SELECT COALESCE(SUM(weight_kg),0) w, COALESCE(SUM(total_amount),0) amt FROM purchases p JOIN trips t ON t.id = p.trip_id WHERE p.company_id = ? AND t.trip_date = ?");
$stmtP->execute([$companyId, $today]);
$todayPurchase = $stmtP->fetch();

$stmtS = $pdo->prepare("SELECT COALESCE(SUM(kanda_weight_kg),0) w, COALESCE(SUM(total_amount),0) amt FROM sales s JOIN trips t ON t.id = s.trip_id WHERE s.company_id = ? AND t.trip_date = ?");
$stmtS->execute([$companyId, $today]);
$todaySale = $stmtS->fetch();

$stmtE = $pdo->prepare("SELECT COALESCE(SUM(amount),0) amt FROM expenses WHERE company_id = ? AND expense_date = ?");
$stmtE->execute([$companyId, $today]);
$todayExpense = (float) $stmtE->fetchColumn();

$todayProfit = (float) $todaySale['amt'] - (float) $todayPurchase['amt'] - $todayExpense;

// Recent trips
$stmtTrips = $pdo->prepare("
    SELECT t.*,
        (SELECT COALESCE(SUM(weight_kg),0) FROM purchases WHERE trip_id = t.id) AS p_kg,
        (SELECT COALESCE(SUM(total_amount),0) FROM purchases WHERE trip_id = t.id) AS p_amt,
        (SELECT COALESCE(SUM(kanda_weight_kg),0) FROM sales WHERE trip_id = t.id) AS s_kg,
        (SELECT COALESCE(SUM(total_amount),0) FROM sales WHERE trip_id = t.id) AS s_amt,
        (SELECT COALESCE(SUM(amount),0) FROM expenses WHERE trip_id = t.id) AS exp_amt
    FROM trips t
    WHERE t.company_id = ?
    ORDER BY t.trip_date DESC, t.id DESC
    LIMIT 8
");
$stmtTrips->execute([$companyId]);
$recentTrips = $stmtTrips->fetchAll();

$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h5 class="fw-bold mb-0"><?= e(t('today_summary')) ?> (<?= date('d M Y') ?>)</h5>
        <small class="text-muted"><?= e($_SESSION['company_name']) ?> • <span class="badge bg-info text-dark text-uppercase"><?= e($_SESSION['company_plan']) ?></span></small>
    </div>
    <a href="trips.php?new=1" class="btn btn-primary btn-sm fw-semibold">
        <i class="bi bi-plus-lg"></i> <?= e(t('new_trip_btn')) ?>
    </a>
</div>

<div class="row g-2 g-md-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card stat-card bg-white p-3">
            <small class="text-muted"><?= e(t('today_purchase')) ?></small>
            <h5 class="fw-bold text-primary mb-0 mt-1"><?= format_rs((float) $todayPurchase['amt']) ?></h5>
            <small class="text-secondary"><?= format_kg((float) $todayPurchase['w']) ?></small>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card bg-white p-3">
            <small class="text-muted"><?= e(t('today_sale')) ?></small>
            <h5 class="fw-bold text-success mb-0 mt-1"><?= format_rs((float) $todaySale['amt']) ?></h5>
            <small class="text-secondary">Kanda: <?= format_kg((float) $todaySale['w']) ?></small>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card bg-white p-3">
            <small class="text-muted"><?= e(t('today_expense')) ?></small>
            <h5 class="fw-bold text-danger mb-0 mt-1"><?= format_rs($todayExpense) ?></h5>
            <small class="text-secondary">Transport & Mazdoori</small>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card stat-card bg-white p-3">
            <small class="text-muted"><?= e(t('today_profit')) ?></small>
            <h5 class="fw-bold <?= $todayProfit >= 0 ? 'text-success' : 'text-danger' ?> mb-0 mt-1">
                <?= format_rs($todayProfit) ?>
            </h5>
            <small class="text-secondary">Sale - Purchase - Exp</small>
        </div>
    </div>
</div>

<!-- Quick Actions for Mobile -->
<div class="row g-2 mb-4 d-lg-none">
    <div class="col-6">
        <a href="trips.php?new=1" class="btn btn-outline-primary w-100 py-2 small fw-semibold">
            <i class="bi bi-truck me-1"></i> <?= e(t('trip_entry')) ?>
        </a>
    </div>
    <div class="col-6">
        <a href="payments.php" class="btn btn-outline-success w-100 py-2 small fw-semibold">
            <i class="bi bi-cash-coin me-1"></i> <?= e(t('cash_in_out')) ?>
        </a>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
        <h6 class="fw-bold mb-0"><?= e(t('recent_trips')) ?></h6>
        <a href="trips.php" class="small text-decoration-none"><?= e(t('view_all')) ?></a>
    </div>
    <div class="card-body p-0">
        <?php if (empty($recentTrips)): ?>
            <div class="p-4 text-center text-muted">
                Abhi koi trip add nahi hui. <a href="trips.php?new=1">Pehli gaadi add karein</a>.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th><?= e(t('date_vehicle')) ?></th>
                            <th><?= e(t('picked_kg')) ?></th>
                            <th><?= e(t('kanda_kg')) ?></th>
                            <th><?= e(t('expense')) ?></th>
                            <th><?= e(t('profit')) ?></th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody class="small">
                    <?php foreach ($recentTrips as $t):
                        $profit = (float) $t['s_amt'] - (float) $t['p_amt'] - (float) $t['exp_amt'];
                    ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($t['vehicle_no']) ?></div>
                                <div class="text-muted" style="font-size:11px;"><?= date('d M', strtotime($t['trip_date'])) ?> • <?= e($t['route_note'] ?: 'Scrap Load') ?></div>
                            </td>
                            <td>
                                <div><?= format_kg((float) $t['p_kg']) ?></div>
                                <div class="text-muted" style="font-size:11px;"><?= format_rs((float) $t['p_amt']) ?></div>
                            </td>
                            <td>
                                <div><?= format_kg((float) $t['s_kg']) ?></div>
                                <div class="text-muted" style="font-size:11px;"><?= format_rs((float) $t['s_amt']) ?></div>
                            </td>
                            <td class="text-danger"><?= format_rs((float) $t['exp_amt']) ?></td>
                            <td class="fw-bold <?= $profit >= 0 ? 'text-success' : 'text-danger' ?>"><?= format_rs($profit) ?></td>
                            <td class="text-end">
                                <a href="trip_detail.php?id=<?= $t['id'] ?>" class="btn btn-sm btn-light border"><?= e(t('open')) ?></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
