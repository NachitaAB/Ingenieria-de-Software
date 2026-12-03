<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/admin-service.php';
$account = user();
if (!$account) redirect('index.php');
require_admin($account);
$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
if (strlen($search) > 190) $search = '';
$page = is_string($_GET['page'] ?? null) && ctype_digit($_GET['page']) ? min(100000, max(1, (int)$_GET['page'])) : 1;
$offset = ($page - 1) * 20;
$sql = 'SELECT u.id, u.name, u.document_number, v.id AS evaluation_id, v.taken_on, v.status, v.diagnosis, v.final_diagnosis, (SELECT COUNT(*) FROM evaluations x WHERE x.user_id = u.id) AS total FROM users u JOIN evaluations v ON v.id = (SELECT MAX(x.id) FROM evaluations x WHERE x.user_id = u.id)';
$params = [];
if ($search !== '') {
    $sql .= ' WHERE (u.name LIKE ? OR u.document_number LIKE ? OR u.email LIKE ?)';
    $params = array_fill(0, 3, '%' . $search . '%');
}
$sql .= ' ORDER BY v.id DESC LIMIT 21 OFFSET ' . $offset;
$query = db()->prepare($sql);
$query->execute($params);
$patients = $query->fetchAll();
$hasMore = count($patients) > 20;
$patients = array_slice($patients, 0, 20);
audit((int)$account['id'], 'consulta_listado_pacientes');
admin_header($account, 'Administración');
?>
<section class="greeting"><span class="eyebrow muted">GESTIÓN DE EVALUACIONES</span><h1>Pacientes y resultados</h1><p>Pacientes con imágenes enviadas. Selecciona uno para consultar todas sus evaluaciones.</p></section>
<form class="admin-search" method="get" action="admin.php"><label for="q">Buscar por nombre, documento o correo</label><div><input id="q" name="q" maxlength="190" value="<?= e($search) ?>" placeholder="Buscar paciente"><button class="primary" type="submit">Buscar</button></div></form>
<div class="detail-card table-wrap"><table><caption>Pacientes con evaluaciones · resultado de su último envío</caption><thead><tr><th>Paciente</th><th>Documento</th><th>Evaluaciones</th><th>Fecha de toma</th><th>Resultado del último envío</th><th>Acción</th></tr></thead><tbody>
<?php foreach ($patients as $patient): ?><tr><td><a class="text-link" href="admin-paciente.php?id=<?= (int)$patient['id'] ?>"><?= e($patient['name']) ?></a></td><td><?= e($patient['document_number'] ?? 'Sin documento') ?></td><td><?= (int)$patient['total'] ?></td><td><?= e($patient['taken_on']) ?></td><td><span class="pill"><?= $patient['final_diagnosis'] !== null ? 'Resultado final revisado' : ($patient['diagnosis'] !== null ? 'IA pendiente de revisión' : 'Sin resultado') ?></span><p class="table-result"><?= e($patient['final_diagnosis'] ?? $patient['diagnosis'] ?? 'Pendiente de análisis y revisión.') ?></p></td><td><a class="text-link" href="admin-evaluacion.php?id=<?= (int)$patient['evaluation_id'] ?>">Revisar último envío →</a></td></tr><?php endforeach ?>
<?php if (!$patients): ?><tr><td colspan="6">No se encontraron pacientes con evaluaciones.</td></tr><?php endif ?>
</tbody></table></div><nav class="pagination" aria-label="Páginas de pacientes"><?php if ($page > 1): ?><a href="admin.php?page=<?= $page - 1 ?>&amp;q=<?= e(rawurlencode($search)) ?>">← Anterior</a><?php endif ?><span>Página <?= $page ?></span><?php if ($hasMore): ?><a href="admin.php?page=<?= $page + 1 ?>&amp;q=<?= e(rawurlencode($search)) ?>">Siguiente →</a><?php endif ?></nav>
<?php admin_footer(); ?>
