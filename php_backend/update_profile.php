<?php
require_once 'bootstrap.php';

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method not allowed"]);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

$userId = $input['id'] ?? '';
$email = $input['email'] ?? '';
$name = $input['name'] ?? '';
$phone = $input['phone'] ?? '';
$password = $input['password'] ?? '';

if (empty($userId) || empty($email) || empty($name)) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Please enter both full name and email"]);
    exit();
}

$db = Database::getInstance()->getConnection();

try {
    // Start Transaction
    $db->beginTransaction();

    // 1. Update users table (email and optionally password)
    if (!empty($password) && strlen($password) >= 5) {
        $passwordHash = password_hash($password, PASSWORD_BCRYPT);
        $stmtUser = $db->prepare("UPDATE users SET email = ?, password_hash = ? WHERE id = ?");
        $stmtUser->execute([$email, $passwordHash, $userId]);
    } else {
        $stmtUser = $db->prepare("UPDATE users SET email = ? WHERE id = ?");
        $stmtUser->execute([$email, $userId]);
    }

    // 2. Update guest_profiles table (full_name, phone)
    $stmtProfile = $db->prepare("UPDATE guest_profiles SET full_name = ?, phone = ? WHERE user_id = ?");
    $stmtProfile->execute([$name, $phone, $userId]);

    $db->commit();

    echo json_encode([
        "status" => "success",
        "message" => "Profile updated successfully!",
        "user" => [
            "id" => $userId,
            "name" => $name,
            "email" => $email,
            "phone" => $phone
        ]
    ]);

} catch (PDOException $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Update error: " . $e->getMessage()]);
}
?>
