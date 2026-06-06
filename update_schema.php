<?php
// Script to add missing columns to transactions table
require_once 'db.php';

try {
    // Add renewal_count if not exists
    $pdo->exec("
        SET @dbname = DATABASE();
        SET @tablename = 'transactions';
        SET @columnname = 'renewal_count';
        SET @preparedStatement = (SELECT IF(
            (
                SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                WHERE
                (table_name = @tablename)
                AND (table_schema = @dbname)
                AND (column_name = @columnname)
            ) > 0,
            'SELECT 1',
            'ALTER TABLE transactions ADD COLUMN renewal_count INT DEFAULT 0'
        ));
        PREPARE alterIfNotExists FROM @preparedStatement;
        EXECUTE alterIfNotExists;
        DEALLOCATE PREPARE alterIfNotExists;
    ");

    // Add renewal_status if not exists
    $pdo->exec("
        SET @dbname = DATABASE();
        SET @tablename = 'transactions';
        SET @columnname = 'renewal_status';
        SET @preparedStatement = (SELECT IF(
            (
                SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                WHERE
                (table_name = @tablename)
                AND (table_schema = @dbname)
                AND (column_name = @columnname)
            ) > 0,
            'SELECT 1',
            'ALTER TABLE transactions ADD COLUMN renewal_status VARCHAR(20) DEFAULT \"None\"'
        ));
        PREPARE alterIfNotExists FROM @preparedStatement;
        EXECUTE alterIfNotExists;
        DEALLOCATE PREPARE alterIfNotExists;
    ");

    echo "<h3>Schema Updated Successfully!</h3>";
    echo "<p>Added 'renewal_count' and 'renewal_status' to transactions table.</p>";

} catch (PDOException $e) {
    echo "<h3>Error Updating Schema</h3>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>