const $ = (s) => document.querySelector(s);
async function api(url, options={}) {
  const res = await fetch(url, {headers:{'Content-Type':'application/json'}, ...options});
  const data = await res.json().catch(()=>({ok:false,error:'Invalid server response'}));
  if (!res.ok || data.ok === false) throw new Error(data.error || `Request failed (${res.status})`);
  return data;
}
function esc(value='') {
  return String(value).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}
async function loadStats() {
  try { const d=await api('api/stats.php'); if ($('#reportCount')) $('#reportCount').textContent=d.reports; if ($('#facilityCount')) $('#facilityCount').textContent=d.facilities; if ($('#riskCount')) $('#riskCount').textContent=d.risk_checks; }
  catch { ['#reportCount','#facilityCount','#riskCount'].forEach(s=>{ if ($(s)) $(s).textContent='—'; }); }
}
async function loadReports() {
  const box=$('#reportsList'); if (!box) return; box.innerHTML='<p class="muted">Loading…</p>';
  try {
    const d=await api('api/reports.php');
    if (!d.reports.length) { box.innerHTML='<p class="muted">No reports yet. Community reports will appear here after submission.</p>'; return; }
    box.innerHTML=d.reports.map(r=>`<article class="report-item"><div class="report-top"><b>${esc(r.location_name)}</b><span class="pill">${esc(r.status)}</span></div><div class="report-meta">${esc(({pothole:'Pothole / road damage',waterlogging:'Waterlogging',signal:'Traffic signal issue',lighting:'Streetlight issue',cctv:'CCTV issue',footpath:'Footpath issue',public_space:'Public space issue',other:'Other safety issue'})[r.hazard_type] || r.hazard_type)} · ${esc(r.created_at)}</div><p>${esc(r.description || 'No description supplied.')}</p>${r.attachment_path ? `<p><a href="${esc(r.attachment_path)}" target="_blank" rel="noopener">View attached evidence</a></p>` : ''}</article>`).join('');
  } catch(e) { box.innerHTML=`<p class="error">${esc(e.message)}</p>`; }
}
const reportForm = $('#reportForm');
if (reportForm) reportForm.addEventListener('submit', async (event) => {
  event.preventDefault(); const form=event.currentTarget; const message=$('#reportMessage');
  const data=new FormData(form);
  try { const response=await fetch('api/reports.php',{method:'POST',body:data}); const result=await response.json(); if(!response.ok || result.ok===false) throw new Error(result.error || 'Could not submit report'); message.hidden=false; message.className='result-box success'; message.textContent=result.message; form.reset(); await loadReports(); await loadStats(); }
  catch(e) { message.hidden=false; message.className='result-box error'; message.textContent=e.message; }
});
const refreshReportsButton = $('#refreshReports');
if (refreshReportsButton) refreshReportsButton.addEventListener('click',loadReports);
async function loadInfrastructureAssessment() {
  const summary = document.getElementById('infrastructureSummary');
  const categories = document.getElementById('infrastructureCategories');
  if (!summary || !categories) return;
  summary.innerHTML = '<p class="muted">Loading verified evidence…</p>';
  categories.innerHTML = '';
  try {
    const data = await api('api/infrastructure_analysis.php');
    if (!data.verified_count) {
      summary.innerHTML = '<div class="infrastructure-empty"><strong>Insufficient verified data</strong><span>No infrastructure reports have been verified yet. New submissions will appear in community reports as unverified until reviewed.</span></div>';
      return;
    }
    summary.innerHTML = `<div class="infra-stat"><strong>${esc(data.verified_count)}</strong><span>verified infrastructure reports</span></div><div class="infra-stat"><strong>${esc(data.locations_count)}</strong><span>reported locations</span></div>`;
    categories.innerHTML = data.categories.map(item => `<div class="infra-category"><b>${esc(item.label)}</b><strong>${esc(item.total)}</strong><small>verified reports</small></div>`).join('');
  } catch (error) {
    summary.innerHTML = `<p class="error">${esc(error.message)}</p>`;
  }
}
const infraRefresh = document.getElementById('refreshInfrastructure');
if (infraRefresh) infraRefresh.addEventListener('click', loadInfrastructureAssessment);
loadInfrastructureAssessment();
if (window.L) {
  const map=L.map('map').setView([30.7333,76.7794],12);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'&copy; OpenStreetMap contributors'}).addTo(map);

  const areaNameBox = document.getElementById('areaInfoName');
  const areaCountBox = document.getElementById('areaFeatureCount');
  const areaDetailsBox = document.getElementById('areaInfoDetails');

  fetch('assets/data/Chandigarh_Sectors.geojson')
    .then(response => {
      if (!response.ok) throw new Error('GeoJSON request failed (' + response.status + ').');
      return response.json();
    })
    .then(geojson => {
      const features = Array.isArray(geojson.features) ? geojson.features : [];
      if (areaCountBox) areaCountBox.textContent = features.length + ' supplied geographical features';

      const areaLayer = L.geoJSON(geojson, {
        style: function () {
          return { color:'#3977c8', weight:1.5, fillColor:'#bcd6f8', fillOpacity:0.28 };
        },
        onEachFeature: function (feature, layer) {
          const p = feature.properties || {};
          const name = p.Sector_nam || 'Unnamed area';
          layer.bindTooltip(String(name), { sticky:true });
          layer.on('click', function () {
            areaLayerReset();
            layer.setStyle({ color:'#174b91', weight:3, fillColor:'#8db8f4', fillOpacity:0.62 });
            if (areaNameBox) areaNameBox.textContent = String(name);
            if (areaDetailsBox) {
              const details = [
                p.Ward_name ? 'Ward: ' + p.Ward_name : '',
                p.Zone_name ? 'Zone: ' + p.Zone_name : '',
                p.Area !== undefined && p.Area !== null ? 'Area attribute: ' + p.Area : '',
                'Official boundary verification: pending'
              ].filter(Boolean);
              areaDetailsBox.textContent = details.join(' · ');
            }

            // Show accident FIRs only where the reported location contains
            // one explicit sector reference. These matches remain unverified.
            if (areaDetailsBox) {
              const areaKey = String(name).trim();
              fetch('api/accidents.php?area=' + encodeURIComponent(areaKey))
                .then(response => response.json())
                .then(data => {
                  if (!data.ok) {
                    areaDetailsBox.textContent += ' · Accident evidence not loaded: ' + (data.error || 'unknown error');
                    return;
                  }
                  const count = Number(data.explicit_sector_reference_count || 0);
                  const period = data.first_record_date && data.last_record_date
                    ? ` (${data.first_record_date} to ${data.last_record_date})`
                    : '';
                  const evidenceText = count > 0
                    ? `Reported accident FIR location text explicitly mentions this sector: ${count}${period}.`
                    : 'No FIR location text with a single explicit reference to this sector was matched.';
                  areaDetailsBox.textContent += ' · ' + evidenceText +
                    ' These are unverified text matches, not confirmed sector totals.';
                })
                .catch(() => {
                  areaDetailsBox.textContent += ' · Accident evidence could not be loaded. Check the accident table import.';
                });
            }

            // Show the supplied sector-classified news evidence for the selected polygon.
            // These are review candidates, not verified crime totals or point events.
            if (areaDetailsBox) {
              const selectedSector = String(name).match(/\d+/)?.[0] || '';
              fetch('assets/data/crime_sector_evidence.json')
                .then(response => {
                  if (!response.ok) throw new Error('Sector evidence file could not be loaded');
                  return response.json();
                })
                .then(data => {
                  const rows = Array.isArray(data.counts_by_city_sector) ? data.counts_by_city_sector : [];
                  const match = rows.find(row =>
                    String(row.city || '').toLowerCase() === 'chandigarh' &&
                    String(row.sector || '').replace(/\D/g, '') === selectedSector
                  );
                  const count = Number(match?.news_records || 0);
                  const total = Number(data.classified_candidate_records || 0);
                  const sourceTotal = Number(data.source_record_total || 0);
                  areaDetailsBox.textContent += ` · Crime-related news evidence: ${count} sector ${selectedSector || name} review candidate(s) in the classified dataset (${total} candidates classified from ${sourceTotal} source records). These are unverified news matches, not confirmed crime counts.`;
                })
                .catch(error => {
                  areaDetailsBox.textContent += ' · Sector news evidence could not be loaded: ' + error.message;
                });
            }

            // Keep the database review-status count as a separate provenance check.
            if (areaDetailsBox) {
              fetch('api/news_incidents.php?area=' + encodeURIComponent(String(name).trim()))
                .then(response => response.json())
                .then(data => {
                  if (!data.ok) {
                    areaDetailsBox.textContent += ' · Database review status unavailable: ' + (data.error || 'unknown error');
                    return;
                  }
                  areaDetailsBox.textContent += ` Database match: ${Number(data.area_level_candidate_records || 0)} area-level records; ${Number(data.reviewed_source_records || 0)} with reviewed source evidence.`;
                })
                .catch(() => {
                  areaDetailsBox.textContent += ' Database review status could not be loaded.';
                });
            }

            // Crime source is an annual Chandigarh-wide aggregate, not sector data.
            // Display it only as city-level context for the selected map area.
            if (areaDetailsBox) {
              fetch('api/crime.php')
                .then(response => response.json())
                .then(data => {
                  if (!data.ok) {
                    areaDetailsBox.textContent += ' · City-level crime context not loaded: ' + (data.error || 'unknown error');
                    return;
                  }
                  if (data.latest_total === null) {
                    areaDetailsBox.textContent += ' · ' + data.note;
                    return;
                  }
                  areaDetailsBox.textContent +=
                    ` · Chandigarh-wide crime context (${data.latest_year}): ${Number(data.latest_total).toLocaleString('en-IN')} reported cases. This is a city/UT aggregate, NOT a count for ${String(name)}. ${data.note}`;
                })
                .catch(() => {
                  areaDetailsBox.textContent += ' · City-level crime context could not be loaded. Check the crime table import.';
                });
            }
          });
        }
      }).addTo(map);

      function areaLayerReset() {
        if (areaLayer) areaLayer.setStyle({ color:'#3977c8', weight:1.5, fillColor:'#bcd6f8', fillOpacity:0.28 });
      }

      if (areaLayer.getBounds().isValid()) {
        map.fitBounds(areaLayer.getBounds(), { padding:[12,12] });
      }
    })
    .catch(error => {
      if (areaCountBox) areaCountBox.textContent = 'Area boundaries could not be loaded';
      if (areaDetailsBox) areaDetailsBox.textContent = error.message + ' Check the assets/data/Chandigarh_Sectors.geojson path.';
      console.error('SafeRoute Chandigarh GeoJSON:', error);
    });
}
loadStats(); loadReports();

/* ================================
   SAFEROUTE ROUTE PLANNER
================================ */

const routeForm = $('#routeForm');

if (routeForm) {
  const routeMessage = $('#routeMessage');
  const routeResults = $('#routeResults');

  let routeMap = null;
  let routeLayers = [];

  // Unsupervised ML output generated by the SafeRoute Python workbench.
  // These are anomaly-pattern flags, NOT verified accident-risk labels.
  let routeMLRecords = [];
  let routeMLLoadPromise = null;

  function loadRouteMLRecords() {
    if (!routeMLLoadPromise) {
      routeMLLoadPromise = fetch('assets/data/accident_ml_data.json')
        .then(response => {
          if (!response.ok) throw new Error('ML accident data could not be loaded');
          return response.json();
        })
        .then(data => {
          routeMLRecords = Array.isArray(data) ? data : [];
          console.info('SafeRoute route ML data loaded:', routeMLRecords.length);
          return routeMLRecords;
        })
        .catch(error => {
          routeMLRecords = [];
          console.warn('SafeRoute ML data unavailable:', error.message);
          return routeMLRecords;
        });
    }
    return routeMLLoadPromise;
  }

  // Initialize a separate map for route planning.
  if (window.L && $('#routeMap')) {
    routeMap = L.map('routeMap').setView([30.7046, 76.7179], 11);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; OpenStreetMap contributors'
    }).addTo(routeMap);
  }

  // Emergency services are fetched from OpenStreetMap and displayed only in the table below the map.
  const facilityStatus = document.getElementById('facilityStatus');
  const facilityList = document.getElementById('facilityList');
  const loadFacilitiesBtn = document.getElementById('loadFacilitiesBtn');
  // Emergency services are intentionally NOT rendered on the map. They are shown in the table below it.
  let loadedFacilities = [];
  // Include services up to 5 km from the selected route.
  const FACILITY_ROUTE_BUFFER_METRES = 5000;
  let activeFacilityRouteCoordinates = null;
  let facilitiesLoading = false;

  const facilityCategories = [
    { key: 'hospital', label: 'Hospitals', icon: '🏥' },
    { key: 'police', label: 'Police stations', icon: '🚓' },
    { key: 'fire_station', label: 'Fire stations', icon: '🚒' }
  ];
let activeFacilityCategory = 'all';

  // Approximate shortest distance from a facility to the selected route polyline.
  // Local equirectangular projection is sufficiently accurate for this city-scale filter.
  function distanceToSelectedRouteMetres(lat, lon) {
    const points = activeFacilityRouteCoordinates;
    if (!Array.isArray(points) || points.length < 2) return Infinity;

    const earth = 6371000;
    const rad = Math.PI / 180;
    const refLat = lat * rad;
    const px = earth * lon * rad * Math.cos(refLat);
    const py = earth * lat * rad;
    let minDistance = Infinity;

    for (let i = 1; i < points.length; i++) {
      const [lon1, lat1] = points[i - 1];
      const [lon2, lat2] = points[i];
      const ax = earth * lon1 * rad * Math.cos(refLat);
      const ay = earth * lat1 * rad;
      const bx = earth * lon2 * rad * Math.cos(refLat);
      const by = earth * lat2 * rad;
      const dx = bx - ax, dy = by - ay;
      const lengthSquared = dx * dx + dy * dy;
      const t = lengthSquared ? Math.max(0, Math.min(1, ((px - ax) * dx + (py - ay) * dy) / lengthSquared)) : 0;
      const nearestX = ax + t * dx;
      const nearestY = ay + t * dy;
      minDistance = Math.min(minDistance, Math.hypot(px - nearestX, py - nearestY));
    }
    return minDistance;
  }

  
