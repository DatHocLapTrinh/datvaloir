<?php
require_once 'bootstrap.php';

$userId = $_GET['user_id'] ?? 'guest';
$role = $_GET['role'] ?? 'CUSTOMER'; // Frontend passes role for admin/staff

// Location key mapping
$locMap = ['Hanoi' => 'hanoi', 'Da Nang' => 'danang', 'Ho Chi Minh City' => 'hcmc'];

try {
    $db = Database::getInstance()->getConnection();
    
    // Build query based on role
    // Admin/Staff: see ALL bookings
    // Customer: see only their own bookings
    if ($role === 'ADMIN' || $role === 'STAFF') {
        $query = "SELECT b.id as booking_id, b.status, b.total_amount, b.payment_method, b.created_at as bookedAt, 
                         b.booking_source,
                         bi.item_type, bi.room_type_id, bi.experience_id,
                         bi.check_in_date as checkIn, bi.check_out_date as checkOut,
                         rt.name as room_name, rt.base_price as room_price,
                         COALESCE(l.name, el.name) as location_name,
                         e.title as exp_title,
                         g.user_id as guest_user_id, g.full_name as guest_name, g.email as guest_email, g.phone as guest_phone,
                         u.email as user_email
                  FROM bookings b
                  JOIN booking_items bi ON b.id = bi.booking_id
                  JOIN guest_profiles g ON b.guest_profile_id = g.id
                  LEFT JOIN users u ON g.user_id = u.id
                  LEFT JOIN room_types rt ON bi.room_type_id = rt.id
                  LEFT JOIN locations l ON rt.location_id = l.id
                  LEFT JOIN experiences e ON bi.experience_id = e.id
                  LEFT JOIN locations el ON e.location_id = el.id
                  ORDER BY b.created_at DESC";
        $stmt = $db->query($query);
    } else {
        $query = "SELECT b.id as booking_id, b.status, b.total_amount, b.payment_method, b.created_at as bookedAt, 
                         b.booking_source,
                         bi.item_type, bi.room_type_id, bi.experience_id,
                         bi.check_in_date as checkIn, bi.check_out_date as checkOut,
                         rt.name as room_name, rt.base_price as room_price,
                         COALESCE(l.name, el.name) as location_name,
                         e.title as exp_title,
                         g.user_id as guest_user_id, g.full_name as guest_name, g.email as guest_email, g.phone as guest_phone,
                         u.email as user_email
                  FROM bookings b
                  JOIN booking_items bi ON b.id = bi.booking_id
                  JOIN guest_profiles g ON b.guest_profile_id = g.id
                  LEFT JOIN users u ON g.user_id = u.id
                  LEFT JOIN room_types rt ON bi.room_type_id = rt.id
                  LEFT JOIN locations l ON rt.location_id = l.id
                  LEFT JOIN experiences e ON bi.experience_id = e.id
                  LEFT JOIN locations el ON e.location_id = el.id
                  WHERE g.user_id = :u_id OR g.email = :g_email
                  ORDER BY b.created_at DESC";
        $stmt = $db->prepare($query);
        $stmt->execute([':u_id' => $userId, ':g_email' => $userId]);
    }
    
    $results = $stmt->fetchAll();
    
    // Format for Frontend Booking interface
    $bookings = array_map(function($row) use ($locMap) {
        $isRoom = $row['item_type'] === 'ROOM';
        $itemName = $isRoom ? ($row['room_name'] ?? 'Room') : ($row['exp_title'] ?? 'Experience');
        $locationName = $row['location_name'] ?? '';
        $locKey = $locMap[$locationName] ?? strtolower(str_replace(' ', '', $locationName));
        
        // Get appropriate image
        $image = '';
        if ($isRoom) {
            $name = $row['room_name'] ?? '';
            
            $locPrefix = 'hn';
            if ($locationName === 'Da Nang') $locPrefix = 'dn';
            if ($locationName === 'Ho Chi Minh City') $locPrefix = 'sg';
            
            $typeSuffix = 'ste';
            if (strpos($name, 'Standard') !== false) $typeSuffix = 'std';
            elseif (strpos($name, 'Deluxe') !== false) $typeSuffix = 'dlx';
            elseif (strpos($name, 'Penthouse') !== false) $typeSuffix = 'pen';
            elseif (strpos($name, 'Oceanfront') !== false) $typeSuffix = 'ocn';
            elseif (strpos($name, 'Villa') !== false) $typeSuffix = 'vil';
            
            if ($locPrefix === 'hn' && $typeSuffix === 'pen') $typeSuffix = 'ste';

            $image = "/images/room_{$locPrefix}_{$typeSuffix}.jpg";

        } else {
            if ($locKey === 'hanoi') $image = "/images/exp_hn.jpg";
            elseif ($locKey === 'danang') $image = "/images/exp_dn.jpg";
            else $image = "/images/exp_sg.jpg";
        }

        // Map DB IDs back to Frontend IDs for UI consistency
        $dbIdToFeId = [
            1 => 'hn-1', 2 => 'hn-2', 3 => 'hn-3',
            4 => 'dn-1', 5 => 'dn-2', 6 => 'dn-3',
            7 => 'sg-1', 8 => 'sg-2', 9 => 'sg-3'
        ];

        $expIdToFeId = [
            1 => 'hanoi', 2 => 'danang', 3 => 'hcmc'
        ];

        $itemId = $isRoom 
            ? ($dbIdToFeId[$row['room_type_id']] ?? (string)$row['room_type_id']) 
            : ($expIdToFeId[$row['experience_id']] ?? (string)$row['experience_id']);

        // Get appropriate user identifier: user email > guest email > 'guest'
        $ownerEmail = $row['user_email'] ?? $row['guest_email'] ?? 'guest';

        // Normalize status: MySQL uses mixed case ENUMs, frontend uses UPPER
        $rawStatus = strtoupper(str_replace('-', '_', $row['status']));
        // Map MySQL-specific statuses to frontend equivalents
        $statusMap = [
            'PENDING' => 'PENDING',
            'CONFIRMED' => 'CONFIRMED',
            'CHECKED_IN' => 'CONFIRMED',
            'CHECKED_OUT' => 'COMPLETED',
            'CANCELLED' => 'CANCELLED'
        ];
        $finalStatus = $statusMap[$rawStatus] ?? 'CONFIRMED';

        return [
            "id" => "DB-" . $row['booking_id'],
            "userId" => $ownerEmail,
            "type" => $row['item_type'],
            "itemDetails" => [
                "id" => $itemId,
                "name" => $itemName,
                "image" => $image,
                "location" => $locationName
            ],
            "dates" => [
                "checkIn" => substr($row['checkIn'], 0, 10),
                "checkOut" => $row['checkOut'] ? substr($row['checkOut'], 0, 10) : null
            ],
            "guests" => [
                "adults" => 2,
                "children" => 0,
                "name" => $row['guest_name'],
                "phone" => $row['guest_phone']
            ],
            "totalPrice" => "$" . number_format((float)$row['total_amount'], 0),
            "paymentMethod" => $row['payment_method'] ?? 'credit_card',
            "source" => $row['booking_source'] ?? 'Web',
            "status" => $finalStatus,
            "bookedAt" => $row['bookedAt']
        ];
    }, $results);

    echo json_encode($bookings);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
?>
