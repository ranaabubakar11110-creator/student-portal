<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('student');
$stu = student_profile();
$sid = (int) $stu['id'];

if (is_post()) {
    csrf_check();
    $action = post('action');
    $cid = post_int('course_id');
    if ($action === 'enroll') {
        [$ok, $msg] = enroll_student($sid, $cid);
        flash($ok ? 'success' : 'danger', $msg);
    } elseif ($action === 'drop') {
        $c = fetch_one('SELECT code FROM courses WHERE id = ?', [$cid]);
        $n = q("UPDATE enrollments SET status = 'dropped' WHERE student_id = ? AND course_id = ? AND status = 'enrolled'", [$sid, $cid])->rowCount();
        if ($n && $c) {
            log_activity('drop_course', 'Dropped ' . $c['code']);
            flash('success', 'You have dropped ' . $c['code'] . '.');
        }
    }
    redirect('student/courses.php' . (post('tab') === 'browse' ? '#browse' : ''));
}

$grades = [];
foreach (student_course_grades($sid) as $g) {
    $grades[(int) $g['id']] = $g;
}
$attMap = [];
foreach (attendance_by_course($sid) as $a) {
    $attMap[(int) $a['id']] = $a;
}
$my = fetch_all(
    "SELECT c.*, d.code AS dept_code, s.name AS semester_name, u.full_name AS teacher_name FROM enrollments e
     JOIN courses c ON c.id = e.course_id JOIN departments d ON d.id = c.department_id JOIN semesters s ON s.id = c.semester_id
     LEFT JOIN teachers t ON t.id = c.teacher_id LEFT JOIN users u ON u.id = t.user_id
     WHERE e.student_id = ? AND e.status = 'enrolled' ORDER BY c.code",
    [$sid]
);
$available = fetch_all(
    "SELECT c.*, d.name AS dept_name, s.name AS semester_name, u.full_name AS teacher_name,
            (SELECT COUNT(*) FROM enrollments x WHERE x.course_id = c.id AND x.status = 'enrolled') AS enrolled
     FROM courses c JOIN departments d ON d.id = c.department_id JOIN semesters s ON s.id = c.semester_id
     LEFT JOIN teachers t ON t.id = c.teacher_id LEFT JOIN users u ON u.id = t.user_id
     WHERE c.status = 'active' AND s.end_date >= CURDATE()
       AND c.id NOT IN (SELECT course_id FROM enrollments WHERE student_id = ? AND status IN ('enrolled','completed'))
     ORDER BY c.code",
    [$sid]
);
$completed = fetch_all(
    "SELECT c.code, c.title, c.credits, s.name AS semester_name FROM enrollments e JOIN courses c ON c.id = e.course_id JOIN semesters s ON s.id = c.semester_id
     WHERE e.student_id = ? AND e.status = 'completed' ORDER BY s.start_date DESC, c.code",
    [$sid]
);

layout_start('My Courses', 'courses');
page_header('My Courses', 'Courses you are enrolled in this semester and courses available for enrolment.');
?>
<div data-tabs><div class="tabs"><button class="tab-btn active" data-tab="mine">Enrolled (<?= count($my) ?>)</button><button class="tab-btn" data-tab="browse">Browse &amp; Enrol (<?= count($available) ?>)</button><button class="tab-btn" data-tab="done">Completed (<?= count($completed) ?>)</button></div></div>

