<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../cors.php';

header("Content-Type: application/json; charset=utf-8");

if (!isset($pdo2)) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection missing.']);
    exit;
}

try {
    $warehouse_id = isset($_GET['warehouse_id']) && $_GET['warehouse_id'] !== '' ? (int)$_GET['warehouse_id'] : null;
    $user_id = isset($_GET['user_id']) ? $_GET['user_id'] : '';
    $is_admin = isset($_GET['is_admin']) ? (int)$_GET['is_admin'] : 0;

    // 1. Warehouses list based on permissions
    if ($user_id !== '' && !$is_admin) {
        $stmtWh = $pdo2->prepare("
            SELECT w.id, w.code, w.name, uw.access_level 
            FROM inv_warehouses w
            JOIN inv_user_warehouses uw ON w.id = uw.warehouse_id
            WHERE uw.user_id = ? AND w.active = 1
            ORDER BY w.code ASC
        ");
        $stmtWh->execute([$user_id]);
        $warehouses = $stmtWh->fetchAll(PDO::FETCH_ASSOC);

        // If warehouse_id not in permitted warehouses, pick the first permitted warehouse
        $permittedIds = array_map(function($w) { return (int)$w['id']; }, $warehouses);
        if ($warehouse_id !== null && !in_array($warehouse_id, $permittedIds)) {
            $warehouse_id = !empty($permittedIds) ? $permittedIds[0] : -1;
        } elseif ($warehouse_id === null && !empty($permittedIds)) {
            // Non-admin default to their first warehouse instead of seeing all warehouses
            $warehouse_id = $permittedIds[0];
        }
    } else {
        $stmtWh = $pdo2->query("SELECT id, code, name, 'ADMIN' as access_level FROM inv_warehouses WHERE active = 1 ORDER BY code ASC");
        $warehouses = $stmtWh->fetchAll(PDO::FETCH_ASSOC);
    }

    // 2. Metrics calculation
    $whBalWhere = $warehouse_id ? "WHERE b.warehouse_id = " . $warehouse_id : "";
    $whTxWhere = $warehouse_id ? "AND t.warehouse_id = " . $warehouse_id : "";

    // Total Stock Balance & Value (use actual remaining lot cost first, falling back to item price)
    $sqlBal = "
        SELECT 
            COALESCE(SUM(b.balance_qty), 0) as total_balance_qty,
            COUNT(DISTINCT CASE WHEN b.balance_qty > 0 THEN b.item_id END) as active_items_count
        FROM inv_stock_balances b
        JOIN inv_items i ON b.item_id = i.id
        $whBalWhere
    ";
    $balRow = $pdo2->query($sqlBal)->fetch(PDO::FETCH_ASSOC);

    $whLotWhere = $warehouse_id ? "WHERE l.warehouse_id = " . $warehouse_id : "";
    $sqlLotVal = "
        SELECT COALESCE(SUM(
            l.balance_qty * COALESCE(
                (SELECT SUM(ri.total_price) / NULLIF(SUM(ri.qty), 0)
                 FROM inv_receipt_items ri
                 JOIN inv_receipts r ON r.id = ri.receipt_id
                 WHERE ri.item_id = l.item_id
                   AND r.warehouse_id = l.warehouse_id
                   AND COALESCE(ri.lot_number, '') = COALESCE(l.lot_number, '')
                   AND ri.qty > 0
                   AND ri.total_price > 0),
                NULLIF(l.unit_cost, 0),
                NULLIF(i.last_purchase_price, 0),
                NULLIF(i.standard_price, 0),
                0
            )
        ), 0)
        FROM inv_stock_lots l
        JOIN inv_items i ON l.item_id = i.id
        $whLotWhere
    ";
    $balRow['total_value'] = round((float)$pdo2->query($sqlLotVal)->fetchColumn(), 2);

    // Total IN and Total OUT from transactions
    $sqlTx = "
        SELECT 
            COALESCE(SUM(CASE WHEN t.transaction_type = 'IN' THEN t.qty_in ELSE 0 END), 0) as total_in_qty,
            COALESCE(SUM(CASE WHEN t.transaction_type = 'OUT' THEN t.qty_out ELSE 0 END), 0) as total_out_qty,
            COUNT(CASE WHEN t.transaction_type = 'IN' THEN 1 END) as in_tx_count,
            COUNT(CASE WHEN t.transaction_type = 'OUT' THEN 1 END) as out_tx_count
        FROM inv_stock_transactions t
        WHERE 1=1 $whTxWhere
    ";
    $txRow = $pdo2->query($sqlTx)->fetch(PDO::FETCH_ASSOC);

    // Total registered items for this warehouse
    $whItemWhere = $warehouse_id ? " AND warehouse_id = " . (int)$warehouse_id : "";
    $totalItems = (int)$pdo2->query("SELECT COUNT(*) FROM inv_items WHERE active = 1 $whItemWhere")->fetchColumn();

    // Requisitions count (PENDING)
    $whReqWhere = $warehouse_id ? " AND warehouse_id = " . (int)$warehouse_id : "";
    $pendingReqsCount = 0;
    try {
        $pendingReqsCount = (int)$pdo2->query("SELECT COUNT(*) FROM inv_requisitions WHERE status = 'PENDING' $whReqWhere")->fetchColumn();
    } catch (Exception $e) {
        $pendingReqsCount = 0;
    }

    // 3. Low stock items (on_hand <= minimum_stock)
    $whOnHandSub = $warehouse_id 
        ? "COALESCE((SELECT SUM(b.balance_qty) FROM inv_stock_balances b WHERE b.item_id = i.id AND b.warehouse_id = $warehouse_id), 0)"
        : "COALESCE((SELECT SUM(b.balance_qty) FROM inv_stock_balances b WHERE b.item_id = i.id), 0)";

    $whLowItemFilter = $warehouse_id ? " AND i.warehouse_id = " . (int)$warehouse_id : "";

    $sqlLow = "
        SELECT 
            i.id,
            i.item_code,
            i.item_name,
            i.warehouse_id,
            w.code as warehouse_code,
            w.name as warehouse_name,
            COALESCE(c.name, 'ทั่วไป') as category_name,
            COALESCE(u.name, 'ชิ้น') as unit_name,
            COALESCE(i.minimum_stock, 5) as minimum_stock,
            COALESCE(i.reorder_point, 10) as reorder_point,
            COALESCE(NULLIF(i.standard_price, 0), NULLIF(i.last_purchase_price, 0), 0) as price,
            $whOnHandSub as on_hand
        FROM inv_items i
        LEFT JOIN inv_warehouses w ON i.warehouse_id = w.id
        LEFT JOIN inv_categories c ON i.category_id = c.id
        LEFT JOIN inv_units u ON i.unit_id = u.id
        WHERE i.active = 1 $whLowItemFilter
        HAVING on_hand <= GREATEST(minimum_stock, reorder_point)
        ORDER BY (on_hand - GREATEST(minimum_stock, reorder_point)) ASC, on_hand ASC
    ";
    $stmtLow = $pdo2->query($sqlLow);
    $lowStockItems = [];
    while ($r = $stmtLow->fetch(PDO::FETCH_ASSOC)) {
        $threshold = max((float)$r['minimum_stock'], (float)$r['reorder_point']);
        $needed = ($threshold > $r['on_hand']) ? ($threshold * 2 - $r['on_hand']) : 10;
        if ($needed <= 0) $needed = 1;

        $statusType = 'DANGER';
        $statusText = 'สินค้าหมด (0 ' . $r['unit_name'] . ')';
        if ($r['on_hand'] > 0) {
            $statusType = 'WARNING';
            $statusText = 'ต่ำกว่าเกณฑ์ขั้นต่ำ';
        }

        $lowStockItems[] = [
            'id' => (int)$r['id'],
            'item_code' => $r['item_code'],
            'item_name' => $r['item_name'],
            'warehouse_id' => $r['warehouse_id'] ? (int)$r['warehouse_id'] : null,
            'warehouse_code' => $r['warehouse_code'] ?? '',
            'warehouse_name' => $r['warehouse_name'] ?? '',
            'category_name' => $r['category_name'],
            'unit_name' => $r['unit_name'],
            'minimum_stock' => (float)$r['minimum_stock'],
            'reorder_point' => (float)$r['reorder_point'],
            'price' => (float)$r['price'],
            'on_hand' => (float)$r['on_hand'],
            'suggested_qty' => (float)$needed,
            'status_type' => $statusType,
            'status_text' => $statusText
        ];
    }

    // 4. Monthly Trend Data (Last 12 Months)
    $sqlMonthly = "
        SELECT 
            DATE_FORMAT(t.transaction_date, '%Y-%m') as month_key,
            SUM(CASE WHEN t.transaction_type = 'IN' THEN t.qty_in ELSE 0 END) as qty_in,
            SUM(CASE WHEN t.transaction_type = 'OUT' THEN t.qty_out ELSE 0 END) as qty_out
        FROM inv_stock_transactions t
        WHERE t.transaction_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
        $whTxWhere
        GROUP BY month_key
        ORDER BY month_key ASC
    ";
    $stmtMonthly = $pdo2->query($sqlMonthly);
    $monthlyRows = $stmtMonthly->fetchAll(PDO::FETCH_ASSOC);

    $thaiMonths = [
        '01' => 'ม.ค.', '02' => 'ก.พ.', '03' => 'มี.ค.', '04' => 'เม.ย.',
        '05' => 'พ.ค.', '06' => 'มิ.ย.', '07' => 'ก.ค.', '08' => 'ส.ค.',
        '09' => 'ก.ย.', '10' => 'ต.ค.', '11' => 'พ.ย.', '12' => 'ธ.ค.'
    ];

    $monthlyTrends = [];
    foreach ($monthlyRows as $m) {
        $parts = explode('-', $m['month_key']);
        $yearTh = isset($parts[0]) ? substr((string)((int)$parts[0] + 543), -2) : '';
        $monthName = isset($parts[1]) && isset($thaiMonths[$parts[1]]) ? $thaiMonths[$parts[1]] : $m['month_key'];
        $label = $monthName . ' ' . $yearTh;

        $monthlyTrends[] = [
            'month_key' => $m['month_key'],
            'label' => $label,
            'qty_in' => (float)$m['qty_in'],
            'qty_out' => (float)$m['qty_out']
        ];
    }

    // 5. Category Distribution
    $whCatCond = $warehouse_id ? "WHERE (c.warehouse_id = $warehouse_id OR c.warehouse_id IS NULL)" : "";
    $whBalJoinCond = $warehouse_id ? "AND b.warehouse_id = $warehouse_id" : "";
    $sqlCat = "
        SELECT 
            COALESCE(c.name, 'ทั่วไป') as category_name,
            COUNT(DISTINCT i.id) as item_count,
            COALESCE(SUM(b.balance_qty), 0) as total_qty,
            COALESCE(SUM(b.balance_qty * COALESCE(NULLIF(i.standard_price, 0), NULLIF(i.last_purchase_price, 0), 0)), 0) as total_value
        FROM inv_categories c
        LEFT JOIN inv_items i ON i.category_id = c.id AND i.active = 1 " . ($warehouse_id ? "AND i.warehouse_id = $warehouse_id" : "") . "
        LEFT JOIN inv_stock_balances b ON b.item_id = i.id $whBalJoinCond
        $whCatCond
        GROUP BY c.id, c.name
        ORDER BY total_qty DESC, total_value DESC
    ";
    $stmtCat = $pdo2->query($sqlCat);
    $categoryDistribution = [];
    while ($c = $stmtCat->fetch(PDO::FETCH_ASSOC)) {
        if ($c['item_count'] > 0 || $c['total_qty'] > 0) {
            $categoryDistribution[] = [
                'name' => $c['category_name'],
                'item_count' => (int)$c['item_count'],
                'total_qty' => (float)$c['total_qty'],
                'total_value' => (float)$c['total_value']
            ];
        }
    }

    // 6. Per-warehouse breakdown when viewing All Warehouses
    $warehouseBreakdown = [];
    if ($warehouse_id === null && !empty($warehouses)) {
        $balByWh = [];
        $stmtBalWh = $pdo2->query("
            SELECT 
                b.warehouse_id,
                COALESCE(SUM(b.balance_qty), 0) as total_balance_qty,
                COUNT(DISTINCT CASE WHEN b.balance_qty > 0 THEN b.item_id END) as active_items_count
            FROM inv_stock_balances b
            JOIN inv_items i ON b.item_id = i.id
            GROUP BY b.warehouse_id
        ");
        while ($row = $stmtBalWh->fetch(PDO::FETCH_ASSOC)) {
            $row['total_value'] = 0;
            $balByWh[(int)$row['warehouse_id']] = $row;
        }
        $stmtValWh = $pdo2->query("
            SELECT 
                l.warehouse_id,
                COALESCE(SUM(
                    l.balance_qty * COALESCE(
                        (SELECT SUM(ri.total_price) / NULLIF(SUM(ri.qty), 0)
                         FROM inv_receipt_items ri
                         JOIN inv_receipts r ON r.id = ri.receipt_id
                         WHERE ri.item_id = l.item_id
                           AND r.warehouse_id = l.warehouse_id
                           AND COALESCE(ri.lot_number, '') = COALESCE(l.lot_number, '')
                           AND ri.qty > 0
                           AND ri.total_price > 0),
                        NULLIF(l.unit_cost, 0),
                        NULLIF(i.last_purchase_price, 0),
                        NULLIF(i.standard_price, 0),
                        0
                    )
                ), 0) as total_value
            FROM inv_stock_lots l
            JOIN inv_items i ON l.item_id = i.id
            GROUP BY l.warehouse_id
        ");
        while ($vrow = $stmtValWh->fetch(PDO::FETCH_ASSOC)) {
            $wid = (int)$vrow['warehouse_id'];
            if (!isset($balByWh[$wid])) {
                $balByWh[$wid] = ['warehouse_id' => $wid, 'total_balance_qty' => 0, 'active_items_count' => 0, 'total_value' => 0];
            }
            $balByWh[$wid]['total_value'] = round((float)$vrow['total_value'], 2);
        }

        $txByWh = [];
        $stmtTxWh = $pdo2->query("
            SELECT 
                t.warehouse_id,
                COALESCE(SUM(CASE WHEN t.transaction_type = 'IN' THEN t.qty_in ELSE 0 END), 0) as total_in_qty,
                COALESCE(SUM(CASE WHEN t.transaction_type = 'OUT' THEN t.qty_out ELSE 0 END), 0) as total_out_qty,
                COUNT(CASE WHEN t.transaction_type = 'IN' THEN 1 END) as in_tx_count,
                COUNT(CASE WHEN t.transaction_type = 'OUT' THEN 1 END) as out_tx_count
            FROM inv_stock_transactions t
            GROUP BY t.warehouse_id
        ");
        while ($row = $stmtTxWh->fetch(PDO::FETCH_ASSOC)) {
            $txByWh[(int)$row['warehouse_id']] = $row;
        }

        $itemsByWh = [];
        $stmtItemsWh = $pdo2->query("
            SELECT warehouse_id, COUNT(*) as total_items_count
            FROM inv_items
            WHERE active = 1
            GROUP BY warehouse_id
        ");
        while ($row = $stmtItemsWh->fetch(PDO::FETCH_ASSOC)) {
            $itemsByWh[(int)$row['warehouse_id']] = (int)$row['total_items_count'];
        }

        $reqByWh = [];
        try {
            $stmtReqWh = $pdo2->query("
                SELECT warehouse_id, COUNT(*) as pending_count
                FROM inv_requisitions
                WHERE status = 'PENDING'
                GROUP BY warehouse_id
            ");
            while ($row = $stmtReqWh->fetch(PDO::FETCH_ASSOC)) {
                $reqByWh[(int)$row['warehouse_id']] = (int)$row['pending_count'];
            }
        } catch (Exception $e) {
            $reqByWh = [];
        }

        $lowByWh = [];
        $stmtLowWh = $pdo2->query("
            SELECT warehouse_id, COUNT(*) as low_count FROM (
                SELECT 
                    i.id,
                    i.warehouse_id,
                    COALESCE(i.minimum_stock, 5) as minimum_stock,
                    COALESCE(SUM(b.balance_qty), 0) as on_hand
                FROM inv_items i
                LEFT JOIN inv_stock_balances b ON b.item_id = i.id AND b.warehouse_id = i.warehouse_id
                WHERE i.active = 1
                GROUP BY i.id, i.warehouse_id, i.minimum_stock
                HAVING on_hand <= minimum_stock
            ) sub
            GROUP BY warehouse_id
        ");
        while ($row = $stmtLowWh->fetch(PDO::FETCH_ASSOC)) {
            $lowByWh[(int)$row['warehouse_id']] = (int)$row['low_count'];
        }

        foreach ($warehouses as $wh) {
            $wid = (int)$wh['id'];
            $b = $balByWh[$wid] ?? [];
            $t = $txByWh[$wid] ?? [];
            $warehouseBreakdown[] = [
                'id' => $wid,
                'code' => $wh['code'],
                'name' => $wh['name'],
                'access_level' => $wh['access_level'] ?? 'ADMIN',
                'total_value' => (float)($b['total_value'] ?? 0),
                'total_balance_qty' => (float)($b['total_balance_qty'] ?? 0),
                'active_items_count' => (int)($b['active_items_count'] ?? 0),
                'total_items_count' => (int)($itemsByWh[$wid] ?? 0),
                'total_in_qty' => (float)($t['total_in_qty'] ?? 0),
                'total_out_qty' => (float)($t['total_out_qty'] ?? 0),
                'in_tx_count' => (int)($t['in_tx_count'] ?? 0),
                'out_tx_count' => (int)($t['out_tx_count'] ?? 0),
                'pending_requisitions_count' => (int)($reqByWh[$wid] ?? 0),
                'low_stock_count' => (int)($lowByWh[$wid] ?? 0)
            ];
        }
    }

    // 7. Expiring soon / expired lots (within 180 days)
    $whExpFilter = $warehouse_id ? "AND l.warehouse_id = " . (int)$warehouse_id : "";
    $sqlExp = "
        SELECT
            l.id AS lot_id,
            l.item_id,
            i.item_code,
            i.item_name,
            COALESCE(c.name, 'ทั่วไป') AS category_name,
            COALESCE(u.name, 'หน่วย') AS unit_name,
            l.lot_number,
            l.expiry_date,
            DATEDIFF(l.expiry_date, CURDATE()) AS days_remaining,
            l.balance_qty,
            l.unit_cost
        FROM inv_stock_lots l
        JOIN inv_items i ON i.id = l.item_id
        LEFT JOIN inv_categories c ON c.id = i.category_id
        LEFT JOIN inv_units u ON u.id = i.unit_id
        WHERE l.balance_qty > 0
          AND l.expiry_date IS NOT NULL
          AND DATEDIFF(l.expiry_date, CURDATE()) <= 180
          $whExpFilter
        ORDER BY l.expiry_date ASC, l.id ASC
    ";
    $expiringItems = $pdo2->query($sqlExp)->fetchAll(PDO::FETCH_ASSOC);
    $expiredCount = 0;
    $expiring90Count = 0;
    foreach ($expiringItems as &$ex) {
        $dLeft = (int)$ex['days_remaining'];
        $ex['days_remaining'] = $dLeft;
        $ex['balance_qty'] = (float)$ex['balance_qty'];
        $ex['unit_cost'] = (float)$ex['unit_cost'];
        if ($dLeft < 0) {
            $expiredCount++;
        } elseif ($dLeft <= 90) {
            $expiring90Count++;
        }
    }
    unset($ex);

    echo json_encode([
        'status' => 'success',
        'data' => [
            'metrics' => [
                'total_value' => (float)($balRow['total_value'] ?? 0),
                'total_balance_qty' => (float)($balRow['total_balance_qty'] ?? 0),
                'active_items_count' => (int)($balRow['active_items_count'] ?? 0),
                'total_items_count' => $totalItems,
                'total_in_qty' => (float)($txRow['total_in_qty'] ?? 0),
                'total_out_qty' => (float)($txRow['total_out_qty'] ?? 0),
                'in_tx_count' => (int)($txRow['in_tx_count'] ?? 0),
                'out_tx_count' => (int)($txRow['out_tx_count'] ?? 0),
                'low_stock_count' => count($lowStockItems),
                'expired_count' => $expiredCount,
                'expiring_90_count' => $expiring90Count,
                'pending_requisitions_count' => $pendingReqsCount
            ],
            'low_stock_items' => $lowStockItems,
            'expiring_items' => $expiringItems,
            'monthly_trends' => $monthlyTrends,
            'category_distribution' => $categoryDistribution,
            'warehouses' => $warehouses,
            'warehouse_breakdown' => $warehouseBreakdown
        ]
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
