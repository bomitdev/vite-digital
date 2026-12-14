<?php
session_start();


require '../config.php';
require '../auth_utils.php';

// Protect this endpoint with new secure guard
$userData = authGuard();
$user_id = $userData['uid'];


try {
    $sql = "SELECT 
                p.HR_IMAGE,
                CONCAT(pf.HR_PREFIX_NAME, p.HR_FNAME, ' ', p.HR_LNAME) as FULLNAME,
                hds.HR_DEPARTMENT_SUB_NAME,
                d.HR_DEPARTMENT_NAME,
                d.LEADER_HR_ID as DEPT_LEADER_HR_ID,
                pos.HR_POSITION_NAME,
                hl.HR_LEVEL_NAME,
                p.access_user,
                p.HR_DEPARTMENT_SUB_ID,
                p.HR_DEPARTMENT_ID
            FROM hr_person p
            LEFT JOIN hr_prefix pf ON p.HR_PREFIX_ID = pf.HR_PREFIX_ID
            LEFT JOIN hr_department_sub hds ON p.HR_DEPARTMENT_SUB_ID = hds.HR_DEPARTMENT_SUB_ID
            LEFT JOIN hr_department d ON p.HR_DEPARTMENT_ID = d.HR_DEPARTMENT_ID
            LEFT JOIN hr_position pos ON p.HR_POSITION_ID = pos.HR_POSITION_ID
            LEFT JOIN hr_level hl ON p.HR_LEVEL_ID = hl.HR_LEVEL_ID
            WHERE p.ID = :id";

    $stmt = $pdo3->prepare($sql);
    $stmt->bindParam(":id", $user_id);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    $head_name = '';
    $head_position = '';
    if (!empty($user['DEPT_LEADER_HR_ID'])) {
        $stmtHead = $pdo3->prepare("
            SELECT CONCAT(pf.HR_PREFIX_NAME, p.HR_FNAME, ' ', p.HR_LNAME) as FULLNAME,
                   pos.HR_POSITION_NAME
            FROM hr_person p
            LEFT JOIN hr_prefix pf ON p.HR_PREFIX_ID = pf.HR_PREFIX_ID
            LEFT JOIN hr_position pos ON p.HR_POSITION_ID = pos.HR_POSITION_ID
            WHERE p.ID = :leader_id
            LIMIT 1
        ");
        $stmtHead->execute([':leader_id' => $user['DEPT_LEADER_HR_ID']]);
        $headRow = $stmtHead->fetch(PDO::FETCH_ASSOC);
        if ($headRow) {
            $head_name = $headRow['FULLNAME'] ?? '';
            $head_position = $headRow['HR_POSITION_NAME'] ?? '';
        }
    }

    // Prepare Image
    $image_base64 = '';
    if (!empty($user['HR_IMAGE'])) {
        $image_base64 = 'data:image/jpeg;base64,' . base64_encode($user['HR_IMAGE']);
    }

    echo json_encode([
        "status" => "success",
        "user_id" => (int)$user_id,
        "id" => (int)$user_id,
        "department" => $user['HR_DEPARTMENT_SUB_NAME'] ?? '',
        "department_id" => $user['HR_DEPARTMENT_SUB_ID'] ?? 0,
        "department_group" => $user['HR_DEPARTMENT_NAME'] ?? '',
        "department_group_id" => $user['HR_DEPARTMENT_ID'] ?? 0,
        "head_name" => $head_name,
        "head_position" => $head_position,
        "position" => $user['HR_POSITION_NAME'] ?? '',
        "hr_level_name" => $user['HR_LEVEL_NAME'] ?? '',
        "access_user" => $user['access_user'] ?? '',
        "fullname" => $user['FULLNAME'] ?? '',
        "username" => $userData['user'] ?? '',
        "image" => $image_base64
    ]);
} catch (PDOException $e) {
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}
