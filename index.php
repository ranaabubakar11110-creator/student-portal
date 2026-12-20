<?php
require_once __DIR__ . '/includes/functions.php';

$sem = current_semester();
$stats = [
    'Students' => (int) fetch_val('SELECT COUNT(*) FROM students'),
    'Faculty Members' => (int) fetch_val('SELECT COUNT(*) FROM teachers'),
    'Courses' => (int) fetch_val("SELECT COUNT(*) FROM courses WHERE status = 'active'"),
    'Departments' => (int) fetch_val('SELECT COUNT(*) FROM departments'),
];
$featured = fetch_all(
    "SELECT c.*, d.name AS dept_name, d.code AS dept_code, u.full_name AS teacher_name,
            (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id AND e.status = 'enrolled') AS enrolled
     FROM courses c JOIN departments d ON d.id = c.department_id LEFT JOIN teachers t ON t.id = c.teacher_id LEFT JOIN users u ON u.id = t.user_id
     WHERE c.status = 'active' AND c.semester_id = ? ORDER BY enrolled DESC, c.code LIMIT 6",
    [$sem['id'] ?? 0]
);
$programs = fetch_all(
    "SELECT d.*, (SELECT COUNT(*) FROM courses c WHERE c.department_id = d.id AND c.status = 'active') AS course_count,
            (SELECT COUNT(*) FROM students s WHERE s.department_id = d.id) AS student_count FROM departments d ORDER BY d.name"
);
$news = fetch_all("SELECT * FROM announcements WHERE audience = 'all' AND course_id IS NULL ORDER BY created_at DESC LIMIT 4");
$services = [
    ['My Courses', 'View enrolled courses, schedules and instructors.', 'book', 'primary', 'student/courses.php'],
    ['Assignments', 'See deadlines, upload your work and read teacher feedback.', 'clipboard', 'warning', 'student/assignments.php'],
    ['Study Materials', 'Download lecture notes, slides and PDF resources.', 'download', 'info', 'student/materials.php'],
    ['Attendance', 'Track attendance percentage for every course.', 'check', 'success', 'student/attendance.php'],
    ['Exam Schedule', 'Dates, rooms and timings of upcoming examinations.', 'calendar', 'danger', 'student/exams.php'],
    ['Results & Grades', 'Check marks, grades, GPA and academic standing.', 'award', 'purple', 'student/results.php'],
    ['Performance Tracker', 'Visual charts of your academic progress.', 'trending', 'primary', 'student/performance.php'],
    ['Course Recommendations', 'Smart suggestions based on your interests.', 'star', 'warning', 'student/recommendations.php'],
];

public_header('Home', 'home');
?>
<section class="hero">
  <div class="container hero-inner">
    <div>
      <span class="eyebrow"><?= icon('cap', 16) ?> <?= e(INSTITUTION_NAME) ?> &middot; Online Learning Platform</span>
      <h1>One portal for <em>learning</em>, teaching &amp; campus life.</h1>
      <p class="lead">Student Portal brings courses, assignments, attendance, examinations and results together in one modern learning management system for students, faculty and administrators.</p>
      <div class="hero-actions">
        <a class="btn btn-accent btn-lg" href="<?= e(url('register.php')) ?>">Get started &mdash; it's free</a>
        <a class="btn btn-light btn-lg" href="<?= e(url('login.php')) ?>">Sign in to your portal</a>
      </div>
    </div>
    <div class="hero-card">
      <h3>Choose your portal</h3>
      <a class="login-choice" href="<?= e(url('login.php?role=student')) ?>"><span class="ico"><?= icon('cap', 22) ?></span><span><strong>Student Portal</strong><small>Courses, assignments, grades</small></span></a>
      <a class="login-choice" href="<?= e(url('login.php?role=teacher')) ?>"><span class="ico"><?= icon('users', 22) ?></span><span><strong>Faculty Portal</strong><small>Teach, grade, manage attendance</small></span></a>
      <a class="login-choice" href="<?= e(url('login.php?role=admin')) ?>"><span class="ico"><?= icon('shield', 22) ?></span><span><strong>Administration</strong><small>Manage the entire institution</small></span></a>
    </div>
  </div>
</section>

<section class="stats-strip"><div class="container"><div class="grid grid-4">
  <?php foreach ($stats as $label => $n): ?><div class="item"><strong><?= $n ?>+</strong><span><?= e($label) ?></span></div><?php endforeach; ?>
</div></div></section>

