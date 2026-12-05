
<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

function reply($status, $data) {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    reply(405, [
        'success' => false,
        'error' => 'POST request required.'
    ]);
}

$input = json_decode(file_get_contents('php://input'), true);
$route = $input['route'] ?? null;

if (!is_array($route) || count($route) < 2) {
    reply(400, [
        'success' => false,
        'error' => 'Route coordinates missing.'
    ]);
}

$points = [];

foreach ($route as $point) {
    if (
        !is_array($point) ||
        count($point) < 2 ||
        !is_numeric($point[0]) ||
        !is_numeric($point[1])
    ) {
        continue;
    }

    $lon = (float)$point[0];
    $lat = (float)$point[1];

    if (
        $lon >= -180 && $lon <= 180 &&
        $lat >= -90 && $lat <= 90
    ) {
        $points[] = [$lon, $lat];
    }
}

if (count($points) < 2) {
    reply(400, [
        'success' => false,
        'error' => 'Invalid route coordinates.'
    ]);
}

$minLon = min(array_column($points, 0));
$maxLon = max(array_column($points, 0));

$minLat = min(array_column($points, 1));
$maxLat = max(array_column($points, 1));

$centreLon = ($minLon + $maxLon) / 2;
$centreLat = ($minLat + $maxLat) / 2;

$radius = 20000;

/*
 * Use the same Geoapify API key from your working
 * earthquake.php file.
 */
$apiKey = '3def5057d0434d1d9af15a9c724fe8f5';

$url = 'https://api.geoapify.com/v2/places?' .
    http_build_query([
        'categories' =>
            'healthcare.hospital,service.police,service.fire_station',

        'filter' =>
            "circle:$centreLon,$centreLat,$radius",

        'bias' =>
            "proximity:$centreLon,$centreLat",

        'limit' => 500,
        'lang' => 'en',
        'apiKey' => $apiKey
    ]);

$context = stream_context_create([
    'http' => [
        'method' => 'GET',
        'timeout' => 12,
        'header' => "Accept: application/json\r\n"
    ],
    'ssl' => [
        'verify_peer' => true,
        'verify_peer_name' => true
    ]
]);

$response = @file_get_contents(
    $url,
    false,
    $context
);

if ($response === false) {
    $error = error_get_last();

    reply(502, [
        'success' => false,
        'error' =>
            'Could not connect to Geoapify: ' .
            ($error['message'] ?? 'Network error')
    ]);
}

$data = json_decode($response, true);

if (
    !is_array($data) ||
    !isset($data['features']) ||
    !is_array($data['features'])
) {
    reply(502, [
        'success' => false,
        'error' => 'Invalid response received from Geoapify.'
    ]);
}

reply(200, [
    'success' => true,
    'features' => $data['features'],
    'total' => count($data['features'])
]);

?>
