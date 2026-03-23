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
$name = $input['name'] ?? '';
$phone = $input['phone'] ?? '';

if (empty($email) || empty($password) || empty($name)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Please fill in all required fields (Email, Password, Full Name)"]);
    exit();
}

$db = Database::getInstance()->getConnection();

try {
    // Check if email already exists
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(["status" => "error", "message" => "This email is already registered"]);
        exit();
    }

    // Start Transaction
    $db->beginTransaction();

    // 1. Hash Password
    $passwordHash = password_hash($password, PASSWORD_BCRYPT);

    // 2. Get Default Role ID for 'Customer'
    $stmtRole = $db->prepare("SELECT id FROM roles WHERE name = 'Customer' LIMIT 1");
    $stmtRole->execute();
    $role = $stmtRole->fetch();
    $roleId = $role ? $role['id'] : 2; // Fallback to 2 if not found

    // 3. Insert into users table
    $stmtUser = $db->prepare("INSERT INTO users (email, password_hash, role_id) VALUES (?, ?, ?)");
    $stmtUser->execute([$email, $passwordHash, $roleId]);
    $userId = $db->lastInsertId();

    // 4. Insert into guest_profiles table
    $stmtProfile = $db->prepare("INSERT INTO guest_profiles (user_id, full_name, phone) VALUES (?, ?, ?)");
    $stmtProfile->execute([$userId, $name, $phone]);

    $db->commit();

    echo json_encode([
        "status" => "success", 
        "message" => "Account registered successfully!",
        "user_id" => $userId
    ]);

} catch (PDOException $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "System error: " . $e->getMessage()]);
}
?>
