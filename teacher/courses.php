<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('teacher');
$tp = teacher_profile();
$tid = (int) $tp['id'];

if (is_post()) {
    csrf_check();
    $action = post('action');
    $id = post_int('id');
    if ($action === 'save') {
        $code = strtoupper(preg_replace('/\s+/', '', post('code')));
        $title = post('title');
        $dept = post_int('department_id');
        $semId = post_int('semester_id');
        $err = [];
        if (!preg_match('/^[A-Z0-9\-]{2,20}$/', $code)) {
            $err[] = 'Course code must be 2-20 letters/numbers (e.g. CS101).';
        }
        if (mb_strlen($title) < 3) {
            $err[] = 'Please enter a course title.';
        }
        if (!fetch_val('SELECT COUNT(*) FROM departments WHERE id = ?', [$dept])) {
            $err[] = 'Please choose a department.';
        }
        if (!fetch_val('SELECT COUNT(*) FROM semesters WHERE id = ?', [$semId])) {
            $err[] = 'Please choose a semester.';
        }
        if (fetch_val('SELECT COUNT(*) FROM courses WHERE code = ? AND id <> ?', [$code, $id])) {
            $err[] = 'A course with the code ' . $code . ' already exists.';
        }
        if ($id && !teacher_owns_course($tid, $id)) {
            $err[] = 'You can only edit your own courses.';
        }
        if ($err) {
            flash('danger', implode(' ', $err));
            redirect('teacher/courses.php');
        }
        $vals = [$code, $title, post('description') ?: null, $dept, $semId, max(1, min(10, post_int('credits', 3))), post('tags') ?: null, max(1, min(1000, post_int('capacity', 40))), post('schedule') ?: null, post('room') ?: null, post('status') === 'archived' ? 'archived' : 'active'];
        if ($id) {
            q('UPDATE courses SET code=?, title=?, description=?, department_id=?, semester_id=?, credits=?, tags=?, capacity=?, schedule=?, room=?, status=? WHERE id=? AND teacher_id=?', array_merge($vals, [$id, $tid]));
            log_activity('course_update', 'Updated course ' . $code);
            flash('success', 'Course ' . $code . ' updated.');
        } else {
            q('INSERT INTO courses (code, title, description, department_id, semester_id, credits, tags, capacity, schedule, room, status, teacher_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)', array_merge($vals, [$tid]));
            log_activity('course_create', 'Created course ' . $code);
            flash('success', 'Course ' . $code . ' created. You can now add materials and assignments.');
        }
    } elseif ($action === 'delete') {
        $c = fetch_one('SELECT * FROM courses WHERE id = ? AND teacher_id = ?', [$id, $tid]);
        if (!$c) {
            flash('danger', 'Course not found.');
        } elseif ((int) fetch_val("SELECT COUNT(*) FROM enrollments WHERE course_id = ? AND status = 'enrolled'", [$id]) > 0) {
            flash('warning', 'This course has enrolled students. Set its status to "Archived" instead of deleting it.');
        } else {
            foreach (fetch_all('SELECT file_path FROM course_materials WHERE course_id = ?', [$id]) as $m) {
                delete_upload($m['file_path']);
            }
            q('DELETE FROM courses WHERE id = ?', [$id]);
            log_activity('course_delete', 'Deleted course ' . $c['code']);
            flash('success', 'Course ' . $c['code'] . ' deleted.');
        }
    }
    redirect('teacher/courses.php');
}

$courses = teacher_courses($tid);
$departments = fetch_all('SELECT id, name FROM departments ORDER BY name');
$semesters = fetch_all('SELECT id, name FROM semesters ORDER BY start_date DESC');

