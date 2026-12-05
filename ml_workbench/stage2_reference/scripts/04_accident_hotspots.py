from pathlib import Path
import pandas as pd
import numpy as np
from sklearn.cluster import DBSCAN

ROOT = Path(__file__).resolve().parents[1]
PROCESSED = ROOT / "datasets" / "processed"
INPUT = PROCESSED / "accidents_geocoded_approved.csv"
OUTPUT = PROCESSED / "accident_hotspot_clusters.csv"

if not INPUT.exists():
    raise SystemExit(
        "STOP: accidents_geocoded_approved.csv does not exist. "
        "Create it only after manually verifying candidate coordinates. "
        "Do not use unverified or placeholder coordinates."
    )

df = pd.read_csv(INPUT)
required = {"latitude_verified", "longitude_verified"}
if not required.issubset(df.columns):
    raise SystemExit(f"Missing required columns: {sorted(required - set(df.columns))}")

df["latitude_verified"] = pd.to_numeric(df["latitude_verified"], errors="coerce")
df["longitude_verified"] = pd.to_numeric(df["longitude_verified"], errors="coerce")
valid = df.dropna(subset=["latitude_verified", "longitude_verified"]).copy()

# Chandigarh/Mohali broad sanity bounds only; these do not prove a point is correct.
valid = valid[
    valid["latitude_verified"].between(30.45, 30.95)
    & valid["longitude_verified"].between(76.55, 76.95)
].copy()

if len(valid) < 5:
    raise SystemExit("Fewer than 5 valid, approved points. More verified locations are needed.")

# DBSCAN uses haversine distance; coordinates must be [latitude, longitude] in radians.
coords_rad = np.radians(valid[["latitude_verified", "longitude_verified"]].to_numpy())
earth_radius_km = 6371.0088
eps_km = 0.30  # exploratory 300 m neighbourhood; test alternatives before reporting.
model = DBSCAN(eps=eps_km / earth_radius_km, min_samples=3, metric="haversine")
valid["cluster_id"] = model.fit_predict(coords_rad)
valid["cluster_type"] = np.where(valid["cluster_id"] == -1, "NOISE_OR_ISOLATED", "HOTSPOT_CANDIDATE")

valid.to_csv(OUTPUT, index=False)
print(f"Approved geocoded records used: {len(valid)}")
print(f"Hotspot clusters found (excluding noise): {valid.loc[valid.cluster_id >= 0, 'cluster_id'].nunique()}")
print(f"Records labelled noise/isolated: {(valid.cluster_id == -1).sum()}")
print(f"Saved: {OUTPUT}")
print("\nInterpretation: clusters show concentrations of recorded FIR events only, not per-km risk.")
