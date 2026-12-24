<?php
require_once __DIR__ . '/includes/auth.php';
$companyId = require_tenant();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_trip') {
    $tripDate = $_POST['trip_date'] ?: date('Y-m-d');
    $vehicleNo = trim($_POST['vehicle_no'] ?? '');
    $driverName = trim($_POST['driver_name'] ?? '');
    $routeNote = trim($_POST['route_note'] ?? '');

    if ($vehicleNo === '') {
        set_flash('danger', 'Gaadi number likhna zaroori hai.');
    } else {
        $stmt = $pdo->prepare("INSERT INTO trips (company_id, trip_date, vehicle_no, driver_name, route_note, created_by) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$companyId, $tripDate, $vehicleNo, $driverName, $routeNote, $_SESSION['user_id']]);
        $tripId = (int) $pdo->lastInsertId();
        set_flash('success', 'Nayi trip ban gayi! Ab dukano se khareed aur godown ki parchi add karein.');
        header('Location: trip_detail.php?id=' . $tripId);
        exit;
    }
}

$filterDate = $_GET['date'] ?? '';
$sql = "
    SELECT t.*,
        (SELECT COALESCE(SUM(weight_kg),0) FROM purchases WHERE trip_id = t.id) AS p_kg,
        (SELECT COALESCE(SUM(total_amount),0) FROM purchases WHERE trip_id = t.id) AS p_amt,
        (SELECT COALESCE(SUM(kanda_weight_kg),0) FROM sales WHERE trip_id = t.id) AS s_kg,
        (SELECT COALESCE(SUM(total_amount),0) FROM sales WHERE trip_id = t.id) AS s_amt,
        (SELECT COALESCE(SUM(amount),0) FROM expenses WHERE trip_id = t.id) AS exp_amt
    FROM trips t
    WHERE t.company_id = ?
";
$params = [$companyId];
if ($filterDate !== '') {
    $sql .= " AND t.trip_date = ?";
    $params[] = $filterDate;
}
$sql .= " ORDER BY t.trip_date DESC, t.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$trips = $stmt->fetchAll();

$pageTitle = 'Gaadi / Trips';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h5 class="fw-bold mb-0"><?= e(t('trips')) ?></h5>
        <small class="text-muted">Har chakar ka khareed, kanda parchi aur kharcha</small>
    </div>
    <div class="d-flex gap-2">
        <form method="GET" class="d-flex gap-1">
            <input type="date" name="date" value="<?= e($filterDate) ?>" class="form-control form-control-sm">
            <button class="btn btn-outline-secondary btn-sm"><?= e(t('filter')) ?></button>
            <?php if ($filterDate): ?>
                <a href="trips.php" class="btn btn-outline-danger btn-sm"><?= e(t('clear')) ?></a>
            <?php endif; ?>
        </form>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#newTripModal">
            <i class="bi bi-plus-lg"></i> <?= e(t('new_trip')) ?>
        </button>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if (empty($trips)): ?>
            <div class="p-4 text-center text-muted">Koi trip nahi mili.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th><?= e(t('date')) ?></th>
                            <th><?= e(t('date_vehicle')) ?></th>
                            <th><?= e(t('picked_kg')) ?></th>
                            <th><?= e(t('kanda_kg')) ?></th>
                            <th><?= e(t('weight_diff')) ?></th>
                            <th><?= e(t('expense')) ?></th>
                            <th><?= e(t('profit')) ?></th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody class="small">
                    <?php foreach ($trips as $t):
                        $wDiff = (float) $t['s_kg'] - (float) $t['p_kg'];
                        $profit = (float) $t['s_amt'] - (float) $t['p_amt'] - (float) $t['exp_amt'];
                    ?>
                        <tr>
                            <td><?= date('d M Y', strtotime($t['trip_date'])) ?></td>
                            <td>
                                <div class="fw-semibold"><?= e($t['vehicle_no']) ?></div>
                                <div class="text-muted" style="font-size:11px;"><?= e($t['driver_name']) ?> <?= $t['route_note'] ? '• ' . e($t['route_note']) : '' ?></div>
                            </td>
                            <td><?= format_kg((float) $t['p_kg']) ?><br><span class="text-muted"><?= format_rs((float) $t['p_amt']) ?></span></td>
                            <td><?= format_kg((float) $t['s_kg']) ?><br><span class="text-muted"><?= format_rs((float) $t['s_amt']) ?></span></td>
                            <td class="<?= $wDiff < 0 ? 'text-danger' : 'text-success' ?> fw-semibold">
                                <?= ($wDiff >= 0 ? '+' : '') . number_format($wDiff, 1) ?> kg
                            </td>
                            <td class="text-danger"><?= format_rs((float) $t['exp_amt']) ?></td>
                            <td class="fw-bold <?= $profit >= 0 ? 'text-success' : 'text-danger' ?>"><?= format_rs($profit) ?></td>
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
</div>

<!-- New Trip Modal -->
<div class="modal fade" id="newTripModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <input type="hidden" name="action" value="create_trip">
            <div class="modal-header">
                <h5 class="modal-title">Nayi Gaadi / Trip Shuru Karein</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Date</label>
                    <input type="date" name="trip_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Gaadi Number</label>
                    <input type="text" name="vehicle_no" class="form-control" placeholder="e.g. LEA-4521 (Suzuki / Mazda)" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Driver Name (Optional)</label>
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
