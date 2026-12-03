<?php
require_once dirname(__DIR__) . '/common.php';
api_method('POST');
$user = api_authenticated_user();
$hash = hash('sha256', api_bearer());
db()->prepare('UPDATE api_tokens SET revoked_at = UTC_TIMESTAMP() WHERE token_hash = ? AND user_id = ? AND revoked_at IS NULL')->execute([$hash, $user['id']]);
api_ok(['message' => 'Sesión cerrada.']);
