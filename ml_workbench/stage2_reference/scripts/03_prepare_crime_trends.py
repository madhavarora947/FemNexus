from pathlib import Path
import pandas as pd

ROOT = Path(__file__).resolve().parents[1]
RAW = ROOT / "datasets" / "raw"
PROCESSED = ROOT / "datasets" / "processed"

df = pd.read_csv(RAW / "SafeRoute_Chandigarh_Crime_By_Category_2018_2024.csv")
df["cases_numeric"] = pd.to_numeric(df["cases_numeric"], errors="coerce")
df["is_missing_or_published_dash"] = df["cases_numeric"].isna()

# These are city/UT aggregates. Keep geography label so they cannot be mistaken for sector data.
df["geographic_level"] = df["geographic_level"].fillna("NOT_SPECIFIED")
df.to_csv(PROCESSED / "crime_trends_cleaned_city_aggregate.csv", index=False)

print("Saved city-level crime trend data.")
print("Missing/dash category values retained as NA, not changed to zero.")
print("This dataset must NOT be used as sector-level or route-level crime labels.")
