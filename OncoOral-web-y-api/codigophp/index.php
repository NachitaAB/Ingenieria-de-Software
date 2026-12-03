<?php
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/profile.php';
require __DIR__ . '/auth.php';
if (user()) redirect('panel.php');
$register = ($_GET['view'] ?? '') === 'registro';
$error = '';
$profile = array_fill_keys(['document_number', 'country', 'first_names', 'last_names', 'email', 'birth_date', 'phone_number'], '');
$profile['phone_prefix'] = '+56';
$today = (new DateTimeImmutable('today', new DateTimeZone('America/Santiago')))->format('Y-m-d');
$adultBirthDateLimit = (new DateTimeImmutable('today', new DateTimeZone('America/Santiago')))->modify('-18 years')->format('Y-m-d');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf();
    foreach ($profile as $key => $value) $profile[$key] = field($key);
    $profile['email'] = strtolower($profile['email']);
    $profile['document_number'] = normalize_document($profile['document_number']);
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if ($register) {
        $error = register_user(
            $profile,
            $password,
            is_string($_POST['confirmation'] ?? null) ? $_POST['confirmation'] : '',
            ($_POST['accept_terms'] ?? '') === '1',
            ($_POST['acknowledge_privacy'] ?? '') === '1',
            ($_POST['accept_health_processing'] ?? '') === '1',
            ($_POST['consent_ai_research'] ?? '') === '1'
        ) ?? '';
        if ($error === '') { $_SESSION['registered'] = true; redirect('index.php'); }
    } else {
        if (login_user($profile['document_number'], $password)) redirect('panel.php');
        $error = 'No fue posible iniciar sesión. Revisa tus credenciales. Tras 5 intentos fallidos, espera 15 minutos.';
    }
}
$registered = !empty($_SESSION['registered']);
unset($_SESSION['registered']);
?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= $register ? 'Crear cuenta' : 'Iniciar sesión' ?> · Onco-Oral</title><meta name="description" content="Plataforma Onco-Oral para el seguimiento de evaluaciones de salud oral."><meta name="theme-color" content="#19534d"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="Onco-Oral"><meta name="apple-mobile-web-app-status-bar-style" content="default"><link rel="manifest" href="/manifest.json"><link rel="apple-touch-icon" href="/icons/icon-192.png"><link rel="icon" href="/icons/icon-192.png" type="image/png"><link rel="stylesheet" href="assets/style.css?v=2"><link rel="stylesheet" href="assets/profile.css?v=2"><link rel="stylesheet" href="assets/responsive.css?v=1"><link rel="stylesheet" href="/assets/mobile-keyboard.css?v=1"><link rel="stylesheet" href="/assets/legal.css?v=1"><link rel="stylesheet" href="/assets/password-visibility.css?v=1"><link rel="stylesheet" href="/assets/login-brand.css?v=2"><style>
.brand.brand-with-logo {
    display: block;
    width: min(100%, 230px);
    max-width: 230px;
}
.brand-with-logo .brand-logo {
    display: block;
    width: 100%;
    height: auto;
}
</style></head>
<body class="access-page">
<section class="story">
    <a class="brand brand-with-logo" href="index.php">
    <img src="assets/img/logo-onco-oral-header.png?v=20261122b" alt="Onco-Oral Detection Early" class="brand-logo" width="230" height="75" style="display: block; width: 100%; height: auto;">
</a>
    <div class="story-copy"><span class="eyebrow">TECNOLOGÍA AL SERVICIO DEL CUIDADO</span><h1>Una mirada temprana<br>Un mejor comienzo</h1><p>Un espacio para acompañar la evaluación de tu salud oral y conectar cada paso de tu cuidado</p>
    <div class="care-graphic" aria-hidden="true"><div class="orbit orbit-one"></div><div class="orbit orbit-two"></div><div class="care-center">+</div><span class="graphic-label">Cuidado conectado</span><span class="graphic-dot"></span></div>
    <div class="story-features"><span>01 <strong>Acceso personal</strong></span><span>02 <strong>Seguimiento continuo</strong></span><span>03 <strong>Apoyo profesional</strong></span></div></div>
    <footer>PROYECTO ACADÉMICO <span>Universidad Viña del Mar</span></footer>
