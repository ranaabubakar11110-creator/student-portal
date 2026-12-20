<?php
require_once __DIR__ . '/includes/functions.php';

if ($u = current_user()) {
    redirect(dashboard_url($u['role']));
}

$role = get_str('role', 'student');
if (!in_array($role, ['student', 'teacher'], true)) {
    $role = 'student';
}
$departments = fetch_all('SELECT id, name FROM departments ORDER BY name');
$errors = [];
$v = ['full_name' => '', 'email' => '', 'phone' => '', 'department_id' => '', 'semester_no' => '1', 'program' => '', 'interests' => '', 'designation' => '', 'qualification' => '', 'specialization' => ''];

if (is_post()) {
    csrf_check();
    $role = post('role', 'student');
    if (!in_array($role, ['student', 'teacher'], true)) {
        $role = 'student';
    }
    foreach ($v as $k => $_) {
        $v[$k] = post($k);
    }
    $pw = (string) ($_POST['password'] ?? '');
    $pw2 = (string) ($_POST['confirm_password'] ?? '');
    $v['email'] = strtolower($v['email']);

    if (mb_strlen($v['full_name']) < 3 || mb_strlen($v['full_name']) > 120) {
        $errors[] = 'Please enter your full name (3-120 characters).';
    }
    if (!valid_email($v['email'])) {
        $errors[] = 'Please enter a valid e-mail address.';
    } elseif (email_exists($v['email'])) {
        $errors[] = 'An account with this e-mail address already exists.';
    }
    if ($v['phone'] !== '' && !preg_match('/^[0-9+()\-\s]{6,25}$/', $v['phone'])) {
        $errors[] = 'Please enter a valid phone number.';
    }
    $errors = array_merge($errors, password_errors($pw));
    if ($pw !== $pw2) {
        $errors[] = 'Passwords do not match.';
    }
    $deptId = (int) $v['department_id'];
    if (!$deptId || !fetch_val('SELECT COUNT(*) FROM departments WHERE id = ?', [$deptId])) {
        $errors[] = 'Please choose your department.';
    }

    if (!$errors) {
        try {
            if ($role === 'student') {
                create_student_account($v['full_name'], $v['email'], $pw, [
                    'phone' => $v['phone'], 'department_id' => $deptId, 'semester_no' => (int) $v['semester_no'],
                    'program' => $v['program'], 'interests' => $v['interests'], 'admission_year' => (int) date('Y'),
                ]);
                $status = 'active';
            } else {
                $status = TEACHER_REQUIRES_APPROVAL ? 'pending' : 'active';
                create_teacher_account($v['full_name'], $v['email'], $pw, [
                    'phone' => $v['phone'], 'department_id' => $deptId, 'designation' => $v['designation'],
                    'qualification' => $v['qualification'], 'specialization' => $v['specialization'], 'status' => $status,
                ]);
            }
            $newUser = fetch_one('SELECT * FROM users WHERE email = ?', [$v['email']]);
            log_activity('register', ucfirst($role) . ' account created: ' . $v['email'], (int) $newUser['id']);
            foreach (fetch_all("SELECT id FROM users WHERE role = 'admin' AND status = 'active'") as $adm) {
                notify((int) $adm['id'], 'New ' . $role . ' registration', $v['full_name'] . ' (' . $v['email'] . ') joined the portal.', 'admin/' . $role . 's.php');
            }
            if ($status === 'active') {
                login_user($newUser);
                flash('success', 'Your account has been created. Welcome to Student Portal!');
                redirect(dashboard_url($role));
            }
            flash('info', 'Registration received. An administrator must approve your account before you can sign in.');
            redirect('login.php?role=teacher');
        } catch (Throwable $ex) {
            $errors[] = 'Sorry, we could not create your account. Please try again.' . (DEBUG_MODE ? ' ' . $ex->getMessage() : '');
        }
    }
}

auth_start('Create account', 'Create your account', 'Join Student Portal as a student or faculty member.');
?>
<script>document.querySelector('.auth-card').classList.add('wide');</script>
<?php if ($errors): ?>
  <div class="alert alert-danger"><div><strong>Please fix the following:</strong><ul style="margin:6px 0 0 18px;padding:0"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div></div>
