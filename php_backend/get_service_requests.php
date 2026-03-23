<?php
require_once 'bootstrap.php';

try {
    $db = Database::getInstance()->getConnection();
    
    $query = "SELECT * FROM service_requests ORDER BY requested_at DESC";
    $stmt = $db->query($query);
    $requests = $stmt->fetchAll();
    
    $result = array_map(function($r) {
        return [
            "id" => "SR-" . $r['id'],
            "db_id" => $r['id'],
            "bookingId" => $r['booking_id'] ? "DB-" . $r['booking_id'] : null,
            "roomNumber" => $r['room_number'],
            "serviceType" => $r['service_type'],
            "details" => $r['details'] ?? '',
            "status" => $r['status'],
            "requestedAt" => $r['requested_at']
        ];
    }, $requests);

    echo json_encode($result);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
?>
