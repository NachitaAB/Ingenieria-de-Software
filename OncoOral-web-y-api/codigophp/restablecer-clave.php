<?php
require __DIR__ . '/bootstrap.php';

$token = is_string($_POST['token'] ?? null) ? trim($_POST['token']) : (is_string($_GET['token'] ?? null) ? trim($_GET['token']) : '');
$tokenValid = (bool)preg_match('/\A[a-f0-9]{64}\z/', $token);
$success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf();
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirmation = is_string($_POST['confirmation'] ?? null) ? $_POST['confirmation'] : '';

    if (!$tokenValid) {
        $error = 'El enlace no es válido o venció. Solicita uno nuevo.';
    } elseif (strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
        $error = 'Usa una contraseña de entre 12 y 72 bytes.';
    } elseif ($password !== $confirmation) {
        $error = 'Las contraseñas no coinciden.';
    } else {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $query = $pdo->prepare('SELECT id, user_id FROM password_reset_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > UTC_TIMESTAMP() LIMIT 1 FOR UPDATE');
            $query->execute([hash('sha256', $token)]);
            $reset = $query->fetch();

            if (!$reset) {
                $pdo->rollBack();
                $error = 'El enlace no es válido o venció. Solicita uno nuevo.';
            } else {
                $userId = (int)$reset['user_id'];
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
                $pdo->prepare('UPDATE password_reset_tokens SET used_at = UTC_TIMESTAMP() WHERE user_id = ? AND used_at IS NULL')->execute([$userId]);
                $pdo->prepare('UPDATE api_tokens SET revoked_at = UTC_TIMESTAMP() WHERE user_id = ? AND revoked_at IS NULL')->execute([$userId]);
                audit($userId, 'restablecer_clave');
                $pdo->commit();
                $success = true;
                $token = '';
                session_regenerate_id(true);
                $_SESSION['csrf'] = bin2hex(random_bytes(32));
            }
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
    }
}

$validForForm = false;
if (!$success && $tokenValid && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $query = db()->prepare('SELECT id FROM password_reset_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > UTC_TIMESTAMP() LIMIT 1');
    $query->execute([hash('sha256', $token)]);
    $validForForm = (bool)$query->fetchColumn();
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="referrer" content="no-referrer">
  <title>Nueva contraseña · Onco-Oral</title>
  <link rel="icon" href="/icons/icon-192.png" type="image/png">
  <link rel="stylesheet" href="/assets/password-visibility.css?v=1">
  <link rel="stylesheet" href="/assets/password-reset.css?v=1">
  <script src="/assets/password-visibility.js?v=1" defer></script>
</head>
<body>
  <main class="reset-card">
    <a class="reset-logo" href="index.php"><img src="/assets/img/logo-onco-oral-header.png" alt="Onco-Oral Detection Early"></a>
    <p class="eyebrow">ACCESO A TU CUENTA</p>
    <?php if ($success): ?>
      <h1>Contraseña actualizada</h1>
      <p>Ya puedes ingresar con tu nueva contraseña. Por seguridad, se cerraron las sesiones de la aplicación móvil.</p>
      <a class="reset-button" href="index.php">Ir a iniciar sesión</a>
    <?php elseif ($validForForm): ?>
      <h1>Crear una contraseña nueva</h1>
      <p>Elige una contraseña segura de al menos 12 caracteres.</p>
      <?php if ($error): ?><div class="reset-error" role="alert"><?= e($error) ?></div><?php endif ?>
      <form method="post" action="restablecer-clave.php">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <label for="password">Nueva contraseña</label>
        <div class="password-field"><input id="password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required data-password-input><button class="password-toggle" type="button" data-password-toggle aria-label="Mostrar contraseña" aria-pressed="false" title="Mostrar contraseña"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="eye-slash" d="M4 4 20 20"/></svg></button></div>
        <label for="confirmation">Confirmar contraseña</label>
        <div class="password-field"><input id="confirmation" name="confirmation" type="password" autocomplete="new-password" minlength="12" maxlength="72" required data-password-input><button class="password-toggle" type="button" data-password-toggle aria-label="Mostrar contraseña" aria-pressed="false" title="Mostrar contraseña"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="eye-slash" d="M4 4 20 20"/></svg></button></div>
        <button type="submit">Guardar nueva contraseña</button>
      </form>
    <?php else: ?>
      <h1>Enlace vencido o inválido</h1>
      <p>Solicita un nuevo enlace de recuperación. Cada enlace se puede usar una sola vez y vence después de 30 minutos.</p>
      <a class="reset-button" href="recuperar-clave.php">Solicitar otro enlace</a>
    <?php endif ?>
    <a class="back-link" href="index.php">Volver a iniciar sesión</a>
  </main>
</body>
</html>
