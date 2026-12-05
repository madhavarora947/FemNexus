<?php
// XAMPP local defaults. Change these for your local MySQL configuration.
$DB_HOST = '127.0.0.1';
$DB_NAME = 'saferoute';
$DB_USER = 'root';
$DB_PASS = '';

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($conn->connect_errno) {
    http_response_code(500);
    if (basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'index.php') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Database connection failed. Import database/saferoute.sql and check config/db.php.']);
        exit;
    }
}
if ($conn && !$conn->connect_errno) {
    $conn->set_charset('utf8mb4');
}
