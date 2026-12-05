<?php
/*
 * FeMnexus emergency services.
 * This deliberately uses the same Geoapify method as earthquake.php:
 * build a Places URL and call @file_get_contents($url) with PHP's default stream.
 * No cURL, no custom SSL context, no Overpass, no alternate provider.
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
@set_time_limit(30);

$geoapifyKey = "12e3bc5117084ec6808b3e7e5744d135"; // Regenerate before public deployment.

$input = json_decode(file_get_contents("php://input"), true);
$routePoints = $input["points"] ?? [];

if (!is_array($routePoints) || count($routePoints) < 2) {
    http_response_code(400);
    echo json_encode(["ok"=>false, "error"=>"FeMnexus did not send selected route coordinates."]);
    exit;
}

$validPoints = [];
foreach ($routePoints as $point) {
    if (!is_array($point) || count($point) < 2 || !is_numeric($point[0]) || !is_numeric($point[1])) continue;
    $pointLon = (float)$point[0];
    $pointLat = (float)$point[1];
    if ($pointLon >= -180 && $pointLon <= 180 && $pointLat >= -90 && $pointLat <= 90) {
        $validPoints[] = [$pointLon, $pointLat];
    }
}
if (count($validPoints) < 2) {
    http_response_code(400);
    echo json_encode(["ok"=>false, "error"=>"Selected route coordinates are invalid."]);
    exit;
}

/* Route centre is used like the location lat/lon in earthquake.php. */
$sumLon = 0; $sumLat = 0;
foreach ($validPoints as $point) { $sumLon += $point[0]; $sumLat += $point[1]; }
$centerLon = $sumLon / count($validPoints);
$centerLat = $sumLat / count($validPoints);

/* Same URL construction and file_get_contents call as earthquake.php. */
function getFeMnexusPlaces($lat, $lon, $category, $apiKey) {
    $url =
        "https://api.geoapify.com/v2/places?" .
        "categories=".$category .
        "&filter=circle:$lon,$lat,20000" .
        "&bias=proximity:$lon,$lat" .
        "&limit=100" .
        "&apiKey=".$apiKey;

    $response = @file_get_contents($url);
    if (!$response) {
        return ["ok"=>false, "places"=>[], "error"=>"Geoapify request failed for ".$category];
    }

    $json = json_decode($response, true);
    if (!is_array($json) || !isset($json["features"]) || !is_array($json["features"])) {
        return ["ok"=>false, "places"=>[], "error"=>"Geoapify returned an invalid response for ".$category];
    }

    $places = [];
    foreach ($json["features"] as $item) {
        $properties = $item["properties"] ?? [];
        $placeLat = $properties["lat"] ?? null;
        $placeLon = $properties["lon"] ?? null;
        if (!is_numeric($placeLat) || !is_numeric($placeLon)) continue;

        $places[] = [
            "type"=>"geoapify",
            "id"=>(string)($properties["place_id"] ?? ($category.":".$placeLon.":".$placeLat)),
            "lat"=>(float)$placeLat,
            "lon"=>(float)$placeLon,
            "tags"=>[
                "amenity"=>$category === "healthcare.hospital" ? "hospital" : ($category === "service.police" ? "police" : "fire_station"),
                "name"=>$properties["name"] ?? "Unknown",
                "addr:full"=>$properties["formatted"] ?? "",
                "phone"=>$properties["datasource"]["raw"]["phone"] ?? ""
            ]
        ];
    }
    return ["ok"=>true, "places"=>$places, "error"=>null];
}

$categoryMap = [
    "hospital"=>"healthcare.hospital",
    "police"=>"service.police",
    "fire_station"=>"service.fire_station"
];

$elements = [];
$categoryStatus = [];
$categoryErrors = [];
foreach ($categoryMap as $key=>$geoCategory) {
    $result = getFeMnexusPlaces($centerLat, $centerLon, $geoCategory, $geoapifyKey);
    $categoryStatus[$key] = $result["ok"];
    if (!$result["ok"]) $categoryErrors[$key] = $result["error"];
    foreach ($result["places"] as $place) $elements[] = $place;
}

if (!in_array(true, $categoryStatus, true)) {
    http_response_code(502);
    echo json_encode([
        "ok"=>false,
        "error"=>"All Geoapify category requests failed.",
        "category_status"=>$categoryStatus,
        "category_errors"=>$categoryErrors
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    "ok"=>true,
    "elements"=>$elements,
    "category_status"=>$categoryStatus,
    "category_errors"=>$categoryErrors,
    "source"=>"Geoapify Places API",
    "returned_count"=>count($elements),
    "note"=>"Geoapify place data may be incomplete. Results are filtered by FeMnexus to within 5 km of the selected route."
], JSON_UNESCAPED_UNICODE);
