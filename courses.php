<?php
require_once __DIR__ . '/includes/functions.php';

$dept = get_int('dept');
$search = get_str('q');
$sql = "SELECT c.*, d.name AS dept_name, d.code AS dept_code, u.full_name AS teacher_name, s.name AS semester_name,
               (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status = 'enrolled') AS enrolled
        FROM courses c JOIN departments d ON d.id = c.department_id JOIN semesters s ON s.id = c.semester_id
        LEFT JOIN teachers t ON t.id = c.teacher_id LEFT JOIN users u ON u.id = t.user_id
        WHERE c.status = 'active' AND s.end_date >= CURDATE()";
$params = [];
if ($dept) {
    $sql .= ' AND c.department_id = ?';
    $params[] = $dept;
}
if ($search !== '') {
    $sql .= ' AND (c.title LIKE ? OR c.code LIKE ? OR c.description LIKE ? OR c.tags LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}
$sql .= ' ORDER BY c.code';
$courses = fetch_all($sql, $params);
$departments = fetch_all('SELECT id, name FROM departments ORDER BY name');

public_header('Course Catalogue', 'courses');
?>
<section class="page-banner"><div class="container"><h1>Course catalogue</h1><p>Browse all courses offered this semester and next. Sign in as a student to enrol.</p></div></section>
<section class="section" style="padding-top:40px">
  <div class="container">
    <form class="filter-bar" method="get">
      <div class="form-group"><label>Search</label><input type="search" name="q" value="<?= e($search) ?>" placeholder="Course title, code or keyword"></div>
      <div class="form-group"><label>Department</label><select name="dept" data-autosubmit><?= options($departments, 'id', 'name', $dept ?: null, 'All departments') ?></select></div>
      <button class="btn btn-primary" type="submit"><?= icon('search', 16) ?> Search</button>
      <?php if ($dept || $search !== ''): ?><a class="btn btn-light" href="<?= e(url('courses.php')) ?>">Reset</a><?php endif; ?>
    </form>
    <?php if (!$courses): ?>
      <div class="card"><?= empty_state('No courses found', 'Try a different keyword or department.', 'book') ?></div>
    <?php else: ?>
      <p class="text-muted"><?= count($courses) ?> course<?= count($courses) === 1 ? '' : 's' ?> found</p>
      <div class="grid grid-3"><?php foreach ($courses as $c) { echo public_course_card($c); } ?></div>
    <?php endif; ?>
  </div>
</section>
<?php public_footer(); ?>
