"""
SafeRoute reproducible dataset preparation.
Creates descriptive event features only. It deliberately does not create risk_event labels.
Run from the SafeRoute project root:
  python ml_workbench/prepare_all_datasets.py
Requires: pandas
"""
from pathlib import Path
import json
import pandas as pd

ROOT = Path(__file__).resolve().parents[1]
DATA = ROOT / "assets" / "data"
OUT = ROOT / "ml_workbench" / "prepared"
OUT.mkdir(parents=True, exist_ok=True)

acc_path = DATA / "Chandigarh_Accident_FIR_Records_2020_2026.csv"
crime_path = DATA / "SafeRoute_Chandigarh_Crime_By_Category_2018_2024.csv"

audit = {"warning": "Descriptive preparation only. No supervised target labels are generated."}

if acc_path.exists():
    acc = pd.read_csv(acc_path)
    dates = pd.to_datetime(acc.get("accident_date"), errors="coerce")
    acc_features = pd.DataFrame({
        "year": dates.dt.year,
        "month": dates.dt.month,
        "day_of_week": dates.dt.dayofweek,
        "is_weekend": dates.dt.dayofweek.isin([5, 6]).astype("Int64"),
        "police_station_as_reported": acc.get("police_station_as_reported", pd.Series(dtype="string")).astype("string").str.strip(),
        "location_text_as_reported": acc.get("accident_location_as_reported", pd.Series(dtype="string")).astype("string").str.strip(),
        "sections_as_reported": acc.get("fir_sections_as_reported", pd.Series(dtype="string")).astype("string").str.strip(),
        "time_range_as_reported": acc.get("accident_time_range_as_reported", pd.Series(dtype="string")).astype("string").str.strip(),
        "victim_count_recorded_in_source": pd.to_numeric(acc.get("victim_count_recorded"), errors="coerce"),
        "source_report": acc.get("source_report", pd.Series(dtype="string")).astype("string"),
        "geolocation_verified": False,
        "risk_event": pd.NA
    })
    acc_features.to_csv(OUT / "accident_event_features_NO_LABEL.csv", index=False)
    audit["accident"] = {
        "source_rows": int(len(acc)),
        "prepared_rows": int(len(acc_features)),
        "date_missing": int(dates.isna().sum()),
        "location_missing": int(acc.get("accident_location_as_reported", pd.Series([None]*len(acc))).isna().sum()),
        "risk_event_labels_created": 0
    }

if crime_path.exists():
    crime = pd.read_csv(crime_path)
    # Preserve published financial-year/category counts and missing markers as supplied.
    crime.to_csv(OUT / "crime_annual_category_descriptive_ONLY.csv", index=False)
    audit["crime"] = {
        "source_rows": int(len(crime)),
        "geography": "Chandigarh city/UT aggregate as supplied",
        "risk_event_labels_created": 0,
        "note": "Annual aggregate categories are descriptive; do not allocate counts to sectors."
    }

(OUT / "PREPARATION_AUDIT.json").write_text(json.dumps(audit, indent=2), encoding="utf-8")
print(json.dumps(audit, indent=2))
