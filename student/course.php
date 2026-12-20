<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('student');
$stu = student_profile();
$sid = (int) $stu['id'];
$cid = get_int('id');

$course = fetch_one(
    "SELECT c.*, d.name AS dept_name, s.name AS semester_name, u.full_name AS teacher_name, u.email AS teacher_email, t.office_location, t.designation
     FROM courses c JOIN departments d ON d.id = c.department_id JOIN semesters s ON s.id = c.semester_id
     JOIN enrollments e ON e.course_id = c.id AND e.student_id = ? AND e.status <> 'dropped'
     LEFT JOIN teachers t ON t.id = c.teacher_id LEFT JOIN users u ON u.id = t.user_id WHERE c.id = ?",
    [$sid, $cid]
);
if (!$course) {
    flash('danger', 'Course not found or you are not enrolled in it.');
    redirect('student/courses.php');
}
$materials = fetch_all('SELECT * FROM course_materials WHERE course_id = ? ORDER BY created_at DESC', [$cid]);
$assignments = fetch_all(
    "SELECT a.*, sub.id AS sub_id, sub.marks, sub.is_late, sub.submitted_at FROM assignments a
     LEFT JOIN assignment_submissions sub ON sub.assignment_id = a.id AND sub.student_id = ? WHERE a.course_id = ? ORDER BY a.due_date DESC",
    [$sid, $cid]
);
$att = attendance_summary($sid, $cid);
$attHistory = fetch_all('SELECT * FROM attendance WHERE course_id = ? AND student_id = ? ORDER BY attendance_date DESC LIMIT 30', [$cid, $sid]);
$results = fetch_all(
    'SELECT x.*, r.marks_obtained, r.grade, r.remarks FROM exams x LEFT JOIN results r ON r.exam_id = x.id AND r.student_id = ? WHERE x.course_id = ? ORDER BY x.exam_date',
    [$sid, $cid]
);
$news = fetch_all('SELECT a.*, u.full_name AS author_name FROM announcements a LEFT JOIN users u ON u.id = a.author_id WHERE a.course_id = ? ORDER BY a.created_at DESC', [$cid]);
$grade = null;
foreach (student_course_grades($sid) as $g) {
    if ((int) $g['id'] === $cid) {
        $grade = $g;
    }
}

layout_start($course['code'], 'courses');
page_header($course['code'] . ' — ' . $course['title'], $course['dept_name'] . ' · ' . $course['semester_name'], '<a class="btn btn-light" href="' . e(url('student/courses.php')) . '">&larr; All courses</a>');
?>
<div class="grid grid-4 mb-2">
  <?= stat_card('Credits', (int) $course['credits'], 'award', 'primary', e($course['schedule'])) ?>
  <?= stat_card('Attendance', $att['pct'] !== null ? $att['pct'] . '%' : '—', 'check', attendance_status_class($att['pct']) === 'danger' ? 'danger' : 'success', $att['total'] . ' classes recorded') ?>
  <?= stat_card('Assignments', count(array_filter($assignments, function ($a) { return $a['sub_id']; })) . '/' . count($assignments), 'clipboard', 'warning', 'submitted') ?>
  <?= stat_card('Current grade', $grade && $grade['letter'] ? $grade['letter'] : '—', 'trending', 'purple', $grade && $grade['overall'] !== null ? $grade['overall'] . '% overall' : 'Not graded yet') ?>
</div>

<div data-tabs><div class="tabs">
  <button class="tab-btn active" data-tab="overview">Overview</button><button class="tab-btn" data-tab="materials">Materials (<?= count($materials) ?>)</button>
  <button class="tab-btn" data-tab="assignments">Assignments (<?= count($assignments) ?>)</button><button class="tab-btn" data-tab="attendance">Attendance</button>
  <button class="tab-btn" data-tab="results">Exams &amp; Results</button><button class="tab-btn" data-tab="news">Announcements (<?= count($news) ?>)</button>
</div></div>

<div class="tab-panel active" id="overview"><div class="grid grid-main">
  <div class="card"><div class="card-head"><h3>About this course</h3></div><div class="card-body"><p><?= nl2br(e($course['description'])) ?></p>
    <?php if ($course['tags']): ?><p class="mb-0"><?php foreach (tokens((string) $course['tags']) as $t) { echo badge($t, 'muted') . ' '; } ?></p><?php endif; ?></div></div>
  <div class="card"><div class="card-head"><h3>Instructor &amp; schedule</h3></div><div class="card-body"><dl class="kv">
    <dt>Instructor</dt><dd><?= e($course['teacher_name'] ?: 'To be announced') ?></dd><dt>Designation</dt><dd><?= e($course['designation'] ?: '—') ?></dd>
    <dt>E-mail</dt><dd><?= $course['teacher_email'] ? '<a href="mailto:' . e($course['teacher_email']) . '">' . e($course['teacher_email']) . '</a>' : '—' ?></dd>
    <dt>Office</dt><dd><?= e($course['office_location'] ?: '—') ?></dd><dt>Schedule</dt><dd><?= e($course['schedule']) ?></dd><dt>Room</dt><dd><?= e($course['room']) ?></dd></dl></div></div>
