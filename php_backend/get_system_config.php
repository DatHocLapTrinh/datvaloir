<?php
require_once 'bootstrap.php';

try {
    $db = Database::getInstance()->getConnection();
    
    $query = "SELECT config_key, config_value FROM system_config";
    $stmt = $db->query($query);
    $rows = $stmt->fetchAll();
    
    $config = [];
    foreach ($rows as $row) {
        $key = $row['config_key'];
        $val = $row['config_value'];
        
        // Parse booleans and numbers
        if ($val === 'true') $val = true;
        elseif ($val === 'false') $val = false;
        elseif (is_numeric($val)) $val = $val + 0; // Auto int/float
        
        $config[$key] = $val;
    }
    
    echo json_encode($config);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
?>
