<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');

if (is_post()) {
    csrf_check();
    $action = post('action');
    $id = post_int('id');
    if ($action === 'save') {
        $name = post('name');
        $start = post('start_date');
        $end = post('end_date');
        $err = [];
        if (mb_strlen($name) < 3) {
            $err[] = 'Please enter a semester name.';
        }
        if (!strtotime($start) || !strtotime($end) || strtotime($end) <= strtotime($start)) {
            $err[] = 'Please provide valid dates (end date must be after the start date).';
        }
        if ($err) {
            flash('danger', implode(' ', $err));
        } else {
            $cur = post('is_current') ? 1 : 0;
            if ($id) {
                q('UPDATE semesters SET name = ?, start_date = ?, end_date = ? WHERE id = ?', [$name, $start, $end, $id]);
            } else {
                q('INSERT INTO semesters (name, start_date, end_date, is_current) VALUES (?,?,?,0)', [$name, $start, $end]);
                $id = last_id();
            }
            if ($cur) {
                q('UPDATE semesters SET is_current = 0');
                q('UPDATE semesters SET is_current = 1 WHERE id = ?', [$id]);
            }
            log_activity('semester_save', 'Saved semester ' . $name);
            flash('success', 'Semester saved.');
        }
    } elseif ($action === 'current') {
        q('UPDATE semesters SET is_current = 0');
        q('UPDATE semesters SET is_current = 1 WHERE id = ?', [$id]);
        log_activity('semester_current', 'Changed current semester');
        flash('success', 'Current semester updated.');
    } elseif ($action === 'delete') {
        $n = (int) fetch_val('SELECT COUNT(*) FROM courses WHERE semester_id = ?', [$id]);
        if ($n) {
            flash('warning', 'This semester has ' . $n . ' course(s). Move or delete them first.');
        } else {
            q('DELETE FROM semesters WHERE id = ?', [$id]);
            flash('success', 'Semester deleted.');
        }
    }
    redirect('admin/semesters.php');
}

$rows = fetch_all('SELECT s.*, (SELECT COUNT(*) FROM courses WHERE semester_id = s.id) AS courses FROM semesters s ORDER BY s.start_date DESC');

layout_start('Semesters', 'semesters');
page_header('Semesters', 'Define academic terms and choose which one is current.', '<button class="btn" data-open-modal="semModal" data-new data-title="Add semester">' . icon('plus', 16) . ' Add semester</button>');
?>
<div class="card"><?php if (!$rows): ?><?= empty_state('No semesters', '', 'layers') ?><?php else: ?><div class="table-wrap"><table class="table"><thead><tr><th>Semester</th><th>Start</th><th>End</th><th>Progress</th><th>Courses</th><th>Status</th><th class="text-right">Actions</th></tr></thead><tbody>
<?php foreach ($rows as $s): $fill = ['id' => $s['id'], 'name' => $s['name'], 'start_date' => $s['start_date'], 'end_date' => $s['end_date'], 'is_current' => $s['is_current']]; $p = semester_progress($s); ?>
  <tr><td><strong><?= e($s['name']) ?></strong></td><td><?= e(fmt_date($s['start_date'])) ?></td><td><?= e(fmt_date($s['end_date'])) ?></td><td style="min-width:140px"><small><?= $p ?>%</small><?= progress_bar($p, 'primary') ?></td><td><?= (int) $s['courses'] ?></td>
    <td><?= $s['is_current'] ? badge('Current', 'success') : (strtotime($s['end_date']) < time() ? badge('Completed', 'muted') : badge('Upcoming', 'info')) ?></td>
    <td class="text-right"><div class="actions" style="justify-content:flex-end"><?php if (!$s['is_current']): ?><form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="current"><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><button class="btn btn-sm btn-light" type="submit">Set as current</button></form><?php endif; ?>
      <button class="btn btn-sm btn-light" data-open-modal="semModal" data-title="Edit semester" data-fill="<?= json_attr($fill) ?>"><?= icon('edit', 14) ?></button>
      <form method="post" class="inline-form" data-confirm="Delete this semester?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><button class="btn btn-sm btn-light text-danger" type="submit"><?= icon('trash', 14) ?></button></form></div></td></tr>
<?php endforeach; ?></tbody></table></div><?php endif; ?></div>

<?php modal_start('semModal', 'Add semester', 'sm'); ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="0">
  <div class="form-group"><label>Name <span class="req">*</span></label><input type="text" name="name" required maxlength="80" placeholder="Fall 2026"></div>
  <div class="form-grid"><div class="form-group"><label>Start date <span class="req">*</span></label><input type="date" name="start_date" required></div><div class="form-group"><label>End date <span class="req">*</span></label><input type="date" name="end_date" required></div></div>
  <div class="form-group"><label style="display:flex;gap:8px;align-items:center;margin:0"><input type="checkbox" name="is_current" value="1"> Make this the current semester</label></div>
  <div class="form-actions"><button type="button" class="btn btn-light" data-close-modal>Cancel</button><button class="btn" type="submit">Save semester</button></div>
</form>
<?php modal_end(); ?>
<?php layout_end(); ?>
