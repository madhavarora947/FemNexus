<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/app.php';
header('Content-Type: application/json; charset=utf-8');
if (!$conn || $conn->connect_errno) { http_response_code(500); echo json_encode(['ok'=>false,'error'=>'Database unavailable']); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); echo json_encode(['ok'=>false,'error'=>'POST required']); exit; }
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$location = trim((string)($input['location_name'] ?? ''));
if ($location === '' || mb_strlen($location) > 150) { http_response_code(422); echo json_encode(['ok'=>false,'error'=>'Enter a valid location name.']); exit; }
$fields = ['hazards','road_condition','weather','emergency_access'];
$values = [];
foreach ($fields as $f) {
    $v = $input[$f] ?? 'unknown';
    $values[$f] = ($v === 'unknown' || $v === '' || $v === null) ? null : max(0, min(2, (int)$v));
}
// Transparent score: only observed inputs contribute; unknowns do not count as zero.
$weights = ['hazards'=>0.40, 'road_condition'=>0.25, 'weather'=>0.20, 'emergency_access'=>0.15];
$weighted = 0.0; $weightUsed = 0.0; $known = 0;
foreach ($weights as $key=>$weight) {
    if ($values[$key] !== null) {
        $weighted += ($values[$key] / 2.0) * $weight;
        $weightUsed += $weight; $known++;
    }
}
$score = $weightUsed > 0 ? (int)round(100 * $weighted / $weightUsed) : null;
$level = $score === null ? 'insufficient_data' : ($score < 34 ? 'lower_indicated_risk' : ($score < 67 ? 'moderate_indicated_risk' : 'higher_indicated_risk'));
$evidence = json_encode($values);
$stmt = $conn->prepare('INSERT INTO risk_assessments (location_name, risk_score, risk_level, evidence_json, model_type) VALUES (?, ?, ?, ?, ?)');
$modelType = 'transparent_heuristic_v1';
$stmt->bind_param('sisss', $location, $score, $level, $evidence, $modelType);
$stmt->execute();

// Best-effort call to optional Python API. PHP's score remains available if service is offline.
$ml = null;
$payload = json_encode(['location_name'=>$location] + $values);
$ctx = stream_context_create(['http'=>['method'=>'POST','header'=>"Content-Type: application/json\r\n",'content'=>$payload,'timeout'=>1.5,'ignore_errors'=>true]]);
$response = @file_get_contents(ML_API_URL . '/score', false, $ctx);
if ($response !== false) { $decoded = json_decode($response, true); if (is_array($decoded)) $ml = $decoded; }

echo json_encode([
  'ok'=>true, 'location_name'=>$location, 'score'=>$score, 'level'=>$level,
  'known_indicators'=>$known, 'total_indicators'=>count($fields),
  'method'=>'Transparent weighted heuristic; not a trained or validated ML model.',
  'ml_service'=>$ml
]);
