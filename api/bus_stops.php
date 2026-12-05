<?php
// FeMnexus bus-stop lookup using the OpenStreetMap main map API (not Overpass).
// This is a small, route-sized bbox request. No .htaccess or API key is required.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function bus_reply($status, $data) {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    bus_reply(405, ['ok' => false, 'error' => 'Use POST to request bus stops.']);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) {
    bus_reply(400, ['ok' => false, 'error' => 'Invalid route bounds.']);
}

$south = filter_var($input['south'] ?? null, FILTER_VALIDATE_FLOAT);
$west  = filter_var($input['west'] ?? null, FILTER_VALIDATE_FLOAT);
$north = filter_var($input['north'] ?? null, FILTER_VALIDATE_FLOAT);
$east  = filter_var($input['east'] ?? null, FILTER_VALIDATE_FLOAT);

if ($south === false || $west === false || $north === false || $east === false ||
    $south < -90 || $north > 90 || $west < -180 || $east > 180 ||
    $south >= $north || $west >= $east) {
    bus_reply(422, ['ok' => false, 'error' => 'Invalid map bounds. Please calculate the route again.']);
}

// OSM main API map endpoint has a small bounding-box limit. Keep requests local.
$height = $north - $south;
$width = $east - $west;
if ($height > 0.24 || $width > 0.24) {
    bus_reply(422, ['ok' => false, 'error' => 'This route covers too large an area for one safe map-data request. Please use a shorter route or zoom into the route area.']);
}

$cacheDir = __DIR__ . '/../cache';
if (!is_dir($cacheDir)) @mkdir($cacheDir, 0755, true);
$key = hash('sha256', implode(',', array_map(
    fn($v) => number_format((float)$v, 4, '.', ''),
    [$south, $west, $north, $east]
)));
$cacheFile = $cacheDir . '/bus_stops_osmapi_' . $key . '.json';

if (is_file($cacheFile) && (time() - filemtime($cacheFile)) < 3600) {
    $cached = file_get_contents($cacheFile);
    if ($cached !== false) { echo $cached; exit; }
}

$bbox = implode(',', [$west, $south, $east, $north]);
$url = 'https://api.openstreetmap.org/api/0.6/map?bbox=' . rawurlencode($bbox);
$body = false;
$status = 0;
$networkError = '';

if (function_exists('curl_init')) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 22,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
        CURLOPT_USERAGENT => 'FeMnexus/1.0 (local Chandigarh-Mohali route planner)'
    ]);
    $body = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($body === false) $networkError = curl_error($ch);
    curl_close($ch);
} else {
    $ctx = stream_context_create(['http' => [
        'method' => 'GET',
        'header' => "Accept: application/json\r\nUser-Agent: FeMnexus/1.0\r\n",
        'timeout' => 22,
        'ignore_errors' => true
    ]]);
    $body = @file_get_contents($url, false, $ctx);
    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
        $status = (int)$m[1];
    }
}

if ($body === false || $status < 200 || $status >= 300) {
    $message = $networkError
        ? 'Could not reach the OpenStreetMap map-data API: ' . $networkError
        : 'OpenStreetMap map-data API returned HTTP ' . ($status ?: 'no response') . '. Please retry shortly.';
    bus_reply(503, ['ok' => false, 'error' => $message]);
}

$data = json_decode($body, true);
if (!is_array($data) || !isset($data['elements']) || !is_array($data['elements'])) {
    bus_reply(502, ['ok' => false, 'error' => 'OpenStreetMap returned data in an unexpected format.']);
}

// Index all returned node coordinates so tagged platform ways can be represented by a centre point.
$nodeCoords = [];
foreach ($data['elements'] as $el) {
    if (($el['type'] ?? '') === 'node' && isset($el['id'], $el['lat'], $el['lon'])) {
        $nodeCoords[(string)$el['id']] = [(float)$el['lat'], (float)$el['lon']];
    }
}

$stops = [];
$seen = [];
foreach ($data['elements'] as $el) {
    $type = $el['type'] ?? '';
    $tags = $el['tags'] ?? [];
    if (!is_array($tags)) continue;

    $isStopNode = $type === 'node' && (
        ($tags['highway'] ?? '') === 'bus_stop' ||
        (($tags['public_transport'] ?? '') === 'platform' &&
         (($tags['bus'] ?? '') === 'yes' || !isset($tags['bus'])))
    );

    $isStopWay = $type === 'way' && (
        ($tags['highway'] ?? '') === 'bus_stop' ||
        (($tags['public_transport'] ?? '') === 'platform' &&
         (($tags['bus'] ?? '') === 'yes' || !isset($tags['bus'])))
    );

    if (!$isStopNode && !$isStopWay) continue;

    $lat = null;
    $lon = null;
    if ($isStopNode) {
        $lat = (float)$el['lat'];
        $lon = (float)$el['lon'];
    } elseif (!empty($el['nodes']) && is_array($el['nodes'])) {
        $sumLat = 0.0; $sumLon = 0.0; $count = 0;
        foreach ($el['nodes'] as $nodeId) {
            $coord = $nodeCoords[(string)$nodeId] ?? null;
            if ($coord) { $sumLat += $coord[0]; $sumLon += $coord[1]; $count++; }
        }
        if ($count) { $lat = $sumLat / $count; $lon = $sumLon / $count; }
    }

    if ($lat === null || $lon === null) continue;
    $dedupe = number_format($lat, 6, '.', '') . ',' . number_format($lon, 6, '.', '');
    if (isset($seen[$dedupe])) continue;
    $seen[$dedupe] = true;

    $stops[] = [
        'id' => $el['id'] ?? null,
        'type' => $type,
        'lat' => $lat,
        'lon' => $lon,
        'tags' => $tags
    ];
}

$result = json_encode([
    'ok' => true,
    'elements' => $stops,
    'count' => count($stops),
    'source' => 'OpenStreetMap API'
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

if ($result === false) {
    bus_reply(500, ['ok' => false, 'error' => 'Could not format the bus-stop results.']);
}
@file_put_contents($cacheFile, $result, LOCK_EX);
echo $result;
