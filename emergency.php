<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$pageTitle = 'Emergency Assistance | FeMnexus';

$safetyContacts = [
    1 => ['name' => '', 'phone' => ''],
    2 => ['name' => '', 'phone' => '']
];

$user = current_user();

if ($user) {
    $stmt = $conn->prepare(
        'SELECT contact_number, contact_name, phone_number
         FROM safety_contacts
         WHERE user_id = ?
         ORDER BY contact_number'
    );

    if ($stmt) {
        $userId = (int)$user['id'];
        $stmt->bind_param('i', $userId);
        $stmt->execute();

        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $slot = (int)$row['contact_number'];

            if ($slot === 1 || $slot === 2) {
                $safetyContacts[$slot] = [
                    'name' => $row['contact_name'],
                    'phone' => $row['phone_number']
                ];
            }
        }

        $stmt->close();
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/emergency.css">
<link rel="stylesheet" href="assets/css/femnexus-navy-contrast.css?v=1">
</head>
<body>

<header class="emergency-header">
    <a class="emergency-brand" href="index.php">FeMnexus</a>

    <nav class="emergency-nav">
        <a href="index.php">Home</a>
        <a href="emergency.php#emergency-contacts" aria-current="page">Emergency</a>
        <a href="account.php">My Account</a>
    </nav>
</header>

<main class="emergency-container">

    <section class="emergency-hero" id="emergency-contacts">
        <p class="emergency-eyebrow">FEMNEXUS EMERGENCY SUPPORT</p>
        <h1>Need Help? We're Here.</h1>
        <p>
            Access emergency assistance and find nearby emergency
            facilities in Chandigarh and Mohali.
        </p>

        <div class="hero-emergency-numbers" aria-label="Clickable emergency helpline numbers">
            <a href="tel:112" aria-label="112, all emergencies"><strong>112</strong><span>All emergencies</span></a>
            <a href="tel:100" aria-label="100, police"><strong>100</strong><span>Police assistance</span></a>
            <a href="tel:102" aria-label="102, ambulance"><strong>102</strong><span>Ambulance</span></a>
            <a href="tel:101" aria-label="101, fire and rescue"><strong>101</strong><span>Fire and rescue</span></a>
            <a href="tel:181" aria-label="181, women helpline"><strong>181</strong><span>Women helpline</span></a>
            <a href="tel:1098" aria-label="1098, child helpline"><strong>1098</strong><span>Child helpline</span></a>
            <a href="tel:1930" aria-label="1930, cyber financial fraud helpline"><strong>1930</strong><span>Cyber fraud</span></a>
            <a href="tel:1073" aria-label="1073, road accident assistance"><strong>1073</strong><span>Road accident</span></a>
        </div>
        <small>Tap the number for the relevant service. For immediate danger or if you are unsure which service to contact, call 112.</small>
    </section>

<section class="sos-section">
    <p class="emergency-eyebrow">PERSONAL EMERGENCY SUPPORT</p>
    <h2>Need someone to know where you are?</h2>
    <p>
        Share your current location with your two saved safety contacts
        through WhatsApp.
    </p>

    
<div class="live-location-controls">
    <button type="button" id="getLocationBtn" class="sos-button">
        Start Live Location Sharing
    </button>

    <button type="button" id="stopLocationBtn" class="stop-button" disabled>
        Stop Sharing
    </button>
</div>

<p id="locationStatus" role="status" aria-live="polite">
    Live sharing is stopped. Start it when you need assistance.
</p>

<p id="lastLocationUpdate" class="facility-note">
    No location update received yet.
</p>

    <p id="locationStatus" role="status" aria-live="polite">
        Your location will only be accessed after you give permission.
    </p>

    <div id="locationResult" hidden>
        <p><strong>Your current location:</strong></p>

        <a id="mapLink" href="#" target="_blank" rel="noopener noreferrer">
            View location on Google Maps
        </a>

        <div class="sos-actions">
            <button type="button" id="shareContact1" disabled>
                Share with Contact 1
            </button>

            <button type="button" id="shareContact2" disabled>
                Share with Contact 2
            </button>

            <button type="button" id="shareAnyone" disabled>
                Share with Anyone on WhatsApp
            </button>
        </div>
    </div>

    <p class="facility-note">
        WhatsApp sharing requires you to press Send.
        This website does not automatically contact emergency services.
        For immediate danger, call 112.
    </p>
</section>
    <section class="nearby-facilities">
        <h2>Nearby Emergency Facilities</h2>
        <p>
            Find hospitals, police stations and fire stations around
            Chandigarh and Mohali.
        </p>

        <div class="facility-actions">
            <a
                href="https://www.google.com/maps/search/hospitals+near+Chandigarh+Mohali/"
                target="_blank"
                rel="noopener noreferrer"
            >Find Hospitals</a>

            <a
                href="https://www.google.com/maps/search/police+stations+near+Chandigarh+Mohali/"
                target="_blank"
                rel="noopener noreferrer"
            >Find Police Stations</a>

            <a
                href="https://www.google.com/maps/search/fire+stations+near+Chandigarh+Mohali/"
                target="_blank"
                rel="noopener noreferrer"
            >Find Fire Stations</a>
        </div>

        <p class="facility-note">
            Map results depend on the location selected in Google Maps.
            Confirm the facility's details before travelling.
        </p>
    </section>

    <section class="emergency-note">
        <h2>Important Safety Information</h2>
        <ul>
            <li>Call 112 directly if you are in immediate danger.</li>
            <li>Share your location with emergency responders when possible.</li>
            <li>Do not wait for this website to contact emergency services.</li>
        </ul>
    </section>

</main>

<footer class="emergency-footer">
    <p>FeMnexus — Safer journeys through informed decisions.</p>
</footer>


<script>
const safetyContacts = <?= json_encode(
    $safetyContacts,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

const startButton = document.getElementById('getLocationBtn');
const stopButton = document.getElementById('stopLocationBtn');
const locationStatus = document.getElementById('locationStatus');
const lastUpdate = document.getElementById('lastLocationUpdate');
const locationResult = document.getElementById('locationResult');
const mapLink = document.getElementById('mapLink');
const shareContact1 = document.getElementById('shareContact1');
const shareContact2 = document.getElementById('shareContact2');
const shareAnyone = document.getElementById('shareAnyone');

let watchId = null;
let currentLatitude = null;
let currentLongitude = null;
let sharingActive = false;

function updateLocation(position) {
    currentLatitude = position.coords.latitude;
    currentLongitude = position.coords.longitude;

    const mapUrl =
        'https://www.google.com/maps?q=' +
        currentLatitude + ',' + currentLongitude;

    mapLink.href = mapUrl;
    locationResult.hidden = false;

    const time = new Date().toLocaleTimeString();

    lastUpdate.textContent =
        'Last location update: ' + time +
        ' | Accuracy: approximately ' +
        Math.round(position.coords.accuracy) + ' metres.';

    locationStatus.textContent =
        'Location is updating while sharing is active.';

    shareContact1.disabled = !safetyContacts[1].phone;
    shareContact2.disabled = !safetyContacts[2].phone;
    shareAnyone.disabled = false;
}

function locationError(error) {
    let message = 'Unable to get your location.';

    if (error.code === error.PERMISSION_DENIED) {
        message = 'Location permission denied. Allow location access in your browser settings.';
        stopSharing(false);
    } else if (error.code === error.POSITION_UNAVAILABLE) {
        message = 'Your location is temporarily unavailable. Trying to reconnect may help.';
    } else if (error.code === error.TIMEOUT) {
        message = 'Location request timed out. Waiting for another update.';
    }

    locationStatus.textContent = message;
}

function startSharing() {
    if (!navigator.geolocation) {
        locationStatus.textContent =
            'Your browser does not support location access.';
        return;
    }

    if (sharingActive) return;

    sharingActive = true;
    startButton.disabled = true;
    stopButton.disabled = false;

    locationStatus.textContent =
        'Requesting location permission and waiting for GPS...';

    watchId = navigator.geolocation.watchPosition(
        updateLocation,
        locationError,
        {
            enableHighAccuracy: true,
            maximumAge: 0,
            timeout: 20000
        }
    );
}

function stopSharing(showMessage = true) {
    if (watchId !== null) {
        navigator.geolocation.clearWatch(watchId);
        watchId = null;
    }

    sharingActive = false;
    startButton.disabled = false;
    stopButton.disabled = true;

    if (showMessage) {
        locationStatus.textContent =
            'Live location updates stopped. Your last location remains available to share.';
    }
}

function shareLocationWithAnyone() {
    if (currentLatitude === null || currentLongitude === null) {
        locationStatus.textContent =
            'Wait until your first location update arrives before sharing.';
        return;
    }

    const mapUrl =
        'https://www.google.com/maps?q=' +
        currentLatitude + ',' + currentLongitude;

    const message =
        'FEMNEXUS EMERGENCY LOCATION UPDATE\n' +
        'My latest location: ' + mapUrl + '\n' +
        'Please contact me and help if needed. ' +
        'If I am in immediate danger, emergency services may be needed.';

    // An empty recipient opens WhatsApp's share flow so the user can choose anyone.
    const whatsappUrl =
        'https://wa.me/?text=' + encodeURIComponent(message);

    window.open(whatsappUrl, '_blank', 'noopener,noreferrer');
}

function shareLocation(contactNumber) {
    const contact = safetyContacts[contactNumber];

    if (!contact || !contact.phone) {
        locationStatus.textContent =
            'This safety contact is not saved. Sign in and add the contact first.';
        return;
    }

    if (currentLatitude === null || currentLongitude === null) {
        locationStatus.textContent =
            'Wait until your first location update arrives before sharing.';
        return;
    }

    let phone = contact.phone.replace(/\D/g, '');

    // Convert a 10-digit Indian mobile number to country-code format.
    if (phone.length === 10) {
        phone = '91' + phone;
    } else if (phone.length === 11 && phone.startsWith('0')) {
        phone = '91' + phone.substring(1);
    }

    const mapUrl =
        'https://www.google.com/maps?q=' +
        currentLatitude + ',' + currentLongitude;

    const message =
        'FEMNEXUS EMERGENCY LOCATION UPDATE\n' +
        'My latest location: ' + mapUrl + '\n' +
        'Please contact me and help if needed. ' +
        'If I am in immediate danger, emergency services may be needed.';

    const whatsappUrl =
        'https://wa.me/' + phone +
        '?text=' + encodeURIComponent(message);

    window.open(whatsappUrl, '_blank', 'noopener,noreferrer');
}

startButton.addEventListener('click', startSharing);

stopButton.addEventListener('click', function () {
    stopSharing();
});

shareContact1.addEventListener('click', function () {
    shareLocation(1);
});

shareContact2.addEventListener('click', function () {
    shareLocation(2);
});

shareAnyone.addEventListener('click', shareLocationWithAnyone);

window.addEventListener('pagehide', function () {
    if (watchId !== null) {
        navigator.geolocation.clearWatch(watchId);
    }
});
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

</body>
</html>

