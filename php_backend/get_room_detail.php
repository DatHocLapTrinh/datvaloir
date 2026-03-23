<?php
require_once 'bootstrap.php';

$roomId = $_GET['id'] ?? null;

if (!$roomId) {
    http_response_code(400);
    echo json_encode(["error" => "Room ID is required"]);
    exit;
}

// Location key mapping
$locMap = ['Hanoi' => 'hanoi', 'Da Nang' => 'danang', 'Ho Chi Minh City' => 'hcmc'];

try {
    $db = Database::getInstance()->getConnection();
    
    // Fetch Room Type with Location Info
    $query = "SELECT rt.*, l.name as location_name 
              FROM room_types rt
              JOIN locations l ON rt.location_id = l.id
              WHERE rt.id = ?";
    $stmt = $db->prepare($query);
    $stmt->execute([$roomId]);
    $rt = $stmt->fetch();
    
    if (!$rt) {
        http_response_code(404);
        echo json_encode(["error" => "Room not found"]);
        exit;
    }

    $locKey = $locMap[$rt['location_name']] ?? strtolower(str_replace(' ', '', $rt['location_name']));

    $result = [
        "id" => (string)$rt['id'],
        "db_id" => $rt['id'],
        "name" => $rt['name'],
        "location" => $rt['location_name'],
        "image" => getRoomImage($rt['name'], $rt['location_name']),
        "gallery" => getRoomGallery($rt['name'], $rt['location_name']),
        "price" => "$" . number_format($rt['base_price'], 0),
        "size" => $rt['size_sqm'] . "m²",
        "view" => getRoomView($rt['name'], $rt['location_name']),
        "desc" => $rt['description'],
        "longDescription" => $rt['description'] . " This exquisite space has been meticulously designed to offer the ultimate in luxury and comfort, featuring hand-selected furnishings and state-of-the-art technology.",
        "amenities" => json_decode($rt['amenities'] ?? '[]'),
        "features" => json_decode($rt['amenities'] ?? '[]'),
        "max_adults" => $rt['max_adults']
    ];

    echo json_encode($result);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}

// Helpers
function getRoomImage($name, $location) {
    $locPrefix = 'hn';
    if ($location === 'Da Nang') $locPrefix = 'dn';
    if ($location === 'Ho Chi Minh City') $locPrefix = 'sg';
    
    $typeSuffix = 'ste';
    if (strpos($name, 'Standard') !== false) $typeSuffix = 'std';
    elseif (strpos($name, 'Deluxe') !== false) $typeSuffix = 'dlx';
    elseif (strpos($name, 'Penthouse') !== false) $typeSuffix = 'pen';
    elseif (strpos($name, 'Oceanfront') !== false) $typeSuffix = 'ocn';
    elseif (strpos($name, 'Villa') !== false) $typeSuffix = 'vil';
    
    if ($locPrefix === 'hn' && $typeSuffix === 'pen') $typeSuffix = 'ste';

    return "/images/room_{$locPrefix}_{$typeSuffix}.jpg";
}

function getRoomGallery($name, $location) {
    $main = getRoomImage($name, $location);
    return [$main, str_replace('.jpg', '_g1.jpg', $main), str_replace('.jpg', '_g2.jpg', $main)];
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
    if (strpos($name, 'Standard') !== false) return "City Cathedral";
    if (strpos($name, 'Deluxe') !== false) return "Saigon River";
    return "360° Skyline & River";
}
?>
