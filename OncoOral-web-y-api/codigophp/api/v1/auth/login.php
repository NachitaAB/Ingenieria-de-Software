<?php
require_once dirname(__DIR__) . '/common.php';
api_method('POST');
$data = api_json();
$document = is_string($data['documento'] ?? null) ? $data['documento'] : '';
$password = is_string($data['clave'] ?? null) ? $data['clave'] : '';
if (!login_user($document, $password)) api_error('No fue posible iniciar sesión. Revisa tus credenciales; tras 5 intentos fallidos espera 15 minutos.', 401);
$account = user();
if (!$account) api_error('No fue posible iniciar la sesión.', 500);
api_ok(['token' => api_issue_token((int)$account['id']), 'user' => api_public_user($account)]);
