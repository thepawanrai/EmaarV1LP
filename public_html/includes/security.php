<?php
/**
 * Emaar Elara - Security, Session, Attribution & Sanitization Helpers
 * Pure PHP 7.4+ / 8.x compatible.
 */

declare(strict_types=1);

if (basename($_SERVER['PHP_SELF'] ?? '') === 'security.php') {
    http_response_code(403);
    exit('Direct access forbidden.');
}

// Disable raw PHP error output in production; log safely instead
@ini_set('display_errors', '0');
@ini_set('log_errors', '1');

/**
 * Safe HTML escaping
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Detect HTTPS reliably behind reverse proxies / Hostinger load balancers
 */
function is_https_request(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        return true;
    }
    if (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) {
        return true;
    }
    return false;
}

/**
 * Start hardened PHP session safely
 */
function init_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = is_https_request();
    @ini_set('session.use_strict_mode', '1');
    @ini_set('session.use_only_cookies', '1');

    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } else {
        session_set_cookie_params(0, '/; samesite=Lax', '', $isHttps, true);
    }

    session_start();
}

/**
 * Apply baseline HTTP security headers for HTML pages & API responses
 */
function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}

/**
 * Generate or return per-session CSRF token
 */
function get_csrf_token(): string
{
    init_secure_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Constant-time CSRF validation
 */
function verify_csrf_token(?string $token): bool
{
    init_secure_session();
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Build canonical URL safely from config or sanitized Host header
 */
function get_canonical_url(string $pagePath = ''): string
{
    global $site_config;

    $cleanPath = ltrim($pagePath, '/');
    $base      = rtrim((string)($site_config['canonical_base_url'] ?? ''), '/');

    if ($base !== '' && filter_var($base, FILTER_VALIDATE_URL)) {
        return $cleanPath === '' ? $base . '/' : $base . '/' . $cleanPath;
    }

    $scheme = is_https_request() ? 'https' : 'http';
    $host   = (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
    // Strip invalid characters from Host header to prevent Host header injection
    $host   = preg_replace('/[^a-zA-Z0-9.\-:]/', '', $host) ?: 'localhost';

    $scriptDir = str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/')));
    if (substr($scriptDir, -9) === '/handlers' || substr($scriptDir, -4) === '/api') {
        $scriptDir = dirname($scriptDir);
    }
    $scriptDir = rtrim($scriptDir, '/');
    $prefix    = $scriptDir === '' ? '' : $scriptDir;

    return $scheme . '://' . $host . $prefix . '/' . $cleanPath;
}

/**
 * Capture and preserve Google Ads / UTM attribution across PHP session
 */
function capture_session_attribution(): array
{
    init_secure_session();

    $keys = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid'];
    if (!isset($_SESSION['attribution']) || !is_array($_SESSION['attribution'])) {
        $_SESSION['attribution'] = [];
    }

    $hasNewParams = false;
    $incoming     = [];

    foreach ($keys as $key) {
        if (isset($_GET[$key]) && is_string($_GET[$key])) {
            $clean = sanitize_plain_text($_GET[$key], 180);
            if ($clean !== '') {
                $incoming[$key] = $clean;
                $hasNewParams   = true;
            }
        }
    }

    // Only update stored attribution when new campaign parameters arrive
    if ($hasNewParams) {
        foreach ($keys as $key) {
            $_SESSION['attribution'][$key] = $incoming[$key] ?? '';
        }
    }

    if (empty($_SESSION['attribution']['landing_url']) && !empty($_SERVER['REQUEST_URI'])) {
        $_SESSION['attribution']['landing_url'] = get_canonical_url(ltrim((string)$_SERVER['REQUEST_URI'], '/'));
    }

    return $_SESSION['attribution'];
}

/**
 * Sanitize single-line plain text input
 */
function sanitize_plain_text($value, int $maxLength = 200): string
{
    if (!is_string($value)) {
        return '';
    }
    $clean = trim($value);
    $clean = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $clean) ?? '';
    $clean = preg_replace('/\s+/u', ' ', $clean) ?? '';
    if (function_exists('mb_substr')) {
        return mb_substr($clean, 0, $maxLength, 'UTF-8');
    }
    return substr($clean, 0, $maxLength);
}

/**
 * Neutralize spreadsheet formula injection when writing CSV text fields
 */
function sanitize_csv_cell(string $value): string
{
    $clean = preg_replace('/[\r\n]+/', ' ', $value) ?? '';
    if ($clean !== '' && preg_match('/^[=+\-@\t\r]/', $clean)) {
        return "'" . $clean;
    }
    return $clean;
}

/**
 * Validate and normalize Indian 10-digit mobile number (returns 10 digits or empty string)
 */
function normalize_indian_mobile(string $raw): string
{
    $digits = preg_replace('/\D+/', '', $raw) ?? '';
    if (strlen($digits) === 12 && strpos($digits, '91') === 0) {
        $digits = substr($digits, 2);
    } elseif (strlen($digits) === 11 && strpos($digits, '0') === 0) {
        $digits = substr($digits, 1);
    }

    if (preg_match('/^[6-9]\d{9}$/', $digits)) {
        return $digits;
    }
    return '';
}

/**
 * Internal protected error logging (never exposed to browser)
 */
function app_log_error(string $context, string $message): void
{
    global $storage_config;
    $logDir = $storage_config['logs_dir'] ?? (dirname(__DIR__) . '/storage/logs');
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    $logFile = rtrim($logDir, '/') . '/app.log';
    $entry   = sprintf("[%s] [%s] %s\n", date('Y-m-d H:i:s'), $context, $message);
    @file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
}
