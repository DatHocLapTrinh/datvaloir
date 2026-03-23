<?php
// bootstrap.php - Simplified & Robust
ob_start();
header('Content-Type: application/json; charset=utf-8');

// Suppress all HTML errors
error_reporting(E_ALL);
ini_set('display_errors', '0');

// Global Exception Handler
set_exception_handler(function ($e) {
    if (ob_get_level() > 0) ob_end_clean();
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Server Error: " . $e->getMessage()
    ]);
    exit;
});

// Load .env
function loadEnv($path) {
    if (file_exists($path)) {
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos(trim($line), '#') === 0) continue;
            $parts = explode('=', $line, 2);
            if (count($parts) === 2) {
                putenv(trim($parts[0]) . '=' . trim($parts[1]));
            }
        }
    }
}

loadEnv(__DIR__ . '/.env');
loadEnv(__DIR__ . '/../.env');

require_once __DIR__ . '/Database.php';
?>
