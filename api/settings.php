<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
session_start();

function jsonErrorHandler($errno, $errstr, $errfile, $errline)
{
    echo json_encode(['success' => false, 'message' => "PHP Error: $errstr in $errfile:$errline"]);
    exit;
}
set_error_handler("jsonErrorHandler");

header('Content-Type: application/json');

try {
    require_once '../db.php';
    $action = $_GET['action'] ?? '';

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'get_settings') {
        $stmt = $pdo->query("SELECT * FROM settings");
        $settings = [];
        while ($row = $stmt->fetch()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        echo json_encode(['success' => true, 'data' => $settings]);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'update_settings') {
        $is_authenticated = isset($_SESSION['admin_id']);
        if (!$is_authenticated) {
            // Fallback to checking api key
            $api_key_check = $_POST['api_key'] ?? $_GET['api_key'] ?? '';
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
                    $is_authenticated = true;
                }
            }
        }

        if (!$is_authenticated) {
            throw new Exception("Unauthorized.");
        }

        // Handle all text settings dynamically
        $text_fields = [
            'hero_title',
            'hero_subtitle',
            'lib_hours_primary',
            'lib_hours_note',
            'lib_hours_ref',
            'lib_hours_study',
            'lib_hours_it',
            'lib_hours_weekly',
            'contact_address',
            'contact_phone',
            'contact_email',
            'social_fb',
            'social_tw',
            'social_ig',
            'social_yt',
            'featured_books'
        ];

        foreach ($text_fields as $field) {
            if (isset($_POST[$field])) {
                $stmt = $pdo->prepare("REPLACE INTO settings (setting_key, setting_value) VALUES (?, ?)");
                $stmt->execute([$field, $_POST[$field]]);
            }
        }

        // Handle logo upload
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../assets/';
            $fileName = 'logo_' . time() . '.' . pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
            $targetPath = $uploadDir . $fileName;

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            if (move_uploaded_file($_FILES['logo']['tmp_name'], $targetPath)) {
                $logoPath = 'assets/' . $fileName;
                $stmt = $pdo->prepare("REPLACE INTO settings (setting_key, setting_value) VALUES ('logo_path', ?)");
                $stmt->execute([$logoPath]);
            } else {
                throw new Exception("Failed to save uploaded logo file.");
            }
        }

        // Handle hero background uploads
        for ($i = 1; $i <= 5; $i++) {
            $inputName = 'hero_bg_' . $i;
            if (isset($_FILES[$inputName]) && $_FILES[$inputName]['error'] === UPLOAD_ERR_OK) {
                $uploadDir = '../assets/';
                $fileName = 'hero_bg_' . $i . '_' . time() . '.' . pathinfo($_FILES[$inputName]['name'], PATHINFO_EXTENSION);
                $targetPath = $uploadDir . $fileName;

                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                if (move_uploaded_file($_FILES[$inputName]['tmp_name'], $targetPath)) {
                    $bgPath = 'assets/' . $fileName;
                    $stmt = $pdo->prepare("REPLACE INTO settings (setting_key, setting_value) VALUES (?, ?)");
                    $stmt->execute([$inputName, $bgPath]);
                } else {
                    throw new Exception("Failed to save uploaded background image {$i}.");
                }
            }
        }

        echo json_encode(['success' => true, 'message' => 'Settings updated successfully']);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Unknown Action']);

} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => "Server Error: " . $e->getMessage()]);
}
?>