<?php
/**
 * Smart Auto-Schedule API for OPD Card Duties (ตารางเวรห้องบัตร)
 * Analyzes past 3 months of historical shifts + official holidays to generate
 * a fair, balanced schedule for any target month:
 * - Pass 1: Assigns Fri–Sat–Sun weekend blocks (prioritizing the 4 primary weekend staff)
 * - Pass 2: Assigns Mon–Thu weekdays honoring per-staff fixed weekdays (e.g. Mon/Tue/Wed/Thu)
 *           while skipping anyone who has the Fri–Sat–Sun block that same week,
 *           and rotating/randomizing open slots among the unpinned staff.
 */

require_once __DIR__ . '/../../config.php';
require_once __DIR__ . '/../../cors.php';
require_once __DIR__ . '/../../auth_utils.php';
require_once __DIR__ . '/../../audit_log_helper.php';

header("Content-Type: application/json; charset=utf-8");

if (!isset($pdo2)) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Database connection missing.'], JSON_UNESCAPED_UNICODE);
    exit;
}

const DEFAULT_WEEKEND_PRIMARY_NAMES = [
    'นายศราวุฒิ แสนโท',
    'น.ส.ลัดดา จันนวล',
    'นายสุริยา จันทรา',
    'นายยุทธชัย ภูมิลา',
];

const DEFAULT_FIXED_WEEKDAYS = [
    'นายยุทธชัย ภูมิลา' => 1, // จันทร์
    'น.ส.ลัดดา จันนวล' => 2, // อังคาร
    'นายศราวุฒิ แสนโท' => 3, // พุธ
    'นายสุริยา จันทรา' => 4, // พฤหัสบดี
];

function normalizeStaffName(string $name): string
{
    return preg_replace('/\s+/u', ' ', trim($name));
}

