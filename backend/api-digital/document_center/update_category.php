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
    $data = json_decode(file_get_contents("php://input"));

    $category_key = trim((string)($data->category_key ?? ''));
    $category_name = trim((string)($data->category_name ?? ''));

    if ($category_key === '' || $category_name === '') {
        echo json_encode(["status" => "error", "message" => "กรุณาระบุข้อมูลหมวดหมู่ให้ครบถ้วน"], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $stmt = $pdo2->prepare("UPDATE document_categories SET category_name = :name WHERE category_key = :key");
    $stmt->execute([':name' => $category_name, ':key' => $category_key]);

    echo json_encode([
        "status" => "success",
        "message" => "แก้ไขชื่อหมวดหมู่เรียบร้อยแล้ว",
        "category_key" => $category_key,
        "category_name" => $category_name
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}

