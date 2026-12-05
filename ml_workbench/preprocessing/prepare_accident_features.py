"""
Prepare event-level accident features for descriptive analysis.
This script does NOT create a risk label and does NOT claim prediction readiness.
Usage:
  python preprocessing/prepare_accident_features.py --input ../assets/data/Chandigarh_Accident_FIR_Records_2020_2026.csv --output data_audit/accident_event_features_prepared.csv
"""
import argparse
import pandas as pd

def main():
    p=argparse.ArgumentParser()
    p.add_argument("--input", required=True)
    p.add_argument("--output", required=True)
    a=p.parse_args()
    df=pd.read_csv(a.input)
    date=pd.to_datetime(df["accident_date"], errors="coerce")
    out=pd.DataFrame({
        "year": date.dt.year,
        "month": date.dt.month,
        "day_of_week": date.dt.dayofweek,
        "is_weekend": date.dt.dayofweek.isin([5,6]).astype("Int64"),
        "police_station_as_reported": df["police_station_as_reported"].astype("string").str.strip(),
        "accident_location_as_reported": df["accident_location_as_reported"].astype("string").str.strip(),
        "fir_sections_as_reported": df["fir_sections_as_reported"].astype("string").str.strip(),
        "time_range_as_reported": df["accident_time_range_as_reported"].astype("string").str.strip(),
        "victim_count_reported_in_pdf": pd.to_numeric(df["victim_count_recorded"], errors="coerce"),
        "source_report": df["source_report"].astype("string"),
        "geolocation_verified": False,
        "risk_target": pd.NA
    })
    out.to_csv(a.output,index=False)
    print(f"Saved {len(out)} event records. No target label was inferred.")

if __name__=="__main__":
    main()
