<?php
header('Content-Type: application/json');
require_once '../db.php';

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if ($action === 'recent') {
        $stmt = $pdo->query("SELECT r.*, m.name as member_name, b.title as book_title FROM reviews r JOIN members m ON r.member_id = m.member_id JOIN books b ON r.book_id = b.book_id ORDER BY r.created_at DESC LIMIT 10");
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
    } elseif ($action === 'get_book_reviews') {
        $book_id = $_GET['book_id'] ?? '';
        $stmt = $pdo->prepare("SELECT r.*, m.name as member_name FROM reviews r JOIN members m ON r.member_id = m.member_id WHERE r.book_id = ? ORDER BY r.created_at DESC");
        $stmt->execute([$book_id]);
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
    }
} elseif ($method === 'POST') {
    if ($action === 'add') {
        $data = json_decode(file_get_contents('php://input'), true);
        $book_id = $data['book_id'] ?? '';
        $member_id = $data['member_id'] ?? '';
        $rating = $data['rating'] ?? 5;
        $comment = $data['comment'] ?? '';

        if (!$book_id || !$member_id) {
            echo json_encode(['success' => false, 'message' => 'Book ID and Member ID are required']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO reviews (book_id, member_id, rating, comment) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$book_id, $member_id, $rating, $comment])) {
            echo json_encode(['success' => true, 'message' => 'Review submitted']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Error saving review']);
        }
    }
}
?>