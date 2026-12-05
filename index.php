<?php
require_once __DIR__ . '/includes/auth.php';
$loggedInUser = current_user();
$pageTitle = 'FeMnexus | Safer mobility insights';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
  <link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/femnexus-navy-contrast.css?v=1">
</head>
<style>

/* Weather and emergency facility text visibility fix */
/* Keep existing navy backgrounds and project theme */

#routeWeatherPanel,
#facilityTools {
    color: #f5f1e8 !important;
}

/* Weather heading, update time and information */
#routeWeatherPanel > div > strong,
#weatherUpdated,
#weatherStatus,
#routeWeatherPanel > p {
    color: #f5f1e8 !important;
}

/* Individual weather cards retain white backgrounds and dark text */
#weatherPoints article {
    background: #ffffff !important;
    color: #173044 !important;
}

#weatherPoints article * {
    color: #173044 !important;
}

/* Emergency facilities panel */
#facilityTools > div > strong,
#facilityStatus,
#facilityList,
#facilityList p,
#facilityList th,
#facilityList td,
#facilityList span,
#facilityList strong {
    color: #f5f1e8 !important;
}

/* Keep buttons readable */
#facilityTools button {
    color: #ffffff !important;
}

</style>
<body>
<header class="topbar">
  <a class="brand" href="index.php"><span class="brand-mark">F</span><span>FeMnexus<small>Chandigarh · Mohali</small></span></a>

<nav>
    <a href="emergency.php">Emergency</a>
    <a class="emergency" href="tel:112">Call 112</a>
    <a href="ml_dashboard.php">ML Analytics</a>
    <div class="account-menu">
      <button class="account-trigger" type="button" id="accountMenuButton"
              aria-expanded="false" aria-controls="accountDropdown">
        <span class="account-avatar" aria-hidden="true">👤</span>
        <span>Account</span>
        <span class="account-chevron" aria-hidden="true">▾</span>
      </button>
      <div class="account-dropdown" id="accountDropdown" hidden>
        <?php if ($loggedInUser): ?>
          <div class="account-dropdown-heading">
            <strong><?= htmlspecialchars((string)($loggedInUser['name'] ?? 'User'), ENT_QUOTES, 'UTF-8') ?></strong>
            <small>Signed in</small>
          </div>
          <a href="account.php">My Profile</a>
          <a href="index.php#risk">Risk Check</a>
          <a href="system_check.php">System Check</a>
          <a href="app_feedback.php">App Feedback</a>
          <a href="index.php#reports">Report an Issue</a>
          <a href="website_review.php">Website Review</a>
          <a href="account.php#settings">Settings</a>
          <form method="post" action="logout.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" class="account-logout">Logout</button>
          </form>
        <?php else: ?>
          <div class="account-dropdown-heading"><strong>Welcome to FeMnexus</strong><small>Sign in to manage your account</small></div>
          <a href="login.php">Login</a>
          <a href="signup.php">Create an account</a>
          <a href="index.php#risk">Risk Check</a>
          <a href="system_check.php">System Check</a>
        <?php endif; ?>
      </div>
    </div>
</nav>


</header>
<main>
  <section class="hero">
    <div class="hero-copy">
      <p class="eyebrow">MOBILITY · ROAD AWARENESS · EMERGENCY ACCESS</p>
      <h1>Make informed journeys.<br><span>Know the risks ahead.</span></h1>
      <p class="hero-sub">A model for exploring road-risk indicators and community-reported hazards around Chandigarh and Mohali. Scores are indicative, not a guarantee of safety.</p>
    </div>
  </section>

<section id="route-planner" class="section">
    <div class="section-heading">
      <div>
        <p class="eyebrow">SMART MOBILITY</p>
        <h2>Plan your route</h2>
        <p class="muted">
          Compare available driving routes between locations in Chandigarh and Mohali.
        </p>
      </div>
    </div>

    <div class="content-grid">
      <form id="routeForm" class="card form-card" data-logged-in="<?= $loggedInUser ? '1' : '0' ?>">
        <label for="routeStart">Starting point</label>
        <button type="button" id="useCurrentStart" class="btn secondary">
    <span>📍 Use Current Location</span>
