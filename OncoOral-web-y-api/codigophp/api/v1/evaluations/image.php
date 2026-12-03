<?php
require_once dirname(__DIR__) . '/common.php';
$account = api_authenticated_user();
$idInput = $_GET['id'] ?? '';
$id = is_string($idInput) && ctype_digit($idInput) ? (int)$idInput : 0;
$query = db()->prepare('SELECT i.storage_key, i.mime_type FROM evaluation_images i JOIN evaluations e ON e.id = i.evaluation_id WHERE i.id = ? AND e.user_id = ?');
$query->execute([$id, $account['id']]);
$image = $query->fetch();
if (!$image || !preg_match('/\A[a-f0-9]{64}\.(?:jpg|png)\z/', $image['storage_key'])) api_error('Imagen no disponible.', 404);
$path = storage_directory() . DIRECTORY_SEPARATOR . $image['storage_key'];
if (!is_file($path) || !in_array($image['mime_type'], ['image/jpeg', 'image/png'], true)) api_error('Imagen no disponible.', 404);
$content = file_get_contents($path);
if (!is_string($content)) api_error('No se pudo leer la imagen.', 500);
header('Content-Type: ' . $image['mime_type']);
header('Content-Length: ' . strlen($content));
header('Content-Disposition: inline; filename="evaluacion.' . ($image['mime_type'] === 'image/png' ? 'png' : 'jpg') . '"');
header('X-Content-Type-Options: nosniff');
echo $content;
