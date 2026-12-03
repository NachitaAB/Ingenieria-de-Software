<?php
declare(strict_types=1);

function storage_directory(): string {
    global $config, $configPath;
    $path = $config['storage_directory'] ?? dirname($configPath) . '/onco-oral-storage';
    if (!is_string($path) || $path === '' || str_contains($path, '://')) throw new RuntimeException('Directorio privado inválido.');
    if (!is_dir($path) && !mkdir($path, 0700, true) && !is_dir($path)) throw new RuntimeException('No se pudo crear el almacenamiento privado.');
    $resolved = realpath($path);
    if ($resolved === false || !is_writable($resolved)) throw new RuntimeException('Almacenamiento privado no disponible.');
    foreach ([__DIR__, $_SERVER['DOCUMENT_ROOT'] ?? __DIR__] as $public) {
        $root = realpath($public);
        if ($root && ($resolved === $root || str_starts_with($resolved . DIRECTORY_SEPARATOR, $root . DIRECTORY_SEPARATOR))) throw new RuntimeException('El almacenamiento debe estar fuera de la carpeta pública.');
    }
    return $resolved;
}

function validate_evaluation(string $takenOn, string $details): ?string {
    $timezone = new DateTimeZone('America/Santiago');
    if (!preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', $takenOn)) return 'Indica la fecha en que tomaste las imágenes.';
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $takenOn, $timezone);
    if (!$date || $date->format('Y-m-d') !== $takenOn || $date > new DateTimeImmutable('today', $timezone) || $takenOn < '1900-01-01') return 'La fecha debe ser válida y no puede ser futura.';
    if (strlen($details) < 5 || strlen($details) > 8000 || !preg_match('//u', $details)) return 'Describe el motivo de tu evaluación (entre 5 y 8000 bytes).';
    return null;
}

function save_evaluation(int $userId, string $takenOn, string $details, array $files, string $token): int {
    if (($error = validate_evaluation($takenOn, $details)) !== null) throw new InvalidArgumentException($error);
    if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) throw new InvalidArgumentException('Recarga el formulario antes de enviar.');
    if (!isset($files['error'], $files['tmp_name']) || !is_array($files['error']) || !is_array($files['tmp_name']) || count($files['error']) !== 1 || array_keys($files['error']) !== [0] || array_keys($files['tmp_name']) !== [0]) throw new InvalidArgumentException('Debes seleccionar exactamente una imagen.');
    if (!function_exists('imagecreatefromjpeg') || !function_exists('imagecreatefrompng')) throw new RuntimeException('Habilita la extensión GD con soporte JPEG y PNG.');
    $pdo = db();
    $existing = $pdo->prepare('SELECT id FROM evaluations WHERE submission_token = ? AND user_id = ?');
    $existing->execute([$token, $userId]);
    if ($id = $existing->fetchColumn()) return (int)$id;
    $directory = storage_directory();
    $stored = [];
    try {
        // Validar y recodificar cada imagen: no conservar EXIF ni contenido adjunto.
        for ($slot = 0; $slot < 1; $slot++) {
            if ($files['error'][$slot] !== UPLOAD_ERR_OK || !is_string($files['tmp_name'][$slot]) || !is_uploaded_file($files['tmp_name'][$slot])) throw new InvalidArgumentException('No se recibió la imagen. Selecciónala nuevamente y reintenta.');
            $temporary = $files['tmp_name'][$slot];
            $size = filesize($temporary);
            if ($size === false || $size < 1 || $size > 5 * 1024 * 1024) throw new InvalidArgumentException('Cada imagen debe pesar como máximo 5 MB.');
            $info = @getimagesize($temporary);
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($temporary);
            if (!$info || !in_array($mime, ['image/jpeg', 'image/png'], true) || ($info['mime'] ?? '') !== $mime) throw new InvalidArgumentException('Solo se admiten imágenes JPG y PNG válidas.');
            if (min($info[0], $info[1]) < 480 || max($info[0], $info[1]) < 640 || max($info[0], $info[1]) > 4096 || $info[0] * $info[1] > 10000000) throw new InvalidArgumentException('Usa imágenes de al menos 640 × 480 (o vertical equivalente), hasta 4096 px por lado y 10 megapíxeles.');
            $image = $mime === 'image/jpeg' ? @imagecreatefromjpeg($temporary) : @imagecreatefrompng($temporary);
            if (!$image) throw new InvalidArgumentException('Una imagen está dañada o no puede procesarse.');
            $key = bin2hex(random_bytes(32)) . ($mime === 'image/jpeg' ? '.jpg' : '.png');
            $path = $directory . '/' . $key;
            $stored[] = ['path' => $path, 'key' => $key, 'mime' => $mime];
            try {
                if ($mime === 'image/png') imagesavealpha($image, true);
                $saved = $mime === 'image/jpeg' ? imagejpeg($image, $path, 92) : imagepng($image, $path);
                if (!$saved || !chmod($path, 0600)) throw new RuntimeException('No se pudo guardar la imagen privada.');
            } finally { imagedestroy($image); }
        }
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO evaluations (user_id, taken_on, details, submission_token) VALUES (?, ?, ?, ?)')->execute([$userId, $takenOn, $details, $token]);
        $id = (int)$pdo->lastInsertId();
        $insert = $pdo->prepare('INSERT INTO evaluation_images (evaluation_id, slot, storage_key, mime_type) VALUES (?, ?, ?, ?)');
        foreach ($stored as $slot => $file) $insert->execute([$id, $slot + 1, $file['key'], $file['mime']]);
        audit($userId, 'evaluacion_creada');
        $pdo->commit();
        return $id;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        foreach ($stored as $file) if (is_file($file['path'])) unlink($file['path']);
        // Un doble envío concurrente puede haber guardado el mismo formulario.
        if ($error instanceof PDOException && $error->getCode() === '23000') {
            $existing->execute([$token, $userId]);
            if ($id = $existing->fetchColumn()) return (int)$id;
        }
        throw $error;
    }
}

