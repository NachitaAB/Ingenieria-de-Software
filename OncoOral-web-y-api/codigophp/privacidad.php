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
  <title>Aviso de privacidad · Onco-Oral</title>
  <link rel="stylesheet" href="/assets/legal.css?v=1">
</head>
<body>
<main class="legal-page">
  <a class="back-link" href="/index.php?view=registro">← Volver al registro</a>
  <p class="eyebrow">ONCO-ORAL · PROTOTIPO ACADÉMICO</p>
  <h1>Aviso de privacidad</h1>
  <p class="version">Versión <?= htmlspecialchars($versions['privacy_notice'], ENT_QUOTES, 'UTF-8') ?></p>
  <p>Este aviso explica cómo el grupo ByteLab trata datos en Onco-Oral, un proyecto de alumno para la Universidad Viña del Mar presentado como prototipo académico semestral independiente. Consultas: <a href="mailto:Bytelaboncooral@gmail.com">Bytelaboncooral@gmail.com</a>.</p>

  <h2>1. Datos tratados y motivos</h2>
  <ul>
    <li>Datos de cuenta: nombres, documento, país, correo, fecha de nacimiento y teléfono, para crear y administrar la cuenta.</li>
    <li>Imagen oral y detalle escrito por la persona, para solicitar el análisis y guardar la evaluación en su historial del prototipo.</li>
    <li>Resultado preliminar y datos de revisión, para mostrar y gestionar la evaluación.</li>
  </ul>

  <h2>2. Análisis de la imagen y acceso</h2>
  <p>La imagen se conserva en el hosting del sitio para que la persona usuaria consulte su historial. Para generar el análisis, el servidor envía la imagen mediante un túnel HTTPS de ngrok al notebook personal donde se ejecuta el modelo de IA; el resultado vuelve al sitio. La configuración se declara sin conservación permanente de copias en el notebook; el equipo debe controlar archivos temporales y registros técnicos. El uso de ngrok puede implicar tratamiento de metadatos de conexión por ese proveedor.</p>
  <p>La implementación actual también envía el nombre asociado a la cuenta junto con la imagen para personalizar el informe. El equipo debe proteger esa transmisión y evitar que el nombre o la imagen se guarden en registros técnicos que no sean necesarios.</p>
  <p>Cada paciente puede consultar sus propias evaluaciones. El especialista y el administrador del prototipo pueden acceder a todos los registros. El acceso debe limitarse a las personas autorizadas y mantenerse bajo control del equipo.</p>

  <h2>3. Conservación</h2>
  <p>El plazo definido por el proyecto para conservar cada evaluación, su imagen y sus resultados es de <strong>15 años desde la fecha de creación de la evaluación</strong>. Los datos de cuenta se mantienen mientras la cuenta esté activa y sean necesarios para asociar y proteger las evaluaciones. Al cumplirse el plazo, el equipo eliminará o anonimizará los registros, salvo que una obligación aplicable exija conservarlos por más tiempo.</p>

  <h2>4. Uso opcional en investigación de IA</h2>
  <p>Las imágenes aportadas por usuarios solo se destinarán a investigación, entrenamiento o validación del modelo si la persona marca la autorización opcional separada. Si no la acepta, puede utilizar el análisis individual. Para retirar la autorización o consultar sobre el uso de datos, escribe a <a href="mailto:Bytelaboncooral@gmail.com">Bytelaboncooral@gmail.com</a>.</p>
  <p>Los conjuntos descargados de Kaggle y otras fuentes deben utilizarse según la licencia y condiciones de cada fuente. La página o el archivo de origen de cada conjunto se debe identificar y documentar antes de reutilizarlo o redistribuirlo.</p>

  <h2>5. Solicitudes y contacto</h2>
  <p>Para solicitar información, corrección o eliminación de datos, escribe al correo de ByteLab. El equipo verificará la identidad de quien solicita y responderá conforme a la normativa aplicable y a las obligaciones de conservación.</p>

  <h2>6. Marco normativo</h2>
  <p>El proyecto debe revisar y aplicar la normativa chilena que corresponda a su operación, incluyendo las leyes 19.628, 21.719, 20.584, 20.120 y 21.663 cuando sean aplicables. La Ley 21.719 entra en vigencia el 15 de octubre de 2027. Este aviso describe las prácticas informadas por ByteLab y no constituye una certificación de cumplimiento legal.</p>
</main>
</body>
</html>
