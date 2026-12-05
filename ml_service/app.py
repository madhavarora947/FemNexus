from __future__ import annotations

import os
from pathlib import Path
from typing import List

import joblib
import numpy as np
import pandas as pd
import sklearn
from fastapi import FastAPI, HTTPException
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel, Field

BASE = Path(__file__).resolve().parent
MODEL_PATH = BASE / "models" / "saferoute_spatial_risk_model.joblib"
DATA_PATH = BASE / "datasets" / "saferoute_accident_spatial_features.csv"
RADIUS_METRES = 500.0
EARTH_METRES = 6371000.0

app = FastAPI(title="SafeRoute trained spatial anomaly service", version="1.1.0")
app.add_middleware(
    CORSMiddleware,
    allow_origins=[
        "http://localhost", "http://127.0.0.1",
        "http://localhost:80", "http://127.0.0.1:80"
    ],
    allow_credentials=False,
    allow_methods=["GET", "POST"],
    allow_headers=["*"],
)

model = None
spatial_df = None
coordinate_status_counts = {}
numeric_features = [
    "year", "fir_sections_as_reported", "victim_count_recorded",
    "year_feature", "month_feature", "day_of_week_feature",
    "is_weekend_feature", "nearest_blackspot_distance_km",
    "blackspots_within_1km"
]
categorical_features = [
    "police_station_as_reported", "source_report",
    "data_period_status", "nearest_blackspot_name"
]
model_features = numeric_features + categorical_features

def load_assets():
    global model, spatial_df, coordinate_status_counts
    if not MODEL_PATH.exists():
        raise RuntimeError(f"Trained model missing: {MODEL_PATH}")
    if not DATA_PATH.exists():
        raise RuntimeError(f"Spatial feature dataset missing: {DATA_PATH}")
    model = joblib.load(MODEL_PATH)
    df = pd.read_csv(DATA_PATH, low_memory=False)
    missing = [c for c in model_features + ["accident_latitude", "accident_longitude"] if c not in df.columns]
    if missing:
        raise RuntimeError("Dataset missing model/API columns: " + ", ".join(missing))
    df["accident_latitude"] = pd.to_numeric(df["accident_latitude"], errors="coerce")
    df["accident_longitude"] = pd.to_numeric(df["accident_longitude"], errors="coerce")
    spatial_df = df[
        df["accident_latitude"].between(25, 35) &
        df["accident_longitude"].between(70, 85)
    ].copy().reset_index(drop=True)
    coordinate_status_counts = (
        spatial_df.get("geocode_status", pd.Series(["UNKNOWN"] * len(spatial_df)))
        .fillna("UNKNOWN").astype(str).value_counts().to_dict()
    )
    if len(spatial_df) == 0:
        raise RuntimeError("No coordinate-bearing records found.")
    # Verify that the saved pipeline accepts the exact 13 training columns.
    X = make_features(spatial_df)
    model.decision_function(X)
    return len(spatial_df)

def make_features(frame: pd.DataFrame) -> pd.DataFrame:
    X = frame[model_features].copy()
    for c in numeric_features:
        X[c] = pd.to_numeric(X[c], errors="coerce")
    for c in categorical_features:
        X[c] = X[c].fillna("Unknown").astype(str)
    return X

def haversine_m(lat1, lon1, lat2, lon2):
    p1, p2 = np.radians(lat1), np.radians(lat2)
    dp = np.radians(lat2-lat1)
    dl = np.radians(lon2-lon1)
    a = np.sin(dp/2)**2 + np.cos(p1)*np.cos(p2)*np.sin(dl/2)**2
    return 2 * EARTH_METRES * np.arcsin(np.sqrt(np.clip(a, 0, 1)))

def distance_point_to_polyline(lat, lon, coords):
    # Local equirectangular projection around the record latitude.
    rad = np.pi / 180.0
    cos_lat = np.cos(lat * rad)
    px, py = EARTH_METRES * lon * rad * cos_lat, EARTH_METRES * lat * rad
    best = float("inf")
    for i in range(1, len(coords)):
        ax, ay = EARTH_METRES * coords[i-1][0] * rad * cos_lat, EARTH_METRES * coords[i-1][1] * rad
        bx, by = EARTH_METRES * coords[i][0] * rad * cos_lat, EARTH_METRES * coords[i][1] * rad
        dx, dy = bx-ax, by-ay
        den = dx*dx + dy*dy
        t = 0.0 if den == 0 else max(0.0, min(1.0, ((px-ax)*dx+(py-ay)*dy)/den))
        best = min(best, float(np.hypot(px-(ax+t*dx), py-(ay+t*dy))))
    return best

class RouteRequest(BaseModel):
    coordinates: List[List[float]] = Field(min_length=2, max_length=3000)

@app.on_event("startup")
def startup():
    load_assets()

@app.get("/health")
def health():
    if model is None or spatial_df is None:
        raise HTTPException(503, "Model assets are not loaded.")
    return {
        "ok": True,
        "trained_model": True,
        "model": "IsolationForest",
        "model_training_type": "unsupervised",
        "api_version": "1.2.0",
        "scikit_learn_version": sklearn.__version__,
        "route_inference_returns_mean_relative_anomaly_percentile": True,
        "spatial_records_available": int(len(spatial_df)),
        "coordinate_status_counts": coordinate_status_counts,
        "feature_count": len(model_features),
        "radius_metres": RADIUS_METRES,
        "warning": "Anomaly outputs are not accident probabilities or verified risk labels."
    }

