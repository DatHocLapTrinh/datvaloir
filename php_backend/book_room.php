<?php
require_once 'bootstrap.php';

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->item_id) && !empty($data->check_in)) {
    $db = Database::getInstance()->getConnection();
    
    try {
        $db->beginTransaction();

        // 0. Find or Create guest_profile
        $guest_id = null;
        $guest_name = $data->guest_name ?? 'Guest User';
        $guest_phone = $data->guest_phone ?? null;
        $guest_email = $data->guest_email ?? 'guest@example.com';

        if (!empty($data->user_id) && is_numeric($data->user_id)) {
            $stmt = $db->prepare("SELECT id FROM guest_profiles WHERE user_id = ?");
            $stmt->execute([$data->user_id]);
            $guest_id = $stmt->fetchColumn();
            
            if ($guest_id) {
                // Expert Touch: Update existing profile if fields are empty
                $updateStmt = $db->prepare("UPDATE guest_profiles SET full_name = COALESCE(full_name, ?), phone = COALESCE(phone, ?) WHERE id = ?");
                $updateStmt->execute([$guest_name, $guest_phone, $guest_id]);
            }
        } elseif (!empty($guest_email)) {
             $stmt = $db->prepare("SELECT id FROM guest_profiles WHERE email = ?");
             $stmt->execute([$guest_email]);
             $guest_id = $stmt->fetchColumn();
        }

        if (!$guest_id) {
            // If not found, create a temporary guest profile
            $stmt = $db->prepare("INSERT INTO guest_profiles (full_name, email, phone) VALUES (?, ?, ?)");
            $stmt->execute([$guest_name, $guest_email, $guest_phone]);
            $guest_id = $db->lastInsertId();
        }

        // 1. Create master booking
        $bookingSource = $data->booking_source ?? 'Web';
        $paymentMethod = $data->payment_method ?? 'credit_card';
        
        $query1 = "INSERT INTO bookings (guest_profile_id, total_amount, payment_method, booking_source, status) 
                   VALUES (:guest_id, :amount, :payment, :source, 'Confirmed')";
        $stmt1 = $db->prepare($query1);
        $stmt1->execute([
            ':guest_id' => $guest_id,
            ':amount'   => $data->total_amount ?? 0,
            ':payment'  => $paymentMethod,
            ':source'   => $bookingSource
        ]);
        
        $booking_id = $db->lastInsertId();

        // 2. Create booking item detail (supports ROOM or EXPERIENCE)
        $item_type = $data->item_type ?? 'ROOM';
        $rt_id = null;
        $exp_id = null;

        if ($item_type === 'ROOM') {
            // Map Frontend IDs (e.g. 'sg-3') to DB numeric IDs
            // Note: In a production app, this should be a DB lookup, but here we align with seed_catalog.php
            $feIdToDbId = [
                'hn-1' => 1, 'hn-2' => 2, 'hn-3' => 3,
                'dn-1' => 4, 'dn-2' => 5, 'dn-3' => 6,
                'sg-1' => 7, 'sg-2' => 8, 'sg-3' => 9
            ];
            
            $rt_id = $data->item_id;
            if (isset($feIdToDbId[$rt_id])) {
                $rt_id = $feIdToDbId[$rt_id];
            } elseif (!is_numeric($rt_id)) {
                // Fallback: If not found and not numeric, search by name or set to null
                $rt_id = null; 
            }
        } else {
            // Map Frontend IDs (e.g. 'danang') to DB numeric IDs
            $expFeIdToDbId = [
                'hanoi' => 1, 'danang' => 2, 'hcmc' => 3
            ];
            
            $exp_id = $data->item_id;
            if (isset($expFeIdToDbId[$exp_id])) {
                $exp_id = $expFeIdToDbId[$exp_id];
            } elseif (!is_numeric($exp_id)) {
                $exp_id = null;
            }
        }

        $query2 = "INSERT INTO booking_items (booking_id, item_type, room_type_id, experience_id, check_in_date, check_out_date, price_at_booking) 
                   VALUES (:b_id, :type, :rt_id, :exp_id, :check_in, :check_out, :price)";
        $stmt2 = $db->prepare($query2);
        $stmt2->execute([
            ':b_id'     => $booking_id,
            ':type'     => $item_type,
            ':rt_id'    => $rt_id,
            ':exp_id'   => $exp_id,
            ':check_in' => $data->check_in,
            ':check_out'=> $data->check_out ?? null,
            ':price'    => $data->price_at_booking ?? 0
        ]);

        $db->commit();

        echo json_encode([
            "status" => "success", 
            "message" => "Booking synced successfully!", 
            "booking_id" => "DB-" . $booking_id
        ]);

    } catch (Exception $e) {
        $db->rollBack();
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "System error: " . $e->getMessage()]);
    }
} else {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Missing input data"]);
}
?>
