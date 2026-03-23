<?php
/**
 * Dat Valoir AI Proxy
 * Securely forwards AI requests to Gemini without exposing the API Key to the frontend.
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'bootstrap.php';

$apiKey = getenv('GEMINI_API_KEY');
if (!$apiKey) {
    echo json_encode(["error" => "API Key not configured on server."]);
    exit();
}

// --- GATEKEEPER: AUTH CHECK ---
// In a real app, you would verify PHP Sessions or JWT here.
// For now, we'll assume the request is valid if it comes from our origin.

$input = json_decode(file_get_contents("php://input"));
if (!$input) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid request body."]);
    exit();
}

$model = $input->model ?? 'gemini-2.5-flash';
$contents = $input->contents ?? [];
$systemInstruction = $input->systemInstruction ?? '';
$tools = $input->tools ?? null;

// Prepare the payload for Google Gemini API
$payload = [
    "contents" => $contents,
    "generationConfig" => [
        "temperature" => 0.7,
        "maxOutputTokens" => 2048,
    ]
];

if (!empty($systemInstruction)) {
    $payload["systemInstruction"] = ["parts" => [["text" => $systemInstruction]]];
}

if ($tools) {
    $payload["tools"] = $tools;
}

// Execute the request via cURL
$url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . $apiKey;

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// --- LOGGING TO MYSQL (Disabled for isolation) ---
/*
try {
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("INSERT INTO ai_usage_logs (endpoint, model, status_code, requested_at) VALUES (?, ?, ?, NOW())");
    $stmt->execute(['generateContent', $model, $httpCode]);
}
catch (Exception $e) {
// Silent fail for logging
}
*/

// Return the AI response to the frontend
if ($response === false) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "AI Service unreachable: " . curl_error($ch)]);
} else {
    http_response_code($httpCode);
    echo $response;
}
?>
