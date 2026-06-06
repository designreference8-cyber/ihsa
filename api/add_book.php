<?php
// Fix error reporting format
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

// 1. Establish DB connection First so $pdo is available
require_once '../db.php';

// 2. Validate API Key using our new middleware
require_once 'validate_api_key.php';

// 3. Process the addition only if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed. Use POST.']);
    exit;
}

// 4. Retrieve data (can be from $_POST or from php://input JSON payload)
$data = [];
$input = file_get_contents('php://input');
if (!empty($input)) {
    $data = json_decode($input, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        $data = []; // Fallback if json is malformed
    }
}

// Merge standard $_POST just in case
$book_id = $data['book_id'] ?? $_POST['book_id'] ?? '';
$title = $data['title'] ?? $_POST['title'] ?? '';
$author = $data['author'] ?? $_POST['author'] ?? '';
$isbn = $data['isbn'] ?? $_POST['isbn'] ?? '';
$category = $data['category'] ?? $_POST['category'] ?? '';

// Basic Validation
if (empty($book_id) || empty($title)) {
    http_response_code(400); // Bad Request
    echo json_encode(['success' => false, 'message' => 'book_id and title are required fields.']);
    exit;
}

// Check for existing book_id to avoid unique constraint errors
try {
    $check = $pdo->prepare("SELECT id FROM books WHERE book_id = ?");
    $check->execute([$book_id]);
    if ($check->rowCount() > 0) {
        http_response_code(409); // Conflict
        echo json_encode(['success' => false, 'message' => 'A book with this ID already exists.']);
        exit;
    }

    // Insert new book
    $stmt = $pdo->prepare("INSERT INTO books (book_id, isbn, title, author, category) VALUES (?, ?, ?, ?, ?)");
    if ($stmt->execute([$book_id, $isbn, $title, $author, $category])) {
        echo json_encode([
            'success' => true,
            'message' => 'Book added successfully',
            'book_id' => $book_id
        ]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database insertion failed for an unknown reason.']);
    }

} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
