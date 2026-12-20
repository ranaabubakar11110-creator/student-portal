<?php
require_once __DIR__ . '/includes/functions.php';

$token = get_str('token') ?: post('token');
$row = null;
if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    $row = fetch_one(
        'SELECT pr.*, u.email, u.full_name FROM password_resets pr JOIN users u ON u.id = pr.user_id
         WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at > NOW()',
        [hash('sha256', $token)]
    );
}
$errors = [];

if ($row && is_post()) {
    csrf_check();
    $pw = (string) ($_POST['password'] ?? '');
    $pw2 = (string) ($_POST['confirm_password'] ?? '');
    $errors = password_errors($pw);
    if ($pw !== $pw2) {
        $errors[] = 'Passwords do not match.';
    }
    if (!$errors) {
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $row['user_id']]);
        q('UPDATE password_resets SET used_at = NOW() WHERE user_id = ?', [$row['user_id']]);
        q('DELETE FROM login_attempts WHERE email = ?', [$row['email']]);
        log_activity('password_reset', 'Password reset completed', (int) $row['user_id']);
        flash('success', 'Your password has been reset. You can now sign in.');
        redirect('login.php');
    }
}

auth_start('Reset password', 'Choose a new password', $row ? 'Resetting password for ' . $row['email'] : '');
?>
<?php if (!$row): ?>
  <div class="alert alert-danger"><span>This password reset link is invalid or has expired.</span></div>
  <a class="btn btn-primary btn-block" href="<?= e(url('forgot_password.php')) ?>">Request a new link</a>
<?php else: ?>
  <?php if ($errors): ?><div class="alert alert-danger"><div><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div></div><?php endif; ?>
  <form method="post" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <div class="form-group"><label>New password</label>
      <div class="pw-wrap"><input type="password" name="password" data-pw-meter required autocomplete="new-password" autofocus><button type="button" class="icon-btn pw-toggle" data-pw-toggle aria-label="Show password"><?= icon('eye', 18) ?></button></div>
      <div class="hint">Min <?= PASSWORD_MIN_LENGTH ?> characters with letters and numbers.</div></div>
    <div class="form-group"><label>Confirm new password</label><input type="password" name="confirm_password" required autocomplete="new-password"></div>
    <button class="btn btn-primary btn-lg btn-block" type="submit">Reset password</button>
  </form>
<?php endif; ?>
<?php auth_end(); ?>
