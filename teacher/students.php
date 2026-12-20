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
    if (post('action') === 'message') {
        $cid = post_int('course_id');
        $msg = mb_substr(post('message'), 0, 450);
        $target = post_int('user_id');
        if (!in_array($cid, $myIds, true) || $msg === '') {
            flash('danger', 'Please choose a course and write a message.');
        } else {
            $course = fetch_one('SELECT code FROM courses WHERE id = ?', [$cid]);
            $title = 'Message from ' . $user['full_name'] . ' (' . $course['code'] . ')';
            if ($target) {
                $ok = fetch_val("SELECT COUNT(*) FROM enrollments e JOIN students s ON s.id = e.student_id WHERE e.course_id = ? AND s.user_id = ? AND e.status = 'enrolled'", [$cid, $target]);
                if ($ok) {
                    notify($target, $title, $msg, 'student/course.php?id=' . $cid);
                    flash('success', 'Message sent to the student.');
                }
            } else {
                $n = notify_course_students($cid, $title, $msg, 'student/course.php?id=' . $cid);
                flash('success', 'Message sent to ' . $n . ' student' . ($n === 1 ? '' : 's') . '.');
            }
            log_activity('message', 'Sent message in ' . $course['code']);
        }
    }
    redirect('teacher/students.php' . ($courseId ? '?course_id=' . $courseId : ''));
}

$sql = "SELECT e.course_id, c.code, s.id AS sid, s.student_no, u.id AS user_id, u.full_name, u.email, u.avatar, d.code AS dept_code,
          (SELECT ROUND(SUM(a.status IN ('present','late')) * 100 / NULLIF(SUM(a.status <> 'excused'), 0), 1) FROM attendance a WHERE a.course_id = e.course_id AND a.student_id = e.student_id) AS att_pct,
          (SELECT COUNT(*) FROM assignment_submissions sub JOIN assignments x ON x.id = sub.assignment_id WHERE x.course_id = e.course_id AND sub.student_id = e.student_id) AS submitted,
          (SELECT COUNT(*) FROM assignments x WHERE x.course_id = e.course_id) AS total_asg,
          (SELECT ROUND(AVG(r.marks_obtained / ex.total_marks * 100), 1) FROM results r JOIN exams ex ON ex.id = r.exam_id WHERE ex.course_id = e.course_id AND r.student_id = e.student_id) AS exam_avg
        FROM enrollments e JOIN courses c ON c.id = e.course_id JOIN students s ON s.id = e.student_id JOIN users u ON u.id = s.user_id
        LEFT JOIN departments d ON d.id = s.department_id WHERE c.teacher_id = ? AND e.status = 'enrolled'";
$params = [$tid];
if ($courseId && in_array($courseId, $myIds, true)) {
    $sql .= ' AND e.course_id = ?';
    $params[] = $courseId;
} else {
    $courseId = 0;
}
$rows = fetch_all($sql . ' ORDER BY c.code, u.full_name', $params);

layout_start('My Students', 'students');
page_header('My Students', 'Students enrolled in your courses with their attendance and performance.', $courseId ? '<button class="btn" data-open-modal="msgModal" data-new data-title="Message the whole class">' . icon('mail', 16) . ' Message class</button>' : '');
?>
<form class="filter-bar" method="get"><div class="form-group"><label>Course</label><select name="course_id" data-autosubmit><?= options(array_map(function ($c) { return ['id' => $c['id'], 'l' => $c['code'] . ' — ' . $c['title']]; }, $courses), 'id', 'l', $courseId ?: null, 'All my courses') ?></select></div>
  <div class="small text-muted" style="padding-bottom:10px"><?= count($rows) ?> student enrolment<?= count($rows) === 1 ? '' : 's' ?></div></form>
<div class="card"><?php if (!$rows): ?><?= empty_state('No students found', 'Students appear here once they enrol in your courses.', 'users') ?><?php else: ?>
<div class="table-wrap"><table class="table" data-table="12"><thead><tr><th class="sortable">Student</th><th class="sortable">Course</th><th>ID</th><th class="sortable">Attendance</th><th class="sortable">Assignments</th><th class="sortable">Exam avg</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr>
  <td><div class="cell-user"><?= avatar(['full_name' => $r['full_name'], 'avatar' => $r['avatar'], 'user_id' => $r['user_id']], 'avatar-sm') ?><div><strong><?= e($r['full_name']) ?></strong><small><?= e($r['email']) ?></small></div></div></td>
  <td><?= e($r['code']) ?></td><td><small><?= e($r['student_no']) ?></small></td>
  <td data-sort="<?= (float) $r['att_pct'] ?>"><?= $r['att_pct'] !== null ? badge($r['att_pct'] . '%', attendance_status_class((float) $r['att_pct'])) : '—' ?></td>
  <td data-sort="<?= (int) $r['submitted'] ?>"><?= (int) $r['submitted'] ?> / <?= (int) $r['total_asg'] ?></td>
  <td data-sort="<?= (float) $r['exam_avg'] ?>"><?= $r['exam_avg'] !== null ? badge($r['exam_avg'] . '%', pct_class((float) $r['exam_avg'])) : '—' ?></td>
  <td class="text-right"><button class="btn btn-sm btn-light" data-open-modal="msgModal" data-new data-title="Message <?= e($r['full_name']) ?>" data-fill="<?= json_attr(['user_id' => $r['user_id'], 'course_id' => $r['course_id'], 'message' => '']) ?>"><?= icon('mail', 14) ?> Message</button></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></div>

<?php modal_start('msgModal', 'Send message', 'sm'); ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="message"><input type="hidden" name="user_id" value="0"><input type="hidden" name="course_id" value="<?= (int) $courseId ?>">
  <div class="form-group"><label>Message</label><textarea name="message" required maxlength="450" placeholder="Write a short message. The student(s) will receive a notification."></textarea></div>
  <div class="form-actions"><button type="button" class="btn btn-light" data-close-modal>Cancel</button><button class="btn" type="submit">Send</button></div>
</form>
<?php modal_end(); ?>
<?php layout_end(); ?>
