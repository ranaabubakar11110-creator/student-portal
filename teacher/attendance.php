<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('teacher');
$tp = teacher_profile();
$tid = (int) $tp['id'];
$courses = teacher_courses($tid);
$myIds = array_map('intval', array_column($courses, 'id'));
$courseId = get_int('course_id') ?: (post_int('course_id') ?: ($courses[0]['id'] ?? 0));
$date = get_str('date') ?: post('date');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date)) {
    $date = date('Y-m-d');
}
if (!in_array((int) $courseId, $myIds, true)) {
    $courseId = $myIds[0] ?? 0;
}

if (is_post() && $courseId) {
    csrf_check();
    $valid = ['present', 'absent', 'late', 'excused'];
    if ($date > date('Y-m-d')) {
        flash('danger', 'Attendance cannot be marked for a future date.');
    } else {
        $students = fetch_all("SELECT student_id FROM enrollments WHERE course_id = ? AND status = 'enrolled'", [$courseId]);
        $status = $_POST['status'] ?? [];
        $remarks = $_POST['remarks'] ?? [];
        $n = 0;
        foreach ($students as $s) {
            $sid = (int) $s['student_id'];
            $st = is_array($status) && isset($status[$sid]) && in_array($status[$sid], $valid, true) ? $status[$sid] : null;
            if (!$st) {
                continue;
            }
            $rm = is_array($remarks) && isset($remarks[$sid]) ? mb_substr(trim((string) $remarks[$sid]), 0, 200) : '';
            q('INSERT INTO attendance (course_id, student_id, attendance_date, status, remarks, marked_by) VALUES (?,?,?,?,?,?)
               ON DUPLICATE KEY UPDATE status = VALUES(status), remarks = VALUES(remarks), marked_by = VALUES(marked_by)', [$courseId, $sid, $date, $st, $rm ?: null, $user['id']]);
            $n++;
        }
        $c = fetch_one('SELECT code FROM courses WHERE id = ?', [$courseId]);
        log_activity('attendance', 'Marked attendance for ' . $c['code'] . ' on ' . $date . ' (' . $n . ' students)');
        flash('success', 'Attendance saved for ' . $n . ' student' . ($n === 1 ? '' : 's') . ' on ' . fmt_date($date) . '.');
    }
    redirect('teacher/attendance.php?course_id=' . $courseId . '&date=' . $date);
}

$roster = [];
$summary = [];
$sessions = [];
if ($courseId) {
    $roster = fetch_all(
        "SELECT s.id AS sid, s.student_no, u.full_name, a.status, a.remarks FROM enrollments e JOIN students s ON s.id = e.student_id JOIN users u ON u.id = s.user_id
         LEFT JOIN attendance a ON a.course_id = e.course_id AND a.student_id = e.student_id AND a.attendance_date = ?
         WHERE e.course_id = ? AND e.status = 'enrolled' ORDER BY u.full_name",
        [$date, $courseId]
    );
    $summary = fetch_all(
        "SELECT s.student_no, u.full_name, COUNT(a.id) AS total, COALESCE(SUM(a.status='present'),0) AS present, COALESCE(SUM(a.status='late'),0) AS late, COALESCE(SUM(a.status='absent'),0) AS absent, COALESCE(SUM(a.status='excused'),0) AS excused
         FROM enrollments e JOIN students s ON s.id = e.student_id JOIN users u ON u.id = s.user_id
         LEFT JOIN attendance a ON a.course_id = e.course_id AND a.student_id = e.student_id
         WHERE e.course_id = ? AND e.status = 'enrolled' GROUP BY s.id, s.student_no, u.full_name ORDER BY u.full_name",
        [$courseId]
    );
    $sessions = fetch_all(
        "SELECT attendance_date, COUNT(*) AS total, SUM(status='present') AS present, SUM(status='late') AS late, SUM(status='absent') AS absent FROM attendance WHERE course_id = ? GROUP BY attendance_date ORDER BY attendance_date DESC LIMIT 12",
        [$courseId]
    );
}
$marked = count(array_filter($roster, function ($r) {
    return $r['status'] !== null;
}));

layout_start('Attendance', 'attendance');
page_header('Attendance Management', 'Mark daily attendance and monitor attendance percentages for each course.');
?>
<?php if (!$courses): ?><div class="card"><?= empty_state('You have no courses', 'Create a course first to manage attendance.', 'calendar') ?></div><?php else: ?>
<form class="filter-bar" method="get">
  <div class="form-group"><label>Course</label><select name="course_id" data-autosubmit><?= options(array_map(function ($c) { return ['id' => $c['id'], 'l' => $c['code'] . ' — ' . $c['title']]; }, $courses), 'id', 'l', $courseId) ?></select></div>
  <div class="form-group"><label>Date</label><input type="date" name="date" value="<?= e($date) ?>" max="<?= e(date('Y-m-d')) ?>" data-autosubmit></div>
</form>

<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="course_id" value="<?= (int) $courseId ?>"><input type="hidden" name="date" value="<?= e($date) ?>">
  <div class="card-head"><div><h3>Register for <?= e(fmt_date($date, 'l, M j, Y')) ?></h3><span class="sub"><?= $marked ? $marked . ' of ' . count($roster) . ' already marked — saving will update them.' : 'Not marked yet for this date.' ?></span></div>
    <div class="actions"><button type="button" class="btn btn-sm btn-light" data-mark-all="present">All present</button><button type="button" class="btn btn-sm btn-light" data-mark-all="absent">All absent</button></div></div>
  <?php if (!$roster): ?><?= empty_state('No students enrolled', '', 'users') ?><?php else: ?>
  <div class="table-wrap"><table class="table"><thead><tr><th>#</th><th>Student</th><th>Status</th><th>Remarks</th></tr></thead><tbody>
  <?php foreach ($roster as $i => $r): $cur = $r['status'] ?: 'present'; ?>
    <tr><td><?= $i + 1 ?></td><td><strong><?= e($r['full_name']) ?></strong><br><small class="text-muted"><?= e($r['student_no']) ?></small></td>
      <td><div class="att-opts"><?php foreach (['present' => ['p', 'Present'], 'absent' => ['a', 'Absent'], 'late' => ['l', 'Late'], 'excused' => ['e', 'Excused']] as $val => $o): ?>
        <label><input type="radio" name="status[<?= (int) $r['sid'] ?>]" value="<?= $val ?>" <?= $cur === $val ? 'checked' : '' ?>><span class="<?= $o[0] ?>"><?= $o[1] ?></span></label><?php endforeach; ?></div></td>
      <td><input type="text" name="remarks[<?= (int) $r['sid'] ?>]" value="<?= e($r['remarks']) ?>" maxlength="200" placeholder="Optional note" style="min-width:160px"></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <div class="card-body" style="border-top:1px solid var(--border)"><div class="form-actions" style="margin:0"><button class="btn" type="submit"><?= icon('check', 16) ?> Save attendance</button></div></div><?php endif; ?>
</form>

<div class="grid grid-main">
  <div class="card"><div class="card-head"><h3>Attendance percentage by student</h3></div><div class="table-wrap"><table class="table" data-table="10"><thead><tr><th class="sortable">Student</th><th class="sortable">Sessions</th><th>Present</th><th>Late</th><th>Absent</th><th class="sortable">Attendance</th></tr></thead><tbody>
    <?php foreach ($summary as $s): $pct = attendance_pct($s); ?><tr><td><strong><?= e($s['full_name']) ?></strong><br><small class="text-muted"><?= e($s['student_no']) ?></small></td><td><?= (int) $s['total'] ?></td><td><?= (int) $s['present'] ?></td><td><?= (int) $s['late'] ?></td><td><?= (int) $s['absent'] ?></td>
      <td data-sort="<?= (float) $pct ?>" style="min-width:150px"><?= $pct !== null ? '<strong>' . $pct . '%</strong>' : '—' ?><?= progress_bar($pct, attendance_status_class($pct)) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
  <div class="card"><div class="card-head"><h3>Recent sessions</h3></div><?php if (!$sessions): ?><?= empty_state('No sessions recorded', '', 'calendar') ?><?php else: ?><ul class="list"><?php foreach ($sessions as $s): ?>
    <li><div class="date-chip"><strong><?= e(fmt_date($s['attendance_date'], 'j')) ?></strong><span><?= e(fmt_date($s['attendance_date'], 'M')) ?></span></div><div class="grow"><a class="title" href="<?= e(url('teacher/attendance.php?course_id=' . $courseId . '&date=' . $s['attendance_date'])) ?>"><?= e(fmt_date($s['attendance_date'], 'D, M j')) ?></a>
      <span class="meta"><?= (int) $s['present'] ?> present · <?= (int) $s['late'] ?> late · <?= (int) $s['absent'] ?> absent</span></div></li><?php endforeach; ?></ul><?php endif; ?></div>
</div>
<?php endif; ?>
<?php layout_end(); ?>
