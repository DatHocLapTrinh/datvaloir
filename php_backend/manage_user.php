<?php
require_once 'bootstrap.php';

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

try {
    $db = Database::getInstance()->getConnection();

    switch ($action) {
        case 'create':
            $name = $input['name'] ?? '';
            $email = $input['email'] ?? '';
            $phone = $input['phone'] ?? '';
            $role = $input['role'] ?? 'CUSTOMER';
            $password = $input['password'] ?? '12345';

            // Check duplicate email
            $check = $db->prepare("SELECT id FROM users WHERE email = ?");
            $check->execute([$email]);
            if ($check->fetch()) {
                echo json_encode(["error" => "Email already registered"]);
                exit;
            }

            // Get role_id
            $roleMap = ['ADMIN' => 'Admin', 'STAFF' => 'Staff', 'CUSTOMER' => 'Customer'];
            $roleName = $roleMap[$role] ?? 'Customer';
            $roleStmt = $db->prepare("SELECT id FROM roles WHERE name = ?");
            $roleStmt->execute([$roleName]);
            $roleRow = $roleStmt->fetch();
            $roleId = $roleRow ? $roleRow['id'] : 2;

            $db->beginTransaction();

            // 1. Insert into users table (only columns that exist: email, password_hash, role_id, status)
            $stmt = $db->prepare("INSERT INTO users (email, password_hash, role_id, status) VALUES (?, ?, ?, 'Active')");
            $stmt->execute([$email, password_hash($password, PASSWORD_DEFAULT), $roleId]);
            $newId = $db->lastInsertId();

            // 2. Insert into guest_profiles (full_name, phone)
            $stmtProfile = $db->prepare("INSERT INTO guest_profiles (user_id, full_name, email, phone) VALUES (?, ?, ?, ?)");
            $stmtProfile->execute([$newId, $name, $email, $phone]);

            $db->commit();

            echo json_encode([
                "success" => true,
                "user" => [
                    "id" => "u-" . $newId,
                    "db_id" => $newId,
                    "name" => $name,
                    "email" => $email,
                    "phone" => $phone,
                    "role" => $role,
                    "status" => "ACTIVE",
                    "joinedAt" => date('Y-m-d')
                ]
            ]);
            break;

        case 'update':
            $id = intval(str_replace('u-', '', $input['id'] ?? '0'));
            
            $db->beginTransaction();

            // Update users table fields
            $userUpdates = [];
            $userParams = [];

            if (!empty($input['email'])) { $userUpdates[] = "email = ?"; $userParams[] = $input['email']; }
            if (!empty($input['password'])) { $userUpdates[] = "password_hash = ?"; $userParams[] = password_hash($input['password'], PASSWORD_DEFAULT); }
            if (!empty($input['status'])) { 
                $dbStatus = ($input['status'] === 'ACTIVE') ? 'Active' : 'Locked';
                $userUpdates[] = "status = ?"; 
                $userParams[] = $dbStatus; 
            }

            if (!empty($input['role'])) {
                $roleMap = ['ADMIN' => 'Admin', 'STAFF' => 'Staff', 'CUSTOMER' => 'Customer'];
                $roleName = $roleMap[$input['role']] ?? 'Customer';
                $roleStmt = $db->prepare("SELECT id FROM roles WHERE name = ?");
                $roleStmt->execute([$roleName]);
                $roleRow = $roleStmt->fetch();
                if ($roleRow) { $userUpdates[] = "role_id = ?"; $userParams[] = $roleRow['id']; }
            }

            if (count($userUpdates) > 0) {
                $userParams[] = $id;
                $stmt = $db->prepare("UPDATE users SET " . implode(', ', $userUpdates) . " WHERE id = ?");
                $stmt->execute($userParams);
            }

            // Update guest_profiles fields (name, phone)
            $profileUpdates = [];
            $profileParams = [];

            if (!empty($input['name'])) { $profileUpdates[] = "full_name = ?"; $profileParams[] = $input['name']; }
            if (!empty($input['phone'])) { $profileUpdates[] = "phone = ?"; $profileParams[] = $input['phone']; }

            if (count($profileUpdates) > 0) {
                $profileParams[] = $id;
                $stmtP = $db->prepare("UPDATE guest_profiles SET " . implode(', ', $profileUpdates) . " WHERE user_id = ?");
                $stmtP->execute($profileParams);
            }

            $db->commit();
            echo json_encode(["success" => true]);
            break;

        case 'delete':
            $id = intval(str_replace('u-', '', $input['id'] ?? '0'));
            if ($id <= 1) {
                echo json_encode(["error" => "Cannot delete root admin"]);
                exit;
            }
            // guest_profiles has ON DELETE SET NULL for user_id
            $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(["success" => true]);
            break;

        default:
            echo json_encode(["error" => "Invalid action. Use: create, update, delete"]);
    }

} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}
?>
