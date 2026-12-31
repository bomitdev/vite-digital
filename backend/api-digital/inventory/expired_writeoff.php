<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../cors.php';
require_once __DIR__ . '/inv_auth_helper.php';
require_once __DIR__ . '/inv_log_helper.php';

header("Content-Type: application/json; charset=utf-8");

if (!isset($pdo2)) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection missing.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Only POST method is allowed.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$input = json_decode(file_get_contents('php://input') ?: '[]', true) ?: [];
$warehouse_id = (int)($input['warehouse_id'] ?? 0);
$lot_id = (int)($input['lot_id'] ?? 0);
$qty = (float)($input['qty'] ?? 0);
$reason = trim((string)($input['reason'] ?? 'ตัดจำหน่ายยา/พัสดุหมดอายุ'));
$writeoff_date_raw = trim((string)($input['writeoff_date'] ?? date('Y-m-d')));
$user_name_in = trim((string)($input['user_name'] ?? ''));

if ($warehouse_id <= 0 || $lot_id <= 0 || $qty <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'ข้อมูลไม่ครบถ้วน (ต้องระบุคลัง, ล็อต และจำนวน > 0)'], JSON_UNESCAPED_UNICODE);
    exit;
}

$ts = strtotime($writeoff_date_raw);
$writeoff_date = $ts ? date('Y-m-d H:i:s', $ts) : date('Y-m-d H:i:s');

try {
    $pdo2->beginTransaction();

    $currentUser = getInvCurrentUser($pdo3 ?? null);
    if (!isInvWarehouseManager($pdo2, $pdo3 ?? null, $warehouse_id, $currentUser)) {
        $pdo2->rollBack();
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'เฉพาะผู้ดูแลระบบหรือผู้จัดการคลังเท่านั้นที่สามารถตัดจำหน่ายได้'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stLot = $pdo2->prepare("
        SELECT l.id, l.item_id, l.warehouse_id, l.lot_number, l.expiry_date, l.unit_cost, l.balance_qty,
               i.item_code, i.item_name
        FROM inv_stock_lots l
        JOIN inv_items i ON i.id = l.item_id
        WHERE l.id = ? AND l.warehouse_id = ?
        FOR UPDATE
    ");
    $stLot->execute([$lot_id, $warehouse_id]);
    $lot = $stLot->fetch(PDO::FETCH_ASSOC);

    if (!$lot) {
        throw new Exception('ไม่พบข้อมูลล็อตนี้ในคลัง');
    }

    $curLotBal = (float)$lot['balance_qty'];
    if ($qty > $curLotBal + 0.0001) {
        throw new Exception('จำนวนตัดจำหน่ายมากกว่ายอดคงเหลือในล็อต (' . number_format($curLotBal, 2) . ')');
    }

    $item_id = (int)$lot['item_id'];
    $unit_cost = (float)$lot['unit_cost'];
    $actorName = $user_name_in ?: (trim((string)($currentUser['fullname'] ?? '')) ?: 'ผู้ดูแลระบบ');

    // Deduct from lot
    $stUpdLot = $pdo2->prepare("UPDATE inv_stock_lots SET balance_qty = GREATEST(0, balance_qty - ?) WHERE id = ?");
    $stUpdLot->execute([$qty, $lot_id]);

    // Deduct from stock balance
    $stGetBal = $pdo2->prepare("SELECT id, balance_qty FROM inv_stock_balances WHERE warehouse_id = ? AND item_id = ? LIMIT 1 FOR UPDATE");
    $stGetBal->execute([$warehouse_id, $item_id]);
    $balRow = $stGetBal->fetch(PDO::FETCH_ASSOC);
    $newBal = 0.0;
    if ($balRow) {
        $newBal = max(0.0, (float)$balRow['balance_qty'] - $qty);
        $pdo2->prepare("UPDATE inv_stock_balances SET balance_qty = ? WHERE id = ?")->execute([$newBal, $balRow['id']]);
    } else {
        $stSum = $pdo2->prepare("SELECT COALESCE(SUM(balance_qty), 0) FROM inv_stock_lots WHERE warehouse_id = ? AND item_id = ?");
        $stSum->execute([$warehouse_id, $item_id]);
        $newBal = (float)$stSum->fetchColumn();
        $pdo2->prepare("INSERT INTO inv_stock_balances (warehouse_id, item_id, balance_qty) VALUES (?, ?, ?)")->execute([$warehouse_id, $item_id, $newBal]);
    }

    // Record transaction as EXPIRED (excluded from MOPH Distribution & 3-month Reorder Point!)
    $docNo = 'EXP-' . date('ymdHis');
    $remark = 'ตัดจำหน่ายหมดอายุ (' . $docNo . ')' . ($reason ? ': ' . $reason : '') . ' [Lot: ' . ($lot['lot_number'] ?: '-') . ']';
    $stTx = $pdo2->prepare("
        INSERT INTO inv_stock_transactions
        (warehouse_id, item_id, lot_id, document_type, document_id, transaction_type, qty_out, unit_cost, balance_qty, transaction_date, user_name, remark)
        VALUES (?, ?, ?, 'EXPIRED', 0, 'OUT', ?, ?, ?, ?, ?, ?)
    ");
    $stTx->execute([$warehouse_id, $item_id, $lot_id, $qty, $unit_cost, $newBal, $writeoff_date, $actorName, $remark]);

    $pdo2->commit();

    $writeoffVal = round($qty * $unit_cost, 2);
    recordInvActivityLog($pdo2, [
        'warehouse_id' => $warehouse_id,
        'user_fullname' => $actorName,
        'page_code' => 'expired_writeoff',
        'page_name' => 'ตัดจำหน่ายยา/พัสดุหมดอายุ',
        'action' => 'EXPIRED_WRITEOFF',
        'target_type' => 'lot',
        'target_id' => (string)$lot_id,
        'details' => "ตัดจำหน่ายหมดอายุ {$lot['item_code']} {$lot['item_name']} Lot {$lot['lot_number']} จำนวน " . number_format($qty, 2) . " (มูลค่า " . number_format($writeoffVal, 2) . " บาท) เหตุผล: {$reason}",
        'meta' => ['doc_no' => $docNo, 'item_id' => $item_id, 'lot_id' => $lot_id, 'qty' => $qty, 'value' => $writeoffVal]
    ], $pdo3 ?? null);

    echo json_encode([
        'status' => 'success',
        'doc_no' => $docNo,
        'message' => "ตัดจำหน่าย {$lot['item_name']} (Lot: {$lot['lot_number']}) จำนวน " . number_format($qty, 2) . " เรียบร้อยแล้ว"
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo2->inTransaction()) {
        $pdo2->rollBack();
    }
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
