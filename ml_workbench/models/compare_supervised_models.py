"""
Guarded model-comparison runner.
It intentionally refuses to train on the supplied event-only FIR table.
Provide a labelled sector/month or road-segment/month dataset with a verified
binary target named risk_event (0/1), and documented non-event observations.
"""
import argparse, os, sys
import pandas as pd
from sklearn.model_selection import train_test_split
from sklearn.compose import ColumnTransformer
from sklearn.preprocessing import OneHotEncoder, StandardScaler
from sklearn.impute import SimpleImputer
from sklearn.pipeline import Pipeline
from sklearn.metrics import (accuracy_score, precision_score, recall_score,
                             f1_score, roc_auc_score, confusion_matrix,
                             classification_report)
from sklearn.linear_model import LogisticRegression
from sklearn.ensemble import RandomForestClassifier
import joblib

def main():
    ap=argparse.ArgumentParser()
    ap.add_argument("--input", required=True, help="Labelled CSV")
    ap.add_argument("--target", default="risk_event")
    ap.add_argument("--output-dir", default="reports/model_comparison")
    args=ap.parse_args()
    df=pd.read_csv(args.input)
    if args.target not in df.columns:
        sys.exit(f"STOP: target column '{args.target}' is missing. No model trained.")
    y=pd.to_numeric(df[args.target],errors="coerce")
    if y.isna().any() or not set(y.unique()).issubset({0,1}):
        sys.exit("STOP: target must contain only verified 0/1 labels with no blanks.")
    if y.nunique()!=2 or y.value_counts().min()<5:
        sys.exit("STOP: need both classes and at least 5 rows in the minority class.")
    # Prevent common leakage / identity fields from entering the model.
    blocked=[c for c in df.columns if c.lower() in {
        "fir_number","record_serial_no","risk_score","risk_level","target",
        "risk_event","accident_location_as_reported","victim_count_reported_in_pdf"
    }]
    X=df.drop(columns=[args.target]+blocked,errors="ignore")
    if X.empty: sys.exit("STOP: no usable feature columns remain.")
    numeric=X.select_dtypes(include="number").columns.tolist()
    categorical=[c for c in X.columns if c not in numeric]
    transformers=[]
    if numeric:
        transformers.append(("num",Pipeline([("imputer",SimpleImputer(strategy="median")),
                                               ("scale",StandardScaler())]),numeric))
    if categorical:
        transformers.append(("cat",Pipeline([("imputer",SimpleImputer(strategy="most_frequent")),
                                                ("onehot",OneHotEncoder(handle_unknown="ignore"))]),categorical))
    prep=ColumnTransformer(transformers)
    X_train,X_test,y_train,y_test=train_test_split(X,y,test_size=.25,random_state=42,stratify=y)
    models={
      "LogisticRegression": LogisticRegression(max_iter=2000,class_weight="balanced"),
      "RandomForest": RandomForestClassifier(n_estimators=400,random_state=42,class_weight="balanced",min_samples_leaf=2)
    }
    try:
        from xgboost import XGBClassifier
        models["XGBoost"]=XGBClassifier(n_estimators=300,max_depth=4,learning_rate=.04,
                                         subsample=.85,colsample_bytree=.85,
                                         eval_metric="logloss",random_state=42)
    except Exception:
        print("XGBoost not installed; compare Logistic Regression and Random Forest only.")
    os.makedirs(args.output_dir,exist_ok=True)
    rows=[]
    for name,model in models.items():
        pipe=Pipeline([("prep",prep),("model",model)])
        pipe.fit(X_train,y_train)
        pred=pipe.predict(X_test)
        prob=pipe.predict_proba(X_test)[:,1] if hasattr(pipe,"predict_proba") else None
        auc=roc_auc_score(y_test,prob) if prob is not None and y_test.nunique()==2 else float("nan")
        rows.append({"model":name,"accuracy":accuracy_score(y_test,pred),
                     "precision":precision_score(y_test,pred,zero_division=0),
                     "recall":recall_score(y_test,pred,zero_division=0),
                     "f1":f1_score(y_test,pred,zero_division=0),"roc_auc":auc})
        joblib.dump(pipe,os.path.join(args.output_dir,name+".joblib"))
        pd.DataFrame(confusion_matrix(y_test,pred)).to_csv(
            os.path.join(args.output_dir,name+"_confusion_matrix.csv"),index=False)
        with open(os.path.join(args.output_dir,name+"_classification_report.txt"),"w") as f:
            f.write(classification_report(y_test,pred,zero_division=0))
    pd.DataFrame(rows).to_csv(os.path.join(args.output_dir,"model_metrics.csv"),index=False)
    print(pd.DataFrame(rows).to_string(index=False))
    print("Holdout is random stratified. For time-ordered deployment claims, also run a chronological holdout.")

if __name__=="__main__":
    main()
