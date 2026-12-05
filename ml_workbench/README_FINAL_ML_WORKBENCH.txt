SAFEROUTE INTEGRATED ML DATA WORKBENCH

This folder consolidates the original SafeRoute project datasets and the separate Stage2 VS Code datasets.
The original website files and database files have been preserved.

QUICK START (Windows PowerShell, from SafeRoute project root)
  py -m venv .venv
  .\.venv\Scripts\Activate.ps1
  python -m pip install --upgrade pip
  pip install -r ml_workbench/requirements-ml.txt
  python ml_workbench/scripts/prepare_integrated_datasets.py

FOLDERS
- datasets/raw: source datasets retained from both uploaded packages
- datasets/processed: reproducible feature tables and safe-use subsets
- reports: audit summary and ML readiness decision
- scripts: integrated preparation script

IMPORTANT
- 1,309 accident FIR rows are events only; there are no verified non-event/exposure rows.
- 1,516 news rows are retained, but zero have a resolved coordinate pair in the supplied master dataset.
- 72 crime category rows are Chandigarh city/UT annual aggregates, not sector-level data.
- 96 official blackspot source rows are retained; only 92 are marked route-proximity eligible and have coordinates within broad bounds.
- DBSCAN output is exploratory clustering of source-marked blackspots, not a trained safety predictor.
- No fabricated labels, coordinates, or zero-risk observations are added.
- Supervised route-risk prediction is not ready until defensible labelled sector/month or road-segment/month observations and exposure data exist.
