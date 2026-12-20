<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');
$me = (int) $user['id'];

if (is_post()) {
    csrf_check();
    $action = post('action');
    $id = post_int('id');
    $target = fetch_one('SELECT * FROM users WHERE id = ?', [$id]);
    if ($action === 'add_admin') {
        $name = post('full_name');
        $email = strtolower(post('email'));
        $pw = (string) ($_POST['password'] ?? '');
        $err = password_errors($pw);
        if (mb_strlen($name) < 3) {
            $err[] = 'Please enter a name.';
        }
        if (!valid_email($email) || email_exists($email)) {
            $err[] = 'Please enter a valid, unused e-mail address.';
        }
        if ($err) {
            flash('danger', implode(' ', $err));
        } else {
            create_user('admin', $name, $email, $pw);
            log_activity('admin_create', 'Created administrator ' . $email);
            flash('success', 'Administrator account created.');
        }
    } elseif ($target) {
        if ($action === 'status') {
            $new = in_array(post('status'), ['active', 'inactive'], true) ? post('status') : 'active';
            if ($id === $me) {
                flash('danger', 'You cannot change your own status.');
            } else {
                q('UPDATE users SET status = ? WHERE id = ?', [$new, $id]);
                if ($new === 'active' && $target['status'] === 'pending') {
                    notify($id, 'Account approved', 'Your account has been approved by an administrator.', dashboard_url($target['role']));
                }
                log_activity('user_status', $target['email'] . ' set to ' . $new);
                flash('success', $target['full_name'] . ' is now ' . $new . '.');
            }
        } elseif ($action === 'reset_password') {
            $pw = (string) ($_POST['password'] ?? '');
            $err = password_errors($pw);
            if ($err) {
                flash('danger', implode(' ', $err));
            } else {
                q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $id]);
                q('DELETE FROM login_attempts WHERE email = ?', [$target['email']]);
                notify($id, 'Password reset by administrator', 'Your password was changed by an administrator. Please change it after signing in.', $target['role'] . '/profile.php');
                log_activity('password_reset_admin', 'Reset password for ' . $target['email']);
                flash('success', 'Password updated for ' . $target['full_name'] . '.');
            }
        } elseif ($action === 'delete') {
            if ($id === $me) {
                flash('danger', 'You cannot delete your own account.');
            } elseif ($target['role'] === 'admin' && (int) fetch_val("SELECT COUNT(*) FROM users WHERE role = 'admin'") <= 1) {
                flash('danger', 'You cannot delete the last administrator.');
            } else {
                foreach (fetch_all('SELECT sub.file_path FROM assignment_submissions sub JOIN students s ON s.id = sub.student_id WHERE s.user_id = ?', [$id]) as $f) {
                    delete_upload($f['file_path']);
                }
                delete_upload($target['avatar']);
                q('DELETE FROM users WHERE id = ?', [$id]);
                log_activity('user_delete', 'Deleted user ' . $target['email']);
                flash('success', 'User deleted.');
            }
        }
    }
    redirect('admin/users.php');
}

$rows = fetch_all('SELECT * FROM users ORDER BY FIELD(role, \'admin\', \'teacher\', \'student\'), full_name');
$counts = ['all' => count($rows), 'admin' => 0, 'teacher' => 0, 'student' => 0, 'pending' => 0];
foreach ($rows as $r) {
    $counts[$r['role']]++;
    if ($r['status'] === 'pending') {
        $counts['pending']++;
    }
}

layout_start('User Accounts', 'users');
page_header('User Accounts', 'All accounts across students, faculty and administrators.', '<button class="btn" data-open-modal="admModal">' . icon('plus', 16) . ' Add administrator</button>');
?>
<div class="pills" data-pills="#userTable"><button class="pill active" data-value="all">All (<?= $counts['all'] ?>)</button><button class="pill" data-value="admin">Admins (<?= $counts['admin'] ?>)</button><button class="pill" data-value="teacher">Faculty (<?= $counts['teacher'] ?>)</button><button class="pill" data-value="student">Students (<?= $counts['student'] ?>)</button><button class="pill" data-value="pending">Pending (<?= $counts['pending'] ?>)</button></div>
<div class="card"><div class="table-wrap"><table class="table" id="userTable" data-table="12"><thead><tr><th class="sortable">User</th><th class="sortable">Role</th><th>Status</th><th class="sortable">Joined</th><th class="sortable">Last login</th><th class="text-right">Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr data-status="<?= $r['status'] === 'pending' ? 'pending' : e($r['role']) ?>"><td><div class="cell-user"><?= avatar($r, 'avatar-sm') ?><div><strong><?= e($r['full_name']) ?></strong><small><?= e($r['email']) ?></small></div></div></td>
  <td><?= badge(role_label($r['role']), ['admin' => 'danger', 'teacher' => 'info', 'student' => 'primary'][$r['role']]) ?></td><td><?= badge(ucfirst($r['status']), $r['status'] === 'active' ? 'success' : ($r['status'] === 'pending' ? 'warning' : 'muted')) ?></td>
  <td class="nowrap" data-sort="<?= e($r['created_at']) ?>"><?= e(fmt_date($r['created_at'])) ?></td><td class="nowrap" data-sort="<?= e($r['last_login']) ?>"><?= $r['last_login'] ? e(time_ago($r['last_login'])) : 'Never' ?></td>
  <td class="text-right"><div class="actions" style="justify-content:flex-end">
    <button class="btn btn-sm btn-light" data-open-modal="pwModal" data-title="Reset password — <?= e($r['full_name']) ?>" data-fill="<?= json_attr(['id' => $r['id'], 'password' => '']) ?>"><?= icon('lock', 14) ?> Reset</button>
    <?php if ((int) $r['id'] !== $me): ?>
      <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><input type="hidden" name="status" value="<?= $r['status'] === 'active' ? 'inactive' : 'active' ?>"><button class="btn btn-sm btn-light" type="submit"><?= $r['status'] === 'active' ? 'Deactivate' : ($r['status'] === 'pending' ? 'Approve' : 'Activate') ?></button></form>
      <form method="post" class="inline-form" data-confirm="Delete <?= e($r['full_name']) ?> permanently?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-sm btn-light text-danger" type="submit"><?= icon('trash', 14) ?></button></form>
    <?php else: ?><span class="small text-muted">(you)</span><?php endif; ?></div></td></tr><?php endforeach; ?></tbody></table></div></div>

<?php modal_start('pwModal', 'Reset password', 'sm'); ?>
<form method="post" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="action" value="reset_password"><input type="hidden" name="id" value="0">
  <div class="form-group"><label>New password</label><input type="password" name="password" required autocomplete="new-password"><div class="hint">Min <?= PASSWORD_MIN_LENGTH ?> characters, letters and numbers. The user will be notified.</div></div>
  <div class="form-actions"><button type="button" class="btn btn-light" data-close-modal>Cancel</button><button class="btn" type="submit">Update password</button></div>
</form>
<?php modal_end(); ?>
<?php modal_start('admModal', 'Add administrator', 'sm'); ?>
<form method="post" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="action" value="add_admin">
  <div class="form-group"><label>Full name</label><input type="text" name="full_name" required maxlength="120"></div>
  <div class="form-group"><label>E-mail</label><input type="email" name="email" required></div>
  <div class="form-group"><label>Password</label><input type="password" name="password" required autocomplete="new-password"></div>
  <div class="form-actions"><button type="button" class="btn btn-light" data-close-modal>Cancel</button><button class="btn" type="submit">Create administrator</button></div>
</form>
<?php modal_end(); ?>
<?php layout_end(); ?>
