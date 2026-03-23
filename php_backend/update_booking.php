<?php
require_once 'bootstrap.php';

$input = json_decode(file_get_contents('php://input'), true);
$bookingId = $input['booking_id'] ?? '';
$action = $input['action'] ?? 'update_status';

try {
    $db = Database::getInstance()->getConnection();
    
    // Strip "DB-" prefix if present
    $dbId = intval(str_replace('DB-', '', $bookingId));
    
    if ($action === 'update_status') {
        $newStatus = $input['status'] ?? 'Confirmed';
        // Map frontend status to DB ENUM
        $statusMap = [
            'CONFIRMED' => 'Confirmed',
            'CANCELLED' => 'Cancelled',
            'COMPLETED' => 'Checked-out',
            'CHECKED_IN' => 'Checked-in',
            'PENDING' => 'Pending'
        ];
        $dbStatus = $statusMap[$newStatus] ?? $newStatus;
        
        $stmt = $db->prepare("UPDATE bookings SET status = ? WHERE id = ?");
        $stmt->execute([$dbStatus, $dbId]);
        
        echo json_encode(["success" => true, "message" => "Booking status updated to $dbStatus"]);
        
    } elseif ($action === 'modify_dates') {
        $checkIn = $input['check_in'] ?? null;
        $checkOut = $input['check_out'] ?? null;
        
        if ($checkIn) {
            $stmt = $db->prepare("UPDATE booking_items SET check_in_date = ? WHERE booking_id = ?");
            $stmt->execute([$checkIn, $dbId]);
        }
        if ($checkOut) {
            $stmt = $db->prepare("UPDATE booking_items SET check_out_date = ? WHERE booking_id = ?");
            $stmt->execute([$checkOut, $dbId]);
        }
        
        echo json_encode(["success" => true, "message" => "Booking dates updated"]);
        
    } else {
        echo json_encode(["error" => "Invalid action"]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
?>
