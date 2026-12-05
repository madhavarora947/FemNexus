SAFEROUTE - DIRECT PHP GEOAPIFY FIX

This version now follows the uploaded earthquake.php request pattern:
- PHP file_get_contents() requests to api.geoapify.com/v2/places
- one explicit query each for healthcare.hospital, service.police, service.fire_station
- each query uses the route's buffered rectangle and proximity bias
- returns category-by-category HTTP status and result counts for troubleshooting
- selected route coordinates are posted directly, avoiding the previous route-array payload ambiguity
- the browser has a 35-second hard timeout and displays actual per-category error details
- no emergency markers on the map; results remain in the table below it
- route safety evidence refreshes after successful retrieval

Install:
1. Back up C:\xampp\htdocs\SafeRoute.
2. Extract this ZIP to C:\xampp\htdocs\SafeRoute.
3. Keep the existing database; no SQL import.
4. Start Apache and MySQL; Ctrl+F5.

Security:
The Geoapify key from the supplied earthquake.php was reused for local testing. It was exposed in this conversation. Regenerate it and replace $apiKey in api/route_facilities.php before public deployment.

Data limitations:
Geoapify is a community/place database. Results may be incomplete or not reflect current operation. The app does not invent missing facilities.
