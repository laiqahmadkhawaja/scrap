<?php
require_once __DIR__ . '/includes/auth.php';
$companyId = require_tenant();

$tripId = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM trips WHERE id = ? AND company_id = ?");
$stmt->execute([$tripId, $companyId]);
$trip = $stmt->fetch();

if (!$trip) {
    set_flash('danger', 'Trip nahi mili.');
    header('Location: trips.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = $_POST['action'] ?? '';
    $txId = $_POST['client_tx_id'] ?? null;

    if ($action === 'toggle_trip_status') {
        $newStatus = $trip['status'] === 'completed' ? 'open' : 'completed';
        $pdo->prepare("UPDATE trips SET status = ? WHERE id = ? AND company_id = ?")->execute([$newStatus, $tripId, $companyId]);
        set_flash('success', 'Trip status updated to ' . ucfirst($newStatus) . '.');
    } elseif ($action === 'add_purchase') {
        if (is_duplicate_tx($pdo, 'purchases', $companyId, $txId)) {
            set_flash('info', 'Duplicate purchase ignored.');
        } else {
            $partyId = (int) $_POST['party_id'];
            $item = trim($_POST['item_name'] ?? '');
            $weight = (float) ($_POST['weight_kg'] ?? 0);
            $rate = (float) ($_POST['rate_per_kg'] ?? 0);
            $total = $weight * $rate;
            $notes = trim($_POST['notes'] ?? '');

            $chkP = $pdo->prepare("SELECT id FROM parties WHERE id = ? AND company_id = ?");
            $chkP->execute([$partyId, $companyId]);
            if ($chkP->fetch() && $item !== '' && $weight > 0 && $rate >= 0) {
                $pdo->prepare("INSERT INTO purchases (company_id, trip_id, party_id, item_name, weight_kg, rate_per_kg, total_amount, notes, client_tx_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$companyId, $tripId, $partyId, $item, $weight, $rate, $total, $notes, $txId]);
                set_flash('success', 'Dukaan se maal add ho gaya.');
            } else {
                set_flash('danger', 'Valid supplier, item aur wazan darj karein.');
            }
        }
    } elseif ($action === 'add_sale') {
        if (is_duplicate_tx($pdo, 'sales', $companyId, $txId)) {
            set_flash('info', 'Duplicate sale ignored.');
        } else {
            $partyId = (int) $_POST['party_id'];
            $parchi = trim($_POST['kanda_parchi_no'] ?? '');
            $item = trim($_POST['item_name'] ?? '');
            $sourceW = max(0, (float) ($_POST['source_weight_kg'] ?? 0));
            $kandaW = (float) ($_POST['kanda_weight_kg'] ?? 0);
            $rate = (float) ($_POST['rate_per_kg'] ?? 0);
            $total = $kandaW * $rate;
            $notes = trim($_POST['notes'] ?? '');

            $chkP = $pdo->prepare("SELECT id FROM parties WHERE id = ? AND company_id = ?");
            $chkP->execute([$partyId, $companyId]);
            if ($chkP->fetch() && $item !== '' && $kandaW > 0 && $rate >= 0) {
                $pdo->prepare("INSERT INTO sales (company_id, trip_id, party_id, kanda_parchi_no, item_name, source_weight_kg, kanda_weight_kg, rate_per_kg, total_amount, notes, client_tx_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$companyId, $tripId, $partyId, $parchi, $item, $sourceW, $kandaW, $rate, $total, $notes, $txId]);
                set_flash('success', 'Godown sale / Kanda parchi add ho gayi.');
            } else {
                set_flash('danger', 'Valid godown, item aur kanda wazan darj karein.');
            }
        }
    } elseif ($action === 'add_expense') {
        if (is_duplicate_tx($pdo, 'expenses', $companyId, $txId)) {
            set_flash('info', 'Duplicate expense ignored.');
        } else {
            $category = trim($_POST['category'] ?? 'Other');
            $amount = (float) ($_POST['amount'] ?? 0);
            $notes = trim($_POST['notes'] ?? '');

            if ($amount > 0) {
                $pdo->prepare("INSERT INTO expenses (company_id, trip_id, expense_date, category, amount, notes, client_tx_id) VALUES (?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$companyId, $tripId, $trip['trip_date'], $category, $amount, $notes, $txId]);
                set_flash('success', 'Kharcha add ho gaya.');
            }
        }
    } elseif ($action === 'delete_item') {
        $table = $_POST['table'] ?? '';
        $rowId = (int) ($_POST['row_id'] ?? 0);
        if (in_array($table, ['purchases', 'sales', 'expenses'], true) && $rowId > 0) {
            $pdo->prepare("DELETE FROM {$table} WHERE id = ? AND company_id = ? AND trip_id = ?")->execute([$rowId, $companyId, $tripId]);
            set_flash('info', 'Entry delete kar di gayi.');
        }
    }
    header('Location: trip_detail.php?id=' . $tripId);
    exit;
}

$suppliers = $pdo->prepare("SELECT id, name FROM parties WHERE company_id = ? AND type = 'supplier' ORDER BY name");
$suppliers->execute([$companyId]);
$suppliers = $suppliers->fetchAll();

$buyers = $pdo->prepare("SELECT id, name FROM parties WHERE company_id = ? AND type = 'buyer' ORDER BY name");
$buyers->execute([$companyId]);
$buyers = $buyers->fetchAll();

$pRows = $pdo->prepare("SELECT p.*, pt.name AS party_name FROM purchases p JOIN parties pt ON pt.id = p.party_id WHERE p.trip_id = ? AND p.company_id = ? ORDER BY p.id DESC");
$pRows->execute([$tripId, $companyId]);
$purchases = $pRows->fetchAll();

$sRows = $pdo->prepare("SELECT s.*, pt.name AS party_name FROM sales s JOIN parties pt ON pt.id = s.party_id WHERE s.trip_id = ? AND s.company_id = ? ORDER BY s.id DESC");
$sRows->execute([$tripId, $companyId]);
$sales = $sRows->fetchAll();

$eRows = $pdo->prepare("SELECT * FROM expenses WHERE trip_id = ? AND company_id = ? ORDER BY id DESC");
$eRows->execute([$tripId, $companyId]);
$expenses = $eRows->fetchAll();

$totalPKg = (float) array_sum(array_column($purchases, 'weight_kg'));
$totalPAmt = (float) array_sum(array_column($purchases, 'total_amount'));
$totalSourceKg = (float) array_sum(array_column($sales, 'source_weight_kg'));
$effectiveSourceKg = $totalSourceKg > 0 ? $totalSourceKg : $totalPKg;
$totalSKg = (float) array_sum(array_column($sales, 'kanda_weight_kg'));
$totalSAmt = (float) array_sum(array_column($sales, 'total_amount'));
$totalExp = (float) array_sum(array_column($expenses, 'amount'));

// Formula: Weight Difference = Source Weight - Kanda Weight
$wDiff = $effectiveSourceKg - $totalSKg;
$wDiffPct = $effectiveSourceKg > 0 ? ($wDiff / $effectiveSourceKg) * 100 : 0.0;
$profit = $totalSAmt - $totalPAmt - $totalExp;

$pageTitle = 'Trip #' . $trip['id'] . ': ' . $trip['vehicle_no'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <a href="trips.php" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> <?= e(t('back_trips')) ?></a>
        <div class="d-flex align-items-center gap-2 mt-1">
            <h4 class="fw-bold text-navy mb-0"><?= e($trip['vehicle_no']) ?></h4>
            <span class="badge bg-<?= $trip['status'] === 'completed' ? 'soft-green' : 'soft-amber' ?>"><?= ucfirst(e($trip['status'])) ?></span>
        </div>
        <small class="text-muted">Trip #<?= (int) $trip['id'] ?> • <?= date('d M Y', strtotime($trip['trip_date'])) ?> • <?= e($trip['driver_name'] ?: 'No Driver') ?> • <?= e($trip['route_note'] ?: 'Scrap Load') ?></small>
    </div>
    <form method="POST" class="d-inline">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="toggle_trip_status">
        <button class="btn btn-sm btn-outline-<?= $trip['status'] === 'completed' ? 'warning' : 'success' ?> fw-semibold">
            <i class="bi bi-check2-circle me-1"></i>
            <?= $trip['status'] === 'completed' ? 'Re-open Trip' : 'Mark Completed' ?>
        </button>
    </form>
</div>

<!-- 5 Top Summary Cards -->
<div class="row g-2 g-md-3 mb-4">
    <div class="col-6 col-md">
        <div class="kpi-card">
            <small class="text-muted"><?= e(t('total_purchase')) ?></small>
            <div class="fs-5 fw-bold text-navy mt-1"><?= format_rs($totalPAmt) ?></div>
            <small class="text-muted"><?= format_kg($totalPKg) ?></small>
        </div>
    </div>
    <div class="col-6 col-md">
        <div class="kpi-card">
            <small class="text-muted"><?= e(t('total_sale')) ?></small>
            <div class="fs-5 fw-bold text-success mt-1"><?= format_rs($totalSAmt) ?></div>
            <small class="text-muted">Kanda: <?= format_kg($totalSKg) ?></small>
        </div>
    </div>
    <div class="col-6 col-md">
        <div class="kpi-card">
            <small class="text-muted"><?= e(t('weight_diff')) ?></small>
            <div class="fs-5 fw-bold <?= $wDiff > 0.1 ? 'text-danger' : ($wDiff < -0.1 ? 'text-success' : 'text-muted') ?> mt-1">
                <?= ($wDiff > 0 ? '+' : '') . number_format($wDiff, 1) ?> kg
            </div>
            <small class="text-muted"><?= number_format($wDiffPct, 2) ?>% (Src - Kanda)</small>
        </div>
    </div>
    <div class="col-6 col-md">
        <div class="kpi-card">
            <small class="text-muted"><?= e(t('expense')) ?></small>
            <div class="fs-5 fw-bold text-danger mt-1"><?= format_rs($totalExp) ?></div>
            <small class="text-muted"><?= count($expenses) ?> entries</small>
        </div>
    </div>
    <div class="col-12 col-md">
        <div class="kpi-card">
            <small class="text-muted"><?= e(t('net_profit')) ?></small>
            <div class="fs-4 fw-bold <?= $profit >= 0 ? 'text-success' : 'text-danger' ?> mt-1"><?= format_rs($profit) ?></div>
            <small class="text-muted">Sale - Pur - Exp</small>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Section A: Purchases -->
    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h6 class="fw-bold mb-0 text-navy"><i class="bi bi-box-arrow-in-down text-primary me-1"></i> <?= e(t('purchases_title')) ?></h6>
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addPurchaseModal"><?= e(t('add_btn')) ?></button>
            </div>
            <div class="card-body p-0">
                <?php if (empty($purchases)): ?>
                    <p class="text-muted small p-3 mb-0">Abhi kisi dukaan se maal add nahi hua.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead>
                                <tr><th>Dukaan</th><th>Item</th><th>Wazan x Rate</th><th>Total</th><th></th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($purchases as $p): ?>
                                <tr>
                                    <td class="fw-semibold"><?= e($p['party_name']) ?></td>
                                    <td><?= e($p['item_name']) ?></td>
                                    <td><?= number_format((float)$p['weight_kg'], 1) ?> x <?= number_format((float)$p['rate_per_kg'], 0) ?></td>
                                    <td class="fw-bold"><?= format_rs((float)$p['total_amount']) ?></td>
                                    <td class="text-end">
                                        <form method="POST" onsubmit="return confirm('Delete this purchase?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete_item">
                                            <input type="hidden" name="table" value="purchases">
                                            <input type="hidden" name="row_id" value="<?= $p['id'] ?>">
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
    </div>

    <!-- Section B: Kanda / Sales -->
    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h6 class="fw-bold mb-0 text-success"><i class="bi bi-receipt me-1"></i> <?= e(t('sales_title')) ?></h6>
                <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addSaleModal"><?= e(t('add_parchi')) ?></button>
            </div>
            <div class="card-body p-0">
                <?php if (empty($sales)): ?>
                    <p class="text-muted small p-3 mb-0">Abhi godown ki koi kanda parchi add nahi hui.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead>
                                <tr><th>Godown / Parchi</th><th>Item</th><th>Weights (Src / Kanda)</th><th>Total</th><th></th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($sales as $s):
                                $rowDiff = (float)$s['source_weight_kg'] - (float)$s['kanda_weight_kg'];
                                $rowPct = $s['source_weight_kg'] > 0 ? ($rowDiff / (float)$s['source_weight_kg']) * 100 : 0;
                            ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= e($s['party_name']) ?></div>
                                        <small class="text-muted">Parchi: <?= e($s['kanda_parchi_no'] ?: '-') ?></small>
                                    </td>
                                    <td><?= e($s['item_name']) ?></td>
                                    <td>
                                        <div>Kanda: <strong><?= format_kg((float)$s['kanda_weight_kg']) ?></strong> @ <?= number_format((float)$s['rate_per_kg'], 0) ?></div>
                                        <?php if ($s['source_weight_kg'] > 0): ?>
                                            <small class="text-muted">Src: <?= format_kg((float)$s['source_weight_kg']) ?> | Diff: <?= number_format($rowDiff, 1) ?> kg (<?= number_format($rowPct, 1) ?>%)</small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fw-bold text-success"><?= format_rs((float)$s['total_amount']) ?></td>
                                    <td class="text-end text-nowrap">
                                        <a href="kanda_parchi.php?id=<?= $s['id'] ?>" class="btn btn-outline-secondary btn-sm py-0 px-2" title="Print Kanda Parchi">
                                            <i class="bi bi-printer"></i>
                                        </a>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Delete this sale?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete_item">
                                            <input type="hidden" name="table" value="sales">
                                            <input type="hidden" name="row_id" value="<?= $s['id'] ?>">
                                            <button class="btn btn-link text-danger p-0 btn-sm ms-1"><i class="bi bi-trash"></i></button>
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
    </div>

    <!-- Section C: Trip Expenses -->
    <div class="col-12 col-lg-7">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                <h6 class="fw-bold mb-0 text-danger"><i class="bi bi-fuel-pump me-1"></i> <?= e(t('expenses_title')) ?></h6>
                <button class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#addExpenseModal"><?= e(t('add_expense')) ?></button>
            </div>
            <div class="card-body p-0">
                <?php if (empty($expenses)): ?>
                    <p class="text-muted small p-3 mb-0">Is trip ka koi kharcha add nahi hua.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead>
                                <tr><th>Category</th><th>Date</th><th>Notes</th><th>Amount</th><th></th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($expenses as $ex): ?>
                                <tr>
                                    <td class="fw-semibold"><?= e($ex['category']) ?></td>
                                    <td><?= date('d M', strtotime($ex['expense_date'])) ?></td>
                                    <td class="text-muted"><?= e($ex['notes']) ?></td>
                                    <td class="fw-bold text-danger"><?= format_rs((float)$ex['amount']) ?></td>
                                    <td class="text-end">
                                        <form method="POST" onsubmit="return confirm('Delete this expense?')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete_item">
                                            <input type="hidden" name="table" value="expenses">
                                            <input type="hidden" name="row_id" value="<?= $ex['id'] ?>">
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
    </div>

    <!-- Section D: Transparent Profit Summary -->
    <div class="col-12 col-lg-5">
        <div class="card h-100">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0 text-navy"><i class="bi bi-calculator me-1"></i> <?= e(t('profit_summary')) ?></h6>
            </div>
            <div class="card-body">
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Total Sale (Godown Kanda)</span>
                    <span class="fw-bold text-success">+ <?= format_rs($totalSAmt) ?></span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Total Purchase (Dukans)</span>
                    <span class="fw-bold text-navy">- <?= format_rs($totalPAmt) ?></span>
                </div>
                <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="text-muted">Total Trip Expenses</span>
                    <span class="fw-bold text-danger">- <?= format_rs($totalExp) ?></span>
                </div>
                <div class="d-flex justify-content-between pt-3">
                    <span class="fw-bold fs-6 text-navy">= <?= e(t('net_profit')) ?></span>
                    <span class="fw-bold fs-5 <?= $profit >= 0 ? 'text-success' : 'text-danger' ?>"><?= format_rs($profit) ?></span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Purchase Modal -->
<div class="modal fade" id="addPurchaseModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <?= csrf_field() ?>
            <?= tx_field() ?>
            <input type="hidden" name="action" value="add_purchase">
            <div class="modal-header"><h5 class="modal-title fw-bold">Dukaan se Maal Add Karein</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Dukaan (Supplier)</label>
                    <select name="party_id" class="form-select" required>
                        <option value="">-- Select Dukaan --</option>
                        <?php foreach ($suppliers as $sp): ?>
                            <option value="<?= $sp['id'] ?>"><?= e($sp['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Maal (Item)</label>
                    <input type="text" name="item_name" class="form-control" placeholder="e.g. Loha, Plastic, Gatta, Tamba" required>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Wazan (KG)</label>
                        <input type="number" step="0.01" min="0.01" name="weight_kg" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Rate / KG</label>
                        <input type="number" step="0.01" min="0" name="rate_per_kg" class="form-control" required>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Note (Optional)</label>
                    <input type="text" name="notes" class="form-control">
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary w-100">Save Purchase</button></div>
        </form>
    </div>
</div>

<!-- Add Sale Modal -->
<div class="modal fade" id="addSaleModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <?= csrf_field() ?>
            <?= tx_field() ?>
            <input type="hidden" name="action" value="add_sale">
            <div class="modal-header"><h5 class="modal-title fw-bold">Godown Kanda Parchi Add Karein</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Godown / Buyer</label>
                    <select name="party_id" class="form-select" required>
                        <option value="">-- Select Godown --</option>
                        <?php foreach ($buyers as $by): ?>
                            <option value="<?= $by['id'] ?>"><?= e($by['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Kanda Parchi #</label>
                        <input type="text" name="kanda_parchi_no" class="form-control" placeholder="e.g. KP-102">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Maal (Item)</label>
                        <input type="text" name="item_name" class="form-control" placeholder="e.g. Loha" required>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Source (KG)</label>
                        <input type="number" step="0.01" min="0" name="source_weight_kg" class="form-control" value="<?= $totalPKg ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Kanda Wazan</label>
                        <input type="number" step="0.01" min="0.01" name="kanda_weight_kg" class="form-control" required>
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Rate / KG</label>
                        <input type="number" step="0.01" min="0" name="rate_per_kg" class="form-control" required>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Note</label>
                    <input type="text" name="notes" class="form-control">
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-success w-100">Save Kanda Parchi</button></div>
        </form>
    </div>
</div>

<!-- Add Expense Modal -->
<div class="modal fade" id="addExpenseModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <?= csrf_field() ?>
            <?= tx_field() ?>
            <input type="hidden" name="action" value="add_expense">
            <div class="modal-header"><h5 class="modal-title fw-bold">Trip Kharcha Add Karein</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Category</label>
                    <select name="category" class="form-select">
                        <option value="Gaadi Kiraya">Gaadi Kiraya</option>
                        <option value="Labour / Mazdoori">Labour / Mazdoori</option>
                        <option value="Fuel / Diesel">Fuel / Diesel</option>
                        <option value="Kanda Fee">Kanda Fee</option>
                        <option value="Chai / Khana">Chai / Khana</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Amount</label>
                    <input type="number" step="0.01" min="1" name="amount" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Notes</label>
                    <input type="text" name="notes" class="form-control" placeholder="e.g. 2 mazdooron ki dihadi">
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-danger w-100">Save Kharcha</button></div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
