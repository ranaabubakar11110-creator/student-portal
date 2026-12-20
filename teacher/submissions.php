<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('teacher');
$tp = teacher_profile();
$tid = (int) $tp['id'];
$aid = get_int('assignment_id');
$status = get_str('status', 'all');
if (!in_array($status, ['all', 'pending', 'graded'], true)) {
    $status = 'all';
}

if (is_post()) {
    csrf_check();
    if (post('action') === 'grade') {
        $sub = fetch_one(
            'SELECT sub.*, a.max_marks, a.title, a.id AS aid, c.code, s.user_id AS student_user FROM assignment_submissions sub
             JOIN assignments a ON a.id = sub.assignment_id JOIN courses c ON c.id = a.course_id JOIN students s ON s.id = sub.student_id
             WHERE sub.id = ? AND c.teacher_id = ?',
            [post_int('id'), $tid]
        );
        $raw = str_replace(',', '.', post('marks'));
        if (!$sub) {
            flash('danger', 'Submission not found.');
        } elseif ($raw === '' || !is_numeric($raw) || (float) $raw < 0 || (float) $raw > (float) $sub['max_marks']) {
            flash('danger', 'Marks must be a number between 0 and ' . rtrim(rtrim(number_format((float) $sub['max_marks'], 2), '0'), '.') . '.');
        } else {
            q('UPDATE assignment_submissions SET marks = ?, feedback = ?, graded_at = NOW(), graded_by = ? WHERE id = ?', [(float) $raw, mb_substr(post('feedback'), 0, 3000) ?: null, $user['id'], $sub['id']]);
            notify((int) $sub['student_user'], 'Assignment graded: ' . $sub['title'], $sub['code'] . ' — you received ' . rtrim(rtrim(number_format((float) $raw, 2), '0'), '.') . '/' . rtrim(rtrim(number_format((float) $sub['max_marks'], 2), '0'), '.') . '. Open to read feedback.', 'student/assignment.php?id=' . $sub['aid']);
            log_activity('grade', 'Graded ' . $sub['title'] . ' (' . $sub['code'] . ')');
            flash('success', 'Grade and feedback saved. The student has been notified.');
        }
    }
    redirect('teacher/submissions.php?assignment_id=' . $aid . '&status=' . $status);
}

$assignments = fetch_all('SELECT a.id, CONCAT(c.code, \' — \', a.title) AS l FROM assignments a JOIN courses c ON c.id = a.course_id WHERE c.teacher_id = ? ORDER BY c.code, a.due_date DESC', [$tid]);
$selected = null;
if ($aid) {
    $selected = fetch_one('SELECT a.*, c.code, c.title AS course_title FROM assignments a JOIN courses c ON c.id = a.course_id WHERE a.id = ? AND c.teacher_id = ?', [$aid, $tid]);
    if (!$selected) {
        $aid = 0;
    }
}
$sql = "SELECT sub.*, a.title, a.max_marks, a.due_date, c.code, s.student_no, u.full_name, u.email
        FROM assignment_submissions sub JOIN assignments a ON a.id = sub.assignment_id JOIN courses c ON c.id = a.course_id
        JOIN students s ON s.id = sub.student_id JOIN users u ON u.id = s.user_id WHERE c.teacher_id = ?";
$params = [$tid];
if ($aid) {
    $sql .= ' AND a.id = ?';
    $params[] = $aid;
}
if ($status === 'pending') {
    $sql .= ' AND sub.marks IS NULL';
} elseif ($status === 'graded') {
    $sql .= ' AND sub.marks IS NOT NULL';
}
$rows = fetch_all($sql . ' ORDER BY (sub.marks IS NULL) DESC, sub.submitted_at DESC', $params);
$missing = [];
if ($selected) {
    $missing = fetch_all(
        "SELECT s.student_no, u.full_name, u.email FROM enrollments e JOIN students s ON s.id = e.student_id JOIN users u ON u.id = s.user_id
         WHERE e.course_id = ? AND e.status = 'enrolled' AND s.id NOT IN (SELECT student_id FROM assignment_submissions WHERE assignment_id = ?) ORDER BY u.full_name",
        [$selected['course_id'], $aid]
    );
}
$fmt = function ($n) {
    return rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
};

