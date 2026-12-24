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
    $action = $_POST['action'] ?? '';

    if ($action === 'add_purchase') {
        $partyId = (int) $_POST['party_id'];
        $item = trim($_POST['item_name'] ?? '');
        $weight = (float) ($_POST['weight_kg'] ?? 0);
        $rate = (float) ($_POST['rate_per_kg'] ?? 0);
        $total = $weight * $rate;
        $notes = trim($_POST['notes'] ?? '');

        if ($partyId && $item !== '' && $weight > 0) {
            $pdo->prepare("INSERT INTO purchases (company_id, trip_id, party_id, item_name, weight_kg, rate_per_kg, total_amount, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute([$companyId, $tripId, $partyId, $item, $weight, $rate, $total, $notes]);
            set_flash('success', 'Dukaan se maal add ho gaya.');
        }
    } elseif ($action === 'add_sale') {
        $partyId = (int) $_POST['party_id'];
        $parchi = trim($_POST['kanda_parchi_no'] ?? '');
        $item = trim($_POST['item_name'] ?? '');
        $sourceW = (float) ($_POST['source_weight_kg'] ?? 0);
        $kandaW = (float) ($_POST['kanda_weight_kg'] ?? 0);
        $rate = (float) ($_POST['rate_per_kg'] ?? 0);
        $total = $kandaW * $rate;
        $notes = trim($_POST['notes'] ?? '');

        if ($partyId && $item !== '' && $kandaW > 0) {
            $pdo->prepare("INSERT INTO sales (company_id, trip_id, party_id, kanda_parchi_no, item_name, source_weight_kg, kanda_weight_kg, rate_per_kg, total_amount, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute([$companyId, $tripId, $partyId, $parchi, $item, $sourceW, $kandaW, $rate, $total, $notes]);
            set_flash('success', 'Godown sale / Kanda parchi add ho gayi.');
        }
    } elseif ($action === 'add_expense') {
        $category = trim($_POST['category'] ?? 'Other');
        $amount = (float) ($_POST['amount'] ?? 0);
        $notes = trim($_POST['notes'] ?? '');

        if ($amount > 0) {
            $pdo->prepare("INSERT INTO expenses (company_id, trip_id, expense_date, category, amount, notes) VALUES (?, ?, ?, ?, ?, ?)")
                ->execute([$companyId, $tripId, $trip['trip_date'], $category, $amount, $notes]);
            set_flash('success', 'Kharcha add ho gaya.');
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

// Fetch parties
$suppliers = $pdo->prepare("SELECT id, name FROM parties WHERE company_id = ? AND type = 'supplier' ORDER BY name");
$suppliers->execute([$companyId]);
$suppliers = $suppliers->fetchAll();

$buyers = $pdo->prepare("SELECT id, name FROM parties WHERE company_id = ? AND type = 'buyer' ORDER BY name");
$buyers->execute([$companyId]);
$buyers = $buyers->fetchAll();

// Fetch rows
$pRows = $pdo->prepare("SELECT p.*, pt.name AS party_name FROM purchases p JOIN parties pt ON pt.id = p.party_id WHERE p.trip_id = ? AND p.company_id = ? ORDER BY p.id DESC");
$pRows->execute([$tripId, $companyId]);
$purchases = $pRows->fetchAll();

$sRows = $pdo->prepare("SELECT s.*, pt.name AS party_name FROM sales s JOIN parties pt ON pt.id = s.party_id WHERE s.trip_id = ? AND s.company_id = ? ORDER BY s.id DESC");
$sRows->execute([$tripId, $companyId]);
$sales = $sRows->fetchAll();

$eRows = $pdo->prepare("SELECT * FROM expenses WHERE trip_id = ? AND company_id = ? ORDER BY id DESC");
$eRows->execute([$tripId, $companyId]);
$expenses = $eRows->fetchAll();

$totalPKg = array_sum(array_column($purchases, 'weight_kg'));
$totalPAmt = array_sum(array_column($purchases, 'total_amount'));
$totalSKg = array_sum(array_column($sales, 'kanda_weight_kg'));
$totalSAmt = array_sum(array_column($sales, 'total_amount'));
$totalExp = array_sum(array_column($expenses, 'amount'));
$wDiff = $totalSKg - $totalPKg;
$profit = $totalSAmt - $totalPAmt - $totalExp;

$pageTitle = 'Trip: ' . $trip['vehicle_no'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <a href="trips.php" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> <?= e(t('back_trips')) ?></a>
        <h5 class="fw-bold mb-0 mt-1"><?= e($trip['vehicle_no']) ?> <span class="text-muted fw-normal fs-6">(<?= date('d M Y', strtotime($trip['trip_date'])) ?>)</span></h5>
        <small class="text-muted"><?= e($trip['driver_name'] ?: 'No Driver') ?> • <?= e($trip['route_note'] ?: 'Scrap Load') ?></small>
    </div>
</div>

<!-- Trip Summary Cards -->
<div class="row g-2 mb-3">
    <div class="col-6 col-md-3">
        <div class="card p-2 p-md-3">
            <small class="text-muted"><?= e(t('picked_kg')) ?></small>
            <div class="fw-bold text-primary"><?= format_kg($totalPKg) ?></div>
            <small><?= format_rs($totalPAmt) ?></small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card p-2 p-md-3">
            <small class="text-muted"><?= e(t('kanda_kg')) ?></small>
            <div class="fw-bold text-success"><?= format_kg($totalSKg) ?></div>
            <small><?= format_rs($totalSAmt) ?></small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card p-2 p-md-3">
            <small class="text-muted"><?= e(t('weight_diff')) ?> / <?= e(t('expense')) ?></small>
            <div class="fw-bold <?= $wDiff < 0 ? 'text-danger' : 'text-success' ?>"><?= ($wDiff >= 0 ? '+' : '') . number_format($wDiff, 1) ?> kg</div>
            <small class="text-danger">Exp: <?= format_rs($totalExp) ?></small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card p-2 p-md-3">
            <small class="text-muted"><?= e(t('net_profit')) ?></small>
            <div class="fw-bold fs-5 <?= $profit >= 0 ? 'text-success' : 'text-danger' ?>"><?= format_rs($profit) ?></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- 1. Purchases from Dukans -->
    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-primary"><i class="bi bi-box-arrow-in-down"></i> <?= e(t('purchases_title')) ?></h6>
                <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addPurchaseModal"><?= e(t('add_btn')) ?></button>
            </div>
            <div class="card-body p-0">
                <?php if (empty($purchases)): ?>
                    <p class="text-muted small p-3 mb-0">Abhi kisi dukaan se maal add nahi hua.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 small">
                            <thead class="table-light">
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
                                        <form method="POST" onsubmit="return confirm('Delete?')">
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

    <!-- 2. Sales / Kanda Parchi at Godowns -->
    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-success"><i class="bi bi-receipt"></i> <?= e(t('sales_title')) ?></h6>
                <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addSaleModal"><?= e(t('add_parchi')) ?></button>
            </div>
            <div class="card-body p-0">
                <?php if (empty($sales)): ?>
                    <p class="text-muted small p-3 mb-0">Abhi godown ki koi kanda parchi add nahi hui.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 small">
                            <thead class="table-light">
                                <tr><th>Godown / Parchi#</th><th>Item</th><th>Kanda Wazan</th><th>Total</th><th></th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($sales as $s): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?= e($s['party_name']) ?></div>
                                        <small class="text-muted">Parchi: <?= e($s['kanda_parchi_no'] ?: '-') ?></small>
                                    </td>
                                    <td><?= e($s['item_name']) ?></td>
                                    <td>
                                        <div><?= format_kg((float)$s['kanda_weight_kg']) ?> @ <?= number_format((float)$s['rate_per_kg'], 0) ?></div>
                                        <?php if ($s['source_weight_kg'] > 0): ?>
                                            <small class="text-muted">Piche se: <?= format_kg((float)$s['source_weight_kg']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fw-bold text-success"><?= format_rs((float)$s['total_amount']) ?></td>
                                    <td class="text-end">
                                        <form method="POST" onsubmit="return confirm('Delete?')">
                                            <input type="hidden" name="action" value="delete_item">
                                            <input type="hidden" name="table" value="sales">
                                            <input type="hidden" name="row_id" value="<?= $s['id'] ?>">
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

    <!-- 3. Trip Expenses -->
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0 text-danger"><i class="bi bi-fuel-pump"></i> <?= e(t('expenses_title')) ?></h6>
                <button class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#addExpenseModal"><?= e(t('add_expense')) ?></button>
            </div>
            <div class="card-body p-0">
                <?php if (empty($expenses)): ?>
                    <p class="text-muted small p-3 mb-0">Is trip ka koi kharcha add nahi hua.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 small">
                            <thead class="table-light">
                                <tr><th>Category</th><th>Notes</th><th>Amount</th><th></th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($expenses as $ex): ?>
                                <tr>
                                    <td class="fw-semibold"><?= e($ex['category']) ?></td>
                                    <td class="text-muted"><?= e($ex['notes']) ?></td>
                                    <td class="fw-bold text-danger"><?= format_rs((float)$ex['amount']) ?></td>
                                    <td class="text-end">
                                        <form method="POST" onsubmit="return confirm('Delete?')">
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
</div>

<!-- Add Purchase Modal -->
<div class="modal fade" id="addPurchaseModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <input type="hidden" name="action" value="add_purchase">
            <div class="modal-header"><h5 class="modal-title">Dukaan se Maal Add Karein</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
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
                        <input type="number" step="0.01" name="weight_kg" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Rate / KG (Rs)</label>
                        <input type="number" step="0.01" name="rate_per_kg" class="form-control" required>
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
            <input type="hidden" name="action" value="add_sale">
            <div class="modal-header"><h5 class="modal-title">Godown Kanda Parchi Add Karein</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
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
                        <label class="form-label small fw-semibold">Piche se (KG)</label>
                        <input type="number" step="0.01" name="source_weight_kg" class="form-control" value="<?= $totalPKg ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Kanda Wazan</label>
                        <input type="number" step="0.01" name="kanda_weight_kg" class="form-control" required>
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold">Rate / KG</label>
                        <input type="number" step="0.01" name="rate_per_kg" class="form-control" required>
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
            <input type="hidden" name="action" value="add_expense">
            <div class="modal-header"><h5 class="modal-title">Trip Kharcha Add Karein</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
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
                    <label class="form-label small fw-semibold">Amount (Rs)</label>
                    <input type="number" step="0.01" name="amount" class="form-control" required>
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
