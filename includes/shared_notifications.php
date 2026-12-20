<?php
/**
 * Shared notification centre (included by student/, teacher/ and admin/ notifications.php).
 * Expects require_role() to have been called by the wrapper.
 */
$me = current_user();
$role = $me['role'];
$uid = (int) $me['id'];

if (is_post()) {
    csrf_check();
    $a = post('action');
    if ($a === 'read_all') {
        q('UPDATE notifications SET is_read = 1 WHERE user_id = ?', [$uid]);
        flash('success', 'All notifications marked as read.');
    } elseif ($a === 'read') {
        q('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?', [post_int('id'), $uid]);
    } elseif ($a === 'delete') {
        q('DELETE FROM notifications WHERE id = ? AND user_id = ?', [post_int('id'), $uid]);
    } elseif ($a === 'clear_read') {
        q('DELETE FROM notifications WHERE user_id = ? AND is_read = 1', [$uid]);
        flash('success', 'Read notifications cleared.');
    }
    redirect($role . '/notifications.php');
}

if ($open = get_int('open')) {
    $n = fetch_one('SELECT * FROM notifications WHERE id = ? AND user_id = ?', [$open, $uid]);
    if ($n) {
        q('UPDATE notifications SET is_read = 1 WHERE id = ?', [$open]);
        if ($n['link']) {
            redirect($n['link']);
        }
    }
    redirect($role . '/notifications.php');
}

$list = fetch_all('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 100', [$uid]);
$unread = count(array_filter($list, function ($n) {
    return !$n['is_read'];
}));

layout_start('Notifications', 'notifications');
page_header('Notifications', $unread ? "You have {$unread} unread notification" . ($unread > 1 ? 's' : '') . '.' : 'You are all caught up.',
    '<form method="post" class="inline-form">' . csrf_field() . '<input type="hidden" name="action" value="read_all"><button class="btn btn-light" type="submit">' . icon('check', 16) . ' Mark all as read</button></form>'
    . '<form method="post" class="inline-form" data-confirm="Delete all read notifications?">' . csrf_field() . '<input type="hidden" name="action" value="clear_read"><button class="btn btn-light" type="submit">' . icon('trash', 16) . ' Clear read</button></form>');
?>
<div class="card"><?php if (!$list): ?><?= empty_state('No notifications', 'New alerts about assignments, grades and announcements will appear here.', 'bell') ?><?php else: ?>
  <ul class="list"><?php foreach ($list as $n): ?>
    <li class="<?= $n['is_read'] ? '' : 'unread' ?>"><div class="stat-icon bg-<?= $n['is_read'] ? 'info' : 'primary' ?>" style="width:38px;height:38px;border-radius:10px"><?= icon('bell', 18) ?></div>
      <div class="grow"><a class="title" href="<?= e(url($role . '/notifications.php?open=' . $n['id'])) ?>"><?= e($n['title']) ?></a><span class="meta"><?= e($n['message']) ?></span><span class="meta"><?= e(fmt_datetime($n['created_at'])) ?> (<?= e(time_ago($n['created_at'])) ?>)</span></div>
      <div class="actions">
        <?php if (!$n['is_read']): ?><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="read"><input type="hidden" name="id" value="<?= (int) $n['id'] ?>"><button class="icon-btn" title="Mark as read" type="submit"><?= icon('check', 18) ?></button></form><?php endif; ?>
        <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $n['id'] ?>"><button class="icon-btn" title="Delete" type="submit"><?= icon('trash', 18) ?></button></form>
      </div></li><?php endforeach; ?></ul><?php endif; ?></div>
<?php layout_end(); ?>
