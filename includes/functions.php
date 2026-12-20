<?php
/**
 * Student Portal - core helpers: sessions, CSRF, authentication, uploads.
 */
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/db.php';

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') == 443);
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

/* ---------------------------- SESSION ---------------------------- */
if (session_status() === PHP_SESSION_NONE) {
    session_name('SP_SESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

if (!empty($_SESSION['uid'])) {
    if (isset($_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity']) > SESSION_LIFETIME) {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['flash'][] = ['type' => 'warning', 'msg' => 'Your session expired due to inactivity. Please sign in again.'];
    } else {
        $_SESSION['last_activity'] = time();
    }
}

/* ----------------------------- BASICS ----------------------------- */
function e($v): string
{
    return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function redirect(string $path)
{
    if (!preg_match('#^https?://#i', $path)) {
        $path = url($path);
    }
    header('Location: ' . $path);
    exit;
}

function flash(string $type, string $msg): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

function flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_array($v) ? $default : trim((string) $v);
}

function post_int(string $key, int $default = 0): int
{
    return isset($_POST[$key]) && !is_array($_POST[$key]) ? (int) $_POST[$key] : $default;
}

function get_str(string $key, string $default = ''): string
{
    $v = $_GET[$key] ?? $default;
    return is_array($v) ? $default : trim((string) $v);
}

function get_int(string $key, int $default = 0): int
{
    return isset($_GET[$key]) && !is_array($_GET[$key]) ? (int) $_GET[$key] : $default;
}

/* ------------------------------ CSRF ------------------------------ */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $t = $_POST['csrf_token'] ?? '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(419);
        exit('Your security token has expired. Please go back, refresh the page and try again.');
    }
}

/* --------------------------- VALIDATION --------------------------- */
function valid_email(string $email): bool
{
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL) && strlen($email) <= 150;
}

function password_errors(string $pw): array
{
    $errors = [];
    if (strlen($pw) < PASSWORD_MIN_LENGTH) {
        $errors[] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long.';
    }
    if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) {
        $errors[] = 'Password must contain at least one letter and one number.';
    }
    return $errors;
}

function email_exists(string $email, int $exceptUserId = 0): bool
{
    return (bool) fetch_val('SELECT COUNT(*) FROM users WHERE email = ? AND id <> ?', [strtolower($email), $exceptUserId]);
}

/* ------------------------- AUTHENTICATION ------------------------- */
function auth_id(): int
{
    return (int) ($_SESSION['uid'] ?? 0);
}

function current_user(): ?array
{
    static $cache = [];
    $id = auth_id();
    if (!$id) {
        return null;
    }
    if (!array_key_exists($id, $cache)) {
        $cache[$id] = fetch_one("SELECT * FROM users WHERE id = ? AND status = 'active'", [$id]);
    }
    if (!$cache[$id]) {
        unset($_SESSION['uid'], $_SESSION['role']);
        return null;
    }
    return $cache[$id];
}

function dashboard_url(string $role): string
{
    return $role . '/dashboard.php';
}

function require_role(string $role): array
{
    $u = current_user();
    if (!$u) {
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
            $_SESSION['next'] = $_SERVER['REQUEST_URI'] ?? '';
        }
        flash('warning', 'Please sign in to continue.');
        redirect('login.php?role=' . urlencode($role));
    }
    if ($u['role'] !== $role) {
        flash('danger', 'You do not have permission to access that area.');
        redirect(dashboard_url($u['role']));
    }
    return $u;
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        flash('warning', 'Please sign in to continue.');
        redirect('login.php');
    }
    return $u;
}

function log_activity(string $action, string $details = '', ?int $userId = null): void
{
    try {
        $uid = $userId ?? (auth_id() ?: null);
        q('INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (?,?,?,?)', [$uid, $action, mb_substr($details, 0, 250), client_ip()]);
    } catch (Throwable $e) {
        // logging must never break the application
    }
}

function login_blocked(string $email): bool
{
    $byEmail = (int) fetch_val('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND attempted_at > (NOW() - INTERVAL 15 MINUTE)', [$email]);
    $byIp = (int) fetch_val('SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND attempted_at > (NOW() - INTERVAL 15 MINUTE)', [client_ip()]);
    return $byEmail >= MAX_LOGIN_ATTEMPTS || $byIp >= MAX_LOGIN_ATTEMPTS * 4;
}

