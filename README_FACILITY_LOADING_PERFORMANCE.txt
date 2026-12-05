Emergency facility loading performance fix

- Removed the automatic city-wide OpenStreetMap/Overpass query on initial page load.
- Facilities are fetched after the user selects a route.
- Search area is calculated from the selected route geometry with an approximately 5 km buffer.
- Query includes only hospital, police and fire-station nodes/ways; avoids relation scans.
- Each Overpass endpoint has a 4.5-second timeout and a second endpoint is tried if the first fails.
- Successful results are cached in browser localStorage for 6 hours using the route search bounds.
- The manual Load/refresh button bypasses cache and requests fresh data.
- If Overpass is unavailable, existing results remain visible and the UI explains the temporary service issue.
- OSM is community-mapped and may be incomplete/outdated.
