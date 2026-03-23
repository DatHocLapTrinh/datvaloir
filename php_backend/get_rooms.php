<?php
require_once 'bootstrap.php';

$userId = $_GET['user_id'] ?? 'guest';

try {
    $db = Database::getInstance()->getConnection();
    
    // Location key mapping
    $locMap = ['Hanoi' => 'hanoi', 'Da Nang' => 'danang', 'Ho Chi Minh City' => 'hcmc'];

    // Fetch Locations
    $locStmt = $db->query("SELECT * FROM locations");
    $locations = $locStmt->fetchAll();
    
    // Fetch Room Types with Location Info
    $query = "SELECT rt.*, l.name as location_name 
              FROM room_types rt
              JOIN locations l ON rt.location_id = l.id";
    $stmt = $db->query($query);
    $roomTypes = $stmt->fetchAll();
    
    $result = [];
    
    foreach ($locations as $loc) {
        $locId = $locMap[$loc['name']] ?? strtolower(str_replace(' ', '', $loc['name']));
        $result[$locId] = [];
        
        foreach ($roomTypes as $rt) {
            if ($rt['location_id'] == $loc['id']) {
                $result[$locId][] = [
                    "id" => (string)$rt['id'],
                    "db_id" => $rt['id'],
                    "name" => $rt['name'],
                    "location" => $rt['location_name'],
                    "image" => getRoomImage($rt['name'], $loc['name']),
                    "price" => "$" . number_format($rt['base_price'], 0),
                    "size" => $rt['size_sqm'] . "m²",
                    "view" => getRoomView($rt['name'], $loc['name']),
                    "desc" => $rt['description'],
                    "features" => json_decode($rt['amenities'] ?? '[]'),
                    "max_adults" => $rt['max_adults']
                ];
            }
        }
    }

    echo json_encode($result);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}

// Helpers to match the high-fidelity UI content per location
function getRoomImage($name, $location) {
    // Generate location prefix
    $locPrefix = 'hn';
    if ($location === 'Da Nang') $locPrefix = 'dn';
    if ($location === 'Ho Chi Minh City') $locPrefix = 'sg';
    
    // Generate room type suffix
    $typeSuffix = 'ste'; // Default fallback
    if (strpos($name, 'Standard') !== false) $typeSuffix = 'std';
    elseif (strpos($name, 'Deluxe') !== false) $typeSuffix = 'dlx';
    elseif (strpos($name, 'Penthouse') !== false) $typeSuffix = 'pen';
    elseif (strpos($name, 'Oceanfront') !== false) $typeSuffix = 'ocn';
    elseif (strpos($name, 'Villa') !== false) $typeSuffix = 'vil';
    
    // Hanoi has suites instead of penthouses mostly, but we can map ste/pen interchangeably if needed
    if ($locPrefix === 'hn' && $typeSuffix === 'pen') $typeSuffix = 'ste';

    return "/images/room_{$locPrefix}_{$typeSuffix}.jpg";
}

function getRoomView($name, $location) {
    if ($location === 'Hanoi') {
        if (strpos($name, 'Standard') !== false) return "City View";
        if (strpos($name, 'Deluxe') !== false) return "Old Quarter Courtyard";
        return "Opera House View";
    }
    if ($location === 'Da Nang') {
        if (strpos($name, 'Standard') !== false) return "Ocean View";
        if (strpos($name, 'Deluxe') !== false) return "Peninsula View";
        return "Direct Ocean Access";
    }
    // HCMC
    if (strpos($name, 'Standard') !== false) return "City Cathedral";
    if (strpos($name, 'Deluxe') !== false) return "Saigon River";
    return "360° Skyline & River";
}
?>
