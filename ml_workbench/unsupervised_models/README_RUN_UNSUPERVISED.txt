SAFEROUTE - UNSUPERVISED ANALYSIS (DEADLINE BUILD)

WHAT THIS RUNS
1. Geographic DBSCAN on source-marked eligible blackspot coordinates.
   - Primary run: 300 m, min_samples=2.
   - Also reports radius sensitivity at 300, 500, 1,000, 2,000, 3,000 and 5,000 m.
2. Geographic K-Means on the same eligible coordinates (k selected as up to 5).
3. TF-IDF + K-Means on all usable news headline + crime_type + severity text.
4. Local Outlier Factor (LOF) on numerical accident-record features.
5. PCA two-dimensional projection of the same scaled numerical accident features.
6. JSON evaluation summaries, CSV record outputs, PNG plots and a Markdown report.

WINDOWS / POWERSHELL STEPS
1. Open VS Code and open the SafeRoute folder.
2. Open Terminal > New Terminal (PowerShell).
3. Activate the existing project virtual environment from the project root:
   .\.venv\Scripts\Activate.ps1
   If PowerShell blocks it, run this once in that terminal first:
   Set-ExecutionPolicy -Scope Process -ExecutionPolicy Bypass
   Then activate again.
4. Install the analysis packages:
   python -m pip install -r .\ml_workbench\unsupervised_models\requirements-unsupervised.txt --timeout 300 --retries 10
5. Run the analysis:
   python .\ml_workbench\unsupervised_models\run_unsupervised_analysis.py
6. Confirm the outputs are created under:
   ml_workbench\unsupervised_models\outputs\
7. Start the existing FastAPI ML service from ml_service:
   cd .\ml_service
   python -m uvicorn app:app --host 127.0.0.1 --port 8001
8. Open these endpoints in the browser:
   http://127.0.0.1:8001/analytics/summary
   http://127.0.0.1:8001/analytics/dbscan-hotspots
   http://127.0.0.1:8001/analytics/spatial-clusters
   http://127.0.0.1:8001/analytics/news-clusters
   http://127.0.0.1:8001/analytics/lof-anomalies
   http://127.0.0.1:8001/analytics/pca-projection

IMPORTANT INTERPRETATION / SAFETY
- DBSCAN's 300 m result may mark many points as isolated because published blackspots are geographically spread out. Use the included radius-sensitivity results rather than hiding this.
- K-Means cluster IDs are group identifiers, not low/medium/high risk categories.
- News clustering is text-only. It deliberately does not use city-centroid placeholders or unresolved coordinates and must not be added to route scores.
- The accident feature file is explicitly NO_LABEL. LOF flags unusual records, not future accidents or high-risk roads.
- PCA is dimensionality reduction/visualisation, not a predictive model.
- These analytics endpoints expose exploratory research outputs. They do NOT modify the live route score or replace the existing Isolation Forest endpoint.
- Do not import any SQL file for this work; these modules use CSV inputs and generated files.
