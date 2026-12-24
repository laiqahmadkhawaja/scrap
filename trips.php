<?php
require_once __DIR__ . '/includes/auth.php';
$companyId = require_tenant();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_trip') {
    require_valid_csrf();
    $txId = $_POST['client_tx_id'] ?? null;
    if (is_duplicate_tx($pdo, 'trips', $companyId, $txId)) {
        set_flash('info', 'Trip already recorded.');
        header('Location: trips.php');
        exit;
    }

    $tripDate = $_POST['trip_date'] ?: date('Y-m-d');
    $vehicleNo = trim($_POST['vehicle_no'] ?? '');
    $driverName = trim($_POST['driver_name'] ?? '');
    $routeNote = trim($_POST['route_note'] ?? '');

    if ($vehicleNo === '') {
        set_flash('danger', 'Gaadi number likhna zaroori hai.');
    } else {
        $stmt = $pdo->prepare("INSERT INTO trips (company_id, trip_date, vehicle_no, driver_name, route_note, created_by, client_tx_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$companyId, $tripDate, $vehicleNo, $driverName, $routeNote, $_SESSION['user_id'], $txId]);
        $tripId = (int) $pdo->lastInsertId();
        set_flash('success', 'Nayi trip ban gayi! Ab dukano se khareed aur godown ki parchi add karein.');
        header('Location: trip_detail.php?id=' . $tripId);
        exit;
    }
}

