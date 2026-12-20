<?php
/**
 * Emaar Elara - Lead Validation, Rate Limiting & Protected Storage
 */

declare(strict_types=1);

if (basename($_SERVER['PHP_SELF'] ?? '') === 'lead_handler.php') {
    http_response_code(403);
    exit('Direct access forbidden.');
}

/**
 * Resolve client IP address safely
 */
function get_client_ip(): string
{
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

/**
 * File-locked IP rate limiting
 */
function check_submission_rate_limit(): bool
{
    global $storage_config;

    $dir    = (string)$storage_config['ratelimit_dir'];
    $max    = (int)($storage_config['rate_limit_max'] ?? 5);
    $window = (int)($storage_config['rate_limit_window'] ?? 600);

    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        return true;
    }

    $ipHash = hash('sha256', get_client_ip());
    $file   = rtrim($dir, '/') . '/' . $ipHash . '.json';
    $now    = time();

    $fp = @fopen($file, 'c+');
    if (!$fp) {
        return true;
    }

    $allowed = true;
    if (flock($fp, LOCK_EX)) {
        $raw        = stream_get_contents($fp);
        $timestamps = $raw ? json_decode($raw, true) : [];
        if (!is_array($timestamps)) {
            $timestamps = [];
        }

        $timestamps = array_values(array_filter($timestamps, static function ($ts) use ($now, $window): bool {
            return is_int($ts) && ($now - $ts) < $window;
        }));

        if (count($timestamps) >= $max) {
            $allowed = false;
        } else {
            $timestamps[] = $now;
            ftruncate($fp, 0);
            rewind($fp);
            fwrite($fp, json_encode($timestamps));
            fflush($fp);
        }

        flock($fp, LOCK_UN);
    }

    fclose($fp);
    return $allowed;
}

/**
 * Detect duplicate submission within configured cooldown window
 */
function is_duplicate_submission(string $mobile, string $configuration, string $enquiryType): bool
{
    global $storage_config;
    init_secure_session();

    $window    = (int)($storage_config['duplicate_window'] ?? 900);
    $now       = time();
    $signature = hash('sha256', $mobile . '|' . $configuration . '|' . $enquiryType);

    if (isset($_SESSION['recent_submissions'][$signature])) {
        $lastTs = (int)$_SESSION['recent_submissions'][$signature];
        if (($now - $lastTs) < $window) {
            return true;
        }
    }

    $csvFile = (string)$storage_config['leads_csv_file'];
    if (is_file($csvFile) && ($fp = @fopen($csvFile, 'r'))) {
        if (flock($fp, LOCK_SH)) {
            $header = fgetcsv($fp);
            while (($row = fgetcsv($fp)) !== false) {
                if (count($row) < 8) {
                    continue;
                }
                $rowTs     = strtotime((string)$row[1]);
                $rowMobile = preg_replace('/\D+/', '', (string)$row[3]);
                if (strlen($rowMobile) === 12 && strpos($rowMobile, '91') === 0) {
                    $rowMobile = substr($rowMobile, 2);
                }
                $rowCfg  = (string)$row[5];
                $rowType = (string)$row[6];

                if (
                    $rowTs !== false &&
                    ($now - $rowTs) < $window &&
                    $rowMobile === $mobile &&
                    $rowCfg === $configuration &&
                    $rowType === $enquiryType
                ) {
                    flock($fp, LOCK_UN);
                    fclose($fp);
                    return true;
                }
            }
            flock($fp, LOCK_UN);
        }
        fclose($fp);
    }

    return false;
}

function mark_submission_recorded(string $mobile, string $configuration, string $enquiryType): void
{
    init_secure_session();
    if (!isset($_SESSION['recent_submissions']) || !is_array($_SESSION['recent_submissions'])) {
        $_SESSION['recent_submissions'] = [];
    }
    $signature = hash('sha256', $mobile . '|' . $configuration . '|' . $enquiryType);
    $_SESSION['recent_submissions'][$signature] = time();
}