function ai_available(): bool {
    global $config;
    return !empty($config['inference_url']);
}

function evaluation_ai_result(?string $stored): ?array {
    if ($stored === null || $stored === '') return null;
    $result = json_decode($stored, true);
    if (!is_array($result) || ($result['estado'] ?? null) !== 'exito') return null;
    return $result;
}

final class InvalidOralImageException extends RuntimeException {}

/** Remove a rejected evaluation and its private photo after an explicit IA rejection. */
function remove_rejected_evaluation(PDO $pdo, int $userId, int $id): void {
    $query = $pdo->prepare('SELECT storage_key FROM evaluation_images WHERE evaluation_id = ?');
    $query->execute([$id]);
    $keys = $query->fetchAll(PDO::FETCH_COLUMN);
    $directory = storage_directory();
    $paths = [];
    foreach ($keys as $key) {
        if (is_string($key) && preg_match('/\A[a-f0-9]{64}\.(?:jpg|png)\z/', $key)) {
            $paths[] = $directory . DIRECTORY_SEPARATOR . $key;
        }
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM evaluation_images WHERE evaluation_id = ?')->execute([$id]);
        $delete = $pdo->prepare('DELETE FROM evaluations WHERE id = ? AND user_id = ?');
        $delete->execute([$id, $userId]);
        if ($delete->rowCount() !== 1) {
            throw new RuntimeException('No se pudo retirar la evaluación rechazada.');
        }
        audit($userId, 'evaluacion_rechazo_imagen');
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }

    foreach ($paths as $path) {
        if (is_file($path) && !@unlink($path)) {
            error_log('Onco-Oral IA: no se pudo borrar el archivo de la evaluación rechazada ' . $id);
        }
    }
}

