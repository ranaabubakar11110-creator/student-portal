<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('student');
$stu = student_profile();
$sid = (int) $stu['id'];
$sum = student_summary($sid);

$bySem = [];
foreach ($sum['courses'] as $c) {
    $bySem[$c['semester_name']]['courses'][] = $c;
}
$detail = fetch_all(
    "SELECT r.*, x.title AS exam_title, x.exam_type, x.exam_date, x.total_marks, c.code, c.title AS course_title, s.name AS semester_name
     FROM results r JOIN exams x ON x.id = r.exam_id JOIN courses c ON c.id = x.course_id JOIN semesters s ON s.id = c.semester_id
     WHERE r.student_id = ? ORDER BY s.start_date DESC, c.code, x.exam_date",
    [$sid]
);
foreach ($detail as $d) {
    $bySem[$d['semester_name']]['results'][] = $d;
}
$fmt = function ($n) {
    return rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
};

layout_start('Results & Grades', 'results');
page_header('Results & Grades', 'Official examination results and course grades.', '<button class="btn btn-light" data-print>' . icon('printer', 16) . ' Print transcript</button>');
?>
<div class="grid grid-4 mb-2">
  <?= stat_card('Cumulative GPA', fmt_num($sum['gpa'], 2), 'award', 'purple', 'out of 4.00') ?>
  <?= stat_card('Average score', $sum['avg_pct'] !== null ? $sum['avg_pct'] . '%' : '—', 'trending', 'primary', 'across graded courses') ?>
  <?= stat_card('Credits earned', $sum['credits_earned'], 'check', 'success', $sum['credits_in_progress'] . ' in progress') ?>
  <?= stat_card('Standing', $sum['standing'], 'star', 'warning') ?>
</div>
<?php if (!$bySem): ?><div class="card"><?= empty_state('No results published yet', 'Results will appear here once your instructors publish them.', 'award') ?></div><?php endif; ?>
<?php foreach ($bySem as $semName => $block): ?>
  <div class="card"><div class="card-head"><div><h3><?= e($semName) ?></h3><span class="sub">Semester GPA: <strong><?= isset($sum['sem_gpa'][$semName]) ? number_format($sum['sem_gpa'][$semName], 2) : '—' ?></strong></span></div></div>
    <?php if (!empty($block['courses'])): ?><div class="table-wrap"><table class="table"><thead><tr><th>Course</th><th>Credits</th><th>Assignments</th><th>Exams</th><th>Overall</th><th>Grade</th><th>Points</th></tr></thead><tbody>
      <?php foreach ($block['courses'] as $c): ?><tr><td><strong><?= e($c['code']) ?></strong><br><small class="text-muted"><?= e($c['title']) ?></small></td><td><?= (int) $c['credits'] ?></td>
        <td><?= $c['assign_pct'] !== null ? round($c['assign_pct'], 1) . '%' : '—' ?></td><td><?= $c['exam_pct'] !== null ? round($c['exam_pct'], 1) . '%' : '—' ?></td><td><strong><?= $c['overall'] !== null ? $c['overall'] . '%' : '—' ?></strong></td>
        <td><?= $c['letter'] ? badge($c['letter'], grade_class($c['letter'])) : '<span class="text-muted">In progress</span>' ?></td><td><?= $c['gp'] !== null ? number_format($c['gp'], 1) : '—' ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
    <?php if (!empty($block['results'])): ?><div style="border-top:1px solid var(--border);padding:14px 22px;background:#fafbfe"><strong class="small">Examination results</strong></div><div class="table-wrap"><table class="table"><thead><tr><th>Course</th><th>Examination</th><th>Date</th><th>Marks</th><th>%</th><th>Grade</th><th>Remarks</th></tr></thead><tbody>
      <?php foreach ($block['results'] as $r): $p = $r['total_marks'] > 0 ? round($r['marks_obtained'] / $r['total_marks'] * 100, 1) : 0; ?><tr><td><strong><?= e($r['code']) ?></strong></td><td><?= e($r['exam_title']) ?> <?= badge(ucfirst($r['exam_type']), 'muted') ?></td><td><?= e(fmt_date($r['exam_date'])) ?></td>
        <td><?= e($fmt($r['marks_obtained'])) ?> / <?= e($fmt($r['total_marks'])) ?></td><td><?= $p ?>%</td><td><?= badge($r['grade'], grade_class($r['grade'])) ?></td><td><?= e($r['remarks'] ?: '—') ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
  </div>
<?php endforeach; ?>
<div class="card"><div class="card-head"><h3>Grading scale</h3></div><div class="card-body"><?php foreach (grade_scale() as $g): ?><span class="badge badge-<?= grade_class($g[1]) ?>" style="margin:0 6px 6px 0"><?= e($g[1]) ?> &middot; <?= $g[0] ?>%+ &middot; <?= number_format($g[2], 1) ?></span><?php endforeach; ?></div></div>
<?php layout_end(); ?>