function googleMapsDirectionsUrl(item) {
    const points = activeFacilityRouteCoordinates;

    const origin = Array.isArray(points) && points.length
        ? Number(points[0][1]) + ',' + Number(points[0][0])
        : '';

    const destination =
        Number(item.lat) + ',' + Number(item.lon);

    const params = new URLSearchParams({
        api: '1',
        destination: destination,
        travelmode: 'driving'
    });

    if (origin) {
        params.set('origin', origin);
    }

    return 'https://www.google.com/maps/dir/?' + params.toString();
}


  function renderFacilities() {
    if (!facilityList) return;

    if (!activeFacilityRouteCoordinates) {
        facilityList.innerHTML =
            '<p class="form-note">Find and select a route to load nearby emergency services.</p>';

        if (facilityStatus) {
            facilityStatus.textContent =
                'Emergency services will load automatically after a route is selected.';
        }
        return;
    }

    const nearbyFacilities = loadedFacilities
        .map(item => ({
            ...item,
            distanceFromRoute: distanceToSelectedRouteMetres(
                Number(item.lat),
                Number(item.lon)
            )
        }))
        .filter(item =>
            Number.isFinite(item.distanceFromRoute) &&
            item.distanceFromRoute <= FACILITY_ROUTE_BUFFER_METRES
        )
        .sort((a, b) =>
            a.distanceFromRoute - b.distanceFromRoute
        );

    const counts = facilityCategories.map(category => ({
        ...category,
        count: nearbyFacilities.filter(
            f => f.category === category.key
        ).length,
        state: facilityCategoryLoadState.get(category.key) || 'pending'
    }));

    // Show a maximum of 10 facilities per category.
    // In All Services mode, show up to 10 from each category.
    const visibleFacilities = activeFacilityCategory === 'all'
        ? facilityCategories.flatMap(category =>
            nearbyFacilities
                .filter(f => f.category === category.key)
                .slice(0, 10)
        )
        : nearbyFacilities
            .filter(f => f.category === activeFacilityCategory)
            .slice(0, 10);

    const tableRows = visibleFacilities.map(item => {
        const category = facilityCategories.find(
            c => c.key === item.category
        );

        const label = category ? category.label : item.category;
        const directions = googleMapsDirectionsUrl(item);

        return `
            <tr>
                <td>${escapeHtml(category ? category.icon + ' ' + label : label)}</td>
                <td><strong>${escapeHtml(item.name || label)}</strong></td>
                <td>${escapeHtml(item.address || 'Address not provided')}</td>
                <td>${Math.round(item.distanceFromRoute).toLocaleString()} m</td>
                <td>
                    <a href="${directions}" target="_blank"
                       rel="noopener noreferrer">Directions</a>
                </td>
            </tr>
        `;
    }).join('');

    const categoryCards = counts.map(category => {
        const selected = activeFacilityCategory === category.key;

        const loaded = category.state === 'live' ||
                       category.state === 'cached';

        return `
            <button
                type="button"
                data-facility-filter="${category.key}"
                aria-pressed="${selected}"
                style="
                    padding:10px;
                    border:2px solid ${selected ? '#078b98' : '#dbe5ed'};
                    border-radius:9px;
                    background:${selected ? '#e9f8fa' : '#ffffff'};
                    text-align:left;
                    cursor:pointer;
                    color:#173044;
                "
            >
                <strong>${escapeHtml(category.label)}</strong>
                <div style="font-size:20px;font-weight:700;margin-top:4px;">
                    ${loaded ? category.count : '…'}
                </div>
                <small>${loaded ? 'Loaded · Click to view' :
                    category.state === 'failed' ? 'Unavailable' : 'Loading'}</small>
            </button>
        `;
    }).join('');

    const allSelected = activeFacilityCategory === 'all';

    facilityList.innerHTML = `
        <div style="
            display:grid;
            grid-template-columns:repeat(auto-fit,minmax(130px,1fr));
            gap:8px;
            margin:10px 0;
        ">
            ${categoryCards}
        </div>

        <button
            type="button"
            data-facility-filter="all"
            aria-pressed="${allSelected}"
            style="
                padding:7px 12px;
                margin:0 0 10px;
                border:1px solid #078b98;
                border-radius:7px;
                background:${allSelected ? '#078b98' : '#ffffff'};
                color:${allSelected ? '#ffffff' : '#078b98'};
                cursor:pointer;
                font-weight:600;
            "
        >
            All services
        </button>

        <div style="
            overflow-x:auto;
            max-height:360px;
            overflow-y:auto;
            border:1px solid #dbe5ed;
            border-radius:8px;
        ">
            <table style="
                width:100%;
                border-collapse:collapse;
                min-width:650px;
                font-size:13px;
            ">
                <thead>
                    <tr style="
                        position:sticky;
                        top:0;
                        background:#eef4f8;
                        text-align:left;
                    ">
                        <th style="padding:9px;">Service</th>
                        <th style="padding:9px;">Name</th>
                        <th style="padding:9px;">Address</th>
                        <th style="padding:9px;">Distance from route</th>
                        <th style="padding:9px;">Map directions</th>
                    </tr>
                </thead>
                <tbody>
                    ${tableRows || `
                        <tr>
                            <td colspan="5" style="padding:12px;">
                                No facilities available for this category.
                            </td>
                        </tr>
                    `}
                </tbody>
            </table>
        </div>

        <p class="form-note" style="margin-top:8px;">
            Showing a maximum of 10 facilities per category within 5 km
            of the selected route. Data is supplied by Geoapify.
            Verify critical information before relying on it.
        </p>
    `;

    if (facilityStatus) {
        const loaded = counts.filter(c =>
            c.state === 'live' || c.state === 'cached'
        ).length;

        facilityStatus.textContent =
            `${loaded}/3 emergency-service categories checked. ` +
            `${nearbyFacilities.length} facilities retrieved within 5 km.`;
    }
}

if (facilityList) {
    facilityList.addEventListener('click', function(event) {
        const card = event.target.closest('[data-facility-filter]');

        if (!card) return;

        activeFacilityCategory = card.dataset.facilityFilter;

        renderFacilities();
    });
}

  function escapeHtml(value) {
    return String(value || '').replace(/[&<>"']/g, ch => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    }[ch]));
  }

  function facilitySearchBbox() {
    const coords = activeFacilityRouteCoordinates;
    if (!Array.isArray(coords) || coords.length < 2) return null;
    const lons = coords.map(p => Number(p[0])).filter(Number.isFinite);
    const lats = coords.map(p => Number(p[1])).filter(Number.isFinite);
    if (!lons.length || !lats.length) return null;
    // Five-kilometre corridor buffer; add a small safety margin for latitude/longitude conversion.
    const latPad = 0.050;
    const midLat = (Math.min(...lats) + Math.max(...lats)) / 2;
    const lonPad = 0.050 / Math.max(0.75, Math.cos(midLat * Math.PI / 180));
    return [Math.min(...lats)-latPad, Math.min(...lons)-lonPad,
            Math.max(...lats)+latPad, Math.max(...lons)+lonPad]
      .map(v => Number(v.toFixed(4))).join(',');
  }

  async function fetchFacilitiesWithTimeout(endpoint, query, timeoutMs) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), timeoutMs)
    try {
      const response = await fetch(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
        body: 'data=' + encodeURIComponent(query),
        signal: controller.signal
      });
      if (!response.ok) throw new Error('HTTP ' + response.status);
      return await response.json();
    } finally { clearTimeout(timer); }
  }

  // One same-origin PHP request fetches all emergency-service categories together.
  // This avoids browser CORS failures and avoids three slow independent requests.
  const facilityCategoryLoadState = new Map();
  let facilityDataReady = false;
  let facilityLoadedRouteBbox = null;
  let facilityRequestToken = 0;
  const facilityCacheTtl = 12 * 60 * 60 * 1000;
  // Bridge async facility loading to route-safety cards defined inside the route submit handler.
  let refreshRouteSafetyCardsCallback = null;

  function facilityCacheKey(bbox) { return 'saferoute_facilities_bundle_v1_' + bbox; }

  
async function loadEmergencyFacilities(forceRefresh = false) {
    if (!routeMap || !facilityStatus) return;

    const points = activeFacilityRouteCoordinates;

    if (!Array.isArray(points) || points.length < 2) {
        facilityStatus.textContent = 'Find and select a route first.';
        return;
    }

    const validPoints = points.filter(p =>
        Array.isArray(p) &&
        Number.isFinite(Number(p[0])) &&
        Number.isFinite(Number(p[1]))
    );

    if (validPoints.length < 2) {
        facilityStatus.textContent = 'Invalid route coordinates.';
        return;
    }

    const requestToken = ++facilityRequestToken;
    const requestBbox = facilitySearchBbox();

    facilityCategoryLoadState.clear();

    facilityDataReady = false;

facilityCategoryLoadState.clear();

facilityCategories.forEach(category => {
    facilityCategoryLoadState.set(category.key, 'loading');
});

loadedFacilities = [];
renderFacilities();

    facilityStatus.textContent =
        'Requesting hospitals, police stations and fire stations...';

    try {
        const response = await fetch('api/emergency_services.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                route: validPoints
            }),
            cache: 'no-store'
        });

        const responseText = await response.text();

        let payload;

        try {
            payload = JSON.parse(responseText);
        } catch (error) {
            throw new Error(
                'Invalid API response: ' + responseText.slice(0, 200)
            );
        }

        if (!response.ok || !payload.success) {
            throw new Error(
                payload.error || 'Emergency services request failed.'
            );
        }

        if (
            requestToken !== facilityRequestToken ||
            requestBbox !== facilitySearchBbox()
        ) {
            return;
        }

        const converted = [];

        (payload.features || []).forEach((feature, index) => {
            const properties = feature.properties || {};
            const coordinates =
                feature.geometry?.coordinates || [];

            const lat = Number(
                properties.lat ?? coordinates[1]
            );

            const lon = Number(
                properties.lon ?? coordinates[0]
            );

            if (!Number.isFinite(lat) || !Number.isFinite(lon)) {
                return;
            }

            const categories =
                Array.isArray(properties.categories)
                    ? properties.categories
                    : [];

            let category = null;

            if (categories.some(c =>
                c.startsWith('healthcare.hospital')
            )) {
                category = 'hospital';
            } else if (categories.some(c =>
                c.startsWith('service.police')
            )) {
                category = 'police';
            } else if (categories.some(c =>
                c.startsWith('service.fire_station')
            )) {
                category = 'fire_station';
            }

            if (!category) return;

            converted.push({
                type: 'geoapify',

                id: String(
                    properties.place_id ||
                    `facility-${index}-${lat}-${lon}`
                ),

                lat: lat,
                lon: lon,

                tags: {
                    amenity: category,

                    name:
                        properties.name ||
                        properties.address_line1 ||
                        'Unnamed facility',

                    'addr:full':
                        properties.formatted ||
                        properties.address_line2 ||
                        '',

                    phone:
                        properties.datasource?.raw?.phone || ''
                }
            });
        });

        loadedFacilities = [];

        mergeFacilityElements(converted);

        facilityCategories.forEach(category => {
            facilityCategoryLoadState.set(category.key, 'live');
        });
