from __future__ import annotations
import json, math, warnings
from pathlib import Path
import numpy as np
import pandas as pd
from sklearn.cluster import DBSCAN, KMeans
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.neighbors import LocalOutlierFactor
from sklearn.preprocessing import StandardScaler
from sklearn.decomposition import PCA
from sklearn.metrics import silhouette_score, davies_bouldin_score
import matplotlib
matplotlib.use('Agg')
import matplotlib.pyplot as plt

ROOT = Path(__file__).resolve().parents[1]
RAW = ROOT / 'datasets' / 'raw'
PROCESSED = ROOT / 'datasets' / 'processed'
OUT = ROOT / 'unsupervised_models' / 'outputs'
OUT.mkdir(parents=True, exist_ok=True)
EARTH_KM = 6371.0088

def safe_metric(X, labels):
    labels=np.asarray(labels); unique=set(labels.tolist()); nonnoise=unique-{-1}
    keep=labels!=-1
    if len(nonnoise)<2 or keep.sum()<3 or len(set(labels[keep]))<2:
        return {'silhouette': None, 'davies_bouldin': None}
    try:
        return {'silhouette': round(float(silhouette_score(X[keep], labels[keep])),4),
                'davies_bouldin': round(float(davies_bouldin_score(X[keep], labels[keep])),4)}
    except Exception: return {'silhouette':None,'davies_bouldin':None}

def save_json(name, obj):
    (OUT/name).write_text(json.dumps(obj,indent=2,ensure_ascii=False,default=str),encoding='utf-8')

