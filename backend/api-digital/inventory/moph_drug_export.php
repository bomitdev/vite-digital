<?php
/**
 * MOPH DRUG API / DMSIC 5-File Export Endpoint
 * Generates the 5 standardized datasets for Ministry of Public Health:
 * 1. Druglist     (Sheet: 1DrugList)
 * 2. Inventory    (Sheet: Moph03Inventory)
 * 3. Purchaseplan (Sheet: BuyplanQry)
 * 4. Distribution (Sheet: Moph02DispNoTPU)
 * 5. Receipt      (Sheet: Moph01Purchase)
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../cors.php';

header("Content-Type: application/json; charset=utf-8");

if (!isset($pdo2)) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection missing.'], JSON_UNESCAPED_UNICODE);
    exit;
}

function mapDisDeptGroup(string $deptName): int
{
    $d = mb_strtolower(trim($deptName));
    if ($d === '') {
        return 4;
    }
    if (str_contains($d, 'ฉุกเฉิน') || preg_match('/\ber\b/i', $d) || str_contains($d, 'อุบัติเหตุ')) {
        return 3;
    }
    if (str_contains($d, 'ผู้ป่วยใน') || str_contains($d, 'ipd') || str_contains($d, 'ตึก') || str_contains($d, 'คลอด') || str_contains($d, 'icu')) {
        return 2;
    }
    if (str_contains($d, 'ผู้ป่วยนอก') || str_contains($d, 'opd') || str_contains($d, 'ตรวจโรค') || str_contains($d, 'เภสัช') || str_contains($d, 'จ่ายยา')) {
        return 4;
    }
    if (str_contains($d, 'lab') || str_contains($d, 'รังสี') || str_contains($d, 'x-ray') || str_contains($d, 'ชันสูตร')) {
        return 5;
    }
    return 6;
}

function resolveBuyMethodCode(?string $nameOrCode): string
{
    $s = trim((string)$nameOrCode);
    if ($s === '') {
        return '30';
    }
    if (preg_match('/^\d+$/', $s)) {
        return $s;
    }
    $lower = mb_strtolower($s);
    if (str_contains($lower, 'สปสช') || str_contains($lower, 'สนับสนุน') || str_contains($lower, 'บริจาค')) {
        return '95';
    }
    if (str_contains($lower, 'e-bidding') || str_contains($lower, 'ประกวด')) {
        return '16';
    }
    return '30'; // เฉพาะเจาะจง
}

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $input = [];
    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input') ?: '[]', true) ?: [];
    }

    $action = $input['action'] ?? ($_GET['action'] ?? 'fetch');

    // Save HOSP_CODE preference
    if ($action === 'save_hosp_code') {
        $hospCode = strtoupper(trim((string)($input['hosp_code'] ?? 'EA0010985')));
        if ($hospCode === '') {
            $hospCode = 'EA0010985';
        }
        $st = $pdo2->prepare("
            INSERT INTO mt_global_settings (key_name, setting_value)
            VALUES ('moph_hosp_code', ?)
            ON DUPLICATE KEY UPDATE setting_value = ?
        ");
        $st->execute([$hospCode, $hospCode]);
        echo json_encode(['status' => 'success', 'hosp_code' => $hospCode], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Load saved HOSP_CODE
    $savedHospCode = 'EA0010985';
    try {
        $stH = $pdo2->query("SELECT setting_value FROM mt_global_settings WHERE key_name = 'moph_hosp_code' LIMIT 1");
        $val = $stH ? $stH->fetchColumn() : false;
        if ($val) {
            $savedHospCode = trim((string)$val);
        }
    } catch (Throwable $e) {
        // ignore
    }

    $hospCode = strtoupper(trim((string)($_GET['hosp_code'] ?? $input['hosp_code'] ?? $savedHospCode)));
    if ($hospCode === '') {
        $hospCode = $savedHospCode;
    }

    $warehouseId = isset($_GET['warehouse_id']) && $_GET['warehouse_id'] !== ''
        ? (int)$_GET['warehouse_id']
        : 2; // Default คลังยา

    $monthStr = trim((string)($_GET['month'] ?? date('Y-m'))); // YYYY-MM (CE)
    if (!preg_match('/^\d{4}-\d{2}$/', $monthStr)) {
        $monthStr = date('Y-m');
    }
    $periodRpt = str_replace('-', '', $monthStr); // YYYYMM
    $yearCe = (int)substr($monthStr, 0, 4);
    $monthNum = (int)substr($monthStr, 5, 2);
    // Thai fiscal year in CE (e.g., Oct 2026 -> 2027, Nov 2026 -> 2027, Jan 2026 -> 2026)
    $fiscalYearCe = ($monthNum >= 10) ? ($yearCe + 1) : $yearCe;
    $dateSend = gmdate('Y-m-d\TH:i:s') . '.000Z';
    $todayDate = date('Y-m-d');

    // =========================================================================
    // 1. DRUGLIST (Sheet: 1DrugList)
    // =========================================================================
    $stDrug = $pdo2->prepare("
        SELECT
            i.id,
            i.item_code,
            i.item_name,
            i.item_name_en,
            i.strength,
            i.tmt_gpu,
            i.barcode,
            i.ed_sub_list,
            COALESCE(NULLIF(TRIM(ed.code), ''), NULLIF(TRIM(i.ed_sub_list), ''), 'E') AS nlem_code,
            COALESCE(NULLIF(TRIM(pc.code), ''), '1') AS product_cat_code,
            COALESCE(NULLIF(TRIM(i.std_unit_en), ''), NULLIF(TRIM(u.name), ''), 'TABLET') AS base_unit,
            i.active,
            DATE(COALESCE(i.updated_at, i.created_at, NOW())) AS date_status,
            i.packing_size,
            COALESCE(NULLIF(i.last_purchase_price, 0), i.standard_price, 0) AS unit_cost,
            i.reorder_point,
            i.send_moph
        FROM inv_items i
        LEFT JOIN inv_ed_lists ed ON ed.id = i.ed_list_id
        LEFT JOIN inv_product_categories pc ON pc.id = i.product_cat_id
        LEFT JOIN inv_units u ON u.id = i.unit_id
        WHERE i.warehouse_id = ?
          AND (i.send_moph IS NULL OR i.send_moph = 1)
        ORDER BY i.item_code ASC
    ");
    $stDrug->execute([$warehouseId]);
    $drugItems = $stDrug->fetchAll(PDO::FETCH_ASSOC);

    $druglistRows = [];
    $warnDrugNoGpu = 0;
    foreach ($drugItems as $d) {
        $gpuid = trim((string)($d['tmt_gpu'] ?? ''));
        if ($gpuid === '') {
            $gpuid = '99';
            $warnDrugNoGpu++;
        }
        $nlem = strtoupper(trim((string)$d['nlem_code']));
        if (!in_array($nlem, ['E', 'N'], true)) {
            $nlem = str_starts_with($nlem, 'N') ? 'N' : 'E';
        }
        $druglistRows[] = [
            'HOSP_CODE' => $hospCode,
            'WORKING_CODE' => $d['item_code'],
            'GENERIC_NAME' => trim((string)($d['item_name_en'] ?: $d['item_name'])),
            'GPUID' => $gpuid,
            'NLEM' => $nlem,
            'PRODUCT_CAT' => $d['product_cat_code'],
            'BASE_UNIT' => $d['base_unit'],
            'STATUS' => ((int)$d['active'] === 1) ? 1 : 0,
            'Date_Status' => $d['date_status'] ?: $todayDate,
            'PERIOD_RPT' => $periodRpt,
            'DATE_SEND' => $dateSend,
        ];
    }

    // =========================================================================
    // 2. INVENTORY (Sheet: Moph03Inventory)
    // =========================================================================
    $stInv = $pdo2->prepare("
        SELECT
            l.id AS lot_id,
            i.item_code,
            i.item_name,
            i.item_name_en,
            COALESCE(NULLIF(TRIM(i.barcode), ''), NULLIF(TRIM(i.tmt_gpu), ''), '99') AS tpuid,
            COALESCE(v.vendor_name, '-') AS vendor_name,
            COALESCE(v.tax_id, '') AS vendor_tax_id,
            l.balance_qty,
            COALESCE(NULLIF(i.packing_size, 0), 1) AS pack_size,
            COALESCE(NULLIF(TRIM(i.std_unit_en), ''), NULLIF(TRIM(u.name), ''), 'TABLET') AS base_unit,
            l.unit_cost,
            l.lot_number,
            l.expiry_date
        FROM inv_stock_lots l
        INNER JOIN inv_items i ON i.id = l.item_id
        LEFT JOIN inv_units u ON u.id = i.unit_id
        LEFT JOIN inv_receipt_items ri ON ri.id = (
            SELECT ri2.id
            FROM inv_receipt_items ri2
            INNER JOIN inv_receipts r2 ON r2.id = ri2.receipt_id
            WHERE ri2.item_id = l.item_id
              AND (ri2.lot_number = l.lot_number OR l.lot_number IS NULL)
              AND r2.warehouse_id = l.warehouse_id
            ORDER BY r2.receipt_date DESC, ri2.id DESC
            LIMIT 1
        )
        LEFT JOIN inv_receipts r ON r.id = ri.receipt_id
        LEFT JOIN inv_vendors v ON v.id = r.vendor_id
        WHERE l.warehouse_id = ?
          AND l.balance_qty > 0
          AND i.active = 1
          AND (i.send_moph IS NULL OR i.send_moph = 1)
        ORDER BY i.item_code ASC, l.expiry_date ASC
    ");
    $stInv->execute([$warehouseId]);
    $invRowsRaw = $stInv->fetchAll(PDO::FETCH_ASSOC);

    $inventoryRows = [];
    $warnInvNoTax = 0;
    foreach ($invRowsRaw as $r) {
        $qty = (float)$r['balance_qty'];
        $cost = (float)$r['unit_cost'];
        $taxId = trim((string)$r['vendor_tax_id']);
        if ($taxId === '') {
            $warnInvNoTax++;
        }
        $inventoryRows[] = [
            'HOSP_CODE' => $hospCode,
            'WORKING_CODE' => $r['item_code'],
            'TRADE_NAME' => $r['item_name'],
            'TPUID' => $r['tpuid'],
            'VENDOR_NAME' => $r['vendor_name'],
            'VENDOR_TAX_ID' => $taxId,
            'QTY_ONHAND' => round($qty, 2),
            'PACK_SIZE' => (int)$r['pack_size'],
            'BASE_UNIT' => $r['base_unit'],
            'PACK_COST' => round($cost, 2),
            'VALUE_ONHAND' => round($qty * $cost, 2),
            'LOT_NO' => $r['lot_number'] ?: '-',
            'EXPIRE_DATE' => $r['expiry_date'] ? substr((string)$r['expiry_date'], 0, 10) : '',
            'DATE_ONHAND' => $todayDate,
            'DATE_SEND' => $dateSend,
        ];
    }

    // =========================================================================
    // 3. PURCHASEPLAN (Sheet: BuyplanQry)
    // =========================================================================
    // 3 past Thai fiscal years ending before $fiscalYearCe
    $y1Start = sprintf('%04d-10-01', $fiscalYearCe - 2);
    $y1End   = sprintf('%04d-09-30', $fiscalYearCe - 1);
    $y2Start = sprintf('%04d-10-01', $fiscalYearCe - 3);
    $y2End   = sprintf('%04d-09-30', $fiscalYearCe - 2);
    $y3Start = sprintf('%04d-10-01', $fiscalYearCe - 4);
    $y3End   = sprintf('%04d-09-30', $fiscalYearCe - 3);

    $stUsage = $pdo2->prepare("
        SELECT
            item_id,
            SUM(CASE WHEN transaction_date BETWEEN ? AND ? THEN qty_out ELSE 0 END) AS y3,
            SUM(CASE WHEN transaction_date BETWEEN ? AND ? THEN qty_out ELSE 0 END) AS y2,
            SUM(CASE WHEN transaction_date BETWEEN ? AND ? THEN qty_out ELSE 0 END) AS y1
        FROM inv_stock_transactions
        WHERE warehouse_id = ?
          AND transaction_type = 'OUT'
          AND transaction_date >= ?
        GROUP BY item_id
    ");
    $stUsage->execute([$y3Start, $y3End, $y2Start, $y2End, $y1Start, $y1End, $warehouseId, $y3Start]);
    $usageByItem = [];
    foreach ($stUsage->fetchAll(PDO::FETCH_ASSOC) as $u) {
        $usageByItem[(int)$u['item_id']] = [
            'y3' => (float)$u['y3'],
            'y2' => (float)$u['y2'],
            'y1' => (float)$u['y1'],
        ];
    }

    $purchaseplanRows = [];
    foreach ($drugItems as $d) {
        if ((int)$d['active'] !== 1) {
            continue;
        }
        $iid = (int)$d['id'];
        $u = $usageByItem[$iid] ?? ['y3' => 0, 'y2' => 0, 'y1' => 0];
        $thisYearQty = $u['y1'] > 0 ? $u['y1'] : ((float)$d['reorder_point'] * 12);
        $packCost = (float)$d['unit_cost'];
        $valThisYear = round($thisYearQty * $packCost, 2);
        $qtrVal = round($valThisYear / 4.0, 2);

        $nlem = strtoupper(trim((string)$d['nlem_code']));
        if (!in_array($nlem, ['E', 'N'], true)) {
            $nlem = str_starts_with($nlem, 'N') ? 'N' : 'E';
        }

        $purchaseplanRows[] = [
            'HOSP_CODE' => $hospCode,
            'YEARBUDGET' => $fiscalYearCe,
            'WORKING_CODE' => $d['item_code'],
            'GENERIC_NAME' => trim((string)($d['item_name_en'] ?: $d['item_name'])),
            'GPUID' => trim((string)($d['tmt_gpu'] ?? '')) ?: '99',
            'NLEM' => $nlem,
            'QTY_USE_YEAR3' => round($u['y3'], 2),
            'QTY_USE_YEAR2' => round($u['y2'], 2),
            'QTY_USE_YEAR1' => round($u['y1'], 2),
            'QTY_THIS_YEAR' => round($thisYearQty, 2),
            'PACKSIZE' => (int)($d['packing_size'] ?: 1),
            'BASE_UNIT' => $d['base_unit'],
            'PACKCOST' => round($packCost, 2),
            'VALUE_THIS_YEAR' => $valThisYear,
            'QTY_PLAN_TRIMES1' => $qtrVal,
            'QTY_PLAN_TRIMES2' => $qtrVal,
            'QTY_PLAN_TRIMES3' => $qtrVal,
            'QTY_PLAN_TRIMES4' => $qtrVal,
            'PERIOD_RPT' => $periodRpt,
            'DATE_SEND' => $dateSend,
        ];
    }

    // =========================================================================
    // 4. DISTRIBUTION (Sheet: Moph02DispNoTPU)
    // =========================================================================
    $monthLike = $monthStr . '-%';
    $stDist = $pdo2->prepare("
        SELECT
            i.item_code,
            i.item_name,
            COALESCE(NULLIF(TRIM(i.barcode), ''), NULLIF(TRIM(i.tmt_gpu), ''), '99') AS tpuid,
            ii.qty,
            COALESCE(NULLIF(i.packing_size, 0), 1) AS pack_size,
            COALESCE(NULLIF(TRIM(i.std_unit_en), ''), NULLIF(TRIM(u.name), ''), 'TABLET') AS base_unit,
            ii.total_price,
            COALESCE(iss.department_name, '') AS department_name
        FROM inv_issue_items ii
        INNER JOIN inv_issues iss ON iss.id = ii.issue_id
        INNER JOIN inv_items i ON i.id = ii.item_id
        LEFT JOIN inv_units u ON u.id = i.unit_id
        WHERE iss.warehouse_id = ?
          AND iss.issue_date LIKE ?
          AND (iss.status IS NULL OR iss.status != 'CANCELLED')
          AND (i.send_moph IS NULL OR i.send_moph = 1)
        ORDER BY i.item_code ASC
    ");
    $stDist->execute([$warehouseId, $monthLike]);
    $distGrouped = [];
    foreach ($stDist->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $grp = mapDisDeptGroup((string)$row['department_name']);
        $key = $row['item_code'] . '|' . $grp;
        if (!isset($distGrouped[$key])) {
            $distGrouped[$key] = [
                'HOSPCODE' => $hospCode,
                'WORKING_CODE' => $row['item_code'],
                'TRADE_NAME' => $row['item_name'],
                'TPUID' => $row['tpuid'],
                'QTY_DIS' => 0.0,
                'PACK_SIZE' => (int)$row['pack_size'],
                'BASE_UNIT' => $row['base_unit'],
                'VALUE' => 0.0,
                'DIS_DEPT_GROUP' => $grp,
                'PERIOD_RPT' => $periodRpt,
                'DATE_SEND' => $dateSend,
            ];
        }
        $distGrouped[$key]['QTY_DIS'] += (float)$row['qty'];
        $distGrouped[$key]['VALUE'] += (float)$row['total_price'];
    }
    $distributionRows = array_values(array_map(function ($r) {
        $r['QTY_DIS'] = round($r['QTY_DIS'], 2);
        $r['VALUE'] = round($r['VALUE'], 2);
        return $r;
    }, $distGrouped));

    // =========================================================================
    // 5. RECEIPT (Sheet: Moph01Purchase)
    // =========================================================================
    $stRec = $pdo2->prepare("
        SELECT
            i.item_code,
            i.item_name,
            COALESCE(NULLIF(TRIM(i.barcode), ''), NULLIF(TRIM(i.tmt_gpu), ''), '99') AS tpu_id,
            COALESCE(v.vendor_name, '-') AS vendor_name,
            COALESCE(v.tax_id, '') AS vendor_tax_id,
            ri.qty,
            COALESCE(NULLIF(i.packing_size, 0), 1) AS pack_size,
            COALESCE(NULLIF(TRIM(i.std_unit_en), ''), NULLIF(TRIM(u.name), ''), 'TABLET') AS base_unit,
            ri.unit_cost,
            ri.total_price,
            ri.lot_number,
            ri.expiry_date,
            r.receipt_no,
            COALESCE(po.po_number, '') AS po_no,
            COALESCE(po.contract_no, '') AS cnt_no,
            DATE(r.receipt_date) AS date_rcv,
            COALESCE(po.buy_method, '30') AS buy_method
        FROM inv_receipt_items ri
        INNER JOIN inv_receipts r ON r.id = ri.receipt_id
        INNER JOIN inv_items i ON i.id = ri.item_id
        LEFT JOIN inv_units u ON u.id = i.unit_id
        LEFT JOIN inv_vendors v ON v.id = r.vendor_id
        LEFT JOIN inv_purchase_orders po ON po.id = r.po_id
        WHERE r.warehouse_id = ?
          AND r.receipt_date LIKE ?
          AND (r.status IS NULL OR r.status != 'CANCELLED')
          AND (i.send_moph IS NULL OR i.send_moph = 1)
        ORDER BY r.receipt_date ASC, r.id ASC
    ");
    $stRec->execute([$warehouseId, $monthLike]);
    $receiptRows = [];
    $warnRecNoTax = 0;
    foreach ($stRec->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $taxId = trim((string)$row['vendor_tax_id']);
        if ($taxId === '') {
            $warnRecNoTax++;
        }
        $buyMethodCode = resolveBuyMethodCode($row['buy_method']);
        $receiptRows[] = [
            'HOSP_CODE' => $hospCode,
            'WORKING_CODE' => $row['item_code'],
            'TRADE_NAME' => $row['item_name'],
            'TPU_ID' => $row['tpu_id'],
            'VENDOR_NAME' => $row['vendor_name'],
            'VENDOR_TAX_ID' => $taxId,
            'QTY_RECV' => round((float)$row['qty'], 2),
            'PACK_SIZE' => (int)$row['pack_size'],
            'BASE_UNIT' => $row['base_unit'],
            'PACK_COST' => round((float)$row['unit_cost'], 2),
            'TOTAL_VALUE' => round((float)$row['total_price'], 2),
            'LOT_NO' => $row['lot_number'] ?: '-',
            'EXPRIE_DATE' => $row['expiry_date'] ? substr((string)$row['expiry_date'], 0, 10) : '',
            'RCV_NO' => $row['receipt_no'],
            'PO_NO' => $row['po_no'],
            'CNT_NO' => $row['cnt_no'],
            'DATE_RCV' => $row['date_rcv'],
            'BUY_METHOD' => $buyMethodCode,
            'CO_PURCHASE_ID' => 1,
            'RCV_FLAG' => ($buyMethodCode === '95') ? 2 : 1,
            'PERIOD_RPT' => $periodRpt,
            'DATE_SEND' => $dateSend,
        ];
    }

    echo json_encode([
        'status' => 'success',
        'hosp_code' => $hospCode,
        'month' => $monthStr,
        'period_rpt' => $periodRpt,
        'fiscal_year_ce' => $fiscalYearCe,
        'warnings' => [
            'drug_no_gpuid' => $warnDrugNoGpu,
            'inventory_no_tax_id' => $warnInvNoTax,
            'receipt_no_tax_id' => $warnRecNoTax,
        ],
        'datasets' => [
            'druglist' => [
                'sheet_name' => '1DrugList',
                'file_prefix' => 'druglist',
                'rows' => $druglistRows,
            ],
            'inventory' => [
                'sheet_name' => 'Moph03Inventory',
                'file_prefix' => 'inventory',
                'rows' => $inventoryRows,
            ],
            'purchaseplan' => [
                'sheet_name' => 'BuyplanQry',
                'file_prefix' => 'purchaseplan',
                'rows' => $purchaseplanRows,
            ],
            'distribution' => [
                'sheet_name' => 'Moph02DispNoTPU',
                'file_prefix' => 'distribution',
                'rows' => $distributionRows,
            ],
            'receipt' => [
                'sheet_name' => 'Moph01Purchase',
                'file_prefix' => 'receipt',
                'rows' => $receiptRows,
            ],
        ],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