/**
 * Validate and normalize POST payload strictly on server
 */
function validate_enquiry_payload(array $post): array
{
    global $allowed_configurations, $allowed_enquiry_types, $allowed_timelines;

    $errors = [];

    $fullName       = sanitize_plain_text($post['full_name'] ?? '', 100);
    $mobileRaw      = sanitize_plain_text($post['mobile_number'] ?? '', 30);
    $email          = sanitize_plain_text($post['email'] ?? '', 150);
    $configuration  = sanitize_plain_text($post['configuration'] ?? '', 60);
    $enquiryType    = sanitize_plain_text($post['enquiry_type'] ?? '', 60);
    $timeline       = sanitize_plain_text($post['purchase_timeline'] ?? '', 60);
    $enquiryMessage = sanitize_plain_text($post['enquiry_message'] ?? '', 500);
    $formLocation   = sanitize_plain_text($post['form_location'] ?? 'landing_form', 40);

    $nameLen   = function_exists('mb_strlen') ? mb_strlen($fullName, 'UTF-8') : strlen($fullName);
    $nameValid = @preg_match('/^[\p{L}\s.\'-]{2,100}$/u', $fullName);
    if ($nameValid === false) {
        $nameValid = preg_match('/^[a-zA-Z\s.\'-]{2,100}$/', $fullName);
    }
    if ($fullName === '' || $nameLen < 2 || !$nameValid) {
        $errors['full_name'] = 'Please enter a valid full name (at least 2 characters).';
    }

    $normalizedMobile = normalize_indian_mobile($mobileRaw);
    if ($normalizedMobile === '') {
        $errors['mobile_number'] = 'Please enter a valid 10-digit Indian mobile number.';
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    if ($configuration === '') {
        $configuration = '3 BHK Luxury Residence';
    } elseif (!in_array($configuration, $allowed_configurations, true)) {
        $errors['configuration'] = 'Please select a valid residence configuration.';
    }

    if ($enquiryType === '') {
        $enquiryType = 'Request Project Details';
    } elseif (!in_array($enquiryType, $allowed_enquiry_types, true)) {
        $errors['enquiry_type'] = 'Please select a valid enquiry type.';
    }

    if ($timeline === '') {
        $timeline = 'Exploring Options';
    } elseif (!in_array($timeline, $allowed_timelines, true)) {
        $errors['purchase_timeline'] = 'Please select a valid purchase timeline.';
    }

    $sessionAttr = $_SESSION['attribution'] ?? [];
    $utmSource   = sanitize_plain_text($post['utm_source'] ?? ($sessionAttr['utm_source'] ?? ''), 150);
    $utmMedium   = sanitize_plain_text($post['utm_medium'] ?? ($sessionAttr['utm_medium'] ?? ''), 150);
    $utmCampaign = sanitize_plain_text($post['utm_campaign'] ?? ($sessionAttr['utm_campaign'] ?? ''), 150);
    $utmTerm     = sanitize_plain_text($post['utm_term'] ?? ($sessionAttr['utm_term'] ?? ''), 150);
    $utmContent  = sanitize_plain_text($post['utm_content'] ?? ($sessionAttr['utm_content'] ?? ''), 150);
    $gclid       = sanitize_plain_text($post['gclid'] ?? ($sessionAttr['gclid'] ?? ''), 180);

    $rawPageUrl = sanitize_plain_text($post['page_url'] ?? ($sessionAttr['landing_url'] ?? ''), 500);
    if ($rawPageUrl !== '' && preg_match('/^https?:\/\//i', $rawPageUrl)) {
        $landingUrl = $rawPageUrl;
    } else {
        $landingUrl = get_canonical_url();
    }

    return [
        'valid'  => empty($errors),
        'errors' => $errors,
        'data'   => [
            'full_name'         => $fullName,
            'mobile'            => $normalizedMobile,
            'email'             => $email,
            'configuration'     => $configuration,
            'enquiry_type'      => $enquiryType,
            'purchase_timeline' => $timeline,
            'enquiry_message'   => $enquiryMessage,
            'consent_status'    => 'Submitted',
            'utm_source'        => $utmSource,
            'utm_medium'        => $utmMedium,
            'utm_campaign'      => $utmCampaign,
            'utm_term'          => $utmTerm,
            'utm_content'       => $utmContent,
            'gclid'             => $gclid,
            'landing_url'       => $landingUrl,
            'form_location'     => $formLocation,
        ],
    ];
}

/**
 * Store verified enquiry into protected CSV file with exclusive file locking
 */
function store_lead_csv(array $lead): bool
{
    global $storage_config;

    $dir     = (string)$storage_config['leads_dir'];
    $csvFile = (string)$storage_config['leads_csv_file'];

    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        app_log_error('storage', 'Failed to create protected leads directory.');
        return false;
    }

    $fp = @fopen($csvFile, 'c+');
    if (!$fp) {
        app_log_error('storage', 'Unable to open leads CSV file for writing.');
        return false;
    }

    $written = false;
    if (flock($fp, LOCK_EX)) {
        $stat = fstat($fp);
        if (($stat['size'] ?? 0) === 0) {
            fputcsv($fp, [
                'Lead ID',
                'Date and Time',
                'Name',
                'Mobile',
                'Email',
                'Configuration',
                'Enquiry Type',
                'Purchase Timeline',
                'Consent Status',
                'UTM Source',
                'UTM Medium',
                'UTM Campaign',
                'UTM Term',
                'UTM Content',
                'Google Click ID (gclid)',
                'Landing Page URL',
                'Form Location',
                'Enquiry Message',
            ]);
        } else {
            fseek($fp, 0, SEEK_END);
        }

        $row = [
            sanitize_csv_cell((string)$lead['lead_id']),
            sanitize_csv_cell((string)$lead['created_at']),
            sanitize_csv_cell((string)$lead['full_name']),
            sanitize_csv_cell((string)$lead['mobile']),
            sanitize_csv_cell((string)$lead['email']),
            sanitize_csv_cell((string)$lead['configuration']),
            sanitize_csv_cell((string)$lead['enquiry_type']),
            sanitize_csv_cell((string)$lead['purchase_timeline']),
            sanitize_csv_cell((string)$lead['consent_status']),
            sanitize_csv_cell((string)$lead['utm_source']),
            sanitize_csv_cell((string)$lead['utm_medium']),
            sanitize_csv_cell((string)$lead['utm_campaign']),
            sanitize_csv_cell((string)$lead['utm_term']),
            sanitize_csv_cell((string)$lead['utm_content']),
            sanitize_csv_cell((string)$lead['gclid']),
            sanitize_csv_cell((string)$lead['landing_url']),
            sanitize_csv_cell((string)$lead['form_location']),
            sanitize_csv_cell((string)($lead['enquiry_message'] ?? '')),
        ];

        $written = fputcsv($fp, $row) !== false;
        fflush($fp);
        flock($fp, LOCK_UN);
    }

    fclose($fp);
    @chmod($csvFile, 0640);
    return $written;
}