def run_spatial():
    p=PROCESSED/'official_blackspot_spatial_points_eligible_92.csv'
    df=pd.read_csv(p)
    for c in ['latitude','longitude']: df[c]=pd.to_numeric(df[c],errors='coerce')
    if 'eligible_for_route_proximity' in df:
        elig=df['eligible_for_route_proximity'].astype(str).str.lower().isin(['true','1','yes'])
        df=df[elig].copy()
    df=df.dropna(subset=['latitude','longitude']).copy()
    df=df[df.latitude.between(25,35)&df.longitude.between(70,85)].reset_index(drop=True)
    if len(df)<3: raise ValueError('Not enough eligible coordinate records for spatial clustering')
    coords_rad=np.radians(df[['latitude','longitude']].to_numpy())
    # Geographic DBSCAN: epsilon is 300 metres, with at least 2 points per cluster.
    db=DBSCAN(eps=0.300/EARTH_KM,min_samples=2,metric='haversine',algorithm='ball_tree').fit(coords_rad)
    df['dbscan_cluster']=db.labels_
    df['dbscan_status']=np.where(db.labels_==-1,'noise_or_isolated','clustered')
    sensitivity=[]
    for radius in [300,500,1000,2000,3000,5000]:
        labels=DBSCAN(eps=radius/1000.0/EARTH_KM,min_samples=2,metric='haversine',algorithm='ball_tree').fit_predict(coords_rad)
        sensitivity.append({'eps_metres':radius,'clusters_excluding_noise':len(set(labels)-{-1}),'noise_records':int((labels==-1).sum()),'cluster_sizes':{str(int(i)):int((labels==i).sum()) for i in sorted(set(labels))}})
    df.to_csv(OUT/'dbscan_geographic_hotspots.csv',index=False)
    # K-means in a local metric projection; cluster IDs are descriptive, not risk ranks.
    lat0=float(df.latitude.mean()); x=EARTH_KM*1000*np.radians(df.longitude.to_numpy())*math.cos(math.radians(lat0)); y=EARTH_KM*1000*np.radians(df.latitude.to_numpy())
    xy=np.column_stack([x,y]); k=min(5,max(2,len(df)//8))
    km=KMeans(n_clusters=k,random_state=42,n_init=20).fit(xy)
    df['kmeans_cluster']=km.labels_
    df.to_csv(OUT/'kmeans_eligible_spatial_clusters.csv',index=False)
    summary={'source':p.name,'eligible_coordinate_records_used':len(df),'dbscan':{'eps_metres':300,'min_samples':2,'clusters_excluding_noise':len(set(db.labels_)-{-1}),'noise_records':int((db.labels_==-1).sum()),'cluster_sizes':{str(int(i)):int((db.labels_==i).sum()) for i in sorted(set(db.labels_))},'radius_sensitivity':sensitivity},'kmeans':{'k':k,'cluster_sizes':{str(int(i)):int((km.labels_==i).sum()) for i in range(k)},'meaning':'Unsupervised geographic group IDs; not risk levels.'},'caveat':'Input is a source-marked eligible blackspot reference list, not a complete road network or independently validated risk labels.'}
    save_json('spatial_clustering_evaluation.json',summary)
    # Scatter plot with DBSCAN cluster colouring.
    plt.figure(figsize=(9,6)); plt.scatter(df.longitude,df.latitude,c=df.dbscan_cluster,cmap='tab10',s=35); plt.xlabel('Longitude');plt.ylabel('Latitude');plt.title('DBSCAN geographic clusters (300 m)');plt.grid(alpha=.2);plt.tight_layout();plt.savefig(OUT/'dbscan_geographic_clusters.png',dpi=180);plt.close()
    plt.figure(figsize=(9,6)); plt.scatter(df.longitude,df.latitude,c=df.kmeans_cluster,cmap='tab10',s=35); plt.xlabel('Longitude');plt.ylabel('Latitude');plt.title(f'K-Means geographic clusters (k={k})');plt.grid(alpha=.2);plt.tight_layout();plt.savefig(OUT/'kmeans_geographic_clusters.png',dpi=180);plt.close()
    return summary

def accident_numeric():
    p=PROCESSED/'accident_event_features_NO_LABEL.csv'; df=pd.read_csv(p,low_memory=False)
    cols=['year_feature','month_feature','day_of_week_feature','is_weekend_feature','victim_count_recorded']
    X=pd.DataFrame({c:pd.to_numeric(df[c],errors='coerce') for c in cols if c in df})
    X=X.replace([np.inf,-np.inf],np.nan)
    X=X.fillna(X.median(numeric_only=True)).fillna(0)
    # Remove constant columns; retain interpretable event attributes only.
    X=X.loc[:,X.nunique(dropna=False)>1]
    return df,X

def run_lof_pca():
    df,X=accident_numeric()
    if len(X)<10 or X.shape[1]<2: raise ValueError('Insufficient numeric accident features for LOF/PCA')
    scaler=StandardScaler(); Z=scaler.fit_transform(X)
    n_neighbors=min(20,max(2,len(X)-1))
    lof=LocalOutlierFactor(n_neighbors=n_neighbors,contamination='auto')
    pred=lof.fit_predict(Z); score=-lof.negative_outlier_factor_
    result=df.copy(); result['lof_prediction']=np.where(pred==-1,'local_anomaly','inlier_pattern'); result['lof_anomaly_score']=score
    result.to_csv(OUT/'lof_accident_record_anomalies_NO_LABEL.csv',index=False)
    pca=PCA(n_components=2,random_state=42); comp=pca.fit_transform(Z)
    pc=pd.DataFrame({'principal_component_1':comp[:,0],'principal_component_2':comp[:,1],'lof_prediction':result['lof_prediction'].values})
    pc.to_csv(OUT/'pca_accident_feature_projection_NO_LABEL.csv',index=False)
    plt.figure(figsize=(9,6))
    for label,part in pc.groupby('lof_prediction'):
        plt.scatter(part.principal_component_1,part.principal_component_2,label=label,s=18,alpha=.65)
    plt.xlabel('Principal Component 1');plt.ylabel('Principal Component 2');plt.title('PCA projection of accident-record features');plt.legend();plt.grid(alpha=.2);plt.tight_layout();plt.savefig(OUT/'pca_accident_feature_patterns.png',dpi=180);plt.close()
    ev={'source':'accident_event_features_NO_LABEL.csv','records_analysed':len(df),'features_used':list(X.columns),'lof':{'n_neighbors':n_neighbors,'anomaly_records':int((pred==-1).sum()),'anomaly_fraction':round(float((pred==-1).mean()),4),'warning':'LOF flags locally unusual records; not accident probability or severity prediction.'},'pca':{'components':2,'explained_variance_ratio':[round(float(v),6) for v in pca.explained_variance_ratio_],'total_variance_explained':round(float(pca.explained_variance_ratio_.sum()),6)},'label_status':'NO_LABEL preserved; no supervised target inferred.'}
    save_json('lof_pca_evaluation.json',ev); return ev

def run_news():
    p=RAW/'news_incident_master_1516.csv'; df=pd.read_csv(p,low_memory=False)
    # Text-only analysis: deliberately do not use placeholder city-centroid coordinates.
    headline=df.get('headline',pd.Series('',index=df.index)).fillna('').astype(str)
    crime=df.get('crime_type',pd.Series('',index=df.index)).fillna('').astype(str)
    severity=df.get('severity',pd.Series('',index=df.index)).fillna('').astype(str)
    text=(headline+' '+crime+' '+severity).str.strip()
    valid=text.str.len()>=12; work=df.loc[valid].copy(); corpus=text.loc[valid]
    if len(work)<5: raise ValueError('Not enough usable news text')
    vec=TfidfVectorizer(stop_words='english',ngram_range=(1,2),min_df=2,max_df=.95,max_features=5000,sublinear_tf=True)
    X=vec.fit_transform(corpus)
    k=min(8,max(2,int(round(math.sqrt(len(work)/2)))))
    km=KMeans(n_clusters=k,random_state=42,n_init=20).fit(X)
    work['text_cluster']=km.labels_
    # Ensure outputs explicitly carry no route eligibility claim from text clustering.
    work['analysis_scope']='text_only_cluster_not_route_evidence'
    work.to_csv(OUT/'tfidf_kmeans_news_text_clusters_NO_ROUTE_USE.csv',index=False)
    terms=np.asarray(vec.get_feature_names_out()); clusters=[]
    for i in range(k):
        center=km.cluster_centers_[i]; top=terms[np.argsort(center)[-12:][::-1]].tolist()
        clusters.append({'cluster_id':i,'records':int((km.labels_==i).sum()),'top_terms':top})
    ev={'source':p.name,'source_records':len(df),'usable_text_records':len(work),'excluded_empty_or_short_text':int((~valid).sum()),'method':'TF-IDF (unigrams+bigrams) + KMeans','k':k,'silhouette_cosine':round(float(__import__('sklearn.metrics').metrics.silhouette_score(X,km.labels_,metric='cosine')),4) if len(work)>k and k>1 else None,'clusters':clusters,'route_geolocation_status_counts':df.get('location_verification_status',pd.Series('not_provided',index=df.index)).fillna('not_provided').value_counts().to_dict(),'warning':'Text clusters describe themes only. They do not verify incident locations, incident truth, or route-level risk.'}
    save_json('news_text_clustering_evaluation.json',ev); return ev

def main():
    results={'generated_at_utc':pd.Timestamp.utcnow().isoformat(),'models':{}}
    results['models']['spatial_clustering']=run_spatial()
    results['models']['lof_pca']=run_lof_pca()
    results['models']['news_tfidf_kmeans']=run_news()
    save_json('unsupervised_analysis_summary.json',results)
    lines=['# SafeRoute Unsupervised ML Evaluation Report','',f"Generated: {results['generated_at_utc']}",'','## 1. Geographic DBSCAN and K-Means','']
    s=results['models']['spatial_clustering']; lines += [f"- Eligible coordinate records used: {s['eligible_coordinate_records_used']}",f"- DBSCAN: 300 m radius; {s['dbscan']['clusters_excluding_noise']} clusters; {s['dbscan']['noise_records']} isolated/noise records.",f"- K-Means: k={s['kmeans']['k']}; cluster sizes: {s['kmeans']['cluster_sizes']}.",f"- Caveat: {s['caveat']}",'','## 2. TF-IDF + K-Means news analysis','']
    n=results['models']['news_tfidf_kmeans']; lines += [f"- Source records: {n['source_records']}; usable text records: {n['usable_text_records']}.",f"- Number of text clusters: {n['k']}.",'- Cluster top terms:']
    for c in n['clusters']: lines.append(f"  - Cluster {c['cluster_id']} ({c['records']} records): {', '.join(c['top_terms'][:8])}")
    lines += ['',f"- Caveat: {n['warning']}",'','## 3. Local Outlier Factor and PCA','']
    l=results['models']['lof_pca']; lines += [f"- Accident event records analysed: {l['records_analysed']}.",f"- LOF anomaly records: {l['lof']['anomaly_records']} ({l['lof']['anomaly_fraction']*100:.2f}%).",f"- PCA two-component explained variance: {l['pca']['total_variance_explained']*100:.2f}%.",f"- Features: {', '.join(l['features_used'])}",'','## 4. Interpretation and limitations','', '- These are unsupervised pattern-discovery methods; accuracy, precision, recall, and accident probabilities are not applicable without verified ground-truth labels.', '- The accident feature file is explicitly NO_LABEL. LOF is an exploratory outlier comparison, not a validated hazard classifier.', '- News clusters are text-only. Unverified/centroid coordinates are not used for mapping or route scoring.', '- DBSCAN/K-Means cluster IDs are not severity or risk rankings.', '- The existing Isolation Forest model and route inference are not modified by this analysis run.','']
    (OUT/'UNSUPERVISED_ML_EVALUATION_REPORT.md').write_text('\n'.join(lines),encoding='utf-8')
    print(json.dumps({'output_directory':str(OUT),'summary':results},indent=2,default=str))
if __name__=='__main__': main()
