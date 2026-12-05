<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$user = current_user();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$message = '';
$error = '';
$contacts = [
    1 => ['name' => '', 'phone' => ''],
    2 => ['name' => '', 'phone' => '']
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $names = [
        1 => trim((string)($_POST['contact1_name'] ?? '')),
        2 => trim((string)($_POST['contact2_name'] ?? ''))
    ];
    $phones = [
        1 => trim((string)($_POST['contact1_phone'] ?? '')),
        2 => trim((string)($_POST['contact2_phone'] ?? ''))
    ];

    $valid = true;
    for ($i = 1; $i <= 2; $i++) {
        $contacts[$i] = ['name' => $names[$i], 'phone' => $phones[$i]];
        if ($names[$i] === '' && $phones[$i] === '') continue;

        if ($names[$i] === '' || strlen($names[$i]) > 80 ||
            !preg_match('/^[0-9+() -]{7,20}$/', $phones[$i])) {
            $valid = false;
            $error = 'Enter a valid name and phone number for each contact.';
            break;
        }
    }

    if ($valid) {
        try {
            $conn->begin_transaction();
            $delete = $conn->prepare('DELETE FROM safety_contacts WHERE user_id = ?');
            $delete->bind_param('i', $user['id']);
            $delete->execute();
            $delete->close();

            $insert = $conn->prepare(
                'INSERT INTO safety_contacts (user_id, contact_number, contact_name, phone_number)
                 VALUES (?, ?, ?, ?)'
            );
            for ($i = 1; $i <= 2; $i++) {
                if ($names[$i] === '' && $phones[$i] === '') continue;
                $userId = (int)$user['id'];
                $slot = $i;
                $contactName = $names[$i];
                $phoneNumber = $phones[$i];
                $insert->bind_param('iiss', $userId, $slot, $contactName, $phoneNumber);
                $insert->execute();
            }
            $insert->close();
            $conn->commit();
            $message = 'Safety contacts saved successfully.';
        } catch (Throwable $exception) {
            $conn->rollback();
            $error = 'Unable to save contacts. Please try again.';
        }
    }
}

