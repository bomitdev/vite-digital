<?php
session_start();
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require '../config.php';

try {
    // Ensure LR equipment checklist, Medication Error, LR Risk & OK Emergency menu permissions exist
    $pdo3->exec("
        INSERT IGNORE INTO `10985_hos_access` (`access_id`, `access_name`, `access_status`)
        VALUES
          ('menu_lr_equipment', 'เมนู - เช็กอุปกรณ์ห้องคลอด (LR)', 'Y'),
          ('menu_med_error', 'เมนู - บันทึกความคลาดเคลื่อนทางยา (Medication Error)', 'Y'),
          ('menu_lr_risk', 'เมนู - ตรวจสอบความเสี่ยงห้องคลอด (LR)', 'Y'),
          ('menu_ok_emergency', 'เมนู - ตาราง OK Emergency (ห้องคลอด LR)', 'Y')
    ");

    // Assuming table name is 10985_hos_access based on request
    $sql = "SELECT access_id, access_name FROM `10985_hos_access` WHERE access_status = 'Y' ORDER BY access_name ASC";
    $stmt = $pdo3->prepare($sql);
    $stmt->execute();
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(["status" => "success", "data" => $data]);
} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
