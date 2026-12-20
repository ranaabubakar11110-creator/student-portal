<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');

if (is_post()) {
    csrf_check();
    $action = post('action');
    $id = post_int('id');
    if ($action === 'save') {
        $code = strtoupper(preg_replace('/\s+/', '', post('code')));
        $title = post('title');
        $dept = post_int('department_id');
        $sem = post_int('semester_id');
        $teacher = post_int('teacher_id');
        $err = [];
        if (!preg_match('/^[A-Z0-9\-]{2,20}$/', $code)) {
            $err[] = 'Course code must be 2-20 letters/numbers.';
        }
        if (mb_strlen($title) < 3) {
            $err[] = 'Please enter a course title.';
        }
        if (!fetch_val('SELECT COUNT(*) FROM departments WHERE id = ?', [$dept])) {
            $err[] = 'Please choose a department.';
        }
        if (!fetch_val('SELECT COUNT(*) FROM semesters WHERE id = ?', [$sem])) {
            $err[] = 'Please choose a semester.';
        }
        if ($teacher && !fetch_val('SELECT COUNT(*) FROM teachers WHERE id = ?', [$teacher])) {
            $err[] = 'Selected teacher does not exist.';
        }
        if (fetch_val('SELECT COUNT(*) FROM courses WHERE code = ? AND id <> ?', [$code, $id])) {
            $err[] = 'The course code ' . $code . ' is already in use.';
        }
        if ($err) {
            flash('danger', implode(' ', $err));
        } else {
            $vals = [$code, $title, post('description') ?: null, $dept, $teacher ?: null, $sem, max(1, min(10, post_int('credits', 3))), post('tags') ?: null, max(1, min(1000, post_int('capacity', 40))), post('schedule') ?: null, post('room') ?: null, post('status') === 'archived' ? 'archived' : 'active'];
            if ($id) {
                q('UPDATE courses SET code=?, title=?, description=?, department_id=?, teacher_id=?, semester_id=?, credits=?, tags=?, capacity=?, schedule=?, room=?, status=? WHERE id=?', array_merge($vals, [$id]));
                log_activity('course_update', 'Updated course ' . $code);
                flash('success', 'Course updated.');
            } else {
                q('INSERT INTO courses (code, title, description, department_id, teacher_id, semester_id, credits, tags, capacity, schedule, room, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)', $vals);
                log_activity('course_create', 'Created course ' . $code);
                flash('success', 'Course created.');
            }
            if ($teacher) {
                $tu = (int) fetch_val('SELECT user_id FROM teachers WHERE id = ?', [$teacher]);
                $prev = $id ? (int) fetch_val('SELECT teacher_id FROM courses WHERE id = ?', [$id]) : 0;
                if ($tu && (!$id)) {
                    notify($tu, 'New course assigned', 'You have been assigned to teach ' . $code . ' — ' . $title . '.', 'teacher/courses.php');
                }
            }
        }
    } elseif ($action === 'delete') {
        $c = fetch_one("SELECT c.*, (SELECT COUNT(*) FROM enrollments WHERE course_id = c.id AND status = 'enrolled') AS n FROM courses c WHERE c.id = ?", [$id]);
        if ($c && $c['n'] > 0) {
            flash('warning', 'This course has ' . $c['n'] . ' enrolled student(s). Archive it instead of deleting.');
        } elseif ($c) {
            foreach (fetch_all('SELECT file_path FROM course_materials WHERE course_id = ?', [$id]) as $m) {
                delete_upload($m['file_path']);
            }
            foreach (fetch_all('SELECT sub.file_path FROM assignment_submissions sub JOIN assignments a ON a.id = sub.assignment_id WHERE a.course_id = ?', [$id]) as $m) {
                delete_upload($m['file_path']);
            }
            q('DELETE FROM courses WHERE id = ?', [$id]);
            log_activity('course_delete', 'Deleted course ' . $c['code']);
            flash('success', 'Course deleted.');
        }
    }
    redirect('admin/courses.php');
}

$rows = fetch_all(
    "SELECT c.*, d.code AS dept_code, s.name AS semester_name, u.full_name AS teacher_name,
            (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status = 'enrolled') AS students
     FROM courses c JOIN departments d ON d.id = c.department_id JOIN semesters s ON s.id = c.semester_id
     LEFT JOIN teachers t ON t.id = c.teacher_id LEFT JOIN users u ON u.id = t.user_id ORDER BY s.start_date DESC, c.code"
);
$departments = fetch_all('SELECT id, name FROM departments ORDER BY name');
$semesters = fetch_all('SELECT id, name FROM semesters ORDER BY start_date DESC');
$teachers = fetch_all('SELECT t.id, u.full_name AS name FROM teachers t JOIN users u ON u.id = t.user_id ORDER BY u.full_name');