layout_start('My Courses', 'courses');
page_header('My Courses', 'Create and manage the courses you teach.', '<button class="btn" data-open-modal="courseModal" data-new data-title="Create new course">' . icon('plus', 16) . ' New course</button>');
?>
<div class="card"><?php if (!$courses): ?><?= empty_state('No courses yet', 'Click "New course" to create your first course.', 'book') ?><?php else: ?>
<div class="table-wrap"><table class="table" data-table="10"><thead><tr><th class="sortable">Code</th><th class="sortable">Title</th><th>Semester</th><th class="sortable">Credits</th><th class="sortable">Students</th><th>Status</th><th class="text-right">Actions</th></tr></thead><tbody>
<?php foreach ($courses as $c): $fill = ['id' => $c['id'], 'code' => $c['code'], 'title' => $c['title'], 'description' => $c['description'], 'department_id' => $c['department_id'], 'semester_id' => $c['semester_id'], 'credits' => $c['credits'], 'tags' => $c['tags'], 'capacity' => $c['capacity'], 'schedule' => $c['schedule'], 'room' => $c['room'], 'status' => $c['status']]; ?>
  <tr><td><strong><?= e($c['code']) ?></strong></td><td><?= e($c['title']) ?><br><small class="text-muted"><?= e($c['schedule']) ?> · <?= e($c['room']) ?></small></td><td><?= e($c['semester_name']) ?></td><td><?= (int) $c['credits'] ?></td><td data-sort="<?= (int) $c['student_count'] ?>"><?= (int) $c['student_count'] ?> / <?= (int) $c['capacity'] ?></td>
    <td><?= badge(ucfirst($c['status']), $c['status'] === 'active' ? 'success' : 'muted') ?></td>
    <td class="text-right"><div class="actions" style="justify-content:flex-end">
      <a class="btn btn-sm btn-light" href="<?= e(url('teacher/students.php?course_id=' . $c['id'])) ?>" title="Students"><?= icon('users', 14) ?></a>
      <a class="btn btn-sm btn-light" href="<?= e(url('teacher/materials.php?course_id=' . $c['id'])) ?>" title="Materials"><?= icon('upload', 14) ?></a>
      <a class="btn btn-sm btn-light" href="<?= e(url('teacher/assignments.php?course_id=' . $c['id'])) ?>" title="Assignments"><?= icon('clipboard', 14) ?></a>
      <button class="btn btn-sm btn-light" data-open-modal="courseModal" data-title="Edit course <?= e($c['code']) ?>" data-fill="<?= json_attr($fill) ?>"><?= icon('edit', 14) ?></button>
      <form method="post" class="inline-form" data-confirm="Delete course <?= e($c['code']) ?> permanently?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><button class="btn btn-sm btn-light text-danger" type="submit"><?= icon('trash', 14) ?></button></form></div></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></div>

<?php modal_start('courseModal', 'Create new course', 'lg'); ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="0">
  <div class="form-grid">
    <div class="form-group"><label>Course code <span class="req">*</span></label><input type="text" name="code" required maxlength="20" placeholder="CS101" style="text-transform:uppercase"></div>
    <div class="form-group"><label>Credits</label><input type="number" name="credits" min="1" max="10" value="3"></div>
    <div class="form-group full"><label>Course title <span class="req">*</span></label><input type="text" name="title" required maxlength="150"></div>
    <div class="form-group"><label>Department <span class="req">*</span></label><select name="department_id" required><?= options($departments, 'id', 'name', $tp['department_id'], 'Select') ?></select></div>
    <div class="form-group"><label>Semester <span class="req">*</span></label><select name="semester_id" required><?= options($semesters, 'id', 'name', current_semester()['id'] ?? null, 'Select') ?></select></div>
    <div class="form-group"><label>Schedule</label><input type="text" name="schedule" placeholder="Mon/Wed 09:00-10:30"></div>
    <div class="form-group"><label>Room</label><input type="text" name="room" placeholder="Room A-12"></div>
    <div class="form-group"><label>Capacity</label><input type="number" name="capacity" min="1" max="1000" value="40"></div>
    <div class="form-group"><label>Status</label><select name="status"><option value="active">Active</option><option value="archived">Archived</option></select></div>
    <div class="form-group full"><label>Keywords / tags</label><input type="text" name="tags" maxlength="255" placeholder="python,programming,software"><div class="hint">Comma separated. Used by the course recommendation engine.</div></div>
    <div class="form-group full"><label>Description</label><textarea name="description" rows="4"></textarea></div>
  </div>
  <div class="form-actions"><button type="button" class="btn btn-light" data-close-modal>Cancel</button><button class="btn" type="submit">Save course</button></div>
</form>
<?php modal_end(); ?>
<?php layout_end(); ?>
