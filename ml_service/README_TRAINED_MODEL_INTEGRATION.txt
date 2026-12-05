SAFEROUTE TRAINED SPATIAL ML INFERENCE - INSTALLATION

WHAT THIS UPDATE DOES
- Bundles the actual trained Isolation Forest pipeline and its original 1,309-row feature CSV.
- Adds a FastAPI endpoint that receives each route's [longitude, latitude] geometry.
- At request time, loads the 13 training features, runs the saved model's decision_function/predict,
  matches historical spatial records within 500 m of that route, and returns route-specific anomaly evidence.
- The website requests inference separately for every displayed route.
- Existing JSON-based historical evidence remains as fallback.

IMPORTANT MODEL LIMITATIONS
- The model is unsupervised Isolation Forest, trained on 107 spatially geocoded records.
- It identifies unusual patterns in historical records; it does NOT predict accident probability,
  future accidents, or a verified safe/unsafe label.
- The 107 coordinates include GEOCODED_UNVERIFIED records; do not describe them as field-verified.
- The API evaluates the stored historical cohort at request time. It does not create new accident
  observations or make the historic data live.
- Model file was serialized with scikit-learn 1.9.1. The requirements pin this version for compatibility.

INSTALL
1. Extract this ZIP to C:\xampp\htdocs\SafeRoute (or your chosen project directory).
2. Keep the existing website/database configuration. Back up your current SafeRoute folder first.
3. Open a NEW terminal:
   cd C:\xampp\htdocs\SafeRoute\ml_service
4. Create/activate a virtual environment (recommended):
   py -m venv .venv
   .venv\Scripts\activate
5. Install dependencies:
   python -m pip install --upgrade pip
   pip install -r requirements.txt
6. Start the ML API:
   uvicorn app:app --host 127.0.0.1 --port 8001
7. Keep this terminal open while using the website.
8. Start Apache/MySQL in XAMPP and open http://localhost/SafeRoute/
9. Search a route. Each route card should show "Fresh model inference" once the API responds.

VERIFY
- Open http://127.0.0.1:8001/health
- Expected: ok=true, trained_model=true, spatial_records_available=107.
- Browser DevTools Console should show no CORS/network error for port 8001.
- If API is stopped, the page keeps the existing historical JSON evidence and marks fresh inference unavailable.

SECURITY
- Keep the ML service bound to 127.0.0.1. Do not expose it publicly without authentication/rate limits.
- Rotate any API credentials that were previously included in source files and move them to protected config.
