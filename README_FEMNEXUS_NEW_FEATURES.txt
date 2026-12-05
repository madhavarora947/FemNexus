FeMNexus additions included in this package

1) Bus stops: route cards include Show nearby bus stops. The lookup uses a shorter timeout, a faster Overpass endpoint with fallback, and caches results for the same map area. Bus stops use bus-symbol markers; selecting one opens a popup with Get Directions to Google Maps. Coverage depends on OSM mapping and service availability.
2) Cab option: Book a cab reveals Uber and Ola external hand-off links using BOTH selected route endpoints: pickup/source latitude and longitude, and drop-off/destination latitude and longitude. Provider app/site controls fares, availability and final booking; FeMNexus does not book or track rides.
3) Dual route navigation: each route offers Navigate in FeMnexus (route preview, step list, optional My live location GPS tracking) and Open in Google Maps (source-to-destination directions). GPS is optional; browser geolocation requires permission. In-app guidance uses OSRM route steps and is a prototype, not certified turn-by-turn navigation or automatic rerouting.
4) Infrastructure evidence uploads: report form accepts JPG/PNG/WEBP/PDF up to 5 MB. Files are MIME-checked, stored under uploads/reports with random names and shown as links in Recent community reports. Reports remain unverified.
5) Visible branding: SafeRoute wording changed to FeMNexus; internal database name remains saferoute and project folder remains SafeRoute for XAMPP compatibility.

IMPORTANT FIRST-TIME DATABASE STEP
In phpMyAdmin select database saferoute and import database/femnexus_features_migration.sql. Do not re-import the full database.

RUN
Keep project folder at C:\xampp\htdocs\SafeRoute and open http://localhost/SafeRoute/. Ensure PHP upload_max_filesize and post_max_size are at least 6M.

Limitations
- Bus stop results depend on OpenStreetMap coverage and Overpass availability. Cached results can be reused for the same map area.
- Cab links open external provider services; no API credentials or commercial booking integration are included.
- Uploads are pending until reviewed; only verified infrastructure reports count in the assessment. No automatic verification is performed.
- Test all forms, provider links, route map and uploads in local XAMPP before demonstration.
