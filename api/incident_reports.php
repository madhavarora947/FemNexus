
<?php
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if (!current_user()) {
    http_response_code(401);
    echo json_encode([
        'ok' => false,
        'error' => 'Please log in before submitting an incident report.'
    ]);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'ok' => false,
        'error' => 'Method not allowed.'
    ]);
    exit;
}

verify_csrf();

$reporterName = trim((string)($_POST['reporter_name'] ?? ''));
$location = trim((string)($_POST['location_name'] ?? ''));
$type = trim((string)($_POST['incident_type'] ?? ''));
$description = trim((string)($_POST['description'] ?? ''));

$allowedTypes = [
    'Accident',
    'Murder',
    'Assault',
    'Harassment',
    'Theft',
    'Fire',
    'Medical Emergency',
    'Suspicious Activity',
    'Other'
];

if (
    $reporterName === '' ||
    $location === '' ||
    $description === '' ||
    !in_array($type, $allowedTypes, true) ||
    mb_strlen($reporterName) > 120 ||
    mb_strlen($location) > 200 ||
    mb_strlen($description) > 3000
) {
    http_response_code(422);
    echo json_encode([
        'ok' => false,
        'error' => 'Please complete all fields correctly.'
    ]);
    exit;
}

global $conn;

if (!$conn || $conn->connect_errno) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'Database connection unavailable.'
    ]);
    exit;
}

$stmt = $conn->prepare(
    "INSERT INTO incident_reports
    (reporter_name, location_name, incident_type, description)
    VALUES (?, ?, ?, ?)"
);

if (!$stmt) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'Could not prepare the incident report.'
    ]);
    exit;
}

$stmt->bind_param(
    'ssss',
    $reporterName,
    $location,
    $type,
    $description
);

if (!$stmt->execute()) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'Incident report could not be saved.'
    ]);
    exit;
}

echo json_encode([
    'ok' => true,
    'message' => 'Your incident report has been submitted successfully and is pending verification.',
    'report_id' => $stmt->insert_id
]);

$stmt->close();
