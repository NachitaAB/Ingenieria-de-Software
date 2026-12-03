<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/evaluation-service.php';

$account = user();

if (!$account) {
    http_response_code(401);
    exit('Inicia sesi¨®n para ver esta imagen.');
}

$inputId = $_GET['id'] ?? '';
$id = is_string($inputId) && ctype_digit($inputId) ? (int)$inputId : 0;

$query = db()->prepare(
    "SELECT i.storage_key, i.mime_type
     FROM evaluation_images i
     JOIN evaluations v ON v.id = i.evaluation_id
     WHERE i.id = ? AND (v.user_id = ? OR ? = 'administrador')"
);
$query->execute([$id, $account['id'], $account['role']]);
$image = $query->fetch();

if (
    !$image ||
    !preg_match('/\A[a-f0-9]{64}\.(jpg|png)\z/', $image['storage_key']) ||
    !in_array($image['mime_type'], ['image/jpeg', 'image/png'], true)
) {
    http_response_code(404);
    exit('Imagen no disponible.');
}

$path = storage_directory() . '/' . $image['storage_key'];

if (!is_file($path) || !is_readable($path)) {
    http_response_code(404);
    exit('Imagen no disponible.');
}

$content = file_get_contents($path);

if ($content === false || $content === '') {
    http_response_code(404);
    exit('Imagen no disponible.');
}

if ($account['role'] === 'administrador') {
    audit((int)$account['id'], 'consulta_imagen_admin');
}

session_write_close();

/* Descarta cualquier salida accidental antes de enviar los bytes de la imagen. */
while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: ' . $image['mime_type']);
header('Content-Disposition: inline; filename="evaluacion.' .
    ($image['mime_type'] === 'image/png' ? 'png' : 'jpg') . '"');
header('Content-Length: ' . strlen($content));
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');

echo $content;
exit;