<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) { header('Location: account.php'); exit; }
$error = '';
$name = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string)($_POST['name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');
    if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 80 || !preg_match("/^[\\p{L}\\p{M} .'-]+$/u", $name)) {
        $error = 'Name must be 2–80 characters and use letters, spaces, apostrophes, periods, or hyphens.';
    } elseif (!is_valid_gmail_address($email)) {
        $error = 'Enter a valid Gmail address (example: yourname@gmail.com).';
    } elseif (!is_strong_password($password)) {
        $error = 'Password must be at least 8 characters and include an uppercase letter, a lowercase letter, a digit, and a special character.';
    } elseif ($password !== $confirm) {
        $error = 'The password confirmation does not match.';
    } else {
        $stmt = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()) {
            $error = 'An account with this email already exists. Try logging in instead.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'user'; // Public signup can never create an admin.
            $insert = $conn->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
            $insert->bind_param('ssss', $name, $email, $hash, $role);
            if ($insert->execute()) {
                session_regenerate_id(true);
                $_SESSION['user'] = ['id'=>(int)$insert->insert_id, 'name'=>$name, 'email'=>$email, 'role'=>'user'];
                header('Location: account.php'); exit;
            }
            $error = 'Could not create the account. Please try again.';
        }
    }
}
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sign up | FemNexus</title><link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="assets/css/auth.css"><link rel="stylesheet" href="assets/css/femnexus-navy-contrast.css?v=1">
</head><body>
<header class="topbar"><a class="brand" href="index.php"><span class="brand-mark">F</span><span>FemNexus<small>Chandigarh · Mohali</small></span></a><nav><a href="index.php">Home</a><a href="login.php">Log in</a></nav></header>
<main class="auth-wrap"><section class="auth-card"><p class="eyebrow">CREATE YOUR ACCOUNT</p><h1>Join FemNexus</h1><p class="auth-sub">Create an account to access user features. You can still access emergency assistance without signing in.</p>
<?php if ($error): ?><div class="auth-alert" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="signup.php" autocomplete="on">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<label>Full name<input type="text" name="name" value="<?= e($name) ?>" minlength="2" maxlength="80" autocomplete="name" required></label>
<label>Email address<input type="email" name="email" value="<?= e($email) ?>" maxlength="190" pattern="[A-Za-z0-9][A-Za-z0-9.]{4,28}[A-Za-z0-9]@gmail\.com" title="Enter a valid Gmail address, such as yourname@gmail.com" autocomplete="email" required></label>
<label>Password<input type="password" name="password" minlength="8" maxlength="72" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9]).{8,72}" title="Use at least 8 characters with uppercase, lowercase, a digit, and a special character." autocomplete="new-password" required><small>Minimum 8 characters, including uppercase, lowercase, a number and a special character.</small></label>
<label>Confirm password<input type="password" name="confirm_password" minlength="8" maxlength="72" autocomplete="new-password" required></label>
<button class="btn primary auth-submit" type="submit">Create account</button>
</form><p class="auth-bottom">Already registered? <a href="login.php">Log in</a></p></section></main>
<footer><p>Never use a password you use for another website.</p></footer>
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
