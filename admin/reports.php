<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');
$sem = current_semester();

/* ---------------- CSV exports ---------------- */
$export = get_str('export');
if ($export === 'students') {
    csv_download('students_report.csv', ['student_id', 'name', 'email', 'department', 'semester', 'status', 'avg_exam_percent', 'attendance_percent'], fetch_all(
        "SELECT s.student_no, u.full_name, u.email, d.name, s.semester_no, u.status,
            (SELECT ROUND(AVG(r.marks_obtained / x.total_marks * 100), 1) FROM results r JOIN exams x ON x.id = r.exam_id WHERE r.student_id = s.id),
            (SELECT ROUND(SUM(a.status IN ('present','late')) * 100 / NULLIF(SUM(a.status <> 'excused'), 0), 1) FROM attendance a WHERE a.student_id = s.id)
         FROM students s JOIN users u ON u.id = s.user_id LEFT JOIN departments d ON d.id = s.department_id ORDER BY u.full_name"
    ));
} elseif ($export === 'courses') {
    csv_download('courses_report.csv', ['code', 'title', 'department', 'teacher', 'semester', 'credits', 'enrolled', 'capacity'], fetch_all(
        "SELECT c.code, c.title, d.name, u.full_name, s.name, c.credits, (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status = 'enrolled'), c.capacity
         FROM courses c JOIN departments d ON d.id = c.department_id JOIN semesters s ON s.id = c.semester_id LEFT JOIN teachers t ON t.id = c.teacher_id LEFT JOIN users u ON u.id = t.user_id ORDER BY c.code"
    ));
} elseif ($export === 'attendance') {
    csv_download('attendance_report.csv', ['student_id', 'student', 'course', 'sessions', 'present', 'late', 'absent', 'excused', 'attendance_percent'], fetch_all(
        "SELECT s.student_no, u.full_name, c.code, COUNT(*), SUM(a.status = 'present'), SUM(a.status = 'late'), SUM(a.status = 'absent'), SUM(a.status = 'excused'),
                ROUND(SUM(a.status IN ('present','late')) * 100 / NULLIF(SUM(a.status <> 'excused'), 0), 1)
         FROM attendance a JOIN students s ON s.id = a.student_id JOIN users u ON u.id = s.user_id JOIN courses c ON c.id = a.course_id
         GROUP BY a.student_id, a.course_id, s.student_no, u.full_name, c.code ORDER BY u.full_name, c.code"
    ));
} elseif ($export === 'results') {
    csv_download('results_report.csv', ['student_id', 'student', 'course', 'exam', 'marks', 'total', 'percent', 'grade'], fetch_all(
        "SELECT s.student_no, u.full_name, c.code, x.title, r.marks_obtained, x.total_marks, ROUND(r.marks_obtained / x.total_marks * 100, 1), r.grade
         FROM results r JOIN exams x ON x.id = r.exam_id JOIN courses c ON c.id = x.course_id JOIN students s ON s.id = r.student_id JOIN users u ON u.id = s.user_id ORDER BY c.code, x.exam_date, u.full_name"
    ));
}

