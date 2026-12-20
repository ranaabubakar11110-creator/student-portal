<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('teacher');
$tp = teacher_profile();
$tid = (int) $tp['id'];
$courses = teacher_courses($tid);
$myIds = array_map('intval', array_column($courses, 'id'));

if (is_post()) {
    csrf_check();
    $action = post('action');
    if ($action === 'publish') {
        $cid = post_int('course_id');
        $title = post('title');
        $body = post('body');
        $prio = in_array(post('priority'), ['normal', 'important', 'urgent'], true) ? post('priority') : 'normal';
        if (!in_array($cid, $myIds, true)) {
            flash('danger', 'Please choose one of your courses.');
        } elseif (mb_strlen($title) < 3 || mb_strlen($body) < 5) {
            flash('danger', 'Please enter a title and a message.');
        } else {
            q('INSERT INTO announcements (title, body, course_id, audience, priority, author_id) VALUES (?,?,?,?,?,?)', [mb_substr($title, 0, 180), $body, $cid, 'students', $prio, $user['id']]);
            $c = fetch_one('SELECT code FROM courses WHERE id = ?', [$cid]);
            $n = notify_course_students($cid, ($prio === 'urgent' ? '[Urgent] ' : '') . $title, $c['code'] . ' — new course announcement.', 'student/announcements.php');
            log_activity('announcement', 'Published: ' . $title . ' (' . $c['code'] . ')');
            flash('success', 'Announcement published to ' . $n . ' student' . ($n === 1 ? '' : 's') . '.');
        }
    } elseif ($action === 'delete') {
        q('DELETE FROM announcements WHERE id = ? AND author_id = ?', [post_int('id'), $user['id']]);
        flash('success', 'Announcement deleted.');
    }
    redirect('teacher/announcements.php');
}

$mine = fetch_all('SELECT a.*, c.code AS course_code FROM announcements a LEFT JOIN courses c ON c.id = a.course_id WHERE a.author_id = ? ORDER BY a.created_at DESC', [$user['id']]);
$notices = fetch_all("SELECT a.*, u.full_name AS author_name FROM announcements a LEFT JOIN users u ON u.id = a.author_id WHERE a.audience IN ('all','teachers') AND a.course_id IS NULL ORDER BY a.created_at DESC LIMIT 6");
$opts = array_map(function ($c) {
    return ['id' => $c['id'], 'l' => $c['code'] . ' — ' . $c['title']];
}, $courses);

layout_start('Announcements', 'announcements');
page_header('Announcements', 'Publish course announcements to your students and read university notices.', '<button class="btn" data-open-modal="annModal">' . icon('plus', 16) . ' New announcement</button>');
?>
<div class="grid grid-main">
  <div class="card"><div class="card-head"><h3>My announcements</h3></div><?php if (!$mine): ?><?= empty_state('You have not published anything yet', '', 'megaphone') ?><?php else: ?><ul class="list">
    <?php foreach ($mine as $a): ob_start(); ?><form method="post" class="inline-form mt-1" data-confirm="Delete this announcement?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="btn btn-sm btn-light text-danger" type="submit"><?= icon('trash', 14) ?> Delete</button></form><?php $x = ob_get_clean(); echo announcement_li($a, $x); endforeach; ?></ul><?php endif; ?></div>
  <div class="card"><div class="card-head"><h3>University notices</h3></div><?php if (!$notices): ?><?= empty_state('No notices', '', 'megaphone') ?><?php else: ?><ul class="list"><?php foreach ($notices as $a) { echo announcement_li($a); } ?></ul><?php endif; ?></div>
</div>

<?php modal_start('annModal', 'Publish announcement'); ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="publish">
  <div class="form-group"><label>Course <span class="req">*</span></label><select name="course_id" required><?= options($opts, 'id', 'l', null, 'Select course') ?></select></div>
  <div class="form-group"><label>Title <span class="req">*</span></label><input type="text" name="title" required maxlength="180"></div>
  <div class="form-group"><label>Priority</label><select name="priority"><option value="normal">Normal</option><option value="important">Important</option><option value="urgent">Urgent</option></select></div>
  <div class="form-group"><label>Message <span class="req">*</span></label><textarea name="body" rows="5" required></textarea></div>
  <div class="form-actions"><button type="button" class="btn btn-light" data-close-modal>Cancel</button><button class="btn" type="submit"><?= icon('megaphone', 16) ?> Publish</button></div>
</form>
<?php modal_end(); ?>
<?php layout_end(); ?>
