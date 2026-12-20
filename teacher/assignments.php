<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('teacher');
$tp = teacher_profile();
$tid = (int) $tp['id'];
$courseId = get_int('course_id');
$courses = teacher_courses($tid);
$myIds = array_map('intval', array_column($courses, 'id'));

if (is_post()) {
    csrf_check();
    $action = post('action');
    if ($action === 'save') {
        $id = post_int('id');
        $cid = post_int('course_id');
        $title = post('title');
        $due = str_replace('T', ' ', post('due_date'));
        $max = (float) post('max_marks', '100');
        $err = [];
        if (!in_array($cid, $myIds, true)) {
            $err[] = 'Please choose one of your courses.';
        }
        if (mb_strlen($title) < 3) {
            $err[] = 'Please enter an assignment title.';
        }
        if (!strtotime($due)) {
            $err[] = 'Please set a valid deadline.';
        }
        if ($max <= 0 || $max > 1000) {
            $err[] = 'Maximum marks must be between 1 and 1000.';
        }
        $existing = $id ? fetch_one('SELECT a.* FROM assignments a JOIN courses c ON c.id = a.course_id WHERE a.id = ? AND c.teacher_id = ?', [$id, $tid]) : null;
        if ($id && !$existing) {
            $err[] = 'Assignment not found.';
        }
        $att = save_upload('attachment', 'assignments', ALLOWED_DOC_EXT);
        if (!$att['ok'] && empty($att['none'])) {
            $err[] = $att['error'];
        }
        if ($err) {
            if ($att['ok']) {
                delete_upload($att['path']);
            }
            flash('danger', implode(' ', $err));
            redirect('teacher/assignments.php');
        }
        $due = date('Y-m-d H:i:s', strtotime($due));
        $desc = post('description') ?: null;
        if ($existing) {
            $path = $existing['attachment_path'];
            $name = $existing['attachment_name'];
            if ($att['ok']) {
                delete_upload($path);
                $path = $att['path'];
                $name = $att['name'];
            }
            q('UPDATE assignments SET course_id=?, title=?, description=?, max_marks=?, due_date=?, attachment_path=?, attachment_name=? WHERE id=?', [$cid, $title, $desc, $max, $due, $path, $name, $id]);
            log_activity('assignment_update', 'Updated assignment ' . $title);
            flash('success', 'Assignment updated.');
        } else {
            q('INSERT INTO assignments (course_id, title, description, max_marks, due_date, attachment_path, attachment_name, created_by) VALUES (?,?,?,?,?,?,?,?)',
                [$cid, $title, $desc, $max, $due, $att['ok'] ? $att['path'] : null, $att['ok'] ? $att['name'] : null, $user['id']]);
            $newId = last_id();
            $c = fetch_one('SELECT code FROM courses WHERE id = ?', [$cid]);
            $n = notify_course_students($cid, 'New assignment: ' . $title, $c['code'] . ' — due ' . fmt_datetime($due) . '.', 'student/assignment.php?id=' . $newId);
            log_activity('assignment_create', 'Created assignment ' . $title . ' (' . $c['code'] . ')');
            flash('success', 'Assignment published. ' . $n . ' student' . ($n === 1 ? '' : 's') . ' notified.');
        }
    } elseif ($action === 'delete') {
        $a = fetch_one('SELECT a.* FROM assignments a JOIN courses c ON c.id = a.course_id WHERE a.id = ? AND c.teacher_id = ?', [post_int('id'), $tid]);
        if ($a) {
            foreach (fetch_all('SELECT file_path FROM assignment_submissions WHERE assignment_id = ?', [$a['id']]) as $s) {
                delete_upload($s['file_path']);
            }
            delete_upload($a['attachment_path']);
            q('DELETE FROM assignments WHERE id = ?', [$a['id']]);
            log_activity('assignment_delete', 'Deleted assignment ' . $a['title']);
            flash('success', 'Assignment and its submissions were deleted.');
        }
    }
    redirect('teacher/assignments.php' . ($courseId ? '?course_id=' . $courseId : ''));
}

$sql = "SELECT a.*, c.code, c.title AS course_title,
          (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id = a.id) AS subs,
          (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id = a.id AND s.marks IS NOT NULL) AS graded,
          (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status = 'enrolled') AS enrolled
        FROM assignments a JOIN courses c ON c.id = a.course_id WHERE c.teacher_id = ?";
