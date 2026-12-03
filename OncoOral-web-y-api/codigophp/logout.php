<?php
require __DIR__ . '/bootstrap.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Allow: POST'); http_response_code(405); exit; }
csrf();
if (isset($_SESSION['user_id'])) audit((int)$_SESSION['user_id'], 'cierre_sesion');
$_SESSION = [];
$parameters = session_get_cookie_params();
setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $parameters['path'], 'secure' => $parameters['secure'], 'httponly' => true, 'samesite' => 'Lax']);
session_destroy();
redirect('index.php');
