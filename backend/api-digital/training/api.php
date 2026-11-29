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
} catch (PDOException $e) {
    // ignore if already exists
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? 'init';
    try {
        if ($action === 'init') {
            $cStmt = $pdo2->query("SELECT * FROM training_courses ORDER BY sort_order ASC, id ASC");
            $courses = $cStmt ? $cStmt->fetchAll(PDO::FETCH_ASSOC) : [];

            $certStmt = $pdo2->query("SELECT * FROM staff_certificates ORDER BY trained_date DESC, id DESC");
            $certificates = $certStmt ? $certStmt->fetchAll(PDO::FETCH_ASSOC) : [];

            echo json_encode([
                'status' => 'success',
                'courses' => $courses,
                'certificates' => $certificates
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
        if ($action === 'save_course') {
            $id = (int)($jsonInput['id'] ?? 0);
            $courseName = trim((string)($jsonInput['course_name'] ?? ''));
            $description = trim((string)($jsonInput['description'] ?? ''));
            $validityMonths = max(0, (int)($jsonInput['validity_months'] ?? 12));
            $hours = max(0, (float)($jsonInput['hours'] ?? 0));
            $rawTargetType = (string)($jsonInput['target_type'] ?? 'all');
            $targetType = in_array($rawTargetType, ['all', 'heads', 'departments'], true) ? $rawTargetType : 'all';
            $targetDeptIds = $jsonInput['target_dept_ids'] ?? [];
            $deptIdsJson = is_array($targetDeptIds) ? json_encode(array_values($targetDeptIds)) : (string)$targetDeptIds;
            $isRequired = !empty($jsonInput['is_required']) ? 1 : 0;

            if ($courseName === '') {
                throw new Exception('กรุณาระบุชื่อหลักสูตร');
            }

            if ($id > 0) {
                $stmt = $pdo2->prepare("
                    UPDATE training_courses
                    SET course_name = ?, description = ?, validity_months = ?, hours = ?, target_type = ?, target_dept_ids = ?, is_required = ?
                    WHERE id = ?
                ");
                $stmt->execute([$courseName, $description ?: null, $validityMonths, $hours, $targetType, $deptIdsJson, $isRequired, $id]);
            } else {
                $maxOrder = (int)$pdo2->query("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM training_courses")->fetchColumn();
                $stmt = $pdo2->prepare("
                    INSERT INTO training_courses (course_name, description, validity_months, hours, target_type, target_dept_ids, is_required, sort_order)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$courseName, $description ?: null, $validityMonths, $hours, $targetType, $deptIdsJson, $isRequired, $maxOrder]);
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

            $fileUrl = null;
            $fileName = null;
            if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
                $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'];
                $origName = $_FILES['file']['name'];
                $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed, true)) {
                    throw new Exception('รองรับเฉพาะไฟล์รูปภาพ (JPG, PNG, WEBP) หรือ PDF');
                }
                if ($_FILES['file']['size'] > 15 * 1024 * 1024) {
                    throw new Exception('ขนาดไฟล์ต้องไม่เกิน 15 MB');
                }
                $backendRoot = realpath(__DIR__ . '/../../');
                $uploadDir = $backendRoot . '/uploads/certificates/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }
                $newFilename = uniqid('cert_', true) . '.' . $ext;
                if (!move_uploaded_file($_FILES['file']['tmp_name'], $uploadDir . $newFilename)) {
                    throw new Exception('ไม่สามารถบันทึกไฟล์ใบประกาศได้');
                }
                $fileUrl = '/uploads/certificates/' . $newFilename;
                $fileName = $origName;
            }

            $uploadedBy = $userData['FULLNAME'] ?? $userData['username'] ?? 'system';
            $stmt = $pdo2->prepare("
                INSERT INTO staff_certificates
                    (person_id, person_name, department_id, department_name, course_id, trained_date, expire_date, file_url, file_name, note, uploaded_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $personId,
                $personName,
                $deptId !== '' ? $deptId : null,
                $deptName !== '' ? $deptName : null,
                $courseId,
                $trainedDate,
                $expireDate !== '' ? $expireDate : null,
                $fileUrl,
                $fileName,
                $note !== '' ? $note : null,
                $uploadedBy
            ]);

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

