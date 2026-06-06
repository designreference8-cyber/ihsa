<?php
/**
 * Middleware to validate API requests using `api_keys` table.
 * Include this at the top of your API endpoints.
 */

// 1. Get headers to find Authorization: Bearer <token>
function get_request_headers() {
    if (function_exists('getallheaders')) {
        return getallheaders();
    }
    if (function_exists('apache_request_headers')) {
        return apache_request_headers();
    }
    $headers = [];
    foreach ($_SERVER as $key => $value) {
        if (substr($key, 0, 5) == 'HTTP_') {
            $headers[str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($key, 5)))))] = $value;
        }
    }
    return $headers;
}

$headers = array_change_key_case(get_request_headers(), CASE_LOWER);
$api_key = '';

if (isset($headers['authorization'])) {
    $matches = array();
    preg_match('/Bearer\s(\S+)/', $headers['authorization'], $matches);
    if (isset($matches[1])) {
        $api_key = $matches[1];
    }
} elseif (isset($_GET['api_key'])) {
    // Fallback for simple testing
    $api_key = $_GET['api_key'];
} elseif (isset($_POST['api_key'])) {
    $api_key = $_POST['api_key'];
}

if (empty($api_key)) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'message' => 'Unauthorized: API key is missing'
    ]);
    exit;
}

// 2. We assume $pdo is already available (require_once '../db.php' called before this)
if (!isset($pdo)) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Internal Server Error: Database connection not found'
    ]);
    exit;
}

// 3. Optional Setup Block: Auto-create table if it doesn't exist
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `api_keys` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `api_key` varchar(255) NOT NULL,
        `client_name` varchar(100) DEFAULT NULL,
        `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `api_key` (`api_key`)
      ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
      
    // Insert default key
    $pdo->exec("INSERT IGNORE INTO `api_keys` (`api_key`, `client_name`) VALUES ('IHSA_API_KEY_Desktop_App', 'Desktop Client');");
} catch (\PDOException $e) {
    // Ignore if user lacks privileges; handled properly below.
}

// 4. Validate the key
try {
    $stmt = $pdo->prepare("SELECT id, client_name FROM api_keys WHERE api_key = ?");
    $stmt->execute([$api_key]);
    $client = $stmt->fetch();

    if (!$client) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Unauthorized: Invalid API key'
        ]);
        exit;
    }
    
    // Key is valid. The endpoint calling this can now continue.
    $api_client_name = $client['client_name']; // Export variable just in case
} catch (\PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Database error during API key validation: ' . $e->getMessage()
    ]);
    exit;
}
?>
