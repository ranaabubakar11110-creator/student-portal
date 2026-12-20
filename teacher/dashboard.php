<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('teacher');
$tp = teacher_profile();
$tid = (int) $tp['id'];
$sem = current_semester();
$courses = teacher_courses($tid);
$current = array_values(array_filter($courses, function ($c) use ($sem) {
    return $sem && (int) $c['semester_id'] === (int) $sem['id'];
}));

$students = (int) fetch_val("SELECT COUNT(DISTINCT e.student_id) FROM enrollments e JOIN courses c ON c.id = e.course_id WHERE c.teacher_id = ? AND e.status = 'enrolled'", [$tid]);
$pending = (int) fetch_val('SELECT COUNT(*) FROM assignment_submissions sub JOIN assignments a ON a.id = sub.assignment_id JOIN courses c ON c.id = a.course_id WHERE c.teacher_id = ? AND sub.marks IS NULL', [$tid]);
$upExams = fetch_all('SELECT x.*, c.code FROM exams x JOIN courses c ON c.id = x.course_id WHERE c.teacher_id = ? AND x.exam_date >= CURDATE() ORDER BY x.exam_date, x.start_time LIMIT 4', [$tid]);
$toGrade = fetch_all(
    'SELECT sub.id, sub.submitted_at, sub.is_late, a.id AS assignment_id, a.title, c.code, u.full_name
     FROM assignment_submissions sub JOIN assignments a ON a.id = sub.assignment_id JOIN courses c ON c.id = a.course_id
     JOIN students s ON s.id = sub.student_id JOIN users u ON u.id = s.user_id
     WHERE c.teacher_id = ? AND sub.marks IS NULL ORDER BY sub.submitted_at DESC LIMIT 6',
    [$tid]
);
$deadlines = fetch_all(
    "SELECT a.*, c.code, (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id = a.id) AS subs,
            (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status = 'enrolled') AS enrolled
     FROM assignments a JOIN courses c ON c.id = a.course_id WHERE c.teacher_id = ? AND a.due_date >= NOW() ORDER BY a.due_date LIMIT 4",
    [$tid]
);
$att = fetch_all(
    "SELECT c.code, ROUND(SUM(a.status IN ('present','late')) * 100 / NULLIF(SUM(a.status <> 'excused'), 0), 1) AS pct
     FROM courses c LEFT JOIN attendance a ON a.course_id = c.id WHERE c.teacher_id = ? AND c.semester_id = ? GROUP BY c.id, c.code ORDER BY c.code",
    [$tid, $sem['id'] ?? 0]
);
$dist = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'F' => 0];
foreach (fetch_all('SELECT LEFT(r.grade, 1) AS g, COUNT(*) AS n FROM results r JOIN exams x ON x.id = r.exam_id JOIN courses c ON c.id = x.course_id WHERE c.teacher_id = ? GROUP BY LEFT(r.grade, 1)', [$tid]) as $r) {
    if (isset($dist[$r['g']])) {
        $dist[$r['g']] = (int) $r['n'];
    }
}
$news = fetch_all('SELECT a.*, c.code AS course_code FROM announcements a LEFT JOIN courses c ON c.id = a.course_id WHERE a.audience IN (\'all\',\'teachers\') AND (a.course_id IS NULL OR c.teacher_id = ?) ORDER BY a.created_at DESC LIMIT 3', [$tid]);

layout_start('Dashboard', 'dashboard');
?>
<div class="welcome-banner">
  <div><h2>Welcome, <?= e($user['full_name']) ?></h2><p><?= e($tp['designation']) ?> &middot; <?= e($tp['department_name'] ?: '') ?> &middot; <?= e($tp['employee_no']) ?></p></div>
  <div class="flex gap-1 wrap"><a class="btn btn-accent" href="<?= e(url('teacher/attendance.php')) ?>"><?= icon('calendar', 16) ?> Mark attendance</a><a class="btn btn-light" style="background:rgba(255,255,255,.14);color:#fff;border-color:rgba(255,255,255,.3)" href="<?= e(url('teacher/assignments.php')) ?>"><?= icon('plus', 16) ?> New assignment</a></div>
</div>
<div class="grid grid-4 mb-2">
  <?= stat_card('Courses this term', count($current), 'book', 'primary', count($courses) . ' in total') ?>
  <?= stat_card('Enrolled students', $students, 'users', 'success', 'unique students') ?>
  <?= stat_card('Awaiting grading', $pending, 'clipboard', $pending ? 'warning' : 'success', 'submissions to review') ?>
  <?= stat_card('Upcoming exams', count($upExams), 'calendar', 'danger', $upExams ? 'next: ' . e(fmt_date($upExams[0]['exam_date'])) : 'none scheduled') ?>
</div>

