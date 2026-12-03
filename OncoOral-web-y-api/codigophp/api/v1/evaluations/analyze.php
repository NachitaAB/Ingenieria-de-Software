<?php
require_once dirname(__DIR__) . '/common.php';
api_method('POST');
$account = api_authenticated_user();
$idInput = $_GET['id'] ?? '';
$id = is_string($idInput) && ctype_digit($idInput) ? (int)$idInput : 0;
try {
    analyze_evaluation((int)$account['id'], $id);
} catch (InvalidOralImageException $error) {
    api_error($error->getMessage(), 422, ['code' => 'NO_ES_IMAGEN_ORAL']);
} catch (InvalidArgumentException $error) {
    // Preserve the server-side state and return it for the app to refresh history.
}
api_ok(['evaluation' => api_evaluation((int)$account['id'], $id)]);
