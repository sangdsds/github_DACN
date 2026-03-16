<?php
session_start();

define('SITEURL', 'http://localhost/Food/');
define('LOCALHOST', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'huongviviet');

try {
        $pdo = new PDO("mysql:host=" . LOCALHOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USERNAME, DB_PASSWORD);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        // echo "Connected successfully"; // Uncomment for debugging
} catch (PDOException $e) {
        die("Connection failed: " . $e->getMessage());
}

?>