<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/bootstrap.php';
require_once dirname(__DIR__, 2) . '/profile.php';
require_once dirname(__DIR__, 2) . '/auth.php';
require_once dirname(__DIR__, 2) . '/evaluation-service.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('Pragma: no-cache');

set_exception_handler(static function (Throwable $error): void {
    error_log('Onco-Oral API: ' . $error->getMessage());
    api_error('Error interno del servidor.', 500);
});

function api_json(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode(is_string($raw) ? $raw : '', true);
    if (!is_array($data)) api_error('El cuerpo JSON no es válido.', 400);
    return $data;
}

function api_method(string $method): void {
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== $method) {
        header('Allow: ' . $method);
        api_error('Método no permitido.', 405);
    }
}

function api_ok(array $data, int $status = 200): never {
    http_response_code($status);
    echo json_encode(['ok' => true] + $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function api_error(string $message, int $status = 400, array $extra = []): never {
    http_response_code($status);
    echo json_encode(['ok' => false, 'message' => $message] + $extra, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function api_public_user(array $user): array {
    $roles = ['paciente' => 'Paciente', 'especialista' => 'Especialista', 'administrador' => 'Administrador'];
    return [
        'id' => (int)$user['id'],
        'documento' => (string)($user['document_number'] ?? ''),
        'nombres' => (string)($user['first_names'] ?? ''),
        'apellidos' => (string)($user['last_names'] ?? ''),
        'correo' => (string)$user['email'],
        'pais' => (string)($user['country'] ?? ''),
        'fechaNacimiento' => (string)($user['birth_date'] ?? ''),
        'telefono' => trim((string)($user['phone_prefix'] ?? '') . ' ' . (string)($user['phone_number'] ?? '')),
        'perfil' => $roles[$user['role']] ?? 'Paciente',
    ];
}

function api_issue_token(int $userId): string {
    $raw = bin2hex(random_bytes(32));
    $hash = hash('sha256', $raw);
    db()->prepare('INSERT INTO api_tokens (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 30 DAY))')->execute([$userId, $hash]);
    return $raw;
}

function api_bearer(): string {
    $header = (string)($_SERVER['HTTP_AUTHORIZATION'] ?? '');
    if ($header === '' && function_exists('getallheaders')) {
        $headers = getallheaders();
        $header = is_array($headers) ? (string)($headers['Authorization'] ?? $headers['authorization'] ?? '') : '';
    }
    if (!preg_match('/\ABearer ([a-f0-9]{64})\z/i', trim((string)$header), $match)) api_error('Inicia sesión para continuar.', 401);
    return strtolower($match[1]);
}

function api_authenticated_user(): array {
    $raw = api_bearer();
    $hash = hash('sha256', $raw);
    $query = db()->prepare('SELECT t.id AS token_id, u.id, u.name, u.first_names, u.last_names, u.document_number, u.country, u.email, u.birth_date, u.phone_prefix, u.phone_number, u.role, u.created_at FROM api_tokens t JOIN users u ON u.id = t.user_id WHERE t.token_hash = ? AND t.revoked_at IS NULL AND t.expires_at > UTC_TIMESTAMP()');
    $query->execute([$hash]);
    $user = $query->fetch();
    if (!$user) api_error('La sesión venció. Inicia sesión nuevamente.', 401);
    db()->prepare('UPDATE api_tokens SET last_used_at = UTC_TIMESTAMP() WHERE id = ?')->execute([$user['token_id']]);
    return $user;
}

function api_evaluation(int $userId, int $id): array {
    $query = db()->prepare('SELECT e.id, e.taken_on, e.details, e.status, e.diagnosis, e.final_diagnosis, e.created_at, e.analyzed_at, e.processing_at, i.id AS image_id FROM evaluations e LEFT JOIN evaluation_images i ON i.evaluation_id = e.id WHERE e.id = ? AND e.user_id = ? ORDER BY i.slot LIMIT 1');
    $query->execute([$id, $userId]);
    $row = $query->fetch();
    if (!$row) api_error('Evaluación no disponible.', 404);
    $diagnosis = json_decode((string)($row['diagnosis'] ?? ''), true);
    if (!is_array($diagnosis)) $diagnosis = [];
    return [
        'id' => (int)$row['id'],
        'fecha' => (string)$row['taken_on'],
        'detalle' => (string)$row['details'],
        'estado' => (string)$row['status'],
        'estadoIA' => $row['status'] === 'completed' ? 'disponible' : 'reintentar',
        'diagnostico_cnn' => $diagnosis['diagnostico_cnn'] ?? null,
        'confianza' => $diagnosis['confianza'] ?? null,
        'informe_paciente' => $diagnosis['informe_paciente'] ?? null,
        'tiempo' => $diagnosis['tiempo_respuesta_segundos'] ?? null,
        'resultadoFinal' => $row['final_diagnosis'],
        'creada' => (string)$row['created_at'],
        'analizada' => $row['analyzed_at'],
        'imagenUri' => $row['image_id'] === null ? null : '/api/v1/evaluations/image.php?id=' . (int)$row['image_id'],
    ];
}
