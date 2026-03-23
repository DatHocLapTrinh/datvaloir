<?php
/**
 * Dat Valoir - Cancel Booking API
 */

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    exit();
}

require_once 'bootstrap.php';
require_once 'Database.php';

$data = json_decode(file_get_contents("php://input"));
$bookingId = $data->booking_id ?? null;

// Remove 'DB-' prefix if exists
$numericId = str_replace('DB-', '', $bookingId);

if (!$numericId) {
    http_response_code(400);
    echo json_encode(["error" => "Missing booking ID."]);
    exit();
}

try {
    $db = Database::getInstance()->getConnection();
    
    $query = "UPDATE bookings SET status = 'Cancelled' WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->execute([':id' => $numericId]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(["status" => "success", "message" => "Booking cancelled successfully."]);
    } else {
        echo json_encode(["status" => "error", "message" => "Booking not found or no changes made."]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
?>
