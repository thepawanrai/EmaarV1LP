<?php
/**
 * Emaar Elara - Native PHP Email Notification Handler
 * Supports native PHP mail() and optional socket SMTP (no Composer required).
 */

declare(strict_types=1);

if (basename($_SERVER['PHP_SELF'] ?? '') === 'mailer.php') {
    http_response_code(403);
    exit('Direct access forbidden.');
}

/**
 * Send enquiry notification email to configured business inbox.
 * Returns ['sent' => bool, 'status' => string, 'detail' => string]
 */
function send_enquiry_notification(array $lead): array
{
    global $contact_config, $smtp_config, $site_config;

    $recipient = trim((string)($contact_config['business_email'] ?? ''));
    if ($recipient === '' || !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        return [
            'sent'   => false,
            'status' => 'not_configured',
            'detail' => 'Business email recipient is not configured in includes/config.php.',
        ];
    }

    $fromEmail = trim((string)($contact_config['mail_from_email'] ?? ''));
    if ($fromEmail === '' || !filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
        $host = preg_replace('/[^a-zA-Z0-9.\-]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
        $host = preg_replace('/^www\./i', '', $host);
        if (strpos($host, '.') === false) {
            return [
                'sent'   => false,
                'status' => 'not_configured',
                'detail' => 'Sender mail_from_email is not configured in includes/config.php.',
            ];
        }
        $fromEmail = 'noreply@' . $host;
    }

    $fromName = str_replace(["\r", "\n"], '', (string)($contact_config['mail_from_name'] ?? $site_config['project_name']));
    $subject  = str_replace(["\r", "\n"], '', (string)($contact_config['email_subject'] ?? 'New Emaar Elara Enquiry'));

    $replyTo = '';
    if (!empty($lead['email']) && filter_var($lead['email'], FILTER_VALIDATE_EMAIL)) {
        $replyTo = str_replace(["\r", "\n"], '', $lead['email']);
    }

    $plainBody = build_enquiry_plain_email($lead);
    $htmlBody  = build_enquiry_html_email($lead);
    $boundary  = 'elara_boundary_' . bin2hex(random_bytes(8));

    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        'From: ' . $fromName . ' <' . $fromEmail . '>',
    ];
    if ($replyTo !== '') {
        $headers[] = 'Reply-To: ' . $replyTo;
    }

    $mimeBody  = "--{$boundary}\r\n";
    $mimeBody .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $mimeBody .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $mimeBody .= $plainBody . "\r\n\r\n";
    $mimeBody .= "--{$boundary}\r\n";
    $mimeBody .= "Content-Type: text/html; charset=UTF-8\r\n";
    $mimeBody .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $mimeBody .= $htmlBody . "\r\n\r\n";
    $mimeBody .= "--{$boundary}--";

    if (!empty($smtp_config['enabled'])) {
        return send_via_native_smtp($smtp_config, $fromEmail, $fromName, $recipient, $subject, $headers, $mimeBody);
    }

    $ok = @mail($recipient, $subject, $mimeBody, implode("\r\n", $headers));
    if ($ok) {
        return [
            'sent'   => true,
            'status' => 'sent_mail',
            'detail' => 'Dispatched via PHP mail().',
        ];
    }

    app_log_error('mailer', 'PHP mail() returned false for lead ' . ($lead['lead_id'] ?? 'unknown'));
    return [
        'sent'   => false,
        'status' => 'delivery_failed',
        'detail' => 'PHP mail() failed on this server; configure Hostinger SMTP in includes/config.php.',
    ];
}

