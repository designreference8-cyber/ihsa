<?php
require_once 'db.php';

try {
    $stmt = $pdo->query("DESCRIBE transactions");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    echo "<h3>Columns in 'transactions' table:</h3>";
    echo "<ul>";
    foreach ($columns as $col) {
        echo "<li>" . $col . "</li>";
    }
    echo "</ul>";

    // Specific check
    $missing = [];
    if (!in_array('renewal_count', $columns))
        $missing[] = 'renewal_count';
    if (!in_array('renewal_status', $columns))
        $missing[] = 'renewal_status';

    if (empty($missing)) {
        echo "<h4 style='color:green'>✅ Schema looks correct.</h4>";
    } else {
        echo "<h4 style='color:red'>❌ Missing columns: " . implode(', ', $missing) . "</h4>";
    }

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>