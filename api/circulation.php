<?php
header('Content-Type: application/json');
ob_start(); // Buffer output to prevent whitespace/warnings leaking
require_once '../db.php';

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// DEBUG LOGGING
if ($action === 'request_renewal') {
    file_put_contents('../debug_renewal_top.log', date('Y-m-d H:i:s') . " - Action: $action, Method: $method\n", FILE_APPEND);
    $raw = file_get_contents('php://input');
    file_put_contents('../debug_renewal_top.log', "Raw Input: $raw\n", FILE_APPEND);
}

// ISSUE BOOK
if ($method === 'POST' && $action === 'issue') {
    $data = json_decode(file_get_contents('php://input'), true);
    $book_id = trim($data['book_id']);
    $member_id = trim($data['member_id']);

    // Check availability
    $check = $pdo->prepare("SELECT status FROM books WHERE book_id = ?");
    $check->execute([$book_id]);
    $book = $check->fetch();

    if (!$book) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Book not found']);
        exit;
    }
    if ($book['status'] !== 'Available') {
        echo json_encode(['success' => false, 'message' => 'Book is not available (Status: ' . $book['status'] . ')']);
        exit;
    }

    // Check member
    $checkMem = $pdo->prepare("SELECT id FROM members WHERE member_id = ?");
    $checkMem->execute([$member_id]);
    if ($checkMem->rowCount() === 0) {
        echo json_encode(['success' => false, 'message' => 'Member not found']);
        exit;
    }

    $pdo->beginTransaction();
    try {
        // Create Transaction
        $stmt = $pdo->prepare("INSERT INTO transactions (book_id, member_id, issue_date, status) VALUES (?, ?, CURDATE(), 'Issued')");
        $stmt->execute([$book_id, $member_id]);

        // Update Book Status
        $update = $pdo->prepare("UPDATE books SET status = 'Issued' WHERE book_id = ?");
        $update->execute([$book_id]);

        $pdo->commit();
        ob_clean();
        echo json_encode(['success' => true, 'message' => 'Book issued successfully']);
    } catch (Exception $e) {
        $pdo->rollBack();
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Transaction failed: ' . $e->getMessage()]);
    }

    // RETURN BOOK
} elseif ($method === 'POST' && $action === 'return') {
    $data = json_decode(file_get_contents('php://input'), true);
    $book_id = trim($data['book_id']);

    // Find active transaction
    $stmt = $pdo->prepare("SELECT id FROM transactions WHERE book_id = ? AND status = 'Issued'");
    $stmt->execute([$book_id]);
    $txn = $stmt->fetch();

    if (!$txn) {
        echo json_encode(['success' => false, 'message' => 'No active issue record for this book']);
        exit;
    }

    $pdo->beginTransaction();
    try {
        // Update Transaction
        $updateTxn = $pdo->prepare("UPDATE transactions SET return_date = CURDATE(), status = 'Returned' WHERE id = ?");
        $updateTxn->execute([$txn['id']]);

        // Update Book Status
        $updateBook = $pdo->prepare("UPDATE books SET status = 'Available' WHERE book_id = ?");
        $updateBook->execute([$book_id]);

        $pdo->commit();
        echo json_encode(['success' => true, 'message' => 'Book returned successfully']);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Return failed: ' . $e->getMessage()]);
    }

    // REQUEST RENEWAL
} elseif ($method === 'POST' && $action === 'request_renewal') {
    $logFile = '../debug_renewal.log';
    file_put_contents($logFile, date('Y-m-d H:i:s') . " - Request received\n", FILE_APPEND);
    try {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw, true);

        if (!isset($data['txn_id'])) {
            throw new Exception("Missing Transaction ID");
        }

        $txn_id = $data['txn_id'];

        $stmt = $pdo->prepare("SELECT * FROM transactions WHERE id = ?");
        $stmt->execute([$txn_id]);
        $txn = $stmt->fetch();

        if (!$txn) {
            ob_clean();
            echo json_encode(['success' => false, 'message' => 'Transaction not found']);
            exit;
        }

        if (isset($txn['renewal_count']) && $txn['renewal_count'] >= 4) {
            ob_clean();
            echo json_encode(['success' => false, 'message' => 'Maximum renewals (4) reached']);
            exit;
        }

        $update = $pdo->prepare("UPDATE transactions SET renewal_status = 'Requested' WHERE id = ?");
        $update->execute([$txn_id]);

        ob_clean();
        $response = json_encode(['success' => true, 'message' => 'Renewal requested']);
        file_put_contents($logFile, date('Y-m-d H:i:s') . " - SUCCESS: $response\n", FILE_APPEND);
        echo $response;

    } catch (Exception $e) {
        http_response_code(500);
        ob_clean();
        $response = json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        file_put_contents($logFile, date('Y-m-d H:i:s') . " - ERROR: $response\n", FILE_APPEND);
        echo $response;
    }

    // APPROVE RENEWAL
} elseif ($method === 'POST' && $action === 'approve_renewal') {
    $data = json_decode(file_get_contents('php://input'), true);
    $txn_id = $data['txn_id'];

    // DEBUG LOGGING
    $logFile = '../debug_renewal_approval.log';
    file_put_contents($logFile, date('Y-m-d H:i:s') . " - Approval Request: " . print_r($data, true) . "\n", FILE_APPEND);

    // Fetch txn first to define $txn and check existence
    $stmt = $pdo->prepare("SELECT * FROM transactions WHERE id = ?");
    $stmt->execute([$txn_id]);
    $txn = $stmt->fetch();

    if (!$txn) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Transaction not found']);
        exit;
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("UPDATE transactions SET renewal_count = renewal_count + 1, renewal_status = 'None' WHERE id = ?");
        $stmt->execute([$txn_id]);
        $pdo->commit();

        ob_clean();
        $response = json_encode(['success' => true, 'message' => 'Renewal approved (Current: ' . ($txn['renewal_count'] + 1) . '/4)']);
        file_put_contents($logFile, date('Y-m-d H:i:s') . " - SUCCESS: $response\n", FILE_APPEND);
        echo $response;

    } catch (Exception $e) {
        $pdo->rollBack();
        http_response_code(500);
        ob_clean();
        $response = json_encode(['success' => false, 'message' => 'Error approving renewal: ' . $e->getMessage()]);
        file_put_contents($logFile, date('Y-m-d H:i:s') . " - ERROR: $response\n", FILE_APPEND);
        echo $response;
    }

    // PUBLIC SEARCH (Check Availability)
} elseif ($method === 'GET' && $action === 'public_search') {
    try {
        $query = $_GET['query'] ?? '';
        $query = trim($query);

        if (empty($query)) {
            echo json_encode(['success' => false, 'message' => 'Query is empty']);
            exit;
        }

        // Search by ID (Exact) or Title (Like)
        $stmt = $pdo->prepare("SELECT * FROM books WHERE book_id = ? OR title LIKE ? LIMIT 10");
        $stmt->execute([$query, "%$query%"]);
        $books = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (!$books) {
            ob_clean();
            echo json_encode(['success' => true, 'data' => []]);
            exit;
        }

        // Fetch status details for each book
        foreach ($books as &$book) {
            $book['transaction'] = null;
            if ($book['status'] === 'Issued') {
                $txnStmt = $pdo->prepare("
                    SELECT t.issue_date, t.renewal_count, m.name as member_name, m.member_id 
                    FROM transactions t 
                    JOIN members m ON t.member_id = m.member_id 
                    WHERE t.book_id = ? AND t.status = 'Issued'
                ");
                $txnStmt->execute([$book['book_id']]);
                $txn = $txnStmt->fetch(PDO::FETCH_ASSOC);

                if ($txn) {
                    // Calculate Due Date
                    $renewals = $txn['renewal_count'] ?? 0;
                    $days = 7 + ($renewals * 7);
                    try {
                        $issueDate = new DateTime($txn['issue_date']);
                        $issueDate->modify("+$days days");
                        $txn['due_date'] = $issueDate->format('Y-m-d');
                    } catch (Exception $ex) {
                        $txn['due_date'] = 'Invalid Date';
                    }
                    $book['transaction'] = $txn;
                }
            }
        }

        ob_clean();
        echo json_encode(['success' => true, 'data' => $books]);

    } catch (Exception $e) {
        http_response_code(500);
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Server Error: ' . $e->getMessage()]);
    }

    // CHECK STATUS
} elseif ($method === 'GET' && $action === 'check_status') {
    try {
        $book_id = $_GET['book_id'] ?? '';

        // Get Book Details
        $stmt = $pdo->prepare("SELECT * FROM books WHERE book_id = ?");
        $stmt->execute([$book_id]);
        $book = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$book) {
            ob_clean();
            echo json_encode(['success' => false, 'message' => 'Book not found']);
            exit;
        }

        $response = [
            'success' => true,
            'book' => $book,
            'transaction' => null
        ];

        // If issued, get transaction details
        if ($book['status'] === 'Issued') {
            $txnStmt = $pdo->prepare("
                SELECT t.*, m.name as member_name, m.member_id 
                FROM transactions t 
                JOIN members m ON t.member_id = m.member_id 
                WHERE t.book_id = ? AND t.status = 'Issued'
            ");
            $txnStmt->execute([$book_id]);
            $txn = $txnStmt->fetch(PDO::FETCH_ASSOC);

            if ($txn) {
                // Calculate Due Date (7 days + renewals)
                $renewals = $txn['renewal_count'] ?? 0;
                $days = 7 + ($renewals * 7);
                try {
                    $issueDate = new DateTime($txn['issue_date']);
                    $issueDate->modify("+$days days");
                    $txn['due_date'] = $issueDate->format('Y-m-d');
                } catch (Exception $ex) {
                    $txn['due_date'] = 'Invalid Date';
                }

                $response['transaction'] = $txn;
            }
        }
        ob_clean();
        echo json_encode($response);
    } catch (Exception $e) {
        http_response_code(500);
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Server Error: ' . $e->getMessage()]);
    }

    // RECENT TRANSACTIONS
} elseif ($method === 'GET' && $action === 'recent_transactions') {
    try {
        // Fetch last 10 transactions
        $stmt = $pdo->query("
            SELECT t.*, b.title as book_title, m.name as member_name 
            FROM transactions t
            JOIN books b ON t.book_id = b.book_id
            JOIN members m ON t.member_id = m.member_id
            ORDER BY t.id DESC 
            LIMIT 10
        ");
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        ob_clean();
        echo json_encode(['success' => true, 'data' => $data]);
    } catch (Exception $e) {
        http_response_code(500);
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Server Error: ' . $e->getMessage()]);
    }

    // GET MEMBER BOOKS
} elseif ($method === 'GET' && $action === 'get_member_books') {
    $member_id = $_GET['member_id'] ?? '';
    $filter = $_GET['filter'] ?? 'Issued';

    if ($filter === 'History') {
        $stmt = $pdo->prepare("
            SELECT t.*, b.title as book_title, b.author 
            FROM transactions t
            JOIN books b ON t.book_id = b.book_id
            WHERE t.member_id = ? AND t.status = 'Returned'
            ORDER BY t.return_date DESC
        ");
    } else {
        // Default: Issued
        $stmt = $pdo->prepare("
            SELECT t.*, b.title as book_title, b.author 
            FROM transactions t
            JOIN books b ON t.book_id = b.book_id
            WHERE t.member_id = ? AND t.status = 'Issued'
        ");
    }

    $stmt->execute([$member_id]);
    $books = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculate due dates dynamically
    foreach ($books as &$txn) {
        $renewals = $txn['renewal_count'] ?? 0;
        $days = 7 + ($renewals * 7); // 1 week (7 days) per term
        $issueDate = new DateTime($txn['issue_date']);
        $issueDate->modify("+$days days");
        $txn['due_date'] = $issueDate->format('Y-m-d');

        // Add max renewal info
        $txn['can_renew'] = ($renewals < 4 && $txn['renewal_status'] !== 'Requested');
    }
    ob_clean();
    echo json_encode(['success' => true, 'data' => $books]);

    // GET TRANSACTIONS (WITH FILTER & SEARCH)
} elseif ($method === 'GET' && $action === 'get_transactions') {
    $logFile = '../debug_search.log';
    try {
        $filter = $_GET['filter'] ?? 'All';
        $search = $_GET['search'] ?? '';

        // Log incoming request
        file_put_contents($logFile, date('Y-m-d H:i:s') . " - Search: '$search', Filter: '$filter'\n", FILE_APPEND);

        $sql = "SELECT t.*, b.title as book_title, m.name as member_name, m.member_id 
                FROM transactions t
                JOIN books b ON t.book_id = b.book_id
                JOIN members m ON t.member_id = m.member_id";

        $conditions = [];
        $params = [];

        // Filter Logic
        if ($filter === 'Issued') {
            $conditions[] = "t.status = 'Issued'";
        } elseif ($filter === 'Returned') {
            $conditions[] = "t.status = 'Returned'";
        }

        // Date Range Logic
        $start_date = $_GET['start_date'] ?? '';
        $end_date = $_GET['end_date'] ?? '';

        if (!empty($start_date)) {
            $conditions[] = "t.issue_date >= ?";
            $params[] = $start_date;
        }

        if (!empty($end_date)) {
            $conditions[] = "t.issue_date <= ?";
            $params[] = $end_date;
        }

        // Search Logic
        if (!empty($search)) {
            $conditions[] = "(m.name LIKE ? OR m.member_id LIKE ? OR b.title LIKE ? OR t.book_id LIKE ?)";
            $term = "%$search%";
            $params = array_merge($params, [$term, $term, $term, $term]);
        }

        if (count($conditions) > 0) {
            $sql .= " WHERE " . implode(" AND ", $conditions);
        }

        $sql .= " ORDER BY t.id DESC";

        // Log SQL
        file_put_contents($logFile, "SQL: $sql\nParams: " . json_encode($params) . "\n", FILE_APPEND);

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        file_put_contents($logFile, "Result Count: " . count($data) . "\n", FILE_APPEND);

        ob_clean();
        echo json_encode(['success' => true, 'data' => $data]);
    } catch (Exception $e) {
        // Log Error
        file_put_contents($logFile, "ERROR: " . $e->getMessage() . "\n", FILE_APPEND);
        http_response_code(500);
        ob_clean();
        echo json_encode(['success' => false, 'message' => 'Search Error: ' . $e->getMessage()]);
    }

    // LIST REQUESTS
} elseif ($method === 'GET' && $action === 'list_requests') {
    $stmt = $pdo->query("
        SELECT t.*, b.title as book_title, m.name as member_name, m.member_id 
        FROM transactions t
        JOIN books b ON t.book_id = b.book_id
        JOIN members m ON t.member_id = m.member_id
        WHERE t.renewal_status = 'Requested'
    ");
    ob_clean();
    echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}