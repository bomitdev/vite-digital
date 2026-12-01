<?php
header("Content-Type: application/json; charset=UTF-8");
require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../cors.php';
require_once __DIR__ . '/../../auth_utils.php';

if (!isset($pdo2)) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection missing.']);
    exit;
}

try {
    $pdo2->exec("
        CREATE TABLE IF NOT EXISTS training_courses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            course_name VARCHAR(255) NOT NULL,
            category VARCHAR(100) NULL DEFAULT 'ทั่วไป',
            description TEXT NULL DEFAULT NULL,
            validity_months INT NOT NULL DEFAULT 12,
            hours DECIMAL(5,1) NOT NULL DEFAULT 0,
            target_type VARCHAR(20) NOT NULL DEFAULT 'all',
            target_dept_ids TEXT NULL DEFAULT NULL,
            is_required TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $colChk = $pdo2->query("SHOW COLUMNS FROM training_courses LIKE 'category'");
    $colInfo = $colChk ? $colChk->fetch(PDO::FETCH_ASSOC) : null;
    if (!$colInfo) {
        $pdo2->exec("ALTER TABLE training_courses ADD COLUMN category TEXT NULL AFTER course_name");
    } elseif (stripos((string)($colInfo['Type'] ?? ''), 'varchar') !== false) {
        $pdo2->exec("ALTER TABLE training_courses MODIFY COLUMN category TEXT NULL");
    }

    $extraCourseCols = [
        'fiscal_year' => "ALTER TABLE training_courses ADD COLUMN fiscal_year INT NOT NULL DEFAULT 2570 AFTER category",
        'course_type' => "ALTER TABLE training_courses ADD COLUMN course_type VARCHAR(50) NULL DEFAULT 'บังคับ' AFTER fiscal_year",
        'provider' => "ALTER TABLE training_courses ADD COLUMN provider VARCHAR(255) NULL DEFAULT NULL AFTER course_type",
        'course_url' => "ALTER TABLE training_courses ADD COLUMN course_url TEXT NULL DEFAULT NULL AFTER provider",
        'course_note' => "ALTER TABLE training_courses ADD COLUMN course_note TEXT NULL DEFAULT NULL AFTER description",
        'required_files' => "ALTER TABLE training_courses ADD COLUMN required_files INT NOT NULL DEFAULT 1 AFTER hours",
        'required_file_names' => "ALTER TABLE training_courses ADD COLUMN required_file_names TEXT NULL DEFAULT NULL AFTER required_files",
        'is_active' => "ALTER TABLE training_courses ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER is_required"
    ];
    foreach ($extraCourseCols as $colName => $alterSql) {
        $chk = $pdo2->query("SHOW COLUMNS FROM training_courses LIKE '{$colName}'");
        $cRow = $chk ? $chk->fetch(PDO::FETCH_ASSOC) : null;
        if (!$cRow) {
            $pdo2->exec($alterSql);
        } elseif ($colName === 'course_url' && stripos((string)($cRow['Type'] ?? ''), 'varchar') !== false) {
            $pdo2->exec("ALTER TABLE training_courses MODIFY COLUMN course_url TEXT NULL");
        }
    }

    $pdo2->exec("
        CREATE TABLE IF NOT EXISTS training_categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            color VARCHAR(50) NULL DEFAULT 'purple',
            sort_order INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $catColChk = $pdo2->query("SHOW COLUMNS FROM training_categories LIKE 'color'");
    if ($catColChk && !$catColChk->fetch(PDO::FETCH_ASSOC)) {
        $pdo2->exec("ALTER TABLE training_categories ADD COLUMN color VARCHAR(50) NULL DEFAULT 'purple' AFTER name");
    }

    $catCount = (int)$pdo2->query("SELECT COUNT(*) FROM training_categories")->fetchColumn();
    if ($catCount === 0) {
        $defaults = [
            'ทั่วไป',
            'การช่วยชีวิต (CPR)',
            'การป้องกันการติดเชื้อ (IC)',
            'ความปลอดภัยทางไซเบอร์ / PDPA',
            'พัฒนาคุณภาพ (HA)',
            'บริหาร / ภาวะผู้นำ',
            'วิชาชีพเฉพาะทาง'
        ];
        $insCat = $pdo2->prepare("INSERT INTO training_categories (name, sort_order) VALUES (?, ?)");
        foreach ($defaults as $idx => $cname) {
            $insCat->execute([$cname, $idx + 1]);
        }
    }

    $pdo2->exec("
        CREATE TABLE IF NOT EXISTS staff_certificates (
            id INT AUTO_INCREMENT PRIMARY KEY,
            person_id VARCHAR(50) NOT NULL,
            person_name VARCHAR(255) NOT NULL,
            department_id VARCHAR(50) NULL DEFAULT NULL,
            department_name VARCHAR(255) NULL DEFAULT NULL,
            course_id INT NOT NULL,
            trained_date DATE NOT NULL,
            expire_date DATE NULL DEFAULT NULL,
            file_url VARCHAR(500) NULL DEFAULT NULL,
            file_name VARCHAR(255) NULL DEFAULT NULL,
            note TEXT NULL DEFAULT NULL,
            uploaded_by VARCHAR(100) NULL DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_person_course (person_id, course_id),
            INDEX idx_course (course_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $certExtraCols = [
        'slot_index' => "ALTER TABLE staff_certificates ADD COLUMN slot_index INT NOT NULL DEFAULT 0 AFTER course_id",
        'sub_title' => "ALTER TABLE staff_certificates ADD COLUMN sub_title VARCHAR(255) NULL DEFAULT NULL AFTER slot_index"
    ];
    foreach ($certExtraCols as $colName => $alterSql) {
        $chk = $pdo2->query("SHOW COLUMNS FROM staff_certificates LIKE '{$colName}'");
        if ($chk && !$chk->fetch(PDO::FETCH_ASSOC)) {
            $pdo2->exec($alterSql);
        }
    }

    $pdo2->exec("
        CREATE TABLE IF NOT EXISTS training_staff_categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            person_id VARCHAR(50) NOT NULL,
            fiscal_year INT NOT NULL DEFAULT 2570,
            category_name TEXT NOT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_person_year (person_id, fiscal_year)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $scColChk = $pdo2->query("SHOW COLUMNS FROM training_staff_categories LIKE 'category_name'");
    $scColInfo = $scColChk ? $scColChk->fetch(PDO::FETCH_ASSOC) : null;
    if ($scColInfo && stripos((string)($scColInfo['Type'] ?? ''), 'varchar') !== false) {
        $pdo2->exec("ALTER TABLE training_staff_categories MODIFY COLUMN category_name TEXT NOT NULL");
    }
} catch (PDOException $e) {
    // ignore if already exists
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? 'init';
    try {
        if ($action === 'init') {
            $cStmt = $pdo2->query("SELECT * FROM training_courses ORDER BY sort_order ASC, id ASC");
            $courses = $cStmt ? $cStmt->fetchAll(PDO::FETCH_ASSOC) : [];

            $catStmt = $pdo2->query("SELECT * FROM training_categories ORDER BY sort_order ASC, id ASC");
            $categories = $catStmt ? $catStmt->fetchAll(PDO::FETCH_ASSOC) : [];

            $certStmt = $pdo2->query("SELECT * FROM staff_certificates ORDER BY trained_date DESC, id DESC");
            $certificates = $certStmt ? $certStmt->fetchAll(PDO::FETCH_ASSOC) : [];

            $scStmt = $pdo2->query("SELECT person_id, fiscal_year, category_name FROM training_staff_categories");
            $staffCategories = $scStmt ? $scStmt->fetchAll(PDO::FETCH_ASSOC) : [];

            $leaderIds = [];
            try {
                $gStmt = $pdo2->query("SELECT DISTINCT leader_id FROM dept_schedule_groups WHERE leader_id IS NOT NULL AND leader_id != ''");
                if ($gStmt) {
                    foreach ($gStmt->fetchAll(PDO::FETCH_COLUMN) as $lid) {
                        $leaderIds[(string)$lid] = true;
                    }
                }
            } catch (Exception $e) {
                // ignore
            }
            if (isset($pdo3)) {
                try {
                    $hStmt = $pdo3->query("SELECT DISTINCT LEADER_HR_ID FROM hr_department_sub WHERE LEADER_HR_ID IS NOT NULL AND LEADER_HR_ID != ''");
                    if ($hStmt) {
                        foreach ($hStmt->fetchAll(PDO::FETCH_COLUMN) as $lid) {
                            $leaderIds[(string)$lid] = true;
                        }
                    }
                } catch (Exception $e) {
                    // ignore if column does not exist
                }
                try {
                    $dStmt = $pdo3->query("SELECT DISTINCT LEADER_HR_ID FROM hr_department WHERE LEADER_HR_ID IS NOT NULL AND LEADER_HR_ID != ''");
                    if ($dStmt) {
                        foreach ($dStmt->fetchAll(PDO::FETCH_COLUMN) as $lid) {
                            $leaderIds[(string)$lid] = true;
                        }
                    }
                } catch (Exception $e) {
                    // ignore
                }
            }

            echo json_encode([
                'status' => 'success',
                'courses' => $courses,
                'categories' => $categories,
                'certificates' => $certificates,
                'staff_categories' => $staffCategories,
                'leader_ids' => array_keys($leaderIds)
            ]);
            exit;
        }
        echo json_encode(['status' => 'error', 'message' => 'Unknown action']);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

$userData = authGuard();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $jsonInput = null;
    if ($action === '') {
        $jsonInput = json_decode(file_get_contents('php://input'), true);
        $action = $jsonInput['action'] ?? '';
    }

    try {
        if ($action === 'save_category') {
            $id = (int)($jsonInput['id'] ?? 0);
            $name = trim((string)($jsonInput['name'] ?? ''));
            $color = trim((string)($jsonInput['color'] ?? 'purple'));
            if ($name === '') throw new Exception('กรุณาระบุชื่อหมวดหมู่');
            if ($id > 0) {
                $pdo2->prepare("UPDATE training_categories SET name = ?, color = ? WHERE id = ?")->execute([$name, $color, $id]);
            } else {
                $maxOrd = (int)$pdo2->query("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM training_categories")->fetchColumn();
                $pdo2->prepare("INSERT INTO training_categories (name, color, sort_order) VALUES (?, ?, ?)")->execute([$name, $color, $maxOrd]);
                $id = (int)$pdo2->lastInsertId();
            }
            echo json_encode(['status' => 'success', 'id' => $id, 'message' => 'บันทึกหมวดหมู่เรียบร้อยแล้ว']);
            exit;
        }

        if ($action === 'delete_category') {
            $id = (int)($jsonInput['id'] ?? 0);
            if ($id <= 0) throw new Exception('ไม่พบรหัสหมวดหมู่');
            $pdo2->prepare("DELETE FROM training_categories WHERE id = ?")->execute([$id]);
            echo json_encode(['status' => 'success', 'message' => 'ลบหมวดหมู่เรียบร้อยแล้ว']);
            exit;
        }

        if ($action === 'save_staff_category') {
            $personId = trim((string)($jsonInput['person_id'] ?? ''));
            $fiscalYear = (int)($jsonInput['fiscal_year'] ?? 2570);
            $categoryName = trim((string)($jsonInput['category_name'] ?? ''));
            if ($personId === '') throw new Exception('ไม่พบรหัสบุคลากร');

            if ($categoryName === '') {
                $pdo2->prepare("DELETE FROM training_staff_categories WHERE person_id = ? AND fiscal_year = ?")
                    ->execute([$personId, $fiscalYear]);
            } else {
                $pdo2->prepare("
                    INSERT INTO training_staff_categories (person_id, fiscal_year, category_name)
                    VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE category_name = VALUES(category_name)
                ")->execute([$personId, $fiscalYear, $categoryName]);
            }
            echo json_encode(['status' => 'success', 'message' => 'บันทึกหมวดบุคลากรเรียบร้อยแล้ว']);
            exit;
        }

        if ($action === 'bulk_save_staff_categories') {
            $items = $jsonInput['items'] ?? [];
            $fiscalYear = (int)($jsonInput['fiscal_year'] ?? 2570);
            if (!is_array($items) || empty($items)) {
                throw new Exception('ไม่มีรายการบุคลากรสำหรับบันทึก');
            }
            $pdo2->beginTransaction();
            $delStmt = $pdo2->prepare("DELETE FROM training_staff_categories WHERE person_id = ? AND fiscal_year = ?");
            $upsStmt = $pdo2->prepare("
                INSERT INTO training_staff_categories (person_id, fiscal_year, category_name)
                VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE category_name = VALUES(category_name)
            ");
            foreach ($items as $it) {
                $pid = trim((string)($it['person_id'] ?? ''));
                $cat = trim((string)($it['category_name'] ?? ''));
                if ($pid === '') continue;
                if ($cat === '') {
                    $delStmt->execute([$pid, $fiscalYear]);
                } else {
                    $upsStmt->execute([$pid, $fiscalYear, $cat]);
                }
            }
            $pdo2->commit();
            echo json_encode(['status' => 'success', 'count' => count($items), 'message' => 'บันทึกหมวดบุคลากรเรียบร้อยแล้ว']);
            exit;
        }

        if ($action === 'copy_fiscal_year') {
            $fromYear = (int)($jsonInput['from_year'] ?? 0);
            $toYear = (int)($jsonInput['to_year'] ?? 0);
            if ($fromYear <= 0 || $toYear <= 0 || $fromYear === $toYear) {
                throw new Exception('กรุณาระบุปีงบประมาณต้นทางและปลายทางให้ถูกต้อง');
            }
            $srcStmt = $pdo2->prepare("SELECT * FROM training_courses WHERE fiscal_year = ? ORDER BY sort_order ASC, id ASC");
            $srcStmt->execute([$fromYear]);
            $srcRows = $srcStmt->fetchAll(PDO::FETCH_ASSOC);
            if (empty($srcRows)) {
                throw new Exception("ไม่พบหลักสูตรในปีงบ {$fromYear}");
            }
            $ins = $pdo2->prepare("
                INSERT INTO training_courses
                    (course_name, category, fiscal_year, course_type, provider, course_url, description, course_note, validity_months, hours, required_files, required_file_names, target_type, target_dept_ids, is_required, is_active, sort_order)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($srcRows as $r) {
                $ins->execute([
                    $r['course_name'],
                    $r['category'],
                    $toYear,
                    $r['course_type'] ?? 'บังคับ',
                    $r['provider'] ?? null,
                    $r['course_url'] ?? null,
                    $r['description'] ?? null,
                    $r['course_note'] ?? null,
                    (int)($r['validity_months'] ?? 12),
                    (float)($r['hours'] ?? 0),
                    max(1, (int)($r['required_files'] ?? 1)),
                    $r['required_file_names'] ?? null,
                    $r['target_type'] ?? 'all',
                    $r['target_dept_ids'] ?? null,
                    (int)($r['is_required'] ?? 1),
                    (int)($r['is_active'] ?? 1),
                    (int)($r['sort_order'] ?? 0)
                ]);
            }
            echo json_encode(['status' => 'success', 'count' => count($srcRows), 'message' => 'คัดลอกหลักสูตรเรียบร้อยแล้ว']);
            exit;
        }

        if ($action === 'save_course') {
            $id = (int)($jsonInput['id'] ?? 0);
            $courseName = trim((string)($jsonInput['course_name'] ?? ''));
            $category = trim((string)($jsonInput['category'] ?? 'ทั่วไป'));
            if ($category === '') $category = 'ทั่วไป';
            $fiscalYear = (int)($jsonInput['fiscal_year'] ?? 2570);
            $courseType = trim((string)($jsonInput['course_type'] ?? 'บังคับ'));
            $provider = trim((string)($jsonInput['provider'] ?? ''));
            $courseUrl = trim((string)($jsonInput['course_url'] ?? ''));
            $description = trim((string)($jsonInput['description'] ?? ''));
            $courseNote = trim((string)($jsonInput['course_note'] ?? ''));
            $validityMonths = max(0, (int)($jsonInput['validity_months'] ?? 12));
            $hours = max(0, (float)($jsonInput['hours'] ?? 0));
            $requiredFiles = max(1, (int)($jsonInput['required_files'] ?? 1));
            $rawFileNames = $jsonInput['required_file_names'] ?? [];
            $requiredFileNamesJson = is_array($rawFileNames)
                ? json_encode(array_values(array_map('strval', $rawFileNames)), JSON_UNESCAPED_UNICODE)
                : (string)$rawFileNames;
            $rawTargetType = (string)($jsonInput['target_type'] ?? 'all');
            $targetType = in_array($rawTargetType, ['all', 'heads', 'departments'], true) ? $rawTargetType : 'all';
            $targetDeptIds = $jsonInput['target_dept_ids'] ?? [];
            $deptIdsJson = is_array($targetDeptIds) ? json_encode(array_values($targetDeptIds)) : (string)$targetDeptIds;
            $isRequired = $courseType === 'บังคับ' ? 1 : (!empty($jsonInput['is_required']) ? 1 : 0);
            $isActive = isset($jsonInput['is_active']) ? (int)(bool)$jsonInput['is_active'] : 1;
            $sortOrder = (int)($jsonInput['sort_order'] ?? 0);

            if ($courseName === '') {
                throw new Exception('กรุณาระบุชื่อหลักสูตร');
            }

            if ($id > 0) {
                $stmt = $pdo2->prepare("
                    UPDATE training_courses
                    SET course_name = ?, category = ?, fiscal_year = ?, course_type = ?, provider = ?, course_url = ?, description = ?, course_note = ?, validity_months = ?, hours = ?, required_files = ?, required_file_names = ?, target_type = ?, target_dept_ids = ?, is_required = ?, is_active = ?, sort_order = ?
                    WHERE id = ?
                ");
                $stmt->execute([$courseName, $category, $fiscalYear, $courseType, $provider ?: null, $courseUrl ?: null, $description ?: null, $courseNote ?: null, $validityMonths, $hours, $requiredFiles, $requiredFileNamesJson ?: null, $targetType, $deptIdsJson, $isRequired, $isActive, $sortOrder, $id]);
            } else {
                if ($sortOrder <= 0) {
                    $sortOrder = (int)$pdo2->query("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM training_courses")->fetchColumn();
                }
                $stmt = $pdo2->prepare("
                    INSERT INTO training_courses (course_name, category, fiscal_year, course_type, provider, course_url, description, course_note, validity_months, hours, required_files, required_file_names, target_type, target_dept_ids, is_required, is_active, sort_order)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$courseName, $category, $fiscalYear, $courseType, $provider ?: null, $courseUrl ?: null, $description ?: null, $courseNote ?: null, $validityMonths, $hours, $requiredFiles, $requiredFileNamesJson ?: null, $targetType, $deptIdsJson, $isRequired, $isActive, $sortOrder]);
                $id = (int)$pdo2->lastInsertId();
            }

            echo json_encode(['status' => 'success', 'id' => $id, 'message' => 'บันทึกหลักสูตรเรียบร้อยแล้ว']);
            exit;
        }

        if ($action === 'delete_course') {
            $id = (int)($jsonInput['id'] ?? 0);
            if ($id <= 0) throw new Exception('ไม่พบรหัสหลักสูตร');
            $pdo2->prepare("DELETE FROM staff_certificates WHERE course_id = ?")->execute([$id]);
            $pdo2->prepare("DELETE FROM training_courses WHERE id = ?")->execute([$id]);
            echo json_encode(['status' => 'success', 'message' => 'ลบหลักสูตรเรียบร้อยแล้ว']);
            exit;
        }

        if ($action === 'upload_certificate') {
            $personId = trim((string)($_POST['person_id'] ?? ''));
            $personName = trim((string)($_POST['person_name'] ?? ''));
            $deptId = trim((string)($_POST['department_id'] ?? ''));
            $deptName = trim((string)($_POST['department_name'] ?? ''));
            $courseId = (int)($_POST['course_id'] ?? 0);
            $trainedDate = trim((string)($_POST['trained_date'] ?? ''));
            $expireDate = trim((string)($_POST['expire_date'] ?? ''));
            $note = trim((string)($_POST['note'] ?? ''));

            if ($personId === '' || $personName === '' || $courseId <= 0 || $trainedDate === '') {
                throw new Exception('กรุณากรอกข้อมูลเจ้าหน้าที่ หลักสูตร และวันที่อบรมให้ครบถ้วน');
            }

            // Auto-calculate expire_date if not provided
            if ($expireDate === '') {
                $cStmt = $pdo2->prepare("SELECT validity_months FROM training_courses WHERE id = ?");
                $cStmt->execute([$courseId]);
                $vMonths = (int)($cStmt->fetchColumn() ?: 0);
                if ($vMonths > 0) {
                    $dt = new DateTime($trainedDate);
                    $dt->modify("+{$vMonths} months");
                    $expireDate = $dt->format('Y-m-d');
                }
            }

            $uploadedFiles = [];
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'];
            $backendRoot = realpath(__DIR__ . '/../../');
            $uploadDir = $backendRoot . '/uploads/certificates/';

            $saveOneFile = function ($origName, $tmpName, $size, $err) use ($allowed, $uploadDir) {
                if ($err !== UPLOAD_ERR_OK) return null;
                $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed, true)) {
                    throw new Exception('รองรับเฉพาะไฟล์รูปภาพ (JPG, PNG, WEBP) หรือ PDF');
                }
                if ($size > 15 * 1024 * 1024) {
                    throw new Exception('ขนาดไฟล์ต้องไม่เกิน 15 MB');
                }
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $newFilename = uniqid('cert_', true) . '.' . $ext;
                if (!move_uploaded_file($tmpName, $uploadDir . $newFilename)) {
                    throw new Exception('ไม่สามารถบันทึกไฟล์ใบประกาศได้');
                }
                return ['url' => '/uploads/certificates/' . $newFilename, 'name' => $origName];
            };

            if (isset($_FILES['files']) && is_array($_FILES['files']['name'])) {
                $cnt = count($_FILES['files']['name']);
                for ($i = 0; $i < $cnt; $i++) {
                    $saved = $saveOneFile(
                        $_FILES['files']['name'][$i],
                        $_FILES['files']['tmp_name'][$i],
                        $_FILES['files']['size'][$i],
                        $_FILES['files']['error'][$i]
                    );
                    if ($saved) $uploadedFiles[] = $saved;
                }
            } elseif (isset($_FILES['file'])) {
                $saved = $saveOneFile(
                    $_FILES['file']['name'],
                    $_FILES['file']['tmp_name'],
                    $_FILES['file']['size'],
                    $_FILES['file']['error']
                );
                if ($saved) $uploadedFiles[] = $saved;
            }

            if (empty($uploadedFiles)) {
                $uploadedFiles[] = ['url' => null, 'name' => null];
            }

            $slotIndex = (int)($_POST['slot_index'] ?? 0);
            $subTitle = trim((string)($_POST['sub_title'] ?? ''));
            $uploadedBy = $userData['FULLNAME'] ?? $userData['username'] ?? 'system';
            $stmt = $pdo2->prepare("
                INSERT INTO staff_certificates
                    (person_id, person_name, department_id, department_name, course_id, slot_index, sub_title, trained_date, expire_date, file_url, file_name, note, uploaded_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($uploadedFiles as $idx => $uf) {
                $curSlot = $slotIndex > 0 ? ($slotIndex + $idx) : ($idx + 1);
                $stmt->execute([
                    $personId,
                    $personName,
                    $deptId !== '' ? $deptId : null,
                    $deptName !== '' ? $deptName : null,
                    $courseId,
                    $curSlot,
                    $subTitle !== '' ? $subTitle : null,
                    $trainedDate,
                    $expireDate !== '' ? $expireDate : null,
                    $uf['url'],
                    $uf['name'],
                    $note !== '' ? $note : null,
                    $uploadedBy
                ]);
            }

            echo json_encode([
                'status' => 'success',
                'id' => (int)$pdo2->lastInsertId(),
                'message' => 'บันทึกใบประกาศเรียบร้อยแล้ว'
            ]);
            exit;
        }

        if ($action === 'delete_certificate') {
            $id = (int)($jsonInput['id'] ?? $_POST['id'] ?? 0);
            if ($id <= 0) throw new Exception('ไม่พบรหัสใบประกาศ');

            $sel = $pdo2->prepare("SELECT file_url FROM staff_certificates WHERE id = ?");
            $sel->execute([$id]);
            $row = $sel->fetch(PDO::FETCH_ASSOC);

            $pdo2->prepare("DELETE FROM staff_certificates WHERE id = ?")->execute([$id]);

            if ($row && !empty($row['file_url']) && strpos($row['file_url'], '/uploads/certificates/') === 0) {
                $backendRoot = realpath(__DIR__ . '/../../');
                $path = $backendRoot . $row['file_url'];
                if (is_file($path)) {
                    @unlink($path);
                }
            }

            echo json_encode(['status' => 'success', 'message' => 'ลบใบประกาศเรียบร้อยแล้ว']);
            exit;
        }

        throw new Exception('ไม่รองรับคำสั่งนี้');
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        exit;
    }
}

