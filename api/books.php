<?php
header('Content-Type: application/json');
require_once '../db.php';

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if ($action === 'list') {
        $stmt = $pdo->query("SELECT * FROM books ORDER BY LENGTH(book_id) ASC, book_id ASC");
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
    }
} elseif ($method === 'POST') {
    if ($action === 'add') {
        // Handle File Upload
        $photoPath = '';
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
            $targetDir = "../uploads/books/";
            if (!is_dir($targetDir))
                mkdir($targetDir, 0777, true);
            $fileName = time() . '_' . basename($_FILES['photo']['name']);
            $targetFilePath = $targetDir . $fileName;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $targetFilePath)) {
                $photoPath = "uploads/books/" . $fileName;
            }
        } elseif (!empty($_POST['photo_url'])) {
            // Handle URL Download or Data URI
            $url = $_POST['photo_url'];
            $targetDir = "../uploads/books/";
            if (!is_dir($targetDir))
                mkdir($targetDir, 0777, true);

            $imgContent = @file_get_contents($url);
            if ($imgContent) {
                $ext = (strpos($url, 'data:image/png') === 0) ? 'png' : 'jpg';
                $fileName = time() . '_fetched.' . $ext;
                $targetFilePath = $targetDir . $fileName;
                if (file_put_contents($targetFilePath, $imgContent)) {
                    $photoPath = "uploads/books/" . $fileName;
                }
            }
        }

        $book_id = $_POST['book_id'] ?? '';
        $title = $_POST['title'] ?? '';
        $author = $_POST['author'] ?? '';
        $isbn = $_POST['isbn'] ?? '';
        $category = $_POST['category'] ?? '';

        // Basic check
        $check = $pdo->prepare("SELECT id FROM books WHERE book_id = ?");
        $check->execute([$book_id]);
        if ($check->rowCount() > 0) {
            echo json_encode(['success' => false, 'message' => 'Book ID already exists']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO books (book_id, isbn, title, author, category, photo) VALUES (?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$book_id, $isbn, $title, $author, $category, $photoPath])) {
                echo json_encode(['success' => true, 'message' => 'Book added successfully']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Database error']);
            }
        } catch (\PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    } elseif ($action === 'import') {
        if (isset($_FILES['file']) && $_FILES['file']['error'] === 0) {
            $handle = fopen($_FILES['file']['tmp_name'], "r");
            $successCount = 0;
            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                // Expect format: ID, Title, Author, Category
                if (count($data) >= 2) {
                    $book_id = trim($data[0]);
                    $title = trim($data[1]);
                    $author = trim($data[2] ?? '');
                    $category = trim($data[3] ?? '');

                    if (strtolower($book_id) == 'bookid' || strtolower($book_id) == 'id' || strtolower($book_id) == 'book_id') {
                        continue;
                    }

                    // Simple skip if exists
                    $check = $pdo->prepare("SELECT id FROM books WHERE book_id = ?");
                    $check->execute([$book_id]);
                    if ($check->rowCount() == 0) {
                        $stmt = $pdo->prepare("INSERT INTO books (book_id, title, author, category) VALUES (?, ?, ?, ?)");
                        if ($stmt->execute([$book_id, $title, $author, $category]))
                            $successCount++;
                    }
                }
            }
            fclose($handle);
            echo json_encode(['success' => true, 'message' => "Imported $successCount books successfully"]);
        } else {
            echo json_encode(['success' => false, 'message' => 'No file uploaded']);
        }
    } elseif ($action === 'delete') {
        $data = json_decode(file_get_contents('php://input'), true);
        $book_id = $data['book_id'];
        $stmt = $pdo->prepare("DELETE FROM books WHERE book_id = ?");
        if ($stmt->execute([$book_id])) {
            echo json_encode(['success' => true, 'message' => 'Book deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Delete failed']);
        }
    } elseif ($action === 'bulk_delete') {
        $data = json_decode(file_get_contents('php://input'), true);
        if (!isset($data['book_ids']) || !is_array($data['book_ids']) || empty($data['book_ids'])) {
            echo json_encode(['success' => false, 'message' => 'No books selected for deletion.']);
            exit;
        }

        $book_ids = $data['book_ids'];

        // Prepare the placeholders for the IN clause (?, ?, ?)
        $placeholders = str_repeat('?,', count($book_ids) - 1) . '?';

        try {
            // Check if any of these books are currently borrowed
            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM books WHERE book_id IN ($placeholders) AND status = 'borrowed'");
            $checkStmt->execute($book_ids);
            if ($checkStmt->fetchColumn() > 0) {
                echo json_encode(['success' => false, 'message' => 'Cannot delete borrowed books. Please return them first.']);
                exit;
            }

            // Proceed with deletion if safe
            $stmt = $pdo->prepare("DELETE FROM books WHERE book_id IN ($placeholders)");
            if ($stmt->execute($book_ids)) {
                echo json_encode(['success' => true, 'message' => count($book_ids) . ' books deleted successfully.']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to delete selected books.']);
            }
        } catch (\PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    } elseif ($action === 'edit') {
        $book_id = $_POST['book_id'] ?? '';
        $title = $_POST['title'] ?? '';
        $isbn = $_POST['isbn'] ?? '';
        $author = $_POST['author'] ?? '';
        $category = $_POST['category'] ?? '';
        $status = $_POST['status'] ?? '';

        $sql = "UPDATE books SET title = ?, isbn = ?, author = ?, category = ?, status = ? WHERE book_id = ?";
        $params = [$title, $isbn, $author, $category, $status, $book_id];

        $photoPath = '';
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
            $targetDir = "../uploads/books/";
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            $fileName = time() . '_' . basename($_FILES['photo']['name']);
            if (move_uploaded_file($_FILES['photo']['tmp_name'], $targetDir . $fileName)) {
                $photoPath = "uploads/books/" . $fileName;
            }
        } elseif (!empty($_POST['photo_url'])) {
            $url = $_POST['photo_url'];
            $targetDir = "../uploads/books/";
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            $imgContent = @file_get_contents($url);
            if ($imgContent) {
                $ext = (strpos($url, 'data:image/png') === 0) ? 'png' : 'jpg';
                $fileName = time() . '_fetched.' . $ext;
                if (file_put_contents($targetDir . $fileName, $imgContent)) {
                    $photoPath = "uploads/books/" . $fileName;
                }
            }
        }

        if ($photoPath !== '') {
            $sql = "UPDATE books SET title = ?, isbn = ?, author = ?, category = ?, status = ?, photo = ? WHERE book_id = ?";
            $params = [$title, $isbn, $author, $category, $status, $photoPath, $book_id];
        }

        try {
            $stmt = $pdo->prepare($sql);
            if ($stmt->execute($params)) {
                echo json_encode(['success' => true, 'message' => 'Book updated']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Update failed']);
            }
        } catch (\PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    }
}
?>