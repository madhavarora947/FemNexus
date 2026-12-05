SAFEROUTE ROUTE-LEVEL ACCIDENT EVIDENCE PATCH
==============================================

Install
-------
1. Close the SafeRoute browser tab.
2. Keep your existing C:\xampp\htdocs\SafeRoute folder and its ml_service\.venv.
3. Extract this ZIP.
4. Copy the SafeRoute folder inside this ZIP into C:\xampp\htdocs\ and choose
   Replace files when Windows asks.
5. Do NOT delete or replace ml_service\.venv. This patch does not change Python
   packages or the trained model.
6. Restart/refresh Apache if needed, then open http://localhost/SafeRoute/.

What changes
------------
- Route cards now intersect each route with Chandigarh sector polygons.
- 1,309 FIR records are scanned for explicit sector mentions in the reported
  accident-location text. 425 records contain a sector mention (some records
  mention more than one sector).
- For sectors crossed by a route, the system calculates an area-level accident
  exposure index from the FIR counts and combines it with official blackspot
  proximity. The result contributes the existing 25% accident factor.
- It continues to display provisional ML geocoded records as supporting
  evidence only; Isolation Forest anomaly labels are not accident probabilities.

Important limitations
---------------------
- The sector FIR index is an AREA-LEVEL proxy, not an exact road-segment crash
  count. Sector text was parsed from the original location description and
  sector assignments have not been field verified.
- Chandigarh sector polygons do not cover Mohali. Mohali routes therefore rely
  on the official published blackspot layer where available.
- The supplied official crime CSV contains Chandigarh city/UT annual/category
  totals only. It has no sector, police-station, or road-segment breakdown.
  The news-incident file has no route-eligible verified crime locations. Crime
  is therefore still shown as context and is NOT included in route scoring.
- Live traffic is also unavailable. OSRM travel time is an estimate, not live
  congestion.
- The available-evidence indicator renormalizes only the factors that have
  evidence. It is not a validated or official safety rating.

To enable route-level crime scoring
-----------------------------------
Provide an official incident-level crime export with at least:
incident date, crime category, police station or sector/locality, and a reliable
location/coordinate or verified area assignment. Do not use city-wide totals
as route-specific scores or infer locations from headline-only news.
