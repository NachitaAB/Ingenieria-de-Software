<?php
require_once dirname(__DIR__) . '/common.php';
api_method('POST');
$account = api_authenticated_user();
$takenOn = is_string($_POST['fecha'] ?? null) ? trim($_POST['fecha']) : '';
$details = is_string($_POST['detalle'] ?? null) ? trim($_POST['detalle']) : '';
$upload = $_FILES['imagen'] ?? null;
if (!is_array($upload) || !isset($upload['error'], $upload['tmp_name'])) api_error('Adjunta una imagen para la evaluación.', 422);
$files = ['error' => [0 => $upload['error']], 'tmp_name' => [0 => $upload['tmp_name']]];
$submissionToken = bin2hex(random_bytes(32));
try {
    $id = save_evaluation((int)$account['id'], $takenOn, $details, $files, $submissionToken);
    if (ai_available()) {
        try {
            analyze_evaluation((int)$account['id'], $id);
        } catch (InvalidOralImageException $error) {
            api_error($error->getMessage(), 422, ['code' => 'NO_ES_IMAGEN_ORAL']);
        } catch (InvalidArgumentException $error) {
            // Keep the saved evaluation so the app can display it for retry.
        }
    }
    api_ok(['evaluation' => api_evaluation((int)$account['id'], $id)], 201);
} catch (InvalidArgumentException $error) {
    api_error($error->getMessage(), 422);
}
