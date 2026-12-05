SAFEROUTE - FINAL SCORING AND ML VALIDATION PATCH
================================================

WHAT WAS VALIDATED
------------------
1. The uploaded archive contains the Isolation Forest model, its 1,309-row
   feature dataset, and the FastAPI service.
2. The feature dataset has 31 columns. The model consumes 13 features
   (9 numeric + 4 categorical).
3. There are 107 coordinate-bearing historical records. Their status is
   GEOCODED_UNVERIFIED; they are not field-verified crash locations.
4. The service was loaded and exercised locally against a sample route:
   - model loaded successfully
   - 107 spatial records loaded
   - route-evidence returned successfully
   - matched-record counts and anomaly categories were returned
   The sample route is a software test, not a real route validation.

CHANGES IN THIS PATCH
---------------------
1. Comparable route scoring now:
   - uses only factors available for EVERY route in the current comparison;
   - preserves framework weights (crime 30%, accident 25%, weather 15%,
     emergency accessibility 15%) and renormalizes over the shared factors;
   - displays the common factors, their scores and base weights;
   - clearly distinguishes the comparable score from each route's
     individual available-evidence score.
2. Ranking now uses competition ranking: tied scores receive the same rank
   (for example 1, 1, 3), with stable route order as a display tie-break.
3. ML API health reports the installed scikit-learn version, feature count,
   and coordinate-status counts.
4. Boolean parsing for field_verified is explicit. A text value such as
   "False" can no longer be interpreted as True merely because it is nonempty.

IMPORTANT MODEL AND DATA LIMITATIONS
------------------------------------
- Isolation Forest is UNSUPERVISED. It flags unusual historical patterns.
  It does not estimate accident probability, predict future crashes, or
  certify a route as safe/unsafe.
- The current coordinates are provisional geocodes and are not field-verified.
- There is no sufficiently validated labelled crash outcome dataset in this
  package to train and honestly validate a supervised accident classifier.
  Do not manufacture labels or report accuracy/precision/recall for one.
- A live traffic feed is not connected. OSRM distance/duration is a routing
  estimate, not a live traffic observation. Traffic remains explicitly
  unavailable and its 15% framework weight is excluded/renormalized.
- Crime evidence covers only the reviewed sectors present in the data. No
  matched event means UNKNOWN, not crime-free.
- Weather is a current sampled conditions heuristic, not a forecast or
  road-surface observation.

SCORING FORMULAS
----------------
Main framework:
  Score = sum(component_score_i * framework_weight_i) /
          sum(framework_weight_i for available components)

Framework weights:
  Crime 0.30; Accident evidence 0.25; Weather 0.15;
  Emergency accessibility 0.15; Traffic 0.15.

Traffic is currently unavailable. Missing factors are excluded; remaining
weights are normalized. For fair route-to-route comparison, the same
intersection of available factors is used for every route in that comparison.

Accident sub-score:
  weighted average of available evidence components:
  sector FIR proxy 0.60; published blackspot proximity 0.30;
  optional Isolation Forest anomaly evidence 0.10.
  If one evidence source is unavailable, the remaining accident sub-weights
  are normalized. ML is only included when at least 3 model-matched records
  are available for that route.

INSTALL / RUN (WINDOWS POWERSHELL)
----------------------------------
Open terminal in:
  C:\xampp\htdocs\SafeRoute\ml_service

Create environment (only if .venv does not exist):
  py -m venv .venv

Install dependencies without activating PowerShell scripts:
  .\.venv\Scripts\python.exe -m pip install -r requirements.txt

Start API:
  .\.venv\Scripts\python.exe -m uvicorn app:app --host 127.0.0.1 --port 8001

Keep this terminal open. In another browser tab check:
  http://127.0.0.1:8001/health

Expected:
  ok=true
  trained_model=true
  model=IsolationForest
  spatial_records_available=107
  feature_count=13

Then open:
  http://localhost/SafeRoute/

If Windows reports that .venv\Scripts\python.exe does not exist, create the
environment first with `py -m venv .venv`. Do not use Activate.ps1; activation
is unnecessary.

VALIDATION NOTE
---------------
The Python service was syntax-checked and the saved model was loaded and
queried successfully in the build environment. The JavaScript passed Node's
syntax check. A complete browser/XAMPP end-to-end test cannot be performed
inside this packaging environment; verify the page after replacing the folder.
