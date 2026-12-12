<?php
header('Content-Type: application/json; charset=utf-8');

$keyFile = dirname(__DIR__, 3)
    . DIRECTORY_SEPARATOR . 'private'
    . DIRECTORY_SEPARATOR . 'gemini-key.php';

$isReadable = is_file($keyFile) && (is_readable($keyFile) || @file_get_contents($keyFile, false, null, 0, 1) !== false);

$result = [
    'php_version' => PHP_VERSION,
    'endpoint_directory' => __DIR__,
    'resolved_key_file' => $keyFile,
    'file_exists' => is_file($keyFile),
    'file_readable' => $isReadable,
    'curl_enabled' => function_exists('curl_init')
];

if ($isReadable) {
    try {
        $loaded = require $keyFile;

        if (is_string($loaded)) {
            $key = trim($loaded);
        } elseif (is_array($loaded)) {
            $key = trim((string)($loaded['api_key'] ?? ''));
        } else {
            $key = '';
        }

        $result['return_type'] = gettype($loaded);
        $result['key_nonempty'] = ($key !== '');

    } catch (Throwable $e) {
        $result['load_error'] = $e->getMessage();
    }
}

echo json_encode($result, JSON_PRETTY_PRINT);