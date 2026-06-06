<?php
// Fix error reporting format
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

// 1. Establish DB connection
require_once '../db.php';

// 2. Validate API Key
require_once 'validate_api_key.php';

// 3. Authenticated!
try {
    // Join transactions with books and members to get full context
    $sql = "
        SELECT 
            t.id, t.book_id, t.member_id, t.issue_date, t.return_date, 
            t.actual_return_date, t.status, t.renewal_count, t.renewal_status,
            b.title as book_title, 
            m.name as member_name
        FROM transactions t
        LEFT JOIN books b ON t.book_id = b.book_id
        LEFT JOIN members m ON t.member_id = m.member_id
        ORDER BY t.issue_date DESC
    ";
    
    $stmt = $pdo->query($sql);
    $circulation = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $circulation
    ]);
} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to retrieve circulation records: ' . $e->getMessage()
    ]);
}
?>
