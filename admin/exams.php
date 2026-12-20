<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');
$courseId = get_int('course_id');

if (is_post()) {
    csrf_check();
    $action = post('action');
    $id = post_int('id');
    if ($action === 'save') {
        $cid = post_int('course_id');
        $title = post('title');
        $type = post('exam_type');
        $date = post('exam_date');
        $time = post('start_time') ?: '09:00';
        $total = (float) post('total_marks', '100');
        $err = [];
        if (!fetch_val('SELECT COUNT(*) FROM courses WHERE id = ?', [$cid])) {
            $err[] = 'Please choose a course.';
        }
        if (mb_strlen($title) < 3) {
            $err[] = 'Please enter an exam title.';
        }
        if (!in_array($type, ['quiz', 'midterm', 'final', 'practical'], true)) {
            $err[] = 'Invalid exam type.';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date)) {
            $err[] = 'Please choose a valid exam date.';
        }
        if (!preg_match('/^\d{2}:\d{2}/', $time)) {
            $err[] = 'Please choose a valid time.';
        }
        if ($total <= 0 || $total > 1000) {
            $err[] = 'Total marks must be between 1 and 1000.';
        }
        if ($err) {
            flash('danger', implode(' ', $err));
        } else {
            $vals = [$cid, $title, $type, $date, substr($time, 0, 5) . ':00', max(5, min(600, post_int('duration_minutes', 60))), post('room') ?: null, $total];
            if ($id) {
                q('UPDATE exams SET course_id=?, title=?, exam_type=?, exam_date=?, start_time=?, duration_minutes=?, room=?, total_marks=? WHERE id=?', array_merge($vals, [$id]));
                flash('success', 'Examination updated.');
            } else {
                q('INSERT INTO exams (course_id, title, exam_type, exam_date, start_time, duration_minutes, room, total_marks) VALUES (?,?,?,?,?,?,?,?)', $vals);
                $c = fetch_one('SELECT code FROM courses WHERE id = ?', [$cid]);
                notify_course_students($cid, 'Exam scheduled: ' . $title, $c['code'] . ' — ' . fmt_date($date) . ' at ' . fmt_time($time) . '.', 'student/exams.php');
                flash('success', 'Examination scheduled and students notified.');
            }
            log_activity('exam_save', 'Admin saved exam ' . $title);
        }
    } elseif ($action === 'delete') {
        q('DELETE FROM exams WHERE id = ?', [$id]);
        log_activity('exam_delete', 'Admin deleted exam #' . $id);
        flash('success', 'Examination and its results deleted.');
    }
    redirect('admin/exams.php' . ($courseId ? '?course_id=' . $courseId : ''));
}

$sql = 'SELECT x.*, c.code, c.title AS course_title, (SELECT COUNT(*) FROM results r WHERE r.exam_id = x.id) AS result_count FROM exams x JOIN courses c ON c.id = x.course_id';
$params = [];
if ($courseId) {
    $sql .= ' WHERE x.course_id = ?';
    $params[] = $courseId;
}
$rows = fetch_all($sql . ' ORDER BY x.exam_date DESC, x.start_time', $params);
$courses = fetch_all("SELECT id, CONCAT(code, ' — ', title) AS l FROM courses ORDER BY code");
$types = ['quiz' => 'info', 'midterm' => 'warning', 'final' => 'danger', 'practical' => 'primary'];

layout_start('Examinations', 'exams');
page_header('Examinations', count($rows) . ' examinations', '<button class="btn" data-open-modal="exModal" data-new data-title="Schedule examination">' . icon('plus', 16) . ' Schedule exam</button>');
?>
<form class="filter-bar" method="get"><div class="form-group"><label>Course</label><select name="course_id" data-autosubmit><?= options($courses, 'id', 'l', $courseId ?: null, 'All courses') ?></select></div></form>
<div class="card"><?php if (!$rows): ?><?= empty_state('No examinations', '', 'calendar') ?><?php else: ?><div class="table-wrap"><table class="table" data-table="12"><thead><tr><th class="sortable">Date</th><th>Examination</th><th class="sortable">Course</th><th>Time</th><th>Venue</th><th>Marks</th><th>Results</th><th class="text-right">Actions</th></tr></thead><tbody>
<?php foreach ($rows as $x): $fill = ['id' => $x['id'], 'course_id' => $x['course_id'], 'title' => $x['title'], 'exam_type' => $x['exam_type'], 'exam_date' => $x['exam_date'], 'start_time' => substr($x['start_time'], 0, 5), 'duration_minutes' => $x['duration_minutes'], 'room' => $x['room'], 'total_marks' => (float) $x['total_marks']]; ?>
  <tr><td class="nowrap" data-sort="<?= e($x['exam_date']) ?>"><?= e(fmt_date($x['exam_date'])) ?></td><td><?= e($x['title']) ?> <?= badge(ucfirst($x['exam_type']), $types[$x['exam_type']]) ?></td><td><?= e($x['code']) ?></td><td class="nowrap"><?= e(fmt_time($x['start_time'])) ?></td><td><?= e($x['room'] ?: '—') ?></td><td><?= e(rtrim(rtrim(number_format((float) $x['total_marks'], 2), '0'), '.')) ?></td>
    <td><a href="<?= e(url('admin/results.php?exam_id=' . $x['id'])) ?>"><?= (int) $x['result_count'] ?> result<?= (int) $x['result_count'] === 1 ? '' : 's' ?></a></td>
    <td class="text-right"><div class="actions" style="justify-content:flex-end"><button class="btn btn-sm btn-light" data-open-modal="exModal" data-title="Edit examination" data-fill="<?= json_attr($fill) ?>"><?= icon('edit', 14) ?></button>
      <form method="post" class="inline-form" data-confirm="Delete this examination and all its results?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $x['id'] ?>"><button class="btn btn-sm btn-light text-danger" type="submit"><?= icon('trash', 14) ?></button></form></div></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></div>

<?php modal_start('exModal', 'Schedule examination', 'lg'); ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="0">
  <div class="form-grid">
    <div class="form-group"><label>Course <span class="req">*</span></label><select name="course_id" required><?= options($courses, 'id', 'l', $courseId ?: null, 'Select course') ?></select></div>
    <div class="form-group"><label>Type</label><select name="exam_type"><option value="quiz">Quiz</option><option value="midterm" selected>Midterm</option><option value="final">Final</option><option value="practical">Practical</option></select></div>
    <div class="form-group full"><label>Title <span class="req">*</span></label><input type="text" name="title" required maxlength="150"></div>
    <div class="form-group"><label>Date <span class="req">*</span></label><input type="date" name="exam_date" required></div><div class="form-group"><label>Start time</label><input type="time" name="start_time" value="09:00"></div>
    <div class="form-group"><label>Duration (min)</label><input type="number" name="duration_minutes" min="5" max="600" value="90"></div><div class="form-group"><label>Total marks</label><input type="number" name="total_marks" min="1" max="1000" step="0.5" value="100"></div>
    <div class="form-group full"><label>Venue</label><input type="text" name="room" maxlength="60"></div>
  </div>
  <div class="form-actions"><button type="button" class="btn btn-light" data-close-modal>Cancel</button><button class="btn" type="submit">Save examination</button></div>
</form>
<?php modal_end(); ?>
<?php layout_end(); ?>
