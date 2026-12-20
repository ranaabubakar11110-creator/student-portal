<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('admin');

if (is_post()) {
    csrf_check();
    $action = post('action');
    $id = post_int('id');
    if ($action === 'save') {
        $name = post('name');
        $code = strtoupper(preg_replace('/\s+/', '', post('code')));
        $err = [];
        if (mb_strlen($name) < 3) {
            $err[] = 'Please enter the department name.';
        }
        if (!preg_match('/^[A-Z0-9]{2,10}$/', $code)) {
            $err[] = 'Department code must be 2-10 letters or numbers.';
        }
        if (fetch_val('SELECT COUNT(*) FROM departments WHERE (name = ? OR code = ?) AND id <> ?', [$name, $code, $id])) {
            $err[] = 'A department with that name or code already exists.';
        }
        if ($err) {
            flash('danger', implode(' ', $err));
        } elseif ($id) {
            q('UPDATE departments SET name = ?, code = ?, description = ?, head_name = ? WHERE id = ?', [$name, $code, post('description') ?: null, post('head_name') ?: null, $id]);
            log_activity('department_update', 'Updated department ' . $code);
            flash('success', 'Department updated.');
        } else {
            q('INSERT INTO departments (name, code, description, head_name) VALUES (?,?,?,?)', [$name, $code, post('description') ?: null, post('head_name') ?: null]);
            log_activity('department_create', 'Created department ' . $code);
            flash('success', 'Department created.');
        }
    } elseif ($action === 'delete') {
        $d = fetch_one('SELECT d.*, (SELECT COUNT(*) FROM courses WHERE department_id = d.id) AS c, (SELECT COUNT(*) FROM students WHERE department_id = d.id) AS s, (SELECT COUNT(*) FROM teachers WHERE department_id = d.id) AS t FROM departments d WHERE d.id = ?', [$id]);
        if ($d && ($d['c'] || $d['s'] || $d['t'])) {
            flash('warning', 'This department still has ' . $d['c'] . ' course(s), ' . $d['s'] . ' student(s) and ' . $d['t'] . ' teacher(s). Reassign them before deleting.');
        } elseif ($d) {
            q('DELETE FROM departments WHERE id = ?', [$id]);
            log_activity('department_delete', 'Deleted department ' . $d['code']);
            flash('success', 'Department deleted.');
        }
    }
    redirect('admin/departments.php');
}

$rows = fetch_all(
    'SELECT d.*, (SELECT COUNT(*) FROM courses WHERE department_id = d.id) AS courses, (SELECT COUNT(*) FROM students WHERE department_id = d.id) AS students, (SELECT COUNT(*) FROM teachers WHERE department_id = d.id) AS teachers
     FROM departments d ORDER BY d.name'
);

layout_start('Departments', 'departments');
page_header('Academic Departments', count($rows) . ' departments', '<button class="btn" data-open-modal="depModal" data-new data-title="Add department">' . icon('plus', 16) . ' Add department</button>');
?>
<div class="grid grid-3">
<?php foreach ($rows as $i => $d): $fill = ['id' => $d['id'], 'name' => $d['name'], 'code' => $d['code'], 'head_name' => $d['head_name'], 'description' => $d['description']]; ?>
  <div class="card hover" style="margin:0"><div class="card-body"><div class="flex between items-center"><span class="badge badge-primary"><?= e($d['code']) ?></span>
    <div class="actions"><button class="icon-btn" data-open-modal="depModal" data-title="Edit department" data-fill="<?= json_attr($fill) ?>" title="Edit"><?= icon('edit', 17) ?></button>
      <form method="post" class="inline-form" data-confirm="Delete department <?= e($d['name']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $d['id'] ?>"><button class="icon-btn text-danger" type="submit" title="Delete"><?= icon('trash', 17) ?></button></form></div></div>
    <h3 class="mt-1"><?= e($d['name']) ?></h3><p class="text-muted small"><?= e(excerpt((string) $d['description'], 120)) ?></p><p class="small mb-0"><strong>Head:</strong> <?= e($d['head_name'] ?: 'Not assigned') ?></p></div>
    <div class="course-foot"><span class="small"><strong><?= (int) $d['courses'] ?></strong> courses</span><span class="small"><strong><?= (int) $d['students'] ?></strong> students</span><span class="small"><strong><?= (int) $d['teachers'] ?></strong> faculty</span></div></div>
<?php endforeach; ?>
</div>
<?php if (!$rows): ?><div class="card"><?= empty_state('No departments', '', 'briefcase') ?></div><?php endif; ?>

<?php modal_start('depModal', 'Add department'); ?>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="0">
  <div class="form-grid"><div class="form-group"><label>Name <span class="req">*</span></label><input type="text" name="name" required maxlength="120"></div><div class="form-group"><label>Code <span class="req">*</span></label><input type="text" name="code" required maxlength="10" style="text-transform:uppercase" placeholder="CS"></div>
    <div class="form-group full"><label>Head of department</label><input type="text" name="head_name" maxlength="120"></div><div class="form-group full"><label>Description</label><textarea name="description" rows="3"></textarea></div></div>
  <div class="form-actions"><button type="button" class="btn btn-light" data-close-modal>Cancel</button><button class="btn" type="submit">Save department</button></div>
</form>
<?php modal_end(); ?>
<?php layout_end(); ?>
