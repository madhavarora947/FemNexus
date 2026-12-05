# SafeRoute Unsupervised ML Evaluation Report

Generated: 2026-11-15T10:56:18.036108+00:00

## 1. Geographic DBSCAN and K-Means

- Eligible coordinate records used: 92
- DBSCAN: 300 m radius; 1 clusters; 90 isolated/noise records.
- K-Means: k=5; cluster sizes: {'0': 29, '1': 31, '2': 15, '3': 13, '4': 4}.
- Caveat: Input is a source-marked eligible blackspot reference list, not a complete road network or independently validated risk labels.

## 2. TF-IDF + K-Means news analysis

- Source records: 1516; usable text records: 1516.
- Number of text clusters: 8.
- Cluster top terms:
  - Cluster 0 (196 records): theft, theft property, property, snatching, robbery, mohali, police, chandigarh
  - Cluster 1 (43 records): office, stabbed, woman, mohali office, woman stabbed, murder, death, stabbed death
  - Cluster 2 (407 records): crime, crime general, general, times crime, police, mohali, chandigarh, arrested
  - Cluster 3 (109 records): times theft, theft, theft property, hindustan times, hindustan, times, property, mohali
  - Cluster 4 (279 records): accident, road, road accident, accident fatal, fatal, times road, killed, mohali
  - Cluster 5 (120 records): fraud, fraud property, property, rs, chandigarh, cyber, crore, scam
  - Cluster 6 (45 records): assault, sexual, sexual assault, rape, times sexual, raped, girl, rape case
  - Cluster 7 (317 records): murder, murder fatal, fatal, killed, times murder, mohali, murder case, case

- Caveat: Text clusters describe themes only. They do not verify incident locations, incident truth, or route-level risk.

## 3. Local Outlier Factor and PCA

- Accident event records analysed: 1309.
- LOF anomaly records: 16 (1.22%).
- PCA two-component explained variance: 58.70%.
- Features: year_feature, month_feature, day_of_week_feature, is_weekend_feature, victim_count_recorded

## 4. Interpretation and limitations

- These are unsupervised pattern-discovery methods; accuracy, precision, recall, and accident probabilities are not applicable without verified ground-truth labels.
- The accident feature file is explicitly NO_LABEL. LOF is an exploratory outlier comparison, not a validated hazard classifier.
- News clusters are text-only. Unverified/centroid coordinates are not used for mapping or route scoring.
- DBSCAN/K-Means cluster IDs are not severity or risk rankings.
- The existing Isolation Forest model and route inference are not modified by this analysis run.
