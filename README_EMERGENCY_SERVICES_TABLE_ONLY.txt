SAFEROUTE - EMERGENCY SERVICES TABLE-ONLY UPDATE

What changed
- Emergency-service facilities are no longer drawn on the Leaflet map. No facility markers, facility overlay layer, or facility popups are created.
- The route map remains dedicated to route display.
- Immediately below the map, SafeRoute displays a table of mapped hospitals, police stations, and fire stations within 5 km of the selected route.
- The table includes service category, name, address (when supplied by OpenStreetMap), distance from the selected route, and a Google Maps directions link.
- All three categories are fetched automatically whenever a route is selected. The Refresh facility data button remains available.
- Successful facility data is used by the route emergency-coverage evidence calculation after all three categories have completed successfully. If a category fails, emergency coverage is left unavailable rather than treating missing data as zero.
- The emergency coverage measure samples 10 points along the selected route and checks whether at least one loaded mapped emergency service is within 5 km of each sample. It is an indicative mapped-data coverage measure, not an official response-time or safety guarantee.

Installation
1. Back up the existing C:\xampp\htdocs\SafeRoute folder.
2. Extract this ZIP and replace the SafeRoute project folder.
3. Keep the existing MySQL database. No SQL import is required.
4. Open the site and press Ctrl+F5 to bypass cached JavaScript.
5. Calculate and select a route. Wait for the three service categories to finish loading; the table and route safety evidence will update as results arrive.

Data limitation
Facilities are retrieved from OpenStreetMap community data and may be incomplete, outdated, or temporarily unavailable because of public Overpass service limits. The app does not invent missing facilities. A successful empty result means no matching mapped records were returned for that query, not that no real-world facility exists.
