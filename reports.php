<?php
require_once __DIR__ . '/includes/auth.php';
$companyId = require_tenant();

$reportType = $_GET['type'] ?? 'daily';
$validTypes = ['daily', 'monthly', 'trip_profit', 'purchase', 'sales', 'expense', 'outstanding', 'weight_diff', 'payment'];
if (!in_array($reportType, $validTypes, true)) $reportType = 'daily';

$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

$headers = [];
$rows = [];
$summary = [];

if ($reportType === 'daily') {
    $headers = ['Date', 'Trips', 'Purchase (kg)', 'Purchase (Rs)', 'Kanda (kg)', 'Sale (Rs)', 'Expense (Rs)', 'Net Profit (Rs)'];
    $stmt = $pdo->prepare("
        SELECT t.trip_date dt, COUNT(DISTINCT t.id) trips,
            COALESCE((SELECT SUM(p.weight_kg) FROM purchases p JOIN trips t2 ON t2.id = p.trip_id WHERE t2.company_id = ? AND t2.trip_date = t.trip_date), 0) p_kg,
            COALESCE((SELECT SUM(p.total_amount) FROM purchases p JOIN trips t2 ON t2.id = p.trip_id WHERE t2.company_id = ? AND t2.trip_date = t.trip_date), 0) p_amt,
            COALESCE((SELECT SUM(s.kanda_weight_kg) FROM sales s JOIN trips t2 ON t2.id = s.trip_id WHERE t2.company_id = ? AND t2.trip_date = t.trip_date), 0) s_kg,
            COALESCE((SELECT SUM(s.total_amount) FROM sales s JOIN trips t2 ON t2.id = s.trip_id WHERE t2.company_id = ? AND t2.trip_date = t.trip_date), 0) s_amt,
            COALESCE((SELECT SUM(e.amount) FROM expenses e WHERE e.company_id = ? AND e.expense_date = t.trip_date), 0) exp_amt
        FROM trips t WHERE t.company_id = ? AND t.trip_date BETWEEN ? AND ?
        GROUP BY t.trip_date ORDER BY t.trip_date DESC
    ");
    $stmt->execute([$companyId, $companyId, $companyId, $companyId, $companyId, $companyId, $from, $to]);
    foreach ($stmt->fetchAll() as $r) {
        $prof = (float)$r['s_amt'] - (float)$r['p_amt'] - (float)$r['exp_amt'];
        $rows[] = [$r['dt'], $r['trips'], number_format((float)$r['p_kg'], 1), number_format((float)$r['p_amt'], 0), number_format((float)$r['s_kg'], 1), number_format((float)$r['s_amt'], 0), number_format((float)$r['exp_amt'], 0), number_format($prof, 0)];
    }
} elseif ($reportType === 'monthly') {
    $headers = ['Month', 'Trips', 'Purchase (Rs)', 'Sale (Rs)', 'Expense (Rs)', 'Net Profit (Rs)'];
    $months = [];

    $qT = $pdo->prepare("SELECT DATE_FORMAT(trip_date, '%Y-%m') ym, COUNT(*) cnt FROM trips WHERE company_id = ? AND trip_date BETWEEN ? AND ? GROUP BY ym");
    $qT->execute([$companyId, $from, $to]);
    foreach ($qT->fetchAll() as $r) {
        $months[$r['ym']] = ['trips' => (int)$r['cnt'], 'p' => 0.0, 's' => 0.0, 'e' => 0.0];
    }

    $qP = $pdo->prepare("SELECT DATE_FORMAT(t.trip_date, '%Y-%m') ym, COALESCE(SUM(p.total_amount),0) amt FROM purchases p JOIN trips t ON t.id = p.trip_id WHERE p.company_id = ? AND t.trip_date BETWEEN ? AND ? GROUP BY ym");
    $qP->execute([$companyId, $from, $to]);
    foreach ($qP->fetchAll() as $r) {
        if (!isset($months[$r['ym']])) $months[$r['ym']] = ['trips' => 0, 'p' => 0.0, 's' => 0.0, 'e' => 0.0];
        $months[$r['ym']]['p'] = (float)$r['amt'];
    }

    $qS = $pdo->prepare("SELECT DATE_FORMAT(t.trip_date, '%Y-%m') ym, COALESCE(SUM(s.total_amount),0) amt FROM sales s JOIN trips t ON t.id = s.trip_id WHERE s.company_id = ? AND t.trip_date BETWEEN ? AND ? GROUP BY ym");
    $qS->execute([$companyId, $from, $to]);
    foreach ($qS->fetchAll() as $r) {
        if (!isset($months[$r['ym']])) $months[$r['ym']] = ['trips' => 0, 'p' => 0.0, 's' => 0.0, 'e' => 0.0];
        $months[$r['ym']]['s'] = (float)$r['amt'];
    }

    $qE = $pdo->prepare("SELECT DATE_FORMAT(expense_date, '%Y-%m') ym, COALESCE(SUM(amount),0) amt FROM expenses WHERE company_id = ? AND expense_date BETWEEN ? AND ? GROUP BY ym");
    $qE->execute([$companyId, $from, $to]);
    foreach ($qE->fetchAll() as $r) {
        if (!isset($months[$r['ym']])) $months[$r['ym']] = ['trips' => 0, 'p' => 0.0, 's' => 0.0, 'e' => 0.0];
        $months[$r['ym']]['e'] = (float)$r['amt'];
    }

    krsort($months);
    foreach ($months as $ym => $m) {
        $prof = $m['s'] - $m['p'] - $m['e'];
        $rows[] = [$ym, $m['trips'], number_format($m['p'], 0), number_format($m['s'], 0), number_format($m['e'], 0), number_format($prof, 0)];
    }
} elseif ($reportType === 'trip_profit') {
    $headers = ['Trip #', 'Date', 'Vehicle', 'Driver', 'Purchase', 'Sale', 'Expenses', 'Net Profit'];
    $stmt = $pdo->prepare("
        SELECT t.id, t.trip_date, t.vehicle_no, t.driver_name,
            COALESCE((SELECT SUM(total_amount) FROM purchases WHERE trip_id = t.id), 0) p_amt,
            COALESCE((SELECT SUM(total_amount) FROM sales WHERE trip_id = t.id), 0) s_amt,
            COALESCE((SELECT SUM(amount) FROM expenses WHERE trip_id = t.id), 0) exp_amt
        FROM trips t WHERE t.company_id = ? AND t.trip_date BETWEEN ? AND ? ORDER BY t.trip_date DESC, t.id DESC
    ");
    $stmt->execute([$companyId, $from, $to]);
    foreach ($stmt->fetchAll() as $r) {
        $prof = (float)$r['s_amt'] - (float)$r['p_amt'] - (float)$r['exp_amt'];
        $rows[] = ['#' . $r['id'], $r['trip_date'], $r['vehicle_no'], $r['driver_name'] ?: '-', number_format((float)$r['p_amt'], 0), number_format((float)$r['s_amt'], 0), number_format((float)$r['exp_amt'], 0), number_format($prof, 0)];
    }
} elseif ($reportType === 'purchase') {
    $headers = ['Date', 'Trip #', 'Supplier', 'Item', 'Weight (kg)', 'Rate', 'Total (Rs)'];
    $stmt = $pdo->prepare("SELECT t.trip_date, p.trip_id, pt.name, p.item_name, p.weight_kg, p.rate_per_kg, p.total_amount FROM purchases p JOIN trips t ON t.id = p.trip_id JOIN parties pt ON pt.id = p.party_id WHERE p.company_id = ? AND t.trip_date BETWEEN ? AND ? ORDER BY t.trip_date DESC, p.id DESC");
    $stmt->execute([$companyId, $from, $to]);
    foreach ($stmt->fetchAll() as $r) {
        $rows[] = [$r['trip_date'], '#' . $r['trip_id'], $r['name'], $r['item_name'], number_format((float)$r['weight_kg'], 1), number_format((float)$r['rate_per_kg'], 0), number_format((float)$r['total_amount'], 0)];
    }
} elseif ($reportType === 'sales') {
    $headers = ['Date', 'Trip #', 'Buyer / Godown', 'Parchi #', 'Item', 'Source (kg)', 'Kanda (kg)', 'Rate', 'Total (Rs)'];
    $stmt = $pdo->prepare("SELECT t.trip_date, s.trip_id, pt.name, s.kanda_parchi_no, s.item_name, s.source_weight_kg, s.kanda_weight_kg, s.rate_per_kg, s.total_amount FROM sales s JOIN trips t ON t.id = s.trip_id JOIN parties pt ON pt.id = s.party_id WHERE s.company_id = ? AND t.trip_date BETWEEN ? AND ? ORDER BY t.trip_date DESC, s.id DESC");
    $stmt->execute([$companyId, $from, $to]);
    foreach ($stmt->fetchAll() as $r) {
        $rows[] = [$r['trip_date'], '#' . $r['trip_id'], $r['name'], $r['kanda_parchi_no'] ?: '-', $r['item_name'], number_format((float)$r['source_weight_kg'], 1), number_format((float)$r['kanda_weight_kg'], 1), number_format((float)$r['rate_per_kg'], 0), number_format((float)$r['total_amount'], 0)];
    }
} elseif ($reportType === 'expense') {
    $headers = ['Date', 'Trip #', 'Category', 'Notes', 'Amount (Rs)'];
    $stmt = $pdo->prepare("SELECT expense_date, trip_id, category, notes, amount FROM expenses WHERE company_id = ? AND expense_date BETWEEN ? AND ? ORDER BY expense_date DESC, id DESC");
    $stmt->execute([$companyId, $from, $to]);
    foreach ($stmt->fetchAll() as $r) {
        $rows[] = [$r['expense_date'], $r['trip_id'] ? '#' . $r['trip_id'] : 'General', $r['category'], $r['notes'] ?: '-', number_format((float)$r['amount'], 0)];
    }
} elseif ($reportType === 'outstanding') {
    $headers = ['Party Name', 'Type', 'Phone', 'Opening', 'Current Balance', 'Status'];
    $stmt = $pdo->prepare("
        SELECT p.*,
            COALESCE((SELECT SUM(total_amount) FROM purchases WHERE party_id = p.id), 0) pur,
            COALESCE((SELECT SUM(total_amount) FROM sales WHERE party_id = p.id), 0) sal,
            COALESCE((SELECT SUM(amount) FROM payments WHERE party_id = p.id AND direction = 'paid'), 0) paid,
            COALESCE((SELECT SUM(amount) FROM payments WHERE party_id = p.id AND direction = 'received'), 0) rec
        FROM parties p WHERE p.company_id = ? ORDER BY p.type, p.name
    ");
    $stmt->execute([$companyId]);
    foreach ($stmt->fetchAll() as $p) {
        $bal = $p['type'] === 'buyer'
            ? (float)$p['opening_balance'] + (float)$p['sal'] - (float)$p['rec']
            : (float)$p['opening_balance'] + (float)$p['pur'] - (float)$p['paid'];
        $status = $p['type'] === 'buyer' ? ($bal > 0.01 ? 'Receivable' : 'Clear') : ($bal > 0.01 ? 'Payable' : 'Clear');
        $rows[] = [$p['name'], ucfirst($p['type']), $p['phone'] ?: '-', number_format((float)$p['opening_balance'], 0), number_format(abs($bal), 0), $status];
    }
} elseif ($reportType === 'weight_diff') {
    $headers = ['Date', 'Trip #', 'Vehicle', 'Buyer', 'Source (kg)', 'Kanda (kg)', 'Diff (kg)', 'Diff %'];
    $stmt = $pdo->prepare("SELECT t.trip_date, s.trip_id, t.vehicle_no, pt.name, s.source_weight_kg, s.kanda_weight_kg FROM sales s JOIN trips t ON t.id = s.trip_id JOIN parties pt ON pt.id = s.party_id WHERE s.company_id = ? AND t.trip_date BETWEEN ? AND ? ORDER BY t.trip_date DESC");
    $stmt->execute([$companyId, $from, $to]);
    foreach ($stmt->fetchAll() as $r) {
        $src = (float)$r['source_weight_kg'];
        $knd = (float)$r['kanda_weight_kg'];
        $diff = $src - $knd;
        $pct = $src > 0 ? ($diff / $src) * 100 : 0;
        $rows[] = [$r['trip_date'], '#' . $r['trip_id'], $r['vehicle_no'], $r['name'], number_format($src, 1), number_format($knd, 1), number_format($diff, 1), number_format($pct, 2) . '%'];
    }
} elseif ($reportType === 'payment') {
    $headers = ['Date', 'Party', 'Direction', 'Method', 'Amount (Rs)', 'Notes'];
    $stmt = $pdo->prepare("SELECT pm.payment_date, pt.name, pm.direction, pm.method, pm.amount, pm.notes FROM payments pm JOIN parties pt ON pt.id = pm.party_id WHERE pm.company_id = ? AND pm.payment_date BETWEEN ? AND ? ORDER BY pm.payment_date DESC, pm.id DESC");
    $stmt->execute([$companyId, $from, $to]);
    foreach ($stmt->fetchAll() as $r) {
        $rows[] = [$r['payment_date'], $r['name'], ucfirst($r['direction']), strtoupper($r['method']), number_format((float)$r['amount'], 0), $r['notes'] ?: '-'];
    }
}

// CSV Export
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="scrapbook_' . $reportType . '_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
    fputcsv($out, $headers);
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

$reportTabs = [
    'daily' => '1. Daily Business',
    'monthly' => '2. Monthly Business',
    'trip_profit' => '3. Trip Profit',
    'purchase' => '4. Purchases',
    'sales' => '5. Sales / Kanda',
    'expense' => '6. Expenses',
    'outstanding' => '7. Party Outstanding',
    'weight_diff' => '8. Weight Diff',
    'payment' => '9. Payments',
];

$pageTitle = t('reports');
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
    <div>
        <h4 class="fw-bold text-navy mb-0"><?= e(t('reports_title')) ?></h4>
        <small class="text-muted"><?= e(t('reports_sub')) ?></small>
    </div>
    <div class="d-flex gap-2">
        <a href="?type=<?= e($reportType) ?>&from=<?= e($from) ?>&to=<?= e($to) ?>&export=csv" class="btn btn-outline-success btn-sm">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i> <?= e(t('export_csv')) ?>
        </a>
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-printer me-1"></i> <?= e(t('print')) ?>
        </button>
    </div>
</div>

<!-- Report Selector Tabs -->
<div class="d-flex flex-wrap gap-1 mb-3 no-print">
    <?php foreach ($reportTabs as $key => $label): ?>
        <a href="reports.php?type=<?= $key ?>&from=<?= e($from) ?>&to=<?= e($to) ?>"
           class="btn btn-sm <?= $reportType === $key ? 'btn-primary fw-semibold' : 'btn-light border' ?>">
            <?= e($label) ?>
        </a>
    <?php endforeach; ?>
</div>

<?php if ($reportType !== 'outstanding'): ?>
<div class="card p-3 mb-3 no-print">
    <form method="GET" class="row g-2 align-items-end">
        <input type="hidden" name="type" value="<?= e($reportType) ?>">
        <div class="col-5 col-md-3">
            <label class="form-label small text-muted mb-1">From</label>
            <input type="date" name="from" value="<?= e($from) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-5 col-md-3">
            <label class="form-label small text-muted mb-1">To</label>
            <input type="date" name="to" value="<?= e($to) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-12 col-md-3">
            <button class="btn btn-primary btn-sm"><?= e(t('show')) ?></button>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0"><?= e($reportTabs[$reportType]) ?></h6>
        <small class="text-muted"><?= count($rows) ?> records</small>
    </div>
    <div class="card-body p-0">
        <?php if (empty($rows)): ?>
            <div class="p-4 text-center text-muted">Is report ke liye koi data nahi mila.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <?php foreach ($headers as $h): ?>
                                <th><?= e($h) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <?php foreach ($row as $cell): ?>
                                    <td><?= e((string) $cell) ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