function analyze_evaluation(int $userId, int $id): void {
    global $config;
    if (!ai_available()) throw new InvalidArgumentException('Tu imagen está guardada. El servicio de inteligencia artificial todavía no está conectado.');
    if (!function_exists('curl_init')) throw new RuntimeException('Habilita la extensión cURL.');
    $url = $config['inference_url'];
    if (!is_string($url) || !filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https' || parse_url($url, PHP_URL_USER) !== null) throw new RuntimeException('La URL de inferencia debe usar HTTPS sin credenciales incrustadas.');
    $pdo = db();
    $claim = $pdo->prepare("UPDATE evaluations SET status = 'processing', processing_at = UTC_TIMESTAMP() WHERE id = ? AND user_id = ? AND (status IN ('pending','error') OR (status = 'processing' AND processing_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 10 MINUTE)))");
    $claim->execute([$id, $userId]);
    if ($claim->rowCount() !== 1) throw new InvalidArgumentException('La evaluación ya fue analizada, está en proceso o no está disponible.');
    // La sesión se libera durante la petición para permitir consultar el historial.
    session_write_close();
    if (function_exists('set_time_limit')) @set_time_limit(200);
    try {
        $query = $pdo->prepare('SELECT storage_key, mime_type, slot FROM evaluation_images WHERE evaluation_id = ? ORDER BY slot');
        $query->execute([$id]);
        $images = $query->fetchAll();
        if (count($images) < 1) throw new RuntimeException('La evaluación no contiene una imagen para analizar.');
        $directory = storage_directory();
        $image = $images[0];
        $path = $directory . '/' . $image['storage_key'];
        if (!is_file($path)) throw new RuntimeException('No se encontró la imagen privada.');
        $nameQuery = $pdo->prepare('SELECT name FROM users WHERE id = ?');
        $nameQuery->execute([$userId]);
        $nombreUsuario = (string)($nameQuery->fetchColumn() ?: 'Paciente');
        
        $payload = [
            'imagen' => new CURLFile(
                $path,
                $image['mime_type'],
                'imagen' . ($image['mime_type'] === 'image/png' ? '.png' : '.jpg')
            ),
            'nombre' => $nombreUsuario,
        ];
        $response = '';
        $handle = curl_init($url);
        $headers = ['Accept: application/json', 'ngrok-skip-browser-warning: true'];
        curl_setopt_array($handle, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload, CURLOPT_HTTPHEADER => $headers, CURLOPT_FOLLOWLOCATION => false, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 180, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$response): int {
            if (strlen($response) + strlen($chunk) > 65536) return 0;
            $response .= $chunk;
            return strlen($chunk);
        }]);
        $ok = curl_exec($handle);
        $status = curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $curlError = curl_error($handle);
        curl_close($handle);
        if ($ok === false) throw new RuntimeException('Falló la conexión con el servicio de IA: ' . $curlError);

        if ($status === 422) {
            $rejection = json_decode($response, true);
            if (is_array($rejection)
                && ($rejection['estado'] ?? null) === 'imagen_no_valida'
                && ($rejection['codigo'] ?? null) === 'NO_ES_IMAGEN_ORAL') {
                $message = $rejection['mensaje'] ?? 'La imagen no parece mostrar la boca. Toma una foto clara de la cavidad oral o selecciona una imagen válida para analizar.';
                if (!is_string($message) || trim($message) === '' || strlen($message) > 800) {
                    $message = 'La imagen no parece mostrar la boca. Toma una foto clara de la cavidad oral o selecciona una imagen válida para analizar.';
                }
                throw new InvalidOralImageException($message);
            }
            throw new RuntimeException('El servicio de IA devolvió HTTP 422 sin un rechazo de imagen reconocido.');
        }
        if ($status !== 200) throw new RuntimeException('El servicio de IA no respondió correctamente; HTTP ' . $status);

        $result = json_decode($response, true, 16, JSON_THROW_ON_ERROR);
        if (!is_array($result)
            || ($result['estado'] ?? null) !== 'exito'
            || !is_string($result['diagnostico_cnn'] ?? null)
            || trim($result['diagnostico_cnn']) === ''
            || strlen($result['diagnostico_cnn']) > 160
            || !is_numeric($result['confianza'] ?? null)
            || (float)$result['confianza'] < 0 || (float)$result['confianza'] > 100
            || !is_string($result['informe_paciente'] ?? null)
            || trim($result['informe_paciente']) === ''
            || strlen($result['informe_paciente']) > 16000
            || !is_numeric($result['tiempo_respuesta_segundos'] ?? null)
            || (float)$result['tiempo_respuesta_segundos'] < 0) throw new RuntimeException('Formato de respuesta de IA inválido.');
        $storedResult = json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE evaluations SET status = 'completed', diagnosis = ?, model_name = ?, analyzed_at = UTC_TIMESTAMP() WHERE id = ? AND user_id = ? AND status = 'processing'")->execute([$storedResult, trim($result['diagnostico_cnn']), $id, $userId]);
        audit($userId, 'evaluacion_analizada_ia');
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($error instanceof InvalidOralImageException) {
            try {
                remove_rejected_evaluation($pdo, $userId, $id);
            } catch (Throwable $cleanupError) {
                error_log('Onco-Oral IA: no se pudo retirar la evaluación rechazada ' . $id . '; ' . $cleanupError->getMessage());
                $pdo->prepare("UPDATE evaluations SET status = 'error' WHERE id = ? AND user_id = ? AND status = 'processing'")->execute([$id, $userId]);
                throw new InvalidArgumentException('La IA rechazó la imagen, pero no se pudo borrar automáticamente. Contacta al administrador antes de volver a enviarla.');
            }
            error_log('Onco-Oral IA: evaluación ' . $id . ' rechazada; NO_ES_IMAGEN_ORAL.');
            throw $error;
        }
        $pdo->prepare("UPDATE evaluations SET status = 'error' WHERE id = ? AND user_id = ? AND status = 'processing'")->execute([$id, $userId]);
        error_log('Onco-Oral IA: evaluación ' . $id . '; ' . $error->getMessage());
        throw new InvalidArgumentException('No fue posible completar el análisis. Tu imagen está guardada y puedes reintentar.');
    }
}
