SafeRoute emergency-services loading fix

What changed
- Emergency-service locations are not added to the Leaflet map. They remain in the table below the route map.
- The browser now makes one same-origin request to api/route_facilities.php for hospitals, police stations and fire stations together.
- The PHP endpoint contacts OpenStreetMap Overpass servers server-side, which avoids browser CORS failures and reduces three separate browser requests to one combined request.
- Valid results are cached in the browser for 12 hours per route bounding box. Use Refresh facility data to bypass that cache.
- The safety evidence refreshes after the facility request completes. It only calculates the emergency coverage component when all three categories have a successful response. Missing data is never converted to zero or treated as evidence that no facility exists.

Install
1. Back up C:\xampp\htdocs\SafeRoute.
2. Extract this complete ZIP and replace the SafeRoute folder.
3. Keep the existing MySQL database; no SQL import is required.
4. Start Apache in XAMPP and open http://localhost/SafeRoute/.
5. Press Ctrl+F5, calculate a route and select it. Results appear in the table below the map.

Important
- The new PHP endpoint requires Apache/PHP to have outbound internet access. It uses PHP cURL when available and PHP URL streams as a fallback.
- If all Overpass servers are unavailable, the page reports the error instead of fabricating service listings or a safety score.
- OpenStreetMap data is community-maintained and may be incomplete or outdated. The 5 km route corridor filter remains in place.
