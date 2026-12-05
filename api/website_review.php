<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function review_reply($status, $data) { http_response_code($status); echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') review_reply(405, ['ok'=>false,'error'=>'Use POST to submit feedback.']);
$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) review_reply(400, ['ok'=>false,'error'=>'Invalid feedback request.']);
$rating = filter_var($input['rating'] ?? null, FILTER_VALIDATE_INT);
$message = trim((string)($input['message'] ?? ''));
if ($rating === false || $rating < 1 || $rating > 5) review_reply(422, ['ok'=>false,'error'=>'Please select a smile rating.']);
if (mb_strlen($message, 'UTF-8') > 300) review_reply(422, ['ok'=>false,'error'=>'Feedback must be 300 characters or fewer.']);
require_once __DIR__ . '/../config/db.php';
if (!isset($conn) || !$conn || $conn->connect_errno) review_reply(503, ['ok'=>false,'error'=>'Feedback storage is unavailable. Please check the FeMnexus database connection.']);
$stmt = $conn->prepare('INSERT INTO website_reviews (rating, message) VALUES (?, ?)');
if (!$stmt) review_reply(500, ['ok'=>false,'error'=>'Could not prepare feedback storage.']);
$stmt->bind_param('is', $rating, $message);
if (!$stmt->execute()) { $stmt->close(); review_reply(500, ['ok'=>false,'error'=>'Feedback could not be saved. Please try again.']); }
$stmt->close();
review_reply(200, ['ok'=>true,'message'=>'Thank you for your feedback.']);
