<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../cors.php';

header("Content-Type: application/json; charset=utf-8");

if (!isset($pdo2)) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection missing.'], JSON_UNESCAPED_UNICODE);
    exit;
}

function ensureOkEmergencyTables(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS ok_emergency_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            item_name VARCHAR(255) NOT NULL,
            std_qty INT NOT NULL DEFAULT 1,
            current_qty INT NULL DEFAULT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            active TINYINT(1) DEFAULT 1
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    try {
        if (!$pdo->query("SHOW COLUMNS FROM ok_emergency_items LIKE 'current_qty'")->fetch()) {
            $pdo->exec("ALTER TABLE ok_emergency_items ADD COLUMN current_qty INT NULL DEFAULT NULL AFTER std_qty");
        }
    } catch (Throwable $e) {
        // ignore
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS ok_emergency_shift_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            log_date DATE NOT NULL,
            shift_code VARCHAR(10) NOT NULL,
            item_id INT NOT NULL,
            actual_qty INT NOT NULL DEFAULT 0,
            status VARCHAR(20) NOT NULL DEFAULT 'OK',
            exp_date DATE NULL,
            note TEXT NULL,
            inspector_name VARCHAR(255) NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_ok_emg (log_date, shift_code, item_id),
            INDEX idx_date (log_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $cnt = (int)$pdo->query("SELECT COUNT(*) FROM ok_emergency_items")->fetchColumn();
    if ($cnt === 0) {
        $defaults = [
            ['10% Sodium bicarb', 2],
            ['Adrenaline 1:1000', 20],
            ['Hydrocortisone', 4],
            ['amiodarone', 5],
            ['Diazepam', 5],
            ['Atropine', 10],
            ['10% CaCO3', 3],
            ['50% Glucose', 2],
            ['ET-tube No.2.5', 5],
            ['ET-tube No.3', 5],
            ['ET-tube No.3.5', 5],
            ['ET-tube No.4', 5],
            ['ET-tube No.4.5', 5],
            ['ET-tube No.5', 2],
            ['ET-tube No.5.5', 2],
            ['ET-tube No.6', 2],
            ['ET-tube No.6.5', 2],
            ['ET-tube No.7', 2],
            ['ET-tube No.7.5', 2],
            ['Stylet No.S', 1],
            ['Stylet No.M', 1],
            ['Stylet No.L', 1],
            ['tree way', 2],
            ['KY Jelly', 1],
            ['Syring disp 5 ml', 1],
            ['Syring disp 10 ml', 1],
            ['สาย Suction No.6', 10],
            ['สาย Suction No.8', 10],
            ['สาย Suction No.10', 10],
            ['Laryngoscope No.0', 1],
            ['Laryngoscope No.1', 1],
            ['Laryngoscope No.0-1-4', 1],
            ['Ambubag c mask เด็ก', 2],
            ['Ambubag c mask ผู้ใหญ่', 1],
            ['0.9% NSS 100 ml', 3],
            ['5%DN/2 1000 ml', 3],
            ['D5W 500 ml', 1],
            ['Ringer', 1],
            ['Dexamethasone', 4],
            ['CPM', 4]
        ];
        $ins = $pdo->prepare("INSERT INTO ok_emergency_items (item_name, std_qty, sort_order) VALUES (?, ?, ?)");
        $order = 1;
        foreach ($defaults as [$name, $qty]) {
            $ins->execute([$name, $qty, $order++]);
        }
    }
}

try {
    ensureOkEmergencyTables($pdo2);

    $method = $_SERVER['REQUEST_METHOD'];
    $body = [];
    if ($method === 'POST') {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) $body = $decoded;
    }

    $action = $_GET['action'] ?? ($body['action'] ?? 'items');

    if ($action === 'items') {
        $rows = $pdo2->query("SELECT id, item_name, std_qty, COALESCE(current_qty, std_qty) AS current_qty, sort_order FROM ok_emergency_items WHERE active = 1 ORDER BY sort_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['status' => 'success', 'data' => $rows], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'save_item') {
        $id = (int)($body['id'] ?? 0);
        $name = trim($body['item_name'] ?? '');
        $qty = max(0, (int)($body['std_qty'] ?? 1));
        if ($name === '') {
            echo json_encode(['status' => 'error', 'message' => 'กรุณาระบุชื่อรายการ'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if ($id > 0) {
            $stmt = $pdo2->prepare("UPDATE ok_emergency_items SET item_name = ?, std_qty = ? WHERE id = ?");
            $stmt->execute([$name, $qty, $id]);
        } else {
            $maxOrder = (int)$pdo2->query("SELECT COALESCE(MAX(sort_order), 0) FROM ok_emergency_items")->fetchColumn();
            $stmt = $pdo2->prepare("INSERT INTO ok_emergency_items (item_name, std_qty, sort_order) VALUES (?, ?, ?)");
            $stmt->execute([$name, $qty, $maxOrder + 1]);
        }
        echo json_encode(['status' => 'success'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'delete_item') {
        $id = (int)($body['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo2->prepare("UPDATE ok_emergency_items SET active = 0 WHERE id = ?");
            $stmt->execute([$id]);
        }
        echo json_encode(['status' => 'success'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'get_shift_logs') {
        $year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
        $month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');

        $stmt = $pdo2->prepare("
            SELECT log_date, DAY(log_date) AS log_day, shift_code, item_id, actual_qty, status, exp_date, note, inspector_name, updated_at
            FROM ok_emergency_shift_logs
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
            INSERT INTO ok_emergency_shift_logs (log_date, shift_code, item_id, actual_qty, status, exp_date, note, inspector_name)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                actual_qty = VALUES(actual_qty),
                status = VALUES(status),
                exp_date = VALUES(exp_date),
                note = VALUES(note),
                inspector_name = VALUES(inspector_name)
        ");
        $stUpdCur = $pdo2->prepare("UPDATE ok_emergency_items SET current_qty = ? WHERE id = ?");
        foreach ($items as $it) {
            $itemId = (int)($it['item_id'] ?? 0);
            if ($itemId <= 0) continue;
            $qty = max(0, (int)($it['actual_qty'] ?? 0));
            $status = trim($it['status'] ?? 'OK');
            $exp = trim($it['exp_date'] ?? '') ?: null;
            $note = trim($it['note'] ?? '');
            $stmt->execute([$logDate, $shiftCode, $itemId, $qty, $status, $exp, $note, $inspectorName]);
            $stUpdCur->execute([$qty, $itemId]);
        }
        $pdo2->commit();

        echo json_encode(['status' => 'success'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'save_cell_log') {
        $logDate = trim($body['log_date'] ?? '');
        $shiftCode = trim($body['shift_code'] ?? '');
        $itemId = (int)($body['item_id'] ?? 0);
        $qty = max(0, (int)($body['actual_qty'] ?? 0));
        $status = trim($body['status'] ?? 'OK');
        $inspectorName = trim($body['inspector_name'] ?? '');

        if ($logDate === '' || $shiftCode === '' || $itemId <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'ข้อมูลไม่ครบถ้วน'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $stmt = $pdo2->prepare("
            INSERT INTO ok_emergency_shift_logs (log_date, shift_code, item_id, actual_qty, status, inspector_name)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                actual_qty = VALUES(actual_qty),
                status = VALUES(status),
                inspector_name = VALUES(inspector_name)
        ");
        $stmt->execute([$logDate, $shiftCode, $itemId, $qty, $status, $inspectorName]);
        $pdo2->prepare("UPDATE ok_emergency_items SET current_qty = ? WHERE id = ?")->execute([$qty, $itemId]);

        echo json_encode(['status' => 'success'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Unknown action'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}

