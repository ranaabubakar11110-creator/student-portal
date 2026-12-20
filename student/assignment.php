<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('student');
$stu = student_profile();
$sid = (int) $stu['id'];
$aid = get_int('id');

$a = fetch_one(
    "SELECT a.*, c.code, c.title AS course_title FROM assignments a JOIN courses c ON c.id = a.course_id
     JOIN enrollments e ON e.course_id = c.id AND e.student_id = ? AND e.status IN ('enrolled','completed') WHERE a.id = ?",
    [$sid, $aid]
);
if (!$a) {
    flash('danger', 'Assignment not found.');
    redirect('student/assignments.php');
}
$sub = fetch_one('SELECT * FROM assignment_submissions WHERE assignment_id = ? AND student_id = ?', [$aid, $sid]);

if (is_post()) {
    csrf_check();
    $back = 'student/assignment.php?id=' . $aid;
    if ($sub && $sub['marks'] !== null) {
        flash('danger', 'This submission has already been graded and can no longer be changed.');
        redirect($back);
    }
    $late = strtotime($a['due_date']) < time();
    if ($late && !ALLOW_LATE_SUBMISSIONS) {
        flash('danger', 'The deadline has passed. Submissions are closed.');
        redirect($back);
    }
    $up = save_upload('submission', 'submissions', ALLOWED_DOC_EXT);
    if (!$up['ok']) {
        flash('danger', $up['error']);
        redirect($back);
    }
    $comments = mb_substr(post('comments'), 0, 2000);
    if ($sub) {
        delete_upload($sub['file_path']);
        q('UPDATE assignment_submissions SET file_path = ?, original_name = ?, comments = ?, submitted_at = NOW(), is_late = ? WHERE id = ?', [$up['path'], $up['name'], $comments ?: null, $late ? 1 : 0, $sub['id']]);
    } else {
        q('INSERT INTO assignment_submissions (assignment_id, student_id, file_path, original_name, comments, submitted_at, is_late) VALUES (?,?,?,?,?,NOW(),?)', [$aid, $sid, $up['path'], $up['name'], $comments ?: null, $late ? 1 : 0]);
    }
    $tu = (int) fetch_val('SELECT t.user_id FROM courses c JOIN teachers t ON t.id = c.teacher_id WHERE c.id = ?', [$a['course_id']]);
    if ($tu) {
        notify($tu, 'New submission: ' . $a['title'], $user['full_name'] . ' submitted ' . $a['title'] . ' (' . $a['code'] . ')' . ($late ? ' — late' : '') . '.', 'teacher/submissions.php?assignment_id=' . $aid);
    }
    log_activity('submission', 'Submitted ' . $a['title'] . ' (' . $a['code'] . ')');
    flash('success', $late ? 'Your assignment was submitted (marked as late).' : 'Your assignment has been submitted successfully.');
    redirect($back);
}

$late = strtotime($a['due_date']) < time();
$canSubmit = !($sub && $sub['marks'] !== null) && (!$late || ALLOW_LATE_SUBMISSIONS);
$fmt = function ($n) {
    return rtrim(rtrim(number_format((float) $n, 2), '0'), '.');
};

