<?php
declare(strict_types=1);

ini_set('display_errors', '0');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
header('Cache-Control: no-store');

set_exception_handler(function (Throwable $error): void {
    error_log('Onco-Oral: ' . $error->getMessage());
    http_response_code(503);
    echo '<!doctype html><html lang="es"><meta charset="utf-8"><title>Onco-Oral</title><h1>Servicio temporalmente no disponible</h1><p>Revisa la configuración del servidor y la conexión a la base de datos.</p></html>';
});

// Si se instala en public_html/onco-oral, sigue buscando fuera de public_html.
$directory = __DIR__;
$configPath = null;
for ($level = 0; $level < 8; $level++) {
    if (is_file($directory . '/onco-oral-config.php')) {
        $configPath = $directory . '/onco-oral-config.php';
        break;
    }
    $parent = dirname($directory);
    if ($parent === $directory) break;
    $directory = $parent;
}
if ($configPath === null) throw new RuntimeException('Falta onco-oral-config.php fuera del directorio público.');
$config = require $configPath;
if (!is_array($config)) throw new RuntimeException('Configuración inválida.');

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('onco_oral_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => (bool)($config['secure_cookie'] ?? true),
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
if (isset($_SESSION['last_active']) && time() - (int)$_SESSION['last_active'] > 1800) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['last_active'] = time();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

function db(): PDO {
    static $connection;
    global $config;
    if (!$connection) {
        $connection = new PDO(
            'mysql:host=' . $config['host'] . ';port=' . (int)($config['port'] ?? 3306) . ';dbname=' . $config['database'] . ';charset=utf8mb4',
            $config['username'], $config['password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
        );
        $connection->exec("SET time_zone = '+00:00'");
    }
    return $connection;
}
function e(string $value): string { return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirect(string $path): never { header('Location: ' . $path, true, 303); exit; }
function csrf(): void {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
        http_response_code(403);
        exit('La sesión del formulario expiró. Recarga la página e inténtalo nuevamente.');
    }
}
function field(string $name): string { return is_string($_POST[$name] ?? null) ? trim($_POST[$name]) : ''; }
function user(): ?array {
    if (!isset($_SESSION['user_id'])) return null;
    $query = db()->prepare('SELECT id, name, first_names, last_names, document_number, country, email, birth_date, phone_prefix, phone_number, role, created_at FROM users WHERE id = ?');
    $query->execute([$_SESSION['user_id']]);
    return $query->fetch() ?: null;
}
function audit(?int $id, string $action): void {
    db()->prepare('INSERT INTO audit_log (user_id, action) VALUES (?, ?)')->execute([$id, $action]);
}
