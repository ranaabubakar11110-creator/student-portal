<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');
$examId = get_int('exam_id');

if (is_post()) {
    csrf_check();
    $action = post('action');
    if ($action === 'save') {
        $eid = post_int('exam_id');
        $sid = post_int('student_id');
        $m = str_replace(',', '.', post('marks'));
        $exam = fetch_one('SELECT * FROM exams WHERE id = ?', [$eid]);
        if (!$exam || !fetch_val('SELECT COUNT(*) FROM students WHERE id = ?', [$sid])) {
            flash('danger', 'Please choose a valid examination and student.');
        } elseif (!fetch_val("SELECT COUNT(*) FROM enrollments WHERE student_id = ? AND course_id = ? AND status <> 'dropped'", [$sid, $exam['course_id']])) {
            flash('danger', 'That student is not enrolled in the examination\'s course.');
        } elseif ($m === '' || !is_numeric($m) || (float) $m < 0 || (float) $m > (float) $exam['total_marks']) {
            flash('danger', 'Marks must be a number between 0 and ' . rtrim(rtrim(number_format((float) $exam['total_marks'], 2), '0'), '.') . '.');
        } else {
            $res = save_result($eid, $sid, (float) $m, post('remarks'));
            log_activity('result_save', 'Admin saved result (' . $res['grade'] . ') for exam #' . $eid);
            flash('success', 'Result saved — grade ' . $res['grade'] . '.');
        }
    } elseif ($action === 'delete') {
        q('DELETE FROM results WHERE id = ?', [post_int('id')]);
        log_activity('result_delete', 'Admin deleted a result');
        flash('success', 'Result deleted.');
    }
    redirect('admin/results.php' . ($examId ? '?exam_id=' . $examId : ''));
}

$sql = 'SELECT r.*, x.title AS exam_title, x.exam_type, x.total_marks, x.exam_date, c.code, s.student_no, u.full_name
        FROM results r JOIN exams x ON x.id = r.exam_id JOIN courses c ON c.id = x.course_id JOIN students s ON s.id = r.student_id JOIN users u ON u.id = s.user_id';
$params = [];
if ($examId) {
    $sql .= ' WHERE r.exam_id = ?';
    $params[] = $examId;
}
$rows = fetch_all($sql . ' ORDER BY x.exam_date DESC, c.code, u.full_name LIMIT 500', $params);
if (get_int('export') === 1) {
    csv_download('results.csv', ['student_no', 'student', 'course', 'exam', 'marks', 'total', 'percent', 'grade'], array_map(function ($r) {
        return [$r['student_no'], $r['full_name'], $r['code'], $r['exam_title'], $r['marks_obtained'], $r['total_marks'], round($r['marks_obtained'] / $r['total_marks'] * 100, 1), $r['grade']];
    }, $rows));
}
$exams = fetch_all("SELECT x.id, CONCAT(c.code, ' — ', x.title, ' (', DATE_FORMAT(x.exam_date, '%b %e, %Y'), ')') AS l FROM exams x JOIN courses c ON c.id = x.course_id ORDER BY x.exam_date DESC");
$students = fetch_all("SELECT s.id, CONCAT(u.full_name, ' (', s.student_no, ')') AS l FROM students s JOIN users u ON u.id = s.user_id ORDER BY u.full_name");
$fmt = function ($n) {
    return rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
};

layout_start('Exam Results', 'results');
page_header('Examination Results', count($rows) . ' results' . ($examId ? ' for the selected exam' : ''), '<a class="btn btn-light" href="' . e(url('admin/results.php?export=1' . ($examId ? '&exam_id=' . $examId : ''))) . '">' . icon('download', 16) . ' Export CSV</a><button class="btn" data-open-modal="resModal" data-new data-title="Add / update result">' . icon('plus', 16) . ' Add result</button>');
?>
<form class="filter-bar" method="get"><div class="form-group" style="max-width:420px"><label>Examination</label><select name="exam_id" data-autosubmit><?= options($exams, 'id', 'l', $examId ?: null, 'All examinations') ?></select></div></form>
<div class="card"><?php if (!$rows): ?><?= empty_state('No results found', '', 'award') ?><?php else: ?><div class="table-wrap"><table class="table" data-table="15"><thead><tr><th class="sortable">Student</th><th class="sortable">Course</th><th>Examination</th><th class="sortable">Marks</th><th class="sortable">%</th><th>Grade</th><th>Remarks</th><th class="text-right">Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): $pct = round($r['marks_obtained'] / $r['total_marks'] * 100, 1); $fill = ['exam_id' => $r['exam_id'], 'student_id' => $r['student_id'], 'marks' => $fmt($r['marks_obtained']), 'remarks' => $r['remarks']]; ?>
  <tr><td><strong><?= e($r['full_name']) ?></strong> <small class="text-muted"><?= e($r['student_no']) ?></small></td><td><?= e($r['code']) ?></td><td><?= e($r['exam_title']) ?> <?= badge(ucfirst($r['exam_type']), 'muted') ?></td><td data-sort="<?= (float) $r['marks_obtained'] ?>"><?= e($fmt($r['marks_obtained'])) ?> / <?= e($fmt($r['total_marks'])) ?></td><td><?= $pct ?>%</td><td><?= badge($r['grade'], grade_class($r['grade'])) ?></td><td><?= e($r['remarks'] ?: '—') ?></td>
    <td class="text-right"><div class="actions" style="justify-content:flex-end"><button class="btn btn-sm btn-light" data-open-modal="resModal" data-title="Edit result" data-fill="<?= json_attr($fill) ?>"><?= icon('edit', 14) ?></button>
      <form method="post" class="inline-form" data-confirm="Delete this result?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn btn-sm btn-light text-danger" type="submit"><?= icon('trash', 14) ?></button></form></div></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></div>

<?php modal_start('resModal', 'Add / update result', 'sm'); ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save">
  <div class="form-group"><label>Examination</label><select name="exam_id" required><?= options($exams, 'id', 'l', $examId ?: null, 'Select exam') ?></select></div>
  <div class="form-group"><label>Student</label><select name="student_id" required><?= options($students, 'id', 'l', null, 'Select student') ?></select></div>
  <div class="form-group"><label>Marks obtained</label><input type="number" name="marks" min="0" step="0.01" required></div>
  <div class="form-group"><label>Remarks</label><input type="text" name="remarks" maxlength="200"></div>
  <div class="form-actions"><button type="button" class="btn btn-light" data-close-modal>Cancel</button><button class="btn" type="submit">Save result</button></div>
</form>
<?php modal_end(); ?>
<?php layout_end(); ?>
