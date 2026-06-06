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

$book_id = $_POST['book_id'] ?? '';
$photo_url = $_POST['photo_url'] ?? ''; // This should be the base64 data URI

if (empty($book_id) || empty($photo_url)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'book_id and photo_url are required.']);
    exit;
}

$photoPath = '';
$targetDir = "../uploads/books/";

if (!is_dir($targetDir)) {
    mkdir($targetDir, 0777, true);
}

// Convert data URI to an image file
if (strpos($photo_url, 'data:image/') === 0) {
    // Extract base64 encoded data
    list($type, $data) = explode(';', $photo_url);
    list(, $data)      = explode(',', $data);
    
    $data = base64_decode($data);
    $ext = (strpos($type, 'png') !== false) ? 'png' : 'jpg';
    $fileName = time() . '_' . rand(1000, 9999) . '_auto.' . $ext;
    
    if (file_put_contents($targetDir . $fileName, $data)) {
        $photoPath = "uploads/books/" . $fileName;
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to save generated image file.']);
        exit;
    }
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid photo payload layout.']);
    exit;
}

// Update the database record with the new photo path
try {
    $stmt = $pdo->prepare("UPDATE books SET photo = ? WHERE book_id = ?");
    if ($stmt->execute([$photoPath, $book_id])) {
        echo json_encode(['success' => true, 'message' => 'Cover updated successfully', 'photo' => $photoPath]);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database update failed.']);
    }
} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