$search = trim($_GET['q'] ?? '');
$fromDate = $_GET['from'] ?? '';
$toDate = $_GET['to'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

$where = " WHERE t.company_id = ?";
$params = [$companyId];

if ($search !== '') {
    $where .= " AND (t.vehicle_no LIKE ? OR t.driver_name LIKE ? OR t.route_note LIKE ?)";
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
if ($fromDate !== '') {
    $where .= " AND t.trip_date >= ?";
    $params[] = $fromDate;
}
if ($toDate !== '') {
    $where .= " AND t.trip_date <= ?";
    $params[] = $toDate;
}
if (in_array($statusFilter, ['open', 'completed'], true)) {
    $where .= " AND t.status = ?";
    $params[] = $statusFilter;
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM trips t {$where}");
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));

$sql = "
    SELECT t.*,
        (SELECT COALESCE(SUM(weight_kg),0) FROM purchases WHERE trip_id = t.id) AS p_kg,
        (SELECT COALESCE(SUM(total_amount),0) FROM purchases WHERE trip_id = t.id) AS p_amt,
        (SELECT COALESCE(SUM(kanda_weight_kg),0) FROM sales WHERE trip_id = t.id) AS s_kg,
        (SELECT COALESCE(SUM(total_amount),0) FROM sales WHERE trip_id = t.id) AS s_amt,
        (SELECT COALESCE(SUM(amount),0) FROM expenses WHERE trip_id = t.id) AS exp_amt
    FROM trips t
    {$where}
    ORDER BY t.trip_date DESC, t.id DESC
    LIMIT {$perPage} OFFSET {$offset}
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$trips = $stmt->fetchAll();

$pageTitle = t('trips');
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold text-navy mb-0"><?= e(t('trips')) ?></h4>
        <small class="text-muted">Har chakar ka khareed, kanda parchi aur kharcha (Total: <?= $totalRows ?>)</small>
    </div>
    <button class="btn btn-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#newTripModal">
        <i class="bi bi-plus-lg me-1"></i> <?= e(t('new_trip')) ?>
    </button>
</div>

<!-- Search & Filters -->
<div class="card p-3 mb-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-12 col-md-4">
            <label class="form-label small text-muted mb-1"><?= e(t('search')) ?></label>
            <input type="text" name="q" value="<?= e($search) ?>" class="form-control form-control-sm" placeholder="Vehicle #, driver, or route...">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small text-muted mb-1">From</label>
            <input type="date" name="from" value="<?= e($fromDate) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small text-muted mb-1">To</label>
            <input type="date" name="to" value="<?= e($toDate) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small text-muted mb-1"><?= e(t('status')) ?></label>
            <select name="status" class="form-select form-select-sm">
                <option value="">All</option>
                <option value="open" <?= $statusFilter === 'open' ? 'selected' : '' ?>>Open</option>
                <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>>Completed</option>
            </select>
        </div>
        <div class="col-6 col-md-2 d-flex gap-1">
            <button class="btn btn-primary btn-sm flex-fill"><?= e(t('filter')) ?></button>
            <a href="trips.php" class="btn btn-outline-secondary btn-sm"><?= e(t('clear')) ?></a>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if (empty($trips)): ?>
            <div class="p-4 text-center text-muted">Koi trip nahi mili.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>#ID</th>
                            <th><?= e(t('date')) ?></th>
                            <th><?= e(t('vehicle_no')) ?></th>
                            <th><?= e(t('driver')) ?></th>
                            <th><?= e(t('picked_kg')) ?></th>
                            <th><?= e(t('kanda_kg')) ?></th>
                            <th><?= e(t('expense')) ?></th>
                            <th><?= e(t('profit')) ?></th>
                            <th><?= e(t('status')) ?></th>
                            <th class="text-end"></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($trips as $t):
                        $profit = (float) $t['s_amt'] - (float) $t['p_amt'] - (float) $t['exp_amt'];
                    ?>
                        <tr>
                            <td class="text-muted fw-semibold">#<?= (int) $t['id'] ?></td>
                            <td><?= date('d M Y', strtotime($t['trip_date'])) ?></td>
                            <td>
                                <div class="fw-semibold text-navy"><?= e($t['vehicle_no']) ?></div>
                                <div class="text-muted" style="font-size:11px;"><?= e($t['route_note'] ?: '-') ?></div>
                            </td>
                            <td><?= e($t['driver_name'] ?: '-') ?></td>
                            <td><?= format_rs((float) $t['p_amt']) ?><br><span class="text-muted" style="font-size:11px;"><?= format_kg((float) $t['p_kg']) ?></span></td>
                            <td><?= format_rs((float) $t['s_amt']) ?><br><span class="text-muted" style="font-size:11px;"><?= format_kg((float) $t['s_kg']) ?></span></td>
                            <td class="text-danger"><?= format_rs((float) $t['exp_amt']) ?></td>
                            <td class="fw-bold <?= $profit >= 0 ? 'text-success' : 'text-danger' ?>"><?= format_rs($profit) ?></td>
                            <td>
                                <span class="badge bg-<?= $t['status'] === 'completed' ? 'soft-green' : 'soft-amber' ?>">
                                    <?= ucfirst(e($t['status'])) ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="trip_detail.php?id=<?= $t['id'] ?>" class="btn btn-sm btn-primary"><?= e(t('manage')) ?></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    <?php if ($totalPages > 1): ?>
        <div class="card-footer bg-white d-flex justify-content-between align-items-center py-2">
            <small class="text-muted">Page <?= $page ?> of <?= $totalPages ?></small>
            <nav>
                <ul class="pagination pagination-sm mb-0">
                    <?php for ($p = 1; $p <= $totalPages; $p++):
                        $qs = $_GET; $qs['page'] = $p;
                    ?>
                        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                            <a class="page-link" href="?<?= e(http_build_query($qs)) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<!-- New Trip Modal -->
<div class="modal fade" id="newTripModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <?= csrf_field() ?>
            <?= tx_field() ?>
            <input type="hidden" name="action" value="create_trip">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Nayi Gaadi / Trip Shuru Karein</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold"><?= e(t('date')) ?></label>
                    <input type="date" name="trip_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold"><?= e(t('vehicle_no')) ?></label>
                    <input type="text" name="vehicle_no" class="form-control" placeholder="e.g. LEA-4521 (Suzuki / Mazda)" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold"><?= e(t('driver')) ?></label>
                    <input type="text" name="driver_name" class="form-control" placeholder="e.g. Imran">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Route / Area</label>
                    <input type="text" name="route_note" class="form-control" placeholder="e.g. Shadbagh -> Misri Shah">
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary w-100">Create Trip & Add Maal</button>
            </div>
        </form>
    </div>
</div>

<?php if (!empty($_GET['new'])): ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        new bootstrap.Modal(document.getElementById('newTripModal')).show();
    });
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
