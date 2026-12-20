<?php
/**
 * Database layer (PDO + prepared statements everywhere).
 */
require_once __DIR__ . '/../config/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    try {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        // keep MySQL NOW() in sync with the PHP timezone
        $pdo->exec("SET time_zone = '" . date('P') . "'");
    } catch (PDOException $e) {
        http_response_code(500);
        $detail = DEBUG_MODE ? '<pre>' . htmlspecialchars($e->getMessage()) . '</pre>' : '';
        echo '<!doctype html><html><head><meta charset="utf-8"><title>Database error</title>'
            . '<style>body{font-family:Segoe UI,Arial,sans-serif;background:#f1f5f9;display:grid;place-items:center;min-height:100vh;margin:0}'
            . '.b{background:#fff;padding:36px 40px;border-radius:14px;max-width:560px;box-shadow:0 10px 30px rgba(0,0,0,.08)}'
            . 'h1{margin:0 0 10px;color:#b91c1c;font-size:22px}code{background:#e2e8f0;padding:2px 6px;border-radius:4px}</style></head><body><div class="b">'
            . '<h1>Cannot connect to the database</h1>'
            . '<p>Please make sure MySQL is running, that you imported <code>database/student_portal.sql</code> '
            . 'and that the credentials in <code>config/config.php</code> are correct.</p>' . $detail . '</div></body></html>';
        exit;
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function fetch_all(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function fetch_one(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}

function fetch_val(string $sql, array $params = [])
{
    $r = q($sql, $params)->fetchColumn();
    return $r === false ? null : $r;
}

function last_id(): int
{
    return (int) db()->lastInsertId();
}
