<?php
// CRITICAL: Prevent HTML error output
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Use a custom error handler to catch Fatal Errors and convert to JSON
function jsonErrorHandler($errno, $errstr, $errfile, $errline)
{
    if (!(error_reporting() & $errno))
        return false;
    echo json_encode(['success' => false, 'message' => "PHP Error: $errstr in $errfile:$errline"]);
    exit;
}
set_error_handler("jsonErrorHandler");

// Catch Shutdown errors (Parse errors, etc.)
register_shutdown_function(function () {
    $error = error_get_last();
    if ($error && ($error['type'] === E_ERROR || $error['type'] === E_PARSE || $error['type'] === E_COMPILE_ERROR)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => "Fatal Error: " . $error['message'] . " in " . $error['file'] . ":" . $error['line']]);
        exit;
    }
});

header('Content-Type: application/json');

try {
    // 1. Check path to DB
    $dbPath = __DIR__ . '/../db.php';
    if (!file_exists($dbPath)) {
        throw new Exception("db.php not found at $dbPath");
    }

    require_once $dbPath;

    // 2. Main Logic
    $action = $_GET['action'] ?? '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = file_get_contents('php://input');
        $data = json_decode($input, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("Invalid JSON Input: " . json_last_error_msg());
        }

        if ($action === 'admin_login') {
            $username = $data['username'] ?? '';
            $password = $data['password'] ?? '';

            if (!$username || !$password) {
                throw new Exception("Username or Password missing");
            }

            // Verify PDO
            if (!isset($pdo)) {
                throw new Exception("Database connection not established (pdo is null)");
            }

            $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            // Note: In production use password_verify()
            if ($admin && $admin['password'] === $password) {
                session_start();
                $_SESSION['admin_id'] = $admin['id'];
                echo json_encode(['success' => true, 'redirect' => 'admin/dashboard.php']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Invalid credentials']);
            }

        } elseif ($action === 'member_login') {
            $member_id = $data['member_id'] ?? '';
            $password = $data['password'] ?? '';

            if (!$member_id || !$password) {
                throw new Exception("Member ID or Password missing");
            }

            if (!isset($pdo)) {
                throw new Exception("Database connection not established");
            }

            $stmt = $pdo->prepare("SELECT * FROM members WHERE member_id = ?");
            $stmt->execute([$member_id]);
            $member = $stmt->fetch();

            if ($member) {
                $expected_password = substr($member['name'], 0, 3);
                if (strtolower($password) === strtolower($expected_password)) {
                    session_start();
                    $_SESSION['member_id'] = $member['id'];
                    echo json_encode(['success' => true, 'redirect' => 'member/dashboard.php']);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Invalid password']);
                }
            } else {
                echo json_encode(['success' => false, 'message' => 'Member ID not found']);
            }
        } elseif ($action === 'change_password') {
            session_start();
            $admin_id = $_SESSION['admin_id'] ?? null;
            if (!$admin_id) {
                // Fallback to checking api key
                $api_key_check = $data['api_key'] ?? $_GET['api_key'] ?? '';
                if (empty($api_key_check)) {
                    if (function_exists('apache_request_headers')) {
                        $headers = apache_request_headers();
                    } else {
                        $headers = [];
                        foreach ($_SERVER as $key => $val) {
                            if (substr($key, 0, 5) == 'HTTP_') {
                                $headers[str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($key, 5)))))] = $val;
                            }
                        }
                    }
                    $headers = array_change_key_case($headers, CASE_LOWER);
                    if (isset($headers['authorization'])) {
                        $matches = array();
                        preg_match('/Bearer\s(\S+)/', $headers['authorization'], $matches);
                        if (isset($matches[1])) {
                            $api_key_check = $matches[1];
                        }
                    }
                }
                if (!empty($api_key_check)) {
                    $stmtKey = $pdo->prepare("SELECT id FROM api_keys WHERE api_key = ?");
                    $stmtKey->execute([$api_key_check]);
                    if ($stmtKey->fetch()) {
                        $adminStmt = $pdo->query("SELECT id FROM admins LIMIT 1");
                        $adminRow = $adminStmt->fetch();
                        if ($adminRow) {
                            $admin_id = $adminRow['id'];
                        }
                    }
                }
            }

            if (!$admin_id) {
                throw new Exception("Unauthorized. Please login again.");
            }

            $current_password = $data['current_password'] ?? '';
            $new_password = $data['new_password'] ?? '';

            if (!$current_password || !$new_password) {
                throw new Exception("All fields are required");
            }

            if (!isset($pdo)) {
                throw new Exception("Database connection not established");
            }

            // Verify current password
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
            $stmt->execute([$admin_id]);
            $admin = $stmt->fetch();

            if (!$admin || $admin['password'] !== $current_password) {
                echo json_encode(['success' => false, 'message' => 'Incorrect current password']);
                return;
            }

            // Update password
            $stmt = $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?");
            if ($stmt->execute([$new_password, $admin_id])) {
                echo json_encode(['success' => true, 'message' => 'Password updated successfully']);
            } else {
                throw new Exception("Failed to update password");
            }

        } else {
            echo json_encode(['success' => false, 'message' => 'Unknown Action']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    }

} catch (Throwable $e) {
    http_response_code(500); // Optional: keep 500 status but send JSON
    echo json_encode(['success' => false, 'message' => "Server Error: " . $e->getMessage()]);
}
?>