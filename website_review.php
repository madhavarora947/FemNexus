<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$user = current_user();
$message = '';
$error = '';
$dbReady = isset($conn) && $conn instanceof mysqli && !$conn->connect_errno;

// Keep reviews in their own table and link every submission to the signed-in user.
if ($dbReady) {
    $createSql = "CREATE TABLE IF NOT EXISTS website_reviews (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        rating TINYINT UNSIGNED NOT NULL,
        feedback TEXT NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_website_reviews_user (user_id),
        INDEX idx_website_reviews_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    if (!$conn->query($createSql)) {
        $dbReady = false;
        $error = 'The review database table could not be prepared. Please check your MySQL permissions.';
    } else {
        // Upgrade older installations without deleting any reviews already stored.
        $col = $conn->query("SHOW COLUMNS FROM website_reviews LIKE 'user_id'");
        if ($col && $col->num_rows === 0) {
            $conn->query('ALTER TABLE website_reviews ADD COLUMN user_id INT UNSIGNED NULL AFTER id');
        }
        if ($col) $col->free();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT);
    $feedback = trim((string)($_POST['feedback'] ?? ''));
    if ($rating === false || $rating === null || $rating < 1 || $rating > 5) {
        $error = 'Please choose a rating from 1 to 5.';
    } elseif ($feedback === '' || mb_strlen($feedback) > 2000) {
        $error = 'Please write your review (up to 2,000 characters).';
    } elseif (!$dbReady) {
        $error = $error ?: 'Database connection is unavailable. Your review was not saved.';
    } else {
        $uid = (int)($user['id'] ?? 0);
        $stmt = $conn->prepare('INSERT INTO website_reviews (user_id, rating, feedback) VALUES (?, ?, ?)');
        if ($stmt) {
            $stmt->bind_param('iis', $uid, $rating, $feedback);
            if ($stmt->execute()) {
                $message = 'Thank you! Your review has been saved successfully.';
                $_POST = [];
            } else {
                $error = 'Your review could not be saved. Please try again.';
            }
            $stmt->close();
        } else {
            $error = 'The review form is temporarily unavailable. Please check the website_reviews table.';
        }
    }
}
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$selectedRating = (int)($_POST['rating'] ?? 0);
$oldFeedback = (string)($_POST['feedback'] ?? '');
$ratingOptions = [
    1 => ['emoji' => '😞', 'label' => 'Very poor'],
    2 => ['emoji' => '😕', 'label' => 'Poor'],
    3 => ['emoji' => '😐', 'label' => 'Okay'],
    4 => ['emoji' => '😊', 'label' => 'Good'],
    5 => ['emoji' => '🤩', 'label' => 'Excellent'],
];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Website Review | FeMnexus</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/feedback.css">
<link rel="stylesheet" href="assets/css/femnexus-navy-contrast.css?v=1">
</head>
<body class="website-review-body">
<header class="topbar feedback-topbar">
    <a class="brand" href="index.php"><span class="brand-mark">F</span><span>FeMnexus<small>Chandigarh · Mohali</small></span></a>
    <nav><a href="index.php">Home</a><a href="account.php">My Account</a><a href="emergency.php" class="review-emergency-link">Emergency</a></nav>
</header>
<main class="feedback-page website-review-page">
    <div class="review-wrap">
        <section class="review-hero">
            <span class="review-hero-icon" aria-hidden="true">♡</span>
            <p class="eyebrow">YOUR VOICE MATTERS</p>
            <h1>Help us make FeMnexus better.</h1>
            <p>Your experience matters. Tell us what is working well and what we can improve to make every journey safer and easier.</p>
            <div class="review-trust"><span aria-hidden="true">✓</span> Your review is securely linked to your FemNexus account.</div>
        </section>

        <section class="feedback-form-card review-card" aria-labelledby="reviewTitle">
            <div class="review-card-heading">
                <div><p class="eyebrow">WEBSITE EXPERIENCE</p><h2 id="reviewTitle">Share your review</h2></div>
                <span class="review-heading-emoji" aria-hidden="true">✦</span>
            </div>
            <p class="lead">Hi <?= h($user['name'] ?? 'there') ?>! How was your experience using FeMnexus?</p>
            <?php if ($message): ?><div class="result-box success" role="status"><?= h($message) ?></div><?php endif; ?>
            <?php if ($error): ?><div class="result-box error" role="alert"><?= h($error) ?></div><?php endif; ?>
            <form method="post" class="website-review-form">
                <input type="hidden" name="csrf_token" value="<?= h(csrf_token()) ?>">
                <fieldset class="review-rating-fieldset">
                    <legend>Choose your rating</legend>
                    <p class="rating-hint">Select one emoji from very poor to excellent.</p>
                    <div class="review-rating-options">
                        <?php foreach ($ratingOptions as $number => $option): ?>
                        <label class="review-rating-option">
                            <input type="radio" name="rating" value="<?= $number ?>" required <?= $selectedRating === $number ? 'checked' : '' ?> aria-label="<?= $number ?> out of 5 - <?= h($option['label']) ?>">
                            <span class="rating-emoji" aria-hidden="true"><?= $option['emoji'] ?></span>
                            <span class="rating-number"><?= $number ?> / 5</span>
                            <span class="rating-label"><?= h($option['label']) ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
                <label class="review-text-label" for="reviewFeedback">Your review</label>
                <textarea id="reviewFeedback" name="feedback" maxlength="2000" required placeholder="What did you find useful? Was anything confusing? What should we improve?"><?= h($oldFeedback) ?></textarea>
                <div class="review-form-meta"><span>Your feedback helps us improve the experience.</span><span id="reviewCharCount">0 / 2000</span></div>
                <button class="btn primary feedback-submit review-submit" type="submit"><span>Submit Website Review</span><span aria-hidden="true">→</span></button>
            </form>
            <p class="feedback-foot">Please do not include passwords, personal contact details or other sensitive information in your review.</p>
            <a class="review-back-link" href="index.php">← Back to FeMnexus</a>
        </section>
    </div>
</main>
<script>
(() => {
    const field = document.getElementById('reviewFeedback');
    const count = document.getElementById('reviewCharCount');
    if (!field || !count) return;
    const update = () => { count.textContent = `${field.value.length} / 2000`; };
    field.addEventListener('input', update);
    update();
})();
</script>
</body>
</html>
