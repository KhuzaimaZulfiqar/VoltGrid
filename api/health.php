<?php
/**
 * =============================================================================
 * VoltGrid — Lightweight Health Check Endpoint (Render / Docker)
 * =============================================================================
 * GET /api/health.php
 *
 * Returns HTTP 200 OK with non-sensitive runtime status:
 *   {
 *     "status": "ok",
 *     "engine": "cpp_native" | "php_fallback",
 *     "db": "connected" | "offline"
 *   }
 *
 * Never exposes credentials, hostnames, stack traces, or raw SQL errors.
 * =============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/security.php';
require_once __DIR__ . '/db.php';

require_method(['GET', 'HEAD']);

/**
 * Checks whether the native C++17 optimizer binary is present and runnable.
 */
function voltgrid_detect_engine(): string
{
    $engineDir  = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'engine';
    $realEngine = realpath($engineDir);
    if ($realEngine === false) {
        return 'php_fallback';
    }

    $configured = trim((string) (env('OPTIMIZER_BIN', '') ?? ''));
    if ($configured !== '') {
        $realConfigured = realpath($configured);
        if (
            $realConfigured !== false
            && str_starts_with($realConfigured, $realEngine . DIRECTORY_SEPARATOR)
            && is_file($realConfigured)
            && (PHP_OS_FAMILY === 'Windows' || is_executable($realConfigured))
        ) {
            return 'cpp_native';
        }
    }

    $binaryName = PHP_OS_FAMILY === 'Windows' ? 'optimizer.exe' : 'optimizer';
    $candidate  = $realEngine . DIRECTORY_SEPARATOR . $binaryName;

    if (is_file($candidate) && (PHP_OS_FAMILY === 'Windows' || is_executable($candidate))) {
        return 'cpp_native';
    }

    return 'php_fallback';
}

/**
 * Performs a lightweight, non-fatal database connectivity check.
 */
function voltgrid_detect_db(): string
{
    $dbErr = null;
    $pdo   = try_get_db_connection($dbErr);
    if (!$pdo instanceof PDO) {
        return 'offline';
    }

    try {
        $pdo->query('SELECT 1');
        return 'connected';
    } catch (Throwable $e) {
        log_internal_error('health_db_ping', $e);
        return 'offline';
    }
}

json_response([
    'status' => 'ok',
    'engine' => voltgrid_detect_engine(),
    'db'     => voltgrid_detect_db(),
], 200);

