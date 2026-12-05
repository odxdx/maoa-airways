<?php
// Run once: builds the maoa_airways database from database.sql (wipes it if it exists).
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1', ['127.0.0.1', '::1'])) die('Run this from the same computer.');
try {
    $pdo = new PDO('mysql:host=localhost;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec(file_get_contents(__DIR__ . '/database.sql'));
    echo '<p style="font-family:sans-serif">Database ready. <a href="index.php">Open MAOA Airways</a></p>';
} catch (PDOException $e) {
    echo '<p style="font-family:sans-serif">Install failed: ' . htmlspecialchars($e->getMessage()) . '<br>Is MySQL running in Laragon?</p>';
}
