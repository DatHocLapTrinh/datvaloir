<?php
require_once 'bootstrap.php';

try {
    $db = Database::getInstance()->getConnection();
    
    // users table has: id, email, password_hash, role_id, status ('Active'/'Locked'), last_login, created_at
    // phone and full_name are in guest_profiles
    $query = "SELECT u.id, u.email, u.status, u.created_at,
                     r.name as role_name,
                     gp.full_name, gp.phone
              FROM users u 
              LEFT JOIN roles r ON u.role_id = r.id
              LEFT JOIN guest_profiles gp ON u.id = gp.user_id
              ORDER BY u.created_at DESC";
    $stmt = $db->query($query);
    $users = $stmt->fetchAll();
    
    $result = array_map(function($u) {
        return [
            "id" => "u-" . $u['id'],
            "db_id" => $u['id'],
            "name" => $u['full_name'] ?? $u['email'],
            "email" => $u['email'],
            "phone" => $u['phone'] ?? '',
            "role" => strtoupper($u['role_name'] ?? 'CUSTOMER'),
            "status" => ($u['status'] === 'Active') ? 'ACTIVE' : 'INACTIVE',
            "joinedAt" => substr($u['created_at'], 0, 10),
            "passwordHash" => "***"
        ];
    }, $users);

    echo json_encode($result);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
?>