/** Returns [bool success, string error] */
function attempt_login(string $email, string $password, string $role): array
{
    $email = strtolower(trim($email));
    if (!valid_email($email) || $password === '') {
        return [false, 'Please enter a valid e-mail address and password.'];
    }
    if (login_blocked($email)) {
        return [false, 'Too many failed attempts. Please wait 15 minutes before trying again.'];
    }
    $u = fetch_one('SELECT * FROM users WHERE email = ? AND role = ?', [$email, $role]);
    $dummy = '$2y$10$usesomesillystringforsaltandthenhashedpasswordxxxxxxxxxxxxxxxx';
    $ok = password_verify($password, $u['password_hash'] ?? $dummy);
    if (!$u || !$ok) {
        q('INSERT INTO login_attempts (email, ip_address) VALUES (?,?)', [$email, client_ip()]);
        log_activity('login_failed', 'Failed ' . $role . ' login for ' . $email, $u ? (int) $u['id'] : null);
        return [false, 'Invalid e-mail address or password for this account type.'];
    }
    if ($u['status'] === 'pending') {
        return [false, 'Your account is awaiting administrator approval.'];
    }
    if ($u['status'] !== 'active') {
        return [false, 'Your account has been deactivated. Please contact the administrator.'];
    }
    if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
        q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $u['id']]);
    }
    q('DELETE FROM login_attempts WHERE email = ?', [$email]);
    login_user($u);
    return [true, ''];
}

function login_user(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $u['id'];
    $_SESSION['role'] = $u['role'];
    $_SESSION['last_activity'] = time();
    unset($_SESSION['csrf']);
    q('UPDATE users SET last_login = NOW() WHERE id = ?', [$u['id']]);
    log_activity('login', ucfirst($u['role']) . ' signed in', (int) $u['id']);
}

