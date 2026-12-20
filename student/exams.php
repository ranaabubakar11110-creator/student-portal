<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('student');
$stu = student_profile();
$sid = (int) $stu['id'];

$all = fetch_all(
    "SELECT x.*, c.code, c.title AS course_title, r.marks_obtained, r.grade FROM exams x JOIN courses c ON c.id = x.course_id
     JOIN enrollments e ON e.course_id = c.id AND e.student_id = ? AND e.status = 'enrolled'
     LEFT JOIN results r ON r.exam_id = x.id AND r.student_id = e.student_id ORDER BY x.exam_date, x.start_time",
    [$sid]
);
$upcoming = array_values(array_filter($all, function ($x) {
    return $x['exam_date'] >= date('Y-m-d');
}));
$past = array_reverse(array_values(array_filter($all, function ($x) {
    return $x['exam_date'] < date('Y-m-d');
})));
$types = ['quiz' => 'info', 'midterm' => 'warning', 'final' => 'danger', 'practical' => 'primary'];

layout_start('Exam Schedule', 'exams');
page_header('Examination Schedule', 'Dates, times and venues of your quizzes, midterms and final examinations.', '<button class="btn btn-light" data-print>' . icon('printer', 16) . ' Print schedule</button>');
?>
<div class="card"><div class="card-head"><div><h3>Upcoming examinations</h3><span class="sub"><?= count($upcoming) ?> scheduled</span></div></div>
  <?php if (!$upcoming): ?><?= empty_state('No upcoming examinations', 'Nothing is scheduled right now.', 'calendar') ?><?php else: ?><div class="table-wrap"><table class="table"><thead><tr><th>Date</th><th>Course</th><th>Examination</th><th>Time</th><th>Duration</th><th>Venue</th><th>Marks</th><th></th></tr></thead><tbody>
  <?php foreach ($upcoming as $x): $d = days_until($x['exam_date'] . ' 23:59:59'); ?>
    <tr><td><strong><?= e(fmt_date($x['exam_date'], 'D, M j, Y')) ?></strong></td><td><strong><?= e($x['code']) ?></strong><br><small class="text-muted"><?= e($x['course_title']) ?></small></td>
      <td><?= e($x['title']) ?> <?= badge(ucfirst($x['exam_type']), $types[$x['exam_type']] ?? 'muted') ?></td><td class="nowrap"><?= e(fmt_time($x['start_time'])) ?></td><td><?= (int) $x['duration_minutes'] ?> min</td><td><?= e($x['room']) ?></td>
      <td><?= e(rtrim(rtrim(number_format((float) $x['total_marks'], 2), '0'), '.')) ?></td><td><?= $d <= 0 ? badge('Today', 'danger') : badge('in ' . $d . ' days', $d <= 7 ? 'warning' : 'muted') ?></td></tr>
  <?php endforeach; ?></tbody></table></div><?php endif; ?></div>

<div class="card"><div class="card-head"><h3>Completed examinations</h3><a class="btn btn-sm btn-light" href="<?= e(url('student/results.php')) ?>">View full results</a></div>
  <?php if (!$past): ?><?= empty_state('No completed examinations yet', '', 'check') ?><?php else: ?><div class="table-wrap"><table class="table" data-table="8"><thead><tr><th class="sortable">Date</th><th class="sortable">Course</th><th>Examination</th><th>Marks</th><th>Grade</th></tr></thead><tbody>
  <?php foreach ($past as $x): ?><tr><td data-sort="<?= e($x['exam_date']) ?>"><?= e(fmt_date($x['exam_date'])) ?></td><td><strong><?= e($x['code']) ?></strong> <small class="text-muted"><?= e($x['course_title']) ?></small></td><td><?= e($x['title']) ?> <?= badge(ucfirst($x['exam_type']), $types[$x['exam_type']] ?? 'muted') ?></td>
    <td><?= $x['marks_obtained'] !== null ? e(rtrim(rtrim(number_format((float) $x['marks_obtained'], 2), '0'), '.')) . ' / ' . e(rtrim(rtrim(number_format((float) $x['total_marks'], 2), '0'), '.')) : '<span class="text-muted">Awaiting result</span>' ?></td><td><?= $x['grade'] ? badge($x['grade'], grade_class($x['grade'])) : '—' ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php endif; ?></div>
<?php layout_end(); ?>
