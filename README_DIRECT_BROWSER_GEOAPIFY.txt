SAFEROUTE DIRECT BROWSER GEOAPIFY REQUEST

This version changes the request path:
- The browser sends GET requests directly to https://api.geoapify.com/v2/places.
- PHP is no longer involved in emergency-service retrieval.
- Three category requests run in parallel: hospitals, police, fire stations.
- Each request has a 10-second timeout.
- The page shows the actual HTTP/CORS/API error for any failed category.
- Facilities are displayed only in the table below the map; no service markers are drawn.
- Safety cards refresh after responses are processed.
- No database import is required.

Install:
1. Back up C:\xampp\htdocs\SafeRoute.
2. Extract this ZIP to C:\xampp\htdocs\ and replace the SafeRoute folder.
3. Keep the database unchanged.
4. Start Apache/MySQL and press Ctrl+F5.

Important:
Direct browser requests require Geoapify to permit CORS for your localhost origin. If the browser blocks CORS, the UI will now show that exact failure rather than remaining pending. The API key is visible in browser source and was exposed in this conversation; rotate it before public deployment. Replace the key in assets/js/app.js with the new key after regenerating it.
