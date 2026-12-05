<?php
$pageTitle = 'FeMnexus | ML Model Guide';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($pageTitle) ?></title>
<link rel="stylesheet" href="assets/css/ml-dashboard.css">
<style>
.guide-wrap{max-width:1180px;margin:0 auto;padding:34px 22px 70px}
.guide-hero{padding:30px;border-radius:18px;background:linear-gradient(130deg,#eaf6f5,#f7fbfc);border:1px solid #dce9e9;margin-bottom:22px}
.guide-hero h1{font-size:clamp(28px,4vw,42px);margin:4px 0 10px;color:#172c3b}
.guide-hero p{max-width:850px;color:#627985;line-height:1.7}
.guide-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}
.guide-card{background:#fff;border:1px solid #e1e9ed;border-radius:16px;padding:22px;box-shadow:0 10px 28px rgba(21,54,69,.06)}
.guide-card h2{font-size:20px;margin:4px 0 8px;color:#172c3b}
.guide-card p,.guide-card li{font-size:13px;line-height:1.7;color:#627985}
.guide-card ul{padding-left:19px;margin:8px 0}
.guide-label{font-size:10px;letter-spacing:1.6px;font-weight:800;color:#087f8c}
.guide-card .metric{padding:10px 12px;background:#f3f8f8;border-radius:10px;margin-top:12px;font-size:12px;color:#35535e}
.guide-callout{margin:20px 0;padding:17px 19px;border-radius:12px;background:#fff7e8;border:1px solid #f1e1bd;color:#73561c;font-size:13px;line-height:1.7}
.guide-actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:24px}
.guide-actions a{display:inline-flex;padding:11px 16px;border-radius:10px;text-decoration:none;font-size:13px;font-weight:750}
.guide-primary{background:#087f8c;color:#fff}.guide-secondary{background:#fff;border:1px solid #dce6e9;color:#35535e}
@media(max-width:760px){.guide-grid{grid-template-columns:1fr}.guide-wrap{padding:22px 14px 60px}}
</style>
<link rel="stylesheet" href="assets/css/femnexus-navy-contrast.css?v=1">
</head>
<body>
<header class="ml-topbar">
  <a class="ml-brand" href="index.php"><span class="brand-mark">F</span><span>FeMnexus<small>Chandigarh · Mohali</small></span></a>
  <nav><a href="index.php">Main dashboard</a><a href="emergency.php">Emergency</a><a href="ml_dashboard.php">ML Analytics</a><a class="active" href="ml_model_guide.php">Model Guide</a></nav>
</header>
<main class="guide-wrap">
  <section class="guide-hero">
    <p class="eyebrow">MACHINE LEARNING WORKBENCH · LEARNING GUIDE</p>
    <h1>How the FeMnexus models work</h1>
    <p>This companion page explains the purpose, processing steps, measured outputs and limitations of the algorithms displayed on the main ML Analytics page. Use the main dashboard for live service outputs and quantitative results; use this page to understand the methods behind them.</p>
    <div class="guide-actions">
      <a class="guide-primary" href="ml_dashboard.php">← Back to ML Analytics</a>
      <a class="guide-secondary" href="index.php">Home</a>
    </div>
  </section>

  <div class="guide-callout"><strong>Important:</strong> The current project mainly uses unsupervised learning. There are no verified accident / non-accident target labels supporting supervised accuracy claims. An anomaly or cluster is not a prediction that a road or route is unsafe.</div>

  <section class="guide-grid">
    <article class="guide-card">
      <span class="guide-label">ANOMALY DETECTION · ROUTE EVIDENCE</span>
      <h2>1. Isolation Forest</h2>
      <p><strong>Purpose:</strong> Identify accident records whose feature combinations are unusual compared with the reference data. Isolation Forest isolates observations through randomly selected features and split values; unusual observations tend to be isolated in fewer splits.</p>
      <ul>
        <li>Input: coordinate-bearing accident records transformed into 41 model features in the saved pipeline.</li>
        <li>Configuration recorded for the saved pipeline: 300 trees and contamination 0.10.</li>
        <li>Output: anomaly flags and anomaly scores; a flag means unusual relative to the fitted data, not confirmed severity.</li>
        <li>Route integration: the route-evidence service looks for eligible records in a 500 m corridor and can contribute 10% of the accident sub-score when evidence is available.</li>
      </ul>
      <div class="metric"><strong>Measured benchmark:</strong> 11 of 107 records flagged (10.28%).</div>
    </article>

    <article class="guide-card">
      <span class="guide-label">ANOMALY DETECTION · COMPARISON</span>
      <h2>2. Local Outlier Factor (LOF)</h2>
      <p><strong>Purpose:</strong> Detect observations with a substantially lower local density than their neighbours. It compares each record's local reachability density with the density around nearby records.</p>
      <ul>
        <li>Input: the shared 107-record coordinate-bearing accident benchmark for comparison; the separate analytics view also reports an exploratory 1,309-record run.</li>
        <li>Shared-benchmark settings: 20 neighbours and contamination matched to Isolation Forest at 10.28%.</li>
        <li>Output: local outlier scores / flags for records that differ from their neighbourhood.</li>
        <li>Current role: exploratory model comparison; not connected as an additional live route-score contribution.</li>
      </ul>
      <div class="metric"><strong>Measured benchmark:</strong> 11/107 flagged; 4 flags overlap with Isolation Forest; Jaccard 0.222; score Spearman ρ = 0.766. LOF 80% subsample stability mean pairwise Jaccard = 0.646 across 30 runs.</div>
    </article>

    <article class="guide-card">
      <span class="guide-label">SPATIAL CLUSTERING</span>
      <h2>3. DBSCAN</h2>
      <p><strong>Purpose:</strong> Group nearby geographic points into dense regions without requiring the number of clusters in advance.</p>
      <ul>
        <li>Step 1: represent eligible reference records by their geographic coordinates.</li>
        <li>Step 2: define a neighbourhood radius (epsilon) and minimum number of points.</li>
        <li>Step 3: points with sufficient nearby neighbours form clusters; points that do not meet density criteria are labelled noise.</li>
        <li>Current configuration: 300 m epsilon and min_samples = 2.</li>
      </ul>
      <div class="metric"><strong>Measured output:</strong> 92 eligible points; one cluster containing 2 points and 90 noise points (97.83%). At 2,000 m, the run produced 8 clusters and 7 noise points.</div>
      <p>Noise means “not assigned to a dense cluster under these settings”; it does not mean safe or dangerous.</p>
    </article>

    <article class="guide-card">
      <span class="guide-label">SPATIAL CLUSTERING</span>
      <h2>4. K-Means</h2>
      <p><strong>Purpose:</strong> Partition geographic reference points into a chosen number of groups based on their distance from cluster centroids.</p>
      <ul>
        <li>Step 1: choose k = 5 initial centroids.</li>
        <li>Step 2: assign each point to its nearest centroid.</li>
        <li>Step 3: recompute each centroid from its assigned points and repeat until assignments stabilise.</li>
        <li>Recorded settings: random_state = 42 and n_init = 20.</li>
      </ul>
      <div class="metric"><strong>Measured output:</strong> Cluster sizes 29, 31, 15, 13 and 4. Silhouette = 0.546; Davies–Bouldin = 0.581; Calinski–Harabasz = 197.63.</div>
      <p>Cluster IDs are arbitrary group labels, not risk levels or route rankings.</p>
    </article>

    <article class="guide-card">
      <span class="guide-label">TEXT MINING · NEWS DESCRIPTIONS</span>
      <h2>5. TF-IDF + K-Means</h2>
      <p><strong>Purpose:</strong> Group news descriptions by similarity in their word usage. TF-IDF gives more weight to terms that help distinguish a document from the wider collection.</p>
      <ul>
        <li>Step 1: convert descriptions into unigram and bigram TF-IDF vectors.</li>
        <li>Step 2: group the vectors using K-Means with k = 8.</li>
        <li>Step 3: inspect common terms / descriptions to understand the themes represented by each cluster.</li>
      </ul>
      <div class="metric"><strong>Measured output:</strong> 1,516 descriptions used; 8 clusters; cosine silhouette = 0.0559.</div>
      <p>The low silhouette indicates weak separation in this run. Text clusters do not verify an incident or establish its geographic location.</p>
    </article>

    <article class="guide-card">
      <span class="guide-label">DIMENSIONALITY REDUCTION</span>
      <h2>6. Principal Component Analysis (PCA)</h2>
      <p><strong>Purpose:</strong> Summarise variation across multiple numeric features using a smaller number of components. PCA forms new axes from combinations of the original features.</p>
      <ul>
        <li>Input: 1,309 accident records and 5 numeric features in the reported run.</li>
        <li>Step 1: prepare the numeric feature matrix as required by the pipeline.</li>
        <li>Step 2: calculate principal components that capture directions of greatest variance.</li>
        <li>Step 3: project records onto the first two components for visual exploration.</li>
      </ul>
      <div class="metric"><strong>Measured output:</strong> PC1 explains 35.92%; PC2 explains 22.78%; cumulative variance = 58.70%.</div>
      <p>PCA is a feature-visualisation / reduction technique, not a classifier or accident-risk predictor.</p>
    </article>
  </section>

  <div class="guide-callout"><strong>How to present this in a viva:</strong> Explain that each algorithm solves a different task: Isolation Forest and LOF identify unusual records; DBSCAN and K-Means group geographic points; TF-IDF + K-Means groups text descriptions; PCA compresses feature variation for visual analysis. Their metrics are task-specific and should not be compared as if they were one common accuracy score.</div>

  <div class="guide-actions">
    <a class="guide-primary" href="ml_dashboard.php">Return to main ML Analytics →</a>
    <a class="guide-secondary" href="index.php">Return Home</a>
  </div>
</main>
<footer class="ml-footer">FeMnexus research prototype · Interpret outputs with source and dataset limitations in mind · Emergency in India: <a href="tel:112">112</a></footer>
</body>
</html>
