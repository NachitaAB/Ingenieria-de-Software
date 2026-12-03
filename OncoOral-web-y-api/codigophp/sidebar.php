<?php
if (!isset($account) || !is_array($account)) { http_response_code(403); exit; }
$activePage = $activePage ?? 'home';
$roleLabels = ['paciente' => 'Paciente', 'especialista' => 'Especialista', 'administrador' => 'Administrador'];
?>
<link rel="stylesheet" href="assets/responsive.css?v=1">
<aside class="sidebar">
    <a class="brand" href="panel.php" aria-label="Onco-Oral, Mi espacio">
        <img src="assets/img/logo-onco-oral-header.png?v=20261122c" alt="Onco-Oral Detection Early" width="230" height="75">
    </a>
    <nav aria-label="Panel">
        <a class="<?= $activePage === 'home' ? 'selected' : '' ?>" href="panel.php" <?= $activePage === 'home' ? 'aria-current="page"' : '' ?>>◫ &nbsp; Mi espacio</a>
        <a class="<?= $activePage === 'evaluations' ? 'selected' : '' ?>" href="evaluaciones.php" <?= $activePage === 'evaluations' ? 'aria-current="page"' : '' ?>>▤ &nbsp; Mis evaluaciones</a>
        <a href="panel.php#activity">◷ &nbsp; Actividad de acceso</a>
        <a href="panel.php#account">◯ &nbsp; Mi cuenta</a>
    </nav>
    <?php if ($account['role'] === 'administrador'): ?>
        <nav aria-label="Administración">
            <a class="<?= $activePage === 'admin' ? 'selected' : '' ?>" href="admin.php" <?= $activePage === 'admin' ? 'aria-current="page"' : '' ?>>⚙ &nbsp; Administración</a>
        </nav>
    <?php endif ?>
    <div class="sidebar-bottom">
        <span class="eyebrow">TU PERFIL</span>
        <strong><?= e($account['name']) ?></strong>
        <small><?= e($roleLabels[$account['role']] ?? 'Paciente') ?></small>
        <form method="post" action="logout.php">
            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
            <button class="logout">Cerrar sesión ↗</button>
        </form>
    </div>
</aside>
