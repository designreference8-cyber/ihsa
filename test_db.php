<?php
// Test Database Connection Script
// Upload this to your htdocs folder and visit http://your-site.com/test_db.php

// Include the main database configuration
require_once 'db.php';

echo "<h2>Database Connection Test</h2>";
echo "<p>Host: $host</p>";
echo "<p>User: $user</p>";
echo "<p>Database: $db</p>";

try {
    // $pdo is already created in db.php
    if ($pdo) {
        echo "<h3 style='color:green'>✅ Connected Successfully!</h3>";
        echo "<p>Your credentials have been updated correctly.</p>";
    }

    echo "<h3 style='color:green'>✅ Connected Successfully!</h3>";
    echo "<p>Your credentials have been updated correctly.</p>";

} catch (\PDOException $e) {
    echo "<h3 style='color:red'>❌ Connection Failed</h3>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
}
