<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/password-reset-mail.php';

$submitted = false;
$notice = 'Si existe una cuenta asociada a ese correo, recibirás un enlace para crear una nueva contraseña.';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf();
    $submitted = true;
    $email = strtolower(field('email'));

    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $query = db()->prepare('SELECT id, email, name, first_names FROM users WHERE email = ? LIMIT 1');
        $query->execute([$email]);
        $account = $query->fetch();

        if ($account) {
            $limit = db()->prepare('SELECT COUNT(*) FROM password_reset_tokens WHERE user_id = ? AND created_at >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 HOUR)');
            $limit->execute([(int)$account['id']]);
            if ((int)$limit->fetchColumn() < 3) {
                $token = bin2hex(random_bytes(32));
                $insert = db()->prepare('INSERT INTO password_reset_tokens (user_id, token_hash, expires_at) VALUES (?, ?, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 30 MINUTE))');
                $insert->execute([(int)$account['id'], hash('sha256', $token)]);

                try {
                    send_password_reset_email($account, $token);
                } catch (Throwable $error) {
                    db()->prepare('UPDATE password_reset_tokens SET used_at = UTC_TIMESTAMP() WHERE token_hash = ?')->execute([hash('sha256', $token)]);
                    error_log('Onco-Oral: no se pudo enviar un correo de recuperación.');
                }
            }
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="referrer" content="no-referrer">
  <title>Recuperar contraseña · Onco-Oral</title>
  <link rel="icon" href="/icons/icon-192.png" type="image/png">
  <link rel="stylesheet" href="/assets/password-visibility.css?v=1">
  <link rel="stylesheet" href="/assets/password-reset.css?v=1">
  <script src="/assets/password-visibility.js?v=1" defer></script>
</head>
<body>
  <main class="reset-card">
    <a class="reset-logo" href="index.php"><img src="/assets/img/logo-onco-oral-header.png" alt="Onco-Oral Detection Early"></a>
    <p class="eyebrow">ACCESO A TU CUENTA</p>
    <h1>Recuperar contraseña</h1>
    <p>Escribe el correo electrónico registrado en tu cuenta. Te enviaremos un enlace temporal para crear una contraseña nueva.</p>
    <?php if ($submitted): ?><div class="reset-notice" role="status"><?= e($notice) ?></div><?php endif ?>
    <?php if (!$submitted): ?>
    <form method="post" action="recuperar-clave.php">
      <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
      <label for="email">Correo electrónico</label>
      <input id="email" name="email" type="email" autocomplete="email" maxlength="190" required>
      <button type="submit">Enviar enlace de recuperación</button>
    </form>
    <?php endif ?>
    <a class="back-link" href="index.php">Volver a iniciar sesión</a>
    <p class="small-note">Si ya no tienes acceso a tu correo, contacta al equipo del proyecto.</p>
  </main>
</body>
</html>