/**
 * Optional MySQL PDO persistence (active only if db_enabled = true in config.php)
 */
function store_lead_db(array $lead): bool
{
    global $storage_config;
    if (empty($storage_config['db_enabled'])) {
        return true;
    }

    try {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=utf8mb4',
            $storage_config['db_host'],
            $storage_config['db_name']
        );
        $pdo = new PDO($dsn, $storage_config['db_user'], $storage_config['db_pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        $stmt = $pdo->prepare(
            'INSERT INTO emaar_elara_leads
            (lead_id, created_at, full_name, mobile, email, configuration, enquiry_type, purchase_timeline, consent_status, utm_source, utm_medium, utm_campaign, utm_term, utm_content, gclid, landing_url, form_location)
            VALUES
            (:lead_id, :created_at, :full_name, :mobile, :email, :configuration, :enquiry_type, :purchase_timeline, :consent_status, :utm_source, :utm_medium, :utm_campaign, :utm_term, :utm_content, :gclid, :landing_url, :form_location)'
        );

        return $stmt->execute([
            ':lead_id'           => $lead['lead_id'],
            ':created_at'        => $lead['created_at'],
            ':full_name'         => $lead['full_name'],
            ':mobile'            => $lead['mobile'],
            ':email'             => $lead['email'],
            ':configuration'     => $lead['configuration'],
            ':enquiry_type'      => $lead['enquiry_type'],
            ':purchase_timeline' => $lead['purchase_timeline'],
            ':consent_status'    => $lead['consent_status'],
            ':utm_source'        => $lead['utm_source'],
            ':utm_medium'        => $lead['utm_medium'],
            ':utm_campaign'      => $lead['utm_campaign'],
            ':utm_term'          => $lead['utm_term'],
            ':utm_content'       => $lead['utm_content'],
            ':gclid'             => $lead['gclid'],
            ':landing_url'       => $lead['landing_url'],
            ':form_location'     => $lead['form_location'],
        ]);
    } catch (Throwable $ex) {
        app_log_error('database', $ex->getMessage());
        return false;
    }
}

