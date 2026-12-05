<?php
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json; charset=utf-8');
if (!$conn || $conn->connect_errno) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Database unavailable']);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}
$infraTypes = ['lighting', 'cctv', 'footpath', 'public_space'];
$labels = [
    'lighting' => 'Street lighting',
    'cctv' => 'CCTV infrastructure',
    'footpath' => 'Footpaths',
    'public_space' => 'Public spaces'
];
$sql = "SELECT hazard_type, COUNT(*) AS total, COUNT(DISTINCT LOWER(TRIM(location_name))) AS locations_count
        FROM hazard_reports
        WHERE status IN ('verified','resolved') AND hazard_type IN ('lighting','cctv','footpath','public_space')
        GROUP BY hazard_type ORDER BY hazard_type";
$result = $conn->query($sql);
if (!$result) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Could not analyse infrastructure reports']);
    exit;
}
$categories = [];
$verifiedCount = 0;
$locationKeys = [];
while ($row = $result->fetch_assoc()) {
    $type = $row['hazard_type'];
    $total = (int)$row['total'];
    $verifiedCount += $total;
    $categories[] = ['type' => $type, 'label' => $labels[$type] ?? $type, 'total' => $total];
}
$locResult = $conn->query("SELECT COUNT(DISTINCT LOWER(TRIM(location_name))) AS total FROM hazard_reports WHERE status IN ('verified','resolved') AND hazard_type IN ('lighting','cctv','footpath','public_space')");
$locationsCount = $locResult ? (int)($locResult->fetch_assoc()['total'] ?? 0) : 0;
echo json_encode(['ok' => true, 'verified_count' => $verifiedCount, 'locations_count' => $locationsCount, 'categories' => $categories]);