</button>
<label for="startCity">Starting city</label>
<select id="startCity">
    <option value="Chandigarh">Chandigarh</option>
    <option value="Mohali">Mohali</option>
</select>
        <input
          id="routeStart"
          name="start"
          type="text"
          maxlength="150"
          placeholder="e.g., Sector 15, Chandigarh"
          required
        >
        <div class="location-suggestions" id="startSuggestions"></div>

        <label for="routeDestination">Destination</label>
        <button type="button" id="useCurrentDestination" class="btn secondary">
    <span>📍 Use Current Location</span>
</button>
<label for="destinationCity">Destination city</label>
<select id="destinationCity">
    <option value="Chandigarh">Chandigarh</option>
    <option value="Mohali">Mohali</option>
</select>
        <input
          id="routeDestination"
          name="destination"
          type="text"
          maxlength="150"
          placeholder="e.g., Amity University, Mohali"
          required
        >
        <div class="location-suggestions" id="destinationSuggestions"></div>

        <button class="btn primary" type="submit">
          Find available routes
        </button>

        <p class="form-note">
          Route availability and travel times are estimates. Live traffic is not connected.
          A shorter route is not necessarily a safer route.
        </p>

        <div id="routeMessage" class="result-box" hidden aria-live="polite"></div>
        <div id="routeResults" class="route-results"></div>
      </form>

      <div class="card map-card">
        <div class="map-title">
          <div>
            <h3>Route map</h3>
            <p>OpenStreetMap</p>
          </div>
          <span class="pill">Route preview</span>
        </div>
        
<div class="map-picker-controls">
  <p><strong>Select a point on the map</strong></p>
  <p class="form-note">
    Choose which location to set, then click the map.
    Zoom in to select a precise point.
  </p>
  <div class="map-picker-buttons">
    <button type="button" id="pickStart" class="btn secondary">
      Pick starting point
    </button>
    <button type="button" id="pickDestination" class="btn secondary">
      Pick destination
    </button>
    <button type="button" id="cancelMapPick" class="btn secondary" hidden>
      Cancel
    </button>
  </div>
  <p id="mapPickMessage" class="form-note" aria-live="polite">
    Search for a location or choose a point on the map.
  </p>
</div>
<section id="routeWeatherPanel" aria-live="polite" style="margin:12px 0;padding:12px;border:1px solid #dbe5ed;border-radius:12px;background:#f8fbfd;">
  <div style="display:flex;gap:10px;align-items:center;justify-content:space-between;flex-wrap:wrap;">
    <strong>🌦 Weather along selected route</strong>
    <span id="weatherUpdated" class="form-note">Waiting for route selection</span>
  </div>
  <p id="weatherStatus" class="form-note" style="margin:8px 0;">Find a route to load current weather and near-term forecast at points along the selected route.</p>
  <div id="weatherPoints" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:8px;"></div>
  <p class="form-note" style="margin:8px 0 0;">Weather is fetched from Open-Meteo for sampled route points. Conditions can change; this is not a road-condition or safety guarantee.</p>
</section>

<div id="routeMap" style="height: 420px; border-radius: 12px;"></div>

<div class="facility-tools" id="facilityTools" style="margin:12px 0;padding:12px;border:1px solid #dbe5ed;border-radius:12px;background:#f8fbfd;">
  <div style="display:flex;gap:10px;align-items:center;justify-content:space-between;flex-wrap:wrap;">
    <strong>Emergency services near selected route (within 5 km)</strong>
    <button type="button" class="btn secondary small" id="loadFacilitiesBtn">Refresh facility data</button>
  </div>
  <p id="facilityStatus" class="form-note" aria-live="polite" style="margin:8px 0 0;">All three emergency-service categories load automatically when you select a route. No emergency-service markers are displayed on the map; results and distances appear in the table below.</p>
  <div id="facilityList" style="font-size:12px;overflow:auto;"><p class="form-note">Select a route to load nearby emergency services.</p></div>
