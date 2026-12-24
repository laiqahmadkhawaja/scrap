<?php
require_once __DIR__ . '/includes/auth.php';
$companyId = require_tenant();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_party') {
    $name = trim($_POST['name'] ?? '');
    $phone = normalize_phone($_POST['phone'] ?? '');
    $type = $_POST['type'] === 'buyer' ? 'buyer' : 'supplier';
    $address = trim($_POST['address'] ?? '');
    $opening = (float) ($_POST['opening_balance'] ?? 0);

    if ($name !== '') {
        $pdo->prepare("INSERT INTO parties (company_id, name, phone, type, address, opening_balance) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$companyId, $name, $phone, $type, $address, $opening]);
        set_flash('success', ($type === 'supplier' ? 'Dukaan' : 'Godown') . ' add ho gayi.');
    }
    header('Location: parties.php');
    exit;
}

$filterType = $_GET['type'] ?? 'all';
$sql = "
    SELECT p.*,
        (SELECT COALESCE(SUM(total_amount),0) FROM purchases WHERE party_id = p.id) AS total_purchased,
        (SELECT COALESCE(SUM(total_amount),0) FROM sales WHERE party_id = p.id) AS total_sold,
        (SELECT COALESCE(SUM(amount),0) FROM payments WHERE party_id = p.id AND direction = 'paid') AS total_paid,
        (SELECT COALESCE(SUM(amount),0) FROM payments WHERE party_id = p.id AND direction = 'received') AS total_received
    FROM parties p
    WHERE p.company_id = ?
";
$params = [$companyId];
if (in_array($filterType, ['supplier', 'buyer'], true)) {
    $sql .= " AND p.type = ?";
    $params[] = $filterType;
}
$sql .= " ORDER BY p.type, p.name";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$parties = $stmt->fetchAll();

$pageTitle = 'Dukanein & Godam';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h5 class="fw-bold mb-0"><?= e(t('parties_title')) ?></h5>
        <small class="text-muted"><?= e(t('parties_sub')) ?></small>
    </div>
    <div class="d-flex gap-2">
        <div class="btn-group btn-group-sm">
            <a href="parties.php" class="btn btn-outline-secondary <?= $filterType === 'all' ? 'active' : '' ?>"><?= e(t('all')) ?></a>
            <a href="parties.php?type=supplier" class="btn btn-outline-primary <?= $filterType === 'supplier' ? 'active' : '' ?>"><?= e(t('shops')) ?></a>
            <a href="parties.php?type=buyer" class="btn btn-outline-success <?= $filterType === 'buyer' ? 'active' : '' ?>"><?= e(t('godowns')) ?></a>
        </div>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addPartyModal"><?= e(t('add_party')) ?></button>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Name / Area</th>
                        <th>Type</th>
                        <th><?= e(t('total_work')) ?></th>
                        <th><?= e(t('balance')) ?></th>
                        <th class="text-end"><?= e(t('ledger')) ?></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($parties as $p):
                    if ($p['type'] === 'supplier') {
                        // Payable = opening + purchased - paid
                        $bal = (float)$p['opening_balance'] + (float)$p['total_purchased'] - (float)$p['total_paid'];
                        $totalWork = (float)$p['total_purchased'];
                        $balLabel = $bal >= 0 ? 'Dena hai' : 'Advance';
                    } else {
                        // Receivable = opening + sold - received
                        $bal = (float)$p['opening_balance'] + (float)$p['total_sold'] - (float)$p['total_received'];
                        $totalWork = (float)$p['total_sold'];
                        $balLabel = $bal >= 0 ? 'Lena hai' : 'Advance';
                    }
                ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= e($p['name']) ?></div>
                            <div class="text-muted" style="font-size:11px;"><?= e($p['phone']) ?> <?= $p['address'] ? '• ' . e($p['address']) : '' ?></div>
                        </td>
                        <td>
                            <span class="badge bg-<?= $p['type'] === 'supplier' ? 'primary' : 'success' ?>">
                                <?= $p['type'] === 'supplier' ? 'Dukaan' : 'Godown' ?>
                            </span>
                        </td>
                        <td><?= format_rs($totalWork) ?></td>
                        <td>
                            <span class="fw-bold <?= $bal > 0 ? ($p['type'] === 'buyer' ? 'text-success' : 'text-danger') : 'text-muted' ?>">
                                <?= format_rs(abs($bal)) ?>
                            </span>
                            <div class="text-muted" style="font-size:11px;"><?= $balLabel ?></div>
                        </td>
                        <td class="text-end">
                            <a href="party_ledger.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-dark"><?= e(t('ledger')) ?></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Party Modal -->
<div class="modal fade" id="addPartyModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <input type="hidden" name="action" value="add_party">
            <div class="modal-header"><h5 class="modal-title">Nayi Dukaan ya Godown Add Karein</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Type</label>
                    <select name="type" class="form-select" required>
                        <option value="supplier">Dukaan (Jahan se maal khareedte hain)</option>
                        <option value="buyer">Godown / Market (Jahan maal bechte hain)</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Name</label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Babar Kabaad Dukaan" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Phone</label>
                    <input type="tel" name="phone" class="form-control" placeholder="03001234567">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Address / Area</label>
                    <input type="text" name="address" class="form-control" placeholder="e.g. Misri Shah / Shadbagh">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Opening Balance (Purana Khata Rs)</label>
                    <input type="number" step="0.01" name="opening_balance" class="form-control" value="0">
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary w-100">Save Party</button></div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