<?php endif; ?>
<form method="post" novalidate>
  <?= csrf_field() ?>
  <select name="role" data-role-switch style="display:none">
    <option value="student" <?= $role === 'student' ? 'selected' : '' ?>>Student</option>
    <option value="teacher" <?= $role === 'teacher' ? 'selected' : '' ?>>Teacher</option>
  </select>
  <div class="role-tabs" style="grid-template-columns:repeat(2,1fr)">
    <button type="button" data-role-pick="student" class="<?= $role === 'student' ? 'active' : '' ?>"><?= icon('cap', 16) ?> I am a Student</button>
    <button type="button" data-role-pick="teacher" class="<?= $role === 'teacher' ? 'active' : '' ?>"><?= icon('users', 16) ?> I am Faculty</button>
  </div>
  <div class="form-grid">
    <div class="form-group full"><label>Full name <span class="req">*</span></label><input type="text" name="full_name" value="<?= e($v['full_name']) ?>" required maxlength="120"></div>
    <div class="form-group"><label>E-mail address <span class="req">*</span></label><input type="email" name="email" value="<?= e($v['email']) ?>" required></div>
    <div class="form-group"><label>Phone</label><input type="tel" name="phone" value="<?= e($v['phone']) ?>" placeholder="+1 555 000 0000"></div>
    <div class="form-group"><label>Password <span class="req">*</span></label>
      <div class="pw-wrap"><input type="password" name="password" data-pw-meter required autocomplete="new-password"><button type="button" class="icon-btn pw-toggle" data-pw-toggle aria-label="Show password"><?= icon('eye', 18) ?></button></div>
      <div class="hint">Min <?= PASSWORD_MIN_LENGTH ?> characters with letters and numbers.</div></div>
    <div class="form-group"><label>Confirm password <span class="req">*</span></label><input type="password" name="confirm_password" required autocomplete="new-password"></div>
    <div class="form-group full"><label>Department <span class="req">*</span></label>
      <select name="department_id" required><?= options($departments, 'id', 'name', $v['department_id'], 'Select department') ?></select></div>

    <div data-role-fields="student" class="full form-grid" style="grid-column:1/-1;display:contents">
      <div class="form-group"><label>Current semester</label>
        <select name="semester_no"><?php for ($i = 1; $i <= 8; $i++): ?><option value="<?= $i ?>" <?= (int) $v['semester_no'] === $i ? 'selected' : '' ?>>Semester <?= $i ?></option><?php endfor; ?></select></div>
      <div class="form-group"><label>Program</label><input type="text" name="program" value="<?= e($v['program']) ?>" placeholder="e.g. BSc Computer Science"></div>
      <div class="form-group full"><label>Academic interests</label><input type="text" name="interests" value="<?= e($v['interests']) ?>" placeholder="e.g. artificial intelligence, web development, statistics">
        <div class="hint">Used by the Smart Course Recommendation engine (comma separated).</div></div>
    </div>
    <div data-role-fields="teacher" class="full form-grid" style="grid-column:1/-1;display:contents">
      <div class="form-group"><label>Designation</label><input type="text" name="designation" value="<?= e($v['designation']) ?>" placeholder="e.g. Lecturer"></div>
      <div class="form-group"><label>Qualification</label><input type="text" name="qualification" value="<?= e($v['qualification']) ?>" placeholder="e.g. PhD Computer Science"></div>
      <div class="form-group full"><label>Specialisation</label><input type="text" name="specialization" value="<?= e($v['specialization']) ?>" placeholder="e.g. Databases, Machine Learning"></div>
    </div>
  </div>
  <?php if ($role === 'teacher' && TEACHER_REQUIRES_APPROVAL): ?><div class="note mb-2">Faculty accounts require administrator approval before first sign-in.</div><?php endif; ?>
  <button class="btn btn-primary btn-lg btn-block" type="submit">Create account</button>
</form>
<p class="auth-foot">Already have an account? <a href="<?= e(url('login.php?role=' . $role)) ?>"><strong>Sign in</strong></a></p>
<?php auth_end(); ?>
