SAFEROUTE — EMERGENCY ACCESSIBILITY QUICK-RESPONSE FIX

What changed:
- Removed the route-less startup facility fetch. Facilities are queried only after a route is selected.
- Reuses saved route-corridor facility data immediately from localStorage (24-hour cache).
- Also reads existing v2 facility caches from earlier SafeRoute builds.
- Queries three Overpass mirrors in parallel; first valid response wins.
- Each mirror is aborted after 4 seconds. The user no longer waits for sequential 4.5-second mirror attempts.
- If live OSM is unavailable, previously cached facilities remain visible and the UI clearly says the data is cached/stale.
- When facilities load, the route safety cards recalculate emergency accessibility using 10 sampled route points and the 5 km threshold.
- No database changes and no SQL import are required.

Important limitation:
A first-ever route check still needs a public OpenStreetMap Overpass response. If all public mirrors are unreachable or rate-limited, the app cannot truthfully calculate a facility coverage percentage from no data. It now fails fast and retries rather than hanging. OSM data are community mapped and may be incomplete/outdated.

Install:
1. Back up C:\xampp\htdocs\SafeRoute.
2. Extract this ZIP and replace the SafeRoute folder.
3. Keep the current MySQL database; do not import SQL.
4. Hard refresh with Ctrl+F5.
5. Select a route. Facilities and the emergency coverage percentage load automatically.
