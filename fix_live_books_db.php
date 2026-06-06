<?php
require_once 'db.php';

try {
    echo "<h3>Updating Live Database Schema...</h3>";

    // Add isbn column to books table
    $pdo->exec("
        SET @dbname = DATABASE();
        SET @tablename = 'books';
        SET @columnname = 'isbn';
        SET @preparedStatement = (SELECT IF(
            (
                SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                WHERE
                (table_name = @tablename)
                AND (table_schema = @dbname)
                AND (column_name = @columnname)
            ) > 0,
            'SELECT 1',
            'ALTER TABLE books ADD COLUMN isbn VARCHAR(50) NULL AFTER book_id'
        ));
        PREPARE alterIfNotExists FROM @preparedStatement;
        EXECUTE alterIfNotExists;
        DEALLOCATE PREPARE alterIfNotExists;
    ");
    echo "<p>- Checked and added 'isbn' column.</p>";

    // Add photo column to books table
    $pdo->exec("
        SET @dbname = DATABASE();
        SET @tablename = 'books';
        SET @columnname = 'photo';
        SET @preparedStatement = (SELECT IF(
            (
                SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
                WHERE
                (table_name = @tablename)
                AND (table_schema = @dbname)
                AND (column_name = @columnname)
            ) > 0,
            'SELECT 1',
            'ALTER TABLE books ADD COLUMN photo VARCHAR(255) NULL AFTER status'
        ));
        PREPARE alterIfNotExists FROM @preparedStatement;
        EXECUTE alterIfNotExists;
        DEALLOCATE PREPARE alterIfNotExists;
    ");
    echo "<p>- Checked and added 'photo' column.</p>";

    echo "<h3 style='color:green'>Schema Update Complete!</h3>";
    echo "<p>You should now be able to add and edit books correctly.</p>";

} catch (PDOException $e) {
    echo "<h3 style='color:red'>Error Updating Schema</h3>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
}
?>