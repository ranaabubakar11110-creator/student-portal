<?php
/**
 * Router for PHP's built-in web server:
 *
 *     php -S localhost:8000 router.php
 *
 * It does what .htaccess does on Apache: blocks direct access to private folders.
 */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (preg_match('#^/(uploads|config|includes|database)(/|$)#', $path) || preg_match('#\.(sql|md|log|ini)$#i', $path) || preg_match('#/\.[^/]*$#', $path)) {
    http_response_code(403);
    echo 'Forbidden';
    return true;
}
return false; // let the built-in server handle everything else normally
