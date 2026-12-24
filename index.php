<?php
require_once __DIR__ . '/includes/auth.php';
$companyId = require_tenant();

$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$chartDays = (int) ($_GET['days'] ?? 7);
if (!in_array($chartDays, [7, 30], true)) $chartDays = 7;

// 1. Today's & Yesterday's KPIs
$kpiQuery = function (string $date) use ($pdo, $companyId): array {
    $p = $pdo->prepare("SELECT COALESCE(SUM(p.weight_kg),0) w, COALESCE(SUM(p.total_amount),0) amt FROM purchases p JOIN trips t ON t.id = p.trip_id WHERE p.company_id = ? AND t.trip_date = ?");
    $p->execute([$companyId, $date]);
    $pur = $p->fetch();

    $s = $pdo->prepare("SELECT COALESCE(SUM(s.kanda_weight_kg),0) w, COALESCE(SUM(s.total_amount),0) amt FROM sales s JOIN trips t ON t.id = s.trip_id WHERE s.company_id = ? AND t.trip_date = ?");
    $s->execute([$companyId, $date]);
    $sal = $s->fetch();

    $e = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE company_id = ? AND expense_date = ?");
    $e->execute([$companyId, $date]);
    $exp = (float) $e->fetchColumn();

    return [
        'p_kg' => (float) $pur['w'],
        'p_amt' => (float) $pur['amt'],
        's_kg' => (float) $sal['w'],
        's_amt' => (float) $sal['amt'],
        'exp' => $exp,
        'profit' => (float) $sal['amt'] - (float) $pur['amt'] - $exp,
    ];
};

$td = $kpiQuery($today);
$yd = $kpiQuery($yesterday);