<div class="tab-panel active" id="mine">
  <?php if (!$my): ?><div class="card"><?= empty_state('You are not enrolled in any course', 'Open the "Browse & Enrol" tab to find courses.', 'book') ?></div><?php else: ?>
  <div class="grid grid-3">
    <?php foreach ($my as $c): $cid = (int) $c['id']; $g = $grades[$cid] ?? null; $at = $attMap[$cid] ?? null; ?>
      <div class="course-card <?= course_color($cid) ?>">
        <div class="course-banner"><span class="course-code"><?= e($c['code']) ?></span><span class="badge"><?= (int) $c['credits'] ?> credits</span></div>
        <div class="course-body">
          <h4><a href="<?= e(url('student/course.php?id=' . $cid)) ?>" style="color:inherit"><?= e($c['title']) ?></a></h4>
          <div class="course-meta"><span><?= icon('user', 14) ?> <?= e($c['teacher_name'] ?: 'TBA') ?></span><span><?= icon('clock', 14) ?> <?= e($c['schedule']) ?></span><span><?= icon('pin', 14) ?> <?= e($c['room']) ?></span></div>
          <div class="small flex between"><span>Attendance</span><strong><?= $at && $at['pct'] !== null ? $at['pct'] . '%' : '—' ?></strong></div>
          <?= progress_bar($at['pct'] ?? null, attendance_status_class($at['pct'] ?? null)) ?>
          <div class="small flex between mt-1"><span>Assignments submitted</span><strong><?= $g && $g['completion'] !== null ? $g['completion'] . '%' : '—' ?></strong></div>
          <?= progress_bar($g['completion'] ?? null, 'primary') ?>
          <div class="small flex between mt-1"><span>Current grade</span><strong><?= $g && $g['letter'] ? e($g['letter']) . ' (' . $g['overall'] . '%)' : 'Not graded yet' ?></strong></div>
        </div>
        <div class="course-foot">
          <form method="post" class="inline-form" data-confirm="Drop <?= e($c['code']) ?>? You can re-enrol later if seats are available."><?= csrf_field() ?><input type="hidden" name="action" value="drop"><input type="hidden" name="course_id" value="<?= $cid ?>"><button class="btn btn-sm btn-light text-danger" type="submit">Drop</button></form>
          <a class="btn btn-sm" href="<?= e(url('student/course.php?id=' . $cid)) ?>">Open course</a>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<div class="tab-panel" id="browse">
  <div class="card">
    <div class="table-wrap"><table class="table" data-table="8">
      <thead><tr><th class="sortable">Code</th><th class="sortable">Course</th><th class="sortable">Department</th><th>Instructor</th><th class="sortable">Credits</th><th class="sortable">Seats left</th><th>Semester</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($available as $c): $left = (int) $c['capacity'] - (int) $c['enrolled']; ?>
        <tr><td><strong><?= e($c['code']) ?></strong></td><td><?= e($c['title']) ?><br><small class="text-muted"><?= e($c['schedule']) ?></small></td><td><?= e($c['dept_name']) ?></td><td><?= e($c['teacher_name'] ?: 'TBA') ?></td>
          <td><?= (int) $c['credits'] ?></td><td data-sort="<?= $left ?>"><?= $left > 0 ? badge($left . ' left', $left < 5 ? 'warning' : 'success') : badge('Full', 'danger') ?></td><td><?= e($c['semester_name']) ?></td>
          <td class="text-right"><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="enroll"><input type="hidden" name="tab" value="browse"><input type="hidden" name="course_id" value="<?= (int) $c['id'] ?>"><button class="btn btn-sm" type="submit" <?= $left <= 0 ? 'disabled' : '' ?>>Enrol</button></form></td></tr>
      <?php endforeach; ?>
      <?php if (!$available): ?><tr data-empty><td colspan="8"><?= empty_state('No other courses available right now') ?></td></tr><?php endif; ?>
      </tbody></table></div>
  </div>
</div>

<div class="tab-panel" id="done">
  <div class="card"><?php if (!$completed): ?><?= empty_state('No completed courses yet', '', 'award') ?><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>Code</th><th>Course</th><th>Semester</th><th>Credits</th></tr></thead><tbody>
      <?php foreach ($completed as $c): ?><tr><td><strong><?= e($c['code']) ?></strong></td><td><?= e($c['title']) ?></td><td><?= e($c['semester_name']) ?></td><td><?= (int) $c['credits'] ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?></div>
</div>
<?php layout_end(); ?>
