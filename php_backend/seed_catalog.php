<?php
require_once 'bootstrap.php';

$db = Database::getInstance()->getConnection();

try {
    $db->beginTransaction();

    // 1. CLEAR EXISTING DATA (Critical for clean seeding)
    $db->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $db->exec("TRUNCATE TABLE booking_items;");
    $db->exec("TRUNCATE TABLE bookings;");
    $db->exec("TRUNCATE TABLE rooms;");
    $db->exec("TRUNCATE TABLE room_types;");
    $db->exec("TRUNCATE TABLE experiences;");
    $db->exec("TRUNCATE TABLE locations;");
    $db->exec("SET FOREIGN_KEY_CHECKS = 1;");

    echo "<h3>Starting Catalog Seeding...</h3>";

    // 2. SEED LOCATIONS
    $locations = [
        ['id' => 1, 'name' => 'Hanoi', 'address' => '123 Hoan Kiem, Hanoi', 'hotline' => '1900 1234'],
        ['id' => 2, 'name' => 'Da Nang', 'address' => '456 My Khe Beach, Da Nang', 'hotline' => '1900 5678'],
        ['id' => 3, 'name' => 'Ho Chi Minh City', 'address' => '789 District 1, HCMC', 'hotline' => '1900 9999']
    ];

    $stmtLoc = $db->prepare("INSERT IGNORE INTO locations (id, name, address, hotline) VALUES (?, ?, ?, ?)");
    foreach ($locations as $l) {
        $stmtLoc->execute([$l['id'], $l['name'], $l['address'], $l['hotline']]);
    }
    echo "<li>Locations seeded.</li>";

    // 3. SEED ROOM TYPES
    $roomTypes = [
        // Hanoi (Location 1)
        [1, 'Classic Standard Room', 250.00, 40, 2, 1, 'A cozy and elegant space capturing the nostalgic soul of ancient Hanoi.', '["King Bed", "Rain Shower", "Espresso Machine", "Soundproof"]'],
        [1, 'Indochine Deluxe Room', 450.00, 65, 2, 1, 'A symphony of dark ironwood and eggshell lacquer with spacious living areas.', '["Deep Soaking Tub", "Lounge Area", "Bose Sound System", "VIP Lounge Access"]'],
        [1, "L'Amour Presidential Suite", 1200.00, 120, 3, 2, 'The crown jewel of Dat Valoir Hanoi. Adorned with handcrafted velvet drapery.', '["Private Terrace", "Jacuzzi", "Personal Butler", "Steinway Piano"]'],
        
        // Da Nang (Location 2)
        [2, 'Ocean View Standard', 300.00, 45, 2, 1, 'Immerse yourself in a tropical paradise with refreshing sea breezes.', '["Private Balcony", "Rain Shower", "Yoga Mat", "Organic Minibar"]'],
        [2, 'Tropical Deluxe Room', 600.00, 85, 2, 1, "Perched on the lush hills with breathtaking bird's-eye views of the East Sea.", '["Wrap-around Balcony", "Meditation Corner", "Spa Inclusive", "Buggy Service"]'],
        [2, 'Royal Oceanfront Suite', 1500.00, 200, 4, 2, 'Absolute privacy on the pristine sands of My Khe. Features a private infinity pool.', '["Private Infinity Pool", "2 Bedrooms", "Private Chef", "Beach Cabana"]'],

        // HCMC (Location 3)
        [3, 'City View Standard', 280.00, 42, 2, 1, 'A unique blend of industrial chic and luxury. High ceilings, exposed brick.', '["Double Height Ceiling", "Smart Glass", "City Views", "Rain Shower"]'],
        [3, 'Skyline Deluxe Room', 550.00, 70, 2, 1, 'A favorite of visiting dignitaries. Combines modern Italian design.', '["Meeting Area", "Soundproof Glass", "Secure Access", "Art Collection"]'],
        [3, 'The Valoir Penthouse Suite', 2000.00, 250, 4, 3, 'The pinnacle of high-rise luxury on the 68th floor. Features a private cinema.', '["Private Cinema", "Grand Piano", "Wine Cellar", "Helipad Access"]']
    ];

    $stmtRT = $db->prepare("INSERT IGNORE INTO room_types (location_id, name, base_price, size_sqm, max_adults, max_children, description, amenities) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($roomTypes as $rt) {
        $stmtRT->execute($rt);
    }
    echo "<li>Room Types seeded.</li>";

    // 4. SEED PHYSICAL ROOMS (For availability check)
    $allTypes = $db->query("SELECT id FROM room_types")->fetchAll(PDO::FETCH_COLUMN);
    $stmtRoom = $db->prepare("INSERT IGNORE INTO rooms (room_type_id, room_number, floor, status) VALUES (?, ?, ?, 'Available')");
    foreach ($allTypes as $tid) {
        for ($i = 1; $i <= 3; $i++) {
            $stmtRoom->execute([$tid, "R-" . $tid . "0" . $i, (string)($tid + 1)]);
        }
    }
    echo "<li>Physical Rooms seeded.</li>";

    // 5. SEED EXPERIENCES
    $experiences = [
        [1, 'Heritage & Culinary Journey', 150.00, 6.0, 4, '["Private Historian Guide", "Vintage Vespa", "Royal Dinner"]'],
        [2, 'Ocean & Yacht Escape', 450.00, 5.0, 8, '["60ft Catamaran Charter", "Private Chef", "Snorkeling"]'],
        [3, 'Skyline Rooftop VIP', 350.00, 4.0, 2, '["Private Helicopter Tour", "Limousine Transfer", "Mixology Class"]']
    ];

    $stmtExp = $db->prepare("INSERT IGNORE INTO experiences (location_id, title, price, duration_hours, max_participants, itinerary) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($experiences as $e) {
        $stmtExp->execute($e);
    }
    echo "<li>Experiences seeded.</li>";

    $db->commit();
    echo "<h3>Seeding Complete!</h3>";

} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    echo "<h3>Error: " . $e->getMessage() . "</h3>";
}
?>
