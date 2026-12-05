# SafeRoute — XAMPP-compatible starter project

This starter uses **PHP + MySQL on XAMPP** for the website and database, with an **optional separate Python/FastAPI service** for the risk-scoring API. XAMPP does not run Python models itself.

## 1. Install and start XAMPP
1. Install XAMPP.
2. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
3. Extract this folder to `C:\xampp\htdocs\SafeRoute`.
4. Open phpMyAdmin at `http://localhost/phpmyadmin`.
5. Import `database/saferoute.sql`.
6. Open `http://localhost/SafeRoute/`.

## 2. Configure database
Edit `config/db.php` if your MySQL username/password differs. XAMPP defaults are usually user `root` and an empty password for local development.

## 3. Optional Python API
The PHP website works without the Python service. To enable the optional risk-scoring endpoint:
1. Install Python 3.10+.
2. Open Command Prompt in `C:\xampp\htdocs\SafeRoute\ml_service`.
3. Run:
   ```bat
   py -m venv .venv
   .venv\Scripts\activate
   pip install -r requirements.txt
   py -m uvicorn app:app --reload --host 127.0.0.1 --port 8000
   ```
4. Visit `http://127.0.0.1:8000/health`.
5. PHP calls the service at `http://127.0.0.1:8000`; change `ML_API_URL` in `config/app.php` if needed.

The included risk API is a **transparent baseline score**, not a trained/predictive ML model. Do not describe it as a validated accident prediction model. For real ML, collect and label reliable local data, split train/test by time or road segment, train a model, and report precision/recall/F1/PR-AUC and calibration.

## Features included
- PHP landing/dashboard UI, responsive CSS, JavaScript.
- MySQL schema for reports, facilities, route checks, and risk assessments.
- PHP endpoints to save/list incident reports, list facilities, and calculate a transparent baseline risk score.
- Optional Python API with a transparent baseline score.
- Emergency `112` dial link.
- Leaflet/OpenStreetMap map placeholder.
- Safe language: routes are not guaranteed safe; scores are indicative and depend on data coverage.

## Important limitations
- No live traffic feed is included. OSRM public routing is not live traffic, and this starter does not call OSRM yet.
- No real-time emergency dispatch is included.
- No official sector-level crime/accident dataset is bundled.
- Do not enter real personal or sensitive information into a demo. Secure the app before public deployment.
- External map tiles need internet access.


CHANDIGARH GEOJSON MAP INTEGRATION
----------------------------------
The dashboard reference map now loads:
  assets/data/Chandigarh_Sectors.geojson

The map displays the supplied area polygons, labels each polygon using Sector_nam,
and shows Ward_name / Zone_name / Area properties when a polygon is clicked.
The number of supplied features is displayed in the area information panel.

Also included:
- assets/data/SafeRoute_Chandigarh_Master_Areas.csv
- assets/data/SafeRoute_Chandigarh_Area_Data_Status.csv

Important:
- This is a GeoJSON display integration, not an official boundary validation.
- Crime and accident status has not been assigned per sector.
- Existing route planner, reporting, login, emergency and risk scoring code has
  been preserved. The GeoJSON layer is added to the existing reference map only.


## Chandigarh accident FIR evidence integration (added)
- Source dataset: `assets/data/Chandigarh_Accident_FIR_Records_2020_2026.csv`
- Database import: `database/accident_data_setup.sql`
- Read-only API: `api/accidents.php?area=36`
- The SQL creates `accident_firs` and inserts 1,309 records.
- 351 records contain exactly one explicit `SECTOR NN` mention in the reported location text and are stored as `EXPLICIT_SECTOR_REFERENCE_UNVERIFIED`.
- Other records remain `UNMATCHED_OR_AMBIGUOUS`. No police-station-to-sector assumptions or fuzzy geocoding are used.
- The map's selected-area panel displays the count of explicit sector text references, with a warning that these are not verified boundary geocodes, not complete accident totals, and not a safety probability.
- The `victim_count_recorded` field is reproduced from the source report but is NOT treated as injury/fatality label or model target.
- 2026 is partial-year data. Do not compare it directly with full-year totals.
- This integration does not train an ML model or change the existing heuristic risk score.

### One-time database setup
1. Open phpMyAdmin at `http://localhost/phpmyadmin/`.
2. Select the existing `saferoute` database.
3. Open the **Import** tab.
4. Choose `database/accident_data_setup.sql` from this project folder and click **Import** / **Go**.
5. Do not re-import `database/saferoute.sql` and do not delete your existing database.
6. Refresh `http://localhost/SafeRoute/`, select a blue sector polygon, and check the accident evidence line in its information panel.

If the SQL import reports a duplicate key because the table was already populated, do not repeatedly import it; inspect the table first. The API is read-only.


## News/incident dataset database integration (added)
The extracted 1,516-record curated master CSV is now loaded into a MySQL table:
  database/news_incidents_setup.sql -> news_incidents

Import this SQL once into the EXISTING `saferoute` database in phpMyAdmin.
It creates the table and loads all 1,516 source records. The script clears and
repopulates only `news_incidents` if run again; it does not delete other tables.

A read-only endpoint is available:
  api/news_incidents.php?area=Sector%208

The dashboard selected-area panel requests this endpoint and displays matching
area-level review candidates separately from the existing accident FIR and
city-wide crime evidence.

IMPORTANT: The source audit marks most news records as excluded/pending, and
the small area-level subset is not independently verified as exact point events.
The imported rows are therefore available in MySQL for querying and review,
but are NOT added to the numeric risk score or represented as confirmed sector
crime totals. This prevents unverified news, placeholder coordinates, and
unverified dates from distorting risk calculations. The existing heuristic
risk calculation is unchanged.


## Live route weather and ML readiness

See `ml_workbench/reports/ML_WEATHER_IMPLEMENTATION_NOTES.txt` for the live Open-Meteo route-weather panel, reproducible dataset preparation, and the exact limits of current ML training data. Run `python ml_workbench/prepare_all_datasets.py` from the project root to create descriptive ML preparation files without fabricating labels.


## Route safety evidence and official black spots

See `ml_workbench/reports/ROUTE_SAFETY_BLACKSPOT_IMPLEMENTATION.txt`. Official SAS Nagar black-spot coordinates are used for route proximity. Chandigarh locations without source coordinates are retained as name-only records and are not plotted. Route safety evidence is explicitly not an ML prediction.
