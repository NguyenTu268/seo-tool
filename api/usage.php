<?php
header('Content-Type: application/json');

require_once __DIR__ . '/../includes/env.php';
require_once __DIR__ . '/../includes/api_client.php';

load_env();

$result = get_openrouter_usage();
echo json_encode($result);
