<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once '../db.php';
require_once 'validate_api_key.php';

try {
    $total_books = $pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
    $total_members = $pdo->query("SELECT COUNT(*) FROM members")->fetchColumn();
    $active_checkouts = $pdo->query("SELECT COUNT(*) FROM transactions WHERE status = 'Issued'")->fetchColumn();
    $returned_books = $pdo->query("SELECT COUNT(*) FROM transactions WHERE status = 'Returned'")->fetchColumn();
    $avg_rating = $pdo->query("SELECT AVG(rating) FROM reviews")->fetchColumn() ?: '0.0';

    echo json_encode([
        'success' => true,
        'data' => [
            'total_books' => (int)$total_books,
            'total_members' => (int)$total_members,
            'active_checkouts' => (int)$active_checkouts,
            'returned_books' => (int)$returned_books,
            'average_rating' => (float)$avg_rating
        ]
    ]);
} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to calculate stats: ' . $e->getMessage()
    ]);
}
?>