$stmt = $conn->prepare(
    'SELECT contact_number, contact_name, phone_number
     FROM safety_contacts WHERE user_id = ? ORDER BY contact_number'
);
$stmt->bind_param('i', $user['id']);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $slot = (int)$row['contact_number'];
    if ($slot === 1 || $slot === 2) {
        $contacts[$slot] = ['name' => $row['contact_name'], 'phone' => $row['phone_number']];
    }
}
$stmt->close();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>My Account | FeMnexus</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/auth.css">
  <style>
    .account-page-wrap{min-height:calc(100vh - 78px);padding:48px 20px 80px;background:linear-gradient(135deg,#f2f9f9,#eaf5f4)}
    .account-page-inner{width:100%;max-width:760px;margin:0 auto}
    .account-page-heading{text-align:center;margin:0 auto 26px}
    .account-page-heading .eyebrow{margin-bottom:9px}
    .account-page-heading h1{font-size:clamp(27px,4vw,36px);letter-spacing:-1px;margin:0 0 8px;color:#172c3b}
    .account-page-heading p{color:#6e7f8c;font-size:13px;margin:0}
    .account-profile-card{max-width:100%;margin:0 auto 20px;padding:22px 26px}
    .account-profile-card h2{font-size:17px;margin:0 0 6px}
    .account-preparedness-card{max-width:100%;margin:0 auto;padding:30px}
    .account-preparedness-card .eyebrow,.account-preparedness-card h2,.account-preparedness-card>.auth-sub{text-align:center}
    .account-preparedness-card h2{font-size:25px;margin:0 0 8px}
    .account-contact-grid{display:grid;grid-template-columns:1fr 1fr;gap:18px}
    .account-contact-box{padding:17px;border:1px solid #e5edef;border-radius:13px;background:#fbfdfd}
    .account-contact-box h3{margin:0 0 12px;font-size:14px;color:#284653}
    .account-contact-box label{margin:12px 0}
    .account-save-row{text-align:center}
    .account-save-row button{min-width:220px}
    .account-status{padding:11px 14px;border-radius:9px;font-size:12px;margin:15px 0}
    .account-status.success{background:#e8f7ef;color:#236b47}
    .account-status.error{background:#fff0ef;color:#a12620}
    .account-topbar nav{display:flex;align-items:center;gap:22px}
    .account-topbar nav a{font-size:13px;text-decoration:none;color:#526674;font-weight:700}
    .account-topbar nav a:hover{color:var(--teal)}
    @media(max-width:650px){.account-page-wrap{padding:30px 14px 70px}.account-contact-grid{grid-template-columns:1fr}.account-preparedness-card{padding:22px}.account-topbar{align-items:center}.account-topbar nav{gap:14px}}
  </style>
<link rel="stylesheet" href="assets/css/femnexus-navy-contrast.css?v=1">
</head>
<body>
<header class="topbar account-topbar">
  <a class="brand" href="index.php">
    <span class="brand-mark">F</span>
    <span>FeMnexus<small>Chandigarh · Mohali</small></span>
  </a>
  <nav aria-label="Account navigation">
    <a href="index.php">Home</a>
    <a href="logout.php">Logout</a>
  </nav>
</header>

<main class="account-page-wrap">
  <div class="account-page-inner">
    <section class="account-page-heading">
      <p class="eyebrow">YOUR ACCOUNT</p>
      <h1>Welcome, <?= e($user['name']) ?></h1>
      <p>Manage your account details and emergency preparedness.</p>
    </section>

    <section class="auth-card account-profile-card">
      <h2>Account Information</h2>
      <div class="account-details">
        <p><b>Name</b><span><?= e($user['name']) ?></span></p>
        <p><b>Email</b><span><?= e($user['email']) ?></span></p>
        <p><b>Account role</b><span><?= e($user['role']) ?></span></p>
      </div>
    </section>

    <section class="auth-card account-preparedness-card">
      <p class="eyebrow">EMERGENCY PREPAREDNESS</p>
      <h2>My Safety Contacts</h2>
      <p class="auth-sub">Save two trusted contacts to share your location with during an emergency.</p>

      <?php if ($message !== ''): ?>
        <div class="account-status success" role="status"><?= e($message) ?></div>
      <?php endif; ?>
      <?php if ($error !== ''): ?>
        <div class="account-status error" role="alert"><?= e($error) ?></div>
      <?php endif; ?>

      <form method="post" action="account.php">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="account-contact-grid">
          <div class="account-contact-box">
            <h3>Safety Contact 1</h3>
            <label for="contact1_name">Contact name
              <input type="text" id="contact1_name" name="contact1_name" maxlength="80"
                     value="<?= e($contacts[1]['name']) ?>" placeholder="Enter trusted contact's name">
            </label>
            <label for="contact1_phone">Mobile number
              <input type="tel" id="contact1_phone" name="contact1_phone" maxlength="20"
                     value="<?= e($contacts[1]['phone']) ?>" placeholder="Enter mobile number">
            </label>
          </div>
          <div class="account-contact-box">
            <h3>Safety Contact 2</h3>
            <label for="contact2_name">Contact name
              <input type="text" id="contact2_name" name="contact2_name" maxlength="80"
                     value="<?= e($contacts[2]['name']) ?>" placeholder="Enter trusted contact's name">
            </label>
            <label for="contact2_phone">Mobile number
              <input type="tel" id="contact2_phone" name="contact2_phone" maxlength="20"
                     value="<?= e($contacts[2]['phone']) ?>" placeholder="Enter mobile number">
            </label>
          </div>
        </div>
        <div class="account-save-row">
          <button type="submit" class="btn primary" style="margin-top:22px">Save Safety Contacts</button>
        </div>
      </form>
      <p class="auth-sub" style="margin:18px 0 0;text-align:center">
        Saving contacts does not send a message or share your location automatically.
      </p>
    </section>
  </div>
</main>

<button type="button" class="femnexus-back-button" id="femnexusBackButton"
        aria-label="Go back to the previous page" title="Go back">
  <span aria-hidden="true">←</span><span>Back</span>
</button>
<script>
(() => {
  const backButton = document.getElementById('femnexusBackButton');
  if (!backButton) return;
  backButton.addEventListener('click', () => {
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
