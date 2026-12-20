<?php
require_once __DIR__ . '/../includes/functions.php';
$user = require_role('student');
$stu = student_profile();
$list = student_announcements((int) $stu['id']);

layout_start('Announcements', 'announcements');
page_header('Academic Announcements', 'News from the university and from your course instructors.');
?>
<div class="card"><?php if (!$list): ?><?= empty_state('No announcements yet', '', 'megaphone') ?><?php else: ?><ul class="list"><?php foreach ($list as $a) { echo announcement_li($a); } ?></ul><?php endif; ?></div>
<?php layout_end(); ?>
