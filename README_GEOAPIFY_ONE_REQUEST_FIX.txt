SAFEROUTE - GEOAPIFY ONE-REQUEST FIX

This update copies the successful pattern from your earthquake.php:
- GET https://api.geoapify.com/v2/places
- categories + filter=circle + bias=proximity + limit + apiKey
- PHP file_get_contents() rather than multiple requests
- ONE combined request for hospitals, police stations and fire stations
- route midpoint as centre, 10 km API search radius; browser then filters facilities to within 5 km of the actual selected route
- 8-second PHP stream timeout and 12-second browser timeout; no indefinite loading state
- results stay in the table below the map; no facility map markers
- no SQL import/database changes

Install:
1. Back up C:\xampp\htdocs\SafeRoute.
2. Extract ZIP to C:\xampp\htdocs\ so the folder is C:\xampp\htdocs\SafeRoute.
3. Keep your existing database.
4. Start Apache and MySQL, then Ctrl+F5.

If the API key/quota or HTTPS is the issue, the table now shows an error within the timeout instead of spinning forever. Geoapify data coverage is not guaranteed complete.
The key from the uploaded earthquake.php was exposed in this conversation; regenerate it and replace $apiKey in api/route_facilities.php before public deployment.
