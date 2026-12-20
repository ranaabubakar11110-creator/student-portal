<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');

if (is_post()) {
    csrf_check();
    $action = post('action');
    $id = post_int('id');
    if ($action === 'save') {
        $name = post('full_name');
        $email = strtolower(post('email'));
        $phone = post('phone');
        $pw = (string) ($_POST['password'] ?? '');
        $no = strtoupper(post('employee_no'));
        $status = in_array(post('status'), ['active', 'inactive', 'pending'], true) ? post('status') : 'active';
        $row = $id ? fetch_one('SELECT t.*, u.id AS uid FROM teachers t JOIN users u ON u.id = t.user_id WHERE t.id = ?', [$id]) : null;
        $err = [];
        if ($id && !$row) {
            $err[] = 'Faculty member not found.';
        }
        if (mb_strlen($name) < 3) {
            $err[] = 'Please enter the full name.';
        }
        if (!valid_email($email)) {
            $err[] = 'Please enter a valid e-mail address.';
        } elseif (email_exists($email, (int) ($row['uid'] ?? 0))) {
            $err[] = 'That e-mail address is already used by another account.';
        }
        if ($phone !== '' && !preg_match('/^[0-9+()\-\s]{6,25}$/', $phone)) {
            $err[] = 'Invalid phone number.';
        }
        if (!$id || $pw !== '') {
            $err = array_merge($err, password_errors($pw));
        }
        if ($no !== '' && fetch_val('SELECT COUNT(*) FROM teachers WHERE employee_no = ? AND id <> ?', [$no, $id])) {
            $err[] = 'That employee ID is already in use.';
        }
        if ($err) {
            flash('danger', implode(' ', $err));
        } else {
            $x = ['phone' => $phone, 'employee_no' => $no, 'department_id' => post_int('department_id'), 'designation' => post('designation'), 'qualification' => post('qualification'), 'specialization' => post('specialization'), 'status' => $status];
            if ($id) {
                q('UPDATE users SET full_name = ?, email = ?, phone = ?, status = ? WHERE id = ?', [$name, $email, $phone ?: null, $status, $row['uid']]);
                if ($pw !== '') {
                    q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $row['uid']]);
                }
                q('UPDATE teachers SET employee_no = ?, department_id = ?, designation = ?, qualification = ?, specialization = ?, office_location = ? WHERE id = ?',
                    [$no ?: $row['employee_no'], $x['department_id'] ?: null, $x['designation'] ?: 'Lecturer', $x['qualification'] ?: null, $x['specialization'] ?: null, post('office_location') ?: null, $id]);
                log_activity('teacher_update', 'Updated faculty ' . $name);
                flash('success', 'Faculty member updated.');
            } else {
                create_teacher_account($name, $email, $pw, $x);
                log_activity('teacher_create', 'Created faculty ' . $name);
                flash('success', 'Faculty account created.');
            }
        }
    } elseif ($action === 'toggle') {
        $r = fetch_one('SELECT t.user_id, u.status, u.full_name FROM teachers t JOIN users u ON u.id = t.user_id WHERE t.id = ?', [$id]);
        if ($r) {
            $new = $r['status'] === 'active' ? 'inactive' : 'active';
            q('UPDATE users SET status = ? WHERE id = ?', [$new, $r['user_id']]);
            if ($new === 'active' && $r['status'] === 'pending') {
                notify((int) $r['user_id'], 'Account approved', 'Your faculty account has been approved. You can now use all features.', 'teacher/dashboard.php');
            }
            log_activity('teacher_status', $r['full_name'] . ' set to ' . $new);
            flash('success', $r['full_name'] . ' is now ' . $new . '.');
        }
    } elseif ($action === 'delete') {
        $r = fetch_one('SELECT t.user_id, u.full_name, u.avatar FROM teachers t JOIN users u ON u.id = t.user_id WHERE t.id = ?', [$id]);
        if ($r) {
            delete_upload($r['avatar']);
            q('DELETE FROM users WHERE id = ?', [$r['user_id']]);
            log_activity('teacher_delete', 'Deleted faculty ' . $r['full_name']);
            flash('success', 'Faculty member deleted. Their courses are now unassigned.');
        }
    }
    redirect('admin/teachers.php');
}

