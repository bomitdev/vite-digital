<?php
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../cors.php';

header("Content-Type: application/json; charset=utf-8");

if (!isset($pdo2)) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection missing.']);
    exit;
}

function ensureDeptScheduleTables(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS dept_schedule_groups (
            id INT AUTO_INCREMENT PRIMARY KEY,
            department_id INT NULL,
            department_name VARCHAR(255) NOT NULL,
            title VARCHAR(255) NOT NULL,
            notify_channel VARCHAR(100) NULL,
            notify_enabled TINYINT(1) DEFAULT 0,
            notify_days VARCHAR(50) DEFAULT '1,2,3,4,5,6,7',
            notify_time VARCHAR(5) DEFAULT '08:00',
            notify_shift_codes TEXT NULL,
            last_notified_date DATE NULL,
            shift_types_json TEXT NULL,
            active TINYINT(1) DEFAULT 1,
            created_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $extraCols = [
        'notify_channel' => "ALTER TABLE dept_schedule_groups ADD COLUMN notify_channel VARCHAR(100) NULL AFTER title",
        'notify_enabled' => "ALTER TABLE dept_schedule_groups ADD COLUMN notify_enabled TINYINT(1) DEFAULT 0 AFTER notify_channel",
        'notify_days' => "ALTER TABLE dept_schedule_groups ADD COLUMN notify_days VARCHAR(50) DEFAULT '1,2,3,4,5,6,7' AFTER notify_enabled",
        'notify_time' => "ALTER TABLE dept_schedule_groups ADD COLUMN notify_time VARCHAR(5) DEFAULT '08:00' AFTER notify_days",
        'notify_shift_codes' => "ALTER TABLE dept_schedule_groups ADD COLUMN notify_shift_codes TEXT NULL AFTER notify_time",
        'last_notified_date' => "ALTER TABLE dept_schedule_groups ADD COLUMN last_notified_date DATE NULL AFTER notify_shift_codes",
        'scheduler_name' => "ALTER TABLE dept_schedule_groups ADD COLUMN scheduler_name VARCHAR(255) NULL AFTER last_notified_date",
        'scheduler_position' => "ALTER TABLE dept_schedule_groups ADD COLUMN scheduler_position VARCHAR(255) NULL AFTER scheduler_name"
    ];
    foreach ($extraCols as $colName => $alterSql) {
        $colChk = $pdo->query("SHOW COLUMNS FROM dept_schedule_groups LIKE '$colName'")->fetch(PDO::FETCH_ASSOC);
        if (!$colChk) {
            $pdo->exec($alterSql);
        }
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS dept_schedule_members (
            id INT AUTO_INCREMENT PRIMARY KEY,
            group_id INT NOT NULL,
            person_id INT NULL,
            person_name VARCHAR(255) NOT NULL,
            phone VARCHAR(50) NULL,
            sort_order INT DEFAULT 0,
            ot_rate_workday DECIMAL(10,2) NULL DEFAULT NULL,
            ot_rate_holiday DECIMAL(10,2) NULL DEFAULT NULL,
            ot_rate_special DECIMAL(10,2) NULL DEFAULT NULL,
            active TINYINT(1) DEFAULT 1,
            INDEX idx_group (group_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $memberExtraCols = [
        'ot_rate_workday' => "ALTER TABLE dept_schedule_members ADD COLUMN ot_rate_workday DECIMAL(10,2) NULL DEFAULT NULL AFTER sort_order",
        'ot_rate_holiday' => "ALTER TABLE dept_schedule_members ADD COLUMN ot_rate_holiday DECIMAL(10,2) NULL DEFAULT NULL AFTER ot_rate_workday",
        'ot_rate_special' => "ALTER TABLE dept_schedule_members ADD COLUMN ot_rate_special DECIMAL(10,2) NULL DEFAULT NULL AFTER ot_rate_holiday"
    ];
    foreach ($memberExtraCols as $colName => $alterSql) {
        $colChk = $pdo->query("SHOW COLUMNS FROM dept_schedule_members LIKE '$colName'")->fetch(PDO::FETCH_ASSOC);
        if (!$colChk) {
            $pdo->exec($alterSql);
        }
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS dept_schedule_entries (
            id INT AUTO_INCREMENT PRIMARY KEY,
            group_id INT NOT NULL,
            member_id INT NOT NULL,
            duty_year INT NOT NULL,
            duty_month INT NOT NULL,
            duty_day INT NOT NULL,
            shift_code VARCHAR(50) NOT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_entry (group_id, member_id, duty_year, duty_month, duty_day),
            INDEX idx_period (group_id, duty_year, duty_month)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS dept_schedule_user_permissions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            group_id INT NOT NULL,
            user_id INT NOT NULL,
            user_name VARCHAR(255) NOT NULL,
            access_level ENUM('ADMIN', 'STAFF', 'VIEWER') DEFAULT 'STAFF',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_group_user (group_id, user_id),
            INDEX idx_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

function getUserGroupAccessLevel(PDO $pdo, int $group_id, int $user_id, int $is_admin, int $user_dept_id = 0): ?string {
    if ($is_admin) return 'ADMIN';
    if (!$group_id) return null;
    if ($user_id > 0) {
        $stmt = $pdo->prepare("SELECT access_level FROM dept_schedule_user_permissions WHERE group_id = ? AND user_id = ? LIMIT 1");
        $stmt->execute([$group_id, $user_id]);
        $lvl = $stmt->fetchColumn();
        if ($lvl) return $lvl;
    }
    if ($user_dept_id > 0) {
        $stmtDept = $pdo->prepare("SELECT id FROM dept_schedule_groups WHERE id = ? AND department_id = ? AND active = 1 LIMIT 1");
        $stmtDept->execute([$group_id, $user_dept_id]);
        if ($stmtDept->fetchColumn()) {
            return 'VIEWER';
        }
    }
    return null;
}

function defaultShiftTypes() {
    return [
        ['code' => 'ช', 'label' => 'เวรเช้า', 'color' => '#0ea5e9'],
        ['code' => 'บ', 'label' => 'เวรบ่าย', 'color' => '#f59e0b'],
        ['code' => 'ด', 'label' => 'เวรดึก', 'color' => '#6366f1'],
        ['code' => 'Call', 'label' => 'On-Call', 'color' => '#10b981'],
    ];
}

try {
    ensureDeptScheduleTables($pdo2);

    $method = $_SERVER['REQUEST_METHOD'];
    $body = [];
    if ($method === 'POST') {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) $body = $decoded;
    }

    $action = $_GET['action'] ?? ($body['action'] ?? 'groups');
    $req_user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : (int)($body['user_id'] ?? 0);
    $req_is_admin = isset($_GET['is_admin']) ? (int)$_GET['is_admin'] : (int)($body['is_admin'] ?? 0);
    $req_dept_id = isset($_GET['user_department_id']) ? (int)$_GET['user_department_id'] : (isset($_GET['department_id']) ? (int)$_GET['department_id'] : (int)($body['user_department_id'] ?? 0));

    // Ensure table exists
    $pdo2->exec("
        CREATE TABLE IF NOT EXISTS dept_schedule_locks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            group_id INT NOT NULL,
            duty_year INT NOT NULL,
            duty_month INT NOT NULL,
            is_locked TINYINT(1) NOT NULL DEFAULT 0,
            locked_by VARCHAR(255) DEFAULT '',
            locked_at DATETIME DEFAULT NULL,
            UNIQUE KEY uk_group_ym (group_id, duty_year, duty_month)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    function getScheduleLockInfo(PDO $pdo2, int $group_id, int $year, int $month): array {
        $st = $pdo2->prepare("SELECT is_locked, locked_by, locked_at FROM dept_schedule_locks WHERE group_id = ? AND duty_year = ? AND duty_month = ? LIMIT 1");
        $st->execute([$group_id, $year, $month]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row || !(int)$row['is_locked']) {
            return ['is_locked' => false, 'locked_by' => '', 'locked_at' => null];
        }
        return [
            'is_locked' => true,
            'locked_by' => (string)($row['locked_by'] ?? ''),
            'locked_at' => $row['locked_at'] ?? null
        ];
    }

    if ($action === 'moph_channels') {
        require_once __DIR__ . '/../../moph_notify_helper.php';
        ensureMophNotifyChannelsTable($pdo2);
        $stCh = $pdo2->query("SELECT channel_code, channel_name, description, is_active FROM moph_notify_channels WHERE is_active = 1 ORDER BY sort_order ASC, id ASC");
        echo json_encode(['status' => 'success', 'data' => $stCh->fetchAll(PDO::FETCH_ASSOC)], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'groups') {
        if ($req_is_admin) {
            $stmt = $pdo2->query("
                SELECT g.*,
                       'ADMIN' as access_level,
                       (SELECT COUNT(*) FROM dept_schedule_members m WHERE m.group_id = g.id AND m.active = 1) as member_count,
                       (SELECT COUNT(*) FROM dept_schedule_user_permissions p WHERE p.group_id = g.id) as user_count
                FROM dept_schedule_groups g
                WHERE g.active = 1
                ORDER BY g.department_name ASC, g.id ASC
            ");
            $groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } elseif ($req_user_id > 0 || $req_dept_id > 0) {
            $stmt = $pdo2->prepare("
                SELECT g.*,
                       COALESCE(p.access_level, 'VIEWER') as access_level,
                       (SELECT COUNT(*) FROM dept_schedule_members m WHERE m.group_id = g.id AND m.active = 1) as member_count,
                       (SELECT COUNT(*) FROM dept_schedule_user_permissions p2 WHERE p2.group_id = g.id) as user_count
                FROM dept_schedule_groups g
                LEFT JOIN dept_schedule_user_permissions p ON p.group_id = g.id AND p.user_id = ?
                WHERE g.active = 1
                  AND (p.user_id IS NOT NULL OR (? > 0 AND g.department_id = ?))
                ORDER BY g.department_name ASC, g.id ASC
            ");
            $stmt->execute([$req_user_id, $req_dept_id, $req_dept_id]);
            $groups = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $groups = [];
        }

        foreach ($groups as &$g) {
            $shifts = json_decode($g['shift_types_json'] ?? '', true);
            $g['shift_types'] = is_array($shifts) && !empty($shifts) ? $shifts : defaultShiftTypes();
            $g['id'] = (int)$g['id'];
            $g['department_id'] = $g['department_id'] ? (int)$g['department_id'] : null;
            $g['member_count'] = (int)$g['member_count'];
            $g['user_count'] = (int)($g['user_count'] ?? 0);
            $g['notify_enabled'] = (int)($g['notify_enabled'] ?? 0);
            $g['notify_days'] = $g['notify_days'] ?: '1,2,3,4,5,6,7';
            $g['notify_time'] = $g['notify_time'] ?: '08:00';
            $decodedNotifyShifts = json_decode($g['notify_shift_codes'] ?? '', true);
            $g['notify_shift_codes'] = is_array($decodedNotifyShifts) ? array_values($decodedNotifyShifts) : [];
            $g['leader_name'] = '';
            $g['leader_position'] = '';
            $g['leader_role'] = '';
            $g['main_department_name'] = '';
            $g['book_num'] = '';

            if (isset($pdo3)) {
                try {
                    $leaderId = null;
                    $bookNum = '';
                    $mainDeptName = '';
                    if ($g['department_id']) {
                        $stLeader = $pdo3->prepare("
                            SELECT COALESCE(NULLIF(ds.LEADER_HR_ID, ''), NULLIF(d.LEADER_HR_ID, '')) AS leader_id,
                                   COALESCE(NULLIF(ds.BOOK_NUM, ''), NULLIF(d.BOOK_NUM, ''), '') AS book_num,
                                   COALESCE(d.HR_DEPARTMENT_NAME, '') AS main_dept_name
                            FROM hr_department_sub ds
                            LEFT JOIN hr_department d ON ds.HR_DEPARTMENT_ID = d.HR_DEPARTMENT_ID
                            WHERE ds.HR_DEPARTMENT_SUB_ID = ?
                            LIMIT 1
                        ");
                        $stLeader->execute([$g['department_id']]);
                        $ldRow = $stLeader->fetch(PDO::FETCH_ASSOC);
                        $leaderId = $ldRow['leader_id'] ?? null;
                        $bookNum = trim((string)($ldRow['book_num'] ?? ''));
                        $mainDeptName = trim((string)($ldRow['main_dept_name'] ?? ''));
                    }
                    if ((!$leaderId || $mainDeptName === '') && !empty($g['department_name'])) {
                        $stLeader2 = $pdo3->prepare("
                            SELECT COALESCE(NULLIF(ds.LEADER_HR_ID, ''), NULLIF(d.LEADER_HR_ID, '')) AS leader_id,
                                   COALESCE(NULLIF(ds.BOOK_NUM, ''), NULLIF(d.BOOK_NUM, ''), '') AS book_num,
                                   COALESCE(d.HR_DEPARTMENT_NAME, '') AS main_dept_name
                            FROM hr_department_sub ds
                            LEFT JOIN hr_department d ON ds.HR_DEPARTMENT_ID = d.HR_DEPARTMENT_ID
                            WHERE ds.HR_DEPARTMENT_SUB_NAME = ? OR d.HR_DEPARTMENT_NAME = ?
                            LIMIT 1
                        ");
                        $stLeader2->execute([$g['department_name'], $g['department_name']]);
                        $ldRow2 = $stLeader2->fetch(PDO::FETCH_ASSOC);
                        if (!$leaderId) {
                            $leaderId = $ldRow2['leader_id'] ?? null;
                        }
                        if ($bookNum === '') {
                            $bookNum = trim((string)($ldRow2['book_num'] ?? ''));
                        }
                        if ($mainDeptName === '') {
                            $mainDeptName = trim((string)($ldRow2['main_dept_name'] ?? ''));
                        }
                    }
                    $g['book_num'] = $bookNum;
                    $g['main_department_name'] = $mainDeptName;
                    $roleDeptName = $mainDeptName !== '' ? $mainDeptName : trim((string)$g['department_name']);
                    $g['leader_role'] = $roleDeptName !== '' ? ('หัวหน้า' . $roleDeptName) : '';
                    if ($leaderId) {
                        $stPerson = $pdo3->prepare("
                            SELECT TRIM(CONCAT(COALESCE(pf.HR_PREFIX_NAME, ''), p.HR_FNAME, ' ', p.HR_LNAME)) AS fullname,
                                   TRIM(COALESCE(p.POSITION_IN_WORK, '')) AS pos_in_work,
                                   TRIM(COALESCE(pos.HR_POSITION_NAME, '')) AS hr_pos_name,
                                   TRIM(COALESCE(hl.HR_LEVEL_NAME, '')) AS hr_level_name
                            FROM hr_person p
                            LEFT JOIN hr_prefix pf ON p.HR_PREFIX_ID = pf.HR_PREFIX_ID
                            LEFT JOIN hr_position pos ON p.HR_POSITION_ID = pos.HR_POSITION_ID
                            LEFT JOIN hr_level hl ON p.HR_LEVEL_ID = hl.HR_LEVEL_ID
                            WHERE p.ID = ?
                            LIMIT 1
                        ");
                        $stPerson->execute([(int)$leaderId]);
                        $pRow = $stPerson->fetch(PDO::FETCH_ASSOC);
                        if ($pRow) {
                            $g['leader_name'] = trim((string)($pRow['fullname'] ?? ''));
                            $hrPosName = (string)($pRow['hr_pos_name'] ?? '');
                            $hrLevelName = (string)($pRow['hr_level_name'] ?? '');
                            $posInWork = (string)($pRow['pos_in_work'] ?? '');
                            if (mb_strpos($hrPosName, 'รักษาการในตำแหน่ง') !== false) {
                                $baseRank = ($posInWork !== '' && mb_strpos($posInWork, 'หัวหน้า') === false) ? $posInWork : 'นายแพทย์ชำนาญการ';
                                $g['leader_position'] = $baseRank . ' รักษาการในตำแหน่ง';
                            } else {
                                $g['leader_position'] = trim($hrPosName . $hrLevelName);
                            }
                        }
                    }
                } catch (Throwable $e) {
                    // ignore HR lookup errors
                }
            }
        }
        echo json_encode(['status' => 'success', 'data' => $groups], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'group_users') {
        $group_id = (int)($_GET['group_id'] ?? 0);
        $stmt = $pdo2->prepare("
            SELECT id, group_id, user_id, user_name, access_level, created_at
            FROM dept_schedule_user_permissions
            WHERE group_id = ?
            ORDER BY FIELD(access_level, 'ADMIN', 'STAFF', 'VIEWER'), user_name ASC
        ");
        $stmt->execute([$group_id]);
        echo json_encode(['status' => 'success', 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'save_group_user') {
        $group_id = (int)($body['group_id'] ?? 0);
        $target_user_id = (int)($body['target_user_id'] ?? 0);
        $target_user_name = trim($body['target_user_name'] ?? '');
        $access_level = strtoupper(trim($body['access_level'] ?? 'STAFF'));
        if (!in_array($access_level, ['ADMIN', 'STAFF', 'VIEWER'])) $access_level = 'STAFF';

        $callerAccess = getUserGroupAccessLevel($pdo2, $group_id, $req_user_id, $req_is_admin);
        if ($callerAccess !== 'ADMIN') {
            echo json_encode(['status' => 'error', 'message' => 'เฉพาะผู้ดูแลระบบหรือ Admin ของกลุ่มงานเท่านั้นที่กำหนดสิทธิ์ได้'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if ($group_id <= 0 || $target_user_id <= 0 || $target_user_name === '') {
            echo json_encode(['status' => 'error', 'message' => 'ข้อมูลผู้ใช้งานไม่ครบถ้วน'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $stmt = $pdo2->prepare("
            INSERT INTO dept_schedule_user_permissions (group_id, user_id, user_name, access_level)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE user_name = VALUES(user_name), access_level = VALUES(access_level)
        ");
        $stmt->execute([$group_id, $target_user_id, $target_user_name, $access_level]);
        echo json_encode(['status' => 'success'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'remove_group_user') {
        $perm_id = (int)($body['id'] ?? 0);
        $group_id = (int)($body['group_id'] ?? 0);
        $callerAccess = getUserGroupAccessLevel($pdo2, $group_id, $req_user_id, $req_is_admin);
        if ($callerAccess !== 'ADMIN') {
            echo json_encode(['status' => 'error', 'message' => 'ไม่มีสิทธิ์ลบผู้ใช้งาน'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $stmt = $pdo2->prepare("DELETE FROM dept_schedule_user_permissions WHERE id = ? AND group_id = ?");
        $stmt->execute([$perm_id, $group_id]);
        echo json_encode(['status' => 'success'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'save_group') {
        $id = !empty($body['id']) ? (int)$body['id'] : 0;
        $department_id = !empty($body['department_id']) ? (int)$body['department_id'] : null;
        $department_name = trim($body['department_name'] ?? '');
        $title = trim($body['title'] ?? '');
        $notify_channel = trim((string)($body['notify_channel'] ?? ''));
        $notify_enabled = !empty($body['notify_enabled']) && $notify_channel !== '' ? 1 : 0;
        $notify_days_raw = $body['notify_days'] ?? '1,2,3,4,5,6,7';
        if (is_array($notify_days_raw)) {
            $notify_days = implode(',', array_filter(array_map('intval', $notify_days_raw), fn($d) => $d >= 1 && $d <= 7));
        } else {
            $notify_days = trim((string)$notify_days_raw);
        }
        if ($notify_days === '') $notify_days = '1,2,3,4,5,6,7';
        $notify_time = trim((string)($body['notify_time'] ?? '08:00'));
        if (!preg_match('/^\d{2}:\d{2}$/', $notify_time)) $notify_time = '08:00';
        $notify_shift_codes_raw = $body['notify_shift_codes'] ?? [];
        $notify_shift_codes = is_array($notify_shift_codes_raw)
            ? array_values(array_unique(array_filter(array_map('trim', $notify_shift_codes_raw), fn($c) => $c !== '')))
            : [];
        $notifyShiftCodesJson = !empty($notify_shift_codes) ? json_encode($notify_shift_codes, JSON_UNESCAPED_UNICODE) : null;
        $shift_types = $body['shift_types'] ?? defaultShiftTypes();
        $scheduler_name = trim((string)($body['scheduler_name'] ?? ''));
        $scheduler_position = trim((string)($body['scheduler_position'] ?? ''));
        $created_by = !empty($body['created_by']) ? (int)$body['created_by'] : null;

        if ($department_name === '' || $title === '') {
            echo json_encode(['status' => 'error', 'message' => 'กรุณาระบุชื่อกลุ่มงานและชื่อตารางเวร'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $shiftJson = json_encode($shift_types, JSON_UNESCAPED_UNICODE);

        if ($id > 0) {
            $callerAccess = getUserGroupAccessLevel($pdo2, $id, $req_user_id, $req_is_admin);
            if ($callerAccess !== 'ADMIN') {
                echo json_encode(['status' => 'error', 'message' => 'เฉพาะผู้ดูแลตารางเวรกลุ่มงานเท่านั้นที่แก้ไขการตั้งค่าได้'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $stmt = $pdo2->prepare("
                UPDATE dept_schedule_groups
                SET department_id = ?, department_name = ?, title = ?, notify_channel = ?, notify_enabled = ?, notify_days = ?, notify_time = ?, notify_shift_codes = ?, scheduler_name = ?, scheduler_position = ?, shift_types_json = ?
                WHERE id = ?
            ");
            $stmt->execute([$department_id, $department_name, $title, $notify_channel !== '' ? $notify_channel : null, $notify_enabled, $notify_days, $notify_time, $notifyShiftCodesJson, $scheduler_name !== '' ? $scheduler_name : null, $scheduler_position !== '' ? $scheduler_position : null, $shiftJson, $id]);
        } else {
            if (!$req_is_admin) {
                echo json_encode(['status' => 'error', 'message' => 'เฉพาะผู้ดูแลระบบเท่านั้นที่สร้างกลุ่มตารางเวรใหม่ได้'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $stmt = $pdo2->prepare("
                INSERT INTO dept_schedule_groups (department_id, department_name, title, notify_channel, notify_enabled, notify_days, notify_time, notify_shift_codes, scheduler_name, scheduler_position, shift_types_json, created_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$department_id, $department_name, $title, $notify_channel !== '' ? $notify_channel : null, $notify_enabled, $notify_days, $notify_time, $notifyShiftCodesJson, $scheduler_name !== '' ? $scheduler_name : null, $scheduler_position !== '' ? $scheduler_position : null, $shiftJson, $created_by]);
            $id = (int)$pdo2->lastInsertId();
        }

        echo json_encode(['status' => 'success', 'id' => $id], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'delete_group') {
        $id = (int)($body['id'] ?? 0);
        $callerAccess = getUserGroupAccessLevel($pdo2, $id, $req_user_id, $req_is_admin);
        if ($callerAccess !== 'ADMIN') {
            echo json_encode(['status' => 'error', 'message' => 'ไม่มีสิทธิ์ลบกลุ่มตารางเวรนี้'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if ($id > 0) {
            $stmt = $pdo2->prepare("UPDATE dept_schedule_groups SET active = 0 WHERE id = ?");
            $stmt->execute([$id]);
        }
        echo json_encode(['status' => 'success'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'get_schedule') {
        $group_id = (int)($_GET['group_id'] ?? 0);
        $year = (int)($_GET['year'] ?? date('Y'));
        $month = (int)($_GET['month'] ?? date('n'));

        $accessLevel = getUserGroupAccessLevel($pdo2, $group_id, $req_user_id, $req_is_admin, $req_dept_id);
        if (!$accessLevel) {
            echo json_encode(['status' => 'error', 'message' => 'คุณไม่มีสิทธิ์เข้าถึงตารางเวรกลุ่มงานนี้'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $stmtG = $pdo2->prepare("SELECT * FROM dept_schedule_groups WHERE id = ? AND active = 1");
        $stmtG->execute([$group_id]);
        $group = $stmtG->fetch(PDO::FETCH_ASSOC);
        if (!$group) {
            echo json_encode(['status' => 'error', 'message' => 'ไม่พบกลุ่มตารางเวร'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $shifts = json_decode($group['shift_types_json'] ?? '', true);
        $group['shift_types'] = is_array($shifts) && !empty($shifts) ? $shifts : defaultShiftTypes();
        $group['access_level'] = $accessLevel;

        $stmtM = $pdo2->prepare("
            SELECT id, group_id, person_id, person_name, phone, sort_order, ot_rate_workday, ot_rate_holiday, ot_rate_special
            FROM dept_schedule_members
            WHERE group_id = ? AND active = 1
            ORDER BY sort_order ASC, id ASC
        ");
        $stmtM->execute([$group_id]);
        $members = $stmtM->fetchAll(PDO::FETCH_ASSOC);

        $stmtE = $pdo2->prepare("
            SELECT member_id, duty_day, shift_code
            FROM dept_schedule_entries
            WHERE group_id = ? AND duty_year = ? AND duty_month = ?
        ");
        $stmtE->execute([$group_id, $year, $month]);
        $entriesMap = [];
        while ($row = $stmtE->fetch(PDO::FETCH_ASSOC)) {
            $mid = (string)$row['member_id'];
            $day = (string)$row['duty_day'];
            if (!isset($entriesMap[$mid])) $entriesMap[$mid] = [];
            $entriesMap[$mid][$day] = $row['shift_code'];
        }

        $posMap = [];
        if (isset($pdo3) && !empty($members)) {
            $personIds = array_values(array_unique(array_filter(array_map(function ($x) {
                return (int)($x['person_id'] ?? 0);
            }, $members))));
            if (!empty($personIds)) {
                try {
                    $ph = implode(',', array_fill(0, count($personIds), '?'));
                    $stPos = $pdo3->prepare("
                        SELECT p.ID,
                               TRIM(COALESCE(p.POSITION_IN_WORK, '')) AS pos_in_work,
                               TRIM(COALESCE(pos.HR_POSITION_NAME, '')) AS hr_pos_name,
                               TRIM(COALESCE(hl.HR_LEVEL_NAME, '')) AS hr_level_name
                        FROM hr_person p
                        LEFT JOIN hr_position pos ON p.HR_POSITION_ID = pos.HR_POSITION_ID
                        LEFT JOIN hr_level hl ON p.HR_LEVEL_ID = hl.HR_LEVEL_ID
                        WHERE p.ID IN ($ph)
                    ");
                    $stPos->execute($personIds);
                    while ($pr = $stPos->fetch(PDO::FETCH_ASSOC)) {
                        $hp = (string)($pr['hr_pos_name'] ?? '');
                        $hlv = (string)($pr['hr_level_name'] ?? '');
                        $piw = (string)($pr['pos_in_work'] ?? '');
                        if (mb_strpos($hp, 'รักษาการในตำแหน่ง') !== false) {
                            $posMap[(int)$pr['ID']] = $piw !== '' ? $piw : $hp;
                        } else {
                            $posMap[(int)$pr['ID']] = trim($hp . $hlv);
                        }
                    }
                } catch (Throwable $e) {
                    // ignore position lookup errors
                }
            }
        }

        foreach ($members as &$m) {
            $m['id'] = (int)$m['id'];
            $m['person_id'] = $m['person_id'] ? (int)$m['person_id'] : null;
            $m['position_name'] = ($m['person_id'] && isset($posMap[$m['person_id']])) ? $posMap[$m['person_id']] : '';
            $m['duties'] = $entriesMap[(string)$m['id']] ?? (object)[];
        }

        $lockInfo = getScheduleLockInfo($pdo2, $group_id, $year, $month);

        echo json_encode([
            'status' => 'success',
            'data' => [
                'group' => $group,
                'members' => $members,
                'lock_info' => $lockInfo
            ]
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'add_members') {
        $group_id = (int)($body['group_id'] ?? 0);
        $callerAccess = getUserGroupAccessLevel($pdo2, $group_id, $req_user_id, $req_is_admin);
        if (!in_array($callerAccess, ['ADMIN', 'STAFF'])) {
            echo json_encode(['status' => 'error', 'message' => 'ไม่มีสิทธิ์แก้ไขรายชื่อในตารางเวรนี้'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $items = $body['members'] ?? [];
        if ($group_id <= 0 || !is_array($items) || empty($items)) {
            echo json_encode(['status' => 'error', 'message' => 'ข้อมูลไม่ครบถ้วน'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $maxOrder = (int)$pdo2->query("SELECT COALESCE(MAX(sort_order), 0) FROM dept_schedule_members WHERE group_id = $group_id")->fetchColumn();
        $chk = $pdo2->prepare("SELECT id, active FROM dept_schedule_members WHERE group_id = ? AND person_name = ? LIMIT 1");
        $reactivate = $pdo2->prepare("UPDATE dept_schedule_members SET active = 1, phone = COALESCE(NULLIF(?, ''), phone), person_id = COALESCE(?, person_id) WHERE id = ?");
        $ins = $pdo2->prepare("INSERT INTO dept_schedule_members (group_id, person_id, person_name, phone, sort_order) VALUES (?, ?, ?, ?, ?)");

        foreach ($items as $it) {
            $name = trim($it['person_name'] ?? '');
            if ($name === '') continue;
            $pid = !empty($it['person_id']) ? (int)$it['person_id'] : null;
            $phone = trim($it['phone'] ?? '');

            $chk->execute([$group_id, $name]);
            $existing = $chk->fetch(PDO::FETCH_ASSOC);
            if ($existing) {
                $reactivate->execute([$phone, $pid, $existing['id']]);
            } else {
                $maxOrder++;
                $ins->execute([$group_id, $pid, $name, $phone, $maxOrder]);
            }
        }

        echo json_encode(['status' => 'success'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'remove_member') {
        $member_id = (int)($body['member_id'] ?? 0);
        if ($member_id > 0) {
            $stmt = $pdo2->prepare("UPDATE dept_schedule_members SET active = 0 WHERE id = ?");
            $stmt->execute([$member_id]);
        }
        echo json_encode(['status' => 'success'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'save_member_ot_rates') {
        $group_id = (int)($body['group_id'] ?? 0);
        $rates = $body['rates'] ?? [];
        $callerAccess = getUserGroupAccessLevel($pdo2, $group_id, $req_user_id, $req_is_admin, $req_dept_id);
        if (!in_array($callerAccess, ['ADMIN', 'STAFF'])) {
            echo json_encode(['status' => 'error', 'message' => 'ไม่มีสิทธิ์แก้ไขเรท OT ในกลุ่มงานนี้'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if ($group_id > 0 && is_array($rates) && !empty($rates)) {
            $pdo2->beginTransaction();
            $upd = $pdo2->prepare("
                UPDATE dept_schedule_members
                SET ot_rate_workday = ?, ot_rate_holiday = ?, ot_rate_special = ?
                WHERE id = ? AND group_id = ?
            ");
            foreach ($rates as $r) {
                $mid = (int)($r['member_id'] ?? 0);
                if ($mid <= 0) continue;
                $w = ($r['ot_rate_workday'] !== null && $r['ot_rate_workday'] !== '') ? (float)$r['ot_rate_workday'] : null;
                $h = ($r['ot_rate_holiday'] !== null && $r['ot_rate_holiday'] !== '') ? (float)$r['ot_rate_holiday'] : null;
                $s = ($r['ot_rate_special'] !== null && $r['ot_rate_special'] !== '') ? (float)$r['ot_rate_special'] : null;
                $upd->execute([$w, $h, $s, $mid, $group_id]);
            }
            $pdo2->commit();
        }
        echo json_encode(['status' => 'success'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'reorder_members') {
        $group_id = (int)($body['group_id'] ?? 0);
        $member_ids = $body['member_ids'] ?? [];
        $callerAccess = getUserGroupAccessLevel($pdo2, $group_id, $req_user_id, $req_is_admin);
        if (!in_array($callerAccess, ['ADMIN', 'STAFF'])) {
            echo json_encode(['status' => 'error', 'message' => 'ไม่มีสิทธิ์เรียงลำดับรายชื่อในตารางเวรนี้'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if ($group_id > 0 && is_array($member_ids) && !empty($member_ids)) {
            $pdo2->beginTransaction();
            $upd = $pdo2->prepare("UPDATE dept_schedule_members SET sort_order = ? WHERE id = ? AND group_id = ?");
            $pos = 1;
            foreach ($member_ids as $mid) {
                $midInt = (int)$mid;
                if ($midInt > 0) {
                    $upd->execute([$pos++, $midInt, $group_id]);
                }
            }
            $pdo2->commit();
        }
        echo json_encode(['status' => 'success'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'set_cell') {
        $group_id = (int)($body['group_id'] ?? 0);
        $callerAccess = getUserGroupAccessLevel($pdo2, $group_id, $req_user_id, $req_is_admin);
        if (!in_array($callerAccess, ['ADMIN', 'STAFF'])) {
            echo json_encode(['status' => 'error', 'message' => 'ไม่มีสิทธิ์แก้ไขตารางเวรนี้'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $member_id = (int)($body['member_id'] ?? 0);
        $year = (int)($body['year'] ?? 0);
        $month = (int)($body['month'] ?? 0);
        $day = (int)($body['day'] ?? 0);
        $shift_code = trim($body['shift_code'] ?? '');

        if ($group_id <= 0 || $member_id <= 0 || $year <= 0 || $month <= 0 || $day <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'ข้อมูลไม่ครบถ้วน'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $lockInfo = getScheduleLockInfo($pdo2, $group_id, $year, $month);
        if ($lockInfo['is_locked']) {
            echo json_encode(['status' => 'error', 'message' => 'ตารางเวรเดือนนี้ถูกล็อกไว้แล้ว กรุณาปลดล็อกก่อนแก้ไข'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($shift_code === '') {
            $del = $pdo2->prepare("
                DELETE FROM dept_schedule_entries
                WHERE group_id = ? AND member_id = ? AND duty_year = ? AND duty_month = ? AND duty_day = ?
            ");
            $del->execute([$group_id, $member_id, $year, $month, $day]);
        } else {
            $up = $pdo2->prepare("
                INSERT INTO dept_schedule_entries (group_id, member_id, duty_year, duty_month, duty_day, shift_code)
                VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE shift_code = VALUES(shift_code)
            ");
            $up->execute([$group_id, $member_id, $year, $month, $day, $shift_code]);
        }

        echo json_encode(['status' => 'success'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'toggle_lock') {
        $group_id = (int)($body['group_id'] ?? 0);
        $year = (int)($body['year'] ?? 0);
        $month = (int)($body['month'] ?? 0);
        $is_locked = !empty($body['is_locked']) ? 1 : 0;
        $locked_by = trim((string)($body['locked_by'] ?? ''));

        $callerAccess = getUserGroupAccessLevel($pdo2, $group_id, $req_user_id, $req_is_admin);
        if (!in_array($callerAccess, ['ADMIN', 'STAFF'])) {
            echo json_encode(['status' => 'error', 'message' => 'ไม่มีสิทธิ์ล็อก/ปลดล็อกตารางเวรนี้'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($group_id <= 0 || $year <= 0 || $month <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'ข้อมูลไม่ครบถ้วน'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $stmt = $pdo2->prepare("
            INSERT INTO dept_schedule_locks (group_id, duty_year, duty_month, is_locked, locked_by, locked_at)
            VALUES (?, ?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE
                is_locked = VALUES(is_locked),
                locked_by = VALUES(locked_by),
                locked_at = NOW()
        ");
        $stmt->execute([$group_id, $year, $month, $is_locked, $locked_by]);

        echo json_encode([
            'status' => 'success',
            'data' => getScheduleLockInfo($pdo2, $group_id, $year, $month)
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'copy_prev_month') {
        $group_id = (int)($body['group_id'] ?? 0);
        $year = (int)($body['year'] ?? 0);
        $month = (int)($body['month'] ?? 0);

        if ($group_id <= 0 || $year <= 0 || $month <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'ข้อมูลไม่ครบถ้วน'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $lockInfo = getScheduleLockInfo($pdo2, $group_id, $year, $month);
        if ($lockInfo['is_locked']) {
            echo json_encode(['status' => 'error', 'message' => 'ตารางเวรเดือนนี้ถูกล็อกไว้แล้ว กรุณาปลดล็อกก่อนแก้ไข'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $prevMonth = $month - 1;
        $prevYear = $year;
        if ($prevMonth < 1) {
            $prevMonth = 12;
            $prevYear--;
        }

        $daysInTarget = (int)date('t', mktime(0, 0, 0, $month, 1, $year));

        $stmtPrev = $pdo2->prepare("
            SELECT member_id, duty_day, shift_code
            FROM dept_schedule_entries
            WHERE group_id = ? AND duty_year = ? AND duty_month = ? AND duty_day <= ?
        ");
        $stmtPrev->execute([$group_id, $prevYear, $prevMonth, $daysInTarget]);
        $rows = $stmtPrev->fetchAll(PDO::FETCH_ASSOC);

        if (empty($rows)) {
            echo json_encode(['status' => 'error', 'message' => 'ไม่พบข้อมูลเวรของเดือนก่อนหน้า'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $up = $pdo2->prepare("
            INSERT INTO dept_schedule_entries (group_id, member_id, duty_year, duty_month, duty_day, shift_code)
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE shift_code = VALUES(shift_code)
        ");
        $copied = 0;
        foreach ($rows as $r) {
            $up->execute([$group_id, $r['member_id'], $year, $month, $r['duty_day'], $r['shift_code']]);
            $copied++;
        }

        echo json_encode(['status' => 'success', 'copied' => $copied], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'send_today_notify') {
        $group_id = (int)($body['group_id'] ?? 0);
        $callerAccess = getUserGroupAccessLevel($pdo2, $group_id, $req_user_id, $req_is_admin, $req_dept_id);
        if (!in_array($callerAccess, ['ADMIN', 'STAFF'])) {
            echo json_encode(['status' => 'error', 'message' => 'ไม่มีสิทธิ์ส่งแจ้งเตือนตารางเวรนี้'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $stmtG = $pdo2->prepare("SELECT * FROM dept_schedule_groups WHERE id = ? AND active = 1");
        $stmtG->execute([$group_id]);
        $group = $stmtG->fetch(PDO::FETCH_ASSOC);
        if (!$group || empty($group['notify_channel'])) {
            echo json_encode(['status' => 'error', 'message' => 'ยังไม่ได้ตั้งค่า Channel MOPH Notify สำหรับกลุ่มงานนี้'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        require_once __DIR__ . '/../../moph_notify_helper.php';
        require_once __DIR__ . '/notify_helper.php';
        $payload = buildDeptScheduleFlexPayload($pdo2, $group, date('Y-m-d'), false);
        if (!$payload) {
            echo json_encode(['status' => 'error', 'message' => 'ไม่พบรายการเวรในช่วง 14 วันข้างหน้า'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $res = sendMophNotifyToChannel($pdo2, $group['notify_channel'], $payload);

        if (!empty($res['ok'])) {
            echo json_encode(['status' => 'success', 'message' => 'ส่งแจ้งเตือนเข้า MOPH Notify เรียบร้อยแล้ว'], JSON_UNESCAPED_UNICODE);
        } else {
            $errMsg = $res['curl_error'] ?: ($res['decoded']['message'] ?? "HTTP {$res['http_code']}");
            echo json_encode(['status' => 'error', 'message' => 'ส่งแจ้งเตือนไม่สำเร็จ: ' . $errMsg], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    if ($action === 'test_notify') {
        if (!$req_is_admin && $req_user_id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'ไม่มีสิทธิ์ทดสอบส่งแจ้งเตือน'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $channel_code = trim((string)($body['channel_code'] ?? ''));
        $title = trim((string)($body['title'] ?? 'ตารางเวรกลุ่มงาน'));
        $group_id = (int)($body['group_id'] ?? 0);
        if ($channel_code === '') {
            echo json_encode(['status' => 'error', 'message' => 'กรุณาเลือก Channel MOPH Notify ก่อน'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $groupData = ['id' => $group_id, 'title' => $title, 'department_name' => '', 'shift_types_json' => '[]'];
        if ($group_id > 0) {
            $stG = $pdo2->prepare("SELECT * FROM dept_schedule_groups WHERE id = ? LIMIT 1");
            $stG->execute([$group_id]);
            $found = $stG->fetch(PDO::FETCH_ASSOC);
            if ($found) {
                $groupData = $found;
                if ($title !== '') $groupData['title'] = $title;
            }
        }
        if (isset($body['notify_shift_codes']) && is_array($body['notify_shift_codes'])) {
            $groupData['notify_shift_codes'] = $body['notify_shift_codes'];
        }

        require_once __DIR__ . '/../../moph_notify_helper.php';
        require_once __DIR__ . '/notify_helper.php';
        $payload = buildDeptScheduleFlexPayload($pdo2, $groupData, date('Y-m-d'), true);
        $res = sendMophNotifyToChannel($pdo2, $channel_code, $payload);

        if (!empty($res['ok'])) {
            echo json_encode(['status' => 'success', 'message' => 'ส่ง Flex Message ทดสอบเข้า MOPH Notify เรียบร้อยแล้ว'], JSON_UNESCAPED_UNICODE);
        } else {
            $errMsg = $res['curl_error'] ?: ($res['decoded']['message'] ?? "HTTP {$res['http_code']}");
            echo json_encode(['status' => 'error', 'message' => 'ส่งแจ้งเตือนไม่สำเร็จ: ' . $errMsg], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    echo json_encode(['status' => 'error', 'message' => 'Unknown action'], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}

