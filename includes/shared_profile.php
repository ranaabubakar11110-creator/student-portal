<?php
/**
 * Shared profile page (included by student/, teacher/ and admin/ profile.php).
 * Expects require_role() to have been called by the wrapper.
 */
$me = current_user();
$role = $me['role'];
$uid = (int) $me['id'];
$errors = [];

if (is_post()) {
    csrf_check();
    $action = post('action');

    if ($action === 'profile') {
        $name = post('full_name');
        $phone = post('phone');
        if (mb_strlen($name) < 3 || mb_strlen($name) > 120) {
            $errors[] = 'Please enter your full name (3-120 characters).';
        }
        if ($phone !== '' && !preg_match('/^[0-9+()\-\s]{6,25}$/', $phone)) {
            $errors[] = 'Please enter a valid phone number.';
        }
        $avatarPath = $me['avatar'];
        $up = save_upload('avatar', 'avatars', ALLOWED_IMAGE_EXT, 2);
        if ($up['ok']) {
            if (!@getimagesize(UPLOAD_DIR . '/' . $up['path'])) {
                delete_upload($up['path']);
                $errors[] = 'The selected file is not a valid image.';
            } else {
                delete_upload($me['avatar']);
                $avatarPath = $up['path'];
            }
        } elseif (empty($up['none'])) {
            $errors[] = $up['error'];
        }
        if (!$errors) {
            q('UPDATE users SET full_name = ?, phone = ?, avatar = ? WHERE id = ?', [$name, $phone ?: null, $avatarPath, $uid]);
            if ($role === 'student') {
                $dob = post('dob');
                $gender = post('gender');
                q(
                    'UPDATE students SET dob = ?, gender = ?, address = ?, interests = ?, program = ? WHERE user_id = ?',
                    [preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob) ? $dob : null, in_array($gender, ['male', 'female', 'other'], true) ? $gender : null, mb_substr(post('address'), 0, 255) ?: null, mb_substr(post('interests'), 0, 255) ?: null, mb_substr(post('program'), 0, 120) ?: null, $uid]
                );
            } elseif ($role === 'teacher') {
                q(
                    'UPDATE teachers SET designation = ?, qualification = ?, specialization = ?, office_location = ?, bio = ? WHERE user_id = ?',
                    [mb_substr(post('designation'), 0, 80) ?: 'Lecturer', mb_substr(post('qualification'), 0, 150) ?: null, mb_substr(post('specialization'), 0, 150) ?: null, mb_substr(post('office_location'), 0, 80) ?: null, post('bio') ?: null, $uid]
                );
            }
            log_activity('profile_update', 'Profile updated');
            flash('success', 'Your profile has been updated.');
            redirect($role . '/profile.php');
        }
    } elseif ($action === 'password') {
        $cur = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $new2 = (string) ($_POST['confirm_password'] ?? '');
        if (!password_verify($cur, $me['password_hash'])) {
            $errors[] = 'Your current password is incorrect.';
        }
        $errors = array_merge($errors, password_errors($new));
        if ($new !== $new2) {
            $errors[] = 'The new passwords do not match.';
        }
        if (!$errors) {
            q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $uid]);
            log_activity('password_change', 'Password changed');
            notify($uid, 'Password changed', 'Your account password was changed successfully.', $role . '/profile.php');
            flash('success', 'Your password has been changed.');
            redirect($role . '/profile.php');
        }
    }
}

