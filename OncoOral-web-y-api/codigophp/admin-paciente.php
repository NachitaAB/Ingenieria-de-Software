<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/admin-service.php';
$account = user();
if (!$account) redirect('index.php');
require_admin($account);
$inputId = $_GET['id'] ?? '';
$id = is_string($inputId) && ctype_digit($inputId) ? (int)$inputId : 0;
$query = db()->prepare('SELECT id, name, document_number, email FROM users WHERE id = ? AND EXISTS (SELECT 1 FROM evaluations WHERE user_id = users.id)');
$query->execute([$id]);
$patient = $query->fetch();
if (!$patient) { http_response_code(404); exit('Paciente no disponible.'); }
$page = is_string($_GET['page'] ?? null) && ctype_digit($_GET['page']) ? min(100000, max(1, (int)$_GET['page'])) : 1;
$query = db()->prepare('SELECT id, taken_on, details, diagnosis, final_diagnosis, reviewed_at FROM evaluations WHERE user_id = ? ORDER BY id DESC LIMIT 21 OFFSET ' . (($page - 1) * 20));
$query->execute([$id]);
$evaluations = $query->fetchAll();
$hasMore = count($evaluations) > 20;
$evaluations = array_slice($evaluations, 0, 20);
audit((int)$account['id'], 'consulta_historial_paciente');
admin_header($account, 'Evaluaciones del paciente');
?>
<section class="greeting"><span class="eyebrow muted">HISTORIAL DEL PACIENTE</span><h1><?= e($patient['name']) ?></h1><p>Documento: <?= e($patient['document_number'] ?? 'Sin documento') ?> · <?= e($patient['email']) ?></p></section>
<?php foreach ($evaluations as $evaluation): ?><article class="detail-card history-item"><div class="section-heading"><h2>Evaluación #<?= (int)$evaluation['id'] ?></h2><span class="pill"><?= $evaluation['final_diagnosis'] !== null ? 'Resultado final revisado' : 'Pendiente de revisión' ?></span></div><p class="history-date">Fecha de toma: <?= e($evaluation['taken_on']) ?></p><p class="history-details"><?= e($evaluation['details']) ?></p><h3>Resultado final</h3><p class="preserve-lines"><?= e($evaluation['final_diagnosis'] ?? 'Todavía no se ha registrado un resultado final.') ?></p><a class="text-link" href="admin-evaluacion.php?id=<?= (int)$evaluation['id'] ?>">Ver imágenes y evaluar / modificar resultado →</a></article><?php endforeach ?>
<nav class="pagination" aria-label="Páginas de evaluaciones"><?php if ($page > 1): ?><a href="admin-paciente.php?id=<?= $id ?>&amp;page=<?= $page - 1 ?>">← Anterior</a><?php endif ?><span>Página <?= $page ?></span><?php if ($hasMore): ?><a href="admin-paciente.php?id=<?= $id ?>&amp;page=<?= $page + 1 ?>">Siguiente →</a><?php endif ?></nav><?php admin_footer(); ?>
