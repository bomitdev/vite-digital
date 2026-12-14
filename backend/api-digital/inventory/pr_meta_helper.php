<?php

/**
 * @param PDO $pdo2
 * @return void
 */
function ensurePrExtraColumns(PDO $pdo2) {
    $columns = [
        'subject' => "VARCHAR(255) DEFAULT NULL AFTER `requester_name`",
        'department_name' => "VARCHAR(255) DEFAULT NULL AFTER `subject`",
        'requester_position' => "VARCHAR(255) DEFAULT NULL AFTER `department_name`",
        'head_name' => "VARCHAR(255) DEFAULT NULL AFTER `requester_position`",
        'head_position' => "VARCHAR(255) DEFAULT NULL AFTER `head_name`",
    ];

    $existingCols = $pdo2->query("SHOW COLUMNS FROM `inv_purchase_requests`")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($columns as $col => $definition) {
        if (!in_array($col, $existingCols, true)) {
            $pdo2->exec("ALTER TABLE `inv_purchase_requests` ADD COLUMN `{$col}` {$definition}");
        }
    }
}

/**
 * @param array $pr
 * @param PDO|null $pdo3
 * @return void
 */
function enrichPrRecord(array &$pr, ?PDO $pdo3 = null) {
    if (!$pr || !$pdo3) {
        return;
    }

    $needsDept = empty($pr['department_name']);
    $needsPos = empty($pr['requester_position']);
    $needsHeadName = empty($pr['head_name']);
    $needsHeadPos = empty($pr['head_position']);

    if ((!$needsDept && !$needsPos && !$needsHeadName && !$needsHeadPos) || empty($pr['requester_name'])) {
        return;
    }

    try {
        $stmt = $pdo3->prepare("
            SELECT 
                d.HR_DEPARTMENT_NAME,
                d.LEADER_HR_ID,
                pos.HR_POSITION_NAME
            FROM hr_person p
            LEFT JOIN hr_prefix pf ON p.HR_PREFIX_ID = pf.HR_PREFIX_ID
            LEFT JOIN hr_department d ON p.HR_DEPARTMENT_ID = d.HR_DEPARTMENT_ID
            LEFT JOIN hr_position pos ON p.HR_POSITION_ID = pos.HR_POSITION_ID
            WHERE TRIM(CONCAT(pf.HR_PREFIX_NAME, p.HR_FNAME, ' ', p.HR_LNAME)) = TRIM(:fullname)
            LIMIT 1
        ");
        $stmt->execute([':fullname' => $pr['requester_name']]);
        $person = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($person) {
            if ($needsDept && !empty($person['HR_DEPARTMENT_NAME'])) {
                $pr['department_name'] = $person['HR_DEPARTMENT_NAME'];
            }
            if ($needsPos && !empty($person['HR_POSITION_NAME'])) {
                $pr['requester_position'] = $person['HR_POSITION_NAME'];
            }
            if (($needsHeadName || $needsHeadPos) && !empty($person['LEADER_HR_ID'])) {
                $stmtHead = $pdo3->prepare("
                    SELECT 
                        CONCAT(pf.HR_PREFIX_NAME, p.HR_FNAME, ' ', p.HR_LNAME) as FULLNAME,
                        pos.HR_POSITION_NAME
                    FROM hr_person p
                    LEFT JOIN hr_prefix pf ON p.HR_PREFIX_ID = pf.HR_PREFIX_ID
                    LEFT JOIN hr_position pos ON p.HR_POSITION_ID = pos.HR_POSITION_ID
                    WHERE p.ID = :leader_id
                    LIMIT 1
                ");
                $stmtHead->execute([':leader_id' => $person['LEADER_HR_ID']]);
                $head = $stmtHead->fetch(PDO::FETCH_ASSOC);
                if ($head) {
                    if ($needsHeadName && !empty($head['FULLNAME'])) {
                        $pr['head_name'] = $head['FULLNAME'];
                    }
                    if ($needsHeadPos && !empty($head['HR_POSITION_NAME'])) {
                        $pr['head_position'] = $head['HR_POSITION_NAME'];
                    }
                }
            }
        }
    } catch (Exception $e) {
        // Ignore enrichment errors
    }
}

