<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');
$courseId = get_int('course_id');

if (is_post()) {
    csrf_check();
    $action = post('action');
    if ($action === 'add') {
        $sid = post_int('student_id');
        $cid = post_int('course_id');
        $ok = fetch_val('SELECT COUNT(*) FROM students WHERE id = ?', [$sid]) && fetch_val('SELECT COUNT(*) FROM courses WHERE id = ?', [$cid]);
        if (!$ok) {
            flash('danger', 'Please choose a student and a course.');
        } else {
            q("INSERT INTO enrollments (student_id, course_id, status) VALUES (?,?, 'enrolled') ON DUPLICATE KEY UPDATE status = 'enrolled', enrolled_at = NOW()", [$sid, $cid]);
            $su = (int) fetch_val('SELECT user_id FROM students WHERE id = ?', [$sid]);
            $c = fetch_one('SELECT code, title FROM courses WHERE id = ?', [$cid]);
            notify($su, 'Enrolment confirmed', 'You were enrolled in ' . $c['code'] . ' — ' . $c['title'] . ' by an administrator.', 'student/course.php?id=' . $cid);
            log_activity('enrol_admin', 'Enrolled student #' . $sid . ' in ' . $c['code']);
            flash('success', 'Student enrolled.');
        }
    } elseif ($action === 'status') {
        $st = in_array(post('status'), ['enrolled', 'completed', 'dropped'], true) ? post('status') : 'enrolled';
        q('UPDATE enrollments SET status = ? WHERE id = ?', [$st, post_int('id')]);
        flash('success', 'Enrolment status updated.');
    } elseif ($action === 'delete') {
        q('DELETE FROM enrollments WHERE id = ?', [post_int('id')]);
        flash('success', 'Enrolment removed.');
    }
    redirect('admin/enrollments.php' . ($courseId ? '?course_id=' . $courseId : ''));
}

$sql = 'SELECT e.*, c.code, c.title AS course_title, s.student_no, u.full_name FROM enrollments e JOIN courses c ON c.id = e.course_id JOIN students s ON s.id = e.student_id JOIN users u ON u.id = s.user_id';
$params = [];
if ($courseId) {
    $sql .= ' WHERE e.course_id = ?';
    $params[] = $courseId;
}
$rows = fetch_all($sql . ' ORDER BY e.enrolled_at DESC LIMIT 500', $params);
$courses = fetch_all("SELECT c.id, CONCAT(c.code, ' — ', c.title) AS l FROM courses c ORDER BY c.code");
$students = fetch_all("SELECT s.id, CONCAT(u.full_name, ' (', s.student_no, ')') AS l FROM students s JOIN users u ON u.id = s.user_id ORDER BY u.full_name");

layout_start('Enrolments', 'enrollments');
page_header('Course Enrolments', 'Enrol students manually, change status or remove enrolments.', '<button class="btn" data-open-modal="enModal">' . icon('plus', 16) . ' Enrol student</button>');
?>
<form class="filter-bar" method="get"><div class="form-group"><label>Course</label><select name="course_id" data-autosubmit><?= options($courses, 'id', 'l', $courseId ?: null, 'All courses') ?></select></div></form>
<div class="card"><?php if (!$rows): ?><?= empty_state('No enrolments found', '', 'grid') ?><?php else: ?><div class="table-wrap"><table class="table" data-table="12"><thead><tr><th class="sortable">Student</th><th class="sortable">Course</th><th class="sortable">Enrolled on</th><th>Status</th><th class="text-right">Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><strong><?= e($r['full_name']) ?></strong><br><small class="text-muted"><?= e($r['student_no']) ?></small></td><td><strong><?= e($r['code']) ?></strong> <small class="text-muted"><?= e($r['course_title']) ?></small></td><td data-sort="<?= e($r['enrolled_at']) ?>"><?= e(fmt_date($r['enrolled_at'])) ?></td>
  <td><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><select name="status" data-autosubmit style="padding:5px 8px;border-radius:8px;width:auto"><?php foreach (['enrolled', 'completed', 'dropped'] as $s): ?><option value="<?= $s ?>" <?= $r['status'] === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></form></td>
  <td class="text-right"><form method="post" class="inline-form" data-confirm="Remove this enrolment?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-sm btn-light text-danger" type="submit"><?= icon('trash', 14) ?></button></form></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>

<?php modal_start('enModal', 'Enrol a student', 'sm'); ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="add">
  <div class="form-group"><label>Student</label><select name="student_id" required><?= options($students, 'id', 'l', null, 'Select student') ?></select></div>
  <div class="form-group"><label>Course</label><select name="course_id" required><?= options($courses, 'id', 'l', $courseId ?: null, 'Select course') ?></select></div>
  <div class="form-actions"><button type="button" class="btn btn-light" data-close-modal>Cancel</button><button class="btn" type="submit">Enrol</button></div>
</form>
<?php modal_end(); ?>
<?php layout_end(); ?>