facilityDataReady = true;
        renderFacilities();
        if (typeof refreshRouteSafetyCardsCallback === 'function') {
            refreshRouteSafetyCardsCallback();
        }

        const nearby = loadedFacilities.filter(facility =>
            distanceToSelectedRouteMetres(
                Number(facility.lat),
                Number(facility.lon)
            ) <= FACILITY_ROUTE_BUFFER_METRES
        );

        facilityStatus.textContent =
            nearby.length +
            ' emergency services retrieved within 5 km of the selected route.';

    } catch (error) {

        if (requestToken !== facilityRequestToken) return;

        facilityCategories.forEach(category => {
            facilityCategoryLoadState.set(category.key, 'failed');
        });
facilityDataReady = false;
        loadedFacilities = [];

        renderFacilities();
        if (typeof refreshRouteSafetyCardsCallback === 'function') {
            refreshRouteSafetyCardsCallback();
        }

        facilityStatus.textContent =
            'Emergency-service request failed: ' + error.message;

        console.error(
            'SafeRoute emergency services error:',
            error
        );
    }
}


  function mergeFacilityElements(elements) {
    const byKey = new Map(loadedFacilities.map(item => [item.osmKey, item]));
    elements.forEach(el => {
      const tags = el.tags || {};
      const category = tags.amenity;
      const lat = Number(el.lat ?? (el.center && el.center.lat));
      const lon = Number(el.lon ?? (el.center && el.center.lon));
      const key = el.type + '/' + el.id;
      if (!['hospital', 'police', 'fire_station'].includes(category) ||
          !Number.isFinite(lat) || !Number.isFinite(lon)) return;
      const address = ([tags['addr:full'], [tags['addr:street'], tags['addr:suburb'], tags['addr:city']].filter(Boolean).join(', ')].find(Boolean) || '');
      byKey.set(key, {category, lat, lon, name: tags.name || '', address,
        phone: tags.phone || tags['contact:phone'] || '', osmKey: key});
    });
    loadedFacilities = Array.from(byKey.values());
  }


  if (loadFacilitiesBtn) loadFacilitiesBtn.addEventListener('click', () => loadEmergencyFacilities(true));

  // Facilities are fetched automatically after a route is selected; no city-wide startup request.
  // Map point selection for route start and destination.
  let pickingLocation = null;
  let startPickMarker = null;
  let destinationPickMarker = null;

  const pickStartButton = document.getElementById('pickStart');
  const pickDestinationButton = document.getElementById('pickDestination');
  const cancelPickButton = document.getElementById('cancelMapPick');
  const pickMessage = document.getElementById('mapPickMessage');

  function beginMapPick(type) {
    pickingLocation = type;

    if (pickMessage) {
      pickMessage.textContent =
        type === 'start'
          ? 'Click the map to select your starting point.'
          : 'Click the map to select your destination.';
    }

    if (cancelPickButton) cancelPickButton.hidden = false;
  }

  if (pickStartButton) {
    pickStartButton.addEventListener('click', () => beginMapPick('start'));
  }

  if (pickDestinationButton) {
    pickDestinationButton.addEventListener(
      'click',
      () => beginMapPick('destination')
    );
  }

  if (cancelPickButton) {
    cancelPickButton.addEventListener('click', () => {
      pickingLocation = null;
      cancelPickButton.hidden = true;

      if (pickMessage) {
        pickMessage.textContent = 'Map selection cancelled.';
      }
    });
  }

  if (routeMap) {
    routeMap.on('click', async event => {
      if (!pickingLocation) return;

      const type = pickingLocation;
      const lat = event.latlng.lat;
      const lon = event.latlng.lng;

      const input = document.getElementById(
        type === 'start' ? 'routeStart' : 'routeDestination'
      );

      const markerName =
        type === 'start' ? 'Starting point' : 'Destination';

      const marker = L.marker([lat, lon], {
        draggable: true
      }).addTo(routeMap);

      marker.bindPopup(markerName).openPopup();

      if (type === 'start') {
        if (startPickMarker) routeMap.removeLayer(startPickMarker);
        startPickMarker = marker;
      } else {
        if (destinationPickMarker) {
          routeMap.removeLayer(destinationPickMarker);
        }
        destinationPickMarker = marker;
      }

      function saveCoordinates(position) {
        input.dataset.lat = position.lat;
        input.dataset.lon = position.lng;
      }

      saveCoordinates(event.latlng);

      marker.on('dragend', () => {
        saveCoordinates(marker.getLatLng());
      });

      pickingLocation = null;
      if (cancelPickButton) cancelPickButton.hidden = true;

      // Reverse-geocode the selected point for a readable address.
      if (pickMessage) {
        pickMessage.textContent = 'Finding the nearest mapped address…';
      }

      try {
        const url = new URL(
          'https://nominatim.openstreetmap.org/reverse'
        );

        url.searchParams.set('format', 'jsonv2');
        url.searchParams.set('lat', lat);
        url.searchParams.set('lon', lon);
        url.searchParams.set('zoom', '18');

        const response = await fetch(url.toString());

        if (response.ok) {
          const data = await response.json();

          if (data.display_name) {
            input.value = data.display_name;
            marker.bindPopup(data.display_name);
          }
        }

        if (pickMessage) {
          pickMessage.textContent =
            'Point selected. You can drag its marker to refine the position.';
        }
      } catch (error) {
        if (pickMessage) {
          pickMessage.textContent =
            'Coordinates selected. The address could not be retrieved.';
        }
      }
    });
  }
/* Use the device's current GPS location */

let currentLocationMarker = null;

function useCurrentLocation(inputId, messageId) {
    const input = document.getElementById(inputId);
    const message = document.getElementById(messageId);

    if (!navigator.geolocation) {
        alert("Your browser does not support location access.");
        return;
    }

    input.placeholder = "Detecting your location...";

    navigator.geolocation.getCurrentPosition(
        async function (position) {
            const lat = position.coords.latitude;
            const lon = position.coords.longitude;

            // Store precise coordinates for route calculation
            input.dataset.lat = lat;
            input.dataset.lon = lon;

            // Show the location on the map
            routeMap.setView([lat, lon], 16);

            if (currentLocationMarker) {
                routeMap.removeLayer(currentLocationMarker);
            }

            currentLocationMarker = L.marker([lat, lon])
                .addTo(routeMap)
                .bindPopup("Your current location")
                .openPopup();

            // Try to find a readable address
            try {
                const url = new URL(
                    "https://nominatim.openstreetmap.org/reverse"
                );

                url.searchParams.set("format", "jsonv2");
                url.searchParams.set("lat", lat);
                url.searchParams.set("lon", lon);

                const response = await fetch(url.toString());
                const data = await response.json();

                input.value = data.display_name ||
                    `${lat.toFixed(6)}, ${lon.toFixed(6)}`;
            } catch (error) {
                input.value = `${lat.toFixed(6)}, ${lon.toFixed(6)}`;
            }

            input.placeholder = "Enter location";

            if (message) {
                message.textContent = "Current location detected successfully.";
            }
        },

        function (error) {
            input.placeholder = "Enter location";

            if (error.code === error.PERMISSION_DENIED) {
                alert("Location permission was denied. Please allow location access in your browser settings.");
            } else {
                alert("Could not detect your location. Please try again or enter the address manually.");
            }
        },

        {
            enableHighAccuracy: true,
            timeout: 15000,
            maximumAge: 0
        }
    );
}

document.getElementById("useCurrentStart")?.addEventListener(
    "click",
    function () {
        useCurrentLocation("routeStart", "routeMessage");
    }
);

document.getElementById("useCurrentDestination")?.addEventListener(
    "click",
    function () {
        useCurrentLocation("routeDestination", "routeMessage");
    }
);

  // Convert a place name into coordinates using Nominatim.




async function findCoordinates(place, city) {
    const original = place.trim();

    if (!original) {
        throw new Error("Please enter a location.");
    }

    const selectedCity = city === "Mohali" ? "Mohali" : "Chandigarh";

    // Normalize spacing without changing the actual location name.
    const cleaned = original.replace(/\s+/g, " ").trim();

    const lower = cleaned.toLowerCase();

    const mentionsChandigarh = /\bchandigarh\b/i.test(lower);
    const mentionsMohali =
        /\bmohali\b|\bsas\s*nagar\b|\bsahibzada ajit singh nagar\b/i.test(lower);

    // Reject a location that conflicts with the selected city.
    if (
        selectedCity === "Chandigarh" &&
        mentionsMohali &&
        !mentionsChandigarh
    ) {
        throw new Error(
            "You selected Chandigarh, but the location mentions Mohali. Select Mohali as the city or correct the location."
        );
    }

    if (
        selectedCity === "Mohali" &&
        mentionsChandigarh &&
        !mentionsMohali
    ) {
        throw new Error(
            "You selected Mohali, but the location mentions Chandigarh. Select Chandigarh as the city or correct the location."
        );
    }

    const searchName = cleaned
        .replace(/\s*,\s*(Chandigarh|Mohali|Punjab|India)\s*/gi, " ")
        .replace(/\s+/g, " ")
        .trim();

    // Resolve this known Mohali project location locally if the user typed
    // its name/address without selecting an autocomplete suggestion.
    if (
        selectedCity === "Mohali" &&
        /amity university|amity.*mohali|sector\s*82a.*it city/i.test(searchName)
    ) {
        return [30.641744, 76.738967];
    }

    // Always search within the city chosen by the user.
    // Include the district's official name because geocoders often label
    // Mohali as Sahibzada Ajit Singh Nagar / SAS Nagar.
    const queries = selectedCity === "Mohali"
        ? [
            `${searchName}, Mohali, Sahibzada Ajit Singh Nagar, Punjab, India`,
            `${searchName}, SAS Nagar, Punjab, India`,
            `${searchName}, Punjab, India`
        ]
        : [
            `${searchName}, Chandigarh, India`
        ];

    for (const query of queries) {
        const url = new URL(
            "https://nominatim.openstreetmap.org/search"
        );

        url.searchParams.set("q", query);
        url.searchParams.set("format", "jsonv2");
        url.searchParams.set("addressdetails", "1");
        url.searchParams.set("limit", "10");
        url.searchParams.set("countrycodes", "in");

        // This box covers the project area; it does not establish city identity.
        url.searchParams.set("viewbox", "76.60,30.85,76.95,30.55");
        url.searchParams.set("bounded", "1");

        const response = await fetch(url.toString());

        if (!response.ok) {
            throw new Error(
                "Location search is temporarily unavailable. Please try again."
            );
        }

        const results = await response.json();

        for (const result of results) {
            const address = result.address || {};

            const addressText = [
                address.city,
                address.town,
                address.village,
                address.suburb,
                address.city_district,
                address.county,
                address.state_district,
                address.municipality,
                address.state,
                address.display_name
            ].filter(Boolean).join(" ").toLowerCase();

            const belongsToChandigarh =
                addressText.includes("chandigarh");

            const belongsToMohali =
                addressText.includes("mohali") ||
                addressText.includes("sas nagar") ||
                addressText.includes("sahibzada ajit singh nagar");

            // Never accept a result that cannot be matched to the selected city.
            if (
                selectedCity === "Chandigarh" &&
                !belongsToChandigarh
            ) {
                continue;
            }

            if (
                selectedCity === "Mohali" &&
                !belongsToMohali
            ) {
                continue;
            }

            const lat = Number(result.lat);
            const lon = Number(result.lon);

            if (Number.isFinite(lat) && Number.isFinite(lon)) {
                return [lat, lon];
            }
        }
    }

    throw new Error(
        `Could not verify "${original}" in ${selectedCity}. Choose a matching suggestion or select the exact point on the map.`
    );
}


  // Request alternative driving routes from OSRM.
  

