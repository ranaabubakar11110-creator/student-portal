<?php
/**
 * Secure file delivery. Files live in /uploads (blocked from direct web access)
 * and are only served after checking that the signed-in user may access them.
 */
require_once __DIR__ . '/includes/functions.php';

$user = current_user();
if (!$user) {
    http_response_code(403);
    exit('Please sign in to download files.');
}
$type = get_str('type');
$id = get_int('id');
$inline = get_int('inline') === 1;
$path = null;
$name = 'file';
$allowed = false;

function enrolled_in(int $userId, int $courseId): bool
{
    return (bool) fetch_val(
        "SELECT COUNT(*) FROM enrollments e JOIN students s ON s.id = e.student_id WHERE s.user_id = ? AND e.course_id = ? AND e.status <> 'dropped'",
        [$userId, $courseId]
    );
}

function teaches(int $userId, int $courseId): bool
{
    return (bool) fetch_val('SELECT COUNT(*) FROM courses c JOIN teachers t ON t.id = c.teacher_id WHERE t.user_id = ? AND c.id = ?', [$userId, $courseId]);
}

if ($type === 'material') {
    $r = fetch_one('SELECT * FROM course_materials WHERE id = ?', [$id]);
    if ($r) {
        $path = $r['file_path'];
        $name = $r['original_name'];
        $cid = (int) $r['course_id'];
        $allowed = $user['role'] === 'admin' || ($user['role'] === 'teacher' && teaches((int) $user['id'], $cid)) || ($user['role'] === 'student' && enrolled_in((int) $user['id'], $cid));
    }
} elseif ($type === 'assignment') {
    $r = fetch_one('SELECT * FROM assignments WHERE id = ?', [$id]);
    if ($r && $r['attachment_path']) {
        $path = $r['attachment_path'];
        $name = $r['attachment_name'] ?: 'assignment';
        $cid = (int) $r['course_id'];
        $allowed = $user['role'] === 'admin' || ($user['role'] === 'teacher' && teaches((int) $user['id'], $cid)) || ($user['role'] === 'student' && enrolled_in((int) $user['id'], $cid));
    }
} elseif ($type === 'submission') {
    $r = fetch_one(
        'SELECT sub.*, a.course_id, s.user_id AS student_user FROM assignment_submissions sub
         JOIN assignments a ON a.id = sub.assignment_id JOIN students s ON s.id = sub.student_id WHERE sub.id = ?',
        [$id]
    );
    if ($r) {
        $path = $r['file_path'];
        $name = $r['original_name'];
        $allowed = $user['role'] === 'admin' || ($user['role'] === 'teacher' && teaches((int) $user['id'], (int) $r['course_id'])) || ((int) $r['student_user'] === (int) $user['id']);
    }
} elseif ($type === 'avatar') {
    $r = fetch_one('SELECT avatar FROM users WHERE id = ?', [$id]);
    if ($r && $r['avatar']) {
        $path = $r['avatar'];
        $name = 'avatar';
        $allowed = true;
        $inline = true;
    }
}

if (!$path || !$allowed) {
    http_response_code($path ? 403 : 404);
    exit($path ? 'You do not have permission to access this file.' : 'File not found.');
}

$base = realpath(UPLOAD_DIR);
$full = realpath(UPLOAD_DIR . '/' . $path);
if (!$base || !$full || strpos($full, $base) !== 0 || !is_file($full)) {
    http_response_code(404);
    exit('The file is no longer available on the server.');
}

$ext = strtolower(pathinfo($full, PATHINFO_EXTENSION));
$mimes = [
    'pdf' => 'application/pdf', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp',
    'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'ppt' => 'application/vnd.ms-powerpoint', 'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'xls' => 'application/vnd.ms-excel', 'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'txt' => 'text/plain', 'csv' => 'text/csv', 'zip' => 'application/zip', 'rar' => 'application/vnd.rar',
];
$mime = $mimes[$ext] ?? 'application/octet-stream';
$canInline = in_array($ext, ['pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp'], true);
$disposition = ($inline && $canInline) ? 'inline' : 'attachment';

if ($type === 'material' || $type === 'assignment') {
    log_activity('download', 'Downloaded ' . $type . ' #' . $id);
}

while (ob_get_level()) {
    ob_end_clean();
}
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($full));
header('Content-Disposition: ' . $disposition . '; filename="' . str_replace(['"', "\r", "\n"], '', $name) . '"');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox");
header('Cache-Control: private, max-age=600');
readfile($full);
exit;