</div>

        <p class="map-caption">
          Routes are for planning assistance only. Check current road conditions
          and follow local instructions before travelling.
        </p>
      </div>
    </div>
  </section>
  <section id="risk" class="section split-section">
    <div class="section-heading"><div><p class="eyebrow">SECTOR INTELLIGENCE MAP</p><h2>Explore sector-wise information</h2><p class="muted">Select any mapped Chandigarh sector to inspect its boundary attributes and all available accident, crime-news and city-level context. Evidence limitations are shown alongside the figures.</p></div></div>
    <div class="card map-card" style="width:100%;">
      <div class="map-title"><div><h3>Chandigarh sector map</h3><p>Click a sector polygon to load its available records</p></div><span class="pill">Evidence view</span></div>
      <div id="map" style="height:520px;"></div>
      <div id="areaInfoPanel" class="area-info-panel" aria-live="polite" style="margin-top:14px;">
        <div><strong id="areaInfoName">Select a Chandigarh sector</strong><span id="areaFeatureCount">Loading sector boundaries…</span></div>
        <div id="areaInfoDetails"><p>Click a blue sector boundary to display its attributes, accident FIR mentions, classified news candidates and available city-wide context.</p></div>
      </div>
    </div>
    <p class="map-caption">Only data actually present in the project is displayed. Missing sector-level records are labelled unavailable; city-wide statistics and unverified text matches are not presented as confirmed sector totals.</p>
  </section>

  <?php if ($loggedInUser): ?>
  <section id="reports" class="section">
    <div class="section-heading"><div><p class="eyebrow">COMMUNITY INPUT</p><h2>Report an infrastructure issue</h2><p class="muted">Report road or public-infrastructure problems. Reports remain unverified until reviewed; only verified reports contribute to infrastructure analysis.</p></div></div>
    <div class="content-grid">
      <form id="reportForm" class="card form-card" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <label>Location / sector<input name="location_name" required maxlength="150" placeholder="e.g., near Sector 35 market"></label>
        <label>Issue category<select name="hazard_type" required>
          <optgroup label="Road and traffic"><option value="pothole">Pothole / road damage</option><option value="waterlogging">Waterlogging</option><option value="signal">Traffic signal issue</option></optgroup>
          <optgroup label="Public infrastructure"><option value="lighting">Streetlight not working / poor lighting</option><option value="cctv">CCTV camera missing / damaged</option><option value="footpath">Damaged or obstructed footpath</option><option value="public_space">Unsafe or poorly maintained public space</option></optgroup>
          <option value="other">Other safety issue</option>
        </select></label>
        <label>Description<textarea name="description" maxlength="1000" rows="3" placeholder="Describe what you observed; do not include personal details."></textarea></label>
        <label>Attach photo or supporting file <input type="file" name="attachment" accept="image/jpeg,image/png,image/webp,application/pdf" /></label>
        <small class="muted">Optional: JPG, PNG, WEBP or PDF, maximum 5 MB. Do not upload images containing personal or sensitive information.</small>
        <button class="btn primary" type="submit">Submit report</button>
        <p class="muted form-note">Please report only issues you have observed. Do not include personal information. A submitted report is not automatically treated as verified.</p>
        <div id="reportMessage" class="result-box" hidden aria-live="polite"></div>
      </form>
      <div class="card reports-card"><div class="map-title"><h3>Recent community reports</h3><button id="refreshReports" class="btn secondary small" type="button">Refresh</button></div><div id="reportsList" class="reports-list"><p class="muted">Loading reports…</p></div></div>
    </div>
    <div class="infrastructure-assessment card">
      <div class="card form-card incident-report-card">

    <div class="section-heading compact">
        <div>
            <p class="eyebrow">COMMUNITY SAFETY REPORTING</p>
            <h3>Report Any Hazard or Mishappening</h3>
            <p class="muted">
                Report accidents, crimes, suspicious activities or any
                other incident that may affect public safety.
            </p>
        </div>
    </div>

    <form id="incidentReportForm">

        <input type="hidden"
               name="csrf_token"
               value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

        <label>
            Your Name
            <input
                type="text"
                name="reporter_name"
                required
                maxlength="120"
                value="<?= htmlspecialchars((string)($loggedInUser['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                placeholder="Enter your full name">
        </label>

        <label>
            Incident Location
            <input
                type="text"
                name="location_name"
                required
                maxlength="200"
                placeholder="Enter sector, street or exact location">
        </label>

        <label>
            Type of Mishappening
            <select name="incident_type" required>
                <option value="">Select incident type</option>
                <option value="Accident">Road Accident</option>
                <option value="Murder">Murder</option>
                <option value="Assault">Assault</option>
                <option value="Harassment">Harassment</option>
                <option value="Theft">Theft / Robbery</option>
                <option value="Fire">Fire</option>
                <option value="Medical Emergency">Medical Emergency</option>
                <option value="Suspicious Activity">Suspicious Activity</option>
                <option value="Other">Other Mishappening</option>
            </select>
        </label>

        <label>
            Incident Description
            <textarea
                name="description"
                required
                maxlength="3000"
                rows="5"
                placeholder="Describe what happened, when it happened and any relevant details. Avoid including sensitive personal information."></textarea>
        </label>

        <button type="submit" class="btn primary">
            Submit Incident Report
        </button>

        <div id="incidentReportMessage"
             class="result-box"
             hidden
             aria-live="polite"></div>

    </form>

  </section>
  <?php endif; ?>
  
