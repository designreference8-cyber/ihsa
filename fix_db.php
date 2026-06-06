<?php
require_once 'db.php';

try {
    echo "Checking database columns...\n";

    // Check if renewal_status exists
    $check = $pdo->query("SHOW COLUMNS FROM transactions LIKE 'renewal_status'");
    if ($check->rowCount() == 0) {
        echo "Adding 'renewal_status' column...\n";
        $pdo->exec("ALTER TABLE transactions ADD COLUMN renewal_status VARCHAR(20) DEFAULT 'None'");
        echo "Column 'renewal_status' added successfully.\n";
    } else {
        echo "Column 'renewal_status' already exists.\n";
    }

    // Check if renewal_count exists
    $check2 = $pdo->query("SHOW COLUMNS FROM transactions LIKE 'renewal_count'");
    if ($check2->rowCount() == 0) {
        echo "Adding 'renewal_count' column...\n";
        $pdo->exec("ALTER TABLE transactions ADD COLUMN renewal_count INT DEFAULT 0");
        echo "Column 'renewal_count' added successfully.\n";
    } else {
        echo "Column 'renewal_count' already exists.\n";
    }

    echo "Database fix completed successfully.\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>