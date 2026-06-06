<?php
// Fix error reporting format
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

// 1. Establish DB connection
require_once '../db.php';

// 2. Validate API Key
require_once 'validate_api_key.php';

try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
    $settingsRaw = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Map array into a flat key-value object for easier JS consumption
    $settings = [];
    foreach ($settingsRaw as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }

    echo json_encode([
        'success' => true,
        'data' => $settings
    ]);
} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to retrieve settings: ' . $e->getMessage()
    ]);
}
?>
