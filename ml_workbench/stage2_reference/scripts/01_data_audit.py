from pathlib import Path
import pandas as pd

ROOT = Path(__file__).resolve().parents[1]
RAW = ROOT / "datasets" / "raw"
REPORTS = ROOT / "reports"
REPORTS.mkdir(exist_ok=True)

acc_path = RAW / "SafeRoute_Chandigarh_Accident_Data_2020_2026.csv"
crime_path = RAW / "SafeRoute_Chandigarh_Crime_By_Category_2018_2024.csv"
news_path = RAW / "SafeRoute_article_review_queue_1516.csv"

acc = pd.read_csv(acc_path)
crime = pd.read_csv(crime_path)
news = pd.read_csv(news_path)

# Parse dates without silently discarding invalid values.
acc["accident_date_parsed"] = pd.to_datetime(acc["accident_date"], errors="coerce")
acc["location_missing"] = acc["accident_location_as_reported"].isna() | (
    acc["accident_location_as_reported"].astype(str).str.strip() == ""
)
acc["date_invalid"] = acc["accident_date_parsed"].isna()
acc["duplicate_fir_key"] = acc.duplicated(
    subset=["year", "police_station_as_reported", "fir_number"], keep=False
)

summary = [
    ("accident_rows", len(acc)),
    ("accident_exact_duplicate_rows", int(acc.duplicated().sum())),
    ("accident_duplicate_fir_key_rows", int(acc["duplicate_fir_key"].sum())),
    ("accident_missing_location_rows", int(acc["location_missing"].sum())),
    ("accident_invalid_date_rows", int(acc["date_invalid"].sum())),
    ("accident_valid_date_rows", int(acc["accident_date_parsed"].notna().sum())),
    ("crime_rows", len(crime)),
    ("crime_dash_or_missing_numeric_rows", int(crime["cases_numeric"].isna().sum())),
    ("news_rows", len(news)),
    ("news_verified_route_eligible_rows", int(
        news["route_risk_eligible"].astype(str).str.lower().isin(["true", "yes", "1"]).sum()
    )),
    ("news_missing_resolved_coordinates_rows", int(
    (
        news["resolved_latitude"].isna()
        | news["resolved_longitude"].isna()
    ).sum()
)),
]
report = pd.DataFrame(summary, columns=["metric", "value"])
report.to_csv(REPORTS / "stage2_data_audit_summary.csv", index=False)

# Detailed issue queue. Do not delete these records; they are retained for review.
issues = acc.loc[
    acc["location_missing"] | acc["date_invalid"] | acc["duplicate_fir_key"]
].copy()
issues.to_csv(REPORTS / "accident_data_review_queue.csv", index=False)

print("\n=== SAFEROUTE STAGE 2 DATA AUDIT ===")
print(report.to_string(index=False))
print(f"\nSaved: {REPORTS / 'stage2_data_audit_summary.csv'}")
print(f"Saved: {REPORTS / 'accident_data_review_queue.csv'}")
print("\nImportant: an accident FIR is an event record, not a road-exposure or accident-free observation.")