$p = $role === 'student' ? student_profile() : ($role === 'teacher' ? teacher_profile() : null);
layout_start('My Profile', 'profile');
page_header('My Profile', 'Manage your personal information, photo and password.');
?>
<?php if ($errors): ?><div class="alert alert-danger"><div><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div></div><?php endif; ?>
<div class="grid grid-main">
  <div>
    <form method="post" enctype="multipart/form-data" class="card"><?= csrf_field() ?><input type="hidden" name="action" value="profile">
      <div class="card-head"><h3>Personal information</h3></div>
      <div class="card-body">
        <div class="profile-head mb-2"><?= avatar($me, 'avatar-xl') ?><div style="flex:1;min-width:220px"><label>Profile photo</label><input type="file" name="avatar" accept="image/png,image/jpeg,image/gif,image/webp"><div class="hint">JPG, PNG, GIF or WebP, up to 2 MB.</div></div></div>
        <div class="form-grid">
          <div class="form-group"><label>Full name <span class="req">*</span></label><input type="text" name="full_name" value="<?= e($me['full_name']) ?>" required maxlength="120"></div>
          <div class="form-group"><label>E-mail address</label><input type="email" value="<?= e($me['email']) ?>" readonly disabled><div class="hint">Contact the administrator to change your e-mail.</div></div>
          <div class="form-group"><label>Phone</label><input type="tel" name="phone" value="<?= e($me['phone']) ?>"></div>
          <?php if ($role === 'student'): ?>
            <div class="form-group"><label>Program</label><input type="text" name="program" value="<?= e($p['program']) ?>"></div>
            <div class="form-group"><label>Date of birth</label><input type="date" name="dob" value="<?= e($p['dob']) ?>"></div>
            <div class="form-group"><label>Gender</label><select name="gender"><option value="">Prefer not to say</option><?php foreach (['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $k => $l): ?><option value="<?= $k ?>" <?= $p['gender'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
            <div class="form-group full"><label>Address</label><input type="text" name="address" value="<?= e($p['address']) ?>" maxlength="255"></div>
            <div class="form-group full"><label>Academic interests</label><input type="text" name="interests" value="<?= e($p['interests']) ?>" maxlength="255" placeholder="e.g. artificial intelligence, statistics, web development"><div class="hint">Comma separated. These power your personalised course recommendations.</div></div>
          <?php elseif ($role === 'teacher'): ?>
            <div class="form-group"><label>Designation</label><input type="text" name="designation" value="<?= e($p['designation']) ?>"></div>
            <div class="form-group"><label>Qualification</label><input type="text" name="qualification" value="<?= e($p['qualification']) ?>"></div>
            <div class="form-group"><label>Specialisation</label><input type="text" name="specialization" value="<?= e($p['specialization']) ?>"></div>
            <div class="form-group"><label>Office location</label><input type="text" name="office_location" value="<?= e($p['office_location']) ?>"></div>
            <div class="form-group full"><label>Biography</label><textarea name="bio"><?= e($p['bio']) ?></textarea></div>
          <?php endif; ?>
        </div>
        <div class="form-actions"><button class="btn" type="submit">Save changes</button></div>
      </div>
    </form>

    <form method="post" class="card" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="action" value="password">
      <div class="card-head"><h3>Change password</h3></div>
      <div class="card-body"><div class="form-grid">
        <div class="form-group full"><label>Current password</label><input type="password" name="current_password" required autocomplete="current-password"></div>
        <div class="form-group"><label>New password</label><div class="pw-wrap"><input type="password" name="new_password" data-pw-meter required autocomplete="new-password"><button type="button" class="icon-btn pw-toggle" data-pw-toggle><?= icon('eye', 18) ?></button></div></div>
        <div class="form-group"><label>Confirm new password</label><input type="password" name="confirm_password" required autocomplete="new-password"></div>
      </div><div class="form-actions"><button class="btn" type="submit"><?= icon('lock', 16) ?> Update password</button></div></div>
    </form>
  </div>

  <div class="card"><div class="card-head"><h3>Account summary</h3></div><div class="card-body">
    <div class="text-center mb-2"><?= avatar($me, 'avatar-xl') ?><h3 class="mt-1 mb-0"><?= e($me['full_name']) ?></h3><div class="text-muted"><?= e(role_label($role)) ?></div></div>
    <dl class="kv" style="grid-template-columns:110px 1fr">
      <?php if ($role === 'student'): ?><dt>Student ID</dt><dd><?= e($p['student_no']) ?></dd><dt>Department</dt><dd><?= e($p['department_name'] ?: '—') ?></dd><dt>Semester</dt><dd><?= (int) $p['semester_no'] ?></dd><dt>Admitted</dt><dd><?= e($p['admission_year']) ?></dd>
      <?php elseif ($role === 'teacher'): ?><dt>Employee ID</dt><dd><?= e($p['employee_no']) ?></dd><dt>Department</dt><dd><?= e($p['department_name'] ?: '—') ?></dd><dt>Courses</dt><dd><?= count(teacher_course_ids((int) $p['id'])) ?></dd><?php endif; ?>
      <dt>E-mail</dt><dd style="word-break:break-all"><?= e($me['email']) ?></dd><dt>Status</dt><dd><?= badge(ucfirst($me['status']), 'success') ?></dd>
      <dt>Member since</dt><dd><?= e(fmt_date($me['created_at'])) ?></dd><dt>Last sign-in</dt><dd><?= e(fmt_datetime($me['last_login'])) ?></dd></dl>
  </div></div>
</div>
<?php layout_end(); ?>