</div></div>

<div class="tab-panel" id="materials"><div class="card"><?php if (!$materials): ?><?= empty_state('No materials uploaded yet', '', 'download') ?><?php else: ?><ul class="list">
  <?php foreach ($materials as $m): ?><li><?= file_badge($m['file_type']) ?><div class="grow"><span class="title"><?= e($m['title']) ?></span><span class="meta"><?= e($m['description']) ?> &middot; <?= e(human_filesize($m['file_size'])) ?> &middot; <?= e(fmt_date($m['created_at'])) ?></span></div>
    <div class="actions"><?php if (strtolower($m['file_type']) === 'pdf'): ?><a class="btn btn-sm btn-light" target="_blank" href="<?= e(download_url('material', (int) $m['id'], true)) ?>"><?= icon('eye', 14) ?> View</a><?php endif; ?>
    <a class="btn btn-sm" href="<?= e(download_url('material', (int) $m['id'])) ?>"><?= icon('download', 14) ?> Download</a></div></li><?php endforeach; ?></ul><?php endif; ?></div></div>

<div class="tab-panel" id="assignments"><div class="card"><?php if (!$assignments): ?><?= empty_state('No assignments yet', '', 'clipboard') ?><?php else: ?><div class="table-wrap"><table class="table">
  <thead><tr><th>Assignment</th><th>Due</th><th>Status</th><th>Marks</th><th></th></tr></thead><tbody>
  <?php foreach ($assignments as $a): $st = assignment_status($a); ?><tr><td><strong><?= e($a['title']) ?></strong></td><td><?= e(fmt_datetime($a['due_date'])) ?></td><td><?= badge($st[0], $st[1]) ?></td>
    <td><?= $a['marks'] !== null ? e(rtrim(rtrim(number_format((float) $a['marks'], 2), '0'), '.')) . ' / ' . e(rtrim(rtrim(number_format((float) $a['max_marks'], 2), '0'), '.')) : '—' ?></td>
    <td class="text-right"><a class="btn btn-sm <?= $st[2] === 'pending' || $st[2] === 'overdue' ? '' : 'btn-light' ?>" href="<?= e(url('student/assignment.php?id=' . $a['id'])) ?>"><?= $st[2] === 'pending' || $st[2] === 'overdue' ? 'Submit' : 'View' ?></a></td></tr><?php endforeach; ?>
  </tbody></table></div><?php endif; ?></div></div>

<div class="tab-panel" id="attendance"><div class="card"><div class="card-head"><h3>Attendance history</h3><span><?= badge(($att['pct'] ?? 0) . '% attended', attendance_status_class($att['pct'])) ?></span></div>
  <div class="card-body"><?php if (!$attHistory): ?><?= empty_state('No attendance recorded yet', '', 'check') ?><?php else: ?>
    <p class="small text-muted">Last <?= count($attHistory) ?> sessions (newest first). P = present, A = absent, L = late, E = excused.</p>
    <?php foreach ($attHistory as $h): ?><span class="att-day att-<?= e($h['status']) ?>" title="<?= e(fmt_date($h['attendance_date']) . ' — ' . $h['status']) ?>"><?= e(strtoupper($h['status'][0])) ?></span><?php endforeach; ?><?php endif; ?></div></div></div>

<div class="tab-panel" id="results"><div class="card"><div class="table-wrap"><table class="table"><thead><tr><th>Examination</th><th>Type</th><th>Date</th><th>Total</th><th>Marks</th><th>Grade</th></tr></thead><tbody>
  <?php foreach ($results as $r): ?><tr><td><strong><?= e($r['title']) ?></strong><br><small class="text-muted"><?= e(fmt_time($r['start_time'])) ?> · <?= e($r['room']) ?></small></td><td><?= badge(ucfirst($r['exam_type']), 'muted') ?></td><td><?= e(fmt_date($r['exam_date'])) ?></td><td><?= e(rtrim(rtrim(number_format((float) $r['total_marks'], 2), '0'), '.')) ?></td>
    <td><?= $r['marks_obtained'] !== null ? e(rtrim(rtrim(number_format((float) $r['marks_obtained'], 2), '0'), '.')) : '<span class="text-muted">' . (strtotime($r['exam_date']) >= strtotime('today') ? 'Upcoming' : 'Awaiting') . '</span>' ?></td>
    <td><?= $r['grade'] ? badge($r['grade'], grade_class($r['grade'])) : '—' ?></td></tr><?php endforeach; ?>
  <?php if (!$results): ?><tr><td colspan="6"><?= empty_state('No examinations scheduled', '', 'calendar') ?></td></tr><?php endif; ?></tbody></table></div></div></div>

<div class="tab-panel" id="news"><div class="card"><?php if (!$news): ?><?= empty_state('No course announcements', '', 'megaphone') ?><?php else: ?><ul class="list"><?php foreach ($news as $a) { echo announcement_li($a); } ?></ul><?php endif; ?></div></div>
<?php layout_end(); ?>
