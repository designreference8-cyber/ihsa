<?php
require_once 'db.php';

try {
    echo "--- Database Fix Utility ---\n";
    echo "Connected to: ihsa_library\n";

    // 1. Show current columns
    echo "Current Table Structure (transactions):\n";
    $stmt = $pdo->query("DESCRIBE transactions");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    print_r($columns);

    // 2. Add renewal_status if missing (Force Try)
    if (!in_array('renewal_status', $columns)) {
        echo "Adding 'renewal_status'...\n";
        $pdo->exec("ALTER TABLE transactions ADD COLUMN renewal_status VARCHAR(20) DEFAULT 'None'");
        echo "done.\n";
    } else {
        echo "'renewal_status' exists.\n";
    }

    // 3. Add renewal_count if missing
    if (!in_array('renewal_count', $columns)) {
        echo "Adding 'renewal_count'...\n";
        $pdo->exec("ALTER TABLE transactions ADD COLUMN renewal_count INT DEFAULT 0");
        echo "done.\n";
    } else {
        echo "'renewal_count' exists.\n";
    }

    echo "Fix Complete.\n";

} catch (PDOException $e) {
    echo "SQL Error: " . $e->getMessage() . "\n";
}
?>