async function getDrivingRoutes(start, destination) {
    const makeUrl = (coordinates) => {
        const url = new URL(
            `https://router.project-osrm.org/route/v1/driving/${coordinates}`
        );

        url.searchParams.set('alternatives', '3');
        url.searchParams.set('overview', 'full');
        url.searchParams.set('geometries', 'geojson');
        url.searchParams.set('steps', 'true');

        return url;
    };

    async function requestRoutes(coordinates) {
        const response = await fetch(makeUrl(coordinates));

        if (!response.ok) return [];

        const data = await response.json();

        return data.code === 'Ok' && Array.isArray(data.routes)
            ? data.routes
            : [];
    }

    const startCoord = `${start[1]},${start[0]}`;
    const endCoord = `${destination[1]},${destination[0]}`;

    // First, request the routing service's normal alternatives.
    const routes = await requestRoutes(`${startCoord};${endCoord}`);

    if (!routes.length) {
        throw new Error(
            'No driving route was found. Please try again later.'
        );
    }

    // Create a signature to avoid adding duplicate route geometries.
    function routeSignature(route) {
        const points = route.geometry.coordinates;
        const step = Math.max(1, Math.floor(points.length / 12));

        return points
            .filter((point, index) =>
                index % step === 0 || index === points.length - 1
            )
            .map(([lon, lat]) =>
                `${lon.toFixed(3)},${lat.toFixed(3)}`
            )
            .join('|');
    }

    
    // Remove duplicate routes from the initial OSRM response.
    const uniqueRoutes = [];
    const signatures = new Set();

    routes.forEach(route => {
        const signature = routeSignature(route);

        if (!signatures.has(signature)) {
            signatures.add(signature);
            uniqueRoutes.push(route);
        }
    });

    // Keep only unique routes.
    routes.splice(0, routes.length, ...uniqueRoutes);


    // If fewer than three routes were returned, try routes via
    // different intermediate waypoints around the journey midpoint.
    if (routes.length < 3) {
        const midLat = (start[0] + destination[0]) / 2;
        const midLon = (start[1] + destination[1]) / 2;
        const cosLat = Math.cos(midLat * Math.PI / 180);

        const east = (destination[1] - start[1]) * cosLat;
        const north = destination[0] - start[0];
        const length = Math.hypot(east, north);

        if (length > 0) {
            const offsetsKm = [1.2, -1.2, 2.4, -2.4, 3.6, -3.6];

            for (const offsetKm of offsetsKm) {
                if (routes.length >= 3) break;

                // Offset the midpoint to one side of the direct journey.
                const eastOffset = (-north / length) * offsetKm;
                const northOffset = (east / length) * offsetKm;

                const waypointLat = midLat + northOffset / 111;
                const waypointLon =
                    midLon + eastOffset / (111 * cosLat);

                const waypoint = `${waypointLon},${waypointLat}`;
                const coordinates =
                    `${startCoord};${waypoint};${endCoord}`;

                const candidates = await requestRoutes(coordinates);

                for (const route of candidates) {
                    const signature = routeSignature(route);

                    if (!signatures.has(signature)) {
                        signatures.add(signature);
                        routes.push(route);
                        break;
                    }
                }
            }
        }
    }

    return routes.slice(0, 3);
}

  // Clear the previous routes from the map.
  function clearRouteLayers() {
    routeLayers.forEach(layer => routeMap.removeLayer(layer));
    routeLayers = [];
  }

  routeForm.addEventListener('submit', async (event) => {
    event.preventDefault();

    // Route search is available only to authenticated users.
    // Keep the existing route-planning flow unchanged for signed-in users.
    if (routeForm.dataset.loggedIn !== '1') {
      window.alert('Login required\n\nPlease log in or create an account to find available routes.');
      window.location.href = 'login.php?redirect=' + encodeURIComponent('index.php');
      return;
    }
  
    const startText = $('#routeStart').value.trim();
    const destinationText = $('#routeDestination').value.trim();
  
    routeMessage.hidden = false;
    routeMessage.className = 'result-box';
    routeMessage.textContent = 'Finding locations and available routes…';
    routeResults.replaceChildren();

    if (!startText || !destinationText) {
      routeMessage.className = 'result-box error';
      routeMessage.textContent = 'Enter both a starting point and a destination.';
      return;
    }

    if (startText.length > 150 || destinationText.length > 150) {
      routeMessage.className = 'result-box error';
      routeMessage.textContent = 'Location names must be 150 characters or fewer.';
      return;
    }
  
    try {
      if (!routeMap) {
        throw new Error('The route map could not initialize. Check that Leaflet is loaded.');
      }

const startInput = document.getElementById('routeStart');
const destinationInput = document.getElementById('routeDestination');

const startCity = document.getElementById('startCity').value;
const destinationCity = document.getElementById('destinationCity').value;

const start = startInput.dataset.lat && startInput.dataset.lon
    ? [
        Number(startInput.dataset.lat),
        Number(startInput.dataset.lon)
      ]
    : await findCoordinates(startText, startCity);

const destination = destinationInput.dataset.lat &&
                    destinationInput.dataset.lon
    ? [
        Number(destinationInput.dataset.lat),
        Number(destinationInput.dataset.lon)
      ]
    : await findCoordinates(destinationText, destinationCity);



      const routes = await getDrivingRoutes(start, destination);

      // Ensure ML evidence is ready before route cards are generated.
      await loadRouteMLRecords();

      clearRouteLayers();

      const startMarker = L.marker(start)
        .addTo(routeMap)
        .bindPopup('Starting point');

      const destinationMarker = L.marker(destination)
        .addTo(routeMap)
        .bindPopup('Destination');

      routeLayers.push(startMarker, destinationMarker);

      // Highlight the route with the shortest estimated driving time.
      const fastestIndex = routes.reduce(
        (best, route, index, all) =>
          route.duration < all[best].duration ? index : best,
        0
  );

    

// ==========================================
// MODULE 2: ROUTE DRAWING AND COMPARISON
// ==========================================

// 1. Draw all available routes on the map.
routes.forEach((route, index) => {

    const line = L.geoJSON(route.geometry, {
        style: {
            color: '#cbd5dc',
            weight: 4,
            opacity: 0.35
        }
    }).addTo(routeMap);

    // Store the route index on its map layer.
    line._safeRouteIndex = index;

    line.bindPopup(
        `Route ${index + 1}<br>` +
        `Distance: ${(route.distance / 1000).toFixed(1)} km<br>` +
        `Estimated time: ${Math.round(route.duration / 60)} min`
    );

    routeLayers.push(line);
});


// 2. Calculate map boundaries to display all routes.
const bounds = L.latLngBounds([start, destination]);

routes.forEach(route => {
    route.geometry.coordinates.forEach(([longitude, latitude]) => {
        bounds.extend([latitude, longitude]);
    });
});


// Route safety evidence: official black-spot proximity + mapped emergency coverage.
  let officialBlackspots = [];
  let blackspotsLoadPromise = null;
  function loadOfficialBlackspots() {
    if (!blackspotsLoadPromise) {
      blackspotsLoadPromise = fetch('assets/data/blackspots_route.json')
        .then(r => { if (!r.ok) throw new Error('Black-spot dataset could not be loaded'); return r.json(); })
        .then(data => { officialBlackspots = Array.isArray(data) ? data : []; return officialBlackspots; })
        .catch(() => { officialBlackspots = []; return officialBlackspots; });
    }
    return blackspotsLoadPromise;
  }
  function distanceMetresBetween(lat1, lon1, lat2, lon2) {
    const R=6371000, rad=Math.PI/180, p1=lat1*rad, p2=lat2*rad;
    const dp=(lat2-lat1)*rad, dl=(lon2-lon1)*rad;
    const a=Math.sin(dp/2)**2+Math.cos(p1)*Math.cos(p2)*Math.sin(dl/2)**2;
    return 2*R*Math.atan2(Math.sqrt(a),Math.sqrt(1-a));
  }
  // Approximate point-to-route distance in a local metre-based projection.
  // This checks every route segment, not just sampled route vertices.
  function pointToRouteDistanceMetres(pointLat, pointLon, coordinates) {
    if (!Array.isArray(coordinates) || coordinates.length < 2) return Infinity;
    const earth = 6371000;
    const rad = Math.PI / 180;
    const cosLat = Math.cos(pointLat * rad);
    const px = earth * pointLon * rad * cosLat;
    const py = earth * pointLat * rad;
    let minDistance = Infinity;

    for (let i = 1; i < coordinates.length; i++) {
      const a = coordinates[i - 1];
      const b = coordinates[i];
      if (!a || !b) continue;
      const ax = earth * Number(a[0]) * rad * cosLat;
      const ay = earth * Number(a[1]) * rad;
      const bx = earth * Number(b[0]) * rad * cosLat;
      const by = earth * Number(b[1]) * rad;
      const dx = bx - ax;
      const dy = by - ay;
      const lengthSquared = dx * dx + dy * dy;
      const t = lengthSquared
        ? Math.max(0, Math.min(1, ((px - ax) * dx + (py - ay) * dy) / lengthSquared))
        : 0;
      minDistance = Math.min(minDistance, Math.hypot(px - (ax + t * dx), py - (ay + t * dy)));
    }
    return minDistance;
  }

  function routeBlackspotEvidence(route) {
    const coords = route?.geometry?.coordinates || [];
    const near = [];
    for (const b of officialBlackspots) {
      const lat = Number(b.latitude);
      const lon = Number(b.longitude);
      if (!Number.isFinite(lat) || !Number.isFinite(lon)) continue;
      const min = pointToRouteDistanceMetres(lat, lon, coords);
      if (min <= 500) {
        near.push({name: b.location_name, distance: Math.round(min), city: b.city});
      }
    }
    return near.sort((a, b) => a.distance - b.distance);
  }
  // Weather risk is populated asynchronously for the selected route.
  const routeWeatherScores = new Map();
  const routeWeatherSummaries = new Map();
  // Fresh per-route predictions returned by the trained Isolation Forest API.
  const routeMLInferenceResults = new Map();
  const routeComparisonScores = new Map();
  const routeComparisonDetails = new Map();

  function distanceBasedFacilityScore(distanceMetres) {
    if (!Number.isFinite(distanceMetres)) return 0;
    if (distanceMetres <= 500) return 100;
    if (distanceMetres <= 1000) return 90;
    if (distanceMetres <= 2000) return 75;
    if (distanceMetres <= 3000) return 60;
    if (distanceMetres <= 4000) return 45;
    if (distanceMetres <= 5000) return 30;
    return 0;
  }

  function routeEmergencyCoverage(route) {
    const coords = route?.geometry?.coordinates || [];
    if (coords.length < 2 || !facilityDataReady) return null;
    const allCategoriesLoaded = facilityCategories.every(category => {
      const state = facilityCategoryLoadState.get(category.key);
      return state === 'live' || state === 'cached';
    });
    if (!allCategoriesLoaded) return null;

    // Ten evenly distributed points are scored by nearest facility distance.
    const categoryWeights = { hospital: 0.40, police: 0.35, fire_station: 0.25 };
    const samples = 10;
    const categoryScores = { hospital: [], police: [], fire_station: [] };
    const nearestDistances = { hospital: [], police: [], fire_station: [] };
    for (let i = 0; i < samples; i++) {
      const index = Math.round(i * (coords.length - 1) / (samples - 1));
      const lon = Number(coords[index][0]), lat = Number(coords[index][1]);
      for (const category of Object.keys(categoryWeights)) {
        let nearest = Infinity;
        for (const facility of loadedFacilities) {
          if (facility.category !== category) continue;
          const flat = Number(facility.lat), flon = Number(facility.lon);
          if (Number.isFinite(flat) && Number.isFinite(flon))
            nearest = Math.min(nearest, distanceMetresBetween(lat, lon, flat, flon));
        }
        nearestDistances[category].push(Number.isFinite(nearest) ? Math.round(nearest) : null);
        categoryScores[category].push(distanceBasedFacilityScore(nearest));
      }
    }
    const byCategory = {}, averageNearestDistance = {};
    for (const category of Object.keys(categoryWeights)) {
      const values = categoryScores[category];
      byCategory[category] = Math.round(values.reduce((a,b)=>a+b,0) / values.length);
      const distances = nearestDistances[category].filter(Number.isFinite);
      averageNearestDistance[category] = distances.length
        ? Math.round(distances.reduce((a,b)=>a+b,0) / distances.length) : null;
    }
    const score = Math.round(
      byCategory.hospital * categoryWeights.hospital +
      byCategory.police * categoryWeights.police +
      byCategory.fire_station * categoryWeights.fire_station
    );
    return { score, byCategory, averageNearestDistance, nearestDistances, sampleCount:samples,
      method:'Nearest-facility distance bands at 10 route samples; weights: hospitals 40%, police 35%, fire 25%.',
      radiusMetres:FACILITY_ROUTE_BUFFER_METRES };
  }

function routeMLPatternEvidence(route) {
    const coords = route?.geometry?.coordinates || [];
    if (!routeMLRecords.length || coords.length < 2) return null;

    // The supplied coordinates are provisional geocodes, not field-verified
    // accident locations. Match them to the complete route polyline.
    const nearby = [];
    for (const record of routeMLRecords) {
      const lat = Number(record.accident_latitude);
      const lon = Number(record.accident_longitude);
      if (!Number.isFinite(lat) || !Number.isFinite(lon)) continue;

      const nearest = pointToRouteDistanceMetres(lat, lon, coords);
      if (nearest <= 500) {
        nearby.push({
          distance: Math.round(nearest),
          category: String(record.ml_pattern_category || 'Unclassified'),
          location: String(record.accident_location_as_reported || 'Location not stated'),
          date: String(record.accident_date || ''),
          percentile: Number.isFinite(Number(record.ml_relative_anomaly_percentile))
            ? Number(record.ml_relative_anomaly_percentile) : null
        });
      }
    }

    nearby.sort((a, b) => a.distance - b.distance);
    return {
      total: nearby.length,
      high: nearby.filter(x => x.category === 'High anomaly').length,
      moderate: nearby.filter(x => x.category === 'Moderate anomaly').length,
      typical: nearby.filter(x => x.category === 'Typical pattern').length,
      records: nearby.slice(0, 5),
      radiusMetres: 500,
      coordinateStatus: 'GEOCODED_UNVERIFIED'
    };
}

// Official crime data is available only at Chandigarh city/UT level, not by sector or route.
  // Display it as contextual evidence only; never turn it into a route-specific score.
  let routeCrimeContext = null;
  let routeCrimeContextPromise = null;
  function loadRouteCrimeContext() {
    if (!routeCrimeContextPromise) {
      routeCrimeContextPromise = fetch('api/crime.php')
        .then(r => { if (!r.ok) throw new Error('Crime context unavailable'); return r.json(); })
        .then(data => { routeCrimeContext = data && data.ok ? data : null; return routeCrimeContext; })
        .catch(() => { routeCrimeContext = null; return null; });
    }
    return routeCrimeContextPromise;
  }

  // Route-level crime evidence is area-based: routes are intersected with
  // Chandigarh sector polygons, never with placeholder city-centre coordinates.
  let routeCrimeData = null;
  let routeCrimeDataPromise = null;
  function loadRouteCrimeEvidenceData() {
    if (!routeCrimeDataPromise) {
      routeCrimeDataPromise = fetch('assets/data/crime_sector_evidence.json')
        .then(r => { if (!r.ok) throw new Error('Reviewed crime evidence unavailable'); return r.json(); })
        .then(data => { routeCrimeData = data; return data; })
        .catch(() => { routeCrimeData = null; return null; });
    }
    return routeCrimeDataPromise;
  }


// Route-level accident evidence from FIR location text mapped to Chandigarh sectors.
// This is an AREA-LEVEL proxy, not an exact road-segment crash count: only FIR
// descriptions that explicitly mention a sector are mapped. Mohali is covered
// separately by the official published blackspot points.
let accidentSectorData = null;
let accidentSectorPromise = null;
function loadAccidentSectorData() {
  if (!accidentSectorPromise) {
    accidentSectorPromise = fetch('assets/data/accident_sector_counts.json')
      .then(r => { if (!r.ok) throw new Error('Sector accident data unavailable'); return r.json(); })
      .then(d => { accidentSectorData = d; return d; })
      .catch(() => { accidentSectorData = null; return null; });
  }
  return accidentSectorPromise;
}
function pointInRing(lon, lat, ring) {
  let inside = false;
  for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
    const xi = Number(ring[i][0]), yi = Number(ring[i][1]);
    const xj = Number(ring[j][0]), yj = Number(ring[j][1]);
    const crosses = ((yi > lat) !== (yj > lat)) &&
      (lon < (xj - xi) * (lat - yi) / ((yj - yi) || 1e-12) + xi);
    if (crosses) inside = !inside;
  }
  return inside;
}
function pointInSectorGeometry(lon, lat, geometry) {
  if (!geometry) return false;
  const polygons = geometry.type === 'Polygon' ? [geometry.coordinates] :
    (geometry.type === 'MultiPolygon' ? geometry.coordinates : []);
  return polygons.some(poly => {
    if (!poly.length || !pointInRing(lon, lat, poly[0])) return false;
    // A point inside a hole is outside the polygon.
    return !poly.slice(1).some(ring => pointInRing(lon, lat, ring));
  });
}
function routeSectorAccidentEvidence(route) {
  if (!accidentSectorData || !Array.isArray(accidentSectorData.sectors)) return null;
  const coords = route?.geometry?.coordinates || [];
  if (coords.length < 2) return null;
  const samples = [];
  const n = Math.min(80, Math.max(30, Math.ceil(coords.length / 2)));
  for (let i = 0; i <= n; i++) {
    const p = (i / n) * (coords.length - 1);
    const lo = Math.floor(p), hi = Math.min(coords.length - 1, lo + 1), t = p - lo;
    const a = coords[lo], b = coords[hi];
    samples.push([Number(a[0]) + (Number(b[0]) - Number(a[0])) * t,
                  Number(a[1]) + (Number(b[1]) - Number(a[1])) * t]);
  }
  const touched = new Set();
  for (const [lon, lat] of samples) {
    for (const s of accidentSectorData.sectors) {
      if (pointInSectorGeometry(lon, lat, s.geometry)) touched.add(String(s.sector));
    }
  }
  const rows = [...touched].map(sector => ({
    sector,
    count: Number(accidentSectorData.counts_by_sector?.[sector] || 0)
  })).filter(x => Object.prototype.hasOwnProperty.call(accidentSectorData.counts_by_sector || {}, x.sector));
  if (!rows.length) return {sectors: [...touched], mappedSectors: [], records: 0, score: null};
  const avg = rows.reduce((sum, x) => sum + x.count, 0) / rows.length;
  const max = Math.max(1, Number(accidentSectorData.max_sector_count || 1));
  const score = Math.max(0, Math.min(100, Math.round(100 * (1 - Math.log1p(avg) / Math.log1p(max)))));
  return {
    sectors: [...touched].sort((a,b) => Number(a)-Number(b)),
    mappedSectors: rows.sort((a,b) => Number(a.sector)-Number(b.sector)),
    records: rows.reduce((sum,x)=>sum+x.count,0),
    averageSectorRecords: Math.round(avg * 10) / 10,
    score,
    sourceRecords: Number(accidentSectorData.source_records || 0),
    sectorMentionRecords: Number(accidentSectorData.sector_mention_records || 0)
  };
}

function routeCrimeExposure(route) {
    const coords = route?.geometry?.coordinates || [];
    if (!routeCrimeData || !Array.isArray(routeCrimeData.sectors) || coords.length < 2) return null;

    // Sample route at <=50 m intervals and match only Chandigarh sector polygons.
    const earthRadius = 6371000;
    const toRad = value => Number(value) * Math.PI / 180;
    const haversine = (a, b) => {
      const lat1=toRad(a[1]), lat2=toRad(b[1]);
      const dLat=lat2-lat1, dLon=toRad(b[0]-a[0]);
      const h=Math.sin(dLat/2)**2 + Math.cos(lat1)*Math.cos(lat2)*Math.sin(dLon/2)**2;
      return 2*earthRadius*Math.asin(Math.sqrt(Math.max(0,Math.min(1,h))));
    };
    const samples = [];
    for (let i=1;i<coords.length;i++) {
      const a=coords[i-1], b=coords[i], length=haversine(a,b);
      const steps=Math.max(1,Math.ceil(length/50));
      if (i===1) samples.push([Number(a[0]),Number(a[1])]);
      for(let step=1;step<=steps;step++) {
        const t=step/steps;
        samples.push([Number(a[0])+(Number(b[0])-Number(a[0]))*t,
                      Number(a[1])+(Number(b[1])-Number(a[1]))*t]);
      }
    }

    const touched = new Set();
    for (const [lon,lat] of samples) {
      for (const sector of routeCrimeData.sectors) {
        if (pointInSectorGeometry(lon,lat,sector.geometry)) touched.add(String(sector.sector));
      }
    }
    const routeSectors=[...touched].sort((a,b)=>Number(a)-Number(b));
    // Only Chandigarh events can be spatially joined because this project has Chandigarh polygons.
    const sectorEvents=(routeCrimeData.events || []).filter(event =>
      String(event.city).toLowerCase()==='chandigarh' && touched.has(String(event.sector))
    );

    if (!sectorEvents.length) {
      return {
        score:routeSectors.length ? 100 : null,
        exposureIndex:0, records:0, mappedSectors:[], routeSectors,
        events:[], sourceEventCount:Number(routeCrimeData.classified_candidate_records || 0),
        matchedSampleCount:samples.length, matchingRadiusMetres:0,
        note: routeSectors.length
          ? 'No classified news candidate was found for the Chandigarh sectors crossed. The provisional news index assigns 100/100 for zero matched news records; this does NOT establish that the sectors are crime-free.'
          : 'No Chandigarh sector polygon intersects this route. Mohali news counts are available in the dataset, but Mohali boundary polygons are not supplied, so they are not assigned to route segments.'
      };
    }

    // News-derived comparative index: severity weighted and discounted with a two-year half-life.
    // These are sector-level news candidates, not verified incident counts or crime probabilities.
    const now=Date.now(), halfLifeDays=730;
    const scoredEvents=sectorEvents.map(event=>{
      const eventTime=Date.parse(String(event.event_date || '')+'T00:00:00Z');
      const ageDays=Number.isFinite(eventTime)?Math.max(0,(now-eventTime)/86400000):0;
      const recencyWeight=Math.pow(0.5,ageDays/halfLifeDays);
      const severityPoints=Math.max(1,Math.min(5,Number(event.severity_points)||3));
      return {...event, severity_points:severityPoints, age_days:Math.round(ageDays),
        recency_weight:Number(recencyWeight.toFixed(3)),
        weighted_points:Number((severityPoints*recencyWeight).toFixed(3))};
    });
    const weightedBurden=scoredEvents.reduce((sum,event)=>sum+event.weighted_points,0);
    const exposure=Math.max(0,Math.min(100,Math.round(weightedBurden*4)));
    return {
      score:100-exposure, exposureIndex:exposure,
      weightedBurden:Number(weightedBurden.toFixed(2)),
      records:scoredEvents.length,
      mappedSectors:[...new Set(scoredEvents.map(x=>String(x.sector)))].sort((a,b)=>Number(a)-Number(b)),
      routeSectors,
      events:scoredEvents.slice(0,12).map(x=>({
        area:`Sector ${x.sector}`,type:x.crime_type,severity:x.severity,date:x.event_date,
        sector:x.sector,precision:x.location_precision,
        headline:x.headline,source:x.source,link:x.link,
        severityPoints:x.severity_points,recencyWeight:x.recency_weight,
        weightedPoints:x.weighted_points
      })),
      sourceEventCount:Number(routeCrimeData.classified_candidate_records || 0),
      matchedSampleCount:samples.length, matchingRadiusMetres:0,
      note:'News-derived sector candidate index. Sector/headline matches are used as provisional area-level evidence; they are not independently verified incident counts or calibrated crime probabilities. Chandigarh route matching uses sector polygons. Mohali sector news is counted separately but is not route-matched without Mohali boundary polygons.'
    };
}

function routeSafetyEvidence(route) {
    const blackspots = routeBlackspotEvidence(route);
    const mlPatterns = routeMLPatternEvidence(route);
    const routeIndex = (typeof routes !== 'undefined' && Array.isArray(routes)) ? routes.indexOf(route) : -1;
    const mlLive = routeMLInferenceResults.get(routeIndex) || null;
    const sectorAccidents = routeSectorAccidentEvidence(route);
    const crimeEvidence = routeCrimeExposure(route);
    const emergencyResult = routeEmergencyCoverage(route);
    const weatherResult = routeWeatherScores.has(routeIndex) ? routeWeatherScores.get(routeIndex) : null;

    const blackspotPenalty = blackspots.reduce((sum, item) => sum + 20 * Math.max(0, 1 - Number(item.distance) / 500), 0);
    const blackspotProximityScore = Math.max(0, Math.round(100 - Math.min(100, blackspotPenalty)));
    const accidentSubcomponents = [];
    if (sectorAccidents && sectorAccidents.score !== null)
      accidentSubcomponents.push({key:'sector_fir',label:'Sector FIR exposure proxy',score:sectorAccidents.score,weight:0.60});
    if (blackspots.length)
      accidentSubcomponents.push({key:'blackspots',label:'Published blackspot proximity',score:blackspotProximityScore,weight:0.30});
    const mlMatched = mlLive && Number(mlLive.matched_records) >= 3 &&
      Number.isFinite(Number(mlLive.mean_relative_anomaly_percentile));
    const mlPatternScore = mlMatched ? Math.max(0,Math.min(100,Math.round(100-Number(mlLive.mean_relative_anomaly_percentile)))) : null;
    if (mlPatternScore !== null)
      accidentSubcomponents.push({key:'ml_anomaly',label:'Isolation Forest anomaly signal (exploratory)',score:mlPatternScore,weight:0.10});
    const accidentWeight = accidentSubcomponents.reduce((sum,c)=>sum+c.weight,0);
    const accidentScore = accidentWeight > 0
      ? Math.round(accidentSubcomponents.reduce((sum,c)=>sum+c.score*c.weight,0)/accidentWeight) : null;

    // Main framework: crime 30%, accidents 25%, weather 15%, emergency 15%, traffic 15%.
    // Missing factors are excluded and the remaining weights are normalized.
    const components = [];
    if (crimeEvidence?.score !== null && crimeEvidence?.score !== undefined)
      components.push({key:'crime',label:'Sector-wise crime news evidence',score:crimeEvidence.score,weight:0.30});
    if (accidentScore !== null)
      components.push({key:'accident',label:'Historical accident evidence (sector + blackspots + optional ML)',score:accidentScore,weight:0.25});
    if (weatherResult) components.push({key:'weather',label:'Current sampled weather',score:weatherResult.score,weight:0.15});
    if (emergencyResult) components.push({key:'emergency',label:'Emergency-service accessibility',score:emergencyResult.score,weight:0.15});
    const totalWeight = components.reduce((sum,c)=>sum+c.weight,0);
    const score = totalWeight ? Math.round(components.reduce((sum,c)=>sum+c.score*c.weight,0)/totalWeight) : null;
    const unavailableFactors = [];
    if (!crimeEvidence || crimeEvidence.score === null) unavailableFactors.push('Crime: insufficient reviewed sector-event coverage; unknown is not zero');
    if (accidentScore === null) unavailableFactors.push('Accidents: no route-matched sector FIR or blackspot evidence');
    if (!weatherResult) unavailableFactors.push('Weather: route samples unavailable');
    if (!emergencyResult) unavailableFactors.push('Emergency accessibility: facility data incomplete');
    unavailableFactors.push('Traffic: live traffic feed unavailable (15% framework weight excluded)');
    if (!mlLive) unavailableFactors.push('ML: trained-model inference pending or unavailable');
    else if (!mlMatched) unavailableFactors.push('ML: fewer than 3 matched records; excluded from accident sub-score');

    return {score,blackspots,mlPatterns,mlLive,mlPatternScore,sectorAccidents,accidentScore,accidentSubcomponents,
      blackspotProximityScore,blackspotPenalty,crimeEvidence,
      emergency:emergencyResult?emergencyResult.score:null,
      emergencyByCategory:emergencyResult?emergencyResult.byCategory:null,
      emergencyDistances:emergencyResult?emergencyResult.averageNearestDistance:null,
      weather:weatherResult,crimeContext:routeCrimeContext,components,availableWeight:totalWeight,unavailableFactors};
  }

  function safetyCardMarkup(route, rankLabel='', comparisonScore=null, comparisonDetails=null) {
    const e=routeSafetyEvidence(route);
    const components=e.components.length
      ? e.components.map(c=>`${c.label}: ${c.score}/100 (${Math.round(c.weight*100)}%)`).join(' · ')
      : 'No scored factors available.';
    return `<div class="route-safety-evidence" style="margin:10px 0;padding:10px;border:1px solid #d8e4eb;border-radius:10px;background:#f8fbfd">
      <strong>Route safety: ${comparisonScore===null?'Score pending':comparisonScore+'/100'}</strong>
      ${rankLabel?`<div style="margin-top:5px;font-weight:700;color:#087f8c">${escapeHtml(rankLabel)}</div>`:''}
      <div class="form-note" style="margin-top:6px">${components}</div>
    </div>`;
  }

  function refreshRouteSafetyCards() {
    if (typeof routes === 'undefined' || !Array.isArray(routes) || !routeResults) return;
    const evidence = routes.map(route=>routeSafetyEvidence(route));
    routeComparisonScores.clear();
    routeComparisonDetails.clear();
    const factorOrder = ['crime','accident','weather','emergency'];
    const commonWeights = {crime:0.30,accident:0.25,weather:0.15,emergency:0.15};
    const commonKeys = evidence.length
      ? evidence.map(e=>new Set(e.components.map(c=>c.key))).reduce((a,b)=>new Set([...a].filter(k=>b.has(k))))
      : new Set();

    evidence.forEach((e,index)=>{
      const shared = factorOrder
        .filter(key=>commonKeys.has(key))
        .map(key=>e.components.find(c=>c.key===key))
        .filter(Boolean);
      const denominator = shared.reduce((sum,c)=>sum+commonWeights[c.key],0);
      const numerator = shared.reduce((sum,c)=>sum+c.score*commonWeights[c.key],0);
      const score = denominator > 0 ? Math.round(numerator/denominator) : null;
      routeComparisonScores.set(index,score);
      routeComparisonDetails.set(index,{
        denominator,
        labels:shared.map(c=>c.label),
        components:shared.map(c=>({key:c.key,label:c.label,score:c.score,weight:commonWeights[c.key]}))
      });
    });

    // Competition ranking: equal scores receive equal ranks (1, 1, 3).
    const ranked = routes.map((route,index)=>({index,score:routeComparisonScores.get(index)}))
      .filter(x=>x.score!==null)
      .sort((a,b)=>b.score-a.score || a.index-b.index);
    const rankByIndex = new Map();
    let previousScore = null, previousRank = 0;
    ranked.forEach((item,position)=>{
      const rank = item.score===previousScore ? previousRank : position+1;
      rankByIndex.set(item.index,rank);
      previousScore=item.score;
      previousRank=rank;
    });

    routeResults.querySelectorAll('[data-route-card]').forEach(card=>{
      const idx=Number(card.dataset.routeCard), route=routes[idx];
      if(!route)return;
      const rank=rankByIndex.get(idx);
      const score=routeComparisonScores.get(idx)??null;
      const label=rank===1?'Top-ranked on common available evidence':(rank?'Comparable evidence rank: '+rank:'Not comparable — insufficient shared evidence');
      const old=card.querySelector('.route-safety-evidence');
      const holder=document.createElement('div');
      holder.innerHTML=safetyCardMarkup(route,label,score,routeComparisonDetails.get(idx));
      if(old) old.replaceWith(holder.firstElementChild);
      else { const btn=card.querySelector('[data-route-index]'); if(btn) card.insertBefore(holder.firstElementChild,btn); }
    });
  }
  refreshRouteSafetyCardsCallback = refreshRouteSafetyCards;
  loadOfficialBlackspots().then(refreshRouteSafetyCards);
  loadAccidentSectorData().then(refreshRouteSafetyCards);
  loadRouteCrimeContext().then(() => refreshRouteSafetyCards());
  loadRouteCrimeEvidenceData().then(refreshRouteSafetyCards);

// Request fresh model inference for each route. The Python service uses the
// saved Isolation Forest + full 13-feature dataset; this is not a probability.
  async function refreshRouteMLInference(routeList) {
    for (let index = 0; index < routeList.length; index++) {
      const route = routeList[index];
      const card = routeResults.querySelector(`[data-route-card="${index}"]`);
      if (!card) continue;
      const evidenceBox = card.querySelector('.route-safety-evidence');
      if (!evidenceBox) continue;
      const placeholder = document.createElement('div');
      placeholder.className = 'form-note route-ml-live';
      placeholder.textContent = 'Running trained-model inference for this route…';
      evidenceBox.appendChild(placeholder);
      try {
        const response = await fetch('http://127.0.0.1:8001/route-evidence', {
          method:'POST', headers:{'Content-Type':'application/json'},
          body:JSON.stringify({coordinates:route?.geometry?.coordinates||[]})
        });
        const result = await response.json();
        if (!response.ok || !result.ok) throw new Error(result.detail||'ML service request failed');
        routeMLInferenceResults.set(index,result);
        placeholder.remove();
      } catch(error) {
        routeMLInferenceResults.set(index,null);
        placeholder.textContent='Trained-model inference unavailable; this route will be scored without ML evidence. ('+error.message+')';
        placeholder.dataset.inference='unavailable';
      }
      if (typeof refreshRouteSafetyCardsCallback==='function') refreshRouteSafetyCardsCallback();
    }
  }

// 3. Generate route comparison cards.
routeResults.innerHTML = routes.map((route, index) => {

    const distance = (route.distance / 1000).toFixed(1);
    const minutes = Math.round(route.duration / 60);

    const isFastest = index === fastestIndex;

    return `
        <article class="route-option ${isFastest ? 'selected-route' : ''}"
                 data-route-card="${index}">

            <h3>
                ${isFastest
                    ? 'Fastest estimated route'
                    : `Route alternative ${index + 1}`}
            </h3>

            <p>
                <strong>${esc(distance)} km</strong>
                · ${minutes} min estimated
            </p>

            <p class="muted route-brief-description">
                ${isFastest ? 'Fastest estimated option' : 'Alternative driving option'}
            </p>

            <p class="route-selection-status">
                ${isFastest ? 'Currently selected' : 'Not selected'}
            </p>

            ${safetyCardMarkup(route)}
            <div class="route-mobility-actions"><button type="button" class="btn secondary small" data-bus-stops-index="${index}">Show nearby bus stops</button><button type="button" class="btn secondary small" data-cab-index="${index}">Book a cab</button><div class="cab-provider-options" id="cabOptions${index}" hidden><a class="btn small primary" data-cab-provider="uber" target="_blank" rel="noopener">Uber</a><a class="btn small secondary" data-cab-provider="ola" target="_blank" rel="noopener">Ola</a></div></div>

            <div class="route-actions">
              <button type="button" class="btn secondary small" data-route-index="${index}" aria-pressed="${isFastest}">${isFastest ? 'Selected on map' : 'Show on map'}</button>
              <button type="button" class="btn primary small" data-inapp-navigation-index="${index}">Navigate in FeMnexus</button>
              <button type="button" class="btn secondary small" data-google-navigation-index="${index}">Open in Google Maps</button>
            </div>

        </article>
    `;
}).join('');

routeMLInferenceResults.clear();
refreshRouteMLInference(routes);

// 4. Function to select and highlight an individual route.

// Live weather along the selected route (Open-Meteo; no API key required).
const weatherRequestTokens = new Map();
let selectedWeatherRouteIndex = -1;
const weatherStatusEl = document.getElementById('weatherStatus');
const weatherPointsEl = document.getElementById('weatherPoints');
const weatherUpdatedEl = document.getElementById('weatherUpdated');

function weatherDescription(code) {
    {
  const labels = {"0": "Clear sky", "1": "Mainly clear", "2": "Partly cloudy", "3": "Overcast", "45": "Fog", "48": "Depositing rime fog", "51": "Light drizzle", "53": "Moderate drizzle", "55": "Dense drizzle", "56": "Freezing drizzle", "57": "Dense freezing drizzle", "61": "Slight rain", "63": "Moderate rain", "65": "Heavy rain", "66": "Freezing rain", "67": "Heavy freezing rain", "71": "Slight snowfall", "73": "Moderate snowfall", "75": "Heavy snowfall", "77": "Snow grains", "80": "Slight rain showers", "81": "Moderate rain showers", "82": "Violent rain showers", "85": "Slight snow showers", "86": "Heavy snow showers", "95": "Thunderstorm", "96": "Thunderstorm with hail", "99": "Thunderstorm with heavy hail"};
  return labels[String(code)] || 'Conditions unavailable';
    }
}
function sampleRouteWeatherPoints(route) {
  const coords = route && route.geometry && route.geometry.coordinates;
  if (!Array.isArray(coords) || coords.length < 2) return [];
  const indexes = [0, Math.floor((coords.length - 1) / 2), coords.length - 1];
  const seen = new Set();
  return indexes.map((i, n) => {
    const p = coords[i];
    if (!p || !Number.isFinite(Number(p[0])) || !Number.isFinite(Number(p[1]))) return null;
    const key = Number(p[0]).toFixed(3) + ',' + Number(p[1]).toFixed(3);
    if (seen.has(key)) return null;
    seen.add(key);
    return { label: ['Route start', 'Route middle', 'Route end'][n], lon: Number(p[0]), lat: Number(p[1]) };
  }).filter(Boolean);
}
async function loadWeatherForSelectedRoute(route) {
  const routeIndex = (typeof routes !== 'undefined' && Array.isArray(routes)) ? routes.indexOf(route) : -1;
  const token = (weatherRequestTokens.get(routeIndex) || 0) + 1;
  weatherRequestTokens.set(routeIndex, token);
  if (!weatherStatusEl || !weatherPointsEl) return;
  const points = sampleRouteWeatherPoints(route);
  if (!points.length) {
    weatherStatusEl.textContent = 'Weather will appear after a valid route is selected.';
    weatherPointsEl.replaceChildren();
    return;
  }
  if (routeIndex === selectedWeatherRouteIndex) {
    weatherStatusEl.textContent = 'Fetching live weather and near-term forecast for ' + points.length + ' points along this route…';
    weatherPointsEl.replaceChildren();
  }
  const results = await Promise.all(points.map(async point => {
    const url = 'https://api.open-meteo.com/v1/forecast?latitude=' + encodeURIComponent(point.lat) +
      '&longitude=' + encodeURIComponent(point.lon) +
      '&current=temperature_2m,relative_humidity_2m,apparent_temperature,precipitation,rain,showers,weather_code,wind_speed_10m' +
      '&hourly=precipitation_probability,precipitation,wind_speed_10m&forecast_days=1&timezone=auto';
    const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
    if (!response.ok) throw new Error('Weather service returned HTTP ' + response.status);
    const data = await response.json();
    if (!data.current) throw new Error('Weather data was not returned');
    const hourly = data.hourly || {};
    const currentTime = data.current.time;
    let nextIndex = Array.isArray(hourly.time) ? hourly.time.findIndex(t => t >= currentTime) : -1;
    if (nextIndex < 0) nextIndex = 0;
    return { point, current: data.current, nextRainChance: hourly.precipitation_probability?.[nextIndex] ?? null };
  }));
  if (token !== weatherRequestTokens.get(routeIndex)) return;

  // Transparent weather hazard heuristic (not a trained prediction):
  // WMO condition severity + current precipitation + wind + next-hour rain chance.
  const weatherRiskPoints = results.map(item => {
    const c = item.current;
    const code = Number(c.weather_code);
    let risk = 0;
    if ([95,96,99].includes(code)) risk += 65;
    else if ([65,67,82,86].includes(code)) risk += 45;
    else if ([63,73,81].includes(code)) risk += 28;
    else if ([51,53,55,56,57,61,66,71,80,85].includes(code)) risk += 14;
    else if ([45,48].includes(code)) risk += 22;
    const precipitation = Number(c.precipitation || 0);
    if (precipitation >= 7.5) risk += 25;
    else if (precipitation >= 2.5) risk += 15;
    else if (precipitation > 0) risk += 7;
    const wind = Number(c.wind_speed_10m || 0);
    if (wind >= 60) risk += 25;
    else if (wind >= 40) risk += 15;
    else if (wind >= 25) risk += 7;
    const rainChance = Number(item.nextRainChance);
    if (Number.isFinite(rainChance) && rainChance >= 80) risk += 15;
    else if (Number.isFinite(rainChance) && rainChance >= 50) risk += 8;
    return Math.min(100, risk);
  });
  const averageWeatherRisk = weatherRiskPoints.reduce((a,b)=>a+b,0) / Math.max(1,weatherRiskPoints.length);
  const weatherScore = Math.max(0, Math.min(100, Math.round(100-averageWeatherRisk)));
  if (routeIndex >= 0) {
    const labels = weatherScore >= 85 ? 'Low observed weather hazard' : weatherScore >= 65 ? 'Moderate observed weather hazard' : weatherScore >= 40 ? 'Elevated observed weather hazard' : 'High observed weather hazard';
    routeWeatherScores.set(routeIndex, {score:weatherScore,label:labels,samples:results.length});
    routeWeatherSummaries.set(routeIndex, {score:weatherScore, risk:Math.round(averageWeatherRisk)});
    if (typeof refreshRouteSafetyCardsCallback === 'function') refreshRouteSafetyCardsCallback();
  }

  if (routeIndex !== selectedWeatherRouteIndex) return;
  const cards = results.map(item => {
    const c = item.current;
    const rainChance = item.nextRainChance === null ? '—' : item.nextRainChance + '%';
    return `<article style="background:#fff;border:1px solid #e1e8ef;border-radius:10px;padding:10px;">
      <strong>${item.point.label}</strong>
      <div style="font-size:21px;font-weight:700;margin:5px 0;">${Number(c.temperature_2m).toFixed(1)}°C</div>
      <div style="font-size:12px;">${weatherDescription(c.weather_code)}</div>
      <div style="font-size:12px;margin-top:6px;">Feels like: ${Number(c.apparent_temperature).toFixed(1)}°C</div>
      <div style="font-size:12px;">Rain now: ${Number(c.precipitation || 0).toFixed(1)} mm</div>
      <div style="font-size:12px;">Next-hour rain chance: ${rainChance}</div>
      <div style="font-size:12px;">Wind: ${Number(c.wind_speed_10m).toFixed(1)} km/h</div>
      <div style="font-size:12px;">Humidity: ${Number(c.relative_humidity_2m).toFixed(0)}%</div>
    </article>`;
  }).join('');
  weatherPointsEl.innerHTML = cards;
  weatherStatusEl.textContent = 'Weather loaded for ' + results.length + ' of ' + points.length + ' sampled route points. The displayed weather indicator is a transparent rule-based hazard index using current conditions, precipitation, wind and next-hour rain chance; it is not a trained prediction.';
  if (weatherUpdatedEl) weatherUpdatedEl.textContent = 'Updated ' + new Date().toLocaleTimeString();
}


function selectRoute(selectedIndex, zoomToRoute = true) {

    // Check that the selected route exists.
    if (!routes[selectedIndex]) {
        console.error('Selected route does not exist:', selectedIndex);
        return;
    }
    selectedWeatherRouteIndex = selectedIndex;

    // Make all route lines less prominent.
    routeLayers.forEach(layer => {

        // Ignore start and destination markers.
        if (layer._safeRouteIndex !== undefined) {
            layer.setStyle({
                color: '#cbd5dc',
                weight: 4,
                opacity: 0.25
            });
        }
    });

    // Find the selected route layer.
    const selectedLine = routeLayers.find(
        layer => layer._safeRouteIndex === selectedIndex
    );

    // Get selected route data.
    const selectedRouteData = routes[selectedIndex];

    // Load weather for the selected route.
    loadWeatherForSelectedRoute(selectedRouteData).catch(error => {
        if (weatherStatusEl) {
            weatherStatusEl.textContent =
                'Weather service unavailable: ' + error.message;
        }

        if (weatherPointsEl) {
            weatherPointsEl.replaceChildren();
        }
        const failedWeatherIndex = routes.indexOf(selectedRouteData);
        if (failedWeatherIndex >= 0) routeWeatherScores.delete(failedWeatherIndex);
        if (typeof refreshRouteSafetyCardsCallback === 'function') refreshRouteSafetyCardsCallback();
    });

    // Set coordinates for emergency facility search.
    activeFacilityRouteCoordinates =
        selectedRouteData &&
        selectedRouteData.geometry &&
        selectedRouteData.geometry.coordinates
            ? selectedRouteData.geometry.coordinates
            : null;

    // Check whether the selected route corridor has changed.
    const currentFacilityBbox = facilitySearchBbox();

    if (currentFacilityBbox !== facilityLoadedRouteBbox) {

        facilityRequestToken++;

        facilityDataReady = false;

        loadedFacilities = [];

        facilityCategoryLoadState.clear();

        facilityLoadedRouteBbox = currentFacilityBbox;
    }

    // Refresh emergency facility information.
    renderFacilities();

    if (typeof refreshRouteSafetyCards === 'function') {
        refreshRouteSafetyCards();
    }

    // Automatically load emergency facilities for the selected route.
    if (currentFacilityBbox) {
        loadEmergencyFacilities(false);
    }

    // Highlight only the selected route.
    if (selectedLine) {

        selectedLine.setStyle({
            color: '#078b92',
            weight: 8,
            opacity: 1
        });

        selectedLine.bringToFront();
    }

    // Update all route cards.
    routeResults.querySelectorAll('[data-route-card]').forEach(card => {

        const cardIndex = Number(card.dataset.routeCard);

        const isSelected = cardIndex === selectedIndex;

        card.classList.toggle('selected-route', isSelected);

        const status = card.querySelector('.route-selection-status');

        const button = card.querySelector('[data-route-index]');

        if (status) {
            status.textContent = isSelected
                ? 'Currently selected'
                : 'Not selected';
        }

        if (button) {
            button.textContent = isSelected
                ? 'Selected'
                : 'Show on map';

            button.setAttribute(
                'aria-pressed',
                String(isSelected)
            );
        }
    });

    // Zoom to the selected route.
    if (zoomToRoute && selectedLine) {

        routeMap.fitBounds(selectedLine.getBounds(), {
            padding: [30, 30]
        });
    }

}

// Public transport: live Geoapify Places API bus-stop search via same-origin PHP proxy.
let busStopLayer = null;
const busStopIcon = L.divIcon({
  className: 'fn-bus-stop-marker',
  html: '<span aria-hidden="true">🚌</span>',
  iconSize: [36, 36], iconAnchor: [18, 18], popupAnchor: [0, -16]
});

function fnDistanceToRouteMeters(stopLat, stopLon, routeCoords) {
  const R = 6371000, rad = Math.PI / 180;
  const lat0 = stopLat * rad;
  const px = R * stopLon * rad * Math.cos(lat0);
  const py = R * stopLat * rad;
  let minDistance = Infinity;
  for (let i = 1; i < routeCoords.length; i++) {
    const p1 = routeCoords[i - 1], p2 = routeCoords[i];
    const ax = R * Number(p1[0]) * rad * Math.cos(lat0);
    const ay = R * Number(p1[1]) * rad;
    const bx = R * Number(p2[0]) * rad * Math.cos(lat0);
    const by = R * Number(p2[1]) * rad;
    const dx = bx - ax, dy = by - ay;
    const length2 = dx * dx + dy * dy;
    const t = length2 ? Math.max(0, Math.min(1, ((px - ax) * dx + (py - ay) * dy) / length2)) : 0;
    const d = Math.hypot(px - (ax + t * dx), py - (ay + t * dy));
    if (d < minDistance) minDistance = d;
  }
  return minDistance;
}

routeResults.querySelectorAll('[data-bus-stops-index]').forEach(button => {
  button.addEventListener('click', async () => {
    const idx = Number(button.dataset.busStopsIndex);
    selectRoute(idx);
    const coords = routes[idx]?.geometry?.coordinates || [];
    const validCoords = coords.filter(p => Array.isArray(p) && Number.isFinite(Number(p[0])) && Number.isFinite(Number(p[1])));
    if (validCoords.length < 2) {
      button.insertAdjacentText('afterend', ' Route geometry is unavailable; calculate the route again.');
      return;
    }

    button.disabled = true;
    button.textContent = 'Loading Geoapify bus stops…';
    let notice = document.getElementById('busStopNotice');
    if (!notice) {
      notice = document.createElement('span');
      notice.id = 'busStopNotice';
      notice.className = 'muted';
      button.insertAdjacentElement('afterend', notice);
    }
    notice.textContent = 'Searching Geoapify for mapped bus stops along this route…';

    try {
      const response = await fetch('api/bus_stops_geoapify.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ route: validCoords }),
        cache: 'no-store'
      });
      const payload = await response.json().catch(() => ({}));
      if (!response.ok || !payload.success) {
        throw new Error(payload.error || `Geoapify bus-stop request failed (HTTP ${response.status}).`);
      }

      const features = Array.isArray(payload.features) ? payload.features : [];
      const nearby = features.map((feature, index) => {
        const props = feature.properties || {};
        const point = feature.geometry?.coordinates || [];
        const lon = Number(props.lon ?? point[0]);
        const lat = Number(props.lat ?? point[1]);
        if (!Number.isFinite(lat) || !Number.isFinite(lon)) return null;
        return {
          id: String(props.place_id || `${lat.toFixed(6)},${lon.toFixed(6)}`),
          name: props.name || props.address_line1 || props.formatted || 'Bus stop',
          address: props.formatted || props.address_line2 || '',
          lat, lon,
          categories: Array.isArray(props.categories) ? props.categories : [],
          distance: fnDistanceToRouteMeters(lat, lon, validCoords)
        };
      }).filter(Boolean)
        .filter(stop => Number.isFinite(stop.distance) && stop.distance <= 3000)
        .sort((a, b) => a.distance - b.distance);

      const unique = [];
      const seen = new Set();
      nearby.forEach(stop => {
        const key = stop.id || `${stop.lat.toFixed(6)},${stop.lon.toFixed(6)}`;
        if (!seen.has(key)) { seen.add(key); unique.push(stop); }
      });

      if (busStopLayer) routeMap.removeLayer(busStopLayer);
      busStopLayer = L.featureGroup();

      unique.forEach(stop => {
        const mapsUrl = `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(`${stop.lat},${stop.lon}`)}&travelmode=walking`;
        const popup = `<div class="fn-bus-popup"><strong>${esc(stop.name)}</strong><br><small>${esc(stop.address)}</small><br><small>${Math.round(stop.distance)} m from selected route</small><br><a class="btn small primary" href="${mapsUrl}" target="_blank" rel="noopener noreferrer">Get Directions</a></div>`;
        L.marker([stop.lat, stop.lon], { icon: busStopIcon }).bindPopup(popup).addTo(busStopLayer);
      });

      busStopLayer.addTo(routeMap);
      if (unique.length) {
        button.textContent = `Bus stops shown (${unique.length})`;
        notice.textContent = `Geoapify returned ${payload.total ?? features.length} mapped public-transport place(s); ${unique.length} are within 3 km of this route.`;
      } else {
        button.textContent = 'Retry bus stops';
        notice.textContent = `Geoapify returned ${payload.total ?? features.length} places, but none were within 3 km of this route. Try another route or refresh later.`;
      }
    } catch (error) {
      button.textContent = 'Retry bus stops';
      notice.textContent = error.message || 'Could not load bus stops from Geoapify.';
    } finally {
      button.disabled = false;
    }
  });
});
// External cab hand-off: the provider confirms availability, fare and booking in its own app/site.
routeResults.querySelectorAll('[data-cab-index]').forEach(button=>{
  button.addEventListener('click',()=>{
    const i=Number(button.dataset.cabIndex), route=routes[i], coords=route?.geometry?.coordinates||[];
    if(coords.length<2){alert('This route has no valid destination coordinates.');return;}
    const start=coords[0], end=coords[coords.length-1];
    const options=document.getElementById('cabOptions'+i); if(!options) return;
    const uber=options.querySelector('[data-cab-provider="uber"]');
    const ola=options.querySelector('[data-cab-provider="ola"]');
    uber.href=`https://m.uber.com/ul/?action=setPickup&pickup[latitude]=${encodeURIComponent(start[1])}&pickup[longitude]=${encodeURIComponent(start[0])}&dropoff[latitude]=${encodeURIComponent(end[1])}&dropoff[longitude]=${encodeURIComponent(end[0])}`;
    ola.href=`https://book.olacabs.com/?pickup_lat=${encodeURIComponent(start[1])}&pickup_lng=${encodeURIComponent(start[0])}&drop_lat=${encodeURIComponent(end[1])}&drop_lng=${encodeURIComponent(end[0])}`;
    options.hidden=!options.hidden;
  });
});

// Navigation options: in-app turn-by-turn guidance OR Google Maps.
function routeManeuverText(step, index, total) {
    const m = step && step.maneuver ? step.maneuver : {};
    const type = String(m.type || '').toLowerCase();
    const modifier = String(m.modifier || '').toLowerCase();
    const road = step && step.name ? ` onto ${step.name}` : '';
    if (type === 'depart') return `Start${road}`;
    if (type === 'arrive') return 'You have arrived at your destination';
    if (type === 'roundabout' || type === 'rotary') return `Enter the roundabout${modifier ? ` and take the ${modifier} exit` : ''}${road}`;
    if (type === 'merge') return `Merge${modifier ? ` ${modifier}` : ''}${road}`;
    if (type === 'on ramp') return `Take the ramp${modifier ? ` ${modifier}` : ''}${road}`;
    if (type === 'off ramp') return `Take the exit${modifier ? ` ${modifier}` : ''}${road}`;
    if (type === 'fork') return `At the fork, keep ${modifier || 'straight'}${road}`;
    if (type === 'end of road') return `At the end of the road, turn ${modifier || 'ahead'}${road}`;
    if (type === 'turn' || type === 'continue' || type === 'new name' || type === 'notification') {
        if (type === 'continue' || modifier === 'straight') return `Continue straight${road}`;
        return `Turn ${modifier || 'ahead'}${road}`;
    }
    return index === 0 ? `Begin the route${road}` : `Continue${road}`;
}

function routeStepsForNavigation(route) {
    const legs = Array.isArray(route?.legs) ? route.legs : [];
    const raw = legs.flatMap(leg => Array.isArray(leg.steps) ? leg.steps : []);
    if (raw.length) {
        return raw.map((step, index) => ({
            instruction: routeManeuverText(step, index, raw.length),
            distance: Number(step.distance) || 0,
            duration: Number(step.duration) || 0,
            location: step.maneuver?.location || step.geometry?.coordinates?.[0] || null,
            geometry: step.geometry?.coordinates || []
        })).filter(step => step.instruction);
    }
    // Fallback: retain usable in-app progress guidance even if OSRM omits steps.
    const coords = route?.geometry?.coordinates || [];
    if (coords.length < 2) return [];
    const totalDistance = Number(route.distance) || 0;
    const count = Math.min(8, Math.max(2, Math.ceil(coords.length / 30)));
    const steps = [];
    for (let i = 0; i < count; i++) {
        const idx = Math.min(coords.length - 1, Math.round(i * (coords.length - 1) / count));
        steps.push({
            instruction: i === 0 ? 'Start along the highlighted route' :
                (i === count - 1 ? 'Continue to the destination' : 'Continue along the highlighted route'),
            distance: totalDistance / count,
            duration: (Number(route.duration) || 0) / count,
            location: coords[idx],
            geometry: [coords[idx]]
        });
    }
    return steps;
}

function ensureInAppNavigationPanel() {
    let panel = document.getElementById('femNexusNavigationPanel');
    if (panel) return panel;
    panel = document.createElement('section');
    panel.id = 'femNexusNavigationPanel';
    panel.className = 'fn-navigation-panel';
    panel.setAttribute('aria-live', 'polite');
    panel.innerHTML = `
      <div class="fn-navigation-header">
        <div><span class="fn-navigation-kicker">FEMNEXUS NAVIGATION</span><h3>Route navigation</h3></div>
        <button type="button" class="fn-navigation-exit" data-nav-close>Exit Navigation</button>
      </div>
      <div class="fn-navigation-progress"><span data-nav-progress></span></div>
      <div class="fn-navigation-current">
        <div class="fn-navigation-arrow" data-nav-arrow>↑</div>
        <div><strong data-nav-instruction>Start from your selected source</strong><p data-nav-distance></p></div>
      </div>
      <div class="fn-navigation-meta"><span data-nav-step-count></span><span data-nav-remaining></span></div>
      <div class="fn-navigation-actions">
        <button type="button" class="btn primary small" data-nav-gps>My live location</button>
      </div>
      <p class="fn-navigation-note" data-nav-note>Navigation is ready from the route source. The map is focused on your starting point. Select “My live location” only if you want FeMnexus to track your current position and update directions as you move.</p>
      <details class="fn-navigation-directions">
        <summary>Show turn-by-turn directions</summary>
        <ol class="fn-navigation-list" data-nav-list></ol>
      </details>`;
    const host = document.getElementById('routeResults') || routeResults?.parentElement || document.body;
    host.prepend(panel);
    panel.querySelector('[data-nav-close]').addEventListener('click', () => {
        panel.hidden = true;
        stopInAppNavigationWatch();
    });
    panel.querySelector('[data-nav-gps]').addEventListener('click', startInAppNavigationWatch);
    return panel;
}

let activeNavigationSteps = [];
let activeNavigationStep = 0;
let activeNavigationRoute = null;
let navigationWatchId = null;
let navigationUserMarker = null;
let navigationLastPosition = null;

function stopInAppNavigationWatch() {
    if (navigationWatchId !== null && navigator.geolocation) {
        navigator.geolocation.clearWatch(navigationWatchId);
        navigationWatchId = null;
    }
}

function navigationDistanceMetres(aLat, aLon, bLat, bLon) {
    const rad = Math.PI / 180;
    const dLat = (bLat - aLat) * rad;
    const dLon = (bLon - aLon) * rad;
    const x = Math.sin(dLat / 2) ** 2 +
        Math.cos(aLat * rad) * Math.cos(bLat * rad) * Math.sin(dLon / 2) ** 2;
    return 6371000 * 2 * Math.atan2(Math.sqrt(x), Math.sqrt(1 - x));
}

function renderLiveNavigationStep() {
    if (!activeNavigationSteps.length) return;
    const panel = ensureInAppNavigationPanel();
    const step = activeNavigationSteps[activeNavigationStep];
    const total = activeNavigationSteps.length;
    panel.querySelector('[data-nav-instruction]').textContent = step.instruction;
    panel.querySelector('[data-nav-distance]').textContent =
        step.distance >= 1000 ? `${(step.distance / 1000).toFixed(1)} km for this step` : `${Math.max(0, Math.round(step.distance))} m for this step`;
    panel.querySelector('[data-nav-step-count]').textContent = `Step ${activeNavigationStep + 1} of ${total}`;
    const remaining = activeNavigationSteps.slice(activeNavigationStep).reduce((sum, s) => sum + s.distance, 0);
    panel.querySelector('[data-nav-remaining]').textContent = `Approx. ${(remaining / 1000).toFixed(1)} km remaining`;
    panel.querySelector('[data-nav-progress]').style.width = `${((activeNavigationStep + 1) / total) * 100}%`;
    panel.querySelector('[data-nav-arrow]').textContent = activeNavigationStep === total - 1 ? '✓' : '↑';
    panel.querySelector('[data-nav-list]').innerHTML = activeNavigationSteps.map((s, i) =>
        `<li class="${i === activeNavigationStep ? 'is-current' : i < activeNavigationStep ? 'is-done' : ''}"><strong>${i + 1}.</strong> ${escapeHtml(s.instruction)} <small>${s.distance >= 1000 ? (s.distance / 1000).toFixed(1) + ' km' : Math.round(s.distance) + ' m'}</small></li>`
    ).join('');
    if (activeNavigationStep === total - 1) {
        panel.querySelector('[data-nav-note]').textContent = 'You are approaching the destination. Follow local signs and confirm arrival.';
    }
}

function updateNavigationWithLivePosition(position) {
    const lat = position.coords.latitude;
    const lon = position.coords.longitude;
    navigationLastPosition = {lat, lon};
    const panel = ensureInAppNavigationPanel();

    // Keep the user's live marker on the map and follow it while navigation is active.
    if (routeMap && window.L) {
        if (!navigationUserMarker) {
            navigationUserMarker = L.circleMarker([lat, lon], {
                radius: 9, color: '#ffffff', weight: 3, fillColor: '#087fca', fillOpacity: 1
            }).addTo(routeMap).bindTooltip('Your live location');
        } else {
            navigationUserMarker.setLatLng([lat, lon]);
        }
        routeMap.setView([lat, lon], Math.max(routeMap.getZoom(), 16), {animate:true});
    }

    // Advance only when GPS reaches the next maneuver point; no manual step buttons.
    const nextIndex = Math.min(activeNavigationStep + 1, activeNavigationSteps.length - 1);
    const nextStep = activeNavigationSteps[nextIndex];
    if (nextStep && Array.isArray(nextStep.location) && nextStep.location.length >= 2) {
        const distanceToNext = navigationDistanceMetres(
            lat, lon, Number(nextStep.location[1]), Number(nextStep.location[0])
        );
        if (distanceToNext <= Math.max(35, Math.min(80, Number(position.coords.accuracy) || 35))) {
            activeNavigationStep = nextIndex;
            renderLiveNavigationStep();
        }
    }

    const current = activeNavigationSteps[activeNavigationStep];
    let distanceText = '';
    if (current && Array.isArray(current.location)) {
        const d = navigationDistanceMetres(lat, lon, Number(current.location[1]), Number(current.location[0]));
        distanceText = `You are approximately ${Math.round(d)} m from this direction.`;
    }
    panel.querySelector('[data-nav-note]').textContent =
        `Live location updated • GPS accuracy ±${Math.round(position.coords.accuracy || 0)} m. ${distanceText} Directions advance automatically as you approach the next turn.`;
}

function startInAppNavigationWatch() {
    const panel = ensureInAppNavigationPanel();
    if (!navigator.geolocation) {
        panel.querySelector('[data-nav-note]').textContent = 'This browser does not support live location. Try Google Maps navigation instead.';
        return;
    }
    stopInAppNavigationWatch();
    panel.querySelector('[data-nav-note]').textContent = 'Requesting live location permission…';
    navigationWatchId = navigator.geolocation.watchPosition(updateNavigationWithLivePosition, error => {
        const messages = {
            1: 'Location permission was denied. Allow location access for localhost in your browser settings.',
            2: 'Your location is currently unavailable. Check device location services and try again.',
            3: 'Location request timed out. Keep location services enabled and try again.'
        };
        panel.querySelector('[data-nav-note]').textContent =
            (messages[error.code] || 'Unable to retrieve your live location.') + ' Google Maps navigation remains available.';
        stopInAppNavigationWatch();
    }, {enableHighAccuracy:true, maximumAge:1000, timeout:20000});
}

routeResults.querySelectorAll('[data-inapp-navigation-index]').forEach(button => {
    button.addEventListener('click', () => {
        const index = Number(button.dataset.inappNavigationIndex);
        const route = routes[index];
        if (!route || !route.geometry?.coordinates?.length) {
            if (routeMessage) routeMessage.textContent = 'In-app navigation is unavailable for this route.';
            return;
        }
        selectRoute(index);
        activeNavigationRoute = route;
        // Begin in normal route-preview mode: focus the map on the route source.
        // Live GPS is optional and starts only when the user taps "My live location".
        const sourceCoordinate = route.geometry.coordinates[0];
        if (routeMap && Array.isArray(sourceCoordinate) && sourceCoordinate.length >= 2) {
            routeMap.setView([Number(sourceCoordinate[1]), Number(sourceCoordinate[0])], 16, { animate: true });
        }
        activeNavigationSteps = routeStepsForNavigation(route);
        activeNavigationStep = 0;
        navigationLastPosition = null;
        if (navigationUserMarker && routeMap) { routeMap.removeLayer(navigationUserMarker); navigationUserMarker = null; }
        const panel = ensureInAppNavigationPanel();
        panel.hidden = false;
        renderLiveNavigationStep();
        panel.querySelector('[data-nav-note]').textContent =
            'Starting point focused on the map. Follow the displayed route directions. Tap “My live location” whenever you want GPS tracking and automatic direction updates.';
        panel.scrollIntoView({behavior:'smooth', block:'nearest'});
    });
});

routeResults.querySelectorAll('[data-google-navigation-index]').forEach(button => {
    button.addEventListener('click', () => {
        const index = Number(button.dataset.googleNavigationIndex);
        const route = routes[index];
        const coordinates = route?.geometry?.coordinates || [];
        if (coordinates.length < 2) {
            if (routeMessage) routeMessage.textContent = 'Google Maps navigation is unavailable because this route has no valid coordinates.';
            return;
        }
        selectRoute(index);
        const first = coordinates[0], last = coordinates[coordinates.length - 1];
        const origin = `${Number(first[1])},${Number(first[0])}`;
        const destination = `${Number(last[1])},${Number(last[0])}`;
        const url = 'https://www.google.com/maps/dir/?api=1&origin=' +
            encodeURIComponent(origin) + '&destination=' +
            encodeURIComponent(destination) + '&travelmode=driving';
        window.open(url, '_blank', 'noopener');
    });
});



// 5. Add click events to the Show on Map buttons.
routeResults.querySelectorAll('[data-route-index]').forEach(button => {

    button.addEventListener('click', () => {

        const selectedIndex = Number(button.dataset.routeIndex);

        selectRoute(selectedIndex);
    });
});


// 6. Initially show all routes on the map.
routeMap.fitBounds(bounds, {
    padding: [25, 25]
});


// 7. Automatically select the fastest route.
selectRoute(fastestIndex, false);
// Fetch weather for every alternative so route comparison scores use the same
// current-weather evidence, not only the route currently highlighted.
routes.forEach((route, index) => {
    if (index !== fastestIndex) {
        loadWeatherForSelectedRoute(route).catch(error => {
            routeWeatherScores.delete(index);
            if (typeof refreshRouteSafetyCardsCallback === 'function') refreshRouteSafetyCardsCallback();
        });
    }
});


      routeMessage.className = 'result-box success';

routeMessage.textContent =
    `${routes.length} route option(s) found. ` +
    (routes.length < 3
        ? 'The routing service did not provide three distinct routes. '
        : '') +
    'Live traffic and verified safety rankings are not available.';

    } catch (error) {

    routeMessage.className = 'result-box error';

    routeMessage.textContent = error.message;

}

});
}

