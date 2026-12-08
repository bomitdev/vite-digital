<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../cors.php';

header("Content-Type: application/json; charset=utf-8");

if (!isset($pdo2)) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection missing.'], JSON_UNESCAPED_UNICODE);
    exit;
}

function ensureMedErrorTable(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS med_error_records (
            id INT AUTO_INCREMENT PRIMARY KEY,
            incident_date DATE NOT NULL,
            incident_time VARCHAR(10) NULL,
            shift_code VARCHAR(10) DEFAULT 'ช',
            department_name VARCHAR(255) NOT NULL,
            hn VARCHAR(30) NULL,
            patient_name VARCHAR(255) NULL,
            error_type VARCHAR(100) NOT NULL,
            severity_level CHAR(1) NOT NULL DEFAULT 'B',
            drug_name VARCHAR(255) NOT NULL,
            is_had TINYINT(1) DEFAULT 0,
            description TEXT NOT NULL,
            cause_analysis TEXT NULL,
            corrective_action TEXT NULL,
            reporter_name VARCHAR(255) NOT NULL,
            reporter_id INT NULL,
            status VARCHAR(20) DEFAULT 'OPEN',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_date (incident_date),
            INDEX idx_sev (severity_level),
            INDEX idx_dept (department_name)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS med_error_shift_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            department_name VARCHAR(255) NOT NULL,
            log_date DATE NOT NULL,
            shift_code VARCHAR(10) NOT NULL,
            item_code VARCHAR(30) NOT NULL,
            event_count INT NOT NULL DEFAULT 0,
            note TEXT NULL,
            inspector_name VARCHAR(255) NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_me_log (department_name, log_date, shift_code, item_code),
            INDEX idx_period (department_name, log_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

try {
    ensureMedErrorTable($pdo2);

    $method = $_SERVER['REQUEST_METHOD'];
    $body = [];
    if ($method === 'POST') {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) $body = $decoded;
    }

    $action = $_GET['action'] ?? ($body['action'] ?? 'list');

    if ($action === 'list') {
        $year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
        $month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');
        $severity = trim($_GET['severity'] ?? '');
        $errorType = trim($_GET['error_type'] ?? '');
        $search = trim($_GET['search'] ?? '');

        $where = ["YEAR(incident_date) = ?"];
        $params = [$year];

        if ($month > 0) {
            $where[] = "MONTH(incident_date) = ?";
            $params[] = $month;
        }
        if ($severity !== '') {
            $where[] = "severity_level = ?";
            $params[] = $severity;
        }
        if ($errorType !== '') {
            $where[] = "error_type = ?";
            $params[] = $errorType;
        }
        if ($search !== '') {
            $where[] = "(drug_name LIKE ? OR department_name LIKE ? OR hn LIKE ? OR patient_name LIKE ? OR description LIKE ? OR reporter_name LIKE ?)";
            $kw = "%$search%";
            array_push($params, $kw, $kw, $kw, $kw, $kw, $kw);
        }

        $sql = "SELECT * FROM med_error_records WHERE " . implode(' AND ', $where) . " ORDER BY incident_date DESC, id DESC";
        $stmt = $pdo2->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['status' => 'success', 'data' => $rows], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'save') {
        $id = (int)($body['id'] ?? 0);
        $incidentDate = trim($body['incident_date'] ?? date('Y-m-d'));
        $incidentTime = trim($body['incident_time'] ?? '');
        $shiftCode = trim($body['shift_code'] ?? 'ช');
        $deptName = trim($body['department_name'] ?? '');
        $hn = trim($body['hn'] ?? '');
        $patientName = trim($body['patient_name'] ?? '');
        $errorType = trim($body['error_type'] ?? '');
        $severity = strtoupper(trim($body['severity_level'] ?? 'B'));
        $drugName = trim($body['drug_name'] ?? '');
        $isHad = !empty($body['is_had']) ? 1 : 0;
        $description = trim($body['description'] ?? '');
        $causeAnalysis = trim($body['cause_analysis'] ?? '');
        $correctiveAction = trim($body['corrective_action'] ?? '');
        $reporterName = trim($body['reporter_name'] ?? '');
        $reporterId = !empty($body['reporter_id']) ? (int)$body['reporter_id'] : null;
        $status = trim($body['status'] ?? 'OPEN');

        if ($incidentDate === '' || $deptName === '' || $errorType === '' || $drugName === '' || $description === '' || $reporterName === '') {
            echo json_encode(['status' => 'error', 'message' => 'กรุณากรอกข้อมูลที่จำเป็นให้ครบถ้วน'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($id > 0) {
            $stmt = $pdo2->prepare("
                UPDATE med_error_records
                SET incident_date = ?, incident_time = ?, shift_code = ?, department_name = ?,
                    hn = ?, patient_name = ?, error_type = ?, severity_level = ?,
                    drug_name = ?, is_had = ?, description = ?, cause_analysis = ?,
                    corrective_action = ?, reporter_name = ?, status = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $incidentDate, $incidentTime, $shiftCode, $deptName,
                $hn, $patientName, $errorType, $severity,
                $drugName, $isHad, $description, $causeAnalysis,
                $correctiveAction, $reporterName, $status, $id
            ]);
            echo json_encode(['status' => 'success', 'id' => $id], JSON_UNESCAPED_UNICODE);
        } else {
            $stmt = $pdo2->prepare("
                INSERT INTO med_error_records (
                    incident_date, incident_time, shift_code, department_name,
                    hn, patient_name, error_type, severity_level,
                    drug_name, is_had, description, cause_analysis,
                    corrective_action, reporter_name, reporter_id, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $incidentDate, $incidentTime, $shiftCode, $deptName,
                $hn, $patientName, $errorType, $severity,
                $drugName, $isHad, $description, $causeAnalysis,
                $correctiveAction, $reporterName, $reporterId, $status
            ]);
            echo json_encode(['status' => 'success', 'id' => (int)$pdo2->lastInsertId()], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    if ($action === 'delete') {
        $id = (int)($body['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo2->prepare("DELETE FROM med_error_records WHERE id = ?");
            $stmt->execute([$id]);
        }
        echo json_encode(['status' => 'success'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'get_shift_logs') {
        $deptName = trim($_GET['department_name'] ?? '');
        $year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
        $month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');

        $stmt = $pdo2->prepare("
            SELECT log_date, DAY(log_date) AS log_day, shift_code, item_code, event_count, note, inspector_name, updated_at
            FROM med_error_shift_logs
            WHERE department_name = ? AND YEAR(log_date) = ? AND MONTH(log_date) = ?
            ORDER BY log_date ASC, FIELD(shift_code, 'ด', 'ช', 'บ')
        ");
        $stmt->execute([$deptName, $year, $month]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['status' => 'success', 'data' => $rows], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'save_shift_logs') {
        $deptName = trim($body['department_name'] ?? '');
        $logDate = trim($body['log_date'] ?? '');
        $shiftCode = trim($body['shift_code'] ?? '');
        $inspectorName = trim($body['inspector_name'] ?? '');
        $items = $body['items'] ?? [];

        if ($deptName === '' || $logDate === '' || $shiftCode === '' || !is_array($items)) {
            echo json_encode(['status' => 'error', 'message' => 'ข้อมูลไม่ครบถ้วน'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $pdo2->beginTransaction();
        $stmt = $pdo2->prepare("
            INSERT INTO med_error_shift_logs (department_name, log_date, shift_code, item_code, event_count, note, inspector_name)
            VALUES (?, ?, ?, ?, ?, ?, ?)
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
            $stmt->execute([$deptName, $logDate, $shiftCode, $code, $cnt, $note, $inspectorName]);
        }
        $pdo2->commit();

        echo json_encode(['status' => 'success'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'save_cell_log') {
        $deptName = trim($body['department_name'] ?? '');
        $logDate = trim($body['log_date'] ?? '');
        $shiftCode = trim($body['shift_code'] ?? '');
        $itemCode = trim($body['item_code'] ?? '');
        $cnt = max(0, (int)($body['event_count'] ?? 0));
        $inspectorName = trim($body['inspector_name'] ?? '');

        if ($deptName === '' || $logDate === '' || $shiftCode === '' || $itemCode === '') {
            echo json_encode(['status' => 'error', 'message' => 'ข้อมูลไม่ครบถ้วน'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $stmt = $pdo2->prepare("
            INSERT INTO med_error_shift_logs (department_name, log_date, shift_code, item_code, event_count, inspector_name)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                event_count = VALUES(event_count),
                inspector_name = VALUES(inspector_name)
        ");
        $stmt->execute([$deptName, $logDate, $shiftCode, $itemCode, $cnt, $inspectorName]);

        echo json_encode(['status' => 'success'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Unknown action'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}

