<?php
// Fix error reporting format
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

// 1. Establish DB connection First so $pdo is available
require_once '../db.php';

// 2. Validate API Key using our middleware
require_once 'validate_api_key.php';

// 3. If we reach here, the request is authenticated!
try {
    $stmt = $pdo->query("SELECT id, member_id, name, batch, photo, created_at FROM members ORDER BY created_at DESC");
    $members = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'message' => 'Members retrieved successfully',
        'data' => $members
    ]);
} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to retrieve members: ' . $e->getMessage() . ' in ' . $e->getFile() . ' on line ' . $e->getLine()
    ]);
}
?>
