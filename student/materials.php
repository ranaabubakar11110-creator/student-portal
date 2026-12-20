<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('student');
$stu = student_profile();
$sid = (int) $stu['id'];
$courseId = get_int('course_id');

$courses = fetch_all("SELECT c.id, CONCAT(c.code, ' — ', c.title) AS label FROM enrollments e JOIN courses c ON c.id = e.course_id WHERE e.student_id = ? AND e.status <> 'dropped' ORDER BY c.code", [$sid]);
$sql = "SELECT m.*, c.code, c.title AS course_title, u.full_name AS uploader FROM course_materials m JOIN courses c ON c.id = m.course_id
        JOIN enrollments e ON e.course_id = c.id AND e.student_id = ? AND e.status <> 'dropped' LEFT JOIN users u ON u.id = m.uploaded_by";
$params = [$sid];
if ($courseId) {
    $sql .= ' WHERE c.id = ?';
    $params[] = $courseId;
}
$materials = fetch_all($sql . ' ORDER BY m.created_at DESC', $params);
$rec = recommend_materials($sid, 4);

layout_start('Study Materials', 'materials');
page_header('Study Materials', 'Lecture notes, slides and resources shared by your instructors.');
?>
<?php if ($rec): ?>
<div class="card"><div class="card-head"><div><h3>Recommended for you</h3><span class="sub">Picked from your courses based on your grades and interests</span></div></div>
  <ul class="list"><?php foreach ($rec as $m): ?><li><?= file_badge($m['file_type']) ?><div class="grow"><span class="title"><?= e($m['title']) ?></span><span class="meta"><?= e($m['course_code']) ?> &middot; <?= e($m['why']) ?></span></div>
    <a class="btn btn-sm" href="<?= e(download_url('material', (int) $m['id'])) ?>"><?= icon('download', 14) ?> Download</a></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form class="filter-bar" method="get"><div class="form-group"><label>Filter by course</label><select name="course_id" data-autosubmit><?= options($courses, 'id', 'label', $courseId ?: null, 'All my courses') ?></select></div>
  <noscript><button class="btn" type="submit">Filter</button></noscript></form>

<div class="card"><?php if (!$materials): ?><?= empty_state('No study materials found', 'Your instructors have not uploaded anything for this selection yet.', 'download') ?><?php else: ?>
  <div class="table-wrap"><table class="table" data-table="10"><thead><tr><th>Type</th><th class="sortable">Title</th><th class="sortable">Course</th><th>Size</th><th class="sortable">Uploaded</th><th></th></tr></thead><tbody>
  <?php foreach ($materials as $m): ?><tr><td><?= file_badge($m['file_type']) ?></td><td><strong><?= e($m['title']) ?></strong><br><small class="text-muted"><?= e($m['description']) ?></small></td>
    <td><?= e($m['code']) ?><br><small class="text-muted"><?= e($m['course_title']) ?></small></td><td class="nowrap"><?= e(human_filesize($m['file_size'])) ?></td><td class="nowrap" data-sort="<?= e($m['created_at']) ?>"><?= e(fmt_date($m['created_at'])) ?></td>
    <td class="text-right nowrap"><?php if (strtolower($m['file_type']) === 'pdf'): ?><a class="btn btn-sm btn-light" target="_blank" href="<?= e(download_url('material', (int) $m['id'], true)) ?>"><?= icon('eye', 14) ?> View</a> <?php endif; ?>
      <a class="btn btn-sm" href="<?= e(download_url('material', (int) $m['id'])) ?>"><?= icon('download', 14) ?> Download</a></td></tr><?php endforeach; ?>
  </tbody></table></div><?php endif; ?></div>
<?php layout_end(); ?>
