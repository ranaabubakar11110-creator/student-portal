<?php
/**
 * Student Portal - Configuration
 * -----------------------------------------------------------------
 * Edit the DATABASE section below to match your MySQL / MariaDB setup.
 * With a default XAMPP / WAMP installation no change is required.
 */

/* ---------------------------- DATABASE ---------------------------- */
define('DB_HOST', getenv('SP_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('SP_DB_PORT') ?: '3306');
define('DB_NAME', getenv('SP_DB_NAME') ?: 'student_portal');
define('DB_USER', getenv('SP_DB_USER') ?: 'root');
define('DB_PASS', getenv('SP_DB_PASS') !== false ? getenv('SP_DB_PASS') : '');

/* ------------------------- APPLICATION ---------------------------- */
define('APP_NAME', 'Student Portal');
define('INSTITUTION_NAME', 'Northbridge University');
define('SUPPORT_EMAIL', 'support@studentportal.edu');
define('APP_TIMEZONE', 'UTC');            // e.g. 'Asia/Karachi', 'America/New_York'
define('DEBUG_MODE', false);              // true = show PHP errors (development only)
define('SHOW_DEMO_HINTS', true);          // show the sample login credentials on the sign-in page (turn off in production)

/* --------------------------- SECURITY ----------------------------- */
define('PASSWORD_MIN_LENGTH', 8);
define('SESSION_LIFETIME', 7200);         // idle timeout in seconds (2 hours)
define('MAX_LOGIN_ATTEMPTS', 5);          // failed attempts before a 15 minute lock
define('TEACHER_REQUIRES_APPROVAL', false); // true = new teacher accounts wait for admin approval
define('ALLOW_LATE_SUBMISSIONS', true);   // students may submit after the deadline (flagged as late)

/*
 * Password reset e-mails need a working mail server. On a local machine
 * (XAMPP) there usually is none, so with DEMO mode ON the reset link is
 * displayed on screen instead. Set to false on a real server.
 */
define('RESET_DEMO_MODE', true);
define('RESET_TOKEN_TTL_MINUTES', 30);

/* ----------------------------- UPLOADS ---------------------------- */
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads');
define('MAX_UPLOAD_MB', 10);
define('ALLOWED_DOC_EXT', ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'zip', 'rar', 'csv', 'png', 'jpg', 'jpeg']);
define('ALLOWED_IMAGE_EXT', ['png', 'jpg', 'jpeg', 'gif', 'webp']);

/* ------------------------------------------------------------------
 * Base URL detection (works in /htdocs/student-portal, virtual hosts,
 * and with `php -S localhost:8000` inside the project folder).
 * ------------------------------------------------------------------ */
date_default_timezone_set(APP_TIMEZONE);

if (!defined('BASE_URL')) {
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $appRoot = realpath(dirname(__DIR__));
    $base = '';
    if ($docRoot && $appRoot) {
        $docRoot = str_replace('\\', '/', $docRoot);
        $appRoot = str_replace('\\', '/', $appRoot);
        if (strpos($appRoot, $docRoot) === 0) {
            $base = substr($appRoot, strlen($docRoot));
        }
    }
    define('BASE_URL', rtrim($base, '/'));
}

if (DEBUG_MODE) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED);
}
