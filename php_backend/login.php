<?php
require_once 'bootstrap.php';

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method not allowed"]);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

$email = $input['email'] ?? '';
$password = $input['password'] ?? '';

if (empty($email) || empty($password)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Please enter both email and password"]);
    exit();
}

$db = Database::getInstance()->getConnection();

try {
    // 1. Find user and their profile/role
    $stmt = $db->prepare("
        SELECT u.id, u.email, u.password_hash, u.status, r.name as role_name, g.full_name, g.phone
        FROM users u
        JOIN roles r ON u.role_id = r.id
        LEFT JOIN guest_profiles g ON u.id = g.user_id
        WHERE u.email = ?
        LIMIT 1
    ");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        http_response_code(401);
        echo json_encode(["status" => "error", "message" => "Account not found"]);
        exit();
    }

    // 2. Verify Password
    if (!password_verify($password, $user['password_hash'])) {
        http_response_code(401);
        echo json_encode(["status" => "error", "message" => "Incorrect password"]);
        exit();
    }

    // 3. Check Status
    if ($user['status'] === 'Locked') {
        http_response_code(403);
        echo json_encode(["status" => "error", "message" => "Your account has been locked"]);
        exit();
    }

    // 4. Return User Session Data (role map to match Frontend 'CUSTOMER' | 'STAFF' | 'ADMIN')
    $frontendRole = strtoupper($user['role_name']);

    echo json_encode([
        "status" => "success",
        "message" => "Login successful!",
        "user" => [
            "id" => $user['id'],
            "name" => $user['full_name'] ?? $user['email'],
            "email" => $user['email'],
            "phone" => $user['phone'] ?? '',
            "role" => $frontendRole
        ]
    ]);

    // Optional: Update last login
    $stmtUpdate = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
    $stmtUpdate->execute([$user['id']]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "System error: " . $e->getMessage()]);
}
?>
