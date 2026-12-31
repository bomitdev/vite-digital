<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../cors.php';
require_once __DIR__ . '/inv_log_helper.php';

header("Content-Type: application/json; charset=utf-8");

if (!isset($pdo2)) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection missing.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($method === 'GET') {
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($id > 0) {
            $st = $pdo2->prepare("
                SELECT r.*, w.name AS warehouse_name, w.code AS warehouse_code
                FROM inv_returns r
                LEFT JOIN inv_warehouses w ON w.id = r.warehouse_id
                WHERE r.id = ?
            ");
            $st->execute([$id]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                http_response_code(404);
                echo json_encode(['status' => 'error', 'message' => 'ไม่พบรายการรับคืน'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $stIt = $pdo2->prepare("
                SELECT ri.*, i.item_code, i.item_name, COALESCE(u.name, 'หน่วย') AS unit_name
                FROM inv_return_items ri
                LEFT JOIN inv_items i ON i.id = ri.item_id
                LEFT JOIN inv_units u ON u.id = i.unit_id
                WHERE ri.return_id = ?
                ORDER BY ri.id ASC
            ");
            $stIt->execute([$id]);
            $row['items'] = $stIt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['status' => 'success', 'data' => $row], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $warehouse_id = isset($_GET['warehouse_id']) && $_GET['warehouse_id'] !== '' ? (int)$_GET['warehouse_id'] : 0;
        $where = $warehouse_id > 0 ? "WHERE r.warehouse_id = ?" : "";
        $params = $warehouse_id > 0 ? [$warehouse_id] : [];

        $st = $pdo2->prepare("
            SELECT
                r.*,
                w.name AS warehouse_name,
                w.code AS warehouse_code,
                COUNT(ri.id) AS item_count,
                COALESCE(SUM(ri.qty), 0) AS total_qty,
                COALESCE(SUM(ri.qty * ri.unit_cost), 0) AS total_value
            FROM inv_returns r
            LEFT JOIN inv_warehouses w ON w.id = r.warehouse_id
            LEFT JOIN inv_return_items ri ON ri.return_id = r.id
            $where
            GROUP BY r.id
            ORDER BY r.return_date DESC, r.id DESC
            LIMIT 200
        ");
        $st->execute($params);
        echo json_encode(['status' => 'success', 'data' => $st->fetchAll(PDO::FETCH_ASSOC)], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST') {
        $data = json_decode(file_get_contents('php://input') ?: '[]', true) ?: [];
        $warehouse_id = (int)($data['warehouse_id'] ?? 0);
        $return_date = trim((string)($data['return_date'] ?? date('Y-m-d')));
        $return_from = trim((string)($data['return_from'] ?? ''));
        $reason = trim((string)($data['reason'] ?? ''));
        $user_name = trim((string)($data['user_name'] ?? 'System'));
        $items = $data['items'] ?? [];

        if (!$warehouse_id || empty($items)) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'กรุณาเลือกคลังและเพิ่มรายการวัสดุที่รับคืนอย่างน้อย 1 รายการ'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if ($return_from === '') {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'กรุณาระบุหน่วยงานที่คืน'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // Normalize return_date
        $ts = strtotime($return_date);
        $return_date_sql = $ts ? date('Y-m-d H:i:s', $ts) : date('Y-m-d H:i:s');
        $return_no = 'RT-' . date('ymdHis') . '-' . rand(10, 99);

        $pdo2->beginTransaction();

        $stInsHead = $pdo2->prepare("
            INSERT INTO inv_returns (return_no, return_date, warehouse_id, return_from, reason, user_name, status)
            VALUES (?, ?, ?, ?, ?, ?, 'COMPLETED')
        ");
        $stInsHead->execute([$return_no, $return_date_sql, $warehouse_id, $return_from, $reason, $user_name]);
        $return_id = (int)$pdo2->lastInsertId();

        $stInsItem = $pdo2->prepare("
            INSERT INTO inv_return_items (return_id, item_id, lot_number, expiry_date, qty, unit_cost)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stFindLot = $pdo2->prepare("
            SELECT id, balance_qty FROM inv_stock_lots
            WHERE item_id = ? AND warehouse_id = ? AND COALESCE(lot_number, '') = ?
            LIMIT 1 FOR UPDATE
        ");
        $stUpdLot = $pdo2->prepare("
            UPDATE inv_stock_lots
            SET balance_qty = balance_qty + ?, receive_qty = receive_qty + ?
            WHERE id = ?
        ");
        $stInsLot = $pdo2->prepare("
            INSERT INTO inv_stock_lots (item_id, warehouse_id, lot_number, expiry_date, unit_cost, receive_qty, balance_qty)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stGetBal = $pdo2->prepare("SELECT balance_qty FROM inv_stock_balances WHERE warehouse_id = ? AND item_id = ? LIMIT 1 FOR UPDATE");
        $stUpdBal = $pdo2->prepare("UPDATE inv_stock_balances SET balance_qty = balance_qty + ? WHERE warehouse_id = ? AND item_id = ?");
        $stInsBal = $pdo2->prepare("INSERT INTO inv_stock_balances (warehouse_id, item_id, balance_qty) VALUES (?, ?, ?)");
        $stInsTx = $pdo2->prepare("
            INSERT INTO inv_stock_transactions
            (warehouse_id, item_id, lot_id, document_type, document_id, transaction_type, qty_in, unit_cost, balance_qty, transaction_date, user_name, remark)
            VALUES (?, ?, ?, 'RETURN', ?, 'IN', ?, ?, ?, ?, ?, ?)
        ");

        $totalValue = 0.0;
        foreach ($items as $it) {
            $item_id = (int)($it['item_id'] ?? 0);
            $qty = (float)($it['qty'] ?? 0);
            if ($item_id <= 0 || $qty <= 0) continue;

            $lot_number = trim((string)($it['lot_number'] ?? ''));
            $expiry_date = !empty($it['expiry_date']) ? trim((string)$it['expiry_date']) : null;
            $unit_cost = (float)($it['unit_cost'] ?? 0);
            $totalValue += ($qty * $unit_cost);

            $stInsItem->execute([$return_id, $item_id, $lot_number, $expiry_date, $qty, $unit_cost]);

            $stFindLot->execute([$item_id, $warehouse_id, $lot_number]);
            $existingLot = $stFindLot->fetch(PDO::FETCH_ASSOC);
            if ($existingLot) {
                $lot_id = (int)$existingLot['id'];
                $stUpdLot->execute([$qty, $qty, $lot_id]);
            } else {
                $stInsLot->execute([$item_id, $warehouse_id, $lot_number !== '' ? $lot_number : 'RETURN', $expiry_date, $unit_cost, $qty, $qty]);
                $lot_id = (int)$pdo2->lastInsertId();
            }

            $stGetBal->execute([$warehouse_id, $item_id]);
            $balRow = $stGetBal->fetch(PDO::FETCH_ASSOC);
            if ($balRow) {
                $stUpdBal->execute([$qty, $warehouse_id, $item_id]);
                $newBal = (float)$balRow['balance_qty'] + $qty;
            } else {
                $stInsBal->execute([$warehouse_id, $item_id, $qty]);
                $newBal = $qty;
            }

            $remark = 'รับคืนจาก ' . $return_from . ($reason ? ' (' . $reason . ')' : '');
            $stInsTx->execute([$warehouse_id, $item_id, $lot_id, $return_id, $qty, $unit_cost, $newBal, $return_date_sql, $user_name, $remark]);
        }

        $pdo2->commit();

        recordInvActivityLog($pdo2, [
            'warehouse_id' => $warehouse_id,
            'user_fullname' => $user_name,
            'page_code' => 'return',
            'page_name' => 'คืนวัสดุเข้าคลัง',
            'action' => 'RETURN_IN',
            'target_type' => 'return',
            'target_id' => (string)$return_id,
            'details' => "บันทึกรับคืนวัสดุ {$return_no} จาก {$return_from} จำนวน " . count($items) . " รายการ (มูลค่า " . number_format($totalValue, 2) . " บาท)",
            'meta' => ['return_no' => $return_no, 'return_from' => $return_from, 'total_value' => $totalValue]
        ], $pdo3 ?? null);

        echo json_encode([
            'status' => 'success',
            'return_id' => $return_id,
            'return_no' => $return_no,
            'message' => "บันทึกรับคืน {$return_no} และคืนสต๊อกเรียบร้อยแล้ว"
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo2->inTransaction()) {
        $pdo2->rollBack();
    }
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
