<?php
// Load .env file
function load_env() {
    $env_file = dirname(__DIR__) . '/.env';
    if (!file_exists($env_file)) {
        error_log('[ENV] .env file NOT found at: ' . $env_file);
        return false;
    }
    $lines = file($env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') continue;
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            // Remove surrounding quotes if present
            if (strlen($value) >= 2 && (($value[0] === '"' && $value[-1] === '"') || ($value[0] === "'" && $value[-1] === "'"))) {
                $value = substr($value, 1, -1);
            }
            putenv("$key=$value");
            $_ENV[$key] = $value;
        }
    }
    error_log('[ENV] Loaded .env file. Key present: ' . (getenv('OPENROUTER_API_KEY') ? 'YES' : 'NO'));
    return true;
}
