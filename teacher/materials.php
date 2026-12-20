<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('teacher');
$tp = teacher_profile();
$tid = (int) $tp['id'];
$courseId = get_int('course_id');
$courses = teacher_courses($tid);
$myIds = array_map('intval', array_column($courses, 'id'));

if (is_post()) {
    csrf_check();
    $action = post('action');
    if ($action === 'upload') {
        $cid = post_int('course_id');
        $title = post('title');
        if (!in_array($cid, $myIds, true)) {
            flash('danger', 'Please choose one of your courses.');
        } elseif (mb_strlen($title) < 2) {
            flash('danger', 'Please enter a title for the material.');
        } else {
            $up = save_upload('file', 'materials', ALLOWED_DOC_EXT);
            if (!$up['ok']) {
                flash('danger', $up['error']);
            } else {
                q('INSERT INTO course_materials (course_id, title, description, file_path, original_name, file_type, file_size, uploaded_by) VALUES (?,?,?,?,?,?,?,?)',
                    [$cid, mb_substr($title, 0, 180), mb_substr(post('description'), 0, 500) ?: null, $up['path'], $up['name'], $up['ext'], $up['size'], $user['id']]);
                $c = fetch_one('SELECT code FROM courses WHERE id = ?', [$cid]);
                $n = notify_course_students($cid, 'New study material: ' . $title, $c['code'] . ' — a new file was added to the course materials.', 'student/course.php?id=' . $cid . '#materials');
                log_activity('material_upload', 'Uploaded "' . $title . '" to ' . $c['code']);
                flash('success', 'Material uploaded and ' . $n . ' student' . ($n === 1 ? '' : 's') . ' notified.');
            }
        }
        redirect('teacher/materials.php?course_id=' . $cid);
    } elseif ($action === 'delete') {
        $m = fetch_one('SELECT m.* FROM course_materials m JOIN courses c ON c.id = m.course_id WHERE m.id = ? AND c.teacher_id = ?', [post_int('id'), $tid]);
        if ($m) {
            delete_upload($m['file_path']);
            q('DELETE FROM course_materials WHERE id = ?', [$m['id']]);
            log_activity('material_delete', 'Deleted material "' . $m['title'] . '"');
            flash('success', 'Material deleted.');
        }
        redirect('teacher/materials.php' . ($courseId ? '?course_id=' . $courseId : ''));
    }
}

$sql = 'SELECT m.*, c.code, c.title AS course_title FROM course_materials m JOIN courses c ON c.id = m.course_id WHERE c.teacher_id = ?';
$params = [$tid];
if ($courseId && in_array($courseId, $myIds, true)) {
    $sql .= ' AND c.id = ?';
    $params[] = $courseId;
}
$materials = fetch_all($sql . ' ORDER BY m.created_at DESC', $params);
$opts = array_map(function ($c) {
    return ['id' => $c['id'], 'l' => $c['code'] . ' — ' . $c['title']];
}, $courses);

layout_start('Course Materials', 'materials');
page_header('Course Materials', 'Upload lecture notes, slides and study resources for your students.', '<button class="btn" data-open-modal="uploadModal">' . icon('upload', 16) . ' Upload material</button>');
?>
<form class="filter-bar" method="get"><div class="form-group"><label>Course</label><select name="course_id" data-autosubmit><?= options($opts, 'id', 'l', $courseId ?: null, 'All my courses') ?></select></div></form>
<div class="card"><?php if (!$materials): ?><?= empty_state('No materials uploaded', 'Use the "Upload material" button to share files with your students.', 'upload') ?><?php else: ?>
<div class="table-wrap"><table class="table" data-table="10"><thead><tr><th>Type</th><th class="sortable">Title</th><th class="sortable">Course</th><th>Size</th><th class="sortable">Uploaded</th><th class="text-right">Actions</th></tr></thead><tbody>
<?php foreach ($materials as $m): ?><tr><td><?= file_badge($m['file_type']) ?></td><td><strong><?= e($m['title']) ?></strong><br><small class="text-muted"><?= e($m['description']) ?></small></td><td><?= e($m['code']) ?></td><td class="nowrap"><?= e(human_filesize($m['file_size'])) ?></td><td class="nowrap" data-sort="<?= e($m['created_at']) ?>"><?= e(fmt_date($m['created_at'])) ?></td>
  <td class="text-right nowrap"><a class="btn btn-sm btn-light" href="<?= e(download_url('material', (int) $m['id'])) ?>"><?= icon('download', 14) ?></a>
    <form method="post" class="inline-form" data-confirm="Delete this material permanently?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><button class="btn btn-sm btn-light text-danger" type="submit"><?= icon('trash', 14) ?></button></form></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>

<?php modal_start('uploadModal', 'Upload course material'); ?>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="upload">
  <div class="form-group"><label>Course <span class="req">*</span></label><select name="course_id" required><?= options($opts, 'id', 'l', $courseId ?: null, 'Select course') ?></select></div>
  <div class="form-group"><label>Title <span class="req">*</span></label><input type="text" name="title" required maxlength="180" placeholder="e.g. Lecture 5 - Binary Trees"></div>
  <div class="form-group"><label>Description</label><textarea name="description" rows="3" maxlength="500"></textarea></div>
  <div class="form-group"><label>File <span class="req">*</span></label><input type="file" name="file" required accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.zip,.rar,.csv,.png,.jpg,.jpeg"><div class="hint">PDF, Word, PowerPoint, Excel, ZIP and images. Max <?= MAX_UPLOAD_MB ?> MB.</div></div>
  <div class="form-actions"><button type="button" class="btn btn-light" data-close-modal>Cancel</button><button class="btn" type="submit"><?= icon('upload', 16) ?> Upload</button></div>
</form>
<?php modal_end(); ?>
<?php layout_end(); ?>
