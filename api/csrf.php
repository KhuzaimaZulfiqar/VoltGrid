<?php
/**
 * =============================================================================
 * VoltGrid — CSRF Token Endpoint
 * =============================================================================
 * GET /api/csrf.php
 *
 * Issues a session-bound CSRF token so jQuery AJAX POST requests (balance,
 * assistant, etc.) can attach it in the `X-CSRF-Token` request header.
 * =============================================================================
 */

declare(strict_types=1);

require_once __DIR__ . '/security.php';

require_method('GET');

json_response([
    'ok'         => true,
    'csrf_token' => get_csrf_token(),
], 200);

