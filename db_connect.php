<?php
$host = 'localhost';
$dbname = 'nawala_db';
$user = 'root';
$pass = '';

try {
    // Connect without DB first
    $pdo = new PDO("mysql:host=$host", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create DB if not exists
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname`");
    $pdo->exec("USE `$dbname`");

    // Check if tables exist
    $result = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($result->rowCount() == 0) {
        // Run setup.sql
        $sql = file_get_contents('setup.sql');
        $pdo->exec($sql);
        echo "<h3>Database setup complete!</h3>";
    }

} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Now reconnect with DB
$pdo = new PDO("mysql:host=$host;dbname=$dbname", $user, $pass);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
?>