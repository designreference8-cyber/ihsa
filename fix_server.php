<?php
require_once 'db.php';
?>
<!DOCTYPE html>
<html>

<head>
    <title>Database Fixer</title>
    <style>
        body {
            font-family: sans-serif;
            padding: 20px;
            line-height: 1.6;
        }

        .success {
            color: green;
        }

        .error {
            color: red;
        }

        .info {
            color: blue;
        }
    </style>
</head>

<body>
    <h1>Database Repair Tool</h1>
    <pre>
<?php
try {
    echo "Connecting to database... ";
    // Force connection check
    if ($pdo) {
        echo "<span class='success'>Connected!</span>\n";
    }

    echo "Checking 'transactions' table...\n";

    // Get columns
    $stmt = $pdo->query("DESCRIBE transactions");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    echo "Existing Columns: " . implode(", ", $columns) . "\n\n";

    // Check & Add renewal_status
    if (!in_array('renewal_status', $columns)) {
        echo "Column 'renewal_status' is MISSING. Adding it... ";
        $pdo->exec("ALTER TABLE transactions ADD COLUMN renewal_status VARCHAR(20) DEFAULT 'None'");
        echo "<span class='success'>DONE</span>\n";
    } else {
        echo "Column 'renewal_status' <span class='success'>ALREADY EXISTS</span>.\n";
    }

    // Check & Add renewal_count
    if (!in_array('renewal_count', $columns)) {
        echo "Column 'renewal_count' is MISSING. Adding it... ";
        $pdo->exec("ALTER TABLE transactions ADD COLUMN renewal_count INT DEFAULT 0");
        echo "<span class='success'>DONE</span>\n";
    } else {
        echo "Column 'renewal_count' <span class='success'>ALREADY EXISTS</span>.\n";
    }

    echo "\n<strong class='success'>Database verification completed. You can delete this file now.</strong>";

} catch (PDOException $e) {
    echo "<span class='error'>Error: " . $e->getMessage() . "</span>\n";
}
?>
    </pre>
</body>

</html>