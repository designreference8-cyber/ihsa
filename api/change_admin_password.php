<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once '../db.php';
require_once 'validate_api_key.php';

try {
    $data = json_decode(file_get_contents("php://input"), true);
    
    // Fallback to $_POST if json decode fails
    if (!$data) $data = $_POST;

    $currentPassword = $data['current_password'] ?? '';
    $newPassword = $data['new_password'] ?? '';

    if (empty($currentPassword) || empty($newPassword)) {
        echo json_encode(['success' => false, 'message' => 'Both passwords are required.']);
        exit;
    }

    // Since we are secured by the API key, we fetch the first admin user
    // (Assuming single admin setup for IHSA, as seen in auth.php)
    $stmt = $pdo->query("SELECT * FROM users WHERE role = 'admin' LIMIT 1");
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$admin) {
         echo json_encode(['success' => false, 'message' => 'Admin user not found in DB.']);
         exit;
    }

    if (password_verify($currentPassword, $admin['password'])) {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $updateStmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $updateStmt->execute([$hash, $admin['id']]);
        
        echo json_encode(['success' => true, 'message' => 'Password updated successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Incorrect current password.']);
    }

} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