layout_start('Assignment', 'assignments');
page_header($a['title'], $a['code'] . ' — ' . $a['course_title'], '<a class="btn btn-light" href="' . e(url('student/assignments.php')) . '">&larr; All assignments</a>');
?>
<div class="grid grid-main">
  <div>
    <div class="card"><div class="card-head"><h3>Instructions</h3><?= due_badge($a['due_date'], (bool) $sub) ?></div><div class="card-body">
      <p><?= nl2br(e($a['description'])) ?></p>
      <dl class="kv"><dt>Deadline</dt><dd><?= e(fmt_datetime($a['due_date'])) ?><?= !$sub && !$late ? ' <span class="text-muted">(in ' . max(0, days_until($a['due_date'])) . ' days)</span>' : '' ?></dd>
        <dt>Maximum marks</dt><dd><?= e($fmt($a['max_marks'])) ?></dd><dt>Allowed files</dt><dd><?= e(strtoupper(implode(', ', ALLOWED_DOC_EXT))) ?> (max <?= MAX_UPLOAD_MB ?> MB)</dd>
        <?php if ($a['attachment_path']): ?><dt>Assignment brief</dt><dd><a class="btn btn-sm btn-light" href="<?= e(download_url('assignment', $aid)) ?>"><?= icon('download', 14) ?> <?= e($a['attachment_name'] ?: 'Download') ?></a></dd><?php endif; ?></dl>
    </div></div>

    <?php if ($sub && $sub['marks'] !== null): ?>
      <div class="card"><div class="card-head"><h3>Grade &amp; feedback</h3><?= badge($fmt($sub['marks']) . ' / ' . $fmt($a['max_marks']), 'success') ?></div><div class="card-body">
        <div class="flex gap-2 items-center wrap mb-2"><div class="big-score"><?= e($fmt($sub['marks'])) ?><span class="text-muted" style="font-size:20px"> / <?= e($fmt($a['max_marks'])) ?></span></div>
          <div style="flex:1;min-width:180px"><?= progress_bar($a['max_marks'] > 0 ? $sub['marks'] / $a['max_marks'] * 100 : 0) ?><small class="text-muted">Graded on <?= e(fmt_datetime($sub['graded_at'])) ?></small></div></div>
        <div class="feedback-box"><strong>Teacher feedback</strong><p class="mb-0 mt-1"><?= $sub['feedback'] ? nl2br(e($sub['feedback'])) : '<span class="text-muted">No written feedback provided.</span>' ?></p></div>
      </div></div>
    <?php endif; ?>
  </div>

  <div>
    <div class="card"><div class="card-head"><h3>Your submission</h3><?php if ($sub): $st = assignment_status(['sub_id' => $sub['id'], 'marks' => $sub['marks'], 'is_late' => $sub['is_late'], 'due_date' => $a['due_date']]); echo badge($st[0], $st[1]); endif; ?></div><div class="card-body">
      <?php if ($sub): ?>
        <div class="flex gap-1 items-center mb-2"><?= file_badge(pathinfo($sub['original_name'], PATHINFO_EXTENSION)) ?><div><strong style="word-break:break-all"><?= e($sub['original_name']) ?></strong><br><small class="text-muted">Submitted <?= e(fmt_datetime($sub['submitted_at'])) ?><?= $sub['is_late'] ? ' · <span class="text-danger">late</span>' : '' ?></small></div></div>
        <?php if ($sub['comments']): ?><p class="small"><strong>Your note:</strong> <?= e($sub['comments']) ?></p><?php endif; ?>
        <a class="btn btn-light btn-sm" href="<?= e(download_url('submission', (int) $sub['id'])) ?>"><?= icon('download', 14) ?> Download my file</a>
        <hr style="border:0;border-top:1px solid var(--border);margin:18px 0">
      <?php endif; ?>

      <?php if ($canSubmit): ?>
        <form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
          <h4 style="font-size:14px"><?= $sub ? 'Replace your submission' : 'Upload your work' ?></h4>
          <?php if ($late): ?><div class="note mb-2">The deadline has passed. Your submission will be marked as <strong>late</strong>.</div><?php endif; ?>
          <div class="form-group"><label>File <span class="req">*</span></label><input type="file" name="submission" required accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.zip,.rar,.csv,.png,.jpg,.jpeg"></div>
          <div class="form-group"><label>Comments (optional)</label><textarea name="comments" maxlength="2000" placeholder="Add a note for your instructor..."><?= e($sub['comments'] ?? '') ?></textarea></div>
          <button class="btn btn-block" type="submit"><?= icon('upload', 16) ?> <?= $sub ? 'Resubmit assignment' : 'Submit assignment' ?></button>
        </form>
      <?php elseif ($sub): ?><p class="text-muted small mb-0">Graded submissions cannot be changed.</p>
      <?php else: ?><div class="alert alert-danger"><span>Submissions for this assignment are closed.</span></div><?php endif; ?>
    </div></div>
  </div>
</div>
<?php layout_end(); ?>