$depts = fetch_all(
    "SELECT d.id, d.name, d.code,
        (SELECT COUNT(*) FROM students s WHERE s.department_id = d.id) AS students,
        (SELECT COUNT(*) FROM teachers t WHERE t.department_id = d.id) AS teachers,
        (SELECT COUNT(*) FROM courses c WHERE c.department_id = d.id AND c.status = 'active') AS courses,
        (SELECT COUNT(*) FROM enrollments e JOIN courses c ON c.id = e.course_id WHERE c.department_id = d.id AND e.status = 'enrolled') AS enrolments,
        (SELECT ROUND(AVG(r.marks_obtained / x.total_marks * 100), 1) FROM results r JOIN exams x ON x.id = r.exam_id JOIN courses c ON c.id = x.course_id WHERE c.department_id = d.id) AS avg_score
     FROM departments d ORDER BY d.name"
);
$courses = fetch_all(
    "SELECT c.code, c.title, c.capacity, u.full_name AS teacher,
        (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status = 'enrolled') AS enrolled,
        (SELECT ROUND(SUM(a.status IN ('present','late')) * 100 / NULLIF(SUM(a.status <> 'excused'), 0), 1) FROM attendance a WHERE a.course_id = c.id) AS att,
        (SELECT ROUND(AVG(r.marks_obtained / x.total_marks * 100), 1) FROM results r JOIN exams x ON x.id = r.exam_id WHERE x.course_id = c.id) AS score,
        (SELECT COUNT(*) FROM assignment_submissions sub JOIN assignments a ON a.id = sub.assignment_id WHERE a.course_id = c.id) AS subs,
        (SELECT COUNT(*) FROM assignments a WHERE a.course_id = c.id) AS asg
     FROM courses c LEFT JOIN teachers t ON t.id = c.teacher_id LEFT JOIN users u ON u.id = t.user_id WHERE c.semester_id = ? ORDER BY c.code",
    [$sem['id'] ?? 0]
);
$top = fetch_all('SELECT u.full_name, s.student_no, ROUND(AVG(r.marks_obtained / x.total_marks * 100), 1) AS avg_score, COUNT(*) AS n FROM results r JOIN exams x ON x.id = r.exam_id JOIN students s ON s.id = r.student_id JOIN users u ON u.id = s.user_id GROUP BY s.id, u.full_name, s.student_no ORDER BY avg_score DESC LIMIT 5');
$risk = fetch_all("SELECT u.full_name, s.student_no, c.code, ROUND(SUM(a.status IN ('present','late')) * 100 / NULLIF(SUM(a.status <> 'excused'), 0), 1) AS pct FROM attendance a JOIN students s ON s.id = a.student_id JOIN users u ON u.id = s.user_id JOIN courses c ON c.id = a.course_id GROUP BY a.student_id, a.course_id, u.full_name, s.student_no, c.code HAVING pct < 75 ORDER BY pct LIMIT 10");
$dist = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'F' => 0];
foreach (fetch_all('SELECT LEFT(grade, 1) AS g, COUNT(*) AS n FROM results GROUP BY LEFT(grade, 1)') as $r) {
    if (isset($dist[$r['g']])) {
        $dist[$r['g']] = (int) $r['n'];
    }
}
$totals = [
    'Students' => (int) fetch_val('SELECT COUNT(*) FROM students'), 'Faculty' => (int) fetch_val('SELECT COUNT(*) FROM teachers'), 'Courses' => (int) fetch_val("SELECT COUNT(*) FROM courses WHERE status = 'active'"),
    'Assignments' => (int) fetch_val('SELECT COUNT(*) FROM assignments'), 'Submissions' => (int) fetch_val('SELECT COUNT(*) FROM assignment_submissions'), 'Exams' => (int) fetch_val('SELECT COUNT(*) FROM exams'),
];
$avgScore = fetch_val('SELECT ROUND(AVG(r.marks_obtained / x.total_marks * 100), 1) FROM results r JOIN exams x ON x.id = r.exam_id');
$avgAtt = fetch_val("SELECT ROUND(SUM(status IN ('present','late')) * 100 / NULLIF(SUM(status <> 'excused'), 0), 1) FROM attendance");
$avgGp = fetch_val('SELECT ROUND(AVG(grade_point), 2) FROM results');

layout_start('Reports & Statistics', 'reports');
page_header('Reports & Academic Statistics', 'Institution-wide analytics for ' . ($sem['name'] ?? 'the current semester') . '.',
    '<button class="btn btn-light" data-print>' . icon('printer', 16) . ' Print</button>'
    . '<a class="btn btn-light" href="' . e(url('admin/reports.php?export=students')) . '">' . icon('download', 16) . ' Students CSV</a>'
    . '<a class="btn btn-light" href="' . e(url('admin/reports.php?export=courses')) . '">' . icon('download', 16) . ' Courses CSV</a>'
    . '<a class="btn btn-light" href="' . e(url('admin/reports.php?export=attendance')) . '">' . icon('download', 16) . ' Attendance CSV</a>'
    . '<a class="btn btn-light" href="' . e(url('admin/reports.php?export=results')) . '">' . icon('download', 16) . ' Results CSV</a>');
?>
<div class="grid grid-4 mb-2">
  <?= stat_card('Average exam score', $avgScore !== null ? $avgScore . '%' : '—', 'award', 'primary', 'across all results') ?>
  <?= stat_card('Average grade point', $avgGp !== null ? $avgGp : '—', 'star', 'purple', 'out of 4.00') ?>
  <?= stat_card('Average attendance', $avgAtt !== null ? $avgAtt . '%' : '—', 'check', 'success', 'all courses') ?>
  <?= stat_card('Submission volume', $totals['Submissions'], 'upload', 'info', $totals['Assignments'] . ' assignments') ?>
