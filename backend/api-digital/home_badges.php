<?php
/**
 * Lightweight Pending Action Counts for HomeBackoffice Menu Badges
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../cors.php';
require_once __DIR__ . '/../auth_utils.php';

header("Content-Type: application/json; charset=utf-8");

if (!isset($pdo2)) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection missing.']);
    exit;
}

try {
    $tokenUser = authGuard();
    $uid = (int)($tokenUser['uid'] ?? 0);

    $fullname = trim((string)($tokenUser['name'] ?? ''));
    $perms = [];
    $isItDept = false;

    if (isset($pdo3) && $uid > 0) {
        $st = $pdo3->prepare("
            SELECT
                TRIM(CONCAT(COALESCE(pf.HR_PREFIX_NAME, ''), COALESCE(p.HR_FNAME, ''), ' ', COALESCE(p.HR_LNAME, ''))) AS fullname,
                p.access_user,
                COALESCE(hds.HR_DEPARTMENT_SUB_NAME, '') AS dept_sub_name,
                COALESCE(d.HR_DEPARTMENT_NAME, '') AS dept_name
            FROM hr_person p
            LEFT JOIN hr_prefix pf ON p.HR_PREFIX_ID = pf.HR_PREFIX_ID
            LEFT JOIN hr_department_sub hds ON p.HR_DEPARTMENT_SUB_ID = hds.HR_DEPARTMENT_SUB_ID
            LEFT JOIN hr_department d ON hds.HR_DEPARTMENT_ID = d.HR_DEPARTMENT_ID
            WHERE p.ID = ?
            LIMIT 1
        ");
        $st->execute([$uid]);
        $person = $st->fetch(PDO::FETCH_ASSOC);
        if ($person) {
            if (!empty($person['fullname'])) {
                $fullname = trim((string)$person['fullname']);
            }
            $perms = array_values(array_filter(array_map('trim', explode(':', (string)($person['access_user'] ?? '')))));
            $isItDept = (
                mb_strpos((string)$person['dept_name'], 'กลุ่มงานสุขภาพดิจิทัล') !== false ||
                mb_strpos((string)$person['dept_sub_name'], 'กลุ่มงานสุขภาพดิจิทัล') !== false
            );
        }
    }

    $isSuperAdmin = in_array('administrator', $perms, true);
    $isItAdmin = $isSuperAdmin || $isItDept || !empty(array_intersect($perms, [
        'menu_it_asset',
        'menu_software',
        'menu_ip_address',
        'menu_server',
    ]));
    $isInventoryAdmin = $isSuperAdmin || !empty(array_intersect($perms, [
        'menu_inventory_admin',
        'menu_inventory_manage',
    ]));

    $canManageGeneralRepair = $isSuperAdmin || $isItDept;
    if (!$canManageGeneralRepair && isset($pdo3)) {
        try {
            require_once __DIR__ . '/general_repair/repair_auth_helper.php';
            $ctx = getGeneralRepairUserContext($pdo2, $pdo3);
            $canManageGeneralRepair = !empty($ctx['can_manage']);
        } catch (Throwable $e) {
            // fallback false
        }
    }

    $badges = [
        'general_repair' => 0,
        'computer_repair' => 0,
        'inventory_manage' => 0,
        'inventory_my_req' => 0,
    ];

    // 1. General Repair active count
    try {
        if ($canManageGeneralRepair) {
            $stGr = $pdo2->query("SELECT COUNT(*) FROM general_repair_requests WHERE status IN ('Pending', 'In Progress', 'Wait for Part')");
            $badges['general_repair'] = (int)$stGr->fetchColumn();
        } elseif ($fullname !== '') {
            $stGr = $pdo2->prepare("SELECT COUNT(*) FROM general_repair_requests WHERE requester_name = ? AND status IN ('Pending', 'In Progress', 'Wait for Part')");
            $stGr->execute([$fullname]);
            $badges['general_repair'] = (int)$stGr->fetchColumn();
        }
    } catch (Throwable $e) {
        // table may not exist yet
    }

    // 2. Computer Repair active count
    try {
        if ($isItAdmin) {
            $stCr = $pdo2->query("SELECT COUNT(*) FROM computer_repair_requests WHERE status NOT IN ('Completed', 'Cancelled')");
            $badges['computer_repair'] = (int)$stCr->fetchColumn();
        } elseif ($fullname !== '') {
            $stCr = $pdo2->prepare("SELECT COUNT(*) FROM computer_repair_requests WHERE requester_name = ? AND status NOT IN ('Completed', 'Cancelled')");
            $stCr->execute([$fullname]);
            $badges['computer_repair'] = (int)$stCr->fetchColumn();
        }
    } catch (Throwable $e) {
        // table may not exist yet
    }

    // 3. Inventory Requisitions (Pending to approve in managed warehouses + My own pending requisitions)
    try {
        if ($isInventoryAdmin) {
            $stInv = $pdo2->query("SELECT COUNT(*) FROM inv_requisitions WHERE status = 'PENDING'");
            $badges['inventory_manage'] = (int)$stInv->fetchColumn();
        } elseif ($uid > 0) {
            $stInv = $pdo2->prepare("
                SELECT COUNT(*)
                FROM inv_requisitions r
                INNER JOIN inv_user_warehouses uw ON uw.warehouse_id = r.warehouse_id
                WHERE uw.user_id = ? AND r.status = 'PENDING'
            ");
            $stInv->execute([$uid]);
            $badges['inventory_manage'] = (int)$stInv->fetchColumn();
        }

        if ($fullname !== '') {
            $stMyReq = $pdo2->prepare("SELECT COUNT(*) FROM inv_requisitions WHERE requester_name = ? AND status = 'PENDING'");
            $stMyReq->execute([$fullname]);
            $badges['inventory_my_req'] = (int)$stMyReq->fetchColumn();
        }
    } catch (Throwable $e) {
        // table may not exist yet
    }

    echo json_encode([
        'status' => 'success',
        'badges' => $badges,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
