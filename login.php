<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user()) { header('Location: account.php'); exit; }
$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    if (!is_valid_gmail_address($email) || $password === '' || strlen($password) > 4096) {
        $error = 'Enter a valid Gmail address and password.';
    } else {
        // Basic per-session cooldown after repeated failures. For public deployment, add server-wide rate limiting.
        $now = time();
        $_SESSION['login_failures'] = $_SESSION['login_failures'] ?? [];
        $_SESSION['login_failures'] = array_values(array_filter($_SESSION['login_failures'], fn($t) => $t > $now - 900));
        if (count($_SESSION['login_failures']) >= 8) {
            $error = 'Too many unsuccessful attempts in this browser session. Wait 15 minutes and try again.';
        } else {
            $stmt = $conn->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = ? LIMIT 1');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                unset($_SESSION['login_failures']);
                $_SESSION['user'] = [
                    'id' => (int)$user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role']
                ];
                $update = $conn->prepare('UPDATE users SET last_login_at = CURRENT_TIMESTAMP WHERE id = ?');
                $update->bind_param('i', $user['id']);
                $update->execute();
                header('Location: account.php'); exit;
            }
            $_SESSION['login_failures'][] = $now;
            $error = 'Email or password is incorrect.';
        }
    }
}
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Log in | FemNexus</title><link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="assets/css/auth.css"><link rel="stylesheet" href="assets/css/femnexus-navy-contrast.css?v=1">
</head><body>
<header class="topbar"><a class="brand" href="index.php"><span class="brand-mark">F</span><span>FemNexus<small>Chandigarh · Mohali</small></span></a><nav><a href="index.php">Home</a><a href="signup.php">Sign up</a></nav></header>
<main class="auth-wrap"><section class="auth-card"><p class="eyebrow">WELCOME BACK</p><h1>Log in to FemNexus</h1><p class="auth-sub">Access your account and saved activity. Emergency access remains available without logging in.</p>
<?php if ($error): ?><div class="auth-alert" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="login.php" autocomplete="on">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<label>Email address<input type="email" name="email" value="<?= e($email) ?>" maxlength="190" pattern="[A-Za-z0-9][A-Za-z0-9.]{4,28}[A-Za-z0-9]@gmail\.com" title="Enter your Gmail address" autocomplete="username" required></label>
<label>Password<input type="password" name="password" maxlength="4096" autocomplete="current-password" required></label>
<button class="btn primary auth-submit" type="submit">Log in</button>
</form><p class="auth-bottom">New to FemNexus? <a href="signup.php">Create an account</a></p></section></main>
<footer><p>FemNexus prototype. Do not use this website as a replacement for emergency services.</p></footer>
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