</main>
<footer><div class="brand footer-brand"><span class="brand-mark">F</span><span>FeMnexus<small>Major project</small></span></div><p>For research and demonstration only. In an emergency in India, call <a href="tel:112">112</a>. Do not rely on this prototype for emergency response or route safety guarantees.</p></footer>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="assets/js/app.js?v=route-ml-evidence-20261114-1"></script>
<script>
(() => {
    const form = document.getElementById('incidentReportForm');
    const message = document.getElementById('incidentReportMessage');

    if (!form || !message) return;

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        const button = form.querySelector('button[type="submit"]');

        button.disabled = true;
        button.textContent = 'Submitting...';

        message.hidden = true;

        try {
            const response = await fetch('api/incident_reports.php', {
                method: 'POST',
                body: new FormData(form)
            });

            const result = await response.json();

            if (!response.ok || !result.ok) {
                throw new Error(result.error || 'Could not submit report.');
            }

            message.hidden = false;
            message.className = 'result-box success';
            message.textContent = result.message;

            form.reset();

        } catch (error) {
            message.hidden = false;
            message.className = 'result-box error';
            message.textContent = error.message;

        } finally {
            button.disabled = false;
            button.textContent = 'Submit Incident Report';
        }
    });
})();
</script>
<script>
(() => {
  const button = document.getElementById('accountMenuButton');
  const menu = document.getElementById('accountDropdown');
  if (!button || !menu) return;
  const closeMenu = () => {
    menu.hidden = true;
    button.setAttribute('aria-expanded', 'false');
  };
  button.addEventListener('click', (event) => {
    event.stopPropagation();
    const opening = menu.hidden;
    menu.hidden = !opening;
    button.setAttribute('aria-expanded', String(opening));
  });
  document.addEventListener('click', (event) => {
    if (!menu.contains(event.target) && !button.contains(event.target)) closeMenu();
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') { closeMenu(); button.focus(); }
  });
})();
</script>

<!-- FemNexus persistent back navigation -->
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