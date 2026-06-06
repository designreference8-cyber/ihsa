<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once '../db.php';
require_once 'validate_api_key.php';

try {
    // Fetch all reviews
    $stmt = $pdo->query("SELECT r.*, b.title as book_title, m.name as member_name 
                         FROM reviews r 
                         JOIN books b ON r.book_id = b.book_id 
                         LEFT JOIN members m ON r.member_id = m.member_id 
                         ORDER BY r.created_at DESC");
    $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Sanitize for JSON encoding exactly as we do for text
    array_walk_recursive($reviews, function(&$item) {
        if (is_string($item)) {
            $item = mb_convert_encoding($item, 'UTF-8', 'UTF-8');
        }
    });

    echo json_encode([
        'success' => true,
        'data' => $reviews
    ]);
} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to retrieve reviews: ' . $e->getMessage()
    ]);
}
?>