function build_enquiry_plain_email(array $lead): string
{
    $lines = [
        'NEW ENQUIRY - EMAAR ELARA (LUCKNOW)',
        '========================================',
        'Lead ID:            ' . ($lead['lead_id'] ?? ''),
        'Submitted At:       ' . ($lead['created_at'] ?? ''),
        'Full Name:          ' . ($lead['full_name'] ?? ''),
        'Mobile Number:      +91 ' . ($lead['mobile'] ?? ''),
        'Email Address:      ' . (($lead['email'] ?? '') !== '' ? $lead['email'] : 'Not provided'),
        'Configuration:      ' . ($lead['configuration'] ?? ''),
        'Enquiry Type:       ' . ($lead['enquiry_type'] ?? ''),
        'Enquiry Message:    ' . (($lead['enquiry_message'] ?? '') !== '' ? $lead['enquiry_message'] : 'None'),
        'Form Source:        ' . ($lead['form_location'] ?? ''),
        '',
        'CAMPAIGN ATTRIBUTION',
        '----------------------------------------',
        'UTM Source:         ' . (($lead['utm_source'] ?? '') !== '' ? $lead['utm_source'] : '-'),
        'UTM Medium:         ' . (($lead['utm_medium'] ?? '') !== '' ? $lead['utm_medium'] : '-'),
        'UTM Campaign:       ' . (($lead['utm_campaign'] ?? '') !== '' ? $lead['utm_campaign'] : '-'),
        'UTM Term:           ' . (($lead['utm_term'] ?? '') !== '' ? $lead['utm_term'] : '-'),
        'UTM Content:        ' . (($lead['utm_content'] ?? '') !== '' ? $lead['utm_content'] : '-'),
        'GCLID:              ' . (($lead['gclid'] ?? '') !== '' ? $lead['gclid'] : '-'),
        'Landing Page URL:   ' . (($lead['landing_url'] ?? '') !== '' ? $lead['landing_url'] : '-'),
    ];
    return implode("\r\n", $lines);
}

function build_enquiry_html_email(array $lead): string
{
    $rows = [
        'Project'           => 'Emaar Elara (Gomti Nagar Extension, Lucknow)',
        'Lead ID'           => $lead['lead_id'] ?? '',
        'Date & Time'       => $lead['created_at'] ?? '',
        'Full Name'         => $lead['full_name'] ?? '',
        'Mobile Number'     => '+91 ' . ($lead['mobile'] ?? ''),
        'Email Address'     => ($lead['email'] ?? '') !== '' ? $lead['email'] : 'Not provided',
        'Configuration'     => $lead['configuration'] ?? '',
        'Enquiry Type'      => $lead['enquiry_type'] ?? '',
        'Enquiry Message'   => ($lead['enquiry_message'] ?? '') !== '' ? $lead['enquiry_message'] : 'None',
        'Form Location'     => $lead['form_location'] ?? '',
        'UTM Source'        => $lead['utm_source'] ?? '-',
        'UTM Medium'        => $lead['utm_medium'] ?? '-',
        'UTM Campaign'      => $lead['utm_campaign'] ?? '-',
        'UTM Term'          => $lead['utm_term'] ?? '-',
        'UTM Content'       => $lead['utm_content'] ?? '-',
        'GCLID'             => $lead['gclid'] ?? '-',
        'Landing Page URL'  => $lead['landing_url'] ?? '-',
    ];

    $trs = '';
    foreach ($rows as $label => $value) {
        $val = trim((string)$value) === '' ? '-' : (string)$value;
        $trs .= '<tr>'
            . '<td style="padding:10px 14px;border-bottom:1px solid #e5dfd2;font-weight:600;color:#1B1E23;width:36%;">' . e($label) . '</td>'
            . '<td style="padding:10px 14px;border-bottom:1px solid #e5dfd2;color:#242424;">' . e($val) . '</td>'
            . '</tr>';
    }

    return '<!DOCTYPE html><html><body style="margin:0;padding:24px;background:#FAF8F4;font-family:Arial,Helvetica,sans-serif;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:620px;margin:0 auto;background:#FFFFFF;border:1px solid #E4DEC9;">'
        . '<tr><td style="background:#1B1E23;padding:22px 24px;color:#FFFFFF;">'
        . '<p style="margin:0 0 4px;font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#B39256;">GreenNest Realtors Advisory Desk</p>'
        . '<h1 style="margin:0;font-size:22px;font-weight:600;">New Emaar Elara Enquiry</h1>'
        . '</td></tr>'
        . '<tr><td style="padding:18px 24px;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;font-size:14px;">' . $trs . '</table>'
        . '</td></tr>'
        . '</table></body></html>';
}

