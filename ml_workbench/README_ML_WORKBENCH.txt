SafeRoute ML workbench — Stage 1: data readiness and guarded training

This folder is a preparation package, not a trained predictive model.
The supplied 1,309 accident FIR rows are event-only. The crime data contains
six city-wide annual totals (with category detail). Neither currently provides
a valid sector/month binary risk target with non-event observations.

Files:
- data_audit/: inventory, missingness, reconciliation, blank labelled-data template
- preprocessing/prepare_accident_features.py: reproducible feature preparation
- models/compare_supervised_models.py: guarded comparison runner for Logistic Regression,
  Random Forest, and optional XGBoost once valid 0/1 labels are supplied
- reports/ML_DATA_READINESS_REPORT.txt: methodology and data gaps

Do not use the blank template to invent rows or labels. A risk_event=0 must mean
a properly observed non-event period, not simply "no FIR found". A risk_event=1
must be supported by verified incident data and consistent geographic/time unit.

Install:
  pip install -r models/requirements-ml.txt

The current PHP risk endpoint remains a transparent heuristic. Do not label it
as ML until a trained model is validated and integrated.
