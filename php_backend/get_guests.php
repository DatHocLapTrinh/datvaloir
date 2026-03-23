<?php
require_once 'bootstrap.php';

try {
    $db = Database::getInstance()->getConnection();
    
    // Get all guest profiles with aggregated booking data
    $query = "SELECT g.*, 
                     COUNT(b.id) as bookings_count,
                     COALESCE(SUM(CASE WHEN b.status != 'Cancelled' THEN b.total_amount ELSE 0 END), 0) as total_spent,
                     MAX(b.created_at) as last_visit
              FROM guest_profiles g
              LEFT JOIN bookings b ON g.id = b.guest_profile_id
              GROUP BY g.id
              ORDER BY total_spent DESC";
    $stmt = $db->query($query);
    $guests = $stmt->fetchAll();
    
    $result = array_map(function($g) {
        $spent = floatval($g['total_spent']);
        $tier = $spent > 5000 ? 'Platinum' : ($spent > 2000 ? 'Gold' : ($spent > 500 ? 'Silver' : 'Member'));
        
        return [
            "id" => $g['id'],
            "name" => $g['full_name'],
            "email" => $g['email'] ?? '',
            "phone" => $g['phone'] ?? '',
            "bookingsCount" => intval($g['bookings_count']),
            "totalSpent" => $spent,
            "lastVisit" => $g['last_visit'] ?? $g['created_at'],
            "status" => $tier,
            "loyaltyTier" => $g['loyalty_tier'] ?? 'Member'
        ];
    }, $guests);

    echo json_encode($result);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
?>
