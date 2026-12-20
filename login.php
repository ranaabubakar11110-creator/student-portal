<?php
require_once __DIR__ . '/includes/functions.php';

if ($u = current_user()) {
    redirect(dashboard_url($u['role']));
}

$roles = ['student' => ['Student', 'cap'], 'teacher' => ['Faculty', 'users'], 'admin' => ['Admin', 'shield']];
$role = get_str('role', 'student');
if (!isset($roles[$role])) {
    $role = 'student';
}
$error = '';
$email = '';

if (is_post()) {
    csrf_check();
    $role = post('role', 'student');
    if (!isset($roles[$role])) {
        $role = 'student';
    }
    $email = post('email');
    [$ok, $error] = attempt_login($email, (string) ($_POST['password'] ?? ''), $role);
    if ($ok) {
        $next = $_SESSION['next'] ?? '';
        unset($_SESSION['next']);
        if ($next && strpos($next, BASE_URL . '/' . $role . '/') === 0 && !preg_match('/[\r\n]/', $next)) {
            header('Location: ' . $next);
            exit;
        }
        flash('success', 'Welcome back, ' . explode(' ', current_user()['full_name'])[0] . '!');
        redirect(dashboard_url($role));
    }
}

auth_start('Sign in', 'Welcome back', 'Sign in to access your ' . strtolower($roles[$role][0]) . ' dashboard.');
?>
<div class="role-tabs">
  <?php foreach ($roles as $k => $r): ?>
    <a href="<?= e(url('login.php?role=' . $k)) ?>" class="<?= $k === $role ? 'active' : '' ?>"><?= icon($r[1], 16) ?> <?= e($r[0]) ?></a>
  <?php endforeach; ?>
</div>
<?php if ($error): ?><div class="alert alert-danger"><span><?= e($error) ?></span></div><?php endif; ?>
<form method="post" autocomplete="on" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="role" value="<?= e($role) ?>">
  <div class="form-group">
    <label for="email">E-mail address</label>
    <input type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="you@studentportal.edu" required autofocus>
  </div>
  <div class="form-group">
    <label for="password">Password</label>
    <div class="pw-wrap">
      <input type="password" id="password" name="password" placeholder="Enter your password" required>
      <button type="button" class="icon-btn pw-toggle" data-pw-toggle aria-label="Show password"><?= icon('eye', 18) ?></button>
    </div>
  </div>
  <div class="auth-links"><span></span><a href="<?= e(url('forgot_password.php')) ?>">Forgot password?</a></div>
  <button class="btn btn-primary btn-lg btn-block" type="submit">Sign in as <?= e($roles[$role][0]) ?></button>
</form>
<?php if ($role !== 'admin'): ?>
  <p class="auth-foot">New to Student Portal? <a href="<?= e(url('register.php?role=' . $role)) ?>"><strong>Create an account</strong></a></p>
<?php endif; ?>
<?php if (SHOW_DEMO_HINTS): ?>
  <div class="demo-box">
    <strong>Demo accounts</strong> (from the sample database):<br>
    <?php $demo = ['student' => ['student@studentportal.edu', 'Student@123'], 'teacher' => ['teacher@studentportal.edu', 'Teacher@123'], 'admin' => ['admin@studentportal.edu', 'Admin@123']]; ?>
    <code><?= e($demo[$role][0]) ?></code> / <code><?= e($demo[$role][1]) ?></code>
  </div>
<?php endif; ?>
<?php auth_end(); ?>
