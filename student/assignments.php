<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('student');
$stu = student_profile();
$sid = (int) $stu['id'];

$rows = fetch_all(
    "SELECT a.*, c.code, c.title AS course_title, sub.id AS sub_id, sub.marks, sub.is_late, sub.submitted_at
     FROM assignments a JOIN courses c ON c.id = a.course_id JOIN enrollments e ON e.course_id = c.id AND e.student_id = ? AND e.status = 'enrolled'
     LEFT JOIN assignment_submissions sub ON sub.assignment_id = a.id AND sub.student_id = e.student_id
     ORDER BY (sub.id IS NULL AND a.due_date >= NOW()) DESC, a.due_date ASC",
    [$sid]
);
$counts = ['all' => count($rows), 'pending' => 0, 'submitted' => 0, 'graded' => 0, 'overdue' => 0];
foreach ($rows as &$r) {
    $r['st'] = assignment_status($r);
    $counts[$r['st'][2]]++;
}
unset($r);

layout_start('Assignments', 'assignments');
page_header('Assignments', 'Track deadlines, submit your work and read feedback from your instructors.');
?>
<div class="grid grid-4 mb-2">
  <?= stat_card('Pending', $counts['pending'], 'clock', 'warning', 'waiting for your submission') ?>
  <?= stat_card('Submitted', $counts['submitted'], 'upload', 'primary', 'awaiting grading') ?>
  <?= stat_card('Graded', $counts['graded'], 'check', 'success', 'with feedback') ?>
  <?= stat_card('Overdue', $counts['overdue'], 'alert', 'danger', 'not submitted') ?>
</div>
<div class="pills" data-pills="#assignTable"><button class="pill active" data-value="all">All (<?= $counts['all'] ?>)</button><button class="pill" data-value="pending">Pending</button><button class="pill" data-value="submitted">Submitted</button><button class="pill" data-value="graded">Graded</button><button class="pill" data-value="overdue">Overdue</button></div>
<div class="card"><?php if (!$rows): ?><?= empty_state('No assignments yet', 'Your instructors have not published assignments for your courses.', 'clipboard') ?><?php else: ?>
  <div class="table-wrap"><table class="table" id="assignTable" data-table="10"><thead><tr><th class="sortable">Assignment</th><th class="sortable">Course</th><th class="sortable">Deadline</th><th>Status</th><th class="sortable">Marks</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $a): $st = $a['st']; ?>
    <tr data-status="<?= e($st[2]) ?>"><td><strong><?= e($a['title']) ?></strong></td><td><?= e($a['code']) ?><br><small class="text-muted"><?= e($a['course_title']) ?></small></td>
      <td class="nowrap" data-sort="<?= e($a['due_date']) ?>"><?= e(fmt_datetime($a['due_date'])) ?><?php if ($st[2] === 'pending'): $d = days_until($a['due_date']); ?><br><small class="<?= $d <= 2 ? 'text-danger' : 'text-muted' ?>"><?= $d <= 0 ? 'Due today' : 'in ' . $d . ' day' . ($d > 1 ? 's' : '') ?></small><?php endif; ?></td>
      <td><?= badge($st[0], $st[1]) ?></td>
      <td data-sort="<?= $a['marks'] !== null ? (float) $a['marks'] : -1 ?>"><?= $a['marks'] !== null ? e(rtrim(rtrim(number_format((float) $a['marks'], 2), '0'), '.')) . ' / ' . e(rtrim(rtrim(number_format((float) $a['max_marks'], 2), '0'), '.')) : '—' ?></td>
      <td class="text-right"><a class="btn btn-sm <?= in_array($st[2], ['pending', 'overdue'], true) ? '' : 'btn-light' ?>" href="<?= e(url('student/assignment.php?id=' . $a['id'])) ?>"><?= in_array($st[2], ['pending', 'overdue'], true) ? 'Submit' : 'View' ?></a></td></tr>
  <?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php layout_end(); ?>
