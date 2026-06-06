<?php
// Fix error reporting format
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

// 1. Establish DB connection First so $pdo is available
require_once '../db.php';

// 2. Validate API Key using our new middleware
require_once 'validate_api_key.php';

// 3. If we reach here, the request is authenticated!
try {
    // Fetch books
    $stmt = $pdo->query("SELECT * FROM books ORDER BY LENGTH(book_id) ASC, book_id ASC");
    $books = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'message' => 'Books retrieved successfully',
        'data' => $books
    ]);
} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to retrieve books: ' . $e->getMessage()
    ]);
}
?>
