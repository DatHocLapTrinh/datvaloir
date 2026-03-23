<?php
require_once 'bootstrap.php';
$apiKey = getenv('GEMINI_API_KEY');
echo "Key Prefix: " . substr($apiKey, 0, 4) . "...\n";
$url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash?key=" . $apiKey;
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
curl_close($ch);
echo $response;
?>
