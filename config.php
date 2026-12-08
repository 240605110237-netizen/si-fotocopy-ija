<?php
declare(strict_types=1);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
date_default_timezone_set('Asia/Jakarta');
const DB_HOST = '127.0.0.1';
const DB_PORT = '3306';
const DB_NAME = 'si_fotocopy_ija';
const DB_USER = 'root';
const DB_PASS = '';
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
    }
    return $pdo;
}
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function rupiah(mixed $n): string
{
    return 'Rp ' . number_format((float) $n, 0, ',', '.');
}
function url(string $page = 'dashboard'): string
{
    return 'index.php?page=' . rawurlencode($page);
}
function go(string $url): never
{
    header('Location: ' . $url);
    exit;
}
function csrf(): string
{
    if (empty($_SESSION['csrf']))
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function check_csrf(): void
{
    if (!hash_equals((string) ($_SESSION['csrf'] ?? ''), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(419);
        exit('Token keamanan tidak valid. Muat ulang halaman.');
    }
}
function logged_in(): bool
{
    return isset($_SESSION['user']);
}
function is_owner(): bool
{
    return ($_SESSION['user']['role'] ?? '') === 'pemilik';
}
function require_login(): void
{
    if (!logged_in())
        go('login.php');
}
function alert(string $msg, string $kind = 'success'): void
{
    $_SESSION['flash'] = ['msg' => $msg, 'kind' => $kind];
}
function fetch_one(string $sql, array $params = []): array|false
{
    $s = db()->prepare($sql);
    $s->execute($params);
    return $s->fetch();
}
function fetch_all(string $sql, array $params = []): array
{
    $s = db()->prepare($sql);
    $s->execute($params);
    return $s->fetchAll();
}
function money_int(mixed $n): int
{
    return max(0, (int) $n);
}