layout_start('Courses', 'courses');
page_header('Courses & Subjects', count($rows) . ' courses across all semesters', '<button class="btn" data-open-modal="crsModal" data-new data-title="Add course">' . icon('plus', 16) . ' Add course</button>');
?>
<div class="card"><div class="table-wrap"><table class="table" data-table="12"><thead><tr><th class="sortable">Code</th><th class="sortable">Title</th><th class="sortable">Dept</th><th>Teacher</th><th class="sortable">Semester</th><th class="sortable">Cr</th><th class="sortable">Enrolled</th><th>Status</th><th class="text-right">Actions</th></tr></thead><tbody>
<?php foreach ($rows as $c): $fill = ['id' => $c['id'], 'code' => $c['code'], 'title' => $c['title'], 'description' => $c['description'], 'department_id' => $c['department_id'], 'teacher_id' => $c['teacher_id'], 'semester_id' => $c['semester_id'], 'credits' => $c['credits'], 'tags' => $c['tags'], 'capacity' => $c['capacity'], 'schedule' => $c['schedule'], 'room' => $c['room'], 'status' => $c['status']]; ?>
  <tr><td><strong><?= e($c['code']) ?></strong></td><td><?= e($c['title']) ?></td><td><?= e($c['dept_code']) ?></td><td><?= e($c['teacher_name'] ?: '—') ?></td><td><?= e($c['semester_name']) ?></td><td><?= (int) $c['credits'] ?></td><td data-sort="<?= (int) $c['students'] ?>"><?= (int) $c['students'] ?>/<?= (int) $c['capacity'] ?></td>
    <td><?= badge(ucfirst($c['status']), $c['status'] === 'active' ? 'success' : 'muted') ?></td>
    <td class="text-right"><div class="actions" style="justify-content:flex-end"><button class="btn btn-sm btn-light" data-open-modal="crsModal" data-title="Edit course" data-fill="<?= json_attr($fill) ?>"><?= icon('edit', 14) ?></button>
      <form method="post" class="inline-form" data-confirm="Delete course <?= e($c['code']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><button class="btn btn-sm btn-light text-danger" type="submit"><?= icon('trash', 14) ?></button></form></div></td></tr>
<?php endforeach; ?></tbody></table></div></div>

<?php modal_start('crsModal', 'Add course', 'lg'); ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="0">
  <div class="form-grid">
    <div class="form-group"><label>Course code <span class="req">*</span></label><input type="text" name="code" required maxlength="20" style="text-transform:uppercase"></div>
    <div class="form-group"><label>Credits</label><input type="number" name="credits" min="1" max="10" value="3"></div>
    <div class="form-group full"><label>Title <span class="req">*</span></label><input type="text" name="title" required maxlength="150"></div>
    <div class="form-group"><label>Department <span class="req">*</span></label><select name="department_id" required><?= options($departments, 'id', 'name', null, 'Select') ?></select></div>
    <div class="form-group"><label>Semester <span class="req">*</span></label><select name="semester_id" required><?= options($semesters, 'id', 'name', current_semester()['id'] ?? null, 'Select') ?></select></div>
    <div class="form-group"><label>Instructor</label><select name="teacher_id"><?= options($teachers, 'id', 'name', null, 'Unassigned') ?></select></div>
    <div class="form-group"><label>Capacity</label><input type="number" name="capacity" min="1" max="1000" value="40"></div>
    <div class="form-group"><label>Schedule</label><input type="text" name="schedule" placeholder="Mon/Wed 09:00-10:30"></div>
    <div class="form-group"><label>Room</label><input type="text" name="room"></div>
    <div class="form-group"><label>Status</label><select name="status"><option value="active">Active</option><option value="archived">Archived</option></select></div>
    <div class="form-group"><label>Tags</label><input type="text" name="tags" placeholder="python,programming"></div>
    <div class="form-group full"><label>Description</label><textarea name="description" rows="3"></textarea></div>
  </div>
  <div class="form-actions"><button type="button" class="btn btn-light" data-close-modal>Cancel</button><button class="btn" type="submit">Save course</button></div>
</form>
<?php modal_end(); ?>
<?php layout_end(); ?>
