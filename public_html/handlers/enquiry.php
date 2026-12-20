<?php
/**
 * Emaar Elara - Enquiry Form Submission Endpoint
 * Supports both Fetch/AJAX JSON responses and standard progressive POST redirects.
 */

declare(strict_types=1);

ob_start();

require_once dirname(__DIR__) . '/includes/config.php';

$isAjax = (
    strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest' ||
    strpos(strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json') !== false ||
    !empty($_POST['ajax'])
);

function respond_enquiry(bool $isAjax, int $statusCode, array $payload, string $redirectPath = '../index.php#enquiry'): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    if ($isAjax) {
        if (!headers_sent()) {
            http_response_code($statusCode);
            header('Content-Type: application/json; charset=UTF-8');
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if ($statusCode >= 200 && $statusCode < 300) {
        header('Location: ../thank-you.php', true, 303);
        exit;
    }

    $_SESSION['form_flash_error'] = $payload['message'] ?? 'Unable to submit enquiry. Please review your details.';
    $_SESSION['form_flash_errors'] = $payload['errors'] ?? [];
    if (!empty($payload['old'])) {
        $_SESSION['form_flash_old'] = $payload['old'];
    }
    header('Location: ' . $redirectPath, true, 303);
    exit;
}

try {
    init_secure_session();
    send_security_headers();

    if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
        respond_enquiry($isAjax, 405, [
            'success' => false,
            'message' => 'Method not allowed.',
        ]);
    }

    if (!verify_csrf_token(isset($_POST['csrf_token']) ? (string)$_POST['csrf_token'] : null)) {
        respond_enquiry($isAjax, 403, [
            'success' => false,
            'message' => 'Your session expired. Please refresh the page and submit again.',
        ]);
    }

    $honeypot = trim((string)($_POST['company_website'] ?? ''));
    $botcheck = !empty($_POST['botcheck']);
    if ($honeypot !== '' || $botcheck) {
        app_log_error('spam', 'Honeypot triggered from IP hash ' . hash('sha256', get_client_ip()));
        respond_enquiry($isAjax, 400, [
            'success' => false,
            'message' => 'Unable to process your submission. Please try again or call our advisory desk.',
        ]);
    }

    if (!check_submission_rate_limit()) {
        respond_enquiry($isAjax, 429, [
            'success' => false,
            'message' => 'Too many enquiry attempts in a short period. Please wait a few minutes or call ' . $contact_config['phone_display'] . '.',
        ]);
    }

    $validation = validate_enquiry_payload($_POST);
    if (!$validation['valid']) {
        respond_enquiry($isAjax, 422, [
            'success' => false,
            'message' => 'Please check the highlighted fields and try again.',
            'errors'  => $validation['errors'],
            'old'     => [
                'full_name'         => sanitize_plain_text($_POST['full_name'] ?? '', 100),
                'mobile_number'     => sanitize_plain_text($_POST['mobile_number'] ?? '', 30),
                'email'             => sanitize_plain_text($_POST['email'] ?? '', 150),
                'configuration'     => sanitize_plain_text($_POST['configuration'] ?? '', 60),
                'enquiry_type'      => sanitize_plain_text($_POST['enquiry_type'] ?? '', 60),
                'purchase_timeline' => sanitize_plain_text($_POST['purchase_timeline'] ?? '', 60),
                'enquiry_message'   => sanitize_plain_text($_POST['enquiry_message'] ?? '', 500),
            ],
        ]);
    }

    $clean = $validation['data'];

    if (is_duplicate_submission($clean['mobile'], $clean['configuration'], $clean['enquiry_type'])) {
        respond_enquiry($isAjax, 409, [
            'success' => false,
            'message' => 'We have already received your enquiry for this configuration. Our GreenNest Realtors advisor will contact you shortly, or you may call ' . $contact_config['phone_display'] . ' directly.',
        ]);
    }

    date_default_timezone_set('Asia/Kolkata');
    $leadId = 'ELARA-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    $lead   = array_merge($clean, [
        'lead_id'    => $leadId,
        'created_at' => date('Y-m-d H:i:s T'),
    ]);

    $csvSaved = store_lead_csv($lead);
    $dbSaved  = store_lead_db($lead);

    if (!$csvSaved && !$dbSaved) {
        respond_enquiry($isAjax, 500, [
            'success' => false,
            'message' => 'We could not record your enquiry due to a temporary server issue. Please call ' . $contact_config['phone_display'] . ' directly.',
        ]);
    }

    mark_submission_recorded($lead['mobile'], $lead['configuration'], $lead['enquiry_type']);

    $emailResult     = send_enquiry_notification($lead);
    $sheetResult     = sync_lead_to_google_sheet($lead);
    $web3formsResult = sync_lead_to_web3forms($lead);

    $_SESSION['last_lead'] = [
        'lead_id'           => $lead['lead_id'],
        'first_name'        => strtok($lead['full_name'], ' ') ?: $lead['full_name'],
        'configuration'     => $lead['configuration'],
        'enquiry_type'      => $lead['enquiry_type'],
        'purchase_timeline' => $lead['purchase_timeline'],
        'submitted_at'      => $lead['created_at'],
        'email_status'      => $emailResult['status'],
        'sheets_status'     => $sheetResult['status'],
        'web3forms_status'  => $web3formsResult['status'],
        'conversion_fired'  => false,
    ];

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    respond_enquiry($isAjax, 200, [
        'success'          => true,
        'lead_id'          => $lead['lead_id'],
        'redirect_url'     => 'thank-you.php',
        'email_status'     => $emailResult['status'],
        'sheets_status'    => $sheetResult['status'],
        'web3forms_status' => $web3formsResult['status'],
        'message'          => 'Thank you for your interest in Emaar Elara. Our property advisor at GreenNest Realtors will connect with you shortly.',
    ]);
} catch (Throwable $ex) {
    if (function_exists('app_log_error')) {
        app_log_error('enquiry_fatal', $ex->getMessage());
    }
    respond_enquiry($isAjax, 500, [
        'success' => false,
        'message' => 'Temporary server error while recording your enquiry. Please try again or call ' . ($contact_config['phone_display'] ?? '+91 92356 21921') . '.',
    ]);
}
