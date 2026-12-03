<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/evaluation-service.php';
$account = user();
if (!$account) redirect('index.php');
$activePage = 'evaluations';
$error = '';
if (is_string($_SESSION['evaluation_rejection_message'] ?? null)) {
    $error = $_SESSION['evaluation_rejection_message'];
    unset($_SESSION['evaluation_rejection_message']);
}
$takenOn = (new DateTimeImmutable('today', new DateTimeZone('America/Santiago')))->format('Y-m-d');
$today = $takenOn;
$details = '';
$_SESSION['evaluation_submission'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // PHP descarta todo el POST cuando se supera post_max_size.
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $error = 'El envío supera el límite de tu servidor. Usa imágenes más pequeñas o ajusta post_max_size a 20M en cPanel.';
    } else {
        csrf();
        $takenOn = field('taken_on');
        $details = field('details');
        try {
            $token = field('submission_token');
            if (!hash_equals($_SESSION['evaluation_submission'], $token)) throw new InvalidArgumentException('Este formulario ya fue enviado o expiró. Recarga la página.');
            $id = save_evaluation((int)$account['id'], $takenOn, $details, is_array($_FILES['images'] ?? null) ? $_FILES['images'] : [], $token);
            $_SESSION['evaluation_submission'] = bin2hex(random_bytes(32));
            $_SESSION['evaluation_saved'] = true;
            if (ai_available()) {
                try { analyze_evaluation((int)$account['id'], $id); }
                catch (InvalidOralImageException $exception) {
                    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
                    unset($_SESSION['evaluation_saved'], $_SESSION['evaluation_analysis_error']);
                    $_SESSION['evaluation_rejection_message'] = $exception->getMessage();
                    redirect('evaluaciones.php#nueva');
                }
                catch (Throwable $exception) {
                    if (session_status() !== PHP_SESSION_ACTIVE) session_start();
                    $_SESSION['evaluation_analysis_error'] = $exception instanceof InvalidArgumentException
                        ? $exception->getMessage()
                        : 'La imagen se guardó, pero no se pudo iniciar el análisis. Puedes reintentarlo desde el detalle.';
                }
            }
            redirect('evaluacion.php?id=' . $id);
        } catch (InvalidArgumentException $exception) { $error = $exception->getMessage(); }
    }
}
$pageInput = $_GET['page'] ?? '1';
$page = is_string($pageInput) && ctype_digit($pageInput) ? min(100000, max(1, (int)$pageInput)) : 1;
$offset = ($page - 1) * 10;
$query = db()->prepare('SELECT id, taken_on, details, status, diagnosis, final_diagnosis, created_at FROM evaluations WHERE user_id = ? ORDER BY id DESC LIMIT 11 OFFSET ' . $offset);
$query->execute([$account['id']]);
$evaluations = $query->fetchAll();
$hasMore = count($evaluations) > 10;
$evaluations = array_slice($evaluations, 0, 10);
$labels = ['pending' => 'Pendiente de análisis', 'processing' => 'Análisis en proceso', 'completed' => 'Resultado IA disponible', 'error' => 'Análisis por reintentar'];
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Mis evaluaciones · Onco-Oral</title><link rel="stylesheet" href="assets/style.css?v=5"><link rel="stylesheet" href="assets/evaluations.css?v=5"><link rel="stylesheet" href="assets/evaluation-camera.css?v=2"></head><body class="dashboard">
<?php require __DIR__ . '/sidebar.php'; ?>
<main class="workspace"><header class="workspace-top"><span>Mi espacio / Mis evaluaciones</span><span class="pill">Sesión activa</span></header>
<section class="greeting"><span class="eyebrow muted">TU SEGUIMIENTO, EN UN SOLO LUGAR</span><h1>Mis evaluaciones</h1><p>Consulta tus imágenes y resultados, o envía una nueva evaluación.</p></section>
<section class="detail-card upload-card" id="nueva"><div class="section-heading"><div><span class="eyebrow muted">NUEVA EVALUACIÓN</span><h2>Comparte una imagen</h2></div><span class="pill">JPG o PNG · Hasta 5 MB</span></div><p class="evaluation-intro">Indica cuándo tomaste la fotografía y el motivo de la evaluación. La imagen y el resultado se guardarán en tu historial personal.</p>
<?php if ($error): ?><div class="alert error" role="alert"><?= e($error) ?> Selecciona nuevamente la imagen antes de enviar.</div><?php endif ?>
<?php if (!ai_available()): ?><div class="alert notice">La carga y el historial están disponibles. El análisis con IA quedará pendiente hasta conectar el modelo.</div><?php endif ?>
<form method="post" action="evaluaciones.php#nueva" enctype="multipart/form-data" id="evaluation-form"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="submission_token" value="<?= e($_SESSION['evaluation_submission']) ?>">
<label for="taken_on">Fecha en que tomaste las imágenes</label><input id="taken_on" name="taken_on" type="date" min="1900-01-01" max="<?= e($today) ?>" value="<?= e($takenOn) ?>" required>
<label for="details">Detalle de la evaluación</label><textarea id="details" name="details" rows="4" minlength="5" maxlength="2000" placeholder="Describe el motivo de tu consulta, la zona fotografiada y desde cuándo observas cambios." required><?= e($details) ?></textarea>
<fieldset class="image-inputs"><legend>Imagen de la evaluación</legend><div class="image-input"><p>Usa la cámara del dispositivo o selecciona un archivo de imagen.</p><div class="image-actions"><button class="primary camera-start" id="open-camera" type="button">Tomar una foto</button></div><label for="image_1">Seleccionar archivo JPG o PNG</label><input id="image_1" name="images[]" type="file" accept="image/jpeg,image/png" required><p class="selected-image" id="selected-image" aria-live="polite">No hay imagen seleccionada.</p><p class="camera-message" id="camera-message" role="status" aria-live="polite"></p><div class="camera-panel" id="camera-panel" hidden><video id="camera-video" autoplay muted playsinline aria-label="Vista previa de la cámara"></video><div class="camera-panel-actions"><button class="primary" id="capture-photo" type="button">Capturar foto</button><button class="camera-switch" id="switch-camera" type="button">Cambiar a cámara frontal</button><button class="camera-cancel" id="close-camera" type="button">Cancelar</button></div></div><canvas id="camera-canvas" hidden></canvas></div></fieldset>
<p class="field-help">La cámara solicita permiso al tocar “Tomar una foto”. Las imágenes deben medir al menos 640 × 480 px (o equivalente vertical), no superar 4096 px por lado ni 10 megapíxeles, y pesar menos de 5 MB.</p>
<button class="primary send-evaluation" type="submit">Guardar y analizar imagen <span aria-hidden="true">→</span></button></form></section>
<section class="history-section"><div class="section-heading"><h2>Historial de evaluaciones</h2><a class="text-link" href="#nueva">+ Nueva evaluación</a></div>
<?php if (!$evaluations): ?><div class="detail-card empty-state"><span class="module-icon" aria-hidden="true">▤</span><h3><?= $page === 1 ? 'Aún no tienes evaluaciones' : 'No hay evaluaciones en esta página' ?></h3><p>Cuando envíes una imagen, podrás consultar aquí la fecha, el detalle y el resultado del análisis.</p><a class="text-link" href="#nueva">Crear mi primera evaluación →</a></div><?php endif ?>
<?php foreach ($evaluations as $evaluation): $aiResult = evaluation_ai_result($evaluation['diagnosis'] ?? null); ?>
<article class="detail-card history-item"><div class="section-heading"><h3><a href="evaluacion.php?id=<?= (int)$evaluation['id'] ?>">Evaluación #<?= (int)$evaluation['id'] ?></a></h3><span class="pill <?= $evaluation['status'] === 'error' ? 'error-pill' : '' ?>"><?= e($labels[$evaluation['status']]) ?></span></div><p class="history-date">Fecha de las imágenes: <strong><?= e(implode('-', array_reverse(explode('-', $evaluation['taken_on'])))) ?></strong></p><p class="history-details"><?= e($evaluation['details']) ?></p>
<div class="image-gallery small-gallery"><?php $imagesQuery = db()->prepare('SELECT id, slot FROM evaluation_images WHERE evaluation_id = ? ORDER BY slot'); $imagesQuery->execute([$evaluation['id']]); foreach ($imagesQuery->fetchAll() as $image): ?><a href="evaluacion.php?id=<?= (int)$evaluation['id'] ?>"><img loading="lazy" src="imagen.php?id=<?= (int)$image['id'] ?>" alt="Imagen <?= (int)$image['slot'] ?> de la evaluación <?= (int)$evaluation['id'] ?>"></a><?php endforeach ?></div>
<p class="result-caption preserve-lines"><strong>Resultado final:</strong> <?= e($evaluation['final_diagnosis'] ?? 'Pendiente de revisión profesional.') ?></p><?php if ($aiResult): ?><p class="result-caption"><strong>Orientación IA:</strong> <?= e((string)$aiResult['diagnostico_cnn']) ?> · Confianza: <?= e((string)$aiResult['confianza']) ?>%</p><?php else: ?><p class="field-help">IA: <?= $evaluation['diagnosis'] !== null ? 'Resultado preliminar disponible en el detalle.' : ($evaluation['status'] === 'error' ? 'Análisis por reintentar.' : 'Pendiente de análisis.') ?></p><?php endif ?><a class="text-link" href="evaluacion.php?id=<?= (int)$evaluation['id'] ?>">Ver evaluación y resultado →</a></article>
<?php endforeach ?>
<nav class="pagination" aria-label="Páginas del historial"><?php if ($page > 1): ?><a href="evaluaciones.php?page=<?= $page - 1 ?>">← Anterior</a><?php endif ?><span>Página <?= $page ?></span><?php if ($hasMore): ?><a href="evaluaciones.php?page=<?= $page + 1 ?>">Siguiente →</a><?php endif ?></nav></section>
<p class="disclaimer">El resultado de IA es preliminar y requiere valoración profesional. No constituye un diagnóstico médico definitivo.</p></main><script src="assets/evaluation-camera.js?v=2" defer></script></body></html>
