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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Only POST method is allowed.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?: [];
$receipt_id = (int)($input['id'] ?? 0);

if ($receipt_id <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'ไม่พบรหัสใบรับเข้า (id)'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo2->beginTransaction();

    // 1. Lock receipt
    $stRc = $pdo2->prepare("SELECT * FROM inv_receipts WHERE id = ? FOR UPDATE");
    $stRc->execute([$receipt_id]);
    $rc = $stRc->fetch(PDO::FETCH_ASSOC);
    if (!$rc) {
        throw new Exception('ไม่พบข้อมูลใบรับเข้า');
    }

    $warehouse_id = (int)$rc['warehouse_id'];
    $currentUser = getInvCurrentUser($pdo3 ?? null);
    if (!isInvWarehouseManager($pdo2, $pdo3 ?? null, $warehouse_id, $currentUser)) {
        $pdo2->rollBack();
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'เฉพาะผู้ดูแลระบบหรือผู้จัดการคลังเท่านั้นที่ยกเลิกใบรับเข้าได้'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 2. Lock and verify old RECEIVE transactions
    $stOldTx = $pdo2->prepare("
        SELECT id, item_id, lot_id, qty_in
        FROM inv_stock_transactions
        WHERE document_type IN ('RECEIVE', 'RECEIPT') AND document_id = ?
        FOR UPDATE
    ");
    $stOldTx->execute([$receipt_id]);
    $oldTxs = $stOldTx->fetchAll(PDO::FETCH_ASSOC);

    $affectedItemIds = [];
    $lotSubtract = [];
    foreach ($oldTxs as $otx) {
        $affectedItemIds[(int)$otx['item_id']] = true;
        $lid = (int)($otx['lot_id'] ?? 0);
        if ($lid > 0) {
            if (!isset($lotSubtract[$lid])) {
                $lotSubtract[$lid] = 0.0;
            }
            $lotSubtract[$lid] += (float)$otx['qty_in'];
        }
    }

    // 3. Check & reverse inv_stock_lots (block if already issued / negative balance)
    $stLotLock = $pdo2->prepare("SELECT id, lot_number, receive_qty, balance_qty FROM inv_stock_lots WHERE id = ? FOR UPDATE");
    $stLotRev = $pdo2->prepare("UPDATE inv_stock_lots SET receive_qty = GREATEST(0, receive_qty - ?), balance_qty = balance_qty - ? WHERE id = ?");
    $stLotTxCount = $pdo2->prepare("SELECT COUNT(*) FROM inv_stock_transactions WHERE lot_id = ? AND NOT (document_type IN ('RECEIVE', 'RECEIPT') AND document_id = ?)");
    $stLotDel = $pdo2->prepare("DELETE FROM inv_stock_lots WHERE id = ?");

    foreach ($lotSubtract as $lid => $qtyToSub) {
        $stLotLock->execute([$lid]);
        $lotRow = $stLotLock->fetch(PDO::FETCH_ASSOC);
        if (!$lotRow) {
            continue;
        }
        $newBalance = (float)$lotRow['balance_qty'] - $qtyToSub;
        if ($newBalance < -0.0001) {
            throw new Exception("ไม่สามารถยกเลิกใบรับเข้าได้ เนื่องจากล็อต {$lotRow['lot_number']} มีการเบิกจ่ายออกไปแล้ว (คงเหลือ " . number_format((float)$lotRow['balance_qty'], 2) . ", ต้องหัก " . number_format($qtyToSub, 2) . ")");
        }
        $stLotRev->execute([$qtyToSub, $qtyToSub, $lid]);

        $newRecv = max(0.0, (float)$lotRow['receive_qty'] - $qtyToSub);
        $stLotTxCount->execute([$lid, $receipt_id]);
        $otherTxCount = (int)$stLotTxCount->fetchColumn();
        if ($newRecv <= 0.0001 && abs($newBalance) <= 0.0001 && $otherTxCount === 0) {
            $stLotDel->execute([$lid]);
        }
    }

    // Also include items from inv_receipt_items just in case
    $stRcItems = $pdo2->prepare("SELECT item_id FROM inv_receipt_items WHERE receipt_id = ?");
    $stRcItems->execute([$receipt_id]);
    foreach ($stRcItems->fetchAll(PDO::FETCH_COLUMN) as $iid) {
        $affectedItemIds[(int)$iid] = true;
    }

    // 4. Delete transactions, receipt items, and receipt header
    $pdo2->prepare("DELETE FROM inv_stock_transactions WHERE document_type IN ('RECEIVE', 'RECEIPT') AND document_id = ?")->execute([$receipt_id]);
    $pdo2->prepare("DELETE FROM inv_receipt_items WHERE receipt_id = ?")->execute([$receipt_id]);
    $pdo2->prepare("DELETE FROM inv_receipts WHERE id = ?")->execute([$receipt_id]);

    // 5. Recalculate inv_stock_balances & running balance_qty
    $stLotSum = $pdo2->prepare("SELECT COALESCE(SUM(balance_qty), 0) FROM inv_stock_lots WHERE warehouse_id = ? AND item_id = ?");
    $stCheckBal = $pdo2->prepare("SELECT id FROM inv_stock_balances WHERE warehouse_id = ? AND item_id = ? LIMIT 1");
    $stUpdBal = $pdo2->prepare("UPDATE inv_stock_balances SET balance_qty = ? WHERE id = ?");
    $stInsBal = $pdo2->prepare("INSERT INTO inv_stock_balances (warehouse_id, item_id, balance_qty) VALUES (?, ?, ?)");
    $stTxList = $pdo2->prepare("SELECT id, qty_in, qty_out FROM inv_stock_transactions WHERE warehouse_id = ? AND item_id = ? ORDER BY transaction_date ASC, id ASC");
    $stUpdTxBal = $pdo2->prepare("UPDATE inv_stock_transactions SET balance_qty = ? WHERE id = ?");

    foreach (array_keys($affectedItemIds) as $iid) {
        $stLotSum->execute([$warehouse_id, $iid]);
        $newBal = (float)$stLotSum->fetchColumn();
        $stCheckBal->execute([$warehouse_id, $iid]);
        $balId = $stCheckBal->fetchColumn();
        if ($balId) {
            $stUpdBal->execute([$newBal, $balId]);
        } else {
            $stInsBal->execute([$warehouse_id, $iid, $newBal]);
        }

        $stTxList->execute([$warehouse_id, $iid]);
        $running = 0.0;
        foreach ($stTxList->fetchAll(PDO::FETCH_ASSOC) as $tx) {
            $running += ((float)$tx['qty_in'] - (float)$tx['qty_out']);
            $stUpdTxBal->execute([$running, $tx['id']]);
        }
    }

    $pdo2->commit();

    $actorName = trim((string)($currentUser['fullname'] ?? '')) ?: ($rc['receiver_name'] ?: 'ผู้ดูแลระบบ');
    recordInvActivityLog($pdo2, [
        'warehouse_id' => $warehouse_id,
        'user_fullname' => $actorName,
        'page_code' => 'receive',
        'page_name' => 'รับพัสดุเข้าคลัง',
        'action' => 'DELETE_RECEIPT',
        'target_type' => 'receipt',
        'target_id' => (string)$receipt_id,
        'details' => "ยกเลิก/ลบใบรับเข้า {$rc['receipt_no']} (ยอดรวม " . number_format((float)$rc['total_amount'], 2) . " บาท)",
        'meta' => ['receipt_no' => $rc['receipt_no'], 'total_amount' => (float)$rc['total_amount']]
    ], $pdo3 ?? null);

    echo json_encode([
        'status' => 'success',
        'message' => "ยกเลิกใบรับเข้า {$rc['receipt_no']} และปรับลดสต๊อกเรียบร้อยแล้ว"
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    if ($pdo2->inTransaction()) {
        $pdo2->rollBack();
    }
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