function fetchMonthHolidaysMap(?PDO $pdoHoliday, int $year, int $month): array
{
    $map = [];
    if (!$pdoHoliday) {
        return $map;
    }
    try {
        $prefix = sprintf('%04d-%02d-%%', $year, $month);
        $stmt = $pdoHoliday->prepare("
            SELECT DAY(holiday_date) AS day_num, COALESCE(NULLIF(TRIM(day_name), ''), 'วันหยุด') AS day_name
            FROM holiday
            WHERE holiday_date LIKE ?
            ORDER BY holiday_date ASC
        ");
        $stmt->execute([$prefix]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $d = (int)$row['day_num'];
            $name = trim((string)$row['day_name']);
            if ($name !== '' && !mb_check_encoding($name, 'UTF-8')) {
                $name = iconv('TIS-620', 'UTF-8//IGNORE', $name);
            }
            $map[$d] = $name;
        }
    } catch (Throwable $e) {
        // Ignore if holiday table is unavailable
    }
    return $map;
}

try {
    $raw = file_get_contents('php://input');
    $body = json_decode($raw ?: '[]', true);
    if (!is_array($body)) {
        $body = [];
    }

    $action = $body['action'] ?? ($_GET['action'] ?? 'preview');
    $year = isset($body['year']) ? (int)$body['year'] : (int)($_GET['year'] ?? date('Y'));
    if ($year > 2400) {
        $year -= 543;
    }
    $month = isset($body['month']) ? (int)$body['month'] : (int)($_GET['month'] ?? date('n'));

    if ($year < 2020 || $year > 2100 || $month < 1 || $month > 12) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'เดือนหรือปีไม่ถูกต้อง'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Load active OPD Card staff
    $opdEmps = $pdo2->query("SELECT id, name, position, is_active FROM employees_opdcard WHERE is_active = 1 ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

    $opdByName = [];
    $staffList = [];
    foreach ($opdEmps as $e) {
        $norm = normalizeStaffName((string)$e['name']);
        $opdByName[$norm] = (int)$e['id'];
        $staffList[] = [
            'name' => $norm,
            'position' => trim((string)($e['position'] ?? '')),
            'opd_id' => (int)$e['id'],
        ];
    }

    if ($action === 'apply') {
        $userData = authGuard();
        $assignments = $body['assignments'] ?? [];
        if (!is_array($assignments) || empty($assignments)) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'ไม่พบรายการเวรสำหรับบันทึก'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $prefix = sprintf('%04d-%02d-%%', $year, $month);
        $savedOpd = 0;

        $pdo2->beginTransaction();
        try {
            $delOpd = $pdo2->prepare("DELETE FROM duties_opdcard WHERE `date` LIKE ?");
            $delOpd->execute([$prefix]);
            $insOpd = $pdo2->prepare("INSERT INTO duties_opdcard (employees_opdcard_id, `date`, is_special) VALUES (?, ?, 0)");
            foreach ($assignments as $a) {
                $dateStr = trim((string)($a['date'] ?? ''));
                $eid = !empty($a['opd_id']) ? (int)$a['opd_id'] : ($opdByName[normalizeStaffName((string)($a['employee_name'] ?? ''))] ?? 0);
                if ($dateStr !== '' && $eid > 0) {
                    $insOpd->execute([$eid, $dateStr]);
                    $savedOpd++;
                }
            }
            $pdo2->commit();
        } catch (Throwable $txErr) {
            $pdo2->rollBack();
            throw $txErr;
        }

        recordAuditLog($pdo2, [
            'user_id' => (int)($userData['uid'] ?? 0),
            'username' => $userData['user'] ?? null,
            'fullname' => $userData['name'] ?? null,
            'module' => 'schedule',
            'action' => 'AUTO_SCHEDULE_APPLY',
            'status_code' => 200,
            'details' => sprintf('จัดตารางเวรห้องบัตรอัตโนมัติ %04d-%02d จำนวน %d วัน', $year, $month, $savedOpd),
        ], $pdo3 ?? null);

        echo json_encode([
            'status' => 'success',
            'message' => 'บันทึกตารางเวรห้องบัตรเรียบร้อยแล้ว',
            'saved_opd' => $savedOpd,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // ==================== ACTION: PREVIEW ====================
    if (empty($staffList)) {
        echo json_encode(['status' => 'error', 'message' => 'ไม่พบรายชื่อเจ้าหน้าที่ห้องบัตรที่เปิดใช้งาน'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $historyMonths = max(1, min(6, (int)($body['history_months'] ?? 3)));
    $balanceHistory = isset($body['balance_history']) ? (bool)$body['balance_history'] : true;
    $balanceHolidays = isset($body['balance_holidays']) ? (bool)$body['balance_holidays'] : true;
    $noConsecutive = isset($body['no_consecutive']) ? (bool)$body['no_consecutive'] : true;
    $bundleFriWeekend = isset($body['bundle_fri_weekend']) ? (bool)$body['bundle_fri_weekend'] : true;
    $noWeekdayBeforeWeekend = isset($body['no_weekday_before_weekend']) ? (bool)$body['no_weekday_before_weekend'] : true;
    $seed = (int)($body['seed'] ?? 0);
    $unavailableInput = is_array($body['unavailable'] ?? null) ? $body['unavailable'] : [];

    // Primary weekend staff (defaults to the 4 designated staff)
    $weekendPrimaryInput = is_array($body['weekend_primary_staff'] ?? null)
        ? $body['weekend_primary_staff']
        : DEFAULT_WEEKEND_PRIMARY_NAMES;
    $weekendPrimarySet = [];
    foreach ($weekendPrimaryInput as $wpName) {
        $normWp = normalizeStaffName((string)$wpName);
        if ($normWp !== '' && isset($opdByName[$normWp])) {
            $weekendPrimarySet[$normWp] = true;
        }
    }

    // Fixed weekday per staff: staffName => dow (1=Mon .. 4=Thu), null/0 = unpinned (random/fair)
    $fixedWeekdaysInput = array_key_exists('fixed_weekdays', $body) && is_array($body['fixed_weekdays'])
        ? $body['fixed_weekdays']
        : DEFAULT_FIXED_WEEKDAYS;
    $staffFixedDow = []; // staffName => int|null
    foreach ($fixedWeekdaysInput as $fName => $dowVal) {
        $normF = normalizeStaffName((string)$fName);
        $dowInt = (int)$dowVal;
        if ($normF !== '' && isset($opdByName[$normF]) && $dowInt >= 1 && $dowInt <= 4) {
            $staffFixedDow[$normF] = $dowInt;
        }
    }

    // Normalize unavailable days per staff name
    $unavailableMap = [];
    foreach ($unavailableInput as $uName => $daysArr) {
        $norm = normalizeStaffName((string)$uName);
        if (is_array($daysArr)) {
            $unavailableMap[$norm] = array_map('intval', $daysArr);
        } elseif (is_string($daysArr)) {
            preg_match_all('/\d+/', $daysArr, $m);
            $unavailableMap[$norm] = array_map('intval', $m[0] ?? []);
        }
    }

    // Existing OPD Card duties count in target month
    $targetPrefix = sprintf('%04d-%02d-%%', $year, $month);
    $stExOpd = $pdo2->prepare("SELECT COUNT(*) FROM duties_opdcard WHERE `date` LIKE ?");
    $stExOpd->execute([$targetPrefix]);
    $existingOpd = (int)$stExOpd->fetchColumn();

    // Analyze historical OPD Card shifts from past N months
    $firstDayTarget = sprintf('%04d-%02d-01', $year, $month);
    $histStart = date('Y-m-d', strtotime("{$firstDayTarget} -{$historyMonths} months"));
    $prevMonthLastDay = date('Y-m-d', strtotime("{$firstDayTarget} -1 day"));

    $histTotal = [];
    $histHoliday = [];
    foreach ($staffList as $s) {
        $histTotal[$s['name']] = 0;
        $histHoliday[$s['name']] = 0;
    }

    $stHist = $pdo2->prepare("
        SELECT d.`date`, e.name
        FROM duties_opdcard d
        INNER JOIN employees_opdcard e ON e.id = d.employees_opdcard_id
        WHERE d.`date` >= ? AND d.`date` < ?
        ORDER BY d.`date` ASC
    ");
    $stHist->execute([$histStart, $firstDayTarget]);
    $histRows = $stHist->fetchAll(PDO::FETCH_ASSOC);

    $prevLastPerson = '';
    foreach ($histRows as $hr) {
        $n = normalizeStaffName((string)$hr['name']);
        if (!isset($histTotal[$n])) {
            continue;
        }
        $histTotal[$n]++;
        $dow = (int)date('w', strtotime((string)$hr['date']));
        if ($dow === 0 || $dow === 6) {
            $histHoliday[$n]++;
        }
        if ($hr['date'] === $prevMonthLastDay) {
            $prevLastPerson = $n;
        }
    }

    // Target month holidays & day metadata
    $pdoHoliday = $pdo1 ?? ($pdo3 ?? null);
    $holidaysMap = fetchMonthHolidaysMap($pdoHoliday, $year, $month);
    $daysInMonth = (int)date('t', strtotime($firstDayTarget));
    $thaiDow = ['อา.', 'จ.', 'อ.', 'พ.', 'พฤ.', 'ศ.', 'ส.'];

    $dayMeta = [];
    for ($day = 1; $day <= $daysInMonth; $day++) {
        $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $day);
        $dow = (int)date('w', strtotime($dateStr));
        $isWeekend = ($dow === 0 || $dow === 6);
        $isHoliday = isset($holidaysMap[$day]);
        $weekKey = date('o-W', strtotime($dateStr));
        $dayMeta[$day] = [
            'day' => $day,
            'date' => $dateStr,
            'dow' => $dow,
            'dow_short' => $thaiDow[$dow],
            'week_key' => $weekKey,
            'is_weekend' => $isWeekend,
            'is_holiday' => $isHoliday,
            'is_off_day' => $isWeekend || $isHoliday,
            'holiday_name' => $holidaysMap[$day] ?? '',
        ];
    }

    // Partition days into weekend blocks vs single days
    $weekendBlocks = [];
    $d = 1;
    while ($d <= $daysInMonth) {
        if ($bundleFriWeekend && in_array($dayMeta[$d]['dow'], [5, 6, 0], true)) {
            $run = [$dayMeta[$d]];
            $hasSatOrSun = $dayMeta[$d]['is_weekend'];
            $next = $d + 1;
            while ($next <= $daysInMonth && in_array($dayMeta[$next]['dow'], [5, 6, 0], true)) {
                if ($dayMeta[$next]['dow'] === 5) {
                    break;
                }
                $run[] = $dayMeta[$next];
                if ($dayMeta[$next]['is_weekend']) {
                    $hasSatOrSun = true;
                }
                $next++;
            }

            if ($hasSatOrSun && count($run) >= 2) {
                $weekendBlocks[] = [
                    'days' => $run,
                    'week_key' => $run[0]['week_key'],
                    'block_label' => ($run[0]['dow'] === 5 && end($run)['dow'] === 0)
                        ? 'ชุด ศ.-ส.-อา.'
                        : (($run[0]['dow'] === 5) ? 'ชุด ศ.-ส.' : 'ชุด ส.-อา.'),
                ];
                $d = $next;
                continue;
            }
        } elseif (!$bundleFriWeekend && $dayMeta[$d]['is_weekend']) {
            $weekendBlocks[] = [
                'days' => [$dayMeta[$d]],
                'week_key' => $dayMeta[$d]['week_key'],
                'block_label' => 'วันหยุด ส.-อา.',
            ];
        }
        $d++;
    }

    $dayAssigned = [];
    $dayBlockInfo = [];
    $weekBlockedStaff = [];

    $monthTotal = [];
    $monthWeekday = [];
    $monthHoliday = [];
    $monthWeekendBlocks = [];
    foreach ($staffList as $s) {
        $monthTotal[$s['name']] = 0;
        $monthWeekday[$s['name']] = 0;
        $monthHoliday[$s['name']] = 0;
        $monthWeekendBlocks[$s['name']] = 0;
    }

    $isAvailableForDays = function (string $staffName, array $daysArr) use ($unavailableMap): bool {
        $unav = $unavailableMap[$staffName] ?? [];
        if (empty($unav)) {
            return true;
        }
        foreach ($daysArr as $bd) {
            if (in_array($bd['day'], $unav, true)) {
                return false;
            }
        }
        return true;
    };

    // ==================== PASS 1: ASSIGN WEEKEND BLOCKS ====================
    $prevWeekendPerson = '';
    foreach ($weekendBlocks as $bIdx => $block) {
        $blockDays = $block['days'];
        $firstDay = $blockDays[0]['day'];

        $filterPool = function (bool $onlyPrimary, bool $checkAvail, bool $checkPrev) use (
            $staffList,
            $weekendPrimarySet,
            $isAvailableForDays,
            $blockDays,
            $prevWeekendPerson,
            $prevLastPerson,
            $firstDay,
            $noConsecutive
        ): array {
            $pool = [];
            foreach ($staffList as $idx => $s) {
                $name = $s['name'];
                if ($onlyPrimary && !empty($weekendPrimarySet) && !isset($weekendPrimarySet[$name])) {
                    continue;
                }
                if ($checkAvail && !$isAvailableForDays($name, $blockDays)) {
                    continue;
                }
                if ($checkPrev) {
                    if ($name === $prevWeekendPerson) {
                        continue;
                    }
                    if ($noConsecutive && $firstDay === 1 && $name === $prevLastPerson) {
                        continue;
                    }
                }
                $pool[] = ['staff' => $s, 'idx' => $idx];
            }
            return $pool;
        };

        $candidates = $filterPool(true, true, true);
        if (empty($candidates)) {
            $candidates = $filterPool(true, true, false);
        }
        if (empty($candidates)) {
            $candidates = $filterPool(false, true, true);
        }
        if (empty($candidates)) {
            $candidates = $filterPool(false, false, false);
        }

        $best = null;
        $bestScore = PHP_FLOAT_MAX;

        foreach ($candidates as $c) {
            $s = $c['staff'];
            $name = $s['name'];

            $score = $monthWeekendBlocks[$name] * 500.0;
            $score += $monthTotal[$name] * 60.0;
            if ($balanceHolidays) {
                $score += $monthHoliday[$name] * 140.0;
                if ($balanceHistory) {
                    $score += $histHoliday[$name] * 26.0;
                }
            }
            if ($balanceHistory) {
                $score += $histTotal[$name] * 12.0;
            }

            $rotPos = ($c['idx'] + $seed + $bIdx) % max(1, count($staffList));
            $score += $rotPos * 0.35;

            if ($score < $bestScore) {
                $bestScore = $score;
                $best = $s;
            }
        }

        $chosen = $best;
        $cName = $chosen['name'];
        $monthWeekendBlocks[$cName]++;
        $prevWeekendPerson = $cName;

        if ($noWeekdayBeforeWeekend) {
            $weekBlockedStaff[$block['week_key']][$cName] = true;
        }

        foreach ($blockDays as $bd) {
            $dNum = $bd['day'];
            $dayAssigned[$dNum] = $chosen;
            $dayBlockInfo[$dNum] = [
                'is_weekend_block' => $bundleFriWeekend,
                'block_label' => $block['block_label'],
            ];
            $monthTotal[$cName]++;
            if ($bd['is_off_day']) {
                $monthHoliday[$cName]++;
            } else {
                $monthWeekday[$cName]++;
            }
        }
    }

    // ==================== PASS 2: ASSIGN REMAINING WEEKDAYS ====================
    $lastDayWorked = [];
    foreach ($staffList as $s) {
        $lastDayWorked[$s['name']] = ($s['name'] === $prevLastPerson) ? 0 : -10;
    }

    for ($day = 1; $day <= $daysInMonth; $day++) {
        if (isset($dayAssigned[$day])) {
            $assignedName = $dayAssigned[$day]['name'];
            $lastDayWorked[$assignedName] = $day;
            continue;
        }

        $meta = $dayMeta[$day];
        $dow = $meta['dow'];
        $isOffDay = $meta['is_off_day'];
        $prevDayPerson = ($day === 1) ? $prevLastPerson : ($dayAssigned[$day - 1]['name'] ?? '');
        $nextDayPerson = ($day < $daysInMonth && isset($dayAssigned[$day + 1])) ? $dayAssigned[$day + 1]['name'] : '';
        $isMonToThu = in_array($dow, [1, 2, 3, 4], true);

        // Helper to filter eligible staff for this day
        // $mode: 'pinned_owner' (staff fixed to this exact dow), 'unpinned' (staff with no fixed dow), 'any'
        $filterDayPool = function (string $mode, bool $respectWeekBlock, bool $respectConsec, bool $respectUnavail) use (
            $staffList,
            $staffFixedDow,
            $dow,
            $isAvailableForDays,
            $meta,
            $prevDayPerson,
            $nextDayPerson,
            $isMonToThu,
            $weekBlockedStaff,
            $noWeekdayBeforeWeekend,
            $noConsecutive
        ): array {
            $pool = [];
            foreach ($staffList as $idx => $s) {
                $name = $s['name'];
                $fixedDow = $staffFixedDow[$name] ?? null;

                if ($mode === 'pinned_owner' && $fixedDow !== $dow) {
                    continue;
                }
                if ($mode === 'unpinned' && $fixedDow !== null) {
                    continue;
                }
                if ($respectUnavail && !$isAvailableForDays($name, [$meta])) {
                    continue;
                }
                if ($respectConsec && $noConsecutive && ($name === $prevDayPerson || $name === $nextDayPerson)) {
                    continue;
                }
                if ($respectWeekBlock && $noWeekdayBeforeWeekend && $isMonToThu && !empty($weekBlockedStaff[$meta['week_key']][$name])) {
                    continue;
                }
                $pool[] = ['staff' => $s, 'idx' => $idx];
            }
            return $pool;
        };

        // Priority order:
        // 1. Staff pinned to this weekday (if available & not blocked by weekend/consecutive)
        // 2. Unpinned staff ("2 คนที่เหลือสุ่มเอา")
        // 3. Relaxed fallbacks if needed
        $candidates = $filterDayPool('pinned_owner', true, true, true);
        $usedPinnedOwner = !empty($candidates);
        if (empty($candidates)) {
            $candidates = $filterDayPool('unpinned', true, true, true);
        }
        if (empty($candidates)) {
            $candidates = $filterDayPool('unpinned', true, false, true);
        }
        if (empty($candidates)) {
            $candidates = $filterDayPool('any', true, true, true);
        }
        if (empty($candidates)) {
            $candidates = $filterDayPool('any', false, false, false);
        }

        $best = null;
        $bestScore = PHP_FLOAT_MAX;

        foreach ($candidates as $c) {
            $s = $c['staff'];
            $name = $s['name'];
            $daysSince = $day - $lastDayWorked[$name];

            $score = $monthTotal[$name] * 100.0;
            if ($isOffDay && $balanceHolidays) {
                $score += $monthHoliday[$name] * 145.0;
                if ($balanceHistory) {
                    $score += $histHoliday[$name] * 22.0;
                }
            } else {
                $score += $monthWeekday[$name] * 50.0;
            }
            if ($balanceHistory) {
                $score += $histTotal[$name] * 14.0;
            }
            $score -= min(12, max(0, $daysSince)) * 6.5;

            // Deterministic pseudo-random / rotation tie-breaker so "สุ่มใหม่" shuffles unpinned staff
            $hashTie = (crc32($name . '|' . $day . '|' . $seed) % 100) / 100.0;
            $score += $hashTie * 15.0;

            if ($score < $bestScore) {
                $bestScore = $score;
                $best = $s;
            }
        }

        $chosen = $best;
        $cName = $chosen['name'];
        $dayAssigned[$day] = $chosen;
        $dayBlockInfo[$day] = [
            'is_weekend_block' => false,
            'block_label' => $usedPinnedOwner ? ('ประจำ' . $meta['dow_short']) : '',
        ];
        $monthTotal[$cName]++;
        if ($isOffDay) {
            $monthHoliday[$cName]++;
        } else {
            $monthWeekday[$cName]++;
        }
        $lastDayWorked[$cName] = $day;
    }

    // Build ordered days result
    $daysResult = [];
    for ($day = 1; $day <= $daysInMonth; $day++) {
        $meta = $dayMeta[$day];
        $chosen = $dayAssigned[$day];
        $bInfo = $dayBlockInfo[$day];
        $daysResult[] = [
            'day' => $day,
            'date' => $meta['date'],
            'dow_short' => $meta['dow_short'],
            'is_weekend' => $meta['is_weekend'],
            'is_holiday' => $meta['is_holiday'],
            'is_off_day' => $meta['is_off_day'],
            'is_weekend_block' => $bInfo['is_weekend_block'],
            'block_label' => $bInfo['block_label'],
            'holiday_name' => $meta['holiday_name'],
            'employee_name' => $chosen['name'],
            'opd_id' => $chosen['opd_id'],
        ];
    }

    $summary = [];
    foreach ($staffList as $s) {
        $n = $s['name'];
        $summary[] = [
            'name' => $n,
            'position' => $s['position'],
            'opd_id' => $s['opd_id'],
            'is_weekend_primary' => isset($weekendPrimarySet[$n]),
            'fixed_dow' => $staffFixedDow[$n] ?? null,
            'hist_total' => $histTotal[$n],
            'hist_holiday' => $histHoliday[$n],
            'month_weekday' => $monthWeekday[$n],
            'month_holiday' => $monthHoliday[$n],
            'month_weekend_blocks' => $monthWeekendBlocks[$n],
            'month_total' => $monthTotal[$n],
        ];
    }

    echo json_encode([
        'status' => 'success',
        'year' => $year,
        'month' => $month,
        'target' => 'card',
        'bundle_fri_weekend' => $bundleFriWeekend,
        'no_weekday_before_weekend' => $noWeekdayBeforeWeekend,
        'weekend_primary_staff' => array_keys($weekendPrimarySet),
        'fixed_weekdays' => $staffFixedDow,
        'prev_month_last_person' => $prevLastPerson,
        'existing_counts' => [
            'opd' => $existingOpd,
        ],
        'staff_list' => $staffList,
        'summary' => $summary,
        'days' => $daysResult,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage(),
    ], JSON_UNESCAPED_UNICODE);
}
