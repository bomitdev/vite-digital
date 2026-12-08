<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../cors.php';

header("Content-Type: application/json; charset=utf-8");

if (!isset($pdo2)) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection missing.'], JSON_UNESCAPED_UNICODE);
    exit;
}

function ensureLrRiskTable(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS lr_risk_shift_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            log_date DATE NOT NULL,
            shift_code VARCHAR(10) NOT NULL,
            item_code VARCHAR(30) NOT NULL,
            event_count INT NOT NULL DEFAULT 0,
            note TEXT NULL,
            inspector_name VARCHAR(255) NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_lr_risk (log_date, shift_code, item_code),
            INDEX idx_date (log_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

try {
    ensureLrRiskTable($pdo2);

    $method = $_SERVER['REQUEST_METHOD'];
    $body = [];
    if ($method === 'POST') {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) $body = $decoded;
    }

    $action = $_GET['action'] ?? ($body['action'] ?? 'get_shift_logs');

    if ($action === 'get_shift_logs') {
        $year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
        $month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');

        $stmt = $pdo2->prepare("
            SELECT log_date, DAY(log_date) AS log_day, shift_code, item_code, event_count, note, inspector_name, updated_at
            FROM lr_risk_shift_logs
            WHERE YEAR(log_date) = ? AND MONTH(log_date) = ?
            ORDER BY log_date ASC, FIELD(shift_code, 'ด', 'ช', 'บ')
        ");
        $stmt->execute([$year, $month]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['status' => 'success', 'data' => $rows], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'save_shift_logs') {
        $logDate = trim($body['log_date'] ?? '');
        $shiftCode = trim($body['shift_code'] ?? '');
        $inspectorName = trim($body['inspector_name'] ?? '');
        $items = $body['items'] ?? [];

        if ($logDate === '' || $shiftCode === '' || !is_array($items)) {
            echo json_encode(['status' => 'error', 'message' => 'ข้อมูลไม่ครบถ้วน'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $pdo2->beginTransaction();
        $stmt = $pdo2->prepare("
            INSERT INTO lr_risk_shift_logs (log_date, shift_code, item_code, event_count, note, inspector_name)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                event_count = VALUES(event_count),
                note = VALUES(note),
                inspector_name = VALUES(inspector_name)
        ");
        foreach ($items as $it) {
            $code = trim($it['item_code'] ?? '');
            if ($code === '') continue;
            $cnt = max(0, (int)($it['event_count'] ?? 0));
            $note = trim($it['note'] ?? '');
            $stmt->execute([$logDate, $shiftCode, $code, $cnt, $note, $inspectorName]);
        }
        $pdo2->commit();

        echo json_encode(['status' => 'success'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'save_cell_log') {
        $logDate = trim($body['log_date'] ?? '');
        $shiftCode = trim($body['shift_code'] ?? '');
        $itemCode = trim($body['item_code'] ?? '');
        $cnt = max(0, (int)($body['event_count'] ?? 0));
        $inspectorName = trim($body['inspector_name'] ?? '');

        if ($logDate === '' || $shiftCode === '' || $itemCode === '') {
            echo json_encode(['status' => 'error', 'message' => 'ข้อมูลไม่ครบถ้วน'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $stmt = $pdo2->prepare("
            INSERT INTO lr_risk_shift_logs (log_date, shift_code, item_code, event_count, inspector_name)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                event_count = VALUES(event_count),
                inspector_name = VALUES(inspector_name)
        ");
        $stmt->execute([$logDate, $shiftCode, $itemCode, $cnt, $inspectorName]);

        echo json_encode(['status' => 'success'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Unknown action'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}

