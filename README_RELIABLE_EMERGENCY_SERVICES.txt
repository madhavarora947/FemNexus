SAFEROUTE — RELIABLE EMERGENCY FACILITY SEARCH

This update replaces the previous short-timeout, simultaneous Overpass mirror race with a reliability-first, category-by-category search.

WHAT CHANGED
1. Searches only categories selected by the user: hospital, police, fire_station.
2. Requests are queued and run one category at a time. Quickly selecting multiple categories no longer silently drops later requests.
3. Uses three public Overpass endpoints sequentially. A failed, timed-out, malformed, or server-error response is rejected and the next endpoint is tried.
4. Each endpoint gets up to 35 seconds; the Overpass query itself has a 30-second server timeout. This prioritizes a complete valid response over a very short timeout.
5. Valid JSON is checked for the requested amenity category and usable coordinates before it is accepted.
6. Only valid results are cached, separately per category and route corridor, for 12 hours. Storage failure does not discard valid live results.
7. A route change clears old route-specific facility results and category completion states so stale results from a previous route cannot affect the new route's accessibility estimate.
8. A combined emergency-accessibility percentage is withheld until Hospitals, Police stations and Fire stations have each returned a valid response for the currently selected route. Partial category results are not misrepresented as full coverage.
9. Facilities are filtered to within 5 km of the selected route and displayed only for checked categories.
10. A valid empty response is shown as zero mapped results for that category, with an explicit OpenStreetMap completeness warning. A failed response is shown as unavailable and is never converted to zero.

HOW TO USE
1. Calculate a route and select the route you want to assess.
2. Tick Hospitals, Police stations and Fire stations (or just the type you want to inspect).
3. Click Search selected facilities. Searches are queued and status reports which server/category is being checked.
4. For a combined emergency-accessibility estimate, all three categories must complete successfully.
5. If a category fails after all three servers, click Search selected facilities again when internet access is stable.

INSTALLATION
- Back up C:\xampp\htdocs\SafeRoute.
- Extract this ZIP and replace the SafeRoute project folder.
- Keep the existing MySQL database. No SQL import or schema change is required.
- Hard-refresh the app using Ctrl+F5.

RELIABILITY / DATA LIMITATIONS
- OpenStreetMap is community-maintained. Even a valid response cannot guarantee that every hospital, police station or fire station is mapped or current.
- The 5 km corridor is a straight-line distance from the route polyline, not a road-network travel-time calculation.
- A successful facility lookup is evidence of mapped nearby facilities, not proof of emergency response availability or response time.
- If all public Overpass servers fail or rate-limit the request, the app reports the category as unavailable and does not publish a combined percentage.
- The application has been syntax-checked locally, but live Overpass availability must be tested from the user's XAMPP browser session.
