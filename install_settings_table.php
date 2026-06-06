<?php
require_once 'db.php';

try {
    $sql = "CREATE TABLE IF NOT EXISTS `settings` (
        `setting_key` varchar(50) NOT NULL,
        `setting_value` text NOT NULL,
        PRIMARY KEY (`setting_key`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

    $pdo->exec($sql);
    echo "Table 'settings' created or already exists.\n";

    // Insert default values
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM `settings` WHERE `setting_key` = 'logo_path'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES ('logo_path', 'assets/logo.png')");
        echo "Default logo_path inserted.\n";
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM `settings` WHERE `setting_key` = 'hero_title'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES ('hero_title', 'Discover Knowledge.\\nEmpower Your Future.')");
        echo "Default hero_title inserted.\n";
    }

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM `settings` WHERE `setting_key` = 'hero_subtitle'");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES ('hero_subtitle', 'Search millions of books, journals, articles, and digital resources available at your fingertips.')");
        echo "Default hero_subtitle inserted.\n";
    }

    echo "Settings DB setup complete.\n";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
