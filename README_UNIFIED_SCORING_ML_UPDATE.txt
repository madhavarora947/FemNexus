SAFEROUTE — UNIFIED ROUTE SCORING + LIVE ISOLATION FOREST INTEGRATION
=====================================================================

WHAT CHANGED
1. The route planner now requests fresh /route-evidence inference separately for
   every returned OSRM route.
2. The Python API returns the mean relative anomaly percentile across ALL
   historical records matched to that route (within 500 metres), in addition
   to high/moderate/typical counts.
3. The browser uses this fresh result in the route's accident evidence sub-score.
   The ML signal is exploratory and has only 10% of the accident sub-score.
4. Accident sub-score uses available evidence:
      sector FIR area proxy: 60%
      official published blackspot proximity: 30%
      Isolation Forest anomaly signal: 10%
   If a source is unavailable, the remaining available sub-weights are
   renormalized. ML is used only when at least 3 records match the route.
5. Unified framework:
      crime evidence: 30%
      accident evidence: 25%
      weather: 15%
      emergency accessibility: 15%
      live traffic: 15%
   Unavailable factors are excluded and remaining weights normalized.
6. Route ranking uses ONLY the factors available for EVERY route in that
   comparison. This avoids ranking routes using different evidence coverage.
   Individual available-evidence scores and missing factors remain visible.
7. A route with no reviewed crime event is UNKNOWN, not crime-free. The
   supplied crime file has only four reviewed events in sectors 8, 11, 37, 42;
   it is not a complete crime register and does not cover Mohali equivalently.

IMPORTANT MODEL LIMITATIONS
- The saved model is Isolation Forest (unsupervised), not a supervised accident
  classifier. Its output is unusual historical-pattern evidence, not an
  accident probability, future prediction, or validated safe/unsafe label.
- The 107 coordinate-bearing FIR records are provisional geocodes and are not
  independently field-verified.
- Sector FIR counts are text-derived area-level proxies, not exact road-segment
  crash counts. Published blackspots are historical hotspot evidence.
- Live traffic is not connected. Therefore the system must not claim live
  traffic-aware safety or a guaranteed safest route.
- The common-evidence ranking is a comparative prototype indicator, not a
  validated safety certification.

INSTALL / RUN
1. Keep XAMPP Apache and MySQL running.
2. Open a terminal:
   cd C:\xampp\htdocs\SafeRoute\ml_service
3. Activate the existing virtual environment:
   .venv\Scripts\Activate.ps1
   If PowerShell blocks activation, use:
   .venv\Scripts\python.exe -m pip install -r requirements.txt
   .venv\Scripts\python.exe -m uvicorn app:app --host 127.0.0.1 --port 8001
   (If using activated venv, run: uvicorn app:app --host 127.0.0.1 --port 8001)
4. Confirm http://127.0.0.1:8001/health reports trained_model=true,
   model=IsolationForest, spatial_records_available=107.
5. Open http://localhost/SafeRoute/index.php and press Ctrl+F5.
6. Search a route. The terminal should show one POST /route-evidence 200 for
   each route. Wait for all route cards to refresh before comparing scores.

DEPENDENCIES
Use the bundled requirements.txt. scikit-learn is pinned to 1.9.1 because the
bundled joblib model was serialized with that version. Do not upgrade sklearn
independently without retraining/re-exporting and testing the model.
