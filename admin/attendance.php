<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');
$courseId = get_int('course_id');
$status = get_str('status');
$from = get_str('from');
$to = get_str('to');
$valid = ['present', 'absent', 'late', 'excused'];

if (is_post()) {
    csrf_check();
    $action = post('action');
    $id = post_int('id');
    if ($action === 'save') {
        $st = in_array(post('status'), $valid, true) ? post('status') : 'present';
        if ($id) {
            q('UPDATE attendance SET status = ?, remarks = ?, marked_by = ? WHERE id = ?', [$st, post('remarks') ?: null, $user['id'], $id]);
            flash('success', 'Attendance record updated.');
        } else {
            $cid = post_int('course_id');
            $sid = post_int('student_id');
            $date = post('attendance_date');
            if (!fetch_val("SELECT COUNT(*) FROM enrollments WHERE course_id = ? AND student_id = ? AND status <> 'dropped'", [$cid, $sid]) || !strtotime($date)) {
                flash('danger', 'The student must be enrolled in the selected course and the date must be valid.');
            } else {
                q('INSERT INTO attendance (course_id, student_id, attendance_date, status, remarks, marked_by) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE status = VALUES(status), remarks = VALUES(remarks), marked_by = VALUES(marked_by)', [$cid, $sid, date('Y-m-d', strtotime($date)), $st, post('remarks') ?: null, $user['id']]);
                flash('success', 'Attendance record saved.');
            }
        }
        log_activity('attendance_admin', 'Admin edited attendance');
    } elseif ($action === 'delete') {
        q('DELETE FROM attendance WHERE id = ?', [$id]);
        flash('success', 'Attendance record deleted.');
    }
    $qs = http_build_query(array_filter(['course_id' => $courseId, 'status' => $status, 'from' => $from, 'to' => $to]));
    redirect('admin/attendance.php' . ($qs !== '' ? '?' . $qs : ''));
}

$sql = 'SELECT a.*, c.code, s.student_no, u.full_name FROM attendance a JOIN courses c ON c.id = a.course_id JOIN students s ON s.id = a.student_id JOIN users u ON u.id = s.user_id WHERE 1 = 1';
$params = [];
if ($courseId) {
    $sql .= ' AND a.course_id = ?';
    $params[] = $courseId;
}
if (in_array($status, $valid, true)) {
    $sql .= ' AND a.status = ?';
    $params[] = $status;
}
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
    $sql .= ' AND a.attendance_date >= ?';
    $params[] = $from;
}
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    $sql .= ' AND a.attendance_date <= ?';
    $params[] = $to;
}
$rows = fetch_all($sql . ' ORDER BY a.attendance_date DESC, c.code, u.full_name LIMIT 300', $params);
$tot = ['present' => 0, 'late' => 0, 'absent' => 0, 'excused' => 0];
foreach ($rows as $r) {
    $tot[$r['status']]++;
}
$all = max(1, array_sum($tot) - $tot['excused']);
$courses = fetch_all("SELECT id, CONCAT(code, ' — ', title) AS l FROM courses ORDER BY code");
$students = fetch_all("SELECT s.id, CONCAT(u.full_name, ' (', s.student_no, ')') AS l FROM students s JOIN users u ON u.id = s.user_id ORDER BY u.full_name");
$type = ['present' => 'success', 'absent' => 'danger', 'late' => 'warning', 'excused' => 'info'];

layout_start('Attendance', 'attendance');
page_header('Attendance Records', 'Review, correct and add attendance entries across all courses.', '<button class="btn" data-open-modal="attModal" data-new data-title="Add attendance record">' . icon('plus', 16) . ' Add record</button>');
?>
<form class="filter-bar" method="get">
  <div class="form-group"><label>Course</label><select name="course_id"><?= options($courses, 'id', 'l', $courseId ?: null, 'All courses') ?></select></div>
  <div class="form-group"><label>Status</label><select name="status"><option value="">Any</option><?php foreach ($valid as $v): ?><option value="<?= $v ?>" <?= $status === $v ? 'selected' : '' ?>><?= ucfirst($v) ?></option><?php endforeach; ?></select></div>
  <div class="form-group"><label>From</label><input type="date" name="from" value="<?= e($from) ?>"></div><div class="form-group"><label>To</label><input type="date" name="to" value="<?= e($to) ?>"></div>
  <button class="btn" type="submit"><?= icon('search', 16) ?> Filter</button><a class="btn btn-light" href="<?= e(url('admin/attendance.php')) ?>">Reset</a>