</section>
<main class="form-side"><div class="form-wrap"><div class="top-note"><span class="status-dot"></span> TU ESPACIO DE SALUD ORAL</div><p class="eyebrow muted">BIENVENIDO A ONCO-ORAL</p><h2><?= $register ? 'Comienza tu cuidado' : 'Qué bueno verte' ?></h2><p class="intro"><?= $register ? 'Crea tu cuenta de paciente para acceder a la plataforma.' : 'Ingresa a tu cuenta para continuar.' ?></p>
<nav class="tabs" aria-label="Acceso"><a class="<?= !$register ? 'active' : '' ?>" href="index.php" <?= !$register ? 'aria-current="page"' : '' ?>>Iniciar sesión</a><a class="<?= $register ? 'active' : '' ?>" href="index.php?view=registro" <?= $register ? 'aria-current="page"' : '' ?>>Crear cuenta</a></nav>
<?php if ($error): ?><div class="alert error" role="alert"><?= e($error) ?></div><?php endif ?>
<?php if ($registered): ?><div class="alert success" role="status">Tu cuenta fue creada. Inicia sesión con tu número de documento y clave</div><?php endif ?>
<form method="post" action="<?= $register ? 'index.php?view=registro' : 'index.php' ?>">
<input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
<label for="document_number">Número de documento</label><input id="document_number" name="document_number" type="text" autocomplete="<?= $register ? 'off' : 'username' ?>" required maxlength="60" value="<?= e($profile['document_number']) ?>" aria-describedby="document-help" placeholder="Ej.: 12.345.678-K">
<p id="document-help" class="field-help">RUT, DNI o pasaporte. En RUT incluye el dígito verificador; puntos y guion son opcionales.</p>
<?php if ($register): ?>
<label for="country">País del documento</label><input id="country" name="country" autocomplete="country-name" required minlength="2" maxlength="100" list="countries" placeholder="Ej.: Chile" value="<?= e($profile['country']) ?>"><datalist id="countries"><option value="Chile"><option value="Argentina"><option value="Perú"><option value="Bolivia"><option value="Colombia"><option value="Ecuador"><option value="Venezuela"><option value="Uruguay"><option value="Paraguay"><option value="Brasil"><option value="México"><option value="España"></datalist>
<div class="form-grid"><div><label for="first_names">Nombres</label><input id="first_names" name="first_names" autocomplete="given-name" required minlength="2" maxlength="100" value="<?= e($profile['first_names']) ?>" placeholder="Tus nombres"></div><div><label for="last_names">Apellidos</label><input id="last_names" name="last_names" autocomplete="family-name" required minlength="2" maxlength="100" value="<?= e($profile['last_names']) ?>" placeholder="Tus apellidos"></div></div>
<label for="email">Correo electrónico</label><input id="email" name="email" type="email" autocomplete="email" required maxlength="190" placeholder="nombre@correo.cl" value="<?= e($profile['email']) ?>">
<label for="birth_date">Fecha de nacimiento</label><input id="birth_date" name="birth_date" type="date" autocomplete="bday" required max="<?= e($adultBirthDateLimit) ?>" value="<?= e($profile['birth_date']) ?>"><p class="field-help">Este prototipo solo permite crear cuentas a personas de 18 años o más.</p>
<div class="form-grid phone-grid"><div><label for="phone_prefix">Prefijo internacional</label><input id="phone_prefix" name="phone_prefix" type="tel" autocomplete="tel-country-code" required pattern="\+[1-9][0-9]{0,2}" maxlength="4" list="prefixes" value="<?= e($profile['phone_prefix']) ?>" placeholder="+56"><datalist id="prefixes"><option value="+56" label="Chile"><option value="+54" label="Argentina"><option value="+51" label="Perú"><option value="+591" label="Bolivia"><option value="+57" label="Colombia"><option value="+593" label="Ecuador"><option value="+58" label="Venezuela"><option value="+598" label="Uruguay"><option value="+595" label="Paraguay"><option value="+55" label="Brasil"><option value="+52" label="México"><option value="+34" label="España"><option value="+1" label="Estados Unidos / Canadá"></datalist></div><div><label for="phone_number">Número telefónico</label><input id="phone_number" name="phone_number" type="tel" autocomplete="tel-national" inputmode="numeric" required pattern="[0-9]{4,14}" maxlength="14" value="<?= e($profile['phone_number']) ?>" placeholder="912345678"></div></div><p class="field-help">Ejemplo de Chile: +56 y 912345678. Escribe el número sin repetir el prefijo, sin espacios ni guiones.</p>
<?php endif ?>
<label for="password">Clave</label><div class="password-field"><input id="password" name="password" type="password" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" required <?= $register ? 'minlength="12" maxlength="72"' : '' ?> aria-describedby="password-help" placeholder="<?= $register ? 'Al menos 12 caracteres' : 'Ingresa tu clave' ?>" data-password-input><button class="password-toggle" type="button" data-password-toggle aria-label="Mostrar contraseña" aria-pressed="false" title="Mostrar contraseña"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="eye-slash" d="M4 4 20 20"/></svg></button></div>
<p id="password-help" class="field-help"><?= $register ? 'Entre 12 y 72 bytes. Puedes usar una frase fácil de recordar.' : 'Tu acceso es personal. No compartas tu contraseña.' ?></p>
<?php if ($register): ?><label for="confirmation">Confirmar contraseña</label><div class="password-field"><input id="confirmation" name="confirmation" type="password" autocomplete="new-password" required minlength="12" maxlength="72" placeholder="Repite tu contraseña" data-password-input><button class="password-toggle" type="button" data-password-toggle aria-label="Mostrar contraseña" aria-pressed="false" title="Mostrar contraseña"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="eye-slash" d="M4 4 20 20"/></svg></button></div>
<fieldset class="legal-consents"><legend>Condiciones y uso de tus datos</legend>
<label class="consent-option"><input type="checkbox" name="accept_terms" value="1" required <?= (($_POST['accept_terms'] ?? '') === '1') ? 'checked' : '' ?>> <span>Acepto las <a href="terminos.php" target="_blank" rel="noopener">condiciones de uso</a>.</span></label>
<label class="consent-option"><input type="checkbox" name="acknowledge_privacy" value="1" required <?= (($_POST['acknowledge_privacy'] ?? '') === '1') ? 'checked' : '' ?>> <span>Declaro que leí el <a href="privacidad.php" target="_blank" rel="noopener">aviso de privacidad</a>.</span></label>
<label class="consent-option"><input type="checkbox" name="accept_health_processing" value="1" required <?= (($_POST['accept_health_processing'] ?? '') === '1') ? 'checked' : '' ?>> <span>Autorizo el tratamiento de mis datos e imagen oral para realizar el análisis solicitado y guardar el resultado en mi historial del prototipo.</span></label>
<label class="consent-option"><input type="checkbox" name="consent_ai_research" value="1" <?= (($_POST['consent_ai_research'] ?? '') === '1') ? 'checked' : '' ?>> <span>Autorizo opcionalmente el uso de mis imágenes para investigación, entrenamiento o validación de IA. Esta decisión es opcional y no condiciona el análisis individual.</span></label>
<p class="field-help">La autorización opcional para investigación puede retirarse escribiendo a <a href="mailto:Bytelaboncooral@gmail.com">Bytelaboncooral@gmail.com</a>. El equipo registrará tu decisión y su versión.</p>
</fieldset><?php endif ?>
<button class="primary" type="submit"><?= $register ? 'Crear mi cuenta' : 'Ingresar a mi cuenta' ?><span aria-hidden="true">→</span></button>
<?php if (!$register): ?><p class="forgot-password"><a href="recuperar-clave.php">¿Olvidaste tu contraseña?</a></p><?php endif ?>
</form>
<div class="privacy"><span aria-hidden="true">◇</span><p>Tu información, en tu espacio<br><small>Acceso protegido con una sesión personal</small></p></div>
<p class="disclaimer">Herramienta de apoyo al tamizaje. No emite diagnósticos definitivos ni sustituye la evaluación profesional</p>
</div><footer class="form-footer">Onco-Oral Detection Early <span>Proyecto de alumno para la Universidad Viña del Mar</span></footer></main>
<script src="/pwa-focus.js" defer></script>
<script src="/pwa-register.js" defer></script>
<script src="/assets/password-visibility.js?v=1" defer></script>
</body></html>
