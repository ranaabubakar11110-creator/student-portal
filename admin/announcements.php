<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');

if (is_post()) {
    csrf_check();
    $action = post('action');
    $id = post_int('id');
    if ($action === 'save') {
        $title = post('title');
        $body = post('body');
        $aud = in_array(post('audience'), ['all', 'students', 'teachers'], true) ? post('audience') : 'all';
        $prio = in_array(post('priority'), ['normal', 'important', 'urgent'], true) ? post('priority') : 'normal';
        $cid = post_int('course_id') ?: null;
        if ($cid && !fetch_val('SELECT COUNT(*) FROM courses WHERE id = ?', [$cid])) {
            $cid = null;
        }
        if (mb_strlen($title) < 3 || mb_strlen($body) < 5) {
            flash('danger', 'Please enter a title and a message.');
        } elseif ($id) {
            q('UPDATE announcements SET title = ?, body = ?, audience = ?, priority = ?, course_id = ? WHERE id = ?', [mb_substr($title, 0, 180), $body, $aud, $prio, $cid, $id]);
            flash('success', 'Announcement updated.');
        } else {
            q('INSERT INTO announcements (title, body, course_id, audience, priority, author_id) VALUES (?,?,?,?,?,?)', [mb_substr($title, 0, 180), $body, $cid, $aud, $prio, $user['id']]);
            $roles = $aud === 'students' ? "('student')" : ($aud === 'teachers' ? "('teacher')" : "('student','teacher','admin')");
            $ntitle = ($prio === 'urgent' ? '[Urgent] ' : '') . $title;
            if ($cid) {
                $n = notify_course_students($cid, $ntitle, 'New course announcement.', 'student/announcements.php');
            } else {
                $n = q("INSERT INTO notifications (user_id, title, message, link) SELECT id, ?, 'New announcement from the administration.', CONCAT(role, '/announcements.php') FROM users WHERE status = 'active' AND role IN $roles AND id <> ?", [mb_substr($ntitle, 0, 150), $user['id']])->rowCount();
            }
            log_activity('announcement', 'Published: ' . $title);
            flash('success', 'Announcement published and ' . $n . ' user' . ($n === 1 ? '' : 's') . ' notified.');
        }
    } elseif ($action === 'delete') {
        q('DELETE FROM announcements WHERE id = ?', [$id]);
        log_activity('announcement_delete', 'Deleted announcement #' . $id);
        flash('success', 'Announcement deleted.');
    }
    redirect('admin/announcements.php');
}

$rows = fetch_all('SELECT a.*, c.code AS course_code, u.full_name AS author_name FROM announcements a LEFT JOIN courses c ON c.id = a.course_id LEFT JOIN users u ON u.id = a.author_id ORDER BY a.created_at DESC');
$courses = fetch_all("SELECT id, CONCAT(code, ' — ', title) AS l FROM courses ORDER BY code");

layout_start('Announcements', 'announcements');
page_header('Announcements', 'Publish news to students, faculty or everyone.', '<button class="btn" data-open-modal="annModal" data-new data-title="Publish announcement">' . icon('plus', 16) . ' New announcement</button>');
?>
<div class="card"><?php if (!$rows): ?><?= empty_state('No announcements', '', 'megaphone') ?><?php else: ?><div class="table-wrap"><table class="table" data-table="10"><thead><tr><th class="sortable">Title</th><th>Audience</th><th>Priority</th><th>Course</th><th>Author</th><th class="sortable">Published</th><th class="text-right">Actions</th></tr></thead><tbody>
<?php foreach ($rows as $a): $fill = ['id' => $a['id'], 'title' => $a['title'], 'body' => $a['body'], 'audience' => $a['audience'], 'priority' => $a['priority'], 'course_id' => $a['course_id']]; ?>
  <tr><td><strong><?= e($a['title']) ?></strong><br><small class="text-muted"><?= e(excerpt((string) $a['body'], 90)) ?></small></td><td><?= badge(ucfirst($a['audience']), 'info') ?></td><td><?= priority_badge($a['priority']) ?></td><td><?= e($a['course_code'] ?: '—') ?></td><td><?= e($a['author_name'] ?: '—') ?></td><td class="nowrap" data-sort="<?= e($a['created_at']) ?>"><?= e(fmt_date($a['created_at'])) ?></td>
    <td class="text-right"><div class="actions" style="justify-content:flex-end"><button class="btn btn-sm btn-light" data-open-modal="annModal" data-title="Edit announcement" data-fill="<?= json_attr($fill) ?>"><?= icon('edit', 14) ?></button>
      <form method="post" class="inline-form" data-confirm="Delete this announcement?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="btn btn-sm btn-light text-danger" type="submit"><?= icon('trash', 14) ?></button></form></div></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></div>

<?php modal_start('annModal', 'Publish announcement', 'lg'); ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="0">
  <div class="form-grid">
    <div class="form-group full"><label>Title <span class="req">*</span></label><input type="text" name="title" required maxlength="180"></div>
    <div class="form-group"><label>Audience</label><select name="audience"><option value="all">Everyone</option><option value="students">Students only</option><option value="teachers">Faculty only</option></select></div>
    <div class="form-group"><label>Priority</label><select name="priority"><option value="normal">Normal</option><option value="important">Important</option><option value="urgent">Urgent</option></select></div>
    <div class="form-group full"><label>Specific course (optional)</label><select name="course_id"><?= options($courses, 'id', 'l', null, 'Not course-specific') ?></select><div class="hint">If you choose a course, only students enrolled in it are notified.</div></div>
    <div class="form-group full"><label>Message <span class="req">*</span></label><textarea name="body" rows="6" required></textarea></div>
  </div>
  <div class="form-actions"><button type="button" class="btn btn-light" data-close-modal>Cancel</button><button class="btn" type="submit">Save &amp; publish</button></div>
</form>
<?php modal_end(); ?>
<?php layout_end(); ?>
