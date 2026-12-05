SAFEROUTE - AUTOMATIC EMERGENCY FACILITY LOADING

What changed
1. When a route is calculated and selected, SafeRoute automatically searches for hospitals, police stations, and fire stations around that selected route.
2. All three categories are enabled by default and their results appear as each category finishes loading.
3. The category checkboxes now show/hide already-loaded results. Switching categories does not trigger another network request when that category has already loaded.
4. If a category has not loaded or previously failed, enabling it retries that category. The Refresh facility data button retries all enabled categories.
5. If the selected route changes while a facility request is still running, a response for the old route is not mixed into the new route's results or safety calculation.
6. Emergency-accessibility coverage is included only after all three categories have returned a valid live or cached response. A failed category is not treated as zero facilities or as proof that no facility exists.

Data limitations
- Facility locations come from OpenStreetMap community mapping and may be incomplete or outdated.
- A network outage, Overpass rate limit, or unavailable mirror can still prevent a live lookup. The application reports this rather than inventing facilities.
- Facilities displayed are filtered to within 5 km of the selected route.

Install
1. Back up your existing C:\\xampp\\htdocs\\SafeRoute folder.
2. Extract this ZIP and copy the SafeRoute folder into C:\\xampp\\htdocs\\, replacing project files when prompted.
3. Keep your existing MySQL database. No SQL import is required for this change.
4. Open the app and press Ctrl+F5 to clear the old JavaScript/PHP page cache.
5. Calculate a route. Facility loading starts automatically after a route is selected.
