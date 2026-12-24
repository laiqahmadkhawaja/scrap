<?php
require_once __DIR__ . '/includes/auth.php';
$companyId = require_tenant();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_party') {
    require_valid_csrf();
    $name = trim($_POST['name'] ?? '');
    $phone = normalize_phone($_POST['phone'] ?? '');
    $type = ($_POST['type'] ?? '') === 'buyer' ? 'buyer' : 'supplier';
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
$search = trim($_GET['q'] ?? '');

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
if ($search !== '') {
    $sql .= " AND (p.name LIKE ? OR p.phone LIKE ? OR p.address LIKE ?)";
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
$sql .= " ORDER BY p.type, p.name";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$parties = $stmt->fetchAll();

$pageTitle = t('parties');
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold text-navy mb-0"><?= e(t('parties_title')) ?></h4>
        <small class="text-muted"><?= e(t('parties_sub')) ?></small>
    </div>
    <button class="btn btn-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#addPartyModal"><?= e(t('add_party')) ?></button>
</div>

<!-- Search & Filter -->
<div class="card p-3 mb-3">
    <form method="GET" class="row g-2 align-items-center">
        <div class="col-12 col-md-5">
            <input type="text" name="q" value="<?= e($search) ?>" class="form-control form-control-sm" placeholder="Search name, phone, or area...">
        </div>
        <div class="col-8 col-md-4">
            <div class="btn-group btn-group-sm w-100">
                <a href="parties.php?q=<?= urlencode($search) ?>" class="btn btn-outline-secondary <?= $filterType === 'all' ? 'active' : '' ?>"><?= e(t('all')) ?></a>
                <a href="parties.php?type=supplier&q=<?= urlencode($search) ?>" class="btn btn-outline-primary <?= $filterType === 'supplier' ? 'active' : '' ?>"><?= e(t('shops')) ?></a>
                <a href="parties.php?type=buyer&q=<?= urlencode($search) ?>" class="btn btn-outline-success <?= $filterType === 'buyer' ? 'active' : '' ?>"><?= e(t('godowns')) ?></a>
            </div>
            <?php if ($filterType !== 'all'): ?>
                <input type="hidden" name="type" value="<?= e($filterType) ?>">
            <?php endif; ?>
        </div>
        <div class="col-4 col-md-3 d-flex gap-1">
            <button class="btn btn-primary btn-sm flex-fill"><?= e(t('search')) ?></button>
            <a href="parties.php" class="btn btn-outline-secondary btn-sm"><?= e(t('clear')) ?></a>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if (empty($parties)): ?>
            <div class="p-4 text-center text-muted">Koi party nahi mili.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>Name / Area</th>
                            <th>Type</th>
                            <th>Phone</th>
                            <th><?= e(t('opening_bal')) ?></th>
                            <th><?= e(t('balance')) ?></th>
                            <th><?= e(t('status')) ?></th>
                            <th class="text-end"><?= e(t('ledger')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($parties as $p):
                        if ($p['type'] === 'supplier') {
                            $bal = (float)$p['opening_balance'] + (float)$p['total_purchased'] - (float)$p['total_paid'];
                            $balLabel = $bal > 0.01 ? 'Payable (Dena hai)' : ($bal < -0.01 ? 'Advance' : 'Settled');
                            $balClass = $bal > 0.01 ? 'text-danger' : 'text-muted';
                        } else {
                            $bal = (float)$p['opening_balance'] + (float)$p['total_sold'] - (float)$p['total_received'];
                            $balLabel = $bal > 0.01 ? 'Receivable (Lena hai)' : ($bal < -0.01 ? 'Advance' : 'Settled');
                            $balClass = $bal > 0.01 ? 'text-success' : 'text-muted';
                        }
                    ?>
                        <tr>
                            <td>
                                <div class="fw-semibold text-navy"><?= e($p['name']) ?></div>
                                <div class="text-muted" style="font-size:11px;"><?= e($p['address'] ?: '-') ?></div>
                            </td>
                            <td>
                                <span class="badge bg-<?= $p['type'] === 'supplier' ? 'soft-blue' : 'soft-green' ?>">
                                    <?= $p['type'] === 'supplier' ? 'Supplier (Dukaan)' : 'Buyer (Godown)' ?>
                                </span>
                            </td>
                            <td><?= e($p['phone'] ?: '-') ?></td>
                            <td><?= format_rs((float)$p['opening_balance']) ?></td>
                            <td>
                                <span class="fw-bold <?= $balClass ?>"><?= format_rs(abs($bal)) ?></span>
                                <div class="text-muted" style="font-size:11px;"><?= $balLabel ?></div>
                            </td>
                            <td>
                                <span class="badge bg-<?= abs($bal) < 0.01 ? 'light text-dark border' : ($p['type'] === 'buyer' ? 'soft-green' : 'soft-amber') ?>">
                                    <?= abs($bal) < 0.01 ? 'Clear' : 'Outstanding' ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="party_ledger.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-dark"><?= e(t('ledger')) ?></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Party Modal -->
<div class="modal fade" id="addPartyModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_party">
            <div class="modal-header"><h5 class="modal-title fw-bold">Nayi Dukaan ya Godown Add Karein</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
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
                    <label class="form-label small fw-semibold">Opening Balance (Purana Khata)</label>
                    <input type="number" step="0.01" name="opening_balance" class="form-control" value="0">
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary w-100">Save Party</button></div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
