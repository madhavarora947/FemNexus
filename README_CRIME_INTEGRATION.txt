SAFEROUTE — ROUTE-LEVEL CRIME EVIDENCE PATCH
=============================================

INSTALL (simple)
1. Make a backup copy of your current C:\xampp\htdocs\SafeRoute folder.
2. Extract this ZIP.
3. Open the extracted SafeRoute folder.
4. Copy its assets folder into C:\xampp\htdocs\SafeRoute\assets.
5. When Windows asks, choose Replace files. This replaces assets/js/app.js and adds:
   assets/data/crime_sector_evidence.json
   assets/data/CRIME_SECTOR_EVIDENCE_AUDIT.csv
6. Do NOT delete or replace your .venv folder. This patch does not change Python libraries.
7. Refresh the browser with Ctrl+F5 and run the same route comparison again.

WHAT CHANGED
- Adds reviewed, area-level Chandigarh crime evidence to route comparison.
- Samples each route polyline and intersects it with the relevant Chandigarh sector polygons.
- Adds a crime evidence score at 30% framework weight where evidence intersects.
- Keeps city-wide official crime totals as context only, not route-level values.
- Missing crime data is shown as unknown and excluded from the score; it is never treated as zero crime.
- Existing accident, weather, emergency-facility and ML evidence code is retained.

DATA INCLUDED
The 1,516-row master verification CSV was reviewed for route eligibility. Only four unique events currently meet the conservative criteria for area-level route evidence:
- Sector 37-C: theft (one selected scene from a multi-case police brief)
- Sector 11 market: murder (two duplicate articles counted once)
- Sector 42: firing
- Sector 8-A: burglary

The sector polygons identify the area crossed by a route. They do NOT pinpoint an exact road or house location.

SCORING METHOD
For matched reviewed events:
- fatal / murder: 5 severity points
- firing: 4 severity points
- property crime / theft / burglary: 2 severity points
- Exposure index = average severity points / 5 * 100
- Crime evidence score = 100 - exposure index

This is a transparent academic evidence proxy, NOT a trained crime probability, official safety rating, or calibrated crime rate. It is only calculated when at least one included event intersects the route. No matching event means UNKNOWN, not crime-free.

IMPORTANT LIMITATIONS
- Only four unique reviewed area-level events are spatially usable in the current master file. This is not a complete police crime register.
- Mohali phase-level records do not have verified boundary polygons in the supplied data, so Mohali route-level crime scoring remains unavailable.
- The Chandigarh Administration's official 2023-24 total (3,335) is city/UT-wide and cannot distinguish routes. Source:
  https://chandigarh.gov.in/sites/default/files/stat2024/stat24-polcrm.pdf
- Do not present this proxy as an accurate crime prediction. To build a true route-level crime model, obtain official geocoded FIR/incident records with incident date, category and exact/area location, and validate them.

TROUBLESHOOTING
- If the crime section says evidence could not be loaded, confirm this file exists:
  C:\xampp\htdocs\SafeRoute\assets\data\crime_sector_evidence.json
- Confirm app.js is replaced:
  C:\xampp\htdocs\SafeRoute\assets\js\app.js
- Press Ctrl+F5. If still missing, open browser DevTools > Network and check the JSON request status.
