<?php
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json; charset=utf-8');
if (!$conn || $conn->connect_errno) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>'Database unavailable']);
    exit;
}
$area = trim((string)($_GET['area'] ?? ''));
if ($area === '' || mb_strlen($area) > 100) {
    http_response_code(422);
    echo json_encode(['ok'=>false,'error'=>'A valid area name is required.']);
    exit;
}
$sql = "SELECT COUNT(*) AS candidate_count,
               SUM(CASE WHEN LOWER(COALESCE(route_risk_eligible,''))='yes' THEN 1 ELSE 0 END) AS flagged_eligible_count,
               SUM(CASE WHEN LOWER(COALESCE(location_verification_status,'')) IN ('reviewed_article_evidence','web_article_checked') THEN 1 ELSE 0 END) AS reviewed_count
        FROM news_incidents
        WHERE (
          LOWER(TRIM(COALESCE(actual_incident_sector,''))) = LOWER(?)
          OR LOWER(TRIM(COALESCE(sector,''))) = LOWER(?)
          OR LOWER(TRIM(COALESCE(actual_incident_locality,''))) = LOWER(?)
        )
        AND (
          LOWER(COALESCE(route_risk_use,'')) LIKE '%sector_area_level%'
          OR LOWER(COALESCE(route_risk_use,'')) LIKE '%phase_area_level%'
          OR LOWER(COALESCE(route_risk_use,'')) LIKE '%locality_area_level%'
          OR LOWER(COALESCE(route_risk_use,'')) LIKE '%eligible_after_splitting%'
          OR LOWER(COALESCE(route_risk_use,'')) LIKE '%eligible_at_village_or_area_level%'
        )";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>'News incident table is not installed. Import database/news_incidents_setup.sql.']);
    exit;
}
$stmt->bind_param('sss',$area,$area,$area);
$stmt->execute();
$row=$stmt->get_result()->fetch_assoc() ?: [];
echo json_encode([
  'ok'=>true,
  'area'=>$area,
  'area_level_candidate_records'=>(int)($row['candidate_count'] ?? 0),
  'reviewed_source_records'=>(int)($row['reviewed_count'] ?? 0),
  'route_eligible_flag_yes'=>(int)($row['flagged_eligible_count'] ?? 0),
  'status'=>'REVIEW_CANDIDATES_NOT_VERIFIED_POINT_EVENTS',
  'note'=>'These are area-level news/incident review candidates from the 1,516-record source. They are not verified point locations, complete crime totals, or a validated risk score. They are stored in MySQL and reported separately; they are not added to the numeric risk score until event, date, geography, and duplicate checks are complete.'
]);
