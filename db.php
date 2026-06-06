<?php
// Added CORS headers for API access
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// CRITICAL: Disable error display to prevent HTML/text injection into JSON responses
error_reporting(0);
ini_set('display_errors', 0);

$host = 'localhost';
$db = 'ihsa_library';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // Return valid JSON error so the app shows the real message instead of "Invalid Data"
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'DB Connection Failed: ' . $e->getMessage()
    ]);
    exit;
}
