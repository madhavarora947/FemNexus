SAFEROUTE EMERGENCY FACILITIES CONNECTIVITY FIX

WHAT CHANGED
- Emergency services remain table-only; no service markers are added to the route map.
- The PHP API now tries multiple Overpass transports: cURL POST, cURL GET, and PHP HTTPS-stream GET.
- It uses three independent Overpass endpoints in sequence.
- Valid returned facility records are retained even if Overpass adds a warning remark.
- Successful route-bounding-box results are cached on the PHP server for 12 hours.
- If all providers fail, the API returns transport diagnostics and the page displays them instead of only saying that services are unavailable.
- Safety evidence refreshes when facility results are successfully loaded. Missing data is never counted as zero.

INSTALL
1. Back up C:\xampp\htdocs\SafeRoute.
2. Extract this ZIP and replace the SafeRoute folder in C:\xampp\htdocs\.
3. Keep the existing MySQL database. No SQL import is required.
4. Start Apache in XAMPP, open http://localhost/SafeRoute/ and press Ctrl+F5.
5. Select a route and wait for the facility table to update.

IMPORTANT RUNTIME REQUIREMENTS
The first lookup still requires the PC running XAMPP to have internet access and PHP outbound HTTPS enabled. In php.ini, verify that extension=curl is enabled (if available), allow_url_fopen=On, and PHP/OpenSSL CA certificates are configured. Restart Apache after php.ini changes. Later lookups for the same route use the 12-hour server cache.

This package does not invent or hard-code emergency-service locations. If all external providers are unreachable from the user's PC/network, the diagnostic details will now identify the connection failure. No external API can guarantee live data while the PC has no outbound internet connection.

VALIDATION PERFORMED
- PHP syntax check passed for api/route_facilities.php.
- JavaScript syntax check passed for assets/js/app.js.
- ZIP archive integrity checked after packaging.
- Live XAMPP/network request was not available in the build environment; perform the browser test after installation.
