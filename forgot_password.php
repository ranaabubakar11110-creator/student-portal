<?php
require_once __DIR__ . '/includes/functions.php';

$sent = false;
$resetLink = '';
$error = '';

if (is_post()) {
    csrf_check();
    $email = strtolower(post('email'));
    if (!valid_email($email)) {
        $error = 'Please enter a valid e-mail address.';
    } else {
        // basic throttling: max 5 reset requests per hour per address
        $recent = (int) fetch_val(
            "SELECT COUNT(*) FROM password_resets pr JOIN users u ON u.id = pr.user_id WHERE u.email = ? AND pr.created_at > (NOW() - INTERVAL 1 HOUR)",
            [$email]
        );
        $user = fetch_one("SELECT id, full_name, email FROM users WHERE email = ? AND status <> 'inactive'", [$email]);
        if ($user && $recent < 5) {
            $token = bin2hex(random_bytes(32));
            q('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?,?, DATE_ADD(NOW(), INTERVAL ' . (int) RESET_TOKEN_TTL_MINUTES . ' MINUTE))', [$user['id'], hash('sha256', $token)]);
            $scheme = is_https() ? 'https' : 'http';
            $link = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url('reset_password.php?token=' . $token);
            $body = "Hello {$user['full_name']},\n\nWe received a request to reset your Student Portal password.\nOpen the link below within " . RESET_TOKEN_TTL_MINUTES . " minutes:\n\n$link\n\nIf you did not request this, you can ignore this e-mail.\n";
            @mail($user['email'], APP_NAME . ' password reset', $body, 'From: ' . SUPPORT_EMAIL);
            log_activity('password_reset_request', 'Reset requested for ' . $email, (int) $user['id']);
            if (RESET_DEMO_MODE) {
                $resetLink = $link;
            }
        }
        $sent = true;
    }
}

auth_start('Forgot password', 'Forgot your password?', 'Enter your e-mail address and we will send you a reset link.');
?>
<?php if ($error): ?><div class="alert alert-danger"><span><?= e($error) ?></span></div><?php endif; ?>
<?php if ($sent): ?>
  <div class="alert alert-success"><span>If an account exists for that e-mail address, a password reset link has been sent. The link is valid for <?= (int) RESET_TOKEN_TTL_MINUTES ?> minutes.</span></div>
  <?php if ($resetLink): ?>
    <div class="note">
      <strong>Demo mode:</strong> no mail server is configured, so use this link to reset the password:<br>
      <a href="<?= e($resetLink) ?>" style="word-break:break-all"><?= e($resetLink) ?></a>
    </div>
  <?php endif; ?>
  <p class="auth-foot"><a href="<?= e(url('login.php')) ?>">&larr; Back to sign in</a></p>
<?php else: ?>
  <form method="post" novalidate>
    <?= csrf_field() ?>
    <div class="form-group"><label for="email">E-mail address</label><input type="email" id="email" name="email" placeholder="you@studentportal.edu" required autofocus></div>
    <button class="btn btn-primary btn-lg btn-block" type="submit">Send reset link</button>
  </form>
  <p class="auth-foot"><a href="<?= e(url('login.php')) ?>">&larr; Back to sign in</a></p>
<?php endif; ?>
<?php auth_end(); ?>
