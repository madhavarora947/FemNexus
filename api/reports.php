<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json; charset=utf-8');
if (!$conn || $conn->connect_errno) { http_response_code(500); echo json_encode(['ok'=>false,'error'=>'Database unavailable']); exit; }
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'POST') {
    if (!current_user()) { http_response_code(401); echo json_encode(['ok'=>false,'error'=>'Please log in to report an issue.']); exit; }
    verify_csrf();
    $location = trim((string)($_POST['location_name'] ?? ''));
    $type = trim((string)($_POST['hazard_type'] ?? 'other'));
    $description = trim((string)($_POST['description'] ?? ''));
    $allowed = ['pothole','waterlogging','signal','lighting','cctv','footpath','public_space','other'];
    if ($location === '' || mb_strlen($location) > 150 || !in_array($type, $allowed, true) || mb_strlen($description) > 1000) {
        http_response_code(422); echo json_encode(['ok'=>false,'error'=>'Please check the location, hazard type, and description.']); exit;
    }
    $attachmentPath = null;
    if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] !== UPLOAD_ERR_NO_FILE) {
        $f = $_FILES['attachment'];
        if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 5 * 1024 * 1024) { http_response_code(422); echo json_encode(['ok'=>false,'error'=>'Upload failed or file exceeds 5 MB.']); exit; }
        $finfo = new finfo(FILEINFO_MIME_TYPE); $mime = $finfo->file($f['tmp_name']);
        $exts = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','application/pdf'=>'pdf'];
        if (!isset($exts[$mime])) { http_response_code(422); echo json_encode(['ok'=>false,'error'=>'Only JPG, PNG, WEBP and PDF files are allowed.']); exit; }
        $uploadDir = __DIR__ . '/../uploads/reports';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) { http_response_code(500); echo json_encode(['ok'=>false,'error'=>'Could not create upload directory.']); exit; }
        $filename = bin2hex(random_bytes(16)) . '.' . $exts[$mime];
        if (!move_uploaded_file($f['tmp_name'], $uploadDir . '/' . $filename)) { http_response_code(500); echo json_encode(['ok'=>false,'error'=>'Could not store attachment.']); exit; }
        $attachmentPath = 'uploads/reports/' . $filename;
    }
    $status = 'unverified';
    $stmt = $conn->prepare('INSERT INTO hazard_reports (location_name, hazard_type, description, status, attachment_path) VALUES (?, ?, ?, ?, ?)');
    if (!$stmt) { http_response_code(500); echo json_encode(['ok'=>false,'error'=>'Database migration required: run database/femnexus_features_migration.sql']); exit; }
    $stmt->bind_param('sssss', $location, $type, $description, $status, $attachmentPath);
    if (!$stmt->execute()) { http_response_code(500); echo json_encode(['ok'=>false,'error'=>'Could not save report']); exit; }
    echo json_encode(['ok'=>true,'message'=>'Report submitted and marked pending verification.','id'=>$stmt->insert_id]); exit;
}
if ($method !== 'GET') { http_response_code(405); echo json_encode(['ok'=>false,'error'=>'Method not allowed']); exit; }
$result = $conn->query('SELECT id, location_name, hazard_type, description, status, attachment_path, created_at FROM hazard_reports ORDER BY created_at DESC LIMIT 20');
if (!$result) { http_response_code(500); echo json_encode(['ok'=>false,'error'=>'Could not load reports. Run the FemNexus feature migration.']); exit; }
$rows = []; while ($row = $result->fetch_assoc()) { $rows[] = $row; }
echo json_encode(['ok'=>true,'reports'=>$rows]);
