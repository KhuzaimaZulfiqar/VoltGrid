<?php
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$root = dirname(__DIR__);

if ($uri === '/' || $uri === '') {
    $target = $root . '/index.php';
} else {
    $candidate = realpath($root . $uri);
    if ($candidate !== false && strpos($candidate, $root) === 0 && is_file($candidate) && pathinfo($candidate, PATHINFO_EXTENSION) === 'php') {
        $target = $candidate;
    } else {
        http_response_code(404);
        echo '404 Not Found';
        exit;
    }
}

chdir(dirname($target));
require $target;