layout_start('Review & Grade', 'submissions');
page_header('Review & Grade Submissions', $selected ? $selected['code'] . ' — ' . $selected['title'] . ' (due ' . fmt_datetime($selected['due_date']) . ')' : 'Review student work, award marks and write feedback.');
?>
<form class="filter-bar" method="get">
  <div class="form-group"><label>Assignment</label><select name="assignment_id" data-autosubmit><?= options($assignments, 'id', 'l', $aid ?: null, 'All assignments') ?></select></div>
  <div class="form-group"><label>Status</label><select name="status" data-autosubmit><?php foreach (['all' => 'All submissions', 'pending' => 'Awaiting grading', 'graded' => 'Graded'] as $k => $l): ?><option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
</form>
<div class="card"><?php if (!$rows): ?><?= empty_state('No submissions found', 'Try changing the filters.', 'clipboard') ?><?php else: ?>
<div class="table-wrap"><table class="table" data-table="10"><thead><tr><th class="sortable">Student</th><th class="sortable">Assignment</th><th class="sortable">Submitted</th><th>File</th><th class="sortable">Marks</th><th class="text-right"></th></tr></thead><tbody>
<?php foreach ($rows as $r): $fill = ['id' => $r['id'], 'student_label' => $r['full_name'] . ' (' . $r['student_no'] . ')', 'assignment_label' => $r['code'] . ' — ' . $r['title'], 'max_label' => $fmt($r['max_marks']), 'marks' => $r['marks'] !== null ? $fmt($r['marks']) : '', 'feedback' => $r['feedback'], 'comments' => $r['comments']]; ?>
  <tr><td><strong><?= e($r['full_name']) ?></strong><br><small class="text-muted"><?= e($r['student_no']) ?></small></td><td><?= e($r['code']) ?> · <?= e($r['title']) ?></td>
    <td class="nowrap" data-sort="<?= e($r['submitted_at']) ?>"><?= e(fmt_datetime($r['submitted_at'])) ?><?= $r['is_late'] ? '<br>' . badge('Late', 'danger') : '' ?></td>
    <td><a class="btn btn-sm btn-light" href="<?= e(download_url('submission', (int) $r['id'])) ?>" title="<?= e($r['original_name']) ?>"><?= icon('download', 14) ?> <?= e(strtoupper(pathinfo($r['original_name'], PATHINFO_EXTENSION))) ?></a></td>
    <td data-sort="<?= $r['marks'] !== null ? (float) $r['marks'] : -1 ?>"><?= $r['marks'] !== null ? '<strong>' . e($fmt($r['marks'])) . '</strong> / ' . e($fmt($r['max_marks'])) : badge('Not graded', 'warning') ?></td>
    <td class="text-right"><button class="btn btn-sm <?= $r['marks'] !== null ? 'btn-light' : '' ?>" data-open-modal="gradeModal" data-title="<?= $r['marks'] !== null ? 'Update grade' : 'Grade submission' ?>" data-fill="<?= json_attr($fill) ?>"><?= $r['marks'] !== null ? 'Edit grade' : 'Grade' ?></button></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></div>

<?php if ($selected && $missing): ?>
<div class="card"><div class="card-head"><h3>Not yet submitted</h3><span class="sub"><?= count($missing) ?> student<?= count($missing) === 1 ? '' : 's' ?></span></div><div class="table-wrap"><table class="table"><thead><tr><th>Student</th><th>ID</th><th>E-mail</th></tr></thead><tbody>
  <?php foreach ($missing as $m): ?><tr><td><?= e($m['full_name']) ?></td><td><?= e($m['student_no']) ?></td><td><?= e($m['email']) ?></td></tr><?php endforeach; ?></tbody></table></div></div>
<?php endif; ?>

<?php modal_start('gradeModal', 'Grade submission'); ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="grade"><input type="hidden" name="id" value="0">
  <div class="form-grid"><div class="form-group"><label>Student</label><input type="text" name="student_label" readonly></div><div class="form-group"><label>Assignment</label><input type="text" name="assignment_label" readonly></div></div>
  <div class="form-group"><label>Student's note</label><textarea name="comments" rows="2" readonly placeholder="—"></textarea></div>
  <div class="form-grid"><div class="form-group"><label>Marks awarded <span class="req">*</span></label><input type="number" name="marks" step="0.01" min="0" required></div><div class="form-group"><label>Out of</label><input type="text" name="max_label" readonly></div></div>
  <div class="form-group"><label>Feedback for the student</label><textarea name="feedback" rows="4" maxlength="3000" placeholder="Write constructive feedback..."></textarea></div>
  <div class="form-actions"><button type="button" class="btn btn-light" data-close-modal>Cancel</button><button class="btn" type="submit">Save grade</button></div>
</form>
<?php modal_end(); ?>
<?php layout_end(); ?>
