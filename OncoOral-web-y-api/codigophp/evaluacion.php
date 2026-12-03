<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/evaluation-service.php';
$account = user();
if (!$account) redirect('index.php');
$activePage = 'evaluations';
$inputId = $_GET['id'] ?? '';
$id = is_string($inputId) && ctype_digit($inputId) ? (int)$inputId : 0;
$query = db()->prepare('SELECT * FROM evaluations WHERE id = ? AND user_id = ?');
$query->execute([$id, $account['id']]);
$evaluation = $query->fetch();
if (!$evaluation) { http_response_code(404); exit('Evaluación no disponible.'); }
$error = '';
if (is_string($_SESSION['evaluation_analysis_error'] ?? null)) {
    $error = $_SESSION['evaluation_analysis_error'];
    unset($_SESSION['evaluation_analysis_error']);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf();
    try { analyze_evaluation((int)$account['id'], $id); redirect('evaluacion.php?id=' . $id); }
    catch (InvalidOralImageException $exception) {
        if (session_status() !== PHP_SESSION_ACTIVE) session_start();
        unset($_SESSION['evaluation_saved'], $_SESSION['evaluation_analysis_error']);
        $_SESSION['evaluation_rejection_message'] = $exception->getMessage();
        redirect('evaluaciones.php#nueva');
    }
    catch (InvalidArgumentException $exception) { $error = $exception->getMessage(); }
    $query->execute([$id, $account['id']]);
    $evaluation = $query->fetch();
}
$aiResult = evaluation_ai_result($evaluation['diagnosis'] ?? null);
$query = db()->prepare('SELECT id, slot FROM evaluation_images WHERE evaluation_id = ? ORDER BY slot');
$query->execute([$id]);
$images = $query->fetchAll();
$saved = !empty($_SESSION['evaluation_saved']);
unset($_SESSION['evaluation_saved']);
$labels = ['pending' => 'Pendiente de análisis', 'processing' => 'Análisis en proceso', 'completed' => 'Resultado IA disponible', 'error' => 'Análisis por reintentar'];
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Evaluación #<?= $id ?> · Onco-Oral</title><link rel="stylesheet" href="assets/style.css?v=4"><link rel="stylesheet" href="assets/evaluations.css?v=3"></head><body class="dashboard"><?php require __DIR__ . '/sidebar.php'; ?><main class="workspace"><header class="workspace-top"><a href="evaluaciones.php">← Mis evaluaciones</a><span class="pill"><?= e($labels[$evaluation['status']]) ?></span></header><section class="greeting"><span class="eyebrow muted">TU HISTORIAL PERSONAL</span><h1>Evaluación #<?= $id ?></h1><p>Imagen tomada el <?= e(implode('-', array_reverse(explode('-', $evaluation['taken_on'])))) ?>.</p></section>
<?php if ($saved): ?><div class="alert success" role="status">Tu evaluación y la imagen se guardaron correctamente.</div><?php endif ?>
<?php if ($error): ?><div class="alert error" role="alert"><?= e($error) ?></div><?php endif ?>
<section class="detail-card"><h2>Detalle de la evaluación</h2><p class="preserve-lines"><?= e($evaluation['details']) ?></p><p class="field-help">Enviada el <?= e($evaluation['created_at']) ?> UTC.</p><div class="image-gallery"><?php foreach ($images as $image): ?><figure><a href="imagen.php?id=<?= (int)$image['id'] ?>" target="_blank" rel="noopener"><img src="imagen.php?id=<?= (int)$image['id'] ?>" alt="Imagen <?= (int)$image['slot'] ?> de tu evaluación"></a><figcaption>Imagen <?= (int)$image['slot'] ?> · Abrir tamaño completo</figcaption></figure><?php endforeach ?></div></section>
<section class="detail-card diagnosis-card"><span class="eyebrow muted">REVISIÓN DE TU EVALUACIÓN</span><h2>Resultado final</h2><?php if ($evaluation['final_diagnosis'] !== null): ?><p class="preserve-lines"><?= e($evaluation['final_diagnosis']) ?></p><p class="field-help">Actualizado el <?= e($evaluation['reviewed_at'] ?? '') ?> UTC · Versión <?= (int)$evaluation['review_version'] ?>.</p><?php else: ?><p>Tu evaluación está pendiente de revisión. Todavía no se ha publicado un resultado final.</p><?php endif ?></section>
<section class="detail-card diagnosis-card"><span class="eyebrow muted">SALIDA ORIGINAL DEL MODELO</span><h2>Orientación preliminar IA</h2>
<?php if ($evaluation['status'] === 'completed' && $aiResult): ?><p><strong>Resultado del modelo:</strong> <?= e((string)$aiResult['diagnostico_cnn']) ?></p><p><strong>Confianza:</strong> <?= e((string)$aiResult['confianza']) ?>%</p><div class="preserve-lines"><strong>Informe para el paciente:</strong><br><?= e((string)$aiResult['informe_paciente']) ?></div><p class="field-help">Tiempo de respuesta: <?= e((string)$aiResult['tiempo_respuesta_segundos']) ?> segundos · Modelo: <?= e($evaluation['model_name'] ?? '') ?> · Analizada el <?= e($evaluation['analyzed_at'] ?? '') ?> UTC.</p>
<?php elseif ($evaluation['status'] === 'completed'): ?><p class="preserve-lines"><?= e($evaluation['diagnosis'] ?? '') ?></p><p class="field-help">Modelo: <?= e($evaluation['model_name'] ?? '') ?> · Analizada el <?= e($evaluation['analyzed_at'] ?? '') ?> UTC.</p>
<?php else: ?><p><?= $evaluation['status'] === 'processing' ? 'El servicio está procesando tu evaluación. Recarga esta página para consultar el resultado.' : 'Tu evaluación todavía no tiene un resultado de inteligencia artificial.' ?></p>
<?php if (!ai_available()): ?><div class="alert notice">La imagen está guardada. El modelo de IA aún no está conectado; no se ha generado ningún resultado.</div>
<?php else: ?><form method="post" action="evaluacion.php?id=<?= $id ?>"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><button class="primary send-evaluation" type="submit"><?= $evaluation['status'] === 'processing' ? 'Consultar o reintentar análisis' : 'Solicitar análisis con IA' ?> <span aria-hidden="true">→</span></button><p class="field-help">Se enviará la imagen al servicio de IA configurado. Un análisis interrumpido puede reintentarse después de 10 minutos.</p></form><?php endif ?>
<?php endif ?><p class="disclaimer">Esta salida de IA es una orientación preliminar y debe ser revisada por un profesional. No sustituye una evaluación clínica ni confirma o descarta cáncer.</p></section><a class="text-link" href="evaluaciones.php#nueva">+ Iniciar otra evaluación con una imagen</a></main></body></html>
