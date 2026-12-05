<?php
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json; charset=utf-8');
if (!$conn || $conn->connect_errno) { http_response_code(500); echo json_encode(['ok'=>false,'error'=>'Database unavailable']); exit; }
$reports = (int)($conn->query("SELECT COUNT(*) AS n FROM hazard_reports")->fetch_assoc()['n'] ?? 0);
$facilities = (int)($conn->query("SELECT COUNT(*) AS n FROM facilities")->fetch_assoc()['n'] ?? 0);
$risks = (int)($conn->query("SELECT COUNT(*) AS n FROM risk_assessments")->fetch_assoc()['n'] ?? 0);
echo json_encode(['ok'=>true,'reports'=>$reports,'facilities'=>$facilities,'risk_checks'=>$risks]);
