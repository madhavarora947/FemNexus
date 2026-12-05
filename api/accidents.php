<?php
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json; charset=utf-8');

if (!$conn || $conn->connect_errno) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>'Database unavailable']);
    exit;
}

$area = trim((string)($_GET['area'] ?? ''));
if ($area === '' || mb_strlen($area) > 80) {
    http_response_code(422);
    echo json_encode(['ok'=>false,'error'=>'A valid area name is required.']);
    exit;
}

$stmt = $conn->prepare(
    "SELECT COUNT(*) AS record_count, MIN(accident_date) AS first_date,
            MAX(accident_date) AS last_date
     FROM accident_firs
     WHERE candidate_area_name = ?
       AND area_match_status = 'EXPLICIT_SECTOR_REFERENCE_UNVERIFIED'"
);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>'Accident table is not installed. Import database/accident_data_setup.sql in phpMyAdmin.']);
    exit;
}
$stmt->bind_param('s', $area);
$stmt->execute();
$summary = $stmt->get_result()->fetch_assoc();

$yearStmt = $conn->prepare(
    "SELECT source_year, COUNT(*) AS record_count
     FROM accident_firs
     WHERE candidate_area_name = ?
       AND area_match_status = 'EXPLICIT_SECTOR_REFERENCE_UNVERIFIED'
     GROUP BY source_year ORDER BY source_year"
);
$yearStmt->bind_param('s', $area);
$yearStmt->execute();
$years = $yearStmt->get_result()->fetch_all(MYSQLI_ASSOC);

echo json_encode([
    'ok'=>true,
    'area'=>$area,
    'explicit_sector_reference_count'=>(int)($summary['record_count'] ?? 0),
    'first_record_date'=>$summary['first_date'],
    'last_record_date'=>$summary['last_date'],
    'yearly_counts'=>$years,
    'match_status'=>'UNVERIFIED_TEXT_REFERENCE',
    'note'=>'These records contain one explicit sector reference in the reported location text. They have not been independently geocoded or verified as lying inside the sector boundary. Do not interpret this count as a complete accident total or a safety probability.'
]);