$params = [$tid];
if ($courseId && in_array($courseId, $myIds, true)) {
    $sql .= ' AND c.id = ?';
    $params[] = $courseId;
}
$rows = fetch_all($sql . ' ORDER BY a.due_date DESC', $params);
$opts = array_map(function ($c) {
    return ['id' => $c['id'], 'l' => $c['code'] . ' — ' . $c['title']];
}, $courses);

layout_start('Assignments', 'assignments');
page_header('Assignments', 'Create assignments, set deadlines and track student submissions.', '<button class="btn" data-open-modal="asgModal" data-new data-title="Create assignment">' . icon('plus', 16) . ' New assignment</button>');
?>
<form class="filter-bar" method="get"><div class="form-group"><label>Course</label><select name="course_id" data-autosubmit><?= options($opts, 'id', 'l', $courseId ?: null, 'All my courses') ?></select></div></form>
<div class="card"><?php if (!$rows): ?><?= empty_state('No assignments yet', 'Click "New assignment" to publish one.', 'clipboard') ?><?php else: ?>
<div class="table-wrap"><table class="table" data-table="10"><thead><tr><th class="sortable">Assignment</th><th class="sortable">Course</th><th class="sortable">Deadline</th><th>Marks</th><th class="sortable">Submissions</th><th>Graded</th><th class="text-right">Actions</th></tr></thead><tbody>
<?php foreach ($rows as $a): $past = strtotime($a['due_date']) < time();
    $fill = ['id' => $a['id'], 'course_id' => $a['course_id'], 'title' => $a['title'], 'description' => $a['description'], 'max_marks' => (float) $a['max_marks'], 'due_date' => date('Y-m-d\TH:i', strtotime($a['due_date']))]; ?>
  <tr><td><strong><?= e($a['title']) ?></strong><?php if ($a['attachment_name']): ?><br><small class="text-muted"><?= icon('file', 12) ?> <?= e($a['attachment_name']) ?></small><?php endif; ?></td><td><?= e($a['code']) ?></td>
    <td class="nowrap" data-sort="<?= e($a['due_date']) ?>"><?= e(fmt_datetime($a['due_date'])) ?><br><?= $past ? badge('Closed', 'muted') : badge('Open', 'success') ?></td><td><?= e(rtrim(rtrim(number_format((float) $a['max_marks'], 2), '0'), '.')) ?></td>
    <td data-sort="<?= (int) $a['subs'] ?>"><?= (int) $a['subs'] ?> / <?= (int) $a['enrolled'] ?></td><td><?= (int) $a['graded'] ?> / <?= (int) $a['subs'] ?></td>
    <td class="text-right"><div class="actions" style="justify-content:flex-end"><a class="btn btn-sm" href="<?= e(url('teacher/submissions.php?assignment_id=' . $a['id'])) ?>">Submissions</a>
      <button class="btn btn-sm btn-light" data-open-modal="asgModal" data-title="Edit assignment" data-fill="<?= json_attr($fill) ?>"><?= icon('edit', 14) ?></button>
      <form method="post" class="inline-form" data-confirm="Delete this assignment and all <?= (int) $a['subs'] ?> submission(s)?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="btn btn-sm btn-light text-danger" type="submit"><?= icon('trash', 14) ?></button></form></div></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></div>

<?php modal_start('asgModal', 'Create assignment', 'lg'); ?>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="0">
  <div class="form-grid">
    <div class="form-group full"><label>Course <span class="req">*</span></label><select name="course_id" required><?= options($opts, 'id', 'l', $courseId ?: null, 'Select course') ?></select></div>
    <div class="form-group full"><label>Title <span class="req">*</span></label><input type="text" name="title" required maxlength="180"></div>
    <div class="form-group"><label>Deadline <span class="req">*</span></label><input type="datetime-local" name="due_date" required value="<?= e(date('Y-m-d\TH:i', strtotime('+7 days 23:59'))) ?>"></div>
    <div class="form-group"><label>Maximum marks <span class="req">*</span></label><input type="number" name="max_marks" min="1" max="1000" step="0.5" value="20" required></div>
    <div class="form-group full"><label>Instructions</label><textarea name="description" rows="4" placeholder="Describe the task, requirements and marking criteria..."></textarea></div>
    <div class="form-group full"><label>Attachment (optional)</label><input type="file" name="attachment" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.zip,.rar,.csv,.png,.jpg,.jpeg"><div class="hint">Assignment brief, dataset or template for students. When editing, a new file replaces the old one.</div></div>
  </div>
  <div class="form-actions"><button type="button" class="btn btn-light" data-close-modal>Cancel</button><button class="btn" type="submit">Save assignment</button></div>
</form>
<?php modal_end(); ?>
<?php layout_end(); ?>
