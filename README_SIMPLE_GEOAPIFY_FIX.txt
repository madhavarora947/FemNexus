SAFEROUTE SIMPLE GEOAPIFY FIX

ONE provider: Geoapify Places API.
ONE PHP endpoint: api/route_facilities.php.
ONE combined GET request from PHP using file_get_contents(), matching earthquake.php.
No Overpass, no fallback provider, no map markers, no database changes.

Important code fix:
The browser timeout previously ended as soon as response headers arrived, before the JSON response body was fully read. The timeout now covers BOTH the fetch and response.json(), so it cannot remain stuck indefinitely waiting for a body.

Install:
1. Back up C:\xampp\htdocs\SafeRoute.
2. Extract this ZIP to C:\xampp\htdocs\ and replace SafeRoute.
3. Keep the database; do not import SQL.
4. Start Apache/MySQL.
5. Press Ctrl+F5 and calculate/select a route.

If the API still fails, the status now identifies whether the PHP endpoint returned invalid JSON or an HTTP/API error. Test endpoint by opening:
http://localhost/SafeRoute/api/route_facilities.php
A 400 response saying route coordinates are missing is expected when opened directly without a POST body; a PHP warning/fatal error is not.
