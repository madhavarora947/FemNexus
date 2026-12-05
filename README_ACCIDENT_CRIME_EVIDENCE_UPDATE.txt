SafeRoute accident evidence + crime context update
=================================================

This package builds on SafeRoute_route_scoring_weather_update. It adds the
official Chandigarh city/UT crime aggregate to each route evidence card as
context only. It is deliberately excluded from route scoring because the
source has no sector-, police-station-, or road-level geography.

Accident evidence remains a proximity count of the 107 provisional geocoded
records within 500 m of each route. The underlying FIR dataset has 1,309 rows;
only 107 currently have coordinates, and those coordinates are not field
verified. These counts are not an accident probability or validated risk
score and are not added to the numeric indicator.

The numeric available-evidence indicator continues to use weather (15%) and
emergency accessibility (15%) from the original 100% framework, normalized
across available factors. Crime (30%), accident risk (25%) and live traffic
(15%) remain unavailable for valid route-level scoring. Do not describe the
partial indicator as a complete safety score.

No Python dependency changes are required by this update. Keep the existing
ml_service/.venv and trained model files.
