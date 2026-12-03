<?php
require_once dirname(__DIR__) . '/common.php';
api_method('POST');
$data = api_json();
$profile = [
    'document_number' => normalize_document(is_string($data['documento'] ?? null) ? trim($data['documento']) : ''),
    'country' => is_string($data['pais'] ?? null) ? trim($data['pais']) : '',
    'first_names' => is_string($data['nombres'] ?? null) ? trim($data['nombres']) : '',
    'last_names' => is_string($data['apellidos'] ?? null) ? trim($data['apellidos']) : '',
    'email' => is_string($data['correo'] ?? null) ? strtolower(trim($data['correo'])) : '',
    'birth_date' => is_string($data['fechaNacimiento'] ?? null) ? trim($data['fechaNacimiento']) : '',
    'phone_prefix' => is_string($data['prefijoTelefono'] ?? null) ? trim($data['prefijoTelefono']) : '',
    'phone_number' => is_string($data['telefono'] ?? null) ? preg_replace('/\D+/', '', $data['telefono']) : '',
];
$password = is_string($data['clave'] ?? null) ? $data['clave'] : '';
$confirmation = is_string($data['confirmacion'] ?? null) ? $data['confirmacion'] : '';
$error = register_user(
    $profile,
    $password,
    $confirmation,
    ($data['aceptaTerminos'] ?? false) === true,
    ($data['confirmaPrivacidad'] ?? false) === true,
    ($data['autorizaAnalisisImagen'] ?? false) === true,
    ($data['autorizaInvestigacionIA'] ?? false) === true
);
if ($error !== null) api_error($error, 422);
if (!login_user($profile['document_number'], $password)) api_error('La cuenta se creó, pero no se pudo iniciar sesión. Ingresa con tus credenciales.', 201);
$account = user();
if (!$account) api_error('La cuenta se creó, pero no se pudo cargar el perfil.', 500);
api_ok(['token' => api_issue_token((int)$account['id']), 'user' => api_public_user($account)], 201);
