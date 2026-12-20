<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('student');
$stu = student_profile();
$sid = (int) $stu['id'];
$sum = student_summary($sid);
$sem = current_semester();
$att = $sum['attendance'];
$asg = $sum['assignments'];

$deadlines = fetch_all(
    "SELECT a.*, c.code, c.title AS course_title,
            (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id = a.id AND s.student_id = ?) AS submitted
     FROM assignments a JOIN courses c ON c.id = a.course_id JOIN enrollments e ON e.course_id = c.id AND e.student_id = ? AND e.status = 'enrolled'
     WHERE a.due_date >= NOW() ORDER BY a.due_date LIMIT 5",
    [$sid, $sid]
);
$exams = fetch_all(
    "SELECT x.*, c.code, c.title AS course_title FROM exams x JOIN courses c ON c.id = x.course_id
     JOIN enrollments e ON e.course_id = c.id AND e.student_id = ? AND e.status = 'enrolled'
     WHERE x.exam_date >= CURDATE() ORDER BY x.exam_date, x.start_time LIMIT 3",
    [$sid]
);
$news = student_announcements($sid, 4);
$recs = recommend_courses($sid, 3);
$recMats = recommend_materials($sid, 3);
$notifs = fetch_all('SELECT * FROM notifications WHERE user_id = ? ORDER BY is_read ASC, created_at DESC LIMIT 4', [$user['id']]);

$current = array_values(array_filter($sum['courses'], function ($c) {
    return $c['enroll_status'] === 'enrolled' && $c['overall'] !== null;
}));
$hour = (int) date('G');
$greet = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

layout_start('Dashboard', 'dashboard');
?>
<div class="welcome-banner">
  <div>
    <h2><?= e($greet) ?>, <?= e(explode(' ', $user['full_name'])[0]) ?>!</h2>
    <p><?= e($stu['program'] ?: 'Student') ?> &middot; <?= e($stu['department_name'] ?: '') ?> &middot; ID <?= e($stu['student_no']) ?></p>
  </div>
  <div class="welcome-meta">
    <div><strong><?= e($sem['name'] ?? '—') ?></strong><span>Current term</span></div>
    <div><strong><?= semester_progress($sem) ?>%</strong><span>Term progress</span></div>
    <div><strong><?= e($sum['standing']) ?></strong><span>Academic standing</span></div>
  </div>
</div>

<div class="grid grid-4 mb-2">
  <?= stat_card('Enrolled courses', count(array_filter($sum['courses'], function ($c) { return $c['enroll_status'] === 'enrolled'; })), 'book', 'primary', $sum['credits_in_progress'] . ' credit hours') ?>
  <?= stat_card('Attendance', $att['pct'] !== null ? $att['pct'] . '%' : '—', 'check', $att['pct'] !== null && $att['pct'] < 75 ? 'danger' : 'success', $att['present'] + $att['late'] . ' of ' . $att['total'] . ' classes attended') ?>
  <?= stat_card('Pending assignments', (int) $asg['pending'], 'clipboard', 'warning', (int) $asg['submitted'] . ' of ' . (int) $asg['total'] . ' submitted') ?>
  <?= stat_card('Cumulative GPA', fmt_num($sum['gpa'], 2), 'award', 'purple', $sum['credits_earned'] . ' credits earned') ?>
</div>

