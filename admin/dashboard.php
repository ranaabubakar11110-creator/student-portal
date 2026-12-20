<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');
$sem = current_semester();
$cnt = function (string $sql, array $p = []) {
    return (int) fetch_val($sql, $p);
};
$stats = [
    'students' => $cnt('SELECT COUNT(*) FROM students'),
    'teachers' => $cnt('SELECT COUNT(*) FROM teachers'),
    'courses' => $cnt("SELECT COUNT(*) FROM courses WHERE status = 'active'"),
    'departments' => $cnt('SELECT COUNT(*) FROM departments'),
    'enrolments' => $cnt("SELECT COUNT(*) FROM enrollments WHERE status = 'enrolled'"),
    'assignments' => $cnt('SELECT COUNT(*) FROM assignments'),
    'pending' => $cnt("SELECT COUNT(*) FROM users WHERE status = 'pending'"),
];
$attAvg = fetch_val("SELECT ROUND(SUM(status IN ('present','late')) * 100 / NULLIF(SUM(status <> 'excused'), 0), 1) FROM attendance");
$byDept = fetch_all('SELECT d.code, COUNT(s.id) AS n FROM departments d LEFT JOIN students s ON s.department_id = d.id GROUP BY d.id, d.code ORDER BY d.code');
$topCourses = fetch_all("SELECT c.code, COUNT(e.id) AS n FROM courses c LEFT JOIN enrollments e ON e.course_id = c.id AND e.status = 'enrolled' WHERE c.semester_id = ? GROUP BY c.id, c.code ORDER BY n DESC, c.code LIMIT 8", [$sem['id'] ?? 0]);
$dist = ['A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'F' => 0];
foreach (fetch_all('SELECT LEFT(grade, 1) AS g, COUNT(*) AS n FROM results GROUP BY LEFT(grade, 1)') as $r) {
    if (isset($dist[$r['g']])) {
        $dist[$r['g']] = (int) $r['n'];
    }
}
$attStatus = ['present' => 0, 'late' => 0, 'absent' => 0, 'excused' => 0];
foreach (fetch_all('SELECT status, COUNT(*) AS n FROM attendance GROUP BY status') as $r) {
    $attStatus[$r['status']] = (int) $r['n'];
}
$growth = fetch_all("SELECT DATE_FORMAT(created_at, '%b') AS m, DATE_FORMAT(created_at, '%Y-%m') AS k, COUNT(*) AS n FROM users WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 11 MONTH) GROUP BY k, m ORDER BY k");
$logs = fetch_all('SELECT l.*, u.full_name, u.role FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id ORDER BY l.created_at DESC LIMIT 8');
$recent = fetch_all('SELECT * FROM users ORDER BY created_at DESC LIMIT 5');
$pendingUsers = fetch_all("SELECT * FROM users WHERE status = 'pending' ORDER BY created_at DESC LIMIT 5");

layout_start('Dashboard', 'dashboard');
?>
<div class="welcome-banner">
  <div><h2>Administration Console</h2><p>Monitor the whole institution at a glance &middot; <?= e($sem['name'] ?? '') ?> (<?= semester_progress($sem) ?>% complete)</p></div>
  <div class="flex gap-1 wrap"><a class="btn btn-accent" href="<?= e(url('admin/reports.php')) ?>"><?= icon('chart', 16) ?> View reports</a><a class="btn btn-light" style="background:rgba(255,255,255,.14);color:#fff;border-color:rgba(255,255,255,.3)" href="<?= e(url('admin/announcements.php')) ?>"><?= icon('megaphone', 16) ?> Publish announcement</a></div>
</div>
<div class="grid grid-4 mb-2">
  <?= stat_card('Students', $stats['students'], 'cap', 'primary', '<a href="' . e(url('admin/students.php')) . '">Manage students</a>') ?>
  <?= stat_card('Faculty members', $stats['teachers'], 'users', 'success', '<a href="' . e(url('admin/teachers.php')) . '">Manage faculty</a>') ?>
  <?= stat_card('Active courses', $stats['courses'], 'book', 'purple', $stats['departments'] . ' departments') ?>
  <?= stat_card('Current enrolments', $stats['enrolments'], 'grid', 'info', $stats['assignments'] . ' assignments published') ?>
</div>
<?php if ($stats['pending']): ?><div class="alert alert-warning"><span><strong><?= $stats['pending'] ?></strong> account<?= $stats['pending'] > 1 ? 's are' : ' is' ?> waiting for approval. <a href="<?= e(url('admin/users.php')) ?>">Review now &rarr;</a></span></div><?php endif; ?>

<div class="grid grid-main">
  <div>
    <div class="grid grid-2 mb-2">
      <div class="card"><div class="card-head"><h3>Students by department</h3></div><div class="card-body"><?= chart_div('bar', array_column($byDept, 'code'), array_column($byDept, 'n'), ['height' => 230]) ?></div></div>
      <div class="card"><div class="card-head"><h3>User registrations</h3><span class="sub">last 12 months</span></div><div class="card-body"><?= chart_div('line', array_column($growth, 'm'), array_column($growth, 'n'), ['height' => 230]) ?></div></div>
    </div>
    <div class="card"><div class="card-head"><h3>Most popular courses</h3><span class="sub">current semester enrolments</span></div><div class="card-body"><?= chart_div('hbar', array_column($topCourses, 'code'), array_column($topCourses, 'n'), []) ?></div></div>
    <div class="card"><div class="card-head"><h3>Recent system activity</h3><a href="<?= e(url('admin/activity.php')) ?>" class="small">View log</a></div>
      <?php if (!$logs): ?><?= empty_state('No activity yet', '', 'activity') ?><?php else: ?><ul class="list"><?php foreach ($logs as $l): ?>
        <li><div class="stat-icon bg-primary" style="width:36px;height:36px;border-radius:10px"><?= icon('activity', 17) ?></div><div class="grow"><span class="title"><?= e($l['details'] ?: $l['action']) ?></span><span class="meta"><?= e($l['full_name'] ?: 'System') ?> <?= $l['role'] ? '(' . e($l['role']) . ')' : '' ?> &middot; <?= e(time_ago($l['created_at'])) ?></span></div></li><?php endforeach; ?></ul><?php endif; ?></div>
  </div>
  <div>
    <div class="card"><div class="card-head"><h3>Overall attendance</h3></div><div class="card-body"><?= chart_div('doughnut', ['Present', 'Late', 'Absent', 'Excused'], array_values($attStatus), ['colors' => ['#16a34a', '#f59e0b', '#dc2626', '#0891b2'], 'center' => $attAvg !== null ? $attAvg . '%' : '—', 'centerLabel' => 'attended']) ?></div></div>
    <div class="card"><div class="card-head"><h3>Grade distribution</h3></div><div class="card-body"><?= chart_div('doughnut', array_keys($dist), array_values($dist), ['colors' => ['#16a34a', '#2563eb', '#f59e0b', '#ea580c', '#dc2626'], 'centerLabel' => 'results']) ?></div></div>
    <div class="card"><div class="card-head"><h3>Quick actions</h3></div><div class="card-body" style="display:grid;gap:10px">
      <a class="btn btn-light" href="<?= e(url('admin/students.php')) ?>"><?= icon('plus', 16) ?> Add student</a><a class="btn btn-light" href="<?= e(url('admin/teachers.php')) ?>"><?= icon('plus', 16) ?> Add faculty member</a>
      <a class="btn btn-light" href="<?= e(url('admin/courses.php')) ?>"><?= icon('book', 16) ?> Manage courses</a><a class="btn btn-light" href="<?= e(url('admin/semesters.php')) ?>"><?= icon('layers', 16) ?> Manage semesters</a></div></div>
    <div class="card"><div class="card-head"><h3>Newest accounts</h3></div><ul class="list"><?php foreach ($recent as $u): ?>
      <li><?= avatar($u, 'avatar-sm') ?><div class="grow"><span class="title"><?= e($u['full_name']) ?></span><span class="meta"><?= e(role_label($u['role'])) ?> &middot; <?= e(time_ago($u['created_at'])) ?></span></div><?= badge(ucfirst($u['status']), $u['status'] === 'active' ? 'success' : 'warning') ?></li><?php endforeach; ?></ul></div>
  </div>
</div>
<?php layout_end(); ?>
