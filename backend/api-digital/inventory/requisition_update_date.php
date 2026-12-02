<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../cors.php';
require_once __DIR__ . '/inv_auth_helper.php';

header("Content-Type: application/json; charset=utf-8");

if (!isset($pdo2)) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection missing.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Only POST method is allowed.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$id = (int)($input['id'] ?? 0);
$rawDate = trim((string)($input['request_date'] ?? ''));

if ($id <= 0 || $rawDate === '') {
    echo json_encode(['status' => 'error', 'message' => 'ข้อมูลไม่ครบถ้วน']);
    exit;
}

$normalized = str_replace('T', ' ', $rawDate);
if (strlen($normalized) === 16) {
    $normalized .= ':00';
}
$dt = date_create($normalized);
if (!$dt) {
    echo json_encode(['status' => 'error', 'message' => 'รูปแบบวันที่ไม่ถูกต้อง']);
    exit;
}
$yearNum = (int)$dt->format('Y');
if ($yearNum < 2020 || $yearNum > 2100) {
    echo json_encode(['status' => 'error', 'message' => 'ปี ค.ศ. ไม่ถูกต้อง กรุณาระบุปี 4 หลักให้ถูกต้อง (เช่น 2026)']);
    exit;
}
$formattedDateTime = $dt->format('Y-m-d H:i:s');
$formattedDateOnly = $dt->format('Y-m-d');

try {
    $stmt = $pdo2->prepare("SELECT id, warehouse_id, issue_id FROM inv_requisitions WHERE id = ?");
    $stmt->execute([$id]);
    $req = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$req) {
        echo json_encode(['status' => 'error', 'message' => 'ไม่พบใบขอเบิก']);
        exit;
    }

    $currentUser = getInvCurrentUser($pdo3 ?? null);
    if (!isInvWarehouseManager($pdo2, $pdo3 ?? null, (int)$req['warehouse_id'], $currentUser)) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'เฉพาะผู้ดูแลคลังหรือผู้ดูแลระบบเท่านั้นที่แก้ไขวันที่ได้']);
        exit;
    }

    $pdo2->beginTransaction();

    $pdo2->prepare("UPDATE inv_requisitions SET request_date = ?, approved_date = CASE WHEN approved_date IS NOT NULL THEN ? ELSE NULL END WHERE id = ?")
        ->execute([$formattedDateTime, $formattedDateTime, $id]);

    if (!empty($req['issue_id'])) {
        $issueId = (int)$req['issue_id'];
        $pdo2->prepare("UPDATE inv_issues SET issue_date = ? WHERE id = ?")
            ->execute([$formattedDateOnly, $issueId]);
        $pdo2->prepare("UPDATE inv_stock_transactions SET transaction_date = ? WHERE document_type = 'ISSUE' AND document_id = ?")
            ->execute([$formattedDateTime, $issueId]);
    }

    $pdo2->commit();

    echo json_encode([
        'status' => 'success',
        'request_date' => $formattedDateTime,
        'message' => 'แก้ไขวันที่ขอเบิกเรียบร้อยแล้ว'
    ]);
} catch (Exception $e) {
    if ($pdo2->inTransaction()) {
        $pdo2->rollBack();
    }
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}