<div class="grid grid-main">
  <div>
    <div class="card">
      <div class="card-head"><div><h3>Course-wise performance</h3><span class="sub">Overall score per course this semester (assignments 40% + exams 60%)</span></div><a class="btn btn-sm btn-light" href="<?= e(url('student/performance.php')) ?>">Full tracker</a></div>
      <div class="card-body">
        <?php if ($current): ?>
          <?= chart_div('bar', array_column($current, 'code'), array_column($current, 'overall'), ['max' => 100, 'suffix' => '%', 'height' => 260]) ?>
        <?php else: ?><?= empty_state('No grades yet', 'Grades appear here after your first graded work.', 'chart') ?><?php endif; ?>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h3>Upcoming deadlines</h3><a href="<?= e(url('student/assignments.php')) ?>" class="small">View all</a></div>
      <?php if (!$deadlines): ?><?= empty_state('No upcoming deadlines', 'You are all caught up!', 'check') ?><?php else: ?>
        <ul class="list">
          <?php foreach ($deadlines as $d): $days = days_until($d['due_date']); ?>
            <li>
              <div class="date-chip <?= $days <= 1 ? 'danger' : ($days <= 3 ? 'warning' : '') ?>"><strong><?= e(fmt_date($d['due_date'], 'j')) ?></strong><span><?= e(fmt_date($d['due_date'], 'M')) ?></span></div>
              <div class="grow"><a class="title" href="<?= e(url('student/assignment.php?id=' . $d['id'])) ?>"><?= e($d['title']) ?> &middot; <?= e($d['code']) ?></a>
                <span class="meta"><?= e($d['course_title']) ?> &middot; due <?= e(fmt_datetime($d['due_date'])) ?></span></div>
              <?= $d['submitted'] ? badge('Submitted', 'success') : '<a class="btn btn-sm" href="' . e(url('student/assignment.php?id=' . $d['id'])) . '">Submit</a>' ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>

    <div class="card">
      <div class="card-head"><div><h3>Recommended for you</h3><span class="sub">Smart suggestions based on your interests and enrolled subjects</span></div><a class="btn btn-sm btn-light" href="<?= e(url('student/recommendations.php')) ?>">See all</a></div>
      <div class="card-body">
        <?php if (!$recs): ?><?= empty_state('No recommendations yet', 'Add interests in your profile to get personalised suggestions.', 'star') ?><?php else: ?>
          <div class="grid grid-3">
            <?php foreach ($recs as $r): ?>
              <div class="course-card <?= course_color((int) $r['id']) ?>"><div class="course-banner"><span class="course-code"><?= e($r['code']) ?></span><span class="badge"><?= (int) $r['match'] ?>% match</span></div>
                <div class="course-body"><h4 style="font-size:15px"><?= e($r['title']) ?></h4>
                  <ul class="reasons"><?php foreach (array_slice($r['reasons'], 0, 2) as $why): ?><li><?= e($why) ?></li><?php endforeach; ?></ul></div>
                <div class="course-foot"><span class="small text-muted"><?= (int) $r['credits'] ?> credits</span><a class="btn btn-sm" href="<?= e(url('student/recommendations.php')) ?>">View</a></div></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <?php if ($recMats): ?>
          <h4 class="mt-3" style="font-size:14px">Suggested study materials</h4>
          <ul class="list" style="margin:0 -22px -22px">
            <?php foreach ($recMats as $m): ?>
              <li><?= file_badge($m['file_type']) ?><div class="grow"><span class="title"><?= e($m['title']) ?></span><span class="meta"><?= e($m['course_code']) ?> &middot; <?= e($m['why']) ?></span></div>
                <a class="btn btn-sm btn-light" href="<?= e(download_url('material', (int) $m['id'])) ?>"><?= icon('download', 14) ?> Download</a></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div>
    <div class="card">
      <div class="card-head"><h3>Attendance overview</h3><a href="<?= e(url('student/attendance.php')) ?>" class="small">Details</a></div>
      <div class="card-body">
        <?= chart_div('doughnut', ['Present', 'Late', 'Absent', 'Excused'], [$att['present'], $att['late'], $att['absent'], $att['excused']], ['colors' => ['#16a34a', '#f59e0b', '#dc2626', '#0891b2'], 'center' => $att['pct'] !== null ? $att['pct'] . '%' : '—', 'centerLabel' => 'attendance', 'height' => 250]) ?>
      </div>
    </div>

    <div class="card">
      <div class="card-head"><h3>Upcoming exams</h3><a href="<?= e(url('student/exams.php')) ?>" class="small">Schedule</a></div>
      <?php if (!$exams): ?><?= empty_state('No upcoming exams', '', 'calendar') ?><?php else: ?>
        <ul class="list"><?php foreach ($exams as $x): ?>
          <li><div class="date-chip warning"><strong><?= e(fmt_date($x['exam_date'], 'j')) ?></strong><span><?= e(fmt_date($x['exam_date'], 'M')) ?></span></div>
            <div class="grow"><span class="title"><?= e($x['code']) ?> &middot; <?= e($x['title']) ?></span><span class="meta"><?= e(fmt_time($x['start_time'])) ?> &middot; <?= e($x['room']) ?> &middot; <?= (int) $x['duration_minutes'] ?> min</span></div></li>
        <?php endforeach; ?></ul>
      <?php endif; ?>
    </div>

    <div class="card">
      <div class="card-head"><h3>Notifications</h3><a href="<?= e(url('student/notifications.php')) ?>" class="small">View all</a></div>
      <?php if (!$notifs): ?><?= empty_state('No notifications', '', 'bell') ?><?php else: ?>
        <ul class="list"><?php foreach ($notifs as $n): ?>
          <li class="<?= $n['is_read'] ? '' : 'unread' ?>"><div class="grow"><span class="title"><?= e($n['title']) ?></span><span class="meta"><?= e($n['message']) ?> &middot; <?= e(time_ago($n['created_at'])) ?></span></div></li>
        <?php endforeach; ?></ul>
      <?php endif; ?>
    </div>

    <div class="card">
      <div class="card-head"><h3>Announcements</h3><a href="<?= e(url('student/announcements.php')) ?>" class="small">All</a></div>
      <?php if (!$news): ?><?= empty_state('No announcements', '', 'megaphone') ?><?php else: ?>
        <ul class="list"><?php foreach ($news as $a) { echo announcement_li($a); } ?></ul>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php layout_end(); ?>
