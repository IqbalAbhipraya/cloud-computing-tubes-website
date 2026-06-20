<?php
// config.example.php — Template file. DO NOT put real credentials here.
//   cp config.example.php config.php
//   nano config.php

// Instance label (change to "Instance 2" on the second server) 
define('INSTANCE_LABEL', 'Instance 1');

// RDS / MySQL connection
$db_host = 'your-rds-endpoint.rds.amazonaws.com';
$db_name = 'bugbounty';
$db_user = 'admin';
$db_pass = 'yourpassword';

try {
    $pdo = new PDO(
        "mysql:host={$db_host};dbname={$db_name};charset=utf8mb4",
        $db_user,
        $db_pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    die('<h1>Database connection failed.</h1><p>Please check config.php on this server.</p>');
}
