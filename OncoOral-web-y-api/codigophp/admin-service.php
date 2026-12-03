<?php
declare(strict_types=1);

function require_admin(?array $account): void {
    if (!$account || ($account['role'] ?? '') !== 'administrador') {
        http_response_code(403);
        exit('No tienes permiso para acceder a Administración.');
    }
}

function save_final_diagnosis(array $account, int $id, string $diagnosis, string $reason, int $expectedVersion): void {
    require_admin($account);
    if (strlen($diagnosis) < 5 || strlen($diagnosis) > 16000 || !preg_match('//u', $diagnosis)) throw new InvalidArgumentException('Escribe un resultado final de entre 5 y 16000 bytes.');
    if (strlen($reason) < 5 || strlen($reason) > 4000 || !preg_match('//u', $reason)) throw new InvalidArgumentException('Indica el motivo de la revisión (entre 5 y 4000 bytes).');
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $query = $pdo->prepare('SELECT final_diagnosis, review_version FROM evaluations WHERE id = ? FOR UPDATE');
        $query->execute([$id]);
        $current = $query->fetch();
        if (!$current) throw new InvalidArgumentException('La evaluación ya no está disponible.');
        if ((int)$current['review_version'] !== $expectedVersion) throw new InvalidArgumentException('Otro administrador actualizó esta evaluación. Copia tu texto y recarga la página para revisar la versión más reciente.');
        $next = $expectedVersion + 1;
        $pdo->prepare('INSERT INTO evaluation_reviews (evaluation_id, reviewer_id, previous_diagnosis, final_diagnosis, reason, version) VALUES (?, ?, ?, ?, ?, ?)')->execute([$id, $account['id'], $current['final_diagnosis'], $diagnosis, $reason, $next]);
        $pdo->prepare('UPDATE evaluations SET final_diagnosis = ?, reviewed_by = ?, reviewed_at = UTC_TIMESTAMP(), review_version = ? WHERE id = ?')->execute([$diagnosis, $account['id'], $next, $id]);
        audit((int)$account['id'], 'resultado_final_actualizado');
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}

function admin_header(array $account, string $title): void {
    $activePage = 'admin';
    ?><!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($title) ?> · Onco-Oral</title><link rel="stylesheet" href="assets/style.css?v=4"><link rel="stylesheet" href="assets/evaluations.css?v=4"><link rel="stylesheet" href="assets/admin.css?v=4"></head><body class="dashboard"><?php require __DIR__ . '/sidebar.php'; ?><main class="workspace"><header class="workspace-top"><a href="admin.php">Administración / Pacientes y evaluaciones</a><span class="pill">Administrador</span></header><?php
}

function admin_footer(): void {
    ?><p class="disclaimer">Los cambios del resultado final quedan registrados y son visibles para el paciente. La salida original de la IA se conserva.</p></main></body></html><?php
}
