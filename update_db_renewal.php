<?php
require_once 'db.php';

try {
    $pdo->exec("
        ALTER TABLE transactions 
        ADD COLUMN renewal_count INT(11) DEFAULT 0,
        ADD COLUMN renewal_status ENUM('None', 'Requested') DEFAULT 'None';
    ");
    echo "Database updated successfully: Added renewal columns.";
} catch (PDOException $e) {
    echo "Error updating database (Columns might already exist): " . $e->getMessage();
}
?>