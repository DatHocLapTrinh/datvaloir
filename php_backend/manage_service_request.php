<?php
require_once 'bootstrap.php';

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

try {
    $db = Database::getInstance()->getConnection();

    switch ($action) {
        case 'create':
            $roomNumber = $input['roomNumber'] ?? '';
            $serviceType = $input['serviceType'] ?? '';
            $details = $input['details'] ?? '';
            $bookingId = $input['bookingId'] ?? null;
            
            // Strip prefix if present
            if ($bookingId) $bookingId = intval(str_replace('DB-', '', $bookingId));
            
            $stmt = $db->prepare("INSERT INTO service_requests (booking_id, room_number, service_type, details) VALUES (?, ?, ?, ?)");
            $stmt->execute([$bookingId ?: null, $roomNumber, $serviceType, $details]);
            
            $newId = $db->lastInsertId();
            echo json_encode([
                "success" => true,
                "request" => [
                    "id" => "SR-" . $newId,
                    "db_id" => $newId,
                    "roomNumber" => $roomNumber,
                    "serviceType" => $serviceType,
                    "details" => $details,
                    "status" => "PENDING",
                    "requestedAt" => date('Y-m-d H:i:s')
                ]
            ]);
            break;

        case 'update_status':
            $id = intval(str_replace('SR-', '', $input['id'] ?? '0'));
            $status = $input['status'] ?? 'PENDING';
            
            $stmt = $db->prepare("UPDATE service_requests SET status = ? WHERE id = ?");
            $stmt->execute([$status, $id]);
            
            echo json_encode(["success" => true]);
            break;

        default:
            echo json_encode(["error" => "Invalid action. Use: create, update_status"]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
?>
