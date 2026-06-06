<?php
header('Content-Type: application/json');
require_once '../db.php';

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if ($action === 'list') {
        $sql = "SELECT * FROM members WHERE 1=1";
        $params = [];
        if (isset($_GET['batch']) && !empty($_GET['batch'])) {
            $batch = $_GET['batch'];
            $sql .= " AND batch = ?";
            $params[] = $batch;
        }
        $sql .= " ORDER BY LENGTH(member_id) ASC, member_id ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $members = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $members]);
        exit;
    } elseif ($action === 'get_member_status') {
        $query = $_GET['query'] ?? '';
        if (empty($query)) {
            echo json_encode(['success' => false, 'message' => 'Query required']);
            exit;
        }

        try {
            // Search Member
            $stmt = $pdo->prepare("SELECT * FROM members WHERE member_id = ? OR name LIKE ? LIMIT 1");
            $stmt->execute([$query, "%$query%"]);
            $member = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$member) {
                echo json_encode(['success' => false, 'message' => 'Member not found']);
                exit;
            }

            // Get Issued Books (Current)
            $issuedStmt = $pdo->prepare("
                SELECT t.*, b.title, DATEDIFF(CURDATE(), t.issue_date) as days_elapsed 
                FROM transactions t
                JOIN books b ON t.book_id = b.book_id
                WHERE t.member_id = ? AND t.status = 'Issued'
                ORDER BY t.issue_date DESC
            ");
            $issuedStmt->execute([$member['member_id']]);
            $current = $issuedStmt->fetchAll(PDO::FETCH_ASSOC);

            // Get History (Returned)
            $historyStmt = $pdo->prepare("
                SELECT t.*, b.title, DATEDIFF(t.return_date, t.issue_date) as days_taken 
                FROM transactions t
                JOIN books b ON t.book_id = b.book_id
                WHERE t.member_id = ? AND t.status = 'Returned'
                ORDER BY t.return_date DESC
            ");
            $historyStmt->execute([$member['member_id']]);
            $history = $historyStmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                'success' => true,
                'member' => $member,
                'current' => $current,
                'history' => $history
            ]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Server Error: ' . $e->getMessage()]);
        }
        exit;
    } elseif ($action === 'get_overdue') {
        try {
            $stmt = $pdo->query("
                SELECT t.member_id, m.name, b.title, t.issue_date, DATEDIFF(CURDATE(), t.issue_date) as days_elapsed
                FROM transactions t
                JOIN members m ON t.member_id = m.member_id
                JOIN books b ON t.book_id = b.book_id
                WHERE t.status = 'Issued' AND DATEDIFF(CURDATE(), t.issue_date) > 25
                ORDER BY days_elapsed DESC
            ");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
        exit;
    } elseif ($action === 'get_top_readers') {
        try {
            $stmt = $pdo->query("
                SELECT m.member_id, m.name, m.photo, COUNT(t.id) as books_read
                FROM transactions t
                JOIN members m ON t.member_id = m.member_id
                WHERE t.status = 'Returned'
                GROUP BY t.member_id
                ORDER BY books_read DESC
                LIMIT 5
            ");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
        exit;
    }
} elseif ($method === 'POST') {
    if ($action === 'add') {
        $photoPath = '';
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['photo']['name'];
            $filetmp = $_FILES['photo']['tmp_name'];
            $filesize = $_FILES['photo']['size'];
            $filetype = $_FILES['photo']['type'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

            $mime = mime_content_type($filetmp);
            $allowedMime = ['image/jpeg', 'image/png', 'image/gif'];

            if (!in_array($ext, $allowed) || !in_array($mime, $allowedMime)) {
                echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, and GIF allowed.']);
                exit;
            }

            if ($filesize > 5 * 1024 * 1024) { // 5MB limit
                echo json_encode(['success' => false, 'message' => 'File too large. Max 5MB.']);
                exit;
            }

            $targetDir = "../uploads/members/";
            if (!is_dir($targetDir))
                mkdir($targetDir, 0777, true);
            $fileName = time() . '_' . basename($filename);
            $targetFilePath = $targetDir . $fileName;
            if (move_uploaded_file($filetmp, $targetFilePath)) {
                $photoPath = "uploads/members/" . $fileName;
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to move uploaded file.']);
                exit;
            }
        } elseif (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
            // Handle other upload errors (like size limit from php.ini)
            echo json_encode(['success' => false, 'message' => 'File upload error code: ' . $_FILES['photo']['error']]);
            exit;
        }

        $member_id = $_POST['member_id'];
        $name = $_POST['name'];
        $batch = $_POST['batch'] ?? '';

        // Basic check
        $check = $pdo->prepare("SELECT id FROM members WHERE member_id = ?");
        $check->execute([$member_id]);
        if ($check->rowCount() > 0) {
            echo json_encode(['success' => false, 'message' => 'Member ID already exists']);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO members (member_id, name, batch, photo) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$member_id, $name, $batch, $photoPath])) {
            echo json_encode(['success' => true, 'message' => 'Member added successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error']);
        }
    } elseif ($action === 'import') {
        if (isset($_FILES['file']) && $_FILES['file']['error'] === 0) {
            $handle = fopen($_FILES['file']['tmp_name'], "r");
            $successCount = 0;
            // Skip header if needed, but assuming raw data for now or check in loop
            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                // Format: ID, Name, Batch
                if (count($data) >= 2) {
                    $member_id = trim($data[0]); // Always trim
                    $name = trim($data[1]);
                    $batch = trim($data[2] ?? '');

                    // Skip Header Row
                    if (strtolower($member_id) == 'memberid' || strtolower($member_id) == 'id' || strtolower($member_id) == 'member_id') {
                        continue;
                    }
                    if (empty($member_id) || empty($member_id))
                        continue;

                    $check = $pdo->prepare("SELECT id FROM members WHERE member_id = ?");
                    $check->execute([$member_id]);
                    if ($check->rowCount() == 0) {
                        $stmt = $pdo->prepare("INSERT INTO members (member_id, name, batch) VALUES (?, ?, ?)");
                        if ($stmt->execute([$member_id, $name, $batch]))
                            $successCount++;
                    }
                }
            }
            fclose($handle);
            echo json_encode(['success' => true, 'message' => "Imported $successCount members successfully"]);
        } else {
            echo json_encode(['success' => false, 'message' => 'No file uploaded']);
        }
    } elseif ($action === 'delete') {
        $data = json_decode(file_get_contents('php://input'), true);
        $member_id = $data['member_id'];
        $stmt = $pdo->prepare("DELETE FROM members WHERE member_id = ?");
        if ($stmt->execute([$member_id])) {
            echo json_encode(['success' => true, 'message' => 'Member deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Delete failed']);
        }
    } elseif ($action === 'bulk_delete') {
        $data = json_decode(file_get_contents('php://input'), true);
        if (!isset($data['member_ids']) || !is_array($data['member_ids']) || empty($data['member_ids'])) {
            echo json_encode(['success' => false, 'message' => 'No members selected for deletion.']);
            exit;
        }

        $member_ids = $data['member_ids'];

        // Prepare placeholders for the IN clause
        $placeholders = str_repeat('?,', count($member_ids) - 1) . '?';

        try {
            // Check if any of these members have active issued books
            $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM transactions WHERE member_id IN ($placeholders) AND status = 'Issued'");
            $checkStmt->execute($member_ids);
            if ($checkStmt->fetchColumn() > 0) {
                echo json_encode(['success' => false, 'message' => 'Cannot delete members with currently unreturned books.']);
                exit;
            }

            // Proceed with deletion
            $stmt = $pdo->prepare("DELETE FROM members WHERE member_id IN ($placeholders)");
            if ($stmt->execute($member_ids)) {
                echo json_encode(['success' => true, 'message' => count($member_ids) . ' members deleted successfully.']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to delete selected members.']);
            }
        } catch (\PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    } elseif ($action === 'edit') {
        $member_id = $_POST['member_id'];
        $name = $_POST['name'];
        $batch = $_POST['batch'];

        $sql = "UPDATE members SET name = ?, batch = ? WHERE member_id = ?";
        $params = [$name, $batch, $member_id];

        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];
            $filename = $_FILES['photo']['name'];
            $filetmp = $_FILES['photo']['tmp_name'];
            $filesize = $_FILES['photo']['size'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            $mime = mime_content_type($filetmp);
            $allowedMime = ['image/jpeg', 'image/png', 'image/gif'];

            if (!in_array($ext, $allowed) || !in_array($mime, $allowedMime)) {
                echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, PNG, and GIF allowed.']);
                exit;
            }

            if ($filesize > 5 * 1024 * 1024) {
                echo json_encode(['success' => false, 'message' => 'File too large. Max 5MB.']);
                exit;
            }

            $targetDir = "../uploads/members/";
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            $fileName = time() . '_' . basename($filename);
            if (!move_uploaded_file($filetmp, $targetDir . $fileName)) {
                echo json_encode(['success' => false, 'message' => 'Failed to save uploaded file (Check permissions)']);
                exit;
            }
            $sql = "UPDATE members SET name = ?, batch = ?, photo = ? WHERE member_id = ?";
            $params = [$name, $batch, "uploads/members/" . $fileName, $member_id];
        }

        $stmt = $pdo->prepare($sql);
        if ($stmt->execute($params)) {
            echo json_encode(['success' => true, 'message' => 'Member updated']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Update failed']);
        }
    }
}
