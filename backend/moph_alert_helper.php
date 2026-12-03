<?php
/**
 * Shared MOPH Alert Helper (Mohpromt Alert v3.1 API)
 * Sends personal MOPH Alert messages to a user's 13-digit CID.
 */

function sendMophAlertToCid(string $cid, string $title, string $text, array $flexPayload = []): array
{
    $cleanCid = preg_replace('/[^0-9]/', '', trim($cid));
    if (strlen($cleanCid) !== 13) {
        return ['ok' => false, 'reason' => 'invalid_cid'];
    }

    $mohpromtUrl = rtrim($_ENV['MOHPROMT_API_URL'] ?? 'https://morpromt2c.moph.go.th/alert/v3.1/messages', '/');
    if (!str_ends_with($mohpromtUrl, '/alert/v3.1/messages') && !str_ends_with($mohpromtUrl, '/messages')) {
        $mohpromtUrl .= '/alert/v3.1/messages';
    }

    $clientKey = trim((string)($_ENV['MOHPROMT_CLIENT_KEY'] ?? ''));
    $secretKey = trim((string)($_ENV['MOHPROMT_SECRET_KEY'] ?? ''));
    if ($clientKey === '' || $secretKey === '') {
        return ['ok' => false, 'reason' => 'missing_credentials'];
    }

    $payload = [
        'cids' => [$cleanCid],
        'message_title' => $title,
        'message_text' => $text,
        'message_html' => nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8')),
        'message_type' => '1',
    ];
    if (!empty($flexPayload)) {
        $payload['flex_message'] = $flexPayload;
    }

    $headers = [
        'Content-Type: application/json',
        'client-key: ' . $clientKey,
        'secret-key: ' . $secretKey,
    ];

    $ch = curl_init($mohpromtUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
    ]);

    $response = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    unset($ch);

    $resData = json_decode((string)$response, true);

    // Workaround for MOPH API "No Cid" on cids + flex_message for certain accounts
    if ($httpCode >= 200 && $httpCode < 300 && isset($resData['line_message']) && $resData['line_message'] === 'No Cid') {
        $fallbackPayload = [
            'cid' => [$cleanCid],
            'messages' => [
                !empty($flexPayload) ? $flexPayload : [
                    'type' => 'text',
                    'text' => $text,
                ],
            ],
        ];
        $ch2 = curl_init($mohpromtUrl);
        curl_setopt_array($ch2, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($fallbackPayload, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
        ]);
        $response = curl_exec($ch2);
        $httpCode = (int)curl_getinfo($ch2, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch2);
        unset($ch2);
    }

    return [
        'ok' => $httpCode >= 200 && $httpCode < 300,
        'http_code' => $httpCode,
        'curl_error' => $curlError,
        'response' => $response,
    ];
}