</div>
<div class="grid grid-3 mb-2">
  <div class="card"><div class="card-head"><h3>Students per department</h3></div><div class="card-body"><?= chart_div('bar', array_column($depts, 'code'), array_column($depts, 'students'), ['height' => 230]) ?></div></div>
  <div class="card"><div class="card-head"><h3>Average score by department</h3></div><div class="card-body"><?= chart_div('bar', array_column($depts, 'code'), array_map(function ($d) { return $d['avg_score'] ?? 0; }, $depts), ['max' => 100, 'suffix' => '%', 'height' => 230, 'colors' => ['#7c3aed', '#8b5cf6', '#6d28d9', '#a78bfa', '#5b21b6']]) ?></div></div>
  <div class="card"><div class="card-head"><h3>Grade distribution</h3></div><div class="card-body"><?= chart_div('doughnut', array_keys($dist), array_values($dist), ['colors' => ['#16a34a', '#2563eb', '#f59e0b', '#ea580c', '#dc2626'], 'centerLabel' => 'results']) ?></div></div>
</div>

<div class="card"><div class="card-head"><h3>Department summary</h3></div><div class="table-wrap"><table class="table"><thead><tr><th>Department</th><th>Students</th><th>Faculty</th><th>Active courses</th><th>Enrolments</th><th>Avg. score</th></tr></thead><tbody>
<?php foreach ($depts as $d): ?><tr><td><strong><?= e($d['name']) ?></strong> <small class="text-muted"><?= e($d['code']) ?></small></td><td><?= (int) $d['students'] ?></td><td><?= (int) $d['teachers'] ?></td><td><?= (int) $d['courses'] ?></td><td><?= (int) $d['enrolments'] ?></td><td><?= $d['avg_score'] !== null ? badge($d['avg_score'] . '%', pct_class((float) $d['avg_score'])) : '—' ?></td></tr><?php endforeach; ?></tbody></table></div></div>

<div class="card"><div class="card-head"><h3>Course performance — <?= e($sem['name'] ?? '') ?></h3></div><div class="table-wrap"><table class="table" data-table="10"><thead><tr><th class="sortable">Course</th><th>Instructor</th><th class="sortable">Enrolled</th><th>Utilisation</th><th class="sortable">Attendance</th><th class="sortable">Avg. score</th><th>Submission rate</th></tr></thead><tbody>
<?php foreach ($courses as $c): $util = $c['capacity'] ? round($c['enrolled'] * 100 / $c['capacity']) : 0; $rate = ($c['asg'] && $c['enrolled']) ? min(100, round($c['subs'] * 100 / ($c['asg'] * $c['enrolled']))) : null; ?>
  <tr><td><strong><?= e($c['code']) ?></strong><br><small class="text-muted"><?= e($c['title']) ?></small></td><td><?= e($c['teacher'] ?: '—') ?></td><td data-sort="<?= (int) $c['enrolled'] ?>"><?= (int) $c['enrolled'] ?>/<?= (int) $c['capacity'] ?></td><td style="min-width:110px"><small><?= $util ?>%</small><?= progress_bar($util, 'primary') ?></td>
    <td data-sort="<?= (float) $c['att'] ?>"><?= $c['att'] !== null ? badge($c['att'] . '%', attendance_status_class((float) $c['att'])) : '—' ?></td><td data-sort="<?= (float) $c['score'] ?>"><?= $c['score'] !== null ? badge($c['score'] . '%', pct_class((float) $c['score'])) : '—' ?></td><td style="min-width:110px"><?= $rate !== null ? '<small>' . $rate . '%</small>' . progress_bar($rate, 'success') : '—' ?></td></tr><?php endforeach; ?></tbody></table></div></div>

<div class="grid grid-2">
  <div class="card"><div class="card-head"><h3>Top performing students</h3></div><?php if (!$top): ?><?= empty_state('No results yet') ?><?php else: ?><ul class="list"><?php foreach ($top as $i => $t): ?><li><div class="date-chip"><strong><?= $i + 1 ?></strong><span>rank</span></div><div class="grow"><span class="title"><?= e($t['full_name']) ?></span><span class="meta"><?= e($t['student_no']) ?> · <?= (int) $t['n'] ?> exams</span></div><?= badge($t['avg_score'] . '%', 'success') ?></li><?php endforeach; ?></ul><?php endif; ?></div>
  <div class="card"><div class="card-head"><h3>Attendance at risk (&lt; 75%)</h3></div><?php if (!$risk): ?><?= empty_state('No students at risk', 'Everyone is above 75% attendance.', 'check') ?><?php else: ?><ul class="list"><?php foreach ($risk as $t): ?><li><div class="date-chip danger"><strong><?= round((float) $t['pct']) ?>%</strong><span><?= e($t['code']) ?></span></div><div class="grow"><span class="title"><?= e($t['full_name']) ?></span><span class="meta"><?= e($t['student_no']) ?> · <?= e($t['code']) ?></span></div><?= badge('At risk', 'danger') ?></li><?php endforeach; ?></ul><?php endif; ?></div>
</div>
<?php layout_end(); ?>