@app.post("/route-evidence")
def route_evidence(request: RouteRequest):
    if model is None or spatial_df is None:
        raise HTTPException(503, "Model assets are not loaded.")
    coords = []
    for pair in request.coordinates:
        if len(pair) < 2:
            continue
        lon, lat = float(pair[0]), float(pair[1])
        if not (-180 <= lon <= 180 and -90 <= lat <= 90):
            continue
        coords.append([lon, lat])
    if len(coords) < 2:
        raise HTTPException(422, "At least two valid [longitude, latitude] points are required.")

    # Run the saved model over the available spatial reference records at request time.
    X_all = make_features(spatial_df)
    all_anomaly = -model.decision_function(X_all)
    all_predictions = model.predict(X_all)
    # Percentile is calibrated against this model's current spatial reference cohort.
    percentile_all = pd.Series(all_anomaly).rank(pct=True).to_numpy() * 100

    matched = []
    matched_percentiles = []
    for idx, row in spatial_df.iterrows():
        lat, lon = float(row["accident_latitude"]), float(row["accident_longitude"])
        nearest = distance_point_to_polyline(lat, lon, coords)
        if nearest <= RADIUS_METRES:
            pct = float(percentile_all[idx])
            matched_percentiles.append(pct)
            category = "High anomaly" if pct >= 90 else ("Moderate anomaly" if pct >= 70 else "Typical pattern")
            matched.append({
                "distance_metres": round(nearest),
                "model_prediction": "Anomalous pattern" if int(all_predictions[idx]) == -1 else "Normal pattern",
                "anomaly_score": round(float(all_anomaly[idx]), 6),
                "relative_anomaly_percentile": round(pct, 2),
                "pattern_category": category,
                "accident_date": None if pd.isna(row.get("accident_date")) else str(row.get("accident_date")),
                "location": None if pd.isna(row.get("accident_location_as_reported")) else str(row.get("accident_location_as_reported")),
                "coordinate_status": str(row.get("geocode_status", "UNKNOWN")),
                "field_verified": (
                    str(row.get("geolocation_verified", "")).strip().lower()
                    in {"true", "1", "yes", "verified"}
                )
            })
    matched.sort(key=lambda x: x["distance_metres"])
    return {
        "ok": True,
        "inference": "fresh_request_time_model_inference",
        "model": "IsolationForest",
        "radius_metres": int(RADIUS_METRES),
        "reference_records": int(len(spatial_df)),
        "matched_records": len(matched),
        "high": sum(x["pattern_category"] == "High anomaly" for x in matched),
        "moderate": sum(x["pattern_category"] == "Moderate anomaly" for x in matched),
        "typical": sum(x["pattern_category"] == "Typical pattern" for x in matched),
        "mean_relative_anomaly_percentile": round(float(np.mean(matched_percentiles)), 2) if matched_percentiles else None,
        "records": matched[:8],
        "warning": "This is unsupervised anomaly-pattern evidence on historical records, not accident probability, future accident prediction, or verified safety classification."
    }

# Exploratory unsupervised analytics generated by ml_workbench/unsupervised_models.
# These endpoints expose research outputs without changing the live route score.
ANALYTICS_DIR = BASE.parent / "ml_workbench" / "unsupervised_models" / "outputs"

def _analytics_csv(filename: str, limit: int = 200):
    path = ANALYTICS_DIR / filename
    if not path.exists():
        raise HTTPException(503, f"Analytics output not generated yet: {filename}. Run the unsupervised analysis script.")
    frame = pd.read_csv(path, low_memory=False).replace({np.nan: None})
    return {"ok": True, "file": filename, "total_records": int(len(frame)),
            "returned_records": int(min(len(frame), limit)),
            "records": frame.head(limit).to_dict(orient="records"),
            "warning": "Exploratory unsupervised output; not a verified risk label or accident probability."}

@app.get("/analytics/summary")
def unsupervised_analytics_summary():
    path = ANALYTICS_DIR / "unsupervised_analysis_summary.json"
    if not path.exists():
        raise HTTPException(503, "Analytics not generated. Run ml_workbench/unsupervised_models/run_unsupervised_analysis.py first.")
    import json
    return json.loads(path.read_text(encoding="utf-8"))

@app.get("/analytics/spatial-clusters")
def unsupervised_spatial_clusters(limit: int = 200):
    return _analytics_csv("kmeans_eligible_spatial_clusters.csv", max(1, min(limit, 500)))

@app.get("/analytics/dbscan-hotspots")
def unsupervised_dbscan_hotspots(limit: int = 200):
    return _analytics_csv("dbscan_geographic_hotspots.csv", max(1, min(limit, 500)))

@app.get("/analytics/news-clusters")
def unsupervised_news_clusters(limit: int = 200):
    return _analytics_csv("tfidf_kmeans_news_text_clusters_NO_ROUTE_USE.csv", max(1, min(limit, 500)))

@app.get("/analytics/lof-anomalies")
def unsupervised_lof_anomalies(limit: int = 200):
    return _analytics_csv("lof_accident_record_anomalies_NO_LABEL.csv", max(1, min(limit, 500)))

@app.get("/analytics/pca-projection")
def unsupervised_pca_projection(limit: int = 500):
    return _analytics_csv("pca_accident_feature_projection_NO_LABEL.csv", max(1, min(limit, 1000)))