/* SafeRoute location autocomplete */
function setupLocationAutocomplete(inputId, suggestionsId, citySelectId) {
    const input = document.getElementById(inputId);
    const box = document.getElementById(suggestionsId);
    const citySelect = document.getElementById(citySelectId);

    if (!input || !box) return;

    let timer = null;
    let controller = null;

    // Known project location. This fallback remains available even if Photon
    // is temporarily unavailable. Coordinates are used only for this named POI.
    const localPlaces = [
        {
            name: 'Amity University Punjab',
            address: 'Sector 82A, IT City, Mohali, Punjab',
            city: 'Mohali',
            lat: 30.641744,
            lon: 76.738967,
            keywords: ['amity', 'amity university', 'amity mohali']
        }
    ];

    function renderSuggestions(features) {
        box.replaceChildren();

        features.forEach(feature => {
            const properties = feature.properties || {};
            const coordinates = feature.geometry?.coordinates;

            if (!Array.isArray(coordinates) || coordinates.length < 2) return;

            const lat = Number(coordinates[1]);
            const lon = Number(coordinates[0]);
            if (!Number.isFinite(lat) || !Number.isFinite(lon)) return;

            const name = properties.name || properties.street || 'Unnamed place';
            const details = [
                properties.street && properties.street !== name ? properties.street : '',
                properties.suburb,
                properties.city,
                properties.state
            ].filter(Boolean);

            const label = [name, ...details]
                .filter((value, index, array) => array.indexOf(value) === index)
                .join(', ');

            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'location-suggestion';
            button.textContent = label;

            button.addEventListener('click', () => {
                input.value = label;
                input.dataset.lat = String(lat);
                input.dataset.lon = String(lon);
                box.replaceChildren();
            });

            box.appendChild(button);
        });
    }

    input.addEventListener('input', () => {
        delete input.dataset.lat;
        delete input.dataset.lon;

        clearTimeout(timer);
        if (controller) controller.abort();
        box.replaceChildren();

        const query = input.value.trim();
        if (query.length < 2) return;

        timer = setTimeout(async () => {
            const selectedCity = citySelect ? citySelect.value : 'Chandigarh';
            const normalizedQuery = query.toLowerCase();
            const features = [];

            // Add known local results first. They do not depend on internet/API.
            localPlaces.forEach(place => {
                const matches = place.keywords.some(keyword =>
                    normalizedQuery.includes(keyword) || keyword.includes(normalizedQuery)
                );

                if (selectedCity === place.city && matches) {
                    features.push({
                        properties: {
                            name: place.name,
                            street: place.address,
                            city: place.city,
                            state: 'Punjab'
                        },
                        geometry: {
                            coordinates: [place.lon, place.lat]
                        }
                    });
                }
            });

            // Remote suggestions are optional; a failed remote request must not
            // suppress the local fallback above.
            controller = new AbortController();

            try {
                const url = new URL('https://photon.komoot.io/api/');
                const cityTerms = selectedCity === 'Mohali'
                    ? 'Mohali, Sahibzada Ajit Singh Nagar, Punjab, India'
                    : 'Chandigarh, India';

                url.searchParams.set('q', `${query}, ${cityTerms}`);
                url.searchParams.set('limit', '20');
                url.searchParams.set('lat', '30.7046');
                url.searchParams.set('lon', '76.7179');
                url.searchParams.set('lang', 'en');

                const response = await fetch(url.toString(), {
                    signal: controller.signal
                });

                if (response.ok) {
                    const data = await response.json();

                    (data.features || []).forEach(feature => {
                        const p = feature.properties || {};
                        const coordinates = feature.geometry?.coordinates;

                        if (!Array.isArray(coordinates) || coordinates.length < 2) return;

                        const lat = Number(coordinates[1]);
                        const lon = Number(coordinates[0]);

                        // Limit results to the Chandigarh–Mohali project area.
                        if (
                            !Number.isFinite(lat) || !Number.isFinite(lon) ||
                            lat < 30.55 || lat > 30.85 ||
                            lon < 76.60 || lon > 76.95
                        ) return;

                        const locality = [
                            p.name, p.city, p.district, p.county,
                            p.state_district, p.suburb, p.locality,
                            p.state, p.country
                        ].filter(Boolean).join(' ').toLowerCase();

                        const isChandigarh = locality.includes('chandigarh');
                        const isMohali =
                            locality.includes('mohali') ||
                            locality.includes('sas nagar') ||
                            locality.includes('sahibzada ajit singh nagar') ||
                            locality.includes('ajit singh nagar');

                        if (selectedCity === 'Chandigarh' && !isChandigarh) return;
                        if (selectedCity === 'Mohali' && !isMohali) return;

                        const duplicate = features.some(existing => {
                            const a = existing.geometry.coordinates;
                            return Math.abs(Number(a[1]) - lat) < 0.0001 &&
                                   Math.abs(Number(a[0]) - lon) < 0.0001;
                        });

                        if (!duplicate) features.push(feature);
                    });
                }
            } catch (error) {
                if (error.name !== 'AbortError') {
                    console.warn('Remote location suggestions unavailable; using local results.');
                }
            }

            // Ignore an older response if the user has since typed something else.
            if (input.value.trim() !== query) return;
            renderSuggestions(features);
        }, 300);
    });

    document.addEventListener('click', event => {
        if (event.target !== input && !box.contains(event.target)) {
            box.replaceChildren();
        }
    });
}

setupLocationAutocomplete('routeStart', 'startSuggestions', 'startCity');
setupLocationAutocomplete('routeDestination', 'destinationSuggestions', 'destinationCity');
['startCity', 'destinationCity'].forEach(cityId => {
    const citySelect = document.getElementById(cityId);

    if (citySelect) {
        citySelect.addEventListener('change', () => {
            const inputId = cityId === 'startCity'
                ? 'routeStart'
                : 'routeDestination';

            const input = document.getElementById(inputId);

            if (input) {
                delete input.dataset.lat;
                delete input.dataset.lon;
                input.value = '';
            }
        });
    }
});
// Ensure Leaflet calculates the correct map size after page layout.
window.addEventListener('load', () => {
    setTimeout(() => {
        if (
            typeof routeMap !== 'undefined' &&
            routeMap &&
            typeof routeMap.invalidateSize === 'function'
        ) {
            routeMap.invalidateSize();
        }
    }, 300);
});
