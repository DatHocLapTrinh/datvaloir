<?php
require_once 'bootstrap.php';

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !is_array($input)) {
    http_response_code(400);
    echo json_encode(["error" => "No config data provided"]);
    exit;
}

try {
    $db = Database::getInstance()->getConnection();
    
    $stmt = $db->prepare("INSERT INTO system_config (config_key, config_value) VALUES (?, ?) 
                          ON DUPLICATE KEY UPDATE config_value = VALUES(config_value)");
    
    foreach ($input as $key => $value) {
        // Convert booleans to string
        if (is_bool($value)) $value = $value ? 'true' : 'false';
        $stmt->execute([$key, (string)$value]);
    }
    
    echo json_encode(["success" => true, "message" => "Config updated"]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
?>