/**
 * Minimal native PHP socket SMTP client (SSL/TLS) without external packages.
 */
function send_via_native_smtp(array $smtp, string $fromEmail, string $fromName, string $to, string $subject, array $headers, string $body): array
{
    $host       = trim((string)($smtp['host'] ?? ''));
    $port       = (int)($smtp['port'] ?? 465);
    $encryption = strtolower((string)($smtp['encryption'] ?? 'ssl'));
    $username   = (string)($smtp['username'] ?? '');
    $password   = (string)($smtp['password'] ?? '');

    if ($host === '' || $username === '' || $password === '') {
        return [
            'sent'   => false,
            'status' => 'smtp_not_configured',
            'detail' => 'SMTP enabled but host/username/password missing in includes/config.php.',
        ];
    }

    $remote = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $socket = @stream_socket_client($remote, $errno, $errstr, 12);
    if (!$socket) {
        app_log_error('smtp', "Connection failed: {$errstr} ({$errno})");
        return ['sent' => false, 'status' => 'smtp_failed', 'detail' => 'Unable to connect to SMTP server.'];
    }

    stream_set_timeout($socket, 12);
    $read = static function () use ($socket): string {
        $resp = '';
        while ($line = fgets($socket, 515)) {
            $resp .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $resp;
    };
    $cmd = static function (string $command, string $expectedCode) use ($socket, $read): bool {
        fwrite($socket, $command . "\r\n");
        $resp = $read();
        return strpos($resp, $expectedCode) === 0;
    };

    $greeting = $read();
    if (strpos($greeting, '220') !== 0) {
        fclose($socket);
        return ['sent' => false, 'status' => 'smtp_failed', 'detail' => 'Invalid SMTP greeting.'];
    }

    $heloHost = preg_replace('/[^a-zA-Z0-9.\-]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';
    if (!$cmd('EHLO ' . $heloHost, '250')) {
        fclose($socket);
        return ['sent' => false, 'status' => 'smtp_failed', 'detail' => 'SMTP EHLO rejected.'];
    }

    if ($encryption === 'tls') {
        if (!$cmd('STARTTLS', '220') || !@stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            fclose($socket);
            return ['sent' => false, 'status' => 'smtp_failed', 'detail' => 'SMTP STARTTLS failed.'];
        }
        if (!$cmd('EHLO ' . $heloHost, '250')) {
            fclose($socket);
            return ['sent' => false, 'status' => 'smtp_failed', 'detail' => 'SMTP EHLO post-TLS failed.'];
        }
    }

    if (
        !$cmd('AUTH LOGIN', '334') ||
        !$cmd(base64_encode($username), '334') ||
        !$cmd(base64_encode($password), '235') ||
        !$cmd('MAIL FROM:<' . $fromEmail . '>', '250') ||
        !$cmd('RCPT TO:<' . $to . '>', '250') ||
        !$cmd('DATA', '354')
    ) {
        fclose($socket);
        app_log_error('smtp', 'SMTP authentication or envelope command failed.');
        return ['sent' => false, 'status' => 'smtp_failed', 'detail' => 'SMTP authentication or recipient command failed.'];
    }

    $fullMessage = 'To: <' . $to . ">\r\n"
        . 'Subject: ' . $subject . "\r\n"
        . 'Date: ' . date('r') . "\r\n"
        . implode("\r\n", $headers) . "\r\n\r\n"
        . str_replace("\r\n.", "\r\n..", $body) . "\r\n.";

    if (!$cmd($fullMessage, '250')) {
        fclose($socket);
        return ['sent' => false, 'status' => 'smtp_failed', 'detail' => 'SMTP message body rejected.'];
    }

    $cmd('QUIT', '221');
    fclose($socket);

    return ['sent' => true, 'status' => 'sent_smtp', 'detail' => 'Dispatched via SMTP.'];
}
