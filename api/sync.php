<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') === 'super_admin') {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

$companyId = (int) $_SESSION['company_id'];
$input = json_decode(file_get_contents('php://input'), true);
$items = $input['items'] ?? [];

if (!is_array($items) || empty($items)) {
    echo json_encode(['ok' => true, 'synced' => 0, 'skipped' => 0]);
    exit;
}

$synced = 0;
$skipped = 0;
$pdo->beginTransaction();
try {
    foreach ($items as $item) {
        $action = $item['action'] ?? '';
        $txId = !empty($item['client_tx_id']) ? substr((string) $item['client_tx_id'], 0, 64) : null;

        if ($action === 'create_trip') {
            if (is_duplicate_tx($pdo, 'trips', $companyId, $txId)) { $skipped++; continue; }
            $vehicleNo = trim($item['vehicle_no'] ?? '');
            if ($vehicleNo !== '') {
                $pdo->prepare("INSERT INTO trips (company_id, trip_date, vehicle_no, driver_name, route_note, created_by, client_tx_id) VALUES (?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$companyId, $item['trip_date'] ?: date('Y-m-d'), $vehicleNo, trim($item['driver_name'] ?? ''), trim($item['route_note'] ?? ''), $_SESSION['user_id'], $txId]);
                $synced++;
            }
        } elseif ($action === 'add_purchase') {
            if (is_duplicate_tx($pdo, 'purchases', $companyId, $txId)) { $skipped++; continue; }
            $tripId = (int) ($item['_trip_id'] ?? 0);
            $partyId = (int) ($item['party_id'] ?? 0);
            $weight = (float) ($item['weight_kg'] ?? 0);
            $rate = (float) ($item['rate_per_kg'] ?? 0);
            $itemName = trim($item['item_name'] ?? '');

            $chkT = $pdo->prepare("SELECT id FROM trips WHERE id = ? AND company_id = ?");
            $chkT->execute([$tripId, $companyId]);
            $chkP = $pdo->prepare("SELECT id FROM parties WHERE id = ? AND company_id = ?");
            $chkP->execute([$partyId, $companyId]);

            if ($chkT->fetch() && $chkP->fetch() && $weight > 0 && $itemName !== '') {
                $pdo->prepare("INSERT INTO purchases (company_id, trip_id, party_id, item_name, weight_kg, rate_per_kg, total_amount, notes, client_tx_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$companyId, $tripId, $partyId, $itemName, $weight, $rate, $weight * $rate, trim($item['notes'] ?? ''), $txId]);
                $synced++;
            }
        } elseif ($action === 'add_sale') {
            if (is_duplicate_tx($pdo, 'sales', $companyId, $txId)) { $skipped++; continue; }
            $tripId = (int) ($item['_trip_id'] ?? 0);
            $partyId = (int) ($item['party_id'] ?? 0);
            $kandaW = (float) ($item['kanda_weight_kg'] ?? 0);
            $sourceW = max(0, (float) ($item['source_weight_kg'] ?? 0));
            $rate = (float) ($item['rate_per_kg'] ?? 0);
            $itemName = trim($item['item_name'] ?? '');

            $chkT = $pdo->prepare("SELECT id FROM trips WHERE id = ? AND company_id = ?");
            $chkT->execute([$tripId, $companyId]);
            $chkP = $pdo->prepare("SELECT id FROM parties WHERE id = ? AND company_id = ?");
            $chkP->execute([$partyId, $companyId]);

            if ($chkT->fetch() && $chkP->fetch() && $kandaW > 0 && $itemName !== '') {
                $pdo->prepare("INSERT INTO sales (company_id, trip_id, party_id, kanda_parchi_no, item_name, source_weight_kg, kanda_weight_kg, rate_per_kg, total_amount, notes, client_tx_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$companyId, $tripId, $partyId, trim($item['kanda_parchi_no'] ?? ''), $itemName, $sourceW, $kandaW, $rate, $kandaW * $rate, trim($item['notes'] ?? ''), $txId]);
                $synced++;
            }
        } elseif ($action === 'add_expense') {
            if (is_duplicate_tx($pdo, 'expenses', $companyId, $txId)) { $skipped++; continue; }
            $tripId = !empty($item['_trip_id']) ? (int) $item['_trip_id'] : null;
            if ($tripId !== null) {
                $chkT = $pdo->prepare("SELECT id FROM trips WHERE id = ? AND company_id = ?");
                $chkT->execute([$tripId, $companyId]);
                if (!$chkT->fetch()) $tripId = null;
            }
            $amount = (float) ($item['amount'] ?? 0);
            if ($amount > 0) {
                $pdo->prepare("INSERT INTO expenses (company_id, trip_id, expense_date, category, amount, notes, client_tx_id) VALUES (?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$companyId, $tripId, $item['expense_date'] ?: date('Y-m-d'), trim($item['category'] ?? 'Other'), $amount, trim($item['notes'] ?? ''), $txId]);
                $synced++;
            }
        } elseif ($action === 'add_party') {
            $name = trim($item['name'] ?? '');
            if ($name !== '') {
                $type = ($item['type'] ?? '') === 'buyer' ? 'buyer' : 'supplier';
                $pdo->prepare("INSERT INTO parties (company_id, name, phone, type, address, opening_balance) VALUES (?, ?, ?, ?, ?, ?)")
                    ->execute([$companyId, $name, normalize_phone($item['phone'] ?? ''), $type, trim($item['address'] ?? ''), (float)($item['opening_balance'] ?? 0)]);
                $synced++;
            }
        } elseif ($action === 'add_payment') {
            if (is_duplicate_tx($pdo, 'payments', $companyId, $txId)) { $skipped++; continue; }
            $partyId = (int) ($item['party_id'] ?? 0);
            $amount = (float) ($item['amount'] ?? 0);
            $chkP = $pdo->prepare("SELECT id FROM parties WHERE id = ? AND company_id = ?");
            $chkP->execute([$partyId, $companyId]);
            if ($chkP->fetch() && $amount > 0) {
                $dir = ($item['direction'] ?? '') === 'received' ? 'received' : 'paid';
                $method = in_array($item['method'] ?? '', ['cash', 'jazzcash', 'easypaisa', 'bank'], true) ? $item['method'] : 'cash';
                $pdo->prepare("INSERT INTO payments (company_id, party_id, payment_date, direction, amount, method, notes, client_tx_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
                    ->execute([$companyId, $partyId, $item['payment_date'] ?: date('Y-m-d'), $dir, $amount, $method, trim($item['notes'] ?? ''), $txId]);
                $synced++;
            }
        }
    }
    $pdo->commit();
    echo json_encode(['ok' => true, 'synced' => $synced, 'skipped' => $skipped]);
} catch (Exception $e) {
    $pdo->rollBack();
    error_log('ScrapBook Sync Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Sync failed on server.']);
}
