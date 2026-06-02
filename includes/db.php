<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'contact_tracing');
define('DB_USER', 'root');
define('DB_PASS', ''); // default XAMPP password is empty
define('DB_CHARSET', 'utf8mb4');

$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die('<div style="font-family:sans-serif;padding:2rem;color:#c0392b;">
        <strong>Database Connection Failed.</strong><br>
        Please make sure XAMPP MySQL is running and the database
        <code>contact_tracing</code> has been imported.<br><br>
        <em>Error: ' . htmlspecialchars($e->getMessage()) . '</em>
    </div>');
}