function logout_user(): void
{
    if (auth_id()) {
        log_activity('logout', 'Signed out');
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/* ---------------------------- ACCOUNTS ---------------------------- */
function create_user(string $role, string $name, string $email, string $password, string $phone = '', string $status = 'active'): int
{
    q(
        'INSERT INTO users (role, full_name, email, password_hash, phone, status) VALUES (?,?,?,?,?,?)',
        [$role, $name, strtolower($email), password_hash($password, PASSWORD_DEFAULT), $phone !== '' ? $phone : null, $status]
    );
    return last_id();
}

function next_student_no(): string
{
    $n = (int) fetch_val('SELECT COUNT(*) FROM students') + 1;
    do {
        $no = 'STU-' . date('Y') . '-' . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
        $n++;
    } while (fetch_val('SELECT COUNT(*) FROM students WHERE student_no = ?', [$no]));
    return $no;
}

function next_employee_no(): string
{
    $n = (int) fetch_val('SELECT COUNT(*) FROM teachers') + 1;
    do {
        $no = 'EMP-' . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
        $n++;
    } while (fetch_val('SELECT COUNT(*) FROM teachers WHERE employee_no = ?', [$no]));
    return $no;
}

/** Creates users + students rows. Returns the new student id. */
function create_student_account(string $name, string $email, string $password, array $x = []): int
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $uid = create_user('student', $name, $email, $password, (string) ($x['phone'] ?? ''), (string) ($x['status'] ?? 'active'));
        $no = trim((string) ($x['student_no'] ?? '')) ?: next_student_no();
        q(
            'INSERT INTO students (user_id, student_no, department_id, semester_no, program, admission_year, interests) VALUES (?,?,?,?,?,?,?)',
            [$uid, $no, ($x['department_id'] ?? 0) ?: null, max(1, min(12, (int) ($x['semester_no'] ?? 1))), ($x['program'] ?? '') ?: null, (int) ($x['admission_year'] ?? date('Y')), ($x['interests'] ?? '') ?: null]
        );
        $sid = last_id();
        $pdo->commit();
        return $sid;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** Creates users + teachers rows. Returns the new teacher id. */
function create_teacher_account(string $name, string $email, string $password, array $x = []): int
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $uid = create_user('teacher', $name, $email, $password, (string) ($x['phone'] ?? ''), (string) ($x['status'] ?? 'active'));
        $no = trim((string) ($x['employee_no'] ?? '')) ?: next_employee_no();
        q(
            'INSERT INTO teachers (user_id, employee_no, department_id, designation, qualification, specialization) VALUES (?,?,?,?,?,?)',
            [$uid, $no, ($x['department_id'] ?? 0) ?: null, ($x['designation'] ?? '') ?: 'Lecturer', ($x['qualification'] ?? '') ?: null, ($x['specialization'] ?? '') ?: null]
        );
        $tid = last_id();
        $pdo->commit();
        return $tid;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function student_profile(?int $userId = null): ?array
{
    static $cache = [];
    $uid = $userId ?? auth_id();
    if (!isset($cache[$uid])) {
        $cache[$uid] = fetch_one(
            'SELECT s.*, u.full_name, u.email, u.phone, u.avatar, u.status, d.name AS department_name, d.code AS department_code
             FROM students s JOIN users u ON u.id = s.user_id LEFT JOIN departments d ON d.id = s.department_id
             WHERE s.user_id = ?',
            [$uid]
        );
    }
    return $cache[$uid];
}

function teacher_profile(?int $userId = null): ?array
{
    static $cache = [];
    $uid = $userId ?? auth_id();
    if (!isset($cache[$uid])) {
        $cache[$uid] = fetch_one(
            'SELECT t.*, u.full_name, u.email, u.phone, u.avatar, u.status, d.name AS department_name, d.code AS department_code
             FROM teachers t JOIN users u ON u.id = t.user_id LEFT JOIN departments d ON d.id = t.department_id
             WHERE t.user_id = ?',
            [$uid]
        );
    }
    return $cache[$uid];
}

/* --------------------------- NOTIFICATIONS ------------------------ */
function notify(int $userId, string $title, string $message, string $link = ''): void
{
    q('INSERT INTO notifications (user_id, title, message, link) VALUES (?,?,?,?)', [$userId, mb_substr($title, 0, 150), mb_substr($message, 0, 500), $link !== '' ? $link : null]);
}

/** Notify every student enrolled in a course. */
function notify_course_students(int $courseId, string $title, string $message, string $link = ''): int
{
    $st = q(
        "INSERT INTO notifications (user_id, title, message, link)
         SELECT s.user_id, ?, ?, ? FROM enrollments e JOIN students s ON s.id = e.student_id
         WHERE e.course_id = ? AND e.status = 'enrolled'",
        [mb_substr($title, 0, 150), mb_substr($message, 0, 500), $link !== '' ? $link : null, $courseId]
    );
    return $st->rowCount();
}

function unread_notifications(int $userId): int
{
    return (int) fetch_val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$userId]);
}

/* ----------------------------- UPLOADS ---------------------------- */
function upload_error_message(int $code): string
{
    switch ($code) {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return 'The file is larger than the allowed upload size.';
        case UPLOAD_ERR_PARTIAL:
            return 'The file was only partially uploaded. Please try again.';
        case UPLOAD_ERR_NO_TMP_DIR:
        case UPLOAD_ERR_CANT_WRITE:
            return 'The server could not store the uploaded file.';
        default:
            return 'File upload failed.';
    }
}

/**
 * Validates and stores an uploaded file under /uploads/<dir>.
 * Returns ['ok'=>bool, 'none'=>bool, 'error'=>string, 'path','name','size','ext'].
 */
