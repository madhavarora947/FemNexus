<?php
require_once __DIR__ . '/config/db.php';
$pageTitle = 'FeMnexus | System Check';
$expected = [
  'accident_firs' => ['expected_count'=>1309, 'columns'=>['source_year','record_serial_no','police_station_as_reported','fir_number','accident_date','accident_location_as_reported','candidate_area_name','area_match_status']],
  'crime_annual_category' => ['expected_count'=>72, 'columns'=>['financial_year','crime_category','cases_as_published','cases_numeric','geographic_level']],
  'crime_annual_totals' => ['expected_count'=>6, 'columns'=>['financial_year','published_total_cases','sum_of_category_values','reconciles']],
  'facilities' => ['expected_count'=>null, 'columns'=>['name','facility_type','area_name','latitude','longitude','phone','source_note']],
  'hazard_reports' => ['expected_count'=>null, 'columns'=>['location_name','hazard_type','description','status','created_at']],
  'news_incidents' => ['expected_count'=>1516, 'columns'=>['id','headline','source','link','actual_incident_city','actual_incident_locality','actual_incident_sector','route_risk_eligible','route_risk_use']],
  'risk_assessments' => ['expected_count'=>null, 'columns'=>['location_name','risk_score','risk_level','evidence_json','model_type']],
  'safety_contacts' => ['expected_count'=>null, 'columns'=>[]],
  'users' => ['expected_count'=>null, 'columns'=>['name','email','password_hash','role','created_at']]
];
$results=[]; $dbOk=isset($conn) && $conn instanceof mysqli && !$conn->connect_errno;
if ($dbOk) {
  foreach ($expected as $table=>$spec) {
    $exists=false; $count=null; $missing=[];
    $safeTable=$conn->real_escape_string($table);
    $check=$conn->query("SHOW TABLES LIKE '".$safeTable."'");
    $exists=$check && $check->num_rows>0;
    if ($exists) {
      $r=$conn->query("SELECT COUNT(*) AS n FROM `".$table."`");
      if ($r) $count=(int)$r->fetch_assoc()['n'];
      if ($spec['columns']) {
        $cr=$conn->query("SHOW COLUMNS FROM `".$table."`");
        $actual=[];
        if ($cr) while($c=$cr->fetch_assoc()) $actual[]=$c['Field'];
        $missing=array_values(array_diff($spec['columns'],$actual));
      }
    }
    $countMatch=($spec['expected_count']===null || $count===$spec['expected_count']);
    $ok=$exists && !$missing && $countMatch;
    $results[$table]=['exists'=>$exists,'count'=>$count,'expected'=>$spec['expected_count'],'missing_columns'=>$missing,'ok'=>$ok];
  }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?=htmlspecialchars($pageTitle)?></title><link rel="stylesheet" href="assets/css/style.css">
<style>
.check-wrap{max-width:1100px;margin:35px auto;padding:0 20px}.check-card{background:#fff;border:1px solid #e4e8ef;border-radius:14px;padding:22px;margin:16px 0}.check-table{width:100%;border-collapse:collapse}.check-table th,.check-table td{padding:12px 10px;border-bottom:1px solid #edf0f4;text-align:left;font-size:14px}.check-pill{display:inline-block;border-radius:20px;padding:5px 10px;font-size:12px;font-weight:700}.ok{background:#e6f6ed;color:#176b3a}.bad{background:#fff0e9;color:#9b3b16}.muted-small{color:#687386;font-size:13px}.check-actions{display:flex;gap:10px;flex-wrap:wrap}
</style>
<link rel="stylesheet" href="assets/css/femnexus-navy-contrast.css?v=1">

<style>
/* System check: retain navy background and improve status visibility */
.check-card {
    background: #102f43 !important;
    color: #ffffff !important;
    border-color: #35566b !important;
}

.check-card p,
.check-card li,
.check-card b,
.check-card h2 {
    color: #ffffff !important;
}

.check-table th,
.check-table td {
    color: #ffffff !important;
    border-bottom-color: #35566b !important;
}

.check-table thead th {
    background: #1b4057 !important;
}

.check-table td:nth-child(4) {
    background: #0b2233 !important;
}

.check-pill.ok {
    background: #0b2233 !important;
    color: #ffffff !important;
    border: 1px solid #18b6a5 !important;
}

.check-pill.bad {
    background: #512b2b !important;
    color: #ffffff !important;
}
</style>
</head><body>
<header class="topbar"><a class="brand" href="index.php"><span class="brand-mark">S</span><span>FeMnexus<small>Chandigarh · Mohali</small></span></a><nav><a href="index.php">Back to app</a></nav></header>
<main class="check-wrap"><p class="eyebrow">LOCAL INSTALLATION VALIDATION</p><h1>FeMnexus system check</h1>
<p class="muted">This page checks the local MySQL connection, required tables, key columns and expected imported record counts. It does not modify your database.</p>
<?php if(!$dbOk): ?><section class="check-card"><span class="check-pill bad">DATABASE CONNECTION FAILED</span><p>Check that Apache and MySQL are running and verify credentials in <code>config/db.php</code>.</p></section>
<?php else: ?>
<section class="check-card"><span class="check-pill ok">DATABASE CONNECTED</span><p>Connected to database <b><?=htmlspecialchars($conn->query('SELECT DATABASE() AS d')->fetch_assoc()['d'] ?? 'unknown')?></b>.</p>
<table class="check-table"><thead><tr><th>Table</th><th>Rows found</th><th>Expected reference</th><th>Check</th><th>Missing columns</th></tr></thead><tbody>
<?php foreach($results as $table=>$r): ?><tr><td><code><?=htmlspecialchars($table)?></code></td><td><?= $r['count']===null?'—':number_format($r['count']) ?></td><td><?= $r['expected']===null?'Variable':number_format($r['expected']) ?></td><td><span class="check-pill <?=$r['ok']?'ok':'bad'?>"><?=$r['ok']?'PASS':'CHECK'?></span></td><td><?= $r['missing_columns']?htmlspecialchars(implode(', ',$r['missing_columns'])):($r['exists']?'None':'Table missing') ?></td></tr><?php endforeach; ?>
</tbody></table></section>
<section class="check-card"><h2>Interpretation</h2><ul>
<li>Reference counts 1,309 accident FIRs, 72 crime-category rows, 6 annual crime totals and 1,516 news records match the database screenshot supplied for this check.</li>
<li>Facilities, hazard reports, risk assessments, safety contacts and users are expected to change as the app is used.</li>
<li>A passing table/count check does not verify the accuracy of source records or geographic locations.</li>
<li>Accident sector matches are text references, not confirmed geocoded points. Crime totals are city/UT aggregates, not sector-level figures.</li>
<li>The current risk endpoint is a transparent weighted heuristic, not a trained or validated ML model.</li></ul>
<div class="check-actions"><a class="btn primary" href="index.php">Open FeMnexus</a><a class="btn secondary" href="api/stats.php">Test stats API</a><a class="btn secondary" href="api/facilities.php">Test facilities API</a></div>
</section>
<?php endif; ?></main>
<!-- FeMnexus persistent back navigation -->
<button type="button" class="femnexus-back-button" id="femnexusBackButton"
        aria-label="Go back to the previous page" title="Go back">
  <span aria-hidden="true">←</span><span>Back</span>
</button>
<script>
(() => {
  const backButton = document.getElementById('femnexusBackButton');
  if (!backButton) return;
  backButton.addEventListener('click', () => {
    // Use browser history when it leads to another page; otherwise return to the homepage.
    if (window.history.length > 1 && document.referrer &&
        new URL(document.referrer).origin === window.location.origin) {
      window.history.back();
    } else {
      window.location.href = 'index.php';
    }
  });
})();
</script>

</body></html>