</form>
<div class="grid grid-4 mb-2"><?= stat_card('Records shown', count($rows), 'activity', 'primary', 'max 300 rows') ?><?= stat_card('Attendance rate', round(($tot['present'] + $tot['late']) * 100 / $all, 1) . '%', 'check', 'success', 'in this selection') ?><?= stat_card('Absences', $tot['absent'], 'alert', 'danger') ?><?= stat_card('Late arrivals', $tot['late'], 'clock', 'warning') ?></div>
<div class="card"><?php if (!$rows): ?><?= empty_state('No attendance records match your filters', '', 'check') ?><?php else: ?><div class="table-wrap"><table class="table" data-table="15"><thead><tr><th class="sortable">Date</th><th class="sortable">Student</th><th class="sortable">Course</th><th>Status</th><th>Remarks</th><th class="text-right">Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): $fill = ['id' => $r['id'], 'status' => $r['status'], 'remarks' => $r['remarks']]; ?>
  <tr><td class="nowrap" data-sort="<?= e($r['attendance_date']) ?>"><?= e(fmt_date($r['attendance_date'], 'D, M j, Y')) ?></td><td><strong><?= e($r['full_name']) ?></strong> <small class="text-muted"><?= e($r['student_no']) ?></small></td><td><?= e($r['code']) ?></td><td><?= badge(ucfirst($r['status']), $type[$r['status']]) ?></td><td><?= e($r['remarks'] ?: '—') ?></td>
    <td class="text-right"><div class="actions" style="justify-content:flex-end"><button class="btn btn-sm btn-light" data-open-modal="attEdit" data-title="Edit attendance" data-fill="<?= json_attr($fill) ?>"><?= icon('edit', 14) ?></button>
      <form method="post" class="inline-form" data-confirm="Delete this attendance record?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-sm btn-light text-danger" type="submit"><?= icon('trash', 14) ?></button></form></div></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></div>

<?php modal_start('attEdit', 'Edit attendance', 'sm'); ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="0">
  <div class="form-group"><label>Status</label><select name="status"><?php foreach ($valid as $v): ?><option value="<?= $v ?>"><?= ucfirst($v) ?></option><?php endforeach; ?></select></div>
  <div class="form-group"><label>Remarks</label><input type="text" name="remarks" maxlength="200"></div>
  <div class="form-actions"><button type="button" class="btn btn-light" data-close-modal>Cancel</button><button class="btn" type="submit">Save</button></div>
</form>
<?php modal_end(); ?>
<?php modal_start('attModal', 'Add attendance record', 'sm'); ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="0">
  <div class="form-group"><label>Course</label><select name="course_id" required><?= options($courses, 'id', 'l', null, 'Select course') ?></select></div>
  <div class="form-group"><label>Student</label><select name="student_id" required><?= options($students, 'id', 'l', null, 'Select student') ?></select></div>
  <div class="form-grid"><div class="form-group"><label>Date</label><input type="date" name="attendance_date" value="<?= date('Y-m-d') ?>" required></div><div class="form-group"><label>Status</label><select name="status"><?php foreach ($valid as $v): ?><option value="<?= $v ?>"><?= ucfirst($v) ?></option><?php endforeach; ?></select></div></div>
  <div class="form-group"><label>Remarks</label><input type="text" name="remarks" maxlength="200"></div>
  <div class="form-actions"><button type="button" class="btn btn-light" data-close-modal>Cancel</button><button class="btn" type="submit">Save record</button></div>
</form>
<?php modal_end(); ?>
<?php layout_end(); ?>
