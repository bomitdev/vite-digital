<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require '../../config.php';

try {
    $data = json_decode(file_get_contents("php://input"), true) ?: [];
    $id = (int)($data['id'] ?? 0);
    $fileName = trim((string)($data['file_name'] ?? ''));

    if ($id <= 0 || $fileName === '') {
        echo json_encode(["status" => "error", "message" => "กรุณาระบุข้อมูลและชื่อเอกสารให้ครบถ้วน"], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmt = $pdo2->prepare("UPDATE pdf_files SET file_name = ? WHERE id = ?");
    $stmt->execute([$fileName, $id]);

    echo json_encode([
        "status" => "success",
        "message" => "แก้ไขชื่อเอกสารเรียบร้อยแล้ว",
        "id" => $id,
        "file_name" => $fileName
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}

