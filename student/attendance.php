<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('student');
$stu = student_profile();
$sid = (int) $stu['id'];
$courseId = get_int('course_id');

$byCourse = attendance_by_course($sid);
$total = attendance_summary($sid);
$sql = "SELECT a.*, c.code, c.title AS course_title FROM attendance a JOIN courses c ON c.id = a.course_id WHERE a.student_id = ?";
$params = [$sid];
if ($courseId) {
    $sql .= ' AND a.course_id = ?';
    $params[] = $courseId;
}
$history = fetch_all($sql . ' ORDER BY a.attendance_date DESC, c.code LIMIT 200', $params);
$low = array_filter($byCourse, function ($c) {
    return $c['pct'] !== null && $c['pct'] < 75;
});
$statusType = ['present' => 'success', 'absent' => 'danger', 'late' => 'warning', 'excused' => 'info'];

layout_start('Attendance', 'attendance');
page_header('Attendance', 'Your attendance record is calculated automatically from the registers marked by your instructors.');
?>
<?php if ($low): ?><div class="alert alert-warning"><span><strong>Attendance warning:</strong> you are below the 75% requirement in <?= e(implode(', ', array_column($low, 'code'))) ?>. Low attendance may make you ineligible for final examinations.</span></div><?php endif; ?>
<div class="grid grid-4 mb-2">
  <?= stat_card('Overall attendance', $total['pct'] !== null ? $total['pct'] . '%' : '—', 'check', attendance_status_class($total['pct']) === 'danger' ? 'danger' : 'success', $total['total'] . ' sessions recorded') ?>
  <?= stat_card('Present', (int) $total['present'], 'check', 'success') ?>
  <?= stat_card('Late', (int) $total['late'], 'clock', 'warning', 'counted as attended') ?>
  <?= stat_card('Absent', (int) $total['absent'], 'alert', 'danger', (int) $total['excused'] . ' excused') ?>
</div>

<div class="grid grid-2 mb-2">
  <div class="card"><div class="card-head"><h3>Course-wise attendance</h3></div><div class="card-body">
    <?php if (!$byCourse): ?><?= empty_state('No enrolled courses', '', 'check') ?><?php else: ?>
    <?= chart_div('hbar', array_column($byCourse, 'code'), array_map(function ($c) { return $c['pct'] ?? 0; }, $byCourse), ['max' => 100, 'suffix' => '%', 'colors' => array_map(function ($c) { return ($c['pct'] ?? 100) >= 75 ? '#16a34a' : '#dc2626'; }, $byCourse)]) ?><?php endif; ?></div></div>
  <div class="card"><div class="card-head"><h3>Status breakdown</h3></div><div class="card-body">
    <?= chart_div('doughnut', ['Present', 'Late', 'Absent', 'Excused'], [$total['present'], $total['late'], $total['absent'], $total['excused']], ['colors' => ['#16a34a', '#f59e0b', '#dc2626', '#0891b2'], 'center' => $total['pct'] !== null ? $total['pct'] . '%' : '—', 'centerLabel' => 'attended']) ?></div></div>
</div>

<div class="card"><div class="card-head"><h3>Course summary</h3></div><div class="table-wrap"><table class="table"><thead><tr><th>Course</th><th>Sessions</th><th>Present</th><th>Late</th><th>Absent</th><th>Excused</th><th style="min-width:180px">Attendance</th></tr></thead><tbody>
  <?php foreach ($byCourse as $c): ?><tr><td><strong><?= e($c['code']) ?></strong><br><small class="text-muted"><?= e($c['title']) ?></small></td><td><?= (int) $c['total'] ?></td><td><?= (int) $c['present'] ?></td><td><?= (int) $c['late'] ?></td><td><?= (int) $c['absent'] ?></td><td><?= (int) $c['excused'] ?></td>
    <td><div class="flex between small"><strong><?= $c['pct'] !== null ? $c['pct'] . '%' : '—' ?></strong><?= $c['pct'] !== null ? badge($c['pct'] >= 75 ? 'Eligible' : 'At risk', $c['pct'] >= 75 ? 'success' : 'danger') : '' ?></div><?= progress_bar($c['pct'], attendance_status_class($c['pct'])) ?></td></tr><?php endforeach; ?>
  <?php if (!$byCourse): ?><tr><td colspan="7"><?= empty_state('No attendance data yet') ?></td></tr><?php endif; ?></tbody></table></div></div>

<div class="card"><div class="card-head"><h3>Attendance history</h3>
  <form method="get"><select name="course_id" data-autosubmit style="min-width:220px"><?= options(array_map(function ($c) { return ['id' => $c['id'], 'label' => $c['code'] . ' — ' . $c['title']]; }, $byCourse), 'id', 'label', $courseId ?: null, 'All courses') ?></select></form></div>
  <?php if (!$history): ?><?= empty_state('No records', '', 'calendar') ?><?php else: ?><div class="table-wrap"><table class="table" data-table="12"><thead><tr><th class="sortable">Date</th><th class="sortable">Course</th><th>Status</th><th>Remarks</th></tr></thead><tbody>
  <?php foreach ($history as $h): ?><tr><td data-sort="<?= e($h['attendance_date']) ?>"><?= e(fmt_date($h['attendance_date'], 'D, M j, Y')) ?></td><td><?= e($h['code']) ?> <small class="text-muted"><?= e($h['course_title']) ?></small></td><td><?= badge(ucfirst($h['status']), $statusType[$h['status']] ?? 'muted') ?></td><td><?= e($h['remarks'] ?: '—') ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php endif; ?></div>
<?php layout_end(); ?>
