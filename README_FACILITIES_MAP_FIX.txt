SafeRoute emergency-facility map integration
============================================

This update is based on the user's latest SafeRoute(5).zip project.

What changed:
- Added an emergency-facility control panel directly above the route-planning map.
- Added hospital, police station and fire station filters.
- Loads OpenStreetMap community-mapped POIs through the Overpass API.
- Displays returned facilities as coloured Leaflet circle markers with popups.
- Tries two Overpass endpoints and provides an explicit retry button.
- Automatically attempts one initial load when the route map initializes.
- Does not insert or alter MySQL facility records.
- Does not show the seeded placeholder as a verified facility.

Important:
- Overpass results depend on internet access, service availability, and OpenStreetMap coverage.
- OpenStreetMap facilities are community-mapped, not independently verified government listings.
- No facility is guaranteed to be complete/current; verify emergency details before relying on them.
- OpenStreetMap attribution is shown in the map tiles; facility status also identifies OSM as the source.
- No SQL import is required and the user's existing database remains unchanged.

Install:
1. Back up C:\xampp\htdocs\SafeRoute.
2. Extract this ZIP.
3. Copy the SafeRoute folder contents into C:\xampp\htdocs\SafeRoute and overwrite files.
4. Do not import SQL.
5. Open http://localhost/SafeRoute/ and scroll to Plan your route.
6. The Emergency facilities panel appears above the route map. It attempts to load automatically; use Load / refresh facilities if needed.


ROUTE-BASED FACILITY FILTER UPDATE
----------------------------------
- Facilities are no longer all shown across the full Chandigarh/Mohali search box.
- Before a route is calculated, the panel asks the user to find a route.
- After a route is found, only OSM facilities within 5,000 metres of the currently selected route geometry are shown.
- Selecting another route recalculates the corridor and refreshes the markers and list.
- The 5 km corridor is a proximity filter, not a guarantee of road-network accessibility or emergency response time.
- OSM listings remain community-mapped and may be incomplete/outdated.


LATEST IMPROVEMENTS
------------------
1. Emergency facilities are loaded automatically on page load and automatically retried when a route is selected if the initial request has not returned facilities. Manual refresh remains available.
2. Clicking a facility marker opens a popup with a "Get directions in Google Maps" link.
3. Facility names in the nearby-facilities list are also clickable and open Google Maps directions.
4. Google Maps directions use the selected route's starting coordinate as the origin and the facility coordinates as the destination.
5. Facilities remain filtered to within 5 km of the currently selected route.
6. Data is sourced from OpenStreetMap Overpass and may be incomplete or outdated; this is not a verified official facility register.
