<?php
require_once __DIR__ . '/includes/auth.php';
$companyId = require_tenant();

$partyId = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM parties WHERE id = ? AND company_id = ?");
$stmt->execute([$partyId, $companyId]);
$party = $stmt->fetch();

if (!$party) {
    set_flash('danger', 'Party nahi mili.');
    header('Location: parties.php');
    exit;
}

$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';

$entries = [];
if ($party['type'] === 'supplier') {
    $q = $pdo->prepare("SELECT t.trip_date AS dt, CONCAT('Trip #', t.id) AS ref_no, CONCAT('Maal Khareed: ', p.item_name, ' (', p.weight_kg, ' kg @ ', p.rate_per_kg, ')') AS descr, p.total_amount AS debit, 0 AS credit FROM purchases p JOIN trips t ON t.id = p.trip_id WHERE p.party_id = ? AND p.company_id = ?");
    $q->execute([$partyId, $companyId]);
    $entries = array_merge($entries, $q->fetchAll());

    $q2 = $pdo->prepare("SELECT payment_date AS dt, CONCAT('PAY-', id) AS ref_no, CONCAT('Payment Paid (', method, ') ', COALESCE(notes,'')) AS descr, 0 AS debit, amount AS credit FROM payments WHERE party_id = ? AND company_id = ? AND direction = 'paid'");
    $q2->execute([$partyId, $companyId]);
    $entries = array_merge($entries, $q2->fetchAll());
} else {
    $q = $pdo->prepare("SELECT t.trip_date AS dt, CONCAT('KP-', COALESCE(NULLIF(s.kanda_parchi_no,''), s.id)) AS ref_no, CONCAT('Kanda Sale: ', s.item_name, ' (', s.kanda_weight_kg, ' kg @ ', s.rate_per_kg, ')') AS descr, s.total_amount AS debit, 0 AS credit FROM sales s JOIN trips t ON t.id = s.trip_id WHERE s.party_id = ? AND s.company_id = ?");
    $q->execute([$partyId, $companyId]);
    $entries = array_merge($entries, $q->fetchAll());

    $q2 = $pdo->prepare("SELECT payment_date AS dt, CONCAT('REC-', id) AS ref_no, CONCAT('Payment Received (', method, ') ', COALESCE(notes,'')) AS descr, 0 AS debit, amount AS credit FROM payments WHERE party_id = ? AND company_id = ? AND direction = 'received'");
    $q2->execute([$partyId, $companyId]);
    $entries = array_merge($entries, $q2->fetchAll());
}

usort($entries, fn($a, $b) => strcmp($a['dt'], $b['dt']));

// Calculate opening balance up to $from if date filter is active
$openingBal = (float) $party['opening_balance'];
$filtered = [];
foreach ($entries as $en) {
    if ($from !== '' && $en['dt'] < $from) {
        $openingBal += (float)$en['debit'] - (float)$en['credit'];
        continue;
    }
    if ($to !== '' && $en['dt'] > $to) {
        continue;
    }
    $filtered[] = $en;
}

$totalDebit = (float) array_sum(array_column($filtered, 'debit'));
$totalCredit = (float) array_sum(array_column($filtered, 'credit'));
$closingBal = $openingBal + $totalDebit - $totalCredit;

$waMsg = "Assalam-o-Alaikum {$party['name']},\n"
    . "{$_SESSION['company_name']} - Khata Statement\n"
    . "Closing Balance: " . format_rs(abs($closingBal))
    . ($party['type'] === 'buyer' ? ($closingBal >= 0 ? " (Receivable)" : " (Advance)") : ($closingBal >= 0 ? " (Payable)" : " (Advance)"));
$waUrl = 'https://wa.me/' . preg_replace('/[^0-9]/', '', $party['phone'] ?: '') . '?text=' . rawurlencode($waMsg);

$pageTitle = 'Ledger: ' . $party['name'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
    <div>
        <a href="parties.php" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> Back to Parties</a>
        <h4 class="fw-bold text-navy mb-0 mt-1"><?= e($party['name']) ?></h4>
        <small class="text-muted">
            <?= $party['type'] === 'supplier' ? 'Supplier (Dukaan)' : 'Buyer (Godown)' ?> • <?= e($party['phone'] ?: '-') ?>
        </small>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="<?= e($waUrl) ?>" target="_blank" class="btn btn-success btn-sm">
            <i class="bi bi-whatsapp me-1"></i> WhatsApp
        </a>
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-printer me-1"></i> <?= e(t('print')) ?>
        </button>
        <a href="payments.php?new=1" class="btn btn-primary btn-sm">+ Record Payment</a>
    </div>
</div>

<!-- Date Range Filter -->
<div class="card p-3 mb-3 no-print">
    <form method="GET" class="row g-2 align-items-end">
        <input type="hidden" name="id" value="<?= $partyId ?>">
        <div class="col-5 col-md-3">
            <label class="form-label small text-muted mb-1">From</label>
            <input type="date" name="from" value="<?= e($from) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-5 col-md-3">
            <label class="form-label small text-muted mb-1">To</label>
            <input type="date" name="to" value="<?= e($to) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-12 col-md-3 d-flex gap-1">
            <button class="btn btn-primary btn-sm flex-fill"><?= e(t('filter')) ?></button>
            <a href="party_ledger.php?id=<?= $partyId ?>" class="btn btn-outline-secondary btn-sm"><?= e(t('clear')) ?></a>
        </div>
    </form>
</div>

<!-- Summary Cards -->
<div class="row g-2 g-md-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <small class="text-muted">Opening Balance</small>
            <div class="fs-5 fw-bold text-navy mt-1"><?= format_rs($openingBal) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <small class="text-muted">Total Debit (Bills)</small>
            <div class="fs-5 fw-bold text-primary mt-1"><?= format_rs($totalDebit) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <small class="text-muted">Total Credit (Cash)</small>
            <div class="fs-5 fw-bold text-success mt-1"><?= format_rs($totalCredit) ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <small class="text-muted">Closing Balance</small>
            <div class="fs-5 fw-bold <?= $closingBal > 0 ? ($party['type'] === 'buyer' ? 'text-success' : 'text-danger') : 'text-muted' ?> mt-1">
                <?= format_rs(abs($closingBal)) ?>
            </div>
            <small class="text-muted"><?= $party['type'] === 'buyer' ? ($closingBal >= 0 ? 'Receivable' : 'Advance') : ($closingBal >= 0 ? 'Payable' : 'Advance') ?></small>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Reference</th>
                        <th>Description</th>
                        <th>Debit (+)</th>
                        <th>Credit (-)</th>
                        <th>Running Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $running = $openingBal; ?>
                    <tr class="table-light">
                        <td>-</td>
                        <td>OPEN</td>
                        <td class="fw-semibold">Opening Balance</td>
                        <td>-</td>
                        <td>-</td>
                        <td class="fw-bold"><?= format_rs($running) ?></td>
                    </tr>
                    <?php foreach ($filtered as $en):
                        $running += (float)$en['debit'] - (float)$en['credit'];
                    ?>
                        <tr>
                            <td><?= date('d M Y', strtotime($en['dt'])) ?></td>
                            <td><span class="badge bg-light text-dark border"><?= e($en['ref_no']) ?></span></td>
                            <td><?= e($en['descr']) ?></td>
                            <td class="text-primary fw-semibold"><?= $en['debit'] > 0 ? format_rs((float)$en['debit']) : '-' ?></td>
                            <td class="text-success fw-semibold"><?= $en['credit'] > 0 ? format_rs((float)$en['credit']) : '-' ?></td>
                            <td class="fw-bold"><?= format_rs($running) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