<div class="grid grid-main">
  <div>
    <div class="grid grid-2 mb-2">
      <div class="card"><div class="card-head"><h3>Students per course</h3></div><div class="card-body"><?= chart_div('bar', array_column($current, 'code'), array_column($current, 'student_count'), ['height' => 230]) ?></div></div>
      <div class="card"><div class="card-head"><h3>Average attendance</h3></div><div class="card-body"><?= chart_div('bar', array_column($att, 'code'), array_map(function ($a) { return $a['pct'] ?? 0; }, $att), ['max' => 100, 'suffix' => '%', 'height' => 230, 'colors' => ['#0d9488', '#14b8a6', '#0f766e', '#2dd4bf']]) ?></div></div>
    </div>
    <div class="card"><div class="card-head"><h3>Submissions awaiting your review</h3><a href="<?= e(url('teacher/submissions.php?status=pending')) ?>" class="small">Review all</a></div>
      <?php if (!$toGrade): ?><?= empty_state('Nothing to review', 'All submissions have been graded.', 'check') ?><?php else: ?><ul class="list"><?php foreach ($toGrade as $s): ?>
        <li><?= avatar(['full_name' => $s['full_name'], 'avatar' => null], 'avatar-sm') ?><div class="grow"><span class="title"><?= e($s['full_name']) ?> &middot; <?= e($s['title']) ?></span><span class="meta"><?= e($s['code']) ?> &middot; submitted <?= e(time_ago($s['submitted_at'])) ?><?= $s['is_late'] ? ' &middot; <span class="text-danger">late</span>' : '' ?></span></div>
          <a class="btn btn-sm" href="<?= e(url('teacher/submissions.php?assignment_id=' . $s['assignment_id'] . '&status=pending')) ?>">Grade</a></li><?php endforeach; ?></ul><?php endif; ?></div>
    <div class="card"><div class="card-head"><h3>My courses</h3><a href="<?= e(url('teacher/courses.php')) ?>" class="small">Manage</a></div><div class="table-wrap"><table class="table"><thead><tr><th>Course</th><th>Semester</th><th>Students</th><th>Schedule</th><th></th></tr></thead><tbody>
      <?php foreach ($courses as $c): ?><tr><td><strong><?= e($c['code']) ?></strong> <?= e($c['title']) ?></td><td><?= e($c['semester_name']) ?></td><td><?= (int) $c['student_count'] ?>/<?= (int) $c['capacity'] ?></td><td><small><?= e($c['schedule']) ?></small></td><td class="text-right"><a class="btn btn-sm btn-light" href="<?= e(url('teacher/students.php?course_id=' . $c['id'])) ?>">Students</a></td></tr><?php endforeach; ?>
      <?php if (!$courses): ?><tr><td colspan="5"><?= empty_state('You have no courses yet', 'Create your first course from My Courses.', 'book') ?></td></tr><?php endif; ?></tbody></table></div></div>
  </div>
  <div>
    <div class="card"><div class="card-head"><h3>Grade distribution</h3></div><div class="card-body"><?= chart_div('doughnut', array_keys($dist), array_values($dist), ['colors' => ['#16a34a', '#2563eb', '#f59e0b', '#ea580c', '#dc2626'], 'centerLabel' => 'results']) ?></div></div>
    <div class="card"><div class="card-head"><h3>Assignment deadlines</h3></div><?php if (!$deadlines): ?><?= empty_state('No open deadlines', '', 'clipboard') ?><?php else: ?><ul class="list"><?php foreach ($deadlines as $d): ?>
      <li><div class="date-chip"><strong><?= e(fmt_date($d['due_date'], 'j')) ?></strong><span><?= e(fmt_date($d['due_date'], 'M')) ?></span></div><div class="grow"><span class="title"><?= e($d['title']) ?> &middot; <?= e($d['code']) ?></span><span class="meta"><?= (int) $d['subs'] ?>/<?= (int) $d['enrolled'] ?> submitted</span></div></li><?php endforeach; ?></ul><?php endif; ?></div>
    <div class="card"><div class="card-head"><h3>Upcoming exams</h3></div><?php if (!$upExams): ?><?= empty_state('No exams scheduled', '', 'calendar') ?><?php else: ?><ul class="list"><?php foreach ($upExams as $x): ?>
      <li><div class="date-chip warning"><strong><?= e(fmt_date($x['exam_date'], 'j')) ?></strong><span><?= e(fmt_date($x['exam_date'], 'M')) ?></span></div><div class="grow"><span class="title"><?= e($x['code']) ?> &middot; <?= e($x['title']) ?></span><span class="meta"><?= e(fmt_time($x['start_time'])) ?> &middot; <?= e($x['room']) ?></span></div></li><?php endforeach; ?></ul><?php endif; ?></div>
    <div class="card"><div class="card-head"><h3>University notices</h3></div><?php if (!$news): ?><?= empty_state('No notices', '', 'megaphone') ?><?php else: ?><ul class="list"><?php foreach ($news as $a) { echo announcement_li($a); } ?></ul><?php endif; ?></div>
  </div>
</div>
<?php layout_end(); ?>
