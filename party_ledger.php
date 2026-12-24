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

$entries = [];
if ($party['type'] === 'supplier') {
    $q = $pdo->prepare("SELECT t.trip_date AS dt, CONCAT('Maal Khareed: ', p.item_name, ' (', p.weight_kg, ' kg @ ', p.rate_per_kg, ')') AS descr, p.total_amount AS bill, 0 AS cash FROM purchases p JOIN trips t ON t.id = p.trip_id WHERE p.party_id = ? AND p.company_id = ?");
    $q->execute([$partyId, $companyId]);
    $entries = array_merge($entries, $q->fetchAll());

    $q2 = $pdo->prepare("SELECT payment_date AS dt, CONCAT('Payment Paid (', method, ') ', COALESCE(notes,'')) AS descr, 0 AS bill, amount AS cash FROM payments WHERE party_id = ? AND company_id = ? AND direction = 'paid'");
    $q2->execute([$partyId, $companyId]);
    $entries = array_merge($entries, $q2->fetchAll());
} else {
    $q = $pdo->prepare("SELECT t.trip_date AS dt, CONCAT('Sale Parchi# ', COALESCE(s.kanda_parchi_no,'-'), ': ', s.item_name, ' (', s.kanda_weight_kg, ' kg @ ', s.rate_per_kg, ')') AS descr, s.total_amount AS bill, 0 AS cash FROM sales s JOIN trips t ON t.id = s.trip_id WHERE s.party_id = ? AND s.company_id = ?");
    $q->execute([$partyId, $companyId]);
    $entries = array_merge($entries, $q->fetchAll());

    $q2 = $pdo->prepare("SELECT payment_date AS dt, CONCAT('Payment Received (', method, ') ', COALESCE(notes,'')) AS descr, 0 AS bill, amount AS cash FROM payments WHERE party_id = ? AND company_id = ? AND direction = 'received'");
    $q2->execute([$partyId, $companyId]);
    $entries = array_merge($entries, $q2->fetchAll());
}

usort($entries, fn($a, $b) => strcmp($a['dt'], $b['dt']));

$pageTitle = 'Ledger: ' . $party['name'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <a href="parties.php" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> Back to Parties</a>
        <h5 class="fw-bold mb-0 mt-1"><?= e($party['name']) ?></h5>
        <small class="text-muted"><?= $party['type'] === 'supplier' ? 'Dukaan (Supplier)' : 'Godown (Buyer)' ?> • <?= e($party['phone']) ?></small>
    </div>
    <a href="payments.php" class="btn btn-success btn-sm">+ Add Payment</a>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Detail</th>
                        <th>Bill (+)</th>
                        <th>Cash (-)</th>
                        <th>Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $running = (float) $party['opening_balance']; ?>
                    <tr class="table-secondary">
                        <td>-</td>
                        <td class="fw-semibold">Opening Balance</td>
                        <td>-</td>
                        <td>-</td>
                        <td class="fw-bold"><?= format_rs($running) ?></td>
                    </tr>
                    <?php foreach ($entries as $en):
                        $running += (float)$en['bill'] - (float)$en['cash'];
                    ?>
                        <tr>
                            <td><?= date('d M Y', strtotime($en['dt'])) ?></td>
                            <td><?= e($en['descr']) ?></td>
                            <td class="text-primary"><?= $en['bill'] > 0 ? format_rs((float)$en['bill']) : '-' ?></td>
                            <td class="text-success"><?= $en['cash'] > 0 ? format_rs((float)$en['cash']) : '-' ?></td>
                            <td class="fw-bold"><?= format_rs($running) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
