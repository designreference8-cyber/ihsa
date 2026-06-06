<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once '../db.php';
require_once 'validate_api_key.php';

$action = $_GET['action'] ?? '';

try {
    if ($action === 'get_top_readers') {
        $stmt = $pdo->query("SELECT m.member_id, m.name, m.photo, COUNT(t.id) as books_read 
            FROM members m 
            JOIN transactions t ON m.member_id = t.member_id 
            WHERE t.status = 'Returned' 
            GROUP BY m.member_id 
            ORDER BY books_read DESC, m.name ASC LIMIT 5");
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $data]);
        exit;
    }

    if ($action === 'get_overdue') {
        $stmt = $pdo->query("SELECT t.id, t.member_id, t.book_id, t.issue_date, t.return_date, t.renewal_count, 
            m.name, b.title,
            DATEDIFF(CURRENT_DATE, t.issue_date) - (7 + (t.renewal_count * 7)) as days_elapsed 
            FROM transactions t 
            JOIN members m ON t.member_id = m.member_id 
            JOIN books b ON t.book_id = b.book_id 
            WHERE t.status = 'Issued' 
            HAVING days_elapsed > 25 
            ORDER BY days_elapsed DESC");
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $data]);
        exit;
    }

    if ($action === 'get_member_status') {
        $query = trim($_GET['query'] ?? '');
        if (!$query) {
            echo json_encode(['success' => false, 'message' => 'Member ID or name required.']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM members WHERE member_id = ? OR name LIKE ? LIMIT 1");
        $stmt->execute([$query, "%$query%"]);
        $member = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$member) {
            echo json_encode(['success' => false, 'message' => 'Member not found.']);
            exit;
        }

        $stmtCurrent = $pdo->prepare("SELECT t.id, t.book_id, b.title, t.issue_date, t.renewal_count,
            DATEDIFF(CURRENT_DATE, t.issue_date) as days_elapsed 
            FROM transactions t 
            JOIN books b ON t.book_id = b.book_id 
            WHERE t.member_id = ? AND t.status = 'Issued' ORDER BY t.issue_date DESC");
        $stmtCurrent->execute([$member['member_id']]);
        $current = $stmtCurrent->fetchAll(PDO::FETCH_ASSOC);

        $stmtHistory = $pdo->prepare("SELECT t.id, t.book_id, b.title, t.issue_date, t.return_date, 
            DATEDIFF(t.return_date, t.issue_date) as days_taken 
            FROM transactions t 
            JOIN books b ON t.book_id = b.book_id 
            WHERE t.member_id = ? AND t.status = 'Returned' ORDER BY t.return_date DESC LIMIT 50");
        $stmtHistory->execute([$member['member_id']]);
        $history = $stmtHistory->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'member' => $member,
            'current' => $current,
            'history' => $history
        ]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Invalid action']);

} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
