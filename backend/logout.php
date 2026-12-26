<?php
session_start();

require_once 'config.php';
require_once 'cors.php';
require_once 'audit_log_helper.php';

header("Content-Type: application/json; charset=utf-8");

if (isset($pdo2)) {
    recordAuditLog($pdo2, [
        'module' => 'auth',
        'action' => 'LOGOUT',
        'status_code' => 200,
        'details' => 'ออกจากระบบ',
    ], $pdo3 ?? null);
}

session_destroy();

echo json_encode(["success" => true]);
exit;
