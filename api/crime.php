<?php
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json; charset=utf-8');

if (!$conn || $conn->connect_errno) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>'Database unavailable']);
    exit;
}

$result = $conn->query(
    "SELECT financial_year, published_total_cases, sum_of_category_values, reconciles, source_table
     FROM crime_annual_totals ORDER BY financial_year"
);
if (!$result) {
    http_response_code(500);
    echo json_encode(['ok'=>false,'error'=>'Crime tables are not installed. Import database/crime_data_setup.sql in phpMyAdmin.']);
    exit;
}
$years = $result->fetch_all(MYSQLI_ASSOC);
if (!$years) {
    echo json_encode(['ok'=>true,'geographic_level'=>'Chandigarh city / UT aggregate','years'=>[],'latest_year'=>null,'latest_total'=>null,
      'note'=>'No annual crime records are available. This is not evidence of zero crime.']);
    exit;
}
$latest = $years[count($years)-1];
$categories = [];
$stmt = $conn->prepare("SELECT crime_category, cases_as_published, cases_numeric, source_table
                        FROM crime_annual_category WHERE financial_year = ? ORDER BY crime_category");
$stmt->bind_param('s', $latest['financial_year']);
$stmt->execute();
$categories = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

echo json_encode([
  'ok'=>true,
  'geographic_level'=>'Chandigarh city / UT aggregate',
  'years'=>$years,
  'latest_year'=>$latest['financial_year'],
  'latest_total'=>(int)$latest['published_total_cases'],
  'latest_categories'=>$categories,
  'note'=>'These figures cover Chandigarh city/UT as a whole. They are not sector-wise counts and must not be assigned to the selected map area or used as a sector-specific crime score.'
]);
