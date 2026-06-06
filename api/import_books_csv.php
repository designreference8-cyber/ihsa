<?php
// Fix error reporting format
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

// 1. Establish DB connection First so $pdo is available
require_once '../db.php';

// 2. Validate API Key using our middleware
require_once 'validate_api_key.php';

// 3. Process the addition only if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed. Use POST.']);
    exit;
}

if (isset($_FILES['file']) && $_FILES['file']['error'] === 0) {
    $handle = fopen($_FILES['file']['tmp_name'], "r");
    $successCount = 0;
    
    // Read the CSV line by line
    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
        // Expect format: ID, Title, Author, Category
        if (count($data) >= 2) {
            $book_id = trim($data[0]);
            $title = trim($data[1]);
            $author = trim($data[2] ?? '');
            $category = trim($data[3] ?? '');

            // Skip header row
            if (strtolower($book_id) == 'bookid' || strtolower($book_id) == 'id' || strtolower($book_id) == 'book_id') {
                continue;
            }

            // Simple skip if exists
            $check = $pdo->prepare("SELECT id FROM books WHERE book_id = ?");
            $check->execute([$book_id]);
            if ($check->rowCount() == 0) {
                $stmt = $pdo->prepare("INSERT INTO books (book_id, title, author, category) VALUES (?, ?, ?, ?)");
                if ($stmt->execute([$book_id, $title, $author, $category])) {
                    $successCount++;
                }
            }
        }
    }
    fclose($handle);
    echo json_encode(['success' => true, 'message' => "Imported $successCount books successfully"]);
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No valid CSV file uploaded']);
}
?>
