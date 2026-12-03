<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require '../../config.php';

try {
    $colChk = $pdo2->query("SHOW COLUMNS FROM document_categories LIKE 'parent_key'")->fetch(PDO::FETCH_ASSOC);
    if (!$colChk) {
        $pdo2->exec("ALTER TABLE document_categories ADD COLUMN parent_key VARCHAR(100) NULL DEFAULT NULL AFTER category_name");
    }

    $sql = "SELECT * FROM document_categories ORDER BY id ASC";
    $stmt = $pdo2->prepare($sql);
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $filesByCat = [];
    $fStmt = $pdo2->query("SELECT id, file_name, file_path, category FROM pdf_files ORDER BY uploaded_at DESC, id DESC");
    if ($fStmt) {
        foreach ($fStmt->fetchAll(PDO::FETCH_ASSOC) as $f) {
            $catKey = (string)($f['category'] ?? '');
            if ($catKey !== '') {
                $filesByCat[$catKey][] = $f;
            }
        }
    }
    foreach ($categories as &$cat) {
        $cat['files'] = $filesByCat[$cat['category_key']] ?? [];
    }
    unset($cat);

    echo json_encode(["status" => "success", "data" => $categories], JSON_UNESCAPED_UNICODE);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database error: " . $e->getMessage()]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Error: " . $e->getMessage()]);
}
?>