<section class="section" id="services">
  <div class="container">
    <div class="section-head"><span class="kicker">Quick access</span><h2>Everything you need, one click away</h2><p>Important academic services are available 24/7 from any device.</p></div>
    <div class="grid grid-4">
      <?php foreach ($services as $s): ?>
        <div class="feature"><div class="stat-icon bg-<?= e($s[3]) ?>"><?= icon($s[2], 22) ?></div><h4><?= e($s[0]) ?></h4><p><?= e($s[1]) ?></p>
          <a class="more" href="<?= e(url($s[4])) ?>">Open <?= icon('external', 14) ?></a></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section alt" id="programs">
  <div class="container">
    <div class="section-head"><span class="kicker">Academic programs</span><h2>Explore our departments</h2><p>Industry-aligned programs taught by experienced faculty.</p></div>
    <div class="grid grid-3">
      <?php foreach ($programs as $i => $p): ?>
        <div class="feature"><div class="flex between items-center"><span class="badge badge-primary"><?= e($p['code']) ?></span><span class="small text-muted"><?= (int) $p['student_count'] ?> students</span></div>
          <h4 class="mt-2"><?= e($p['name']) ?></h4><p><?= e(excerpt((string) $p['description'], 110)) ?></p>
          <div class="small text-muted"><?= icon('book', 14) ?> <?= (int) $p['course_count'] ?> courses &middot; Head: <?= e($p['head_name'] ?: 'TBA') ?></div></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section" id="courses">
  <div class="container">
    <div class="section-head"><span class="kicker">Featured courses</span><h2>Popular courses this semester</h2><p>Browse our most in-demand courses and enrol in minutes.</p></div>
    <div class="grid grid-3"><?php foreach ($featured as $c) { echo public_course_card($c); } ?></div>
    <div class="text-center mt-3"><a class="btn btn-outline btn-lg" href="<?= e(url('courses.php')) ?>">View full course catalogue</a></div>
  </div>
</section>

<section class="section alt">
  <div class="container split">
    <img src="<?= e(asset('img/about.jpg')) ?>" alt="Students collaborating in a university library" loading="lazy">
    <div>
      <span class="kicker">About <?= e(INSTITUTION_NAME) ?></span>
      <h2 style="font-size:34px;font-weight:800;letter-spacing:-.02em">A smarter way to run your academic life</h2>
      <p class="text-muted" style="font-size:16px"><?= e(INSTITUTION_NAME) ?> is committed to academic excellence and student success. Student Portal gives every member of our community the tools to learn, teach and manage the institution with clarity.</p>
      <ul class="check-list">
        <li><?= icon('check', 20) ?><span><strong>Online assignment submission</strong> with deadlines, grading and teacher feedback.</span></li>
        <li><?= icon('check', 20) ?><span><strong>Automatic attendance tracking</strong> and live percentage calculation.</span></li>
        <li><?= icon('check', 20) ?><span><strong>Performance tracker</strong> with grades, GPA and progress charts.</span></li>
        <li><?= icon('check', 20) ?><span><strong>Smart course recommendations</strong> tailored to each student's interests.</span></li>
      </ul>
      <a class="btn btn-primary btn-lg" href="<?= e(url('register.php')) ?>">Create your account</a>
    </div>
  </div>
</section>

<section class="section" id="updates">
  <div class="container">
    <div class="section-head"><span class="kicker">Announcements</span><h2>Latest updates</h2></div>
    <div class="grid grid-main">
      <div class="card"><div class="card-body" style="padding-top:8px;padding-bottom:8px">
        <?php if (!$news): ?><?= empty_state('No announcements yet') ?><?php endif; ?>
        <?php foreach ($news as $n): ?>
          <div class="news-item"><div class="date-chip <?= $n['priority'] === 'urgent' ? 'danger' : ($n['priority'] === 'important' ? 'warning' : '') ?>"><strong><?= e(fmt_date($n['created_at'], 'j')) ?></strong><span><?= e(fmt_date($n['created_at'], 'M')) ?></span></div>
            <div><h4><?= e($n['title']) ?> <?= priority_badge($n['priority']) ?></h4><p><?= e(excerpt($n['body'], 170)) ?></p></div></div>
        <?php endforeach; ?>
      </div></div>
      <div class="card"><div class="card-head"><h3>Important dates</h3></div>
        <ul class="list">
          <?php if ($sem): ?>
            <li><div class="date-chip"><strong><?= e(fmt_date($sem['start_date'], 'j')) ?></strong><span><?= e(fmt_date($sem['start_date'], 'M')) ?></span></div><div class="grow"><span class="title"><?= e($sem['name']) ?> begins</span><span class="meta">Classes start</span></div></li>
            <li><div class="date-chip danger"><strong><?= e(fmt_date($sem['end_date'], 'j')) ?></strong><span><?= e(fmt_date($sem['end_date'], 'M')) ?></span></div><div class="grow"><span class="title"><?= e($sem['name']) ?> ends</span><span class="meta">Final grades published</span></div></li>
          <?php endif; ?>
          <?php foreach (fetch_all("SELECT x.*, c.code FROM exams x JOIN courses c ON c.id = x.course_id WHERE x.exam_date >= CURDATE() AND x.exam_type = 'final' ORDER BY x.exam_date LIMIT 3") as $x): ?>
            <li><div class="date-chip warning"><strong><?= e(fmt_date($x['exam_date'], 'j')) ?></strong><span><?= e(fmt_date($x['exam_date'], 'M')) ?></span></div><div class="grow"><span class="title"><?= e($x['code']) ?> final exam</span><span class="meta"><?= e(fmt_time($x['start_time'])) ?> &middot; <?= e($x['room']) ?></span></div></li>
          <?php endforeach; ?>
        </ul></div>
    </div>
    <div class="cta-band mt-3"><h2>Ready to start learning?</h2><p>Join thousands of students and faculty already using Student Portal every day.</p>
      <a class="btn btn-accent btn-lg" href="<?= e(url('register.php')) ?>">Register now</a> <a class="btn btn-light btn-lg" style="background:rgba(255,255,255,.12);color:#fff;border-color:rgba(255,255,255,.3)" href="<?= e(url('login.php')) ?>">Sign in</a></div>
  </div>
</section>
<?php public_footer(); ?>
