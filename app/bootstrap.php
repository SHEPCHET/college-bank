<?php
declare(strict_types=1);

$secure = false;
if (isset($_SERVER['HTTPS']) and $_SERVER['HTTPS'] !== 'off') {
    $secure = true;
}
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => $secure,
]);
ini_set('session.use_strict_mode', '1');
session_start();

$storage = getenv('COLLEGE_BANK_STORAGE');
if (!$storage) {
    $storage = dirname(__DIR__) . '/storage';
}
if (!is_dir($storage) and !mkdir($storage, 0770, true) and !is_dir($storage)) {
    throw new RuntimeException('Не удалось создать каталог базы данных.');
}

$dsn = 'sqlite:' . $storage . '/college-bank.sqlite';
$options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
if (class_exists(Pdo\Sqlite::class)) {
    $db = PDO::connect($dsn, null, null, $options);
} else {
    $db = new PDO($dsn, null, null, $options);
}
$db->exec('PRAGMA foreign_keys = ON');
$db->exec('PRAGMA busy_timeout = 5000');
function lower_text(string $text): string
{
    return mb_strtolower($text, 'UTF-8');
}
if ($db instanceof Pdo\Sqlite) {
    $db->createFunction('lower_ru', 'lower_text', 1);
} else {
    $db->sqliteCreateFunction('lower_ru', 'lower_text', 1);
}
$version = (int) $db->query('PRAGMA user_version')->fetchColumn();
if ($version < 4) {
    $db->exec('BEGIN IMMEDIATE');
    $version = (int) $db->query('PRAGMA user_version')->fetchColumn();
    if ($version === 0) {
        $db->exec(file_get_contents(__DIR__ . '/schema.sql'));
    }
    if ($version < 2) {
        $db->exec("ALTER TABLE users ADD COLUMN bio TEXT NOT NULL DEFAULT ''");
        $db->exec("ALTER TABLE users ADD COLUMN skills TEXT NOT NULL DEFAULT ''");
    }
    if ($version < 3) {
        $db->exec('ALTER TABLE offers ADD COLUMN updated_at TEXT');
        $db->exec('ALTER TABLE offers ADD COLUMN deleted_at TEXT');
    }
    if ($version < 4) {
        $db->exec("ALTER TABLE offers ADD COLUMN type TEXT NOT NULL DEFAULT 'help'
                   CHECK (type IN ('help', 'skill', 'request'))");
    }
    $db->exec('PRAGMA user_version = 4');
    $db->exec('COMMIT');
}

function query(string $sql, array $parameters = []): PDOStatement
{
    global $db;
    $statement = $db->prepare($sql);
    $statement->execute($parameters);
    return $statement;
}

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function field(array $source, string $key): string
{
    if (isset($source[$key]) and is_string($source[$key])) {
        return trim($source[$key]);
    }
    return '';
}

function url(string $page, array $parameters = []): string
{
    return '/?' . http_build_query(['page' => $page] + $parameters);
}

function redirect(string $page, array $parameters = []): never
{
    header('Location: ' . url($page, $parameters), true, 303);
    exit;
}

function flash(string $message): void
{
    $_SESSION['notice'] = $message;
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
}

function require_user(?array $currentUser): array
{
    if ($currentUser === null) {
        flash('Войдите, чтобы продолжить.');
        redirect('login');
    }
    return $currentUser;
}

function status_label(string $status): string
{
    $labels = [
        'pending' => 'На рассмотрении',
        'accepted' => 'Принята',
        'declined' => 'Отклонена',
        'active' => 'Активно',
        'closed' => 'Закрыто',
    ];
    if (isset($labels[$status])) {
        return $labels[$status];
    }
    return 'Неизвестный статус';
}

function offer(int $id): ?array
{
    $row = query(
        'SELECT o.*, u.name AS author, c.name AS category
         FROM offers o JOIN users u ON u.id = o.user_id JOIN categories c ON c.id = o.category_id
         WHERE o.id = ? AND o.deleted_at IS NULL',
        [$id]
    )->fetch();
    if (!$row) {
        return null;
    }
    return $row;
}

function show_error(int $code, string $message): never
{
    global $currentUser, $notice;
    http_response_code($code);
    $page = 'error';
    $title = 'Страница недоступна';
    require __DIR__ . '/layout.php';
    exit;
}

if (!isset($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
$currentUser = null;
if (isset($_SESSION['user_id'])) {
    $row = query('SELECT id, name, email, created_at, bio, skills FROM users WHERE id = ?', [$_SESSION['user_id']])->fetch();
    if ($row) {
        $currentUser = $row;
    }
}
$notice = '';
if (isset($_SESSION['notice'])) {
    $notice = $_SESSION['notice'];
    unset($_SESSION['notice']);
}
