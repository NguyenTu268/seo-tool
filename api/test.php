<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/env.php';
load_env();

$api_key = getenv('OPENROUTER_API_KEY') ?: ($_ENV['OPENROUTER_API_KEY'] ?? '');
$curl_ok = function_exists('curl_init');

$result = [
    'env_file_exists' => file_exists(dirname(__DIR__) . '/.env'),
    'api_key_set' => !empty($api_key),
    'api_key_preview' => $api_key ? substr($api_key, 0, 15) . '...' : 'NOT SET',
    'curl_available' => $curl_ok,
];

// Test API connection
if ($api_key && $curl_ok) {
    $ch = curl_init('https://openrouter.ai/api/v1/auth/key');
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $api_key],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => false,
    ]);
    $response = curl_exec($ch);
    $error = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $result['api_test_status'] = $code;
    $result['api_test_error'] = $error ?: 'none';
    $result['api_test_response'] = substr($response, 0, 200);
}

echo json_encode($result, JSON_PRETTY_PRINT);
