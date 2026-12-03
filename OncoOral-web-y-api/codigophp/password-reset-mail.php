<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

function send_password_reset_email(array $account, string $token): void {
    global $config;

    $smtp = $config['smtp'] ?? null;
    if (!is_array($smtp)
        || !is_string($smtp['host'] ?? null)
        || !is_string($smtp['username'] ?? null)
        || !is_string($smtp['password'] ?? null)
        || !in_array($smtp['encryption'] ?? '', ['ssl', 'tls'], true)
    ) {
        throw new RuntimeException('Configuración SMTP incompleta.');
    }

    $autoload = __DIR__ . '/vendor/autoload.php';
    if (!is_file($autoload)) throw new RuntimeException('No está instalada la librería de correo.');
    require_once $autoload;

    $mailer = new PHPMailer(true);
    $mailer->isSMTP();
    $mailer->Host = $smtp['host'];
    $mailer->SMTPAuth = true;
    $mailer->Username = $smtp['username'];
    $mailer->Password = $smtp['password'];
    $mailer->SMTPSecure = $smtp['encryption'] === 'ssl'
        ? PHPMailer::ENCRYPTION_SMTPS
        : PHPMailer::ENCRYPTION_STARTTLS;
    $mailer->Port = (int)($smtp['port'] ?? 465);
    $mailer->Timeout = 20;
    $mailer->CharSet = PHPMailer::CHARSET_UTF8;
    $mailer->setFrom($smtp['username'], 'Onco-Oral');
    $mailer->addAddress((string)$account['email'], (string)($account['name'] ?? ''));
    $mailer->isHTML(true);
    $mailer->Subject = 'Recuperación de contraseña · Onco-Oral';

    $safeName = htmlspecialchars((string)($account['first_names'] ?? 'paciente'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $link = 'https://onco-oral.flamingmu.com/restablecer-clave.php?token=' . rawurlencode($token);
    $safeLink = htmlspecialchars($link, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $mailer->Body = '<!doctype html><html lang="es"><meta charset="utf-8"><body style="font-family:Arial,sans-serif;color:#123b63">'
        . '<h1>Recupera tu contraseña</h1><p>Hola ' . $safeName . ',</p>'
        . '<p>Recibimos una solicitud para cambiar la contraseña de tu cuenta Onco-Oral.</p>'
        . '<p><a href="' . $safeLink . '" style="display:inline-block;padding:12px 20px;background:#1976a5;color:#fff;text-decoration:none;border-radius:6px">'
        . 'Crear una nueva contraseña</a></p><p>El enlace vence en 30 minutos y se puede usar una sola vez.</p>'
        . '<p>Si no solicitaste este cambio, puedes ignorar este correo.</p></body></html>';
    $mailer->AltBody = "Hola " . (string)($account['first_names'] ?? 'paciente')
        . ",\n\nPara cambiar tu contraseña de Onco-Oral, abre este enlace (vence en 30 minutos):\n"
        . $link . "\n\nSi no solicitaste el cambio, ignora este correo.";
    $mailer->send();
}
