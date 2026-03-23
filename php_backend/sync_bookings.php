<?php
require_once 'bootstrap.php';

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method not allowed"]);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

$userId = $input['user_id'] ?? '';
$bookings = $input['bookings'] ?? [];

if (empty($userId) || !is_array($bookings)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Invalid data"]);
    exit();
}

$db = Database::getInstance()->getConnection();

try {
    // 1. Get Guest Profile ID for this User
    $stmtProfile = $db->prepare("SELECT id FROM guest_profiles WHERE user_id = ? LIMIT 1");
    $stmtProfile->execute([$userId]);
    $profile = $stmtProfile->fetch();
    
    if (!$profile) {
        http_response_code(404);
        echo json_encode(["status" => "error", "message" => "Guest profile not found"]);
        exit();
    }
    
    $profileId = $profile['id'];

    // 2. Start Transaction for batch insert
    $db->beginTransaction();

    $stmtInsertBooking = $db->prepare("
        INSERT INTO bookings (guest_profile_id, status, total_amount, booking_source, created_at)
        VALUES (?, ?, ?, 'Web', ?)
    ");

    $stmtInsertItem = $db->prepare("
        INSERT INTO booking_items (booking_id, item_type, room_type_id, check_in_date, check_out_date, price_at_booking)
        VALUES (?, 'ROOM', ?, ?, ?, ?)
    ");

    $syncedCount = 0;
    foreach ($bookings as $b) {
        $checkIn = $b['dates']['checkIn'] ?? null;
        $checkOut = $b['dates']['checkOut'] ?? null;
        $amount = floatval(preg_replace('/[^0-9.]/', '', $b['totalPrice'] ?? '0'));
        $status = ucfirst(strtolower($b['status'] ?? 'Pending')); // Match ENUM case 'Pending', 'Confirmed'
        $item_id = intval($b['itemDetails']['id'] ?? 1);
        $bookedAt = $b['bookedAt'] ?? date('Y-m-d H:i:s');

        if (!$checkIn) continue;

        // 1. Insert Master Booking
        $stmtInsertBooking->execute([
            $profileId,
            $status,
            $amount,
            $bookedAt
        ]);
        $bookingId = $db->lastInsertId();

        // 2. Insert Booking Item (Room)
        $stmtInsertItem->execute([
            $bookingId,
            $item_id,
            $checkIn,
            $checkOut,
            $amount
        ]);

        $syncedCount++;
    }

    $db->commit();

    echo json_encode([
        "status" => "success",
        "message" => "Successfully synced $syncedCount bookings to MySQL.",
        "synced_count" => $syncedCount
    ]);

} catch (PDOException $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Sync error: " . $e->getMessage()]);
}
?>
