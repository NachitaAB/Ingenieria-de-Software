<?php
declare(strict_types=1);
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; img-src 'self' data:; base-uri 'self'; frame-ancestors 'none'");
$versions = require __DIR__ . '/legal/versions.php';
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Condiciones de uso · Onco-Oral</title>
  <link rel="stylesheet" href="/assets/legal.css?v=1">
</head>
<body>
<main class="legal-page">
  <a class="back-link" href="/index.php?view=registro">← Volver al registro</a>
  <p class="eyebrow">ONCO-ORAL · PROTOTIPO ACADÉMICO</p>
  <h1>Condiciones de uso</h1>
  <p class="version">Versión <?= htmlspecialchars($versions['terms'], ENT_QUOTES, 'UTF-8') ?></p>

  <h2>1. Sobre el proyecto</h2>
  <p>Onco-Oral es un proyecto de alumno para la Universidad Viña del Mar, desarrollado por el grupo ByteLab como prototipo académico semestral independiente. No se presenta como un prestador de salud ni como un sistema clínico certificado.</p>

  <h2>2. Edad de uso</h2>
  <p>Solo pueden crear cuentas y utilizar el prototipo personas de 18 años o más. La fecha de nacimiento se valida al crear la cuenta.</p>

  <h2>3. Alcance del análisis con IA</h2>
  <p>El modelo entrega una orientación preliminar para fines del prototipo. Su resultado no constituye un diagnóstico, no confirma ni descarta cáncer y no reemplaza la evaluación, diagnóstico ni tratamiento de un profesional de salud. Si tienes una inquietud de salud, consulta a un profesional.</p>

  <h2>4. Uso de la cuenta e imágenes</h2>
  <p>La cuenta permite enviar una imagen oral, solicitar su análisis y consultar evaluaciones guardadas. La persona usuaria declara que tiene derecho a compartir la imagen y que la utiliza para el propósito indicado. No subas imágenes de otras personas sin contar con autorización.</p>

  <h2>5. Investigación y entrenamiento de IA</h2>
  <p>El uso de imágenes aportadas por usuarios para investigación, entrenamiento o validación de IA requiere una autorización opcional y separada. Rechazarla no impide solicitar un análisis individual. La autorización puede retirarse escribiendo a <a href="mailto:Bytelaboncooral@gmail.com">Bytelaboncooral@gmail.com</a>; el equipo atenderá la solicitud según el protocolo académico y las obligaciones aplicables.</p>

  <h2>6. Credenciales y uso responsable</h2>
  <p>La persona usuaria debe mantener sus credenciales en reserva, utilizar información veraz y avisar al equipo si detecta un acceso no autorizado. No debe intentar acceder a cuentas, imágenes o evaluaciones de otras personas ni alterar el funcionamiento del prototipo.</p>

  <h2>7. Contacto</h2>
  <p>Para consultas sobre estas condiciones, escribe a <a href="mailto:Bytelaboncooral@gmail.com">Bytelaboncooral@gmail.com</a>.</p>
</main>
</body>
</html>
