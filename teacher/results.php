<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('teacher');
$tp = teacher_profile();
$tid = (int) $tp['id'];
$examId = get_int('exam_id') ?: post_int('exam_id');

$exam = null;
if ($examId) {
    $exam = fetch_one('SELECT x.*, c.code, c.title AS course_title FROM exams x JOIN courses c ON c.id = x.course_id WHERE x.id = ? AND c.teacher_id = ?', [$examId, $tid]);
    if (!$exam) {
        $examId = 0;
    }
}
$fmt = function ($n) {
    return rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
};

if ($exam && get_int('template') === 1) {
    $rows = fetch_all("SELECT s.student_no, u.full_name, r.marks_obtained, r.remarks FROM enrollments e JOIN students s ON s.id = e.student_id JOIN users u ON u.id = s.user_id LEFT JOIN results r ON r.exam_id = ? AND r.student_id = s.id WHERE e.course_id = ? AND e.status = 'enrolled' ORDER BY u.full_name", [$examId, $exam['course_id']]);
    csv_download('results_' . strtolower($exam['code']) . '.csv', ['student_no', 'marks', 'remarks', 'student_name'], array_map(function ($r) {
        return [$r['student_no'], $r['marks_obtained'], $r['remarks'], $r['full_name']];
    }, $rows));
}

if (is_post() && $exam) {
    csrf_check();
    $roster = fetch_all("SELECT s.id AS sid, s.student_no FROM enrollments e JOIN students s ON s.id = e.student_id WHERE e.course_id = ? AND e.status = 'enrolled'", [$exam['course_id']]);
    $saved = 0;
    if (post('action') === 'save') {
        $marks = $_POST['marks'] ?? [];
        $remarks = $_POST['remarks'] ?? [];
        foreach ($roster as $r) {
            $m = is_array($marks) && isset($marks[$r['sid']]) ? str_replace(',', '.', trim((string) $marks[$r['sid']])) : '';
            if ($m === '' || !is_numeric($m) || (float) $m < 0) {
                continue;
            }
            $rm = is_array($remarks) && isset($remarks[$r['sid']]) ? mb_substr(trim((string) $remarks[$r['sid']]), 0, 200) : '';
            save_result($examId, (int) $r['sid'], (float) $m, $rm);
            $saved++;
        }
        flash('success', 'Results saved for ' . $saved . ' student' . ($saved === 1 ? '' : 's') . '.');
    } elseif (post('action') === 'csv') {
        $f = $_FILES['csvfile'] ?? null;
        if (!$f || (int) $f['error'] !== UPLOAD_ERR_OK) {
            flash('danger', 'Please choose a CSV file to upload.');
        } elseif (!in_array(strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION)), ['csv', 'txt'], true) || $f['size'] > 1048576) {
            flash('danger', 'Please upload a .csv file smaller than 1 MB.');
        } else {
            $map = [];
            foreach ($roster as $r) {
                $map[strtolower($r['student_no'])] = (int) $r['sid'];
            }
            $h = fopen($f['tmp_name'], 'r');
            $skipped = [];
            $line = 0;
            while (($row = fgetcsv($h)) !== false) {
                $line++;
                if (!$row || count($row) < 2) {
                    continue;
                }
                $no = strtolower(trim(ltrim((string) $row[0], "\xEF\xBB\xBF")));
                if ($line === 1 && !isset($map[$no]) && !is_numeric(str_replace(',', '.', trim((string) $row[1])))) {
                    continue; // header row
                }
                $m = str_replace(',', '.', trim((string) $row[1]));
                if (!isset($map[$no]) || $m === '' || !is_numeric($m) || (float) $m < 0) {
                    $skipped[] = $row[0];
                    continue;
                }
                save_result($examId, $map[$no], (float) $m, mb_substr(trim((string) ($row[2] ?? '')), 0, 200));
                $saved++;
            }
            fclose($h);
            flash($saved ? 'success' : 'warning', 'Imported ' . $saved . ' result' . ($saved === 1 ? '' : 's') . ' from CSV.' . ($skipped ? ' Skipped ' . count($skipped) . ' row(s): ' . implode(', ', array_slice($skipped, 0, 6)) . '.' : ''));
        }
    }
    log_activity('results', 'Uploaded results for ' . $exam['code'] . ' — ' . $exam['title']);
    redirect('teacher/results.php?exam_id=' . $examId);
}

$exams = fetch_all("SELECT x.id, CONCAT(c.code, ' — ', x.title, ' (', DATE_FORMAT(x.exam_date, '%b %e, %Y'), ')') AS l FROM exams x JOIN courses c ON c.id = x.course_id WHERE c.teacher_id = ? ORDER BY x.exam_date DESC", [$tid]);
$roster = [];
$stats = null;
if ($exam) {
    $roster = fetch_all(
        "SELECT s.id AS sid, s.student_no, u.full_name, r.marks_obtained, r.grade, r.remarks FROM enrollments e JOIN students s ON s.id = e.student_id JOIN users u ON u.id = s.user_id
         LEFT JOIN results r ON r.exam_id = ? AND r.student_id = s.id WHERE e.course_id = ? AND e.status = 'enrolled' ORDER BY u.full_name",
        [$examId, $exam['course_id']]
    );
    $graded = array_filter($roster, function ($r) {
        return $r['marks_obtained'] !== null;
    });
    if ($graded) {
        $vals = array_map(function ($r) use ($exam) {
            return (float) $r['marks_obtained'] / (float) $exam['total_marks'] * 100;
        }, $graded);
        $stats = ['n' => count($graded), 'avg' => round(array_sum($vals) / count($vals), 1), 'max' => round(max($vals), 1), 'min' => round(min($vals), 1)];
    }
}

