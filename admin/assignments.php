<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');
$courseId = get_int('course_id');

if (is_post()) {
    csrf_check();
    $action = post('action');
    $id = post_int('id');
    if ($action === 'save') {
        $due = str_replace('T', ' ', post('due_date'));
        $max = (float) post('max_marks', '20');
        if (mb_strlen(post('title')) < 3 || !strtotime($due) || $max <= 0 || $max > 1000) {
            flash('danger', 'Please provide a title, a valid deadline and maximum marks between 1 and 1000.');
        } else {
            q('UPDATE assignments SET title = ?, description = ?, max_marks = ?, due_date = ? WHERE id = ?', [post('title'), post('description') ?: null, $max, date('Y-m-d H:i:s', strtotime($due)), $id]);
            log_activity('assignment_update', 'Admin edited assignment #' . $id);
            flash('success', 'Assignment updated.');
        }
    } elseif ($action === 'delete') {
        $a = fetch_one('SELECT * FROM assignments WHERE id = ?', [$id]);
        if ($a) {
            foreach (fetch_all('SELECT file_path FROM assignment_submissions WHERE assignment_id = ?', [$id]) as $s) {
                delete_upload($s['file_path']);
            }
            delete_upload($a['attachment_path']);
            q('DELETE FROM assignments WHERE id = ?', [$id]);
            log_activity('assignment_delete', 'Admin deleted assignment ' . $a['title']);
            flash('success', 'Assignment and its submissions deleted.');
        }
    }
    redirect('admin/assignments.php' . ($courseId ? '?course_id=' . $courseId : ''));
}

$sql = "SELECT a.*, c.code, u.full_name AS teacher_name,
          (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id = a.id) AS subs,
          (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id = a.id AND s.marks IS NOT NULL) AS graded,
          (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status = 'enrolled') AS enrolled
        FROM assignments a JOIN courses c ON c.id = a.course_id LEFT JOIN teachers t ON t.id = c.teacher_id LEFT JOIN users u ON u.id = t.user_id";
$params = [];
if ($courseId) {
    $sql .= ' WHERE c.id = ?';
    $params[] = $courseId;
}
$rows = fetch_all($sql . ' ORDER BY a.due_date DESC', $params);
$courses = fetch_all("SELECT id, CONCAT(code, ' — ', title) AS l FROM courses ORDER BY code");

layout_start('Assignments', 'assignments');
page_header('Manage Assignments', count($rows) . ' assignments');
?>
<form class="filter-bar" method="get"><div class="form-group"><label>Course</label><select name="course_id" data-autosubmit><?= options($courses, 'id', 'l', $courseId ?: null, 'All courses') ?></select></div></form>
<div class="card"><?php if (!$rows): ?><?= empty_state('No assignments', '', 'clipboard') ?><?php else: ?><div class="table-wrap"><table class="table" data-table="12"><thead><tr><th class="sortable">Assignment</th><th class="sortable">Course</th><th>Teacher</th><th class="sortable">Deadline</th><th>Max</th><th class="sortable">Submissions</th><th>Graded</th><th class="text-right">Actions</th></tr></thead><tbody>
<?php foreach ($rows as $a): $fill = ['id' => $a['id'], 'title' => $a['title'], 'description' => $a['description'], 'max_marks' => (float) $a['max_marks'], 'due_date' => date('Y-m-d\TH:i', strtotime($a['due_date']))]; ?>
  <tr><td><strong><?= e($a['title']) ?></strong></td><td><?= e($a['code']) ?></td><td><?= e($a['teacher_name'] ?: '—') ?></td><td class="nowrap" data-sort="<?= e($a['due_date']) ?>"><?= e(fmt_datetime($a['due_date'])) ?></td><td><?= e(rtrim(rtrim(number_format((float) $a['max_marks'], 2), '0'), '.')) ?></td><td data-sort="<?= (int) $a['subs'] ?>"><?= (int) $a['subs'] ?>/<?= (int) $a['enrolled'] ?></td><td><?= (int) $a['graded'] ?></td>
    <td class="text-right"><div class="actions" style="justify-content:flex-end"><button class="btn btn-sm btn-light" data-open-modal="asgModal" data-title="Edit assignment" data-fill="<?= json_attr($fill) ?>"><?= icon('edit', 14) ?></button>
      <form method="post" class="inline-form" data-confirm="Delete this assignment and its <?= (int) $a['subs'] ?> submission(s)?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="btn btn-sm btn-light text-danger" type="submit"><?= icon('trash', 14) ?></button></form></div></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></div>

<?php modal_start('asgModal', 'Edit assignment'); ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="0">
  <div class="form-group"><label>Title</label><input type="text" name="title" required maxlength="180"></div>
  <div class="form-grid"><div class="form-group"><label>Deadline</label><input type="datetime-local" name="due_date" required></div><div class="form-group"><label>Maximum marks</label><input type="number" name="max_marks" min="1" max="1000" step="0.5" required></div></div>
  <div class="form-group"><label>Description</label><textarea name="description" rows="4"></textarea></div>
  <div class="form-actions"><button type="button" class="btn btn-light" data-close-modal>Cancel</button><button class="btn" type="submit">Save</button></div>
</form>
<?php modal_end(); ?>
<?php layout_end(); ?>
