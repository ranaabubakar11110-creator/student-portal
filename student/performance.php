<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('student');
$stu = student_profile();
$sid = (int) $stu['id'];
$sum = student_summary($sid);
$sem = current_semester();
$att = $sum['attendance'];
$asg = $sum['assignments'];
$attCourse = [];
foreach (attendance_by_course($sid) as $a) {
    $attCourse[(int) $a['id']] = $a;
}
$current = array_values(array_filter($sum['courses'], function ($c) {
    return $c['enroll_status'] === 'enrolled';
}));
$graded = array_values(array_filter($sum['courses'], function ($c) {
    return $c['overall'] !== null;
}));
$totalSems = 8;
$progress = min(100, round(((int) $stu['semester_no'] - 1 + semester_progress($sem) / 100) / $totalSems * 100));
$overallScore = $sum['avg_pct'];

layout_start('Performance Tracker', 'performance');
page_header('Student Performance Tracker', 'A complete picture of your grades, attendance, assignment completion and academic progress.');
?>
<div class="welcome-banner">
  <div><h2>Overall performance: <?= $overallScore !== null ? e($overallScore) . '%' : 'not available yet' ?></h2><p><?= e($sum['standing']) ?> &middot; Cumulative GPA <?= e(fmt_num($sum['gpa'], 2)) ?> / 4.00</p></div>
  <div class="welcome-meta"><div><strong><?= e(fmt_num($sum['gpa'], 2)) ?></strong><span>GPA</span></div><div><strong><?= $att['pct'] !== null ? $att['pct'] . '%' : '—' ?></strong><span>Attendance</span></div><div><strong><?= $asg['pct'] !== null ? $asg['pct'] . '%' : '—' ?></strong><span>Assignments done</span></div></div>
</div>

<div class="grid grid-2 mb-2">
  <div class="card"><div class="card-head"><div><h3>Course-wise grades</h3><span class="sub">Overall score (%) in each graded course</span></div></div><div class="card-body">
    <?php if ($graded): ?><?= chart_div('bar', array_column($graded, 'code'), array_column($graded, 'overall'), ['max' => 100, 'suffix' => '%', 'colors' => array_map(function ($c) { return $c['overall'] >= 80 ? '#16a34a' : ($c['overall'] >= 65 ? '#2563eb' : ($c['overall'] >= 50 ? '#f59e0b' : '#dc2626')); }, $graded), 'height' => 270]) ?><?php else: ?><?= empty_state('No grades yet', '', 'chart') ?><?php endif; ?></div></div>
  <div class="card"><div class="card-head"><div><h3>GPA trend by semester</h3><span class="sub">Credit-weighted semester GPA</span></div></div><div class="card-body">
    <?php if ($sum['sem_gpa']): ?><?= chart_div('line', array_keys($sum['sem_gpa']), array_values($sum['sem_gpa']), ['max' => 4, 'height' => 270]) ?><?php else: ?><?= empty_state('Not enough data', '', 'trending') ?><?php endif; ?></div></div>
</div>

<div class="grid grid-3 mb-2">
  <div class="card"><div class="card-head"><h3>Attendance by course</h3></div><div class="card-body"><?php if ($attCourse): ?><?= chart_div('hbar', array_column($attCourse, 'code'), array_map(function ($c) { return $c['pct'] ?? 0; }, $attCourse), ['max' => 100, 'suffix' => '%', 'colors' => array_map(function ($c) { return ($c['pct'] ?? 100) >= 75 ? '#16a34a' : '#dc2626'; }, array_values($attCourse))]) ?><?php else: ?><?= empty_state('No data') ?><?php endif; ?></div></div>
  <div class="card"><div class="card-head"><h3>Assignment completion</h3></div><div class="card-body"><?= chart_div('doughnut', ['Graded', 'Awaiting grade', 'Pending', 'Missed'], [(int) $asg['graded'], max(0, (int) $asg['submitted'] - (int) $asg['graded']), (int) $asg['pending'], (int) $asg['missed']], ['colors' => ['#16a34a', '#2563eb', '#f59e0b', '#dc2626'], 'center' => $asg['pct'] !== null ? $asg['pct'] . '%' : '—', 'centerLabel' => 'submitted']) ?></div></div>
  <div class="card"><div class="card-head"><h3>Academic progress</h3></div><div class="card-body">
    <div class="small flex between"><span>Degree progress (semester <?= (int) $stu['semester_no'] ?> of <?= $totalSems ?>)</span><strong><?= $progress ?>%</strong></div><?= progress_bar($progress, 'primary') ?>
    <div class="small flex between mt-2"><span>Current term — <?= e($sem['name'] ?? '—') ?></span><strong><?= semester_progress($sem) ?>%</strong></div><?= progress_bar(semester_progress($sem), 'success') ?>
    <dl class="kv mt-3" style="grid-template-columns:130px 1fr"><dt>Credits earned</dt><dd><?= (int) $sum['credits_earned'] ?></dd><dt>In progress</dt><dd><?= (int) $sum['credits_in_progress'] ?></dd><dt>Program</dt><dd><?= e($stu['program'] ?: '—') ?></dd><dt>Term ends</dt><dd><?= e(fmt_date($sem['end_date'] ?? null)) ?></dd></dl></div></div>
</div>

<div class="card"><div class="card-head"><h3>Detailed course report</h3><span class="sub">Assignments 40% + Examinations 60%</span></div><div class="table-wrap"><table class="table"><thead><tr><th>Course</th><th>Semester</th><th>Assignments</th><th>Exams</th><th>Overall</th><th>Grade</th><th>Attendance</th><th style="min-width:140px">Completion</th></tr></thead><tbody>
  <?php foreach ($sum['courses'] as $c): $at = $attCourse[(int) $c['id']] ?? null; ?><tr><td><strong><?= e($c['code']) ?></strong><br><small class="text-muted"><?= e($c['title']) ?></small></td><td><?= e($c['semester_name']) ?></td>
    <td><?= $c['assign_pct'] !== null ? round($c['assign_pct'], 1) . '%' : '—' ?></td><td><?= $c['exam_pct'] !== null ? round($c['exam_pct'], 1) . '%' : '—' ?></td><td><strong><?= $c['overall'] !== null ? $c['overall'] . '%' : '—' ?></strong></td>
    <td><?= $c['letter'] ? badge($c['letter'], grade_class($c['letter'])) : '—' ?></td><td><?= $at && $at['pct'] !== null ? badge($at['pct'] . '%', attendance_status_class($at['pct'])) : '—' ?></td>
    <td><?= $c['completion'] !== null ? '<small>' . (int) $c['assign_submitted'] . '/' . (int) $c['assign_total'] . ' submitted</small>' . progress_bar($c['completion'], 'primary') : '—' ?></td></tr><?php endforeach; ?>
  <?php if (!$sum['courses']): ?><tr><td colspan="8"><?= empty_state('No courses yet') ?></td></tr><?php endif; ?></tbody></table></div></div>
<?php layout_end(); ?>
