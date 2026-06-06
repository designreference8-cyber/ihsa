<?php
// debug_login.php - Upload this to your 'htdocs' folder (same place as index.php)
// Visit http://your-site.com/debug_login.php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "<h1>Debug Login Trace</h1>";

// 1. Check Credentials
$host = 'sql200.infinityfree.com';
$db = 'if0_41078321_ihsalibrary_db';
$user = 'if0_41078321';
$pass = 'dxeYlQZi0gT';
$charset = 'utf8mb4';

echo "<p>Step 1: Credentials Set.</p>";

try {
    $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    $pdo = new PDO($dsn, $user, $pass, $options);
    echo "<p style='color:green'>Step 2: Database Connected Successfully.</p>";

    // 2. Check Table
    $stmt = $pdo->query("SHOW TABLES LIKE 'admins'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color:green'>Step 3: Table 'admins' exists.</p>";
    } else {
        echo "<p style='color:red'>Step 3 FAILED: Table 'admins' does not exist. Did you import the SQL file?</p>";
        exit;
    }

    // 3. Simulate Login Query
    $username = 'admin';
    echo "<p>Step 4: Attempting query for user '$username'...</p>";

    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();

    if ($admin) {
        echo "<p style='color:green'>Step 5: Admin user found! ID: " . $admin['id'] . "</p>";
    } else {
        echo "<p style='color:orange'>Step 5: Admin user NOT found (This is fine if DB is empty, but shows query worked).</p>";
    }

    echo "<h3>Conclusion: Database and PHP are working correctly.</h3>";
    echo "<p>If this works, the 500 error is likely due to the <b>api/auth.php</b> file or how it includes db.php.</p>";

} catch (PDOException $e) {
    echo "<h2 style='color:red'>Crash Detected!</h2>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
}
