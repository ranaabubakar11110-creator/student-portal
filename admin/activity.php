<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');
$action = get_str('action');
$uid = get_int('user_id');

if (is_post()) {
    csrf_check();
    if (post('do') === 'purge') {
        $n = q('DELETE FROM activity_logs WHERE created_at < (NOW() - INTERVAL 90 DAY)')->rowCount();
        q('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
        q('DELETE FROM password_resets WHERE expires_at < NOW()');
        log_activity('maintenance', 'Purged ' . $n . ' old log entries');
        flash('success', 'Maintenance complete: ' . $n . ' old log entries removed.');
    }
    redirect('admin/activity.php');
}

$sql = 'SELECT l.*, u.full_name, u.role FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id WHERE 1 = 1';
$params = [];
if ($action !== '') {
    $sql .= ' AND l.action = ?';
    $params[] = $action;
}
if ($uid) {
    $sql .= ' AND l.user_id = ?';
    $params[] = $uid;
}
$logs = fetch_all($sql . ' ORDER BY l.created_at DESC, l.id DESC LIMIT 300', $params);
$actions = fetch_all('SELECT DISTINCT action AS a FROM activity_logs ORDER BY action');
$users = fetch_all('SELECT id, CONCAT(full_name, \' (\', role, \')\') AS l FROM users ORDER BY full_name');
$sys = [
    'PHP version' => PHP_VERSION,
    'Database' => (string) fetch_val('SELECT VERSION()'),
    'Server time' => date('M j, Y g:i A'),
    'Time zone' => APP_TIMEZONE,
    'Active sessions (24h)' => (int) fetch_val('SELECT COUNT(*) FROM users WHERE last_login > (NOW() - INTERVAL 1 DAY)') . ' users signed in',
    'Failed logins (24h)' => (int) fetch_val("SELECT COUNT(*) FROM activity_logs WHERE action = 'login_failed' AND created_at > (NOW() - INTERVAL 1 DAY)"),
    'Max upload size' => MAX_UPLOAD_MB . ' MB (PHP limit ' . ini_get('upload_max_filesize') . ')',
];
$size = 0;
if (is_dir(UPLOAD_DIR)) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(UPLOAD_DIR, FilesystemIterator::SKIP_DOTS)) as $f) {
        if ($f->isFile()) {
            $size += $f->getSize();
        }
    }
}
$sys['Uploads storage'] = human_filesize($size);

layout_start('System Activity', 'activity');
page_header('System Activity & Health', 'Audit trail of important actions and a snapshot of the server.', '<form method="post" class="inline-form" data-confirm="Remove log entries older than 90 days?">' . csrf_field() . '<input type="hidden" name="do" value="purge"><button class="btn btn-light" type="submit">' . icon('trash', 16) . ' Clean old logs</button></form>');
?>
<div class="grid grid-main">
  <div>
    <form class="filter-bar" method="get">
      <div class="form-group"><label>Action</label><select name="action" data-autosubmit><option value="">All actions</option><?php foreach ($actions as $a): ?><option value="<?= e($a['a']) ?>" <?= $action === $a['a'] ? 'selected' : '' ?>><?= e($a['a']) ?></option><?php endforeach; ?></select></div>
      <div class="form-group"><label>User</label><select name="user_id" data-autosubmit><?= options($users, 'id', 'l', $uid ?: null, 'All users') ?></select></div>
    </form>
    <div class="card"><?php if (!$logs): ?><?= empty_state('No activity recorded', '', 'activity') ?><?php else: ?><div class="table-wrap"><table class="table" data-table="15"><thead><tr><th class="sortable">When</th><th class="sortable">User</th><th>Action</th><th>Details</th><th>IP</th></tr></thead><tbody>
    <?php foreach ($logs as $l): $bad = strpos($l['action'], 'fail') !== false; ?><tr><td class="nowrap" data-sort="<?= e($l['created_at']) ?>"><?= e(fmt_datetime($l['created_at'])) ?></td><td><?= e($l['full_name'] ?: 'System / guest') ?><?= $l['role'] ? ' <small class="text-muted">(' . e($l['role']) . ')</small>' : '' ?></td><td><?= badge($l['action'], $bad ? 'danger' : 'muted') ?></td><td><?= e($l['details']) ?></td><td><small><?= e($l['ip_address']) ?></small></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
  </div>
  <div class="card"><div class="card-head"><h3>System information</h3></div><div class="card-body"><dl class="kv" style="grid-template-columns:140px 1fr">
    <?php foreach ($sys as $k => $v): ?><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd><?php endforeach; ?></dl></div></div>
</div>
<?php layout_end(); ?>