function sendLoginSuccessMophAlert(?PDO $pdo3, int $userId, string $fullname, string $username, string $cid = ''): array
{
    $settingsFile = __DIR__ . '/config_settings.json';
    if (file_exists($settingsFile)) {
        $settings = json_decode((string)file_get_contents($settingsFile), true);
        if (is_array($settings) && isset($settings['is_login_alert_enabled']) && !$settings['is_login_alert_enabled']) {
            return ['ok' => false, 'reason' => 'disabled'];
        }
    }

    if ($cid === '' && $pdo3 && $userId > 0) {
        try {
            $st = $pdo3->prepare("SELECT HR_CID FROM hr_person WHERE ID = ? LIMIT 1");
            $st->execute([$userId]);
            $cid = (string)($st->fetchColumn() ?: '');
        } catch (Throwable $e) {
            return ['ok' => false, 'reason' => 'db_error'];
        }
    }

    $cleanCid = preg_replace('/[^0-9]/', '', trim($cid));
    if (strlen($cleanCid) !== 13) {
        return ['ok' => false, 'reason' => 'no_cid'];
    }

    date_default_timezone_set('Asia/Bangkok');
    $dateTimeStr = date('d/m/Y H:i') . ' น.';
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? ($_SERVER['REMOTE_ADDR'] ?? '-');
    if (strpos($ip, ',') !== false) {
        $ip = trim(explode(',', $ip)[0]);
    }

    $displayName = trim($fullname) !== '' ? trim($fullname) : $username;
    $text = "แจ้งเตือนการเข้าสู่ระบบ Digital Health\n"
        . "ผู้ใช้งาน: {$displayName} ({$username})\n"
        . "เวลา: {$dateTimeStr}\n"
        . "IP: {$ip}\n"
        . "หากไม่ใช่คุณที่เข้าสู่ระบบ กรุณาติดต่อผู้ดูแลระบบทันที";

    $flex = [
        'type' => 'flex',
        'altText' => "แจ้งเตือนเข้าสู่ระบบสำเร็จ: {$displayName} ({$dateTimeStr})",
        'contents' => [
            'type' => 'bubble',
            'body' => [
                'type' => 'box',
                'layout' => 'vertical',
                'spacing' => 'md',
                'contents' => [
                    [
                        'type' => 'box',
                        'layout' => 'vertical',
                        'backgroundColor' => '#1e40af',
                        'cornerRadius' => '8px',
                        'paddingAll' => '12px',
                        'contents' => [
                            [
                                'type' => 'text',
                                'text' => 'เข้าสู่ระบบสำเร็จ',
                                'color' => '#ffffff',
                                'weight' => 'bold',
                                'size' => 'lg',
                                'align' => 'center',
                            ],
                            [
                                'type' => 'text',
                                'text' => 'Digital Health • โรงพยาบาลชานุมาน',
                                'color' => '#dbeafe',
                                'size' => 'xs',
                                'align' => 'center',
                                'margin' => 'xs',
                            ],
                        ],
                    ],
                    [
                        'type' => 'box',
                        'layout' => 'vertical',
                        'spacing' => 'sm',
                        'margin' => 'md',
                        'contents' => [
                            [
                                'type' => 'box',
                                'layout' => 'horizontal',
                                'contents' => [
                                    ['type' => 'text', 'text' => 'ผู้ใช้งาน', 'size' => 'xs', 'color' => '#64748b', 'flex' => 2],
                                    ['type' => 'text', 'text' => $displayName, 'size' => 'sm', 'weight' => 'bold', 'color' => '#0f172a', 'flex' => 5, 'wrap' => true],
                                ],
                            ],
                            [
                                'type' => 'box',
                                'layout' => 'horizontal',
                                'contents' => [
                                    ['type' => 'text', 'text' => 'บัญชี', 'size' => 'xs', 'color' => '#64748b', 'flex' => 2],
                                    ['type' => 'text', 'text' => $username, 'size' => 'xs', 'color' => '#334155', 'flex' => 5],
                                ],
                            ],
                            [
                                'type' => 'box',
                                'layout' => 'horizontal',
                                'contents' => [
                                    ['type' => 'text', 'text' => 'เวลา', 'size' => 'xs', 'color' => '#64748b', 'flex' => 2],
                                    ['type' => 'text', 'text' => $dateTimeStr, 'size' => 'xs', 'weight' => 'bold', 'color' => '#16a34a', 'flex' => 5],
                                ],
                            ],
                            [
                                'type' => 'box',
                                'layout' => 'horizontal',
                                'contents' => [
                                    ['type' => 'text', 'text' => 'IP', 'size' => 'xs', 'color' => '#64748b', 'flex' => 2],
                                    ['type' => 'text', 'text' => (string)$ip, 'size' => 'xs', 'color' => '#334155', 'flex' => 5],
                                ],
                            ],
                        ],
                    ],
                    ['type' => 'separator', 'margin' => 'md'],
                    [
                        'type' => 'text',
                        'text' => 'หากไม่ใช่คุณที่เข้าสู่ระบบ กรุณาเปลี่ยนรหัสผ่านหรือติดต่อผู้ดูแลระบบทันที',
                        'size' => 'xxs',
                        'color' => '#dc2626',
                        'wrap' => true,
                        'align' => 'center',
                    ],
                ],
            ],
        ],
    ];

    return sendMophAlertToCid($cleanCid, 'แจ้งเตือนเข้าสู่ระบบ Digital Health', $text, $flex);
}

