SAFEROUTE GEOAPIFY ROUTE-CORRIDOR FIX

What changed:
- Replaced four sequential Geoapify circle searches with ONE Geoapify Places API request.
- Uses the same PHP file_get_contents() request approach used by the user's working earthquake.php.
- Queries the bounding rectangle around all route alternatives in one request.
- Returns hospitals, police stations and fire stations.
- Existing browser code calculates the exact distance from each returned facility to each route and displays only facilities within 5 km of the selected route.
- Emergency accessibility coverage is calculated per route from the fetched facility coordinates.
- No emergency-service markers are drawn on the map; results remain in the table below the map.
- No database or SQL changes.

Install:
1. Back up C:\xampp\htdocs\SafeRoute.
2. Extract this ZIP so the folder is C:\xampp\htdocs\SafeRoute.
3. Keep your existing database; do not import SQL.
4. Start Apache/MySQL and hard refresh with Ctrl+F5.

Important:
- Geoapify must accept the API key and XAMPP must have outbound HTTPS access.
- The key supplied in earthquake.php was exposed in this conversation. Regenerate it in Geoapify and replace $apiKey in api/route_facilities.php before public deployment.
- Geoapify data coverage can be incomplete; this cannot guarantee every real facility is listed.
- This change performs one request, not multiple sequential requests. It does not fabricate facilities or scores.