layout_start('Upload Results', 'results');
page_header('Examination Results', $exam ? $exam['code'] . ' — ' . $exam['title'] . ' · total marks ' . $fmt($exam['total_marks']) : 'Enter marks manually or import them from a CSV file.');
?>
<form class="filter-bar" method="get"><div class="form-group" style="max-width:420px"><label>Examination</label><select name="exam_id" data-autosubmit><?= options($exams, 'id', 'l', $examId ?: null, 'Select an examination') ?></select></div></form>
<?php if (!$exam): ?><div class="card"><?= empty_state('Select an examination', 'Choose an exam above to enter or import results.', 'award') ?></div><?php else: ?>
<?php if ($stats): ?><div class="grid grid-4 mb-2"><?= stat_card('Results entered', $stats['n'] . '/' . count($roster), 'check', 'primary') ?><?= stat_card('Class average', $stats['avg'] . '%', 'chart', 'success') ?><?= stat_card('Highest', $stats['max'] . '%', 'trending', 'purple') ?><?= stat_card('Lowest', $stats['min'] . '%', 'alert', 'warning') ?></div><?php endif; ?>

<div class="grid grid-main">
  <form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="exam_id" value="<?= $examId ?>">
    <div class="card-head"><h3>Enter marks</h3><span class="sub">Grades are calculated automatically. Students are notified when results change.</span></div>
    <?php if (!$roster): ?><?= empty_state('No students enrolled', '', 'users') ?><?php else: ?><div class="table-wrap"><table class="table"><thead><tr><th>Student</th><th style="width:150px">Marks / <?= e($fmt($exam['total_marks'])) ?></th><th>%</th><th>Grade</th><th>Remarks</th></tr></thead><tbody>
    <?php foreach ($roster as $r): ?><tr><td><strong><?= e($r['full_name']) ?></strong><br><small class="text-muted"><?= e($r['student_no']) ?></small></td>
      <td><input type="number" name="marks[<?= (int) $r['sid'] ?>]" value="<?= $r['marks_obtained'] !== null ? e($fmt($r['marks_obtained'])) : '' ?>" min="0" max="<?= e($exam['total_marks']) ?>" step="0.01" data-total="<?= e($exam['total_marks']) ?>" class="mark-in"></td>
      <td><span class="pct-out"><?= $r['marks_obtained'] !== null ? round($r['marks_obtained'] / $exam['total_marks'] * 100, 1) . '%' : '—' ?></span></td><td><?= $r['grade'] ? badge($r['grade'], grade_class($r['grade'])) : '—' ?></td>
      <td><input type="text" name="remarks[<?= (int) $r['sid'] ?>]" value="<?= e($r['remarks']) ?>" maxlength="200" placeholder="Optional"></td></tr><?php endforeach; ?></tbody></table></div>
    <div class="card-body" style="border-top:1px solid var(--border)"><div class="form-actions" style="margin:0"><button class="btn" type="submit"><?= icon('check', 16) ?> Save &amp; publish results</button></div></div><?php endif; ?>
  </form>

  <div>
    <form method="post" enctype="multipart/form-data" class="card"><?= csrf_field() ?><input type="hidden" name="action" value="csv"><input type="hidden" name="exam_id" value="<?= $examId ?>">
      <div class="card-head"><h3>Import from CSV</h3></div><div class="card-body">
        <p class="small text-muted">Columns: <code>student_no, marks, remarks</code>. Download the template to get your class list pre-filled.</p>
        <div class="form-group"><input type="file" name="csvfile" accept=".csv,.txt" required></div>
        <div class="flex gap-1 wrap"><button class="btn btn-sm" type="submit"><?= icon('upload', 14) ?> Import CSV</button><a class="btn btn-sm btn-light" href="<?= e(url('teacher/results.php?exam_id=' . $examId . '&template=1')) ?>"><?= icon('download', 14) ?> Template</a></div></div></form>
    <div class="card"><div class="card-head"><h3>Grading scale</h3></div><div class="card-body"><?php foreach (grade_scale() as $g): ?><span class="badge badge-<?= grade_class($g[1]) ?>" style="margin:0 6px 6px 0"><?= e($g[1]) ?> · <?= $g[0] ?>%+</span><?php endforeach; ?></div></div>
  </div>
</div>
<script>
document.querySelectorAll('.mark-in').forEach(function (i) {
  i.addEventListener('input', function () {
    var t = parseFloat(i.dataset.total), v = parseFloat(i.value), out = i.closest('tr').querySelector('.pct-out');
    out.textContent = isNaN(v) ? '—' : (Math.round(v / t * 1000) / 10) + '%';
  });
});
</script>
<?php endif; ?>
<?php layout_end(); ?>
