<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

require_once '../db.php';
require_once 'validate_api_key.php';

try {
    $filter = isset($_GET['filter']) ? $_GET['filter'] : 'All';
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $startDate = isset($_GET['start_date']) ? $_GET['start_date'] : '';
    $endDate = isset($_GET['end_date']) ? $_GET['end_date'] : '';

    $queryStr = "SELECT t.id, t.book_id, t.member_id, t.issue_date, t.return_date, t.status, t.renewal_count, 
              b.title as book_title, m.name as member_name 
              FROM transactions t 
              LEFT JOIN books b ON t.book_id = b.book_id 
              LEFT JOIN members m ON t.member_id = m.member_id 
              WHERE 1=1";
    $params = [];

    if ($filter !== 'All') {
        $queryStr .= " AND t.status = ?";
        $params[] = $filter;
    }

    if ($search !== '') {
        $queryStr .= " AND (b.title LIKE ? OR m.name LIKE ? OR t.member_id LIKE ? OR t.book_id LIKE ?)";
        $wildcard = "%$search%";
        array_push($params, $wildcard, $wildcard, $wildcard, $wildcard);
    }

    if ($startDate !== '') {
        $queryStr .= " AND DATE(t.issue_date) >= ?";
        $params[] = $startDate;
    }

    if ($endDate !== '') {
        $queryStr .= " AND DATE(t.issue_date) <= ?";
        $params[] = $endDate;
    }

    $queryStr .= " ORDER BY t.issue_date DESC LIMIT 500";

    $stmt = $pdo->prepare($queryStr);
    $stmt->execute($params);
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'data' => $transactions
    ]);
} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to retrieve transactions: ' . $e->getMessage()
    ]);
}
?>
