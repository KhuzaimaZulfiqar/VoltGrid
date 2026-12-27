<?php
/**
 * =============================================================================
 * VoltGrid — API Security, CSRF, JSON Response & Validation Helpers
 * =============================================================================
 * Included by every API endpoint to enforce consistent security headers,
 * session-based CSRF protection, safe JSON parsing, and strict input clamping.
 * =============================================================================
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/env.php';

/**
 * Prevents raw PHP warnings or notices from corrupting JSON API responses.
 * Details are still logged server-side for debugging.
 */
function configure_api_error_handling(): void
{
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL);
}

/**
 * Logs an internal error message without ever leaking internals to clients.
 */
function log_internal_error(string $context, Throwable|string $error): void
{
    $message = $error instanceof Throwable
        ? sprintf('%s: %s in %s:%d', get_class($error), $error->getMessage(), $error->getFile(), $error->getLine())
        : $error;

    $logEntry = sprintf("[%s] [VoltGrid:%s] %s\n", date('Y-m-d H:i:s'), $context, $message);
    $logFile  = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'voltgrid_error.log';

    // Prefer dedicated git-ignored project log; fall back to PHP's system log
    if (@error_log($logEntry, 3, $logFile) === false) {
        error_log($logEntry);
    }
}

/**
 * Sends a strict JSON response with security headers and terminates execution.
 *
 * @param array<string, mixed> $data       Associative payload to encode.
 * @param int                  $statusCode HTTP status code (e.g., 200, 400, 403, 500).
 */
function json_response(array $data, int $statusCode = 200): void
{
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    }

    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        log_internal_error('json_response', 'JSON encoding failed: ' . json_last_error_msg());
        http_response_code(500);
        echo '{"ok":false,"error":"Internal serialization error."}';
        exit;
    }

    echo $json;
    exit;
}

/**
 * Starts a hardened PHP session if one is not already active.
 *
 * Viva Note:
 * - httponly: blocks JavaScript (document.cookie) from stealing session IDs.
 * - samesite=Lax: adds defense-in-depth against cross-site request forgery.
 * - use_strict_mode: rejects uninitialized session IDs supplied by attackers.
 */
function init_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('VOLTGRID_SESSID');
    session_start();
}

/**
 * Generates (if absent) and returns the current session's 256-bit CSRF token.
 */
function get_csrf_token(): string
{
    init_secure_session();

    if (
        empty($_SESSION['csrf_token'])
        || !is_string($_SESSION['csrf_token'])
        || strlen($_SESSION['csrf_token']) !== 64
    ) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Verifies a client-supplied CSRF token against the session token using
 * constant-time comparison (`hash_equals`) to mitigate timing side-channels.
 */
function verify_csrf_token(?string $submittedToken): bool
{
    init_secure_session();

    if (
        empty($_SESSION['csrf_token'])
        || !is_string($_SESSION['csrf_token'])
        || $submittedToken === null
        || $submittedToken === ''
    ) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $submittedToken);
}

/**
 * Extracts a CSRF token from either the `X-CSRF-Token` HTTP header or a parsed
 * request payload, and aborts with HTTP 403 if invalid.
 *
 * @param array<string, mixed> $payload Optional parsed JSON/POST body.
 */
function require_csrf_token(array $payload = []): void
{
    $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    $bodyToken   = isset($payload['csrf_token']) && is_string($payload['csrf_token'])
        ? $payload['csrf_token']
        : (isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : null);

    $token = is_string($headerToken) && $headerToken !== '' ? $headerToken : $bodyToken;

    if (!verify_csrf_token($token)) {
        json_response([
            'ok'    => false,
            'error' => 'Invalid or missing CSRF token. Refresh the page and try again.',
        ], 403);
    }
}

/**
 * Enforces allowed HTTP method(s) for an API endpoint.
 *
 * @param string|array<int, string> $allowedMethods e.g. 'GET' or ['GET', 'POST'].
 */
function require_method(string|array $allowedMethods): void
{
    $allowed = array_map('strtoupper', is_array($allowedMethods) ? $allowedMethods : [$allowedMethods]);
    $current = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

    if (!in_array($current, $allowed, true)) {
        if (!headers_sent()) {
            header('Allow: ' . implode(', ', $allowed));
        }
        json_response([
            'ok'    => false,
            'error' => sprintf('Method %s not allowed.', $current),
        ], 405);
    }
}

/**
 * Safely reads and decodes a JSON request body with a hard payload size cap.
 * Never throws uncaught exceptions on malformed client input.
 *
 * @return array<string, mixed>
 */
function read_json_body(int $maxBytes = 65536): array
{
    $raw = file_get_contents('php://input', false, null, 0, $maxBytes + 1);
    if ($raw === false || trim($raw) === '') {
        return [];
    }

    if (strlen($raw) > $maxBytes) {
        json_response([
            'ok'    => false,
            'error' => 'Request payload exceeds maximum allowed size.',
        ], 413);
    }

    try {
        $decoded = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        json_response([
            'ok'    => false,
            'error' => 'Malformed JSON payload.',
        ], 400);
    }

    if (!is_array($decoded)) {
        json_response([
            'ok'    => false,
            'error' => 'JSON payload must be an object.',
        ], 400);
    }

    return $decoded;
}

// =============================================================================
// Input Validation & Clamping Helpers
// =============================================================================

/**
 * Validates and clamps an integer to [$min, $max], returning $default if invalid.
 */
function clamp_int(mixed $value, int $min, int $max, int $default): int
{
    if (is_bool($value) || (!is_int($value) && !is_numeric($value))) {
        return $default;
    }

    $intVal = (int) round((float) $value);
    if ($intVal < $min) {
        return $min;
    }
    if ($intVal > $max) {
        return $max;
    }
    return $intVal;
}

/**
 * Validates and clamps a finite float to [$min, $max], returning $default if invalid.
 */
function clamp_float(mixed $value, float $min, float $max, float $default): float
{
    if (is_bool($value) || (!is_float($value) && !is_int($value) && !is_numeric($value))) {
        return $default;
    }

    $floatVal = (float) $value;
    if (!is_finite($floatVal)) {
        return $default;
    }

    if ($floatVal < $min) {
        return $min;
    }
    if ($floatVal > $max) {
        return $max;
    }
    return $floatVal;
}

/**
 * Normalizes flexible boolean values (true/false, 1/0, "true"/"false").
 */
function validate_bool(mixed $value, bool $default = false): bool
{
    if (is_bool($value)) {
        return $value;
    }
    if (is_int($value) || is_float($value)) {
        return ((int) $value) !== 0;
    }
    if (is_string($value)) {
        $filtered = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        return $filtered ?? $default;
    }
    return $default;
}

/**
 * Trims, strips control characters, and truncates a string safely for storage/display.
 */
function sanitize_string(mixed $value, int $maxLength = 120, string $default = ''): string
{
    if (!is_scalar($value)) {
        return $default;
    }

    $str = trim((string) $value);
    // Remove ASCII control chars except normal space
    $str = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $str) ?? '';
    $str = trim($str);

    if ($str === '') {
        return $default;
    }

    return function_exists('mb_substr')
        ? mb_substr($str, 0, $maxLength, 'UTF-8')
        : substr($str, 0, $maxLength);
}

/**
 * Validates a value against a strict allowlist of strings.
 *
 * @param array<int, string> $allowed
 */
function validate_enum(mixed $value, array $allowed, string $default): string
{
    if (!is_string($value)) {
        return $default;
    }

    return in_array($value, $allowed, true) ? $value : $default;
}

// Enable safe API error behavior immediately whenever security.php is loaded
configure_api_error_handling();
