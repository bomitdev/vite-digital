<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../auth_utils.php';
require_once __DIR__ . '/../../moph_notify_helper.php';

if (!isset($pdo2)) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection missing'], JSON_UNESCAPED_UNICODE);
    exit;
}

function ensureLrEquipmentTables(PDO $pdo2): void
{
    static $done = false;
    if ($done) return;
    $done = true;

    $pdo2->exec("
        CREATE TABLE IF NOT EXISTS lr_equipments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(50) NOT NULL,
            name VARCHAR(255) NOT NULL,
            category VARCHAR(100) NOT NULL DEFAULT 'ช่วยชีวิตฉุกเฉิน',
            frequency ENUM('SHIFT','DAILY','WEEKLY','MONTHLY') NOT NULL DEFAULT 'SHIFT',
            location VARCHAR(150) DEFAULT 'ห้องคลอด (LR)',
            sort_order INT NOT NULL DEFAULT 100,
            active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo2->exec("
        CREATE TABLE IF NOT EXISTS lr_checklist_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            equipment_id INT NOT NULL,
            item_label VARCHAR(255) NOT NULL,
            check_type ENUM('PASS_FAIL','NUMBER','TEXT','STOCK') NOT NULL DEFAULT 'PASS_FAIL',
            unit_label VARCHAR(50) DEFAULT '',
            min_val DECIMAL(10,2) NULL DEFAULT NULL,
            max_val DECIMAL(10,2) NULL DEFAULT NULL,
            target_qty DECIMAL(10,2) NULL DEFAULT NULL,
            current_qty DECIMAL(10,2) NULL DEFAULT NULL,
            sort_order INT NOT NULL DEFAULT 10,
            active TINYINT(1) NOT NULL DEFAULT 1,
            INDEX idx_equip (equipment_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Ensure new columns & ENUM values exist for existing installations
    try {
        $pdo2->exec("ALTER TABLE lr_checklist_items MODIFY COLUMN check_type ENUM('PASS_FAIL','NUMBER','TEXT','STOCK') NOT NULL DEFAULT 'PASS_FAIL'");
        if (!$pdo2->query("SHOW COLUMNS FROM lr_checklist_items LIKE 'target_qty'")->fetch()) {
            $pdo2->exec("ALTER TABLE lr_checklist_items ADD COLUMN target_qty DECIMAL(10,2) NULL DEFAULT NULL AFTER max_val");
        }
        if (!$pdo2->query("SHOW COLUMNS FROM lr_checklist_items LIKE 'current_qty'")->fetch()) {
            $pdo2->exec("ALTER TABLE lr_checklist_items ADD COLUMN current_qty DECIMAL(10,2) NULL DEFAULT NULL AFTER target_qty");
        }
    } catch (Throwable $e) {
        // ignore if already up to date
    }

    $pdo2->exec("
        CREATE TABLE IF NOT EXISTS lr_check_sessions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            check_date DATE NOT NULL,
            shift_code VARCHAR(10) NOT NULL DEFAULT 'ช',
            equipment_id INT NOT NULL,
            checker_id INT NULL DEFAULT NULL,
            checker_name VARCHAR(255) NOT NULL DEFAULT '',
            overall_status ENUM('NORMAL','ISSUE') NOT NULL DEFAULT 'NORMAL',
            note TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_date_shift_equip (check_date, shift_code, equipment_id),
            INDEX idx_date (check_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $pdo2->exec("
        CREATE TABLE IF NOT EXISTS lr_check_details (
            id INT AUTO_INCREMENT PRIMARY KEY,
            session_id INT NOT NULL,
            checklist_item_id INT NOT NULL,
            status ENUM('PASS','FAIL','NA') NOT NULL DEFAULT 'PASS',
            measured_value VARCHAR(100) DEFAULT '',
            used_qty DECIMAL(10,2) NULL DEFAULT NULL,
            remaining_qty DECIMAL(10,2) NULL DEFAULT NULL,
            remark VARCHAR(255) DEFAULT '',
            INDEX idx_session (session_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    try {
        if (!$pdo2->query("SHOW COLUMNS FROM lr_check_details LIKE 'used_qty'")->fetch()) {
            $pdo2->exec("ALTER TABLE lr_check_details ADD COLUMN used_qty DECIMAL(10,2) NULL DEFAULT NULL AFTER measured_value");
        }
        if (!$pdo2->query("SHOW COLUMNS FROM lr_check_details LIKE 'remaining_qty'")->fetch()) {
            $pdo2->exec("ALTER TABLE lr_check_details ADD COLUMN remaining_qty DECIMAL(10,2) NULL DEFAULT NULL AFTER used_qty");
        }
    } catch (Throwable $e) {
        // ignore
    }

    $pdo2->exec("
        CREATE TABLE IF NOT EXISTS lr_settings (
            setting_key VARCHAR(100) PRIMARY KEY,
            setting_value TEXT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    // Seed LR equipment checklist items when empty
    $activeCnt = (int)$pdo2->query("SELECT COUNT(*) FROM lr_equipments WHERE active = 1")->fetchColumn();
    $v2Done = $pdo2->query("SELECT setting_value FROM lr_settings WHERE setting_key = 'seed_v2_lr_list'")->fetchColumn();
    if ($activeCnt === 0 && !$v2Done) {
        $itemsList = [
            ['name' => 'Pregnancy calculator/สายวัด', 'cat' => 'อุปกรณ์ตรวจ/วัด', 'type' => 'STOCK', 'qty' => 2, 'unit' => 'ชิ้น'],
            ['name' => 'Pregnancy สายวัด', 'cat' => 'อุปกรณ์ตรวจ/วัด', 'type' => 'STOCK', 'qty' => 1, 'unit' => 'ชิ้น'],
            ['name' => 'Staple', 'cat' => 'อุปกรณ์ทั่วไป', 'type' => 'STOCK', 'qty' => 2, 'unit' => 'ชิ้น'],
            ['name' => 'กรรไกร', 'cat' => 'อุปกรณ์ทั่วไป', 'type' => 'STOCK', 'qty' => 2, 'unit' => 'ชิ้น'],
            ['name' => 'Cutter', 'cat' => 'อุปกรณ์ทั่วไป', 'type' => 'STOCK', 'qty' => 1, 'unit' => 'ชิ้น'],
            ['name' => 'ปลั๊ก 3 ตา', 'cat' => 'อุปกรณ์ทั่วไป', 'type' => 'STOCK', 'qty' => 2, 'unit' => 'ชิ้น'],
            ['name' => 'กระเป๋าน้ำร้อน', 'cat' => 'อุปกรณ์ทั่วไป', 'type' => 'STOCK', 'qty' => 1, 'unit' => 'ชิ้น'],
            ['name' => 'แก้วยาเม็ด', 'cat' => 'อุปกรณ์ทั่วไป', 'type' => 'STOCK', 'qty' => 1, 'unit' => 'ใบ'],
            ['name' => 'แก้วยาน้ำ', 'cat' => 'อุปกรณ์ทั่วไป', 'type' => 'STOCK', 'qty' => 2, 'unit' => 'ใบ'],
            ['name' => 'Stethoscope (เด็ก)', 'cat' => 'อุปกรณ์ตรวจ/วัด', 'type' => 'STOCK', 'qty' => 2, 'unit' => 'ชิ้น'],
            ['name' => 'Stethoscope (ผู้ใหญ่)', 'cat' => 'อุปกรณ์ตรวจ/วัด', 'type' => 'STOCK', 'qty' => 2, 'unit' => 'ชิ้น'],
            ['name' => 'ปรอท (Digital)', 'cat' => 'อุปกรณ์ตรวจ/วัด', 'type' => 'STOCK', 'qty' => 3, 'unit' => 'ชิ้น'],
            ['name' => 'ปรอท (Rectum)', 'cat' => 'อุปกรณ์ตรวจ/วัด', 'type' => 'STOCK', 'qty' => 2, 'unit' => 'ชิ้น'],
            ['name' => 'ไฟฉาย', 'cat' => 'อุปกรณ์ตรวจ/วัด', 'type' => 'STOCK', 'qty' => 2, 'unit' => 'กระบอก'],
            ['name' => 'ไม้เคาะขา', 'cat' => 'อุปกรณ์ตรวจ/วัด', 'type' => 'STOCK', 'qty' => 1, 'unit' => 'ชิ้น'],
            ['name' => 'เครื่องเจาะ DTX', 'cat' => 'อุปกรณ์ตรวจ/วัด', 'type' => 'STOCK', 'qty' => 1, 'unit' => 'เครื่อง'],
            ['name' => 'Sonicaid (Drop tone)', 'cat' => 'อุปกรณ์ตรวจ/วัด', 'type' => 'STOCK', 'qty' => 2, 'unit' => 'เครื่อง'],
            ['name' => 'HBV', 'cat' => 'ยา/วัคซีน', 'type' => 'STOCK', 'qty' => 10, 'unit' => 'ขวด/dose'],
            ['name' => 'Vit.K', 'cat' => 'ยา/วัคซีน', 'type' => 'STOCK', 'qty' => 10, 'unit' => 'amp'],
            ['name' => 'BCG', 'cat' => 'ยา/วัคซีน', 'type' => 'STOCK', 'qty' => 10, 'unit' => 'ขวด/dose'],
            ['name' => 'Oxytocin', 'cat' => 'ยา/วัคซีน', 'type' => 'STOCK', 'qty' => 10, 'unit' => 'amp'],
            ['name' => 'Methergin', 'cat' => 'ยา/วัคซีน', 'type' => 'STOCK', 'qty' => 10, 'unit' => 'amp'],
            ['name' => 'Pethidine inj', 'cat' => 'ยา/วัคซีน', 'type' => 'STOCK', 'qty' => 2, 'unit' => 'amp'],
            ['name' => '5%DN/2 1000 ml', 'cat' => 'สารน้ำ (IV Fluid)', 'type' => 'STOCK', 'qty' => 3, 'unit' => 'ขวด'],
            ['name' => '0.9%NSS 1000 ml', 'cat' => 'สารน้ำ (IV Fluid)', 'type' => 'STOCK', 'qty' => 3, 'unit' => 'ขวด'],
            ['name' => '5%DW 500 ml', 'cat' => 'สารน้ำ (IV Fluid)', 'type' => 'STOCK', 'qty' => 3, 'unit' => 'ขวด'],
            ['name' => '5%DW 100 ml', 'cat' => 'สารน้ำ (IV Fluid)', 'type' => 'STOCK', 'qty' => 3, 'unit' => 'ขวด'],
            ['name' => '0.9% NSS 100 ml', 'cat' => 'สารน้ำ (IV Fluid)', 'type' => 'STOCK', 'qty' => 3, 'unit' => 'ขวด'],
            ['name' => "Ringer's solution", 'cat' => 'สารน้ำ (IV Fluid)', 'type' => 'STOCK', 'qty' => 1, 'unit' => 'ขวด'],
            ['name' => 'สายชาร์จแบต Tablet', 'cat' => 'อุปกรณ์ไอที/ตู้เย็น', 'type' => 'PASS_FAIL', 'qty' => null, 'unit' => ''],
            ['name' => 'แบตเตอรี่ Tablet > 50%', 'cat' => 'อุปกรณ์ไอที/ตู้เย็น', 'type' => 'NUMBER', 'qty' => null, 'unit' => '%', 'min' => 50, 'max' => 100],
            ['name' => 'อุณหภูมิตู้เย็น', 'cat' => 'อุปกรณ์ไอที/ตู้เย็น', 'type' => 'NUMBER', 'qty' => null, 'unit' => '°C', 'min' => 2, 'max' => 8],
        ];

        $stEq = $pdo2->prepare("INSERT INTO lr_equipments (code, name, category, frequency, location, sort_order) VALUES (?, ?, ?, 'SHIFT', 'ห้องคลอด (LR)', ?)");
        $stIt = $pdo2->prepare("INSERT INTO lr_checklist_items (equipment_id, item_label, check_type, unit_label, min_val, max_val, target_qty, current_qty, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 10)");
        foreach ($itemsList as $idx => $it) {
            $code = 'LR-' . str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT);
            $stEq->execute([$code, $it['name'], $it['cat'], ($idx + 1) * 10]);
            $eqId = (int)$pdo2->lastInsertId();
            $stIt->execute([
                $eqId,
                $it['name'],
                $it['type'],
                $it['unit'],
                $it['min'] ?? null,
                $it['max'] ?? null,
                $it['qty'],
                $it['qty']
            ]);
        }
        $pdo2->exec("INSERT INTO lr_settings (setting_key, setting_value) VALUES ('seed_v2_lr_list', '1') ON DUPLICATE KEY UPDATE setting_value = '1'");
    }
}

try {
    ensureLrEquipmentTables($pdo2);
    date_default_timezone_set('Asia/Bangkok');

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $body = [];
    if ($method === 'POST') {
        $body = json_decode(file_get_contents('php://input'), true) ?: [];
    }
    $action = $_GET['action'] ?? ($body['action'] ?? 'init');

    if ($action === 'init') {
        $checkDate = trim((string)($_GET['date'] ?? date('Y-m-d')));
        $shiftCode = trim((string)($_GET['shift_code'] ?? 'ช'));
        if (!in_array($shiftCode, ['ช', 'บ', 'ด'], true)) $shiftCode = 'ช';

        $eqRows = $pdo2->query("SELECT * FROM lr_equipments WHERE active = 1 ORDER BY sort_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
        $itRows = $pdo2->query("SELECT * FROM lr_checklist_items WHERE active = 1 ORDER BY sort_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);

        $itemsByEq = [];
        foreach ($itRows as $it) {
            $itemsByEq[(int)$it['equipment_id']][] = [
                'id' => (int)$it['id'],
                'equipment_id' => (int)$it['equipment_id'],
                'item_label' => $it['item_label'],
                'check_type' => $it['check_type'],
                'unit_label' => $it['unit_label'],
                'min_val' => $it['min_val'] !== null ? (float)$it['min_val'] : null,
                'max_val' => $it['max_val'] !== null ? (float)$it['max_val'] : null,
                'target_qty' => isset($it['target_qty']) && $it['target_qty'] !== null ? (float)$it['target_qty'] : null,
                'current_qty' => isset($it['current_qty']) && $it['current_qty'] !== null ? (float)$it['current_qty'] : null,
            ];
        }

        // Today/selected date & shift sessions
        $stSess = $pdo2->prepare("SELECT * FROM lr_check_sessions WHERE check_date = ? AND shift_code = ?");
        $stSess->execute([$checkDate, $shiftCode]);
        $sessByEq = [];
        $sessionIds = [];
        foreach ($stSess->fetchAll(PDO::FETCH_ASSOC) as $s) {
            $sessByEq[(int)$s['equipment_id']] = $s;
            $sessionIds[] = (int)$s['id'];
        }

        $detailsBySession = [];
        if (!empty($sessionIds)) {
            $ph = implode(',', array_fill(0, count($sessionIds), '?'));
            $stDet = $pdo2->prepare("SELECT * FROM lr_check_details WHERE session_id IN ($ph)");
            $stDet->execute($sessionIds);
            foreach ($stDet->fetchAll(PDO::FETCH_ASSOC) as $d) {
                $detailsBySession[(int)$d['session_id']][(int)$d['checklist_item_id']] = $d;
            }
        }

        $equipments = [];
        foreach ($eqRows as $eq) {
            $eid = (int)$eq['id'];
            $sess = $sessByEq[$eid] ?? null;
            $sid = $sess ? (int)$sess['id'] : 0;
            $equipments[] = [
                'id' => $eid,
                'code' => $eq['code'],
                'name' => $eq['name'],
                'category' => $eq['category'],
                'frequency' => $eq['frequency'],
                'location' => $eq['location'],
                'sort_order' => (int)$eq['sort_order'],
                'items' => $itemsByEq[$eid] ?? [],
                'current_session' => $sess ? [
                    'id' => $sid,
                    'checker_name' => $sess['checker_name'],
                    'overall_status' => $sess['overall_status'],
                    'note' => $sess['note'] ?? '',
                    'updated_at' => $sess['updated_at'],
                    'details' => $detailsBySession[$sid] ?? new stdClass()
                ] : null
            ];
        }

        // Recent check history (last 30)
        $histStmt = $pdo2->query("
            SELECT s.*, e.code AS equipment_code, e.name AS equipment_name, e.category
            FROM lr_check_sessions s
            JOIN lr_equipments e ON s.equipment_id = e.id
            ORDER BY s.check_date DESC, s.updated_at DESC
            LIMIT 30
        ");
        $history = $histStmt ? $histStmt->fetchAll(PDO::FETCH_ASSOC) : [];
        if (!empty($history)) {
            $hIds = array_map(fn($h) => (int)$h['id'], $history);
            $hPh = implode(',', array_fill(0, count($hIds), '?'));
            $stHDet = $pdo2->prepare("
                SELECT d.session_id, d.status, d.measured_value, d.used_qty, d.remaining_qty, d.remark,
                       ci.item_label, ci.check_type, ci.unit_label
                FROM lr_check_details d
                JOIN lr_checklist_items ci ON d.checklist_item_id = ci.id
                WHERE d.session_id IN ($hPh)
                ORDER BY ci.sort_order ASC, d.id ASC
            ");
            $stHDet->execute($hIds);
            $hDetMap = [];
            foreach ($stHDet->fetchAll(PDO::FETCH_ASSOC) as $hd) {
                $hDetMap[(int)$hd['session_id']][] = $hd;
            }
            foreach ($history as &$h) {
                $h['details'] = $hDetMap[(int)$h['id']] ?? [];
            }
            unset($h);
        }

        // Notify settings
        $notifyChannel = (string)($pdo2->query("SELECT setting_value FROM lr_settings WHERE setting_key = 'notify_channel' LIMIT 1")->fetchColumn() ?: '');
        $channels = [];
        try {
            ensureMophNotifyChannelsTable($pdo2);
            $channels = $pdo2->query("SELECT channel_code, channel_name FROM moph_notify_channels WHERE is_active = 1 ORDER BY sort_order ASC")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            // ignore
        }

        echo json_encode([
            'status' => 'success',
            'date' => $checkDate,
            'shift_code' => $shiftCode,
            'equipments' => $equipments,
            'history' => $history,
            'notify_channel' => $notifyChannel,
            'notify_channels' => $channels
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'save_bulk_check') {
        $checkDate = trim((string)($body['check_date'] ?? date('Y-m-d')));
        $shiftCode = trim((string)($body['shift_code'] ?? 'ช'));
        $checkerName = trim((string)($body['checker_name'] ?? ''));
        $checkerId = !empty($body['checker_id']) ? (int)$body['checker_id'] : null;
        $entries = is_array($body['entries'] ?? null) ? $body['entries'] : [];

        if ($checkDate === '' || $checkerName === '' || empty($entries)) {
            echo json_encode(['status' => 'error', 'message' => 'ข้อมูลไม่ครบถ้วน'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $pdo2->beginTransaction();
        $stSess = $pdo2->prepare("
            INSERT INTO lr_check_sessions (check_date, shift_code, equipment_id, checker_id, checker_name, overall_status, note)
            VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                checker_id = VALUES(checker_id),
                checker_name = VALUES(checker_name),
                overall_status = VALUES(overall_status),
                note = VALUES(note),
                updated_at = CURRENT_TIMESTAMP
        ");
        $stGetId = $pdo2->prepare("SELECT id FROM lr_check_sessions WHERE check_date = ? AND shift_code = ? AND equipment_id = ? LIMIT 1");
        $stDelDet = $pdo2->prepare("DELETE FROM lr_check_details WHERE session_id = ?");
        $stInsDet = $pdo2->prepare("
            INSERT INTO lr_check_details (session_id, checklist_item_id, status, measured_value, used_qty, remaining_qty, remark)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stUpdQty = $pdo2->prepare("UPDATE lr_checklist_items SET current_qty = ? WHERE id = ?");

        foreach ($entries as $ent) {
            $eqId = (int)($ent['equipment_id'] ?? 0);
            if ($eqId <= 0) continue;
            $status = ($ent['overall_status'] ?? 'NORMAL') === 'ISSUE' ? 'ISSUE' : 'NORMAL';
            $note = trim((string)($ent['note'] ?? ''));

            $stSess->execute([$checkDate, $shiftCode, $eqId, $checkerId, $checkerName, $status, $note]);
            $stGetId->execute([$checkDate, $shiftCode, $eqId]);
            $sid = (int)$stGetId->fetchColumn();
            if ($sid > 0) {
                $stDelDet->execute([$sid]);
                $itemId = (int)($ent['item_id'] ?? 0);
                if ($itemId > 0) {
                    $itemStatus = ($ent['item_status'] ?? 'PASS') === 'FAIL' ? 'FAIL' : 'PASS';
                    $measured = trim((string)($ent['measured_value'] ?? ''));
                    $remQty = (isset($ent['remaining_qty']) && $ent['remaining_qty'] !== '' && $ent['remaining_qty'] !== null) ? (float)$ent['remaining_qty'] : null;
                    $stInsDet->execute([$sid, $itemId, $itemStatus, $measured, 0, $remQty, $note]);
                    if ($remQty !== null) {
                        $stUpdQty->execute([$remQty, $itemId]);
                    }
                }
            }
        }
        $pdo2->commit();

        echo json_encode(['status' => 'success'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'save_check') {
        $checkDate = trim((string)($body['check_date'] ?? date('Y-m-d')));
        $shiftCode = trim((string)($body['shift_code'] ?? 'ช'));
        $equipmentId = (int)($body['equipment_id'] ?? 0);
        $checkerName = trim((string)($body['checker_name'] ?? ''));
        $checkerId = !empty($body['checker_id']) ? (int)$body['checker_id'] : null;
        $note = trim((string)($body['note'] ?? ''));
        $details = is_array($body['details'] ?? null) ? $body['details'] : [];

        if ($equipmentId <= 0 || $checkerName === '') {
            echo json_encode(['status' => 'error', 'message' => 'ข้อมูลอุปกรณ์หรือผู้ตรวจไม่ครบถ้วน'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $hasIssue = false;
        $failedLabels = [];
        foreach ($details as $d) {
            if (($d['status'] ?? 'PASS') === 'FAIL') {
                $hasIssue = true;
                if (!empty($d['label'])) {
                    $failedLabels[] = $d['label'] . (!empty($d['remark']) ? " ({$d['remark']})" : '');
                }
            }
        }
        $overallStatus = $hasIssue ? 'ISSUE' : 'NORMAL';

        $pdo2->beginTransaction();
        $stFind = $pdo2->prepare("SELECT id FROM lr_check_sessions WHERE check_date = ? AND shift_code = ? AND equipment_id = ? LIMIT 1");
        $stFind->execute([$checkDate, $shiftCode, $equipmentId]);
        $existingId = (int)($stFind->fetchColumn() ?: 0);

        if ($existingId > 0) {
            $pdo2->prepare("UPDATE lr_check_sessions SET checker_id = ?, checker_name = ?, overall_status = ?, note = ? WHERE id = ?")
                ->execute([$checkerId, $checkerName, $overallStatus, $note, $existingId]);
            $pdo2->prepare("DELETE FROM lr_check_details WHERE session_id = ?")->execute([$existingId]);
            $sessionId = $existingId;
        } else {
            $pdo2->prepare("INSERT INTO lr_check_sessions (check_date, shift_code, equipment_id, checker_id, checker_name, overall_status, note) VALUES (?, ?, ?, ?, ?, ?, ?)")
                ->execute([$checkDate, $shiftCode, $equipmentId, $checkerId, $checkerName, $overallStatus, $note]);
            $sessionId = (int)$pdo2->lastInsertId();
        }

        $stInsDet = $pdo2->prepare("INSERT INTO lr_check_details (session_id, checklist_item_id, status, measured_value, used_qty, remaining_qty, remark) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stUpdCurrQty = $pdo2->prepare("UPDATE lr_checklist_items SET current_qty = ? WHERE id = ?");
        foreach ($details as $d) {
            $itemId = (int)($d['checklist_item_id'] ?? 0);
            if ($itemId <= 0) continue;
            $st = in_array($d['status'] ?? '', ['PASS', 'FAIL', 'NA'], true) ? $d['status'] : 'PASS';
            $val = trim((string)($d['measured_value'] ?? ''));
            $usedQty = (isset($d['used_qty']) && $d['used_qty'] !== '' && $d['used_qty'] !== null) ? (float)$d['used_qty'] : null;
            $remQty = (isset($d['remaining_qty']) && $d['remaining_qty'] !== '' && $d['remaining_qty'] !== null) ? (float)$d['remaining_qty'] : null;
            $rem = trim((string)($d['remark'] ?? ''));
            $stInsDet->execute([$sessionId, $itemId, $st, $val, $usedQty, $remQty, $rem]);
            if ($remQty !== null) {
                $stUpdCurrQty->execute([$remQty, $itemId]);
            }
        }
        $pdo2->commit();

        // Optional MOPH Notify when an equipment issue is found
        if ($hasIssue) {
            $notifyChannel = (string)($pdo2->query("SELECT setting_value FROM lr_settings WHERE setting_key = 'notify_channel' LIMIT 1")->fetchColumn() ?: '');
            if ($notifyChannel !== '') {
                $stEq = $pdo2->prepare("SELECT code, name FROM lr_equipments WHERE id = ? LIMIT 1");
                $stEq->execute([$equipmentId]);
                $eqInfo = $stEq->fetch(PDO::FETCH_ASSOC);
                $eqTitle = $eqInfo ? "[{$eqInfo['code']}] {$eqInfo['name']}" : "อุปกรณ์ #{$equipmentId}";
                $msg = "⚠️ แจ้งเตือนตรวจพบอุปกรณ์ห้องคลอดชำรุด/ไม่พร้อม\n"
                    . "อุปกรณ์: {$eqTitle}\n"
                    . "วันที่: {$checkDate} (เวร {$shiftCode})\n"
                    . "ผู้ตรวจ: {$checkerName}\n"
                    . (!empty($failedLabels) ? "รายการที่พบปัญหา:\n- " . implode("\n- ", $failedLabels) : '')
                    . ($note !== '' ? "\nหมายเหตุ: {$note}" : '');
                @sendMophNotifyToChannel($pdo2, $notifyChannel, ['messages' => [['type' => 'text', 'text' => $msg]]]);
            }
        }

        echo json_encode(['status' => 'success', 'session_id' => $sessionId, 'overall_status' => $overallStatus], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'save_equipment') {
        $id = (int)($body['id'] ?? 0);
        $code = trim((string)($body['code'] ?? ''));
        $name = trim((string)($body['name'] ?? ''));
        $category = trim((string)($body['category'] ?? 'ช่วยชีวิตฉุกเฉิน'));
        $frequency = in_array($body['frequency'] ?? '', ['SHIFT', 'DAILY', 'WEEKLY', 'MONTHLY'], true) ? $body['frequency'] : 'SHIFT';
        $location = trim((string)($body['location'] ?? 'ห้องคลอด (LR)'));
        $sortOrder = (int)($body['sort_order'] ?? 100);
        $items = is_array($body['items'] ?? null) ? $body['items'] : [];

        if ($code === '' || $name === '') {
            echo json_encode(['status' => 'error', 'message' => 'กรุณาระบุรหัสและชื่ออุปกรณ์'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $pdo2->beginTransaction();
        if ($id > 0) {
            $pdo2->prepare("UPDATE lr_equipments SET code = ?, name = ?, category = ?, frequency = ?, location = ?, sort_order = ? WHERE id = ?")
                ->execute([$code, $name, $category, $frequency, $location, $sortOrder, $id]);
        } else {
            $pdo2->prepare("INSERT INTO lr_equipments (code, name, category, frequency, location, sort_order) VALUES (?, ?, ?, ?, ?, ?)")
                ->execute([$code, $name, $category, $frequency, $location, $sortOrder]);
            $id = (int)$pdo2->lastInsertId();
        }

        $pdo2->prepare("UPDATE lr_checklist_items SET active = 0 WHERE equipment_id = ?")->execute([$id]);
        $stIns = $pdo2->prepare("INSERT INTO lr_checklist_items (equipment_id, item_label, check_type, unit_label, min_val, max_val, target_qty, current_qty, sort_order, active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
        $stUpd = $pdo2->prepare("UPDATE lr_checklist_items SET item_label = ?, check_type = ?, unit_label = ?, min_val = ?, max_val = ?, target_qty = ?, sort_order = ?, active = 1 WHERE id = ? AND equipment_id = ?");

        foreach ($items as $idx => $it) {
            $label = trim((string)($it['item_label'] ?? ''));
            if ($label === '') continue;
            $cType = in_array($it['check_type'] ?? '', ['PASS_FAIL', 'NUMBER', 'TEXT', 'STOCK'], true) ? $it['check_type'] : 'PASS_FAIL';
            $unit = trim((string)($it['unit_label'] ?? ''));
            $minV = ($it['min_val'] !== '' && $it['min_val'] !== null) ? (float)$it['min_val'] : null;
            $maxV = ($it['max_val'] !== '' && $it['max_val'] !== null) ? (float)$it['max_val'] : null;
            $targetQ = (isset($it['target_qty']) && $it['target_qty'] !== '' && $it['target_qty'] !== null) ? (float)$it['target_qty'] : null;
            $itId = (int)($it['id'] ?? 0);
            $ord = ($idx + 1) * 10;

            if ($itId > 0) {
                $stUpd->execute([$label, $cType, $unit, $minV, $maxV, $targetQ, $ord, $itId, $id]);
            } else {
                $stIns->execute([$id, $label, $cType, $unit, $minV, $maxV, $targetQ, $targetQ, $ord]);
            }
        }
        $pdo2->commit();

        echo json_encode(['status' => 'success', 'id' => $id], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'delete_equipment') {
        $id = (int)($body['id'] ?? 0);
        if ($id > 0) {
            $pdo2->prepare("UPDATE lr_equipments SET active = 0 WHERE id = ?")->execute([$id]);
        }
        echo json_encode(['status' => 'success'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'save_settings') {
        $notifyChannel = trim((string)($body['notify_channel'] ?? ''));
        $pdo2->prepare("INSERT INTO lr_settings (setting_key, setting_value) VALUES ('notify_channel', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")
            ->execute([$notifyChannel]);
        echo json_encode(['status' => 'success'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'monthly_report') {
        $year = (int)($_GET['year'] ?? date('Y'));
        if ($year > 2400) $year -= 543;
        $month = (int)($_GET['month'] ?? date('n'));
        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $month, $year);

        $eqs = $pdo2->query("
            SELECT e.id, e.code, e.name, e.category, e.frequency,
                   ci.check_type, ci.unit_label, ci.target_qty, ci.min_val, ci.max_val
            FROM lr_equipments e
            LEFT JOIN lr_checklist_items ci ON ci.equipment_id = e.id AND ci.active = 1
            WHERE e.active = 1
            GROUP BY e.id
            ORDER BY e.sort_order ASC, e.id ASC
        ")->fetchAll(PDO::FETCH_ASSOC);
        $st = $pdo2->prepare("SELECT equipment_id, DAY(check_date) AS d, shift_code, overall_status, checker_name, updated_at FROM lr_check_sessions WHERE YEAR(check_date) = ? AND MONTH(check_date) = ?");
        $st->execute([$year, $month]);

        $matrix = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $matrix[(int)$r['equipment_id']][(int)$r['d']][$r['shift_code']] = [
                'status' => $r['overall_status'],
                'checker' => $r['checker_name'],
                'updated_at' => $r['updated_at']
            ];
        }

        echo json_encode([
            'status' => 'success',
            'year' => $year,
            'month' => $month,
            'days_in_month' => $daysInMonth,
            'equipments' => $eqs,
            'matrix' => $matrix
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Unknown action'], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo2->inTransaction()) $pdo2->rollBack();
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}

