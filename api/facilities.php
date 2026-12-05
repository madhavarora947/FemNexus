<?php
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json; charset=utf-8');
if (!$conn || $conn->connect_errno) { http_response_code(500); echo json_encode(['ok'=>false,'error'=>'Database unavailable']); exit; }
$result = $conn->query('SELECT id, name, facility_type, area_name, latitude, longitude, phone, source_note FROM facilities ORDER BY name LIMIT 200');
$rows = [];
while ($row = $result->fetch_assoc()) { $rows[] = $row; }
echo json_encode(['ok'=>true,'facilities'=>$rows]);