// 2. Total Receivables & Payables + Outstanding Party Counts
$partyBalances = $pdo->prepare("
    SELECT p.id, p.type, p.opening_balance,
        COALESCE((SELECT SUM(total_amount) FROM purchases WHERE party_id = p.id), 0) AS pur,
        COALESCE((SELECT SUM(total_amount) FROM sales WHERE party_id = p.id), 0) AS sal,
        COALESCE((SELECT SUM(amount) FROM payments WHERE party_id = p.id AND direction = 'paid'), 0) AS paid,
        COALESCE((SELECT SUM(amount) FROM payments WHERE party_id = p.id AND direction = 'received'), 0) AS rec
    FROM parties p WHERE p.company_id = ?
");
$partyBalances->execute([$companyId]);
$totalReceivable = 0.0;
$totalPayable = 0.0;
$receivableCount = 0;
$payableCount = 0;
foreach ($partyBalances->fetchAll() as $pb) {
    if ($pb['type'] === 'buyer') {
        $bal = (float)$pb['opening_balance'] + (float)$pb['sal'] - (float)$pb['rec'];
        if ($bal > 0.01) {
            $totalReceivable += $bal;
            $receivableCount++;
        }
    } else {
        $bal = (float)$pb['opening_balance'] + (float)$pb['pur'] - (float)$pb['paid'];
        if ($bal > 0.01) {
            $totalPayable += $bal;
            $payableCount++;
        }
    }
}

// 3. Chart Data (Last N days)
$startDate = date('Y-m-d', strtotime('-' . ($chartDays - 1) . ' days'));
$labels = [];
$pSeries = [];
$sSeries = [];
$profitSeries = [];

$pMap = [];
$stmt = $pdo->prepare("SELECT t.trip_date dt, COALESCE(SUM(p.total_amount),0) amt FROM purchases p JOIN trips t ON t.id = p.trip_id WHERE p.company_id = ? AND t.trip_date BETWEEN ? AND ? GROUP BY t.trip_date");
$stmt->execute([$companyId, $startDate, $today]);
foreach ($stmt->fetchAll() as $r) $pMap[$r['dt']] = (float) $r['amt'];

$sMap = [];
$stmt = $pdo->prepare("SELECT t.trip_date dt, COALESCE(SUM(s.total_amount),0) amt FROM sales s JOIN trips t ON t.id = s.trip_id WHERE s.company_id = ? AND t.trip_date BETWEEN ? AND ? GROUP BY t.trip_date");
$stmt->execute([$companyId, $startDate, $today]);
foreach ($stmt->fetchAll() as $r) $sMap[$r['dt']] = (float) $r['amt'];

$eMap = [];
$stmt = $pdo->prepare("SELECT expense_date dt, COALESCE(SUM(amount),0) amt FROM expenses WHERE company_id = ? AND expense_date BETWEEN ? AND ? GROUP BY expense_date");
$stmt->execute([$companyId, $startDate, $today]);
foreach ($stmt->fetchAll() as $r) $eMap[$r['dt']] = (float) $r['amt'];

for ($i = $chartDays - 1; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $labels[] = date('d M', strtotime($d));
    $pv = $pMap[$d] ?? 0.0;
    $sv = $sMap[$d] ?? 0.0;
    $ev = $eMap[$d] ?? 0.0;
    $pSeries[] = $pv;
    $sSeries[] = $sv;
    $profitSeries[] = $sv - $pv - $ev;
}

// Expense Breakdown (Last 30 days)
$expCats = $pdo->prepare("SELECT category, COALESCE(SUM(amount),0) amt FROM expenses WHERE company_id = ? AND expense_date >= ? GROUP BY category ORDER BY amt DESC");
$expCats->execute([$companyId, date('Y-m-d', strtotime('-30 days'))]);
$expBreakdown = $expCats->fetchAll();

// 4. Recent Trips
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
    LIMIT 6
");
$stmtTrips->execute([$companyId]);
$recentTrips = $stmtTrips->fetchAll();

// 5. Recent Transactions Feed
$recentTxStmt = $pdo->prepare("
    (SELECT 'Purchase' AS tx_type, t.trip_date AS tx_date, pt.name AS party_name, p.total_amount AS amount, p.created_at AS ts
     FROM purchases p JOIN trips t ON t.id = p.trip_id JOIN parties pt ON pt.id = p.party_id WHERE p.company_id = ? ORDER BY p.id DESC LIMIT 5)
    UNION ALL
    (SELECT 'Kanda Sale' AS tx_type, t.trip_date AS tx_date, pt.name AS party_name, s.total_amount AS amount, s.created_at AS ts
     FROM sales s JOIN trips t ON t.id = s.trip_id JOIN parties pt ON pt.id = s.party_id WHERE s.company_id = ? ORDER BY s.id DESC LIMIT 5)
    UNION ALL
    (SELECT CONCAT('Payment (', pm.direction, ')') AS tx_type, pm.payment_date AS tx_date, pt.name AS party_name, pm.amount AS amount, pm.created_at AS ts
     FROM payments pm JOIN parties pt ON pt.id = pm.party_id WHERE pm.company_id = ? ORDER BY pm.id DESC LIMIT 5)
    UNION ALL
    (SELECT CONCAT('Expense: ', e.category) AS tx_type, e.expense_date AS tx_date, COALESCE(e.notes, '-') AS party_name, e.amount AS amount, e.created_at AS ts
     FROM expenses e WHERE e.company_id = ? ORDER BY e.id DESC LIMIT 5)
    ORDER BY ts DESC LIMIT 8
");
$recentTxStmt->execute([$companyId, $companyId, $companyId, $companyId]);
$recentTxs = $recentTxStmt->fetchAll();

$pageTitle = t('dashboard');
require_once __DIR__ . '/includes/header.php';
?>

<!-- Welcome Section -->
<div class="card p-3 p-md-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="text-muted small"><?= e(t('welcome_back')) ?>, <strong class="text-navy"><?= e($_SESSION['user_name']) ?></strong></div>
            <h4 class="fw-bold text-navy mb-1"><?= e(t('today_summary')) ?></h4>
            <div class="small text-muted">
                <?= e($_SESSION['company_name']) ?> • <?= date('l, d M Y') ?>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="trips.php?new=1" class="btn btn-primary fw-semibold">
                <i class="bi bi-plus-lg me-1"></i> <?= e(t('new_trip_btn')) ?>
            </a>
            <a href="payments.php?new=1" class="btn btn-outline-success fw-semibold">
                <i class="bi bi-cash-coin me-1"></i> <?= e(t('add_payment')) ?>
            </a>
            <a href="expenses.php?new=1" class="btn btn-outline-danger fw-semibold">
                <i class="bi bi-wallet2 me-1"></i> <?= e(t('add_expense_btn')) ?>
            </a>
        </div>
    </div>
</div>

<!-- 6 Financial KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-4 col-xl-2">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="kpi-icon bg-soft-blue"><i class="bi bi-box-arrow-in-down"></i></span>
                <?php if ($yd['p_amt'] > 0): $diff = $td['p_amt'] - $yd['p_amt']; ?>
                    <span class="badge bg-light text-dark border" style="font-size:10px;"><?= ($diff >= 0 ? '+' : '') . format_rs($diff) ?></span>
                <?php endif; ?>
            </div>
            <div class="small text-muted"><?= e(t('today_purchase')) ?></div>
            <div class="fs-5 fw-bold text-navy mt-1"><?= format_rs($td['p_amt']) ?></div>
            <div class="small text-muted"><?= format_kg($td['p_kg']) ?></div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-xl-2">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="kpi-icon bg-soft-green"><i class="bi bi-receipt"></i></span>
                <?php if ($yd['s_amt'] > 0): $diff = $td['s_amt'] - $yd['s_amt']; ?>
                    <span class="badge bg-light text-dark border" style="font-size:10px;"><?= ($diff >= 0 ? '+' : '') . format_rs($diff) ?></span>
                <?php endif; ?>
            </div>
            <div class="small text-muted"><?= e(t('today_sale')) ?></div>
            <div class="fs-5 fw-bold text-success mt-1"><?= format_rs($td['s_amt']) ?></div>
            <div class="small text-muted"><?= format_kg($td['s_kg']) ?></div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-xl-2">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="kpi-icon <?= $td['profit'] >= 0 ? 'bg-soft-green' : 'bg-soft-red' ?>"><i class="bi bi-graph-up-arrow"></i></span>
            </div>
            <div class="small text-muted"><?= e(t('today_profit')) ?></div>
            <div class="fs-5 fw-bold <?= $td['profit'] >= 0 ? 'text-success' : 'text-danger' ?> mt-1"><?= format_rs($td['profit']) ?></div>
            <div class="small text-muted">Sale - Pur - Exp</div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-xl-2">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="kpi-icon bg-soft-red"><i class="bi bi-fuel-pump"></i></span>
            </div>
            <div class="small text-muted"><?= e(t('today_expense')) ?></div>
            <div class="fs-5 fw-bold text-danger mt-1"><?= format_rs($td['exp']) ?></div>
            <div class="small text-muted">Gaadi / Labour</div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-xl-2">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="kpi-icon bg-soft-green"><i class="bi bi-arrow-down-left-circle"></i></span>
                <span class="badge bg-soft-green"><?= $receivableCount ?></span>
            </div>
            <div class="small text-muted"><?= e(t('total_receivable')) ?></div>
            <div class="fs-5 fw-bold text-success mt-1"><?= format_rs($totalReceivable) ?></div>
            <div class="small text-muted"><?= $receivableCount ?> Buyers</div>
        </div>
    </div>

    <div class="col-6 col-md-4 col-xl-2">
        <div class="kpi-card">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <span class="kpi-icon bg-soft-amber"><i class="bi bi-arrow-up-right-circle"></i></span>
                <span class="badge bg-soft-amber"><?= $payableCount ?></span>
            </div>
            <div class="small text-muted"><?= e(t('total_payable')) ?></div>
            <div class="fs-5 fw-bold text-danger mt-1"><?= format_rs($totalPayable) ?></div>
            <div class="small text-muted"><?= $payableCount ?> Suppliers</div>
        </div>
    </div>
</div>

<!-- Analytics Charts -->
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-5">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h6 class="fw-bold mb-0">Purchase vs Sales</h6>
                <div class="btn-group btn-group-sm">
                    <a href="index.php?days=7" class="btn btn-outline-secondary <?= $chartDays === 7 ? 'active' : '' ?>">7D</a>
                    <a href="index.php?days=30" class="btn btn-outline-secondary <?= $chartDays === 30 ? 'active' : '' ?>">30D</a>
                </div>
            </div>
            <div class="card-body">
                <canvas id="purSaleChart" height="210"></canvas>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-4">
        <div class="card h-100">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0">Profit Trend (<?= $chartDays ?>D)</h6>
            </div>
            <div class="card-body">
                <canvas id="profitChart" height="210"></canvas>
            </div>
        </div>
    </div>
    <div class="col-12 col-lg-3">
        <div class="card h-100">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0">Expense Breakdown (30D)</h6>
            </div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <?php if (empty($expBreakdown)): ?>
                    <span class="text-muted small">No expenses recorded in last 30 days.</span>
                <?php else: ?>
                    <canvas id="expenseChart" height="210"></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions + Outstanding Summary -->
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-8">
        <div class="card h-100">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0"><?= e(t('quick_actions')) ?></h6>
            </div>
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-6 col-sm-4">
                        <a href="trips.php?new=1" class="btn btn-light border w-100 py-3 text-start d-flex align-items-center gap-2">
                            <i class="bi bi-truck text-primary fs-5"></i>
                            <span class="small fw-semibold"><?= e(t('new_trip_btn')) ?></span>
                        </a>
                    </div>
                    <div class="col-6 col-sm-4">
                        <a href="trips.php" class="btn btn-light border w-100 py-3 text-start d-flex align-items-center gap-2">
                            <i class="bi bi-box-arrow-in-down text-primary fs-5"></i>
                            <span class="small fw-semibold"><?= e(t('add_purchase')) ?></span>
                        </a>
                    </div>
                    <div class="col-6 col-sm-4">
                        <a href="trips.php" class="btn btn-light border w-100 py-3 text-start d-flex align-items-center gap-2">
                            <i class="bi bi-receipt text-success fs-5"></i>
                            <span class="small fw-semibold"><?= e(t('add_kanda_sale')) ?></span>
                        </a>
                    </div>
                    <div class="col-6 col-sm-4">
                        <a href="expenses.php?new=1" class="btn btn-light border w-100 py-3 text-start d-flex align-items-center gap-2">
                            <i class="bi bi-wallet2 text-danger fs-5"></i>
                            <span class="small fw-semibold"><?= e(t('add_expense_btn')) ?></span>
                        </a>
                    </div>
                    <div class="col-6 col-sm-4">
                        <a href="payments.php?new=1&dir=received" class="btn btn-light border w-100 py-3 text-start d-flex align-items-center gap-2">
                            <i class="bi bi-arrow-down-left-circle text-success fs-5"></i>
                            <span class="small fw-semibold"><?= e(t('receive_payment')) ?></span>
                        </a>
                    </div>
                    <div class="col-6 col-sm-4">
                        <a href="payments.php?new=1&dir=paid" class="btn btn-light border w-100 py-3 text-start d-flex align-items-center gap-2">
                            <i class="bi bi-arrow-up-right-circle text-warning fs-5"></i>
                            <span class="small fw-semibold"><?= e(t('pay_supplier')) ?></span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h6 class="fw-bold mb-0"><?= e(t('outstanding_sum')) ?></h6>
                <a href="parties.php" class="small text-decoration-none"><?= e(t('view_all')) ?></a>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                    <div>
                        <div class="small text-muted">Receivable from Buyers</div>
                        <div class="fw-bold text-success fs-5"><?= format_rs($totalReceivable) ?></div>
                    </div>
                    <span class="badge bg-soft-green"><?= $receivableCount ?> Parties</span>
                </div>
                <div class="d-flex justify-content-between align-items-center py-2">
                    <div>
                        <div class="small text-muted">Payable to Suppliers</div>
                        <div class="fw-bold text-danger fs-5"><?= format_rs($totalPayable) ?></div>
                    </div>
                    <span class="badge bg-soft-red"><?= $payableCount ?> Parties</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Recent Trips + Recent Transactions -->
<div class="row g-3">
    <div class="col-12 col-xl-7">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h6 class="fw-bold mb-0"><?= e(t('recent_trips')) ?></h6>
                <a href="trips.php" class="small text-decoration-none"><?= e(t('view_all')) ?></a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recentTrips)): ?>
                    <div class="p-4 text-center text-muted small">No trips yet. <a href="trips.php?new=1">Create your first trip</a>.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead>
                                <tr>
                                    <th><?= e(t('date_vehicle')) ?></th>
                                    <th><?= e(t('picked_kg')) ?></th>
                                    <th><?= e(t('kanda_kg')) ?></th>
                                    <th><?= e(t('expense')) ?></th>
                                    <th><?= e(t('profit')) ?></th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($recentTrips as $t):
                                $profit = (float) $t['s_amt'] - (float) $t['p_amt'] - (float) $t['exp_amt'];
                            ?>
                                <tr style="cursor:pointer;" onclick="window.location='trip_detail.php?id=<?= $t['id'] ?>'">
                                    <td>
                                        <div class="fw-semibold text-navy"><?= e($t['vehicle_no']) ?></div>
                                        <div class="text-muted" style="font-size:11px;"><?= date('d M Y', strtotime($t['trip_date'])) ?> • <?= e($t['driver_name'] ?: '-') ?></div>
                                    </td>
                                    <td><?= format_rs((float) $t['p_amt']) ?><br><span class="text-muted" style="font-size:11px;"><?= format_kg((float) $t['p_kg']) ?></span></td>
                                    <td><?= format_rs((float) $t['s_amt']) ?><br><span class="text-muted" style="font-size:11px;"><?= format_kg((float) $t['s_kg']) ?></span></td>
                                    <td class="text-danger"><?= format_rs((float) $t['exp_amt']) ?></td>
                                    <td class="fw-bold <?= $profit >= 0 ? 'text-success' : 'text-danger' ?>"><?= format_rs($profit) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-xl-5">
        <div class="card h-100">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0"><?= e(t('recent_tx')) ?></h6>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recentTxs)): ?>
                    <div class="p-4 text-center text-muted small">No recent transactions.</div>
                <?php else: ?>
                    <div class="list-group list-group-flush small">
                        <?php foreach ($recentTxs as $tx): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                                <div>
                                    <div class="fw-semibold"><?= e($tx['tx_type']) ?></div>
                                    <div class="text-muted" style="font-size:11px;"><?= date('d M', strtotime($tx['tx_date'])) ?> • <?= e($tx['party_name']) ?></div>
                                </div>
                                <div class="fw-bold text-navy"><?= format_rs((float) $tx['amount']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') return;
    const labels = <?= json_encode($labels) ?>;
    const pData = <?= json_encode($pSeries) ?>;
    const sData = <?= json_encode($sSeries) ?>;
    const profitData = <?= json_encode($profitSeries) ?>;

    new Chart(document.getElementById('purSaleChart'), {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                { label: 'Purchase', data: pData, backgroundColor: '#2563EB', borderRadius: 4 },
                { label: 'Sale', data: sData, backgroundColor: '#16A36A', borderRadius: 4 }
            ]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } }, scales: { y: { beginAtZero: true } } }
    });

    new Chart(document.getElementById('profitChart'), {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Net Profit',
                data: profitData,
                borderColor: '#14243A',
                backgroundColor: 'rgba(37, 99, 235, 0.08)',
                fill: true,
                tension: 0.3
            }]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });

    const expEl = document.getElementById('expenseChart');
    if (expEl) {
        new Chart(expEl, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(array_column($expBreakdown, 'category')) ?>,
                datasets: [{
                    data: <?= json_encode(array_map('floatval', array_column($expBreakdown, 'amt'))) ?>,
                    backgroundColor: ['#14243A', '#2563EB', '#E8A33A', '#DC4545', '#16A36A', '#64748b']
                }]
            },
            options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
