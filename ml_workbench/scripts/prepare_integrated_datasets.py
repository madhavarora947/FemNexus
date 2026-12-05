from pathlib import Path
import json
import numpy as np
import pandas as pd

ROOT = Path(__file__).resolve().parents[1]
RAW = ROOT / "datasets" / "raw"
OUT = ROOT / "datasets" / "processed"
REPORTS = ROOT / "reports"
OUT.mkdir(parents=True, exist_ok=True)
REPORTS.mkdir(parents=True, exist_ok=True)

acc = pd.read_csv(RAW / "accident_fir_records_2020_2026.csv")
news = pd.read_csv(RAW / "news_incident_master_1516.csv")
crime = pd.read_csv(RAW / "crime_by_category_2018_2024.csv")
black = pd.read_csv(RAW / "official_blackspots_chandigarh_mohali_96.csv")
areas = pd.read_csv(RAW / "chandigarh_master_areas_63.csv")
area_status = pd.read_csv(RAW / "chandigarh_area_data_status_63.csv")

dates = pd.to_datetime(acc["accident_date"], errors="coerce")
features = acc.copy()
features["accident_date_parsed"] = dates
features["year_feature"] = dates.dt.year
features["month_feature"] = dates.dt.month
features["day_of_week_feature"] = dates.dt.dayofweek
features["is_weekend_feature"] = dates.dt.dayofweek.isin([5, 6]).astype("Int64")
features["location_text_normalized"] = acc["accident_location_as_reported"].fillna("").astype(str).str.upper().str.replace(r"\s+", " ", regex=True).str.strip()
features["geolocation_verified"] = False
features["risk_event"] = pd.NA
features.to_csv(OUT / "accident_event_features_NO_LABEL.csv", index=False)

crime["cases_numeric"] = pd.to_numeric(crime["cases_numeric"], errors="coerce")
crime["is_missing_or_published_dash"] = crime["cases_numeric"].isna()
crime.to_csv(OUT / "crime_annual_category_descriptive_ONLY.csv", index=False)

news["resolved_coordinates_both_present"] = (
    pd.to_numeric(news["resolved_latitude"], errors="coerce").notna() &
    pd.to_numeric(news["resolved_longitude"], errors="coerce").notna()
)
news["safe_for_route_level_crime_mapping"] = False
news["safe_use_reason"] = "Excluded until incident relevance and exact coordinates are verified."
news.to_csv(OUT / "news_incident_route_eligibility_audit_NO_UNVERIFIED_ROUTE_USE.csv", index=False)

black["latitude"] = pd.to_numeric(black["latitude"], errors="coerce")
black["longitude"] = pd.to_numeric(black["longitude"], errors="coerce")
valid = black[
    black["eligible_for_route_proximity"].astype(str).str.lower().isin(["true","1","yes"]) &
    black["latitude"].between(30.4,31.0) & black["longitude"].between(76.4,77.1)
].copy()
valid.to_csv(OUT / "official_blackspot_spatial_points_eligible.csv", index=False)
try:
    from sklearn.cluster import DBSCAN
    if len(valid) >= 5:
        coords = np.radians(valid[["latitude","longitude"]].to_numpy())
        valid["cluster_id_300m"] = DBSCAN(eps=0.30/6371.0088, min_samples=3, metric="haversine").fit_predict(coords)
    else:
        valid["cluster_id_300m"] = -1
except ImportError:
    valid["cluster_id_300m"] = pd.NA
valid.to_csv(OUT / "official_blackspot_DBSCAN_exploratory_300m.csv", index=False)

areas.to_csv(OUT / "chandigarh_area_reference_NOT_RISK_LABELS.csv", index=False)
area_status.to_csv(OUT / "chandigarh_area_data_completeness_NOT_ZERO_COUNTS.csv", index=False)

audit = {
    "accident_rows": int(len(acc)),
    "accident_valid_dates": int(dates.notna().sum()),
    "accident_missing_locations": int(acc["accident_location_as_reported"].isna().sum()),
    "news_rows": int(len(news)),
    "news_resolved_coordinate_pairs": int(news["resolved_coordinates_both_present"].sum()),
    "crime_rows": int(len(crime)),
    "official_blackspot_source_rows": int(len(black)),
    "official_blackspot_spatial_rows": int(len(valid)),
    "supervised_risk_training_ready": False,
    "reason": "No defensible sector/road-period positive and negative labels plus exposure denominator."
}
(REPORTS / "RERUN_AUDIT.json").write_text(json.dumps(audit, indent=2), encoding="utf-8")
print(json.dumps(audit, indent=2))
