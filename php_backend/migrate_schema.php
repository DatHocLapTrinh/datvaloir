<?php
/**
 * Database Migration Script v2
 * Creates new tables and seeds config for full backend integration.
 * Run once at: /api/migrate_schema.php
 */
require_once 'bootstrap.php';

$db = Database::getInstance()->getConnection();
$migrations = [];

// 1. Add email column to guest_profiles
try {
    $db->exec("ALTER TABLE guest_profiles ADD COLUMN email VARCHAR(100) NULL AFTER full_name");
    $migrations[] = "✅ Added 'email' column to guest_profiles";
} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column') !== false) {
        $migrations[] = "⏭️ 'email' column already exists";
    } else {
        $migrations[] = "❌ Error: " . $e->getMessage();
    }
}

// 2. Update booking_source ENUM
try {
    $db->exec("ALTER TABLE bookings MODIFY COLUMN booking_source ENUM('Web', 'Web_Dynamic', 'OTA', 'Direct', 'AI_Chatbot') DEFAULT 'Web'");
    $migrations[] = "✅ Updated booking_source ENUM";
} catch (Exception $e) {
    $migrations[] = "❌ ENUM Error: " . $e->getMessage();
}

// 3. Create service_requests table
try {
    $db->exec("CREATE TABLE IF NOT EXISTS service_requests (
        id INT AUTO_INCREMENT PRIMARY KEY,
        booking_id INT NULL,
        room_number VARCHAR(20) NOT NULL,
        service_type VARCHAR(50) NOT NULL,
        details TEXT NULL,
        status ENUM('PENDING','IN_PROGRESS','COMPLETED','CANCELLED') DEFAULT 'PENDING',
        requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $migrations[] = "✅ Created 'service_requests' table";
} catch (Exception $e) {
    $migrations[] = "❌ service_requests: " . $e->getMessage();
}

// 4. Create system_config table
try {
    $db->exec("CREATE TABLE IF NOT EXISTS system_config (
        config_key VARCHAR(50) PRIMARY KEY,
        config_value TEXT NOT NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $migrations[] = "✅ Created 'system_config' table";
} catch (Exception $e) {
    $migrations[] = "❌ system_config: " . $e->getMessage();
}

// 5. Seed system_config defaults
try {
    $configs = [
        ['hotelName', 'Dat Valoir Hotels'],
        ['hotline', '+84 999 999 999'],
        ['email', 'concierge@datvaloir.com'],
        ['address', '123 Luxury Avenue, District 1, HCMC, Vietnam'],
        ['maxGuestsPerRoom', '4'],
        ['defaultServiceFee', '5'],
        ['maintenanceMode', 'false'],
        ['homepageNotification', 'Welcome to Dat Valoir - Experience Luxury Redefined'],
        ['enableBooking', 'true']
    ];
    $stmt = $db->prepare("INSERT IGNORE INTO system_config (config_key, config_value) VALUES (?, ?)");
    foreach ($configs as $c) {
        $stmt->execute($c);
    }
    $migrations[] = "✅ Seeded system_config defaults";
} catch (Exception $e) {
    $migrations[] = "❌ Config seed: " . $e->getMessage();
}

// 6. Remove orphan Standard Room
try {
    $count = $db->exec("DELETE FROM room_types WHERE name = 'Standard Room' AND description IS NULL");
    $migrations[] = $count > 0 ? "✅ Removed $count orphan entries" : "⏭️ No orphans found";
} catch (Exception $e) {
    $migrations[] = "❌ Orphan cleanup: " . $e->getMessage();
}

// Output
header('Content-Type: text/html; charset=utf-8');
echo "<h2>🔧 Database Migration v2</h2><ul>";
foreach ($migrations as $m) echo "<li>$m</li>";
echo "</ul><p><b>Done!</b> Now run <a href='seed_catalog.php'>seed_catalog.php</a> to re-seed catalog data.</p>";
?>
