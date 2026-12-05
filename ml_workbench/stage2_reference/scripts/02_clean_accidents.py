from pathlib import Path
import pandas as pd
import re

ROOT = Path(__file__).resolve().parents[1]
RAW = ROOT / "datasets" / "raw"
PROCESSED = ROOT / "datasets" / "processed"
PROCESSED.mkdir(exist_ok=True)

df = pd.read_csv(RAW / "SafeRoute_Chandigarh_Accident_Data_2020_2026.csv")

# Preserve original columns and create normalized helper columns.
df["accident_date_parsed"] = pd.to_datetime(df["accident_date"], errors="coerce")
df["year_parsed"] = df["accident_date_parsed"].dt.year
df["month"] = df["accident_date_parsed"].dt.month
df["weekday"] = df["accident_date_parsed"].dt.day_name()

def normalize_text(value):
    if pd.isna(value):
        return ""
    value = str(value).upper().strip()
    value = re.sub(r"\s+", " ", value)
    return value

df["location_normalized"] = df["accident_location_as_reported"].apply(normalize_text)
df["police_station_normalized"] = df["police_station_as_reported"].apply(normalize_text)

def parse_time_band(value):
    if pd.isna(value):
        return "UNKNOWN"
    s = str(value).strip()
    # Keep original time range; only assign a broad band when the first time parses.
    m = re.search(r"(\d{1,2}):(\d{2})", s)
    if not m:
        return "UNKNOWN"
    hour = int(m.group(1))
    if not 0 <= hour <= 23:
        return "UNKNOWN"
    if 5 <= hour < 12:
        return "MORNING"
    if 12 <= hour < 17:
        return "AFTERNOON"
    if 17 <= hour < 21:
        return "EVENING"
    return "NIGHT"

df["time_band"] = df["accident_time_range_as_reported"].apply(parse_time_band)
df["location_status"] = df["location_normalized"].apply(
    lambda x: "MISSING" if not x else "NEEDS_GEOCODING_REVIEW"
)
df["date_status"] = df["accident_date_parsed"].apply(
    lambda x: "VALID" if pd.notna(x) else "INVALID_OR_MISSING"
)

# Do not remove duplicate-looking FIRs automatically. Mark for human review.
df["possible_duplicate_key"] = df.duplicated(
    subset=["year", "police_station_as_reported", "fir_number"], keep=False
)

# All records retained, including missing-location records.
df.to_csv(PROCESSED / "accidents_cleaned_all_records.csv", index=False)

# This is a geocoding work queue, not approved coordinates.
queue = df.loc[df["location_normalized"] != "", [
    "record_serial_no", "year", "fir_number",
    "police_station_as_reported", "accident_date",
    "accident_location_as_reported", "location_normalized",
    "location_status"
]].copy()
queue["geocoding_query"] = queue["location_normalized"] + ", Chandigarh, India"
queue["candidate_latitude"] = ""
queue["candidate_longitude"] = ""
queue["geocoding_provider"] = ""
queue["review_status"] = "PENDING_MANUAL_VERIFICATION"
queue["review_notes"] = ""
queue.to_csv(PROCESSED / "accident_geocoding_review_queue.csv", index=False)

print(f"Retained records: {len(df)}")
print(f"Records with location text: {(df['location_normalized'] != '').sum()}")
print(f"Records needing location review: {len(queue)}")
print(f"Records with missing location: {(df['location_normalized'] == '').sum()}")
print(f"Saved cleaned data: {PROCESSED / 'accidents_cleaned_all_records.csv'}")
print(f"Saved review queue: {PROCESSED / 'accident_geocoding_review_queue.csv'}")
print("\nDo not feed candidate coordinates into ML until a human has verified them.")