$rows = fetch_all(
    "SELECT t.*, u.full_name, u.email, u.phone, u.status, u.last_login, u.avatar, d.code AS dept_code,
            (SELECT COUNT(*) FROM courses c WHERE c.teacher_id = t.id) AS courses
     FROM teachers t JOIN users u ON u.id = t.user_id LEFT JOIN departments d ON d.id = t.department_id ORDER BY u.full_name"
);
$departments = fetch_all('SELECT id, name FROM departments ORDER BY name');

layout_start('Teachers', 'teachers');
page_header('Manage Teachers & Faculty', count($rows) . ' faculty members', '<button class="btn" data-open-modal="teaModal" data-new data-title="Add faculty member">' . icon('plus', 16) . ' Add faculty member</button>');
?>
<div class="card"><?php if (!$rows): ?><?= empty_state('No faculty members yet', '', 'users') ?><?php else: ?>
<div class="table-wrap"><table class="table" data-table="10"><thead><tr><th class="sortable">Name</th><th class="sortable">Employee ID</th><th class="sortable">Department</th><th>Designation</th><th class="sortable">Courses</th><th>Status</th><th class="text-right">Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): $fill = ['id' => $r['id'], 'full_name' => $r['full_name'], 'email' => $r['email'], 'phone' => $r['phone'], 'password' => '', 'employee_no' => $r['employee_no'], 'department_id' => $r['department_id'], 'designation' => $r['designation'], 'qualification' => $r['qualification'], 'specialization' => $r['specialization'], 'office_location' => $r['office_location'], 'status' => $r['status']]; ?>
  <tr><td><div class="cell-user"><?= avatar($r, 'avatar-sm') ?><div><strong><?= e($r['full_name']) ?></strong><small><?= e($r['email']) ?></small></div></div></td><td><?= e($r['employee_no']) ?></td><td><?= e($r['dept_code'] ?: '—') ?></td><td><?= e($r['designation']) ?></td><td><?= (int) $r['courses'] ?></td>
    <td><?= badge(ucfirst($r['status']), $r['status'] === 'active' ? 'success' : ($r['status'] === 'pending' ? 'warning' : 'muted')) ?></td>
    <td class="text-right"><div class="actions" style="justify-content:flex-end"><button class="btn btn-sm btn-light" data-open-modal="teaModal" data-title="Edit faculty member" data-fill="<?= json_attr($fill) ?>"><?= icon('edit', 14) ?></button>
      <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-sm btn-light" type="submit"><?= $r['status'] === 'active' ? 'Deactivate' : ($r['status'] === 'pending' ? 'Approve' : 'Activate') ?></button></form>
      <form method="post" class="inline-form" data-confirm="Delete <?= e($r['full_name']) ?>? Their <?= (int) $r['courses'] ?> course(s) will become unassigned."><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-sm btn-light text-danger" type="submit"><?= icon('trash', 14) ?></button></form></div></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></div>

<?php modal_start('teaModal', 'Add faculty member', 'lg'); ?>
<form method="post" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="0">
  <div class="form-grid">
    <div class="form-group"><label>Full name <span class="req">*</span></label><input type="text" name="full_name" required maxlength="120"></div>
    <div class="form-group"><label>E-mail <span class="req">*</span></label><input type="email" name="email" required></div>
    <div class="form-group"><label>Password</label><input type="password" name="password" autocomplete="new-password"><div class="hint"><span data-show-edit style="display:none">Leave blank to keep the current password. </span>Required for new accounts.</div></div>
    <div class="form-group"><label>Phone</label><input type="tel" name="phone"></div>
    <div class="form-group"><label>Employee ID</label><input type="text" name="employee_no" maxlength="30" placeholder="Auto-generated if empty"></div>
    <div class="form-group"><label>Department</label><select name="department_id"><?= options($departments, 'id', 'name', null, 'Select') ?></select></div>
    <div class="form-group"><label>Designation</label><input type="text" name="designation" placeholder="Lecturer"></div>
    <div class="form-group"><label>Qualification</label><input type="text" name="qualification"></div>
    <div class="form-group"><label>Specialisation</label><input type="text" name="specialization"></div>
    <div class="form-group"><label>Office location</label><input type="text" name="office_location"></div>
    <div class="form-group"><label>Status</label><select name="status"><option value="active">Active</option><option value="inactive">Inactive</option><option value="pending">Pending approval</option></select></div>
  </div>
  <div class="form-actions"><button type="button" class="btn btn-light" data-close-modal>Cancel</button><button class="btn" type="submit">Save</button></div>
</form>
<?php modal_end(); ?>
<?php layout_end(); ?>
