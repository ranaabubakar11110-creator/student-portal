<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('student');
$stu = student_profile();
$sid = (int) $stu['id'];

if (is_post()) {
    csrf_check();
    [$ok, $msg] = enroll_student($sid, post_int('course_id'));
    flash($ok ? 'success' : 'danger', $msg);
    redirect('student/recommendations.php');
}
$recs = recommend_courses($sid, 9);
$mats = recommend_materials($sid, 6);

layout_start('Recommended Courses', 'recommendations');
page_header('Smart Course Recommendations', 'Suggestions generated from your interests, enrolled subjects, department and course popularity.', '<a class="btn btn-light" href="' . e(url('student/profile.php')) . '">' . icon('edit', 16) . ' Update interests</a>');
?>
<div class="card"><div class="card-body flex gap-2 items-center wrap"><div class="stat-icon bg-warning"><?= icon('star', 22) ?></div>
  <div><strong>Your interests:</strong> <?php $ints = tokens((string) $stu['interests']); if ($ints) { foreach (explode(',', (string) $stu['interests']) as $i) { if (trim($i) !== '') echo badge(trim($i), 'primary') . ' '; } } else { echo '<span class="text-muted">none added yet — add some in your profile for better recommendations.</span>'; } ?></div></div></div>

<?php if (!$recs): ?><div class="card"><?= empty_state('No recommendations right now', 'You are already enrolled in the most relevant courses or no open seats match your profile.', 'star') ?></div><?php else: ?>
<div class="grid grid-3">
  <?php foreach ($recs as $r): ?>
    <div class="course-card <?= course_color((int) $r['id']) ?>"><div class="course-banner"><span class="course-code"><?= e($r['code']) ?></span><span class="badge"><?= (int) $r['match'] ?>% match</span></div>
      <div class="course-body"><h4><?= e($r['title']) ?></h4><p class="small text-muted"><?= e(excerpt((string) $r['description'], 100)) ?></p>
        <div class="course-meta"><span><?= icon('briefcase', 14) ?> <?= e($r['department_code']) ?></span><span><?= icon('user', 14) ?> <?= e($r['teacher_name'] ?: 'TBA') ?></span><span><?= icon('award', 14) ?> <?= (int) $r['credits'] ?> cr</span></div>
        <strong class="small">Why we recommend this</strong><ul class="reasons"><?php foreach ($r['reasons'] as $why): ?><li><?= e($why) ?></li><?php endforeach; ?></ul></div>
      <div class="course-foot"><span class="small text-muted"><?= max(0, (int) $r['capacity'] - (int) $r['enrolled_count']) ?> seats left &middot; <?= e($r['semester_name']) ?></span>
        <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="course_id" value="<?= (int) $r['id'] ?>"><button class="btn btn-sm" type="submit">Enrol</button></form></div></div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="card mt-3"><div class="card-head"><div><h3>Suggested learning materials</h3><span class="sub">From your enrolled courses — chosen to strengthen weaker subjects and match your interests</span></div></div>
  <?php if (!$mats): ?><?= empty_state('Nothing to suggest yet', '', 'download') ?><?php else: ?><ul class="list"><?php foreach ($mats as $m): ?>
    <li><?= file_badge($m['file_type']) ?><div class="grow"><span class="title"><?= e($m['title']) ?></span><span class="meta"><?= e($m['course_code']) ?> &middot; <?= e($m['why']) ?></span></div><a class="btn btn-sm" href="<?= e(download_url('material', (int) $m['id'])) ?>"><?= icon('download', 14) ?> Download</a></li><?php endforeach; ?></ul><?php endif; ?></div>
<?php layout_end(); ?>
