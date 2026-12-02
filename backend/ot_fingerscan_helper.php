<?php

function cleanOtThaiName(string $name): string {
    $name = trim(preg_replace('/\s+/', ' ', $name));
    $name = preg_replace('/^(นางสาว|น\.ส\.|นาย|นาง|ว่าที่\s*ร\.ต\.|ร\.ต\.|ดร\.|พญ\.|นพ\.|ทพ\.|ทพญ\.|ภก\.|ภญ\.)\s*/u', '', $name);
    return trim($name);
}

function buildOtFingerscanContext(PDO $pdo3, int $year, int $month): array {
    $hrFingerMap = [];
    $stmtHr = $pdo3->query("SELECT FINGLE_ID, HR_FNAME, HR_LNAME FROM hr_person WHERE FINGLE_ID IS NOT NULL AND FINGLE_ID != ''");
    foreach ($stmtHr->fetchAll(PDO::FETCH_ASSOC) as $hr) {
        $k = cleanOtThaiName(($hr['HR_FNAME'] ?? '') . ' ' . ($hr['HR_LNAME'] ?? ''));
        if ($k !== '') {
            $hrFingerMap[$k] = (string)$hr['FINGLE_ID'];
        }
    }

    $scansByFingerDate = [];
    $stmtScans = $pdo3->prepare("
        SELECT fingerscan_user_id, DATE(fingerscan_datetime) as scan_date, TIME(fingerscan_datetime) as scan_time
        FROM 10985_hos_fingerscan
        WHERE YEAR(fingerscan_datetime) = :year AND MONTH(fingerscan_datetime) = :month
        ORDER BY fingerscan_datetime ASC
    ");
    $stmtScans->execute([':year' => $year, ':month' => $month]);
    foreach ($stmtScans->fetchAll(PDO::FETCH_ASSOC) as $sc) {
        $fid = (string)$sc['fingerscan_user_id'];
        $scansByFingerDate[$fid][$sc['scan_date']][] = $sc['scan_time'];
    }

    return [
        'hrFingerMap' => $hrFingerMap,
        'scansByFingerDate' => $scansByFingerDate,
    ];
}

function resolveOtActualTime(array $context, string $empName, string $dutyDate, bool $isWorkingDay): string {
    $fid = $context['hrFingerMap'][cleanOtThaiName($empName)] ?? null;
    $dayScans = ($fid !== null && isset($context['scansByFingerDate'][$fid][$dutyDate]))
        ? $context['scansByFingerDate'][$fid][$dutyDate]
        : [];

    if (empty($dayScans)) {
        return '';
    }

    if (!$isWorkingDay) {
        $morning = null;
        $afternoon = null;
        foreach ($dayScans as $t) {
            if ($t < '12:00:00' && $morning === null) {
                $morning = substr(str_replace(':', '.', $t), 0, 5);
            }
            if ($t >= '12:00:00') {
                $afternoon = substr(str_replace(':', '.', $t), 0, 5);
            }
        }
        if ($morning !== null && $afternoon !== null) {
            return "{$morning} - {$afternoon} น.";
        }
        if ($morning !== null) {
            return "{$morning} - 16.00 น.";
        }
        if ($afternoon !== null) {
            return "08.00 - {$afternoon} น.";
        }
        return '';
    }

    $otStart = null;
    $otEnd = null;
    foreach ($dayScans as $t) {
        if ($t >= '15:30:00' && $t < '17:30:00' && $otStart === null) {
            $otStart = substr(str_replace(':', '.', $t), 0, 5);
        }
        if ($t >= '17:30:00') {
            $otEnd = substr(str_replace(':', '.', $t), 0, 5);
        }
    }
    if ($otEnd !== null) {
        $startStr = $otStart ?? '16.00';
        return "{$startStr} - {$otEnd} น.";
    }

    return '';
}