/**
 * Sync verified enquiry lead to Google Sheets via Google Apps Script Web App webhook.
 */
function sync_lead_to_google_sheet(array $lead): array
{
    global $google_sheets_config;

    if (empty($google_sheets_config['enabled'])) {
        return [
            'synced' => false,
            'status' => 'not_configured',
            'detail' => 'Google Sheets integration is disabled in includes/config.php.',
        ];
    }

    $webhookUrl = trim((string)($google_sheets_config['webhook_url'] ?? ''));
    if ($webhookUrl === '' || strpos($webhookUrl, 'https://script.google.com/') !== 0) {
        return [
            'synced' => false,
            'status' => 'invalid_url',
            'detail' => 'Google Sheets webhook_url must be a valid https://script.google.com/ Web App URL.',
        ];
    }

    $timeout = max(2, min(15, (int)($google_sheets_config['timeout'] ?? 6)));
    $payload = json_encode([
        'secret'            => (string)($google_sheets_config['secret'] ?? ''),
        'sheet_name'        => (string)($google_sheets_config['sheet_name'] ?? 'Leads'),
        'project'           => 'Emaar Elara',
        'lead_id'           => (string)($lead['lead_id'] ?? ''),
        'created_at'        => (string)($lead['created_at'] ?? ''),
        'full_name'         => (string)($lead['full_name'] ?? ''),
        'mobile'            => '+91 ' . (string)($lead['mobile'] ?? ''),
        'email'             => (string)($lead['email'] ?? ''),
        'configuration'     => (string)($lead['configuration'] ?? ''),
        'enquiry_type'      => (string)($lead['enquiry_type'] ?? ''),
        'purchase_timeline' => (string)($lead['purchase_timeline'] ?? ''),
        'enquiry_message'   => (string)($lead['enquiry_message'] ?? ''),
        'consent_status'    => (string)($lead['consent_status'] ?? ''),
        'utm_source'        => (string)($lead['utm_source'] ?? ''),
        'utm_medium'        => (string)($lead['utm_medium'] ?? ''),
        'utm_campaign'      => (string)($lead['utm_campaign'] ?? ''),
        'utm_term'          => (string)($lead['utm_term'] ?? ''),
        'utm_content'       => (string)($lead['utm_content'] ?? ''),
        'gclid'             => (string)($lead['gclid'] ?? ''),
        'landing_url'       => (string)($lead['landing_url'] ?? ''),
        'form_location'     => (string)($lead['form_location'] ?? ''),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    if ($payload === false) {
        return [
            'synced' => false,
            'status' => 'encode_failed',
            'detail' => 'Failed to encode lead payload as JSON.',
        ];
    }

    $responseBody = '';
    $httpCode     = 0;

    if (function_exists('curl_init')) {
        $canFollow = ((string)@ini_get('open_basedir') === '' && strtolower((string)@ini_get('safe_mode')) !== 'on');
        $ch = curl_init($webhookUrl);
        $curlOpts = [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json; charset=UTF-8',
                'Accept: application/json',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(4, $timeout),
            CURLOPT_SSL_VERIFYPEER => true,
        ];
        if ($canFollow) {
            $curlOpts[CURLOPT_FOLLOWLOCATION] = true;
            $curlOpts[CURLOPT_MAXREDIRS]      = 5;
        }
        @curl_setopt_array($ch, $curlOpts);
        $res      = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($res === false) {
            app_log_error('google_sheets', 'cURL error: ' . $curlErr);
            return [
                'synced' => false,
                'status' => 'sync_failed',
                'detail' => 'Network error communicating with Google Apps Script.',
            ];
        }
        $responseBody = (string)$res;
    } else {
        $context = stream_context_create([
            'http' => [
                'method'          => 'POST',
                'header'          => "Content-Type: application/json; charset=UTF-8\r\nAccept: application/json\r\n",
                'content'         => $payload,
                'timeout'         => $timeout,
                'follow_location' => 1,
                'ignore_errors'   => true,
            ],
        ]);
        $res = @file_get_contents($webhookUrl, false, $context);
        if ($res === false) {
            app_log_error('google_sheets', 'HTTP stream request failed.');
            return [
                'synced' => false,
                'status' => 'sync_failed',
                'detail' => 'HTTP stream error communicating with Google Apps Script.',
            ];
        }
        $responseBody = (string)$res;
        $httpCode     = 200;
    }

    $decoded = json_decode($responseBody, true);
    if (($httpCode >= 200 && $httpCode < 300 && is_array($decoded) && !empty($decoded['success'])) || $httpCode === 302) {
        return [
            'synced' => true,
            'status' => 'synced',
            'detail' => 'Lead appended to Google Sheet.',
        ];
    }

    app_log_error('google_sheets', 'Unexpected Apps Script response (HTTP ' . $httpCode . '): ' . substr($responseBody, 0, 200));
    return [
        'synced' => false,
        'status' => 'sync_failed',
        'detail' => 'Apps Script did not confirm row append.',
    ];
}

/**
 * Sync verified enquiry lead to Web3Forms inbox delivery API.
 */
function sync_lead_to_web3forms(array $lead): array
{
    global $web3forms_config;

    if (empty($web3forms_config['enabled'])) {
        return [
            'synced' => false,
            'status' => 'not_configured',
            'detail' => 'Web3Forms integration is disabled in includes/config.php.',
        ];
    }

    if (empty($web3forms_config['server_sync'])) {
        return [
            'synced' => false,
            'status' => 'client_required',
            'detail' => 'Web3Forms delivery is handled client-side by browser FormData submission.',
        ];
    }

    $accessKey = trim((string)($web3forms_config['access_key'] ?? ''));
    $endpoint  = trim((string)($web3forms_config['endpoint'] ?? 'https://api.web3forms.com/submit'));
    if ($accessKey === '' || $endpoint === '') {
        return [
            'synced' => false,
            'status' => 'not_configured',
            'detail' => 'Web3Forms access_key or endpoint missing in includes/config.php.',
        ];
    }

    $timeout  = max(2, min(15, (int)($web3forms_config['timeout'] ?? 6)));
    $baseSubj = trim((string)($web3forms_config['subject'] ?? 'New Emaar Elara Enquiry'));
    $etype    = trim((string)($lead['enquiry_type'] ?? 'Enquiry'));

    $lines = [
        'Project: Emaar Elara (Gomti Nagar Extension, Lucknow)',
        'Lead ID: ' . (string)($lead['lead_id'] ?? ''),
        'Submitted At: ' . (string)($lead['created_at'] ?? ''),
        'Full Name: ' . (string)($lead['full_name'] ?? ''),
        'Mobile Number: +91 ' . (string)($lead['mobile'] ?? ''),
        'Email Address: ' . (($lead['email'] ?? '') !== '' ? (string)$lead['email'] : 'Not provided'),
        'Configuration: ' . (string)($lead['configuration'] ?? ''),
        'Enquiry Type: ' . $etype,
        'Enquiry Message: ' . (($lead['enquiry_message'] ?? '') !== '' ? (string)$lead['enquiry_message'] : 'None'),
        'Form Source: ' . (string)($lead['form_location'] ?? ''),
        'UTM Source: ' . (($lead['utm_source'] ?? '') !== '' ? (string)$lead['utm_source'] : '-'),
        'UTM Medium: ' . (($lead['utm_medium'] ?? '') !== '' ? (string)$lead['utm_medium'] : '-'),
        'UTM Campaign: ' . (($lead['utm_campaign'] ?? '') !== '' ? (string)$lead['utm_campaign'] : '-'),
        'GCLID: ' . (($lead['gclid'] ?? '') !== '' ? (string)$lead['gclid'] : '-'),
        'Landing Page: ' . (string)($lead['landing_url'] ?? ''),
    ];

    $body = [
        'access_key' => $accessKey,
        'subject'    => $baseSubj . ' (' . $etype . ')',
        'from_name'  => trim((string)($web3forms_config['from_name'] ?? 'Emaar Elara - GreenNest Realtors')),
        'name'       => (string)($lead['full_name'] ?? ''),
        'phone'      => '+91 ' . (string)($lead['mobile'] ?? ''),
        'message'    => implode("\n", $lines),
    ];

    $leadEmail = trim((string)($lead['email'] ?? ''));
    if ($leadEmail !== '' && filter_var($leadEmail, FILTER_VALIDATE_EMAIL)) {
        $body['email'] = $leadEmail;
    }

    $payload = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    if ($payload === false) {
        return [
            'synced' => false,
            'status' => 'encode_failed',
            'detail' => 'Failed to encode Web3Forms payload as JSON.',
        ];
    }

    $responseBody = '';
    $httpCode     = 0;

    if (function_exists('curl_init')) {
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json; charset=UTF-8',
                'Accept: application/json',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(4, $timeout),
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $res      = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($res === false) {
            app_log_error('web3forms', 'cURL error: ' . $curlErr);
            return [
                'synced' => false,
                'status' => 'sync_failed',
                'detail' => 'Network error communicating with Web3Forms.',
            ];
        }
        $responseBody = (string)$res;
    } else {
        $context = stream_context_create([
            'http' => [
                'method'        => 'POST',
                'header'        => "Content-Type: application/json; charset=UTF-8\r\nAccept: application/json\r\n",
                'content'       => $payload,
                'timeout'       => $timeout,
                'ignore_errors' => true,
            ],
        ]);
        $res = @file_get_contents($endpoint, false, $context);
        if ($res === false) {
            app_log_error('web3forms', 'HTTP stream request failed.');
            return [
                'synced' => false,
                'status' => 'sync_failed',
                'detail' => 'HTTP stream error communicating with Web3Forms.',
            ];
        }
        $responseBody = (string)$res;
        $httpCode     = 200;
    }

    $decoded = json_decode($responseBody, true);
    if ($httpCode >= 200 && $httpCode < 300 && is_array($decoded) && !empty($decoded['success'])) {
        return [
            'synced' => true,
            'status' => 'sent',
            'detail' => 'Enquiry dispatched via Web3Forms.',
        ];
    }

    app_log_error('web3forms', 'Unexpected Web3Forms response (HTTP ' . $httpCode . '): ' . substr($responseBody, 0, 200));
    return [
        'synced' => false,
        'status' => 'sync_failed',
        'detail' => 'Web3Forms did not confirm email delivery.',
    ];
}