function save_upload(string $field, string $dir, array $allowedExt, int $maxMb = MAX_UPLOAD_MB): array
{
    if (empty($_FILES[$field]) || !is_array($_FILES[$field]) || (int) $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'none' => true, 'error' => 'Please choose a file to upload.'];
    }
    $f = $_FILES[$field];
    if (is_array($f['error'])) {
        return ['ok' => false, 'none' => false, 'error' => 'Invalid upload.'];
    }
    if ((int) $f['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'none' => false, 'error' => upload_error_message((int) $f['error'])];
    }
    if ($f['size'] > $maxMb * 1048576) {
        return ['ok' => false, 'none' => false, 'error' => "File is too large (max {$maxMb} MB)."];
    }
    $ext = strtolower(pathinfo((string) $f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) {
        return ['ok' => false, 'none' => false, 'error' => 'File type not allowed. Allowed: ' . strtoupper(implode(', ', $allowedExt)) . '.'];
    }
    if (!is_uploaded_file($f['tmp_name'])) {
        return ['ok' => false, 'none' => false, 'error' => 'Invalid upload.'];
    }
    if (function_exists('finfo_open')) {
        $fi = finfo_open(FILEINFO_MIME_TYPE);
        $mime = (string) finfo_file($fi, $f['tmp_name']);
        finfo_close($fi);
        if (preg_match('/php|x-httpd|x-sh|x-msdownload|x-executable|javascript|html/i', $mime)) {
            return ['ok' => false, 'none' => false, 'error' => 'This file content is not allowed.'];
        }
    }
    $destDir = UPLOAD_DIR . '/' . $dir;
    if (!is_dir($destDir) && !@mkdir($destDir, 0755, true)) {
        return ['ok' => false, 'none' => false, 'error' => 'Upload folder is not writable.'];
    }
    $stored = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $destDir . '/' . $stored)) {
        return ['ok' => false, 'none' => false, 'error' => 'Could not save the uploaded file. Check folder permissions.'];
    }
    $clean = preg_replace('/[^\w\-. ()]+/u', '_', basename((string) $f['name']));
    return ['ok' => true, 'none' => false, 'error' => '', 'path' => $dir . '/' . $stored, 'name' => mb_substr($clean, 0, 200), 'size' => (int) $f['size'], 'ext' => $ext];
}

function delete_upload(?string $relPath): void
{
    if (!$relPath || strpos($relPath, 'samples/') === 0) {
        return; // never delete bundled sample files
    }
    $base = realpath(UPLOAD_DIR);
    $full = realpath(UPLOAD_DIR . '/' . $relPath);
    if ($base && $full && strpos($full, $base) === 0 && is_file($full)) {
        @unlink($full);
    }
}

function download_url(string $type, int $id, bool $inline = false): string
{
    return url('download.php?type=' . urlencode($type) . '&id=' . $id . ($inline ? '&inline=1' : ''));
}

function human_filesize($bytes): string
{
    $bytes = (float) $bytes;
    if ($bytes >= 1048576) {
        return round($bytes / 1048576, 1) . ' MB';
    }
    if ($bytes >= 1024) {
        return round($bytes / 1024) . ' KB';
    }
    return (int) $bytes . ' B';
}

/* ----------------------------- FORMATS ---------------------------- */
function fmt_date($d, string $format = 'M j, Y'): string
{
    if (!$d) {
        return '—';
    }
    $t = strtotime((string) $d);
    return $t ? date($format, $t) : '—';
}

function fmt_datetime($d): string
{
    return fmt_date($d, 'M j, Y · g:i A');
}

function fmt_time($t): string
{
    return $t ? date('g:i A', strtotime((string) $t)) : '—';
}

function time_ago($d): string
{
    $t = strtotime((string) $d);
    if (!$t) {
        return '';
    }
    $diff = time() - $t;
    if ($diff < 60) {
        return 'just now';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . ' min ago';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . ' hr ago';
    }
    if ($diff < 604800) {
        return floor($diff / 86400) . ' day' . (floor($diff / 86400) > 1 ? 's' : '') . ' ago';
    }
    return fmt_date($d);
}

function days_until($d): int
{
    return (int) floor((strtotime((string) $d) - time()) / 86400);
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $s = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $s .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $s ?: '?';
}

function excerpt(string $s, int $len = 140): string
{
    $s = trim(preg_replace('/\s+/', ' ', strip_tags($s)));
    return mb_strlen($s) > $len ? mb_substr($s, 0, $len - 1) . '…' : $s;
}

function fmt_num($n, int $dec = 1): string
{
    return $n === null ? '—' : number_format((float) $n, $dec);
}

function csv_download(string $filename, array $header, array $rows): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $header);
    foreach ($rows as $r) {
        fputcsv($out, array_values($r));
    }
    fclose($out);
    exit;
}

require_once __DIR__ . '/academic.php';
require_once __DIR__ . '/ui.php';
require_once __DIR__ . '/components.php';
