<?php
require_once __DIR__ . '/includes/auth.php';
$companyId = require_tenant();

$saleId = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT s.*, t.trip_date, t.vehicle_no, t.driver_name, pt.name AS buyer_name, pt.phone AS buyer_phone, pt.address AS buyer_address
    FROM sales s
    JOIN trips t ON t.id = s.trip_id
    JOIN parties pt ON pt.id = s.party_id
    WHERE s.id = ? AND s.company_id = ?
");
$stmt->execute([$saleId, $companyId]);
$sale = $stmt->fetch();

if (!$sale) {
    set_flash('danger', 'Kanda Parchi nahi mili.');
    header('Location: trips.php');
    exit;
}

$sourceW = (float) $sale['source_weight_kg'];
$kandaW = (float) $sale['kanda_weight_kg'];
$diffW = $sourceW - $kandaW;
$diffPct = $sourceW > 0 ? ($diffW / $sourceW) * 100 : 0.0;
$compact = !empty($_GET['compact']);

$pageTitle = 'Kanda Parchi #' . ($sale['kanda_parchi_no'] ?: $sale['id']);
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <a href="trip_detail.php?id=<?= (int) $sale['trip_id'] ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Back to Trip
    </a>
    <div class="d-flex gap-2">
        <a href="kanda_parchi.php?id=<?= $saleId ?><?= $compact ? '' : '&compact=1' ?>" class="btn btn-outline-primary btn-sm">
            <?= $compact ? 'A4 Layout' : 'Compact Receipt' ?>
        </a>
        <button onclick="window.print()" class="btn btn-primary btn-sm">
            <i class="bi bi-printer me-1"></i> <?= e(t('print')) ?>
        </button>
    </div>
</div>

<div class="card mx-auto p-4" style="max-width: <?= $compact ? '420px' : '780px' ?>;">
    <div class="text-center border-bottom pb-3 mb-3">
        <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-soft-navy mb-2" style="width:48px;height:48px;">
            <i class="bi bi-recycle fs-4"></i>
        </div>
        <h4 class="fw-bold text-navy mb-0"><?= e($_SESSION['company_name']) ?></h4>
        <div class="small text-muted">
            <?= e($_SESSION['company_phone'] ?? '') ?>
            <?= !empty($_SESSION['company_address']) ? ' • ' . e($_SESSION['company_address']) : '' ?>
        </div>
        <div class="mt-2">
            <span class="badge bg-dark text-uppercase px-3 py-1">Digital Kanda Parchi</span>
        </div>
    </div>

    <div class="row g-2 small mb-3">
        <div class="col-6">
            <div><span class="text-muted">Parchi No:</span> <strong><?= e($sale['kanda_parchi_no'] ?: 'KP-' . $sale['id']) ?></strong></div>
            <div><span class="text-muted">Date:</span> <strong><?= date('d M Y', strtotime($sale['trip_date'])) ?></strong></div>
            <div><span class="text-muted">Vehicle:</span> <strong><?= e($sale['vehicle_no']) ?></strong></div>
        </div>
        <div class="col-6 text-end">
            <div><span class="text-muted">Buyer / Godown:</span> <strong><?= e($sale['buyer_name']) ?></strong></div>
            <?php if ($sale['buyer_phone']): ?>
                <div class="text-muted"><?= e($sale['buyer_phone']) ?></div>
            <?php endif; ?>
            <?php if ($sale['driver_name']): ?>
                <div><span class="text-muted">Driver:</span> <?= e($sale['driver_name']) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <table class="table table-bordered small mb-3">
        <thead>
            <tr>
                <th>Item</th>
                <th>Source Weight</th>
                <th>Kanda Weight</th>
                <th>Diff</th>
                <th>Rate</th>
                <th class="text-end">Total</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="fw-bold"><?= e($sale['item_name']) ?></td>
                <td><?= format_kg($sourceW) ?></td>
                <td class="fw-bold"><?= format_kg($kandaW) ?></td>
                <td><?= ($diffW > 0 ? '+' : '') . number_format($diffW, 1) ?> kg (<?= number_format($diffPct, 1) ?>%)</td>
                <td><?= format_rs((float) $sale['rate_per_kg']) ?></td>
                <td class="text-end fw-bold fs-6"><?= format_rs((float) $sale['total_amount']) ?></td>
            </tr>
        </tbody>
    </table>

    <?php if (!empty($sale['notes'])): ?>
        <div class="small text-muted mb-3"><strong>Notes:</strong> <?= e($sale['notes']) ?></div>
    <?php endif; ?>

    <div class="row mt-4 pt-3 border-top small">
        <div class="col-6">
            <div class="text-muted mb-4">Driver / Munshi Signature</div>
            <div class="border-top w-75 pt-1">___________________</div>
        </div>
        <div class="col-6 text-end">
            <div class="text-muted mb-4">Authorized Signature</div>
            <div class="border-top w-75 ms-auto pt-1">___________________</div>
        </div>
    </div>

    <?php if (!empty($_SESSION['company_receipt_footer'])): ?>
        <div class="text-center small text-muted mt-3 pt-2 border-top">
            <?= e($_SESSION['company_receipt_footer']) ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
