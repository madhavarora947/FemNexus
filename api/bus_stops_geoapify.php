<?php
/**
 * FeMnexus - Live bus-stop lookup using Geoapify Places API.
 * Searches public_transport.bus features in a buffered route bounding box.
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function bus_reply($status, $body) {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    bus_reply(405, ['success' => false, 'error' => 'POST request required.']);
}

$input = json_decode(file_get_contents('php://input'), true);
$route = $input['route'] ?? null;
if (!is_array($route) || count($route) < 2) {
    bus_reply(400, ['success' => false, 'error' => 'Route coordinates are missing.']);
}

$points = [];
foreach ($route as $p) {
    if (!is_array($p) || count($p) < 2 || !is_numeric($p[0]) || !is_numeric($p[1])) continue;
    $lon = (float)$p[0];
    $lat = (float)$p[1];
    if ($lon >= 70 && $lon <= 90 && $lat >= 20 && $lat <= 40) $points[] = [$lon, $lat];
}
if (count($points) < 2) {
    bus_reply(400, ['success' => false, 'error' => 'Invalid Chandigarh-Mohali route coordinates.']);
}

$minLon = min(array_column($points, 0));
$maxLon = max(array_column($points, 0));
$minLat = min(array_column($points, 1));
$maxLat = max(array_column($points, 1));

$midLat = ($minLat + $maxLat) / 2;
$latPad = 3000 / 111320; // 3 km corridor buffer
$lonPad = 3000 / (111320 * max(0.75, cos(deg2rad($midLat))));
$west = $minLon - $lonPad;
$east = $maxLon + $lonPad;
$south = $minLat - $latPad;
$north = $maxLat + $latPad;

// Reuse the Geoapify key already configured for FeMnexus emergency-service lookup.
$apiKey = '3def5057d0434d1d9af15a9c724fe8f5';

$cacheDir = dirname(__DIR__) . '/cache';
if (!is_dir($cacheDir)) @mkdir($cacheDir, 0755, true);
$cacheKey = 'geoapify_bus_' . md5(implode(',', array_map(function($v) {
    return number_format($v, 4, '.', '');
}, [$west, $south, $east, $north])));
$cacheFile = $cacheDir . '/' . $cacheKey . '.json';
$cacheTtl = 20 * 60;

if (is_file($cacheFile) && (time() - filemtime($cacheFile) < $cacheTtl)) {
    $cached = json_decode(file_get_contents($cacheFile), true);
    if (is_array($cached) && isset($cached['features'])) {
        bus_reply(200, $cached);
    }
}

$all = [];
$seen = [];
$limit = 500;
$maxPages = 5;

for ($page = 0; $page < $maxPages; $page++) {
    $query = http_build_query([
        'categories' => 'public_transport.bus',
        'filter' => "rect:$west,$south,$east,$north",
        'limit' => $limit,
        'offset' => $page * $limit,
        'lang' => 'en',
        'apiKey' => $apiKey
    ]);

    $url = 'https://api.geoapify.com/v2/places?' . $query;
    $response = false;
    $httpCode = 0;
    $errorMessage = '';

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 22,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2
        ]);
        $response = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($response === false) $errorMessage = curl_error($ch);
        curl_close($ch);
    } else {
        $context = stream_context_create([
            'http' => ['method' => 'GET', 'timeout' => 22, 'header' => "Accept: application/json\r\n"],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]
        ]);
        $response = @file_get_contents($url, false, $context);
        if ($response !== false && isset($http_response_header[0]) &&
            preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) $httpCode = (int)$m[1];
        if ($response === false) {
            $last = error_get_last();
            $errorMessage = $last['message'] ?? 'Network request failed';
        }
    }

    if ($response === false || $httpCode < 200 || $httpCode >= 300) {
        $detail = $response === false ? $errorMessage : ('Geoapify HTTP ' . $httpCode . ': ' . substr((string)$response, 0, 250));
        bus_reply(502, ['success' => false, 'error' => 'Geoapify bus-stop lookup failed. ' . $detail]);
    }

    $data = json_decode($response, true);
    if (!is_array($data) || !isset($data['features']) || !is_array($data['features'])) {
        bus_reply(502, ['success' => false, 'error' => 'Geoapify returned an invalid Places API response.']);
    }

    foreach ($data['features'] as $feature) {
        $props = $feature['properties'] ?? [];
        $coords = $feature['geometry']['coordinates'] ?? [];
        $lat = $props['lat'] ?? ($coords[1] ?? null);
        $lon = $props['lon'] ?? ($coords[0] ?? null);
        if (!is_numeric($lat) || !is_numeric($lon)) continue;
        $id = (string)($props['place_id'] ?? (round((float)$lat, 6) . ',' . round((float)$lon, 6)));
        if (isset($seen[$id])) continue;
        $seen[$id] = true;
        $all[] = $feature;
    }

    if (count($data['features']) < $limit) break;
}

$result = [
    'success' => true,
    'source' => 'Geoapify Places API',
    'category' => 'public_transport.bus',
    'total' => count($all),
    'features' => $all,
    'cached' => false
];

if (is_dir($cacheDir)) @file_put_contents($cacheFile, json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
bus_reply(200, $result);
?>
