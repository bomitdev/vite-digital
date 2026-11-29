<?php
header("Content-Type: application/json; charset=UTF-8");
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../cors.php';
require_once __DIR__ . '/../auth_utils.php';

if (!isset($pdo2)) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection missing.']);
    exit;
}

try {
    $pdo2->exec("
        CREATE TABLE IF NOT EXISTS home_banners (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NULL DEFAULT NULL,
            image_url VARCHAR(500) NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
} catch (PDOException $e) {
    // ignore if table already exists or restricted
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $showAll = isset($_GET['all']) && $_GET['all'] === '1';
    try {
        $sql = $showAll
            ? "SELECT * FROM home_banners ORDER BY sort_order ASC, id ASC"
            : "SELECT * FROM home_banners WHERE is_active = 1 ORDER BY sort_order ASC, id ASC";
        $stmt = $pdo2->query($sql);
        $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        echo json_encode(['status' => 'success', 'data' => $rows]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

// Write operations require authentication
$userData = authGuard();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $jsonInput = null;
    if ($action === '') {
        $jsonInput = json_decode(file_get_contents('php://input'), true);
        $action = $jsonInput['action'] ?? '';
    }

    try {
        if ($action === 'upload') {
            if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
                throw new Exception('กรุณาเลือกไฟล์รูปภาพ');
            }
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed, true)) {
                throw new Exception('รองรับเฉพาะไฟล์รูปภาพ (jpg, jpeg, png, gif, webp)');
            }
            if ($_FILES['image']['size'] > 25 * 1024 * 1024) {
                throw new Exception('ขนาดไฟล์ต้องไม่เกิน 25 MB');
            }

            $backendRoot = realpath(__DIR__ . '/../');
            $uploadDir = $backendRoot . '/uploads/banners/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $newFilename = uniqid('banner_', true) . '.' . $ext;
            if (!move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $newFilename)) {
                throw new Exception('ไม่สามารถบันทึกไฟล์รูปภาพได้');
            }

            $imageUrl = '/uploads/banners/' . $newFilename;
            $title = trim((string)($_POST['title'] ?? ''));

            $maxOrderStmt = $pdo2->query("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM home_banners");
            $nextOrder = (int)$maxOrderStmt->fetchColumn();

            $stmt = $pdo2->prepare("INSERT INTO home_banners (title, image_url, sort_order, is_active) VALUES (?, ?, ?, 1)");
            $stmt->execute([$title !== '' ? $title : null, $imageUrl, $nextOrder]);

            echo json_encode([
                'status' => 'success',
                'message' => 'อัปโหลดภาพแบนเนอร์เรียบร้อยแล้ว',
                'id' => (int)$pdo2->lastInsertId()
            ]);
            exit;
        }

        if ($action === 'toggle') {
            $id = (int)($jsonInput['id'] ?? $_POST['id'] ?? 0);
            $isActive = (int)($jsonInput['is_active'] ?? $_POST['is_active'] ?? 1) ? 1 : 0;
            if ($id <= 0) throw new Exception('ไม่พบรหัสภาพ');
            $stmt = $pdo2->prepare("UPDATE home_banners SET is_active = ? WHERE id = ?");
            $stmt->execute([$isActive, $id]);
            echo json_encode(['status' => 'success', 'message' => 'อัปเดตสถานะเรียบร้อยแล้ว']);
            exit;
        }

        if ($action === 'reorder') {
            $ids = $jsonInput['ids'] ?? [];
            if (!is_array($ids)) throw new Exception('ข้อมูลลำดับไม่ถูกต้อง');
            $stmt = $pdo2->prepare("UPDATE home_banners SET sort_order = ? WHERE id = ?");
            foreach ($ids as $idx => $id) {
                $stmt->execute([$idx + 1, (int)$id]);
            }
            echo json_encode(['status' => 'success', 'message' => 'บันทึกลำดับภาพเรียบร้อยแล้ว']);
            exit;
        }

        if ($action === 'delete') {
            $id = (int)($jsonInput['id'] ?? $_POST['id'] ?? 0);
            if ($id <= 0) throw new Exception('ไม่พบรหัสภาพ');

            $sel = $pdo2->prepare("SELECT image_url FROM home_banners WHERE id = ?");
            $sel->execute([$id]);
            $row = $sel->fetch(PDO::FETCH_ASSOC);

            $del = $pdo2->prepare("DELETE FROM home_banners WHERE id = ?");
            $del->execute([$id]);

            if ($row && !empty($row['image_url']) && strpos($row['image_url'], '/uploads/banners/') === 0) {
                $backendRoot = realpath(__DIR__ . '/../');
                $filePath = $backendRoot . $row['image_url'];
                if (is_file($filePath)) {
                    @unlink($filePath);
                }
            }
            echo json_encode(['status' => 'success', 'message' => 'ลบภาพแบนเนอร์เรียบร้อยแล้ว']);
            exit;
        }

        throw new Exception('ไม่รองรับคำสั่งนี้');
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        exit;
    }
}

