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
        $no = strtoupper(post('student_no'));
        $status = in_array(post('status'), ['active', 'inactive', 'pending'], true) ? post('status') : 'active';
        $row = $id ? fetch_one('SELECT s.*, u.id AS uid FROM students s JOIN users u ON u.id = s.user_id WHERE s.id = ?', [$id]) : null;
        $err = [];
        if ($id && !$row) {
            $err[] = 'Student not found.';
        }
        if (mb_strlen($name) < 3) {
            $err[] = 'Please enter the student\'s full name.';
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
        if ($no !== '' && fetch_val('SELECT COUNT(*) FROM students WHERE student_no = ? AND id <> ?', [$no, $id])) {
            $err[] = 'That student ID is already in use.';
        }
        if ($err) {
            flash('danger', implode(' ', $err));
        } else {
            $extra = ['phone' => $phone, 'student_no' => $no, 'department_id' => post_int('department_id'), 'semester_no' => post_int('semester_no', 1), 'program' => post('program'), 'admission_year' => post_int('admission_year', (int) date('Y')), 'interests' => post('interests'), 'status' => $status];
            if ($id) {
                q('UPDATE users SET full_name = ?, email = ?, phone = ?, status = ? WHERE id = ?', [$name, $email, $phone ?: null, $status, $row['uid']]);
                if ($pw !== '') {
                    q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $row['uid']]);
                }
                q('UPDATE students SET student_no = ?, department_id = ?, semester_no = ?, program = ?, admission_year = ?, interests = ? WHERE id = ?',
                    [$no ?: $row['student_no'], $extra['department_id'] ?: null, max(1, min(12, $extra['semester_no'])), $extra['program'] ?: null, $extra['admission_year'], $extra['interests'] ?: null, $id]);
                log_activity('student_update', 'Updated student ' . $name);
                flash('success', 'Student updated.');
            } else {
                create_student_account($name, $email, $pw, $extra);
                log_activity('student_create', 'Created student ' . $name);
                flash('success', 'Student account created.');
            }
        }
    } elseif ($action === 'toggle') {
        $r = fetch_one('SELECT s.user_id, u.status, u.full_name FROM students s JOIN users u ON u.id = s.user_id WHERE s.id = ?', [$id]);
        if ($r) {
            $new = $r['status'] === 'active' ? 'inactive' : 'active';
            q('UPDATE users SET status = ? WHERE id = ?', [$new, $r['user_id']]);
            log_activity('student_status', $r['full_name'] . ' set to ' . $new);
            flash('success', $r['full_name'] . ' is now ' . $new . '.');
        }
    } elseif ($action === 'delete') {
        $r = fetch_one('SELECT s.user_id, u.full_name, u.avatar FROM students s JOIN users u ON u.id = s.user_id WHERE s.id = ?', [$id]);
        if ($r) {
            foreach (fetch_all('SELECT file_path FROM assignment_submissions WHERE student_id = ?', [$id]) as $f) {
                delete_upload($f['file_path']);
            }
            delete_upload($r['avatar']);
            q('DELETE FROM users WHERE id = ?', [$r['user_id']]);
            log_activity('student_delete', 'Deleted student ' . $r['full_name']);
            flash('success', 'Student and all related records were deleted.');
        }
    }
    redirect('admin/students.php');
}

$rows = fetch_all(
    "SELECT s.*, u.full_name, u.email, u.phone, u.status, u.last_login, u.avatar, d.code AS dept_code, d.name AS dept_name,
            (SELECT COUNT(*) FROM enrollments e WHERE e.student_id = s.id AND e.status = 'enrolled') AS courses
     FROM students s JOIN users u ON u.id = s.user_id LEFT JOIN departments d ON d.id = s.department_id ORDER BY u.full_name"
);
$departments = fetch_all('SELECT id, name FROM departments ORDER BY name');

