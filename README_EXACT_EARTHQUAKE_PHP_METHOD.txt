SAFEROUTE - EXACT EARTHQUAKE.PHP GEOAPIFY METHOD

This implementation is based on the uploaded earthquake.php source:
- Uses the same Geoapify Places API URL structure.
- Uses PHP @file_get_contents($url) with the default PHP stream; no cURL or custom SSL context.
- Makes one request per category: healthcare.hospital, service.police, service.fire_station.
- Uses the route centre as lat/lon, circle radius 20 km, proximity bias, limit 100.
- Browser filters returned coordinates to within 5 km of the selected route.
- The API returns separate success/failure status for each category.
- No Overpass, no provider fallback, no map markers, no database changes.

Install:
1. Back up C:\xampp\htdocs\SafeRoute.
2. Extract ZIP into C:\xampp\htdocs\ so folder is C:\xampp\htdocs\SafeRoute.
3. Keep existing database; no SQL import.
4. Start Apache and MySQL; press Ctrl+F5.

Security: The Geoapify key from earthquake.php was exposed in the conversation. Regenerate it and replace $geoapifyKey before public deployment.
Data coverage: Geoapify results can be incomplete; no facility is fabricated.
