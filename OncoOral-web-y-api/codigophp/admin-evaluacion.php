<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/admin-service.php';
$account = user();
if (!$account) redirect('index.php');
require_admin($account);
$inputId = $_GET['id'] ?? '';
$id = is_string($inputId) && ctype_digit($inputId) ? (int)$inputId : 0;
$query = db()->prepare('SELECT v.*, u.name AS patient_name, u.document_number, r.name AS reviewer_name FROM evaluations v JOIN users u ON u.id = v.user_id LEFT JOIN users r ON r.id = v.reviewed_by WHERE v.id = ?');
$query->execute([$id]);
$evaluation = $query->fetch();
if (!$evaluation) { http_response_code(404); exit('Evaluación no disponible.'); }
$error = '';
$draft = $evaluation['final_diagnosis'] ?? $evaluation['diagnosis'] ?? '';
$reason = '';
$version = (int)$evaluation['review_version'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf();
    $draft = field('final_diagnosis');
    $reason = field('reason');
    $inputVersion = field('version');
    try {
        if (!ctype_digit($inputVersion) || strlen($inputVersion) > 10) throw new InvalidArgumentException('Versión del formulario inválida. Recarga la página.');
        $version = (int)$inputVersion;
        save_final_diagnosis($account, $id, $draft, $reason, $version);
        $_SESSION['review_saved'] = true;
        redirect('admin-evaluacion.php?id=' . $id);
    } catch (InvalidArgumentException $exception) { $error = $exception->getMessage(); }
}
$query = db()->prepare('SELECT id, slot FROM evaluation_images WHERE evaluation_id = ? ORDER BY slot');
$query->execute([$id]);
$images = $query->fetchAll();
$historyQuery = db()->prepare('SELECT h.*, u.name AS reviewer_name FROM evaluation_reviews h LEFT JOIN users u ON u.id = h.reviewer_id WHERE h.evaluation_id = ? ORDER BY h.version DESC LIMIT 51');
$historyQuery->execute([$id]);
$history = $historyQuery->fetchAll();
$olderHistory = count($history) > 50;
$history = array_slice($history, 0, 50);
$saved = !empty($_SESSION['review_saved']); unset($_SESSION['review_saved']);
audit((int)$account['id'], 'consulta_evaluacion_admin');
admin_header($account, 'Revisión de evaluación');
?>
<section class="greeting"><span class="eyebrow muted">REVISIÓN DE RESULTADOS</span><h1>Evaluación #<?= $id ?></h1><p><?= e($evaluation['patient_name']) ?> · Documento <?= e($evaluation['document_number'] ?? 'Sin documento') ?></p><a class="text-link" href="admin-paciente.php?id=<?= (int)$evaluation['user_id'] ?>">← Todas las evaluaciones del paciente</a></section>
<?php if ($saved): ?><div class="alert success" role="status">Resultado final guardado. El paciente ya puede consultarlo.</div><?php endif ?><?php if ($error): ?><div class="alert error" role="alert"><?= e($error) ?></div><?php endif ?>
<section class="detail-card"><h2>Imágenes y antecedentes del envío</h2><p class="field-help">Fecha de toma: <?= e($evaluation['taken_on']) ?> · Envío: <?= e($evaluation['created_at']) ?> UTC</p><p class="preserve-lines"><?= e($evaluation['details']) ?></p><div class="image-gallery"><?php foreach ($images as $image): ?><figure><a href="imagen.php?id=<?= (int)$image['id'] ?>" target="_blank" rel="noopener"><img src="imagen.php?id=<?= (int)$image['id'] ?>" alt="Imagen <?= (int)$image['slot'] ?> de esta evaluación"></a><figcaption>Imagen <?= (int)$image['slot'] ?> · Abrir tamaño completo</figcaption></figure><?php endforeach ?></div></section>
<section class="detail-card diagnosis-card"><h2>Salida original de IA</h2><p class="preserve-lines"><?= e($evaluation['diagnosis'] ?? 'Sin análisis de IA disponible. Puedes registrar un resultado final tras revisar las imágenes.') ?></p><p class="field-help">Modelo: <?= e($evaluation['model_name'] ?? 'No disponible') ?></p></section>
<section class="detail-card diagnosis-card"><h2>Evaluar o modificar resultado final</h2><p class="evaluation-intro">El texto guardado se publicará en el historial del paciente. La salida original de IA no se sobrescribe.</p><form method="post" action="admin-evaluacion.php?id=<?= $id ?>"><input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>"><input type="hidden" name="version" value="<?= $version ?>"><label for="final_diagnosis">Diagnóstico / resultado final</label><textarea id="final_diagnosis" name="final_diagnosis" rows="8" minlength="5" maxlength="4000" required><?= e($draft) ?></textarea><label for="reason">Motivo de la revisión o corrección (registro interno)</label><textarea id="reason" name="reason" rows="3" minlength="5" maxlength="1000" required><?= e($reason) ?></textarea><button class="primary send-evaluation" type="submit">Guardar y publicar resultado final →</button></form></section>
<section class="detail-card"><h2>Historial de revisiones</h2><?php if (!$history): ?><p>Aún no hay revisiones.</p><?php endif ?><?php foreach ($history as $review): ?><details class="review-entry"><summary>Versión <?= (int)$review['version'] ?> · <?= e($review['created_at']) ?> UTC · <?= e($review['reviewer_name'] ?? 'Usuario eliminado') ?></summary><h3>Motivo</h3><p class="preserve-lines"><?= e($review['reason']) ?></p><h3>Resultado final anterior</h3><p class="preserve-lines"><?= e($review['previous_diagnosis'] ?? 'No existía un resultado final') ?></p><h3>Resultado publicado</h3><p class="preserve-lines"><?= e($review['final_diagnosis']) ?></p></details><?php endforeach ?><?php if ($olderHistory): ?><p class="field-help">Se muestran las últimas 50 revisiones; las anteriores se conservan en la base de datos.</p><?php endif ?></section><?php admin_footer(); ?>