layout_start('Students', 'students');
page_header('Manage Students', count($rows) . ' registered students', '<button class="btn" data-open-modal="stuModal" data-new data-title="Add student">' . icon('plus', 16) . ' Add student</button>');
?>
<div class="card"><?php if (!$rows): ?><?= empty_state('No students yet', '', 'cap') ?><?php else: ?>
<div class="table-wrap"><table class="table" data-table="10"><thead><tr><th class="sortable">Student</th><th class="sortable">ID</th><th class="sortable">Department</th><th class="sortable">Sem</th><th class="sortable">Courses</th><th>Status</th><th>Last login</th><th class="text-right">Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): $fill = ['id' => $r['id'], 'full_name' => $r['full_name'], 'email' => $r['email'], 'phone' => $r['phone'], 'password' => '', 'student_no' => $r['student_no'], 'department_id' => $r['department_id'], 'semester_no' => $r['semester_no'], 'program' => $r['program'], 'admission_year' => $r['admission_year'], 'status' => $r['status'], 'interests' => $r['interests']]; ?>
  <tr><td><div class="cell-user"><?= avatar($r, 'avatar-sm') ?><div><strong><?= e($r['full_name']) ?></strong><small><?= e($r['email']) ?></small></div></div></td><td><?= e($r['student_no']) ?></td><td><?= e($r['dept_code'] ?: '—') ?></td><td><?= (int) $r['semester_no'] ?></td><td><?= (int) $r['courses'] ?></td>
    <td><?= badge(ucfirst($r['status']), $r['status'] === 'active' ? 'success' : ($r['status'] === 'pending' ? 'warning' : 'muted')) ?></td><td class="nowrap"><small><?= $r['last_login'] ? e(time_ago($r['last_login'])) : 'Never' ?></small></td>
    <td class="text-right"><div class="actions" style="justify-content:flex-end">
      <button class="btn btn-sm btn-light" data-open-modal="stuModal" data-title="Edit student" data-fill="<?= json_attr($fill) ?>"><?= icon('edit', 14) ?></button>
      <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-sm btn-light" type="submit"><?= $r['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button></form>
      <form method="post" class="inline-form" data-confirm="Permanently delete <?= e($r['full_name']) ?> and all their records?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-sm btn-light text-danger" type="submit"><?= icon('trash', 14) ?></button></form></div></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></div>

<?php modal_start('stuModal', 'Add student', 'lg'); ?>
<form method="post" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="0">
  <div class="form-grid">
    <div class="form-group"><label>Full name <span class="req">*</span></label><input type="text" name="full_name" required maxlength="120"></div>
    <div class="form-group"><label>E-mail <span class="req">*</span></label><input type="email" name="email" required></div>
    <div class="form-group"><label>Password <span data-show-new class="req">*</span></label><input type="password" name="password" autocomplete="new-password"><div class="hint"><span data-show-edit style="display:none">Leave blank to keep the current password. </span>Min <?= PASSWORD_MIN_LENGTH ?> characters, letters and numbers.</div></div>
    <div class="form-group"><label>Phone</label><input type="tel" name="phone"></div>
    <div class="form-group"><label>Student ID</label><input type="text" name="student_no" maxlength="30" placeholder="Auto-generated if empty"></div>
    <div class="form-group"><label>Department</label><select name="department_id"><?= options($departments, 'id', 'name', null, 'Select') ?></select></div>
    <div class="form-group"><label>Semester</label><select name="semester_no"><?php for ($i = 1; $i <= 8; $i++): ?><option value="<?= $i ?>">Semester <?= $i ?></option><?php endfor; ?></select></div>
    <div class="form-group"><label>Admission year</label><input type="number" name="admission_year" min="1990" max="2100" value="<?= date('Y') ?>"></div>
    <div class="form-group"><label>Program</label><input type="text" name="program" maxlength="120"></div>
    <div class="form-group"><label>Status</label><select name="status"><option value="active">Active</option><option value="inactive">Inactive</option><option value="pending">Pending</option></select></div>
    <div class="form-group full"><label>Interests</label><input type="text" name="interests" maxlength="255" placeholder="comma separated"></div>
  </div>
  <div class="form-actions"><button type="button" class="btn btn-light" data-close-modal>Cancel</button><button class="btn" type="submit">Save student</button></div>
</form>
<?php modal_end(); ?>
<?php layout_end(); ?>
