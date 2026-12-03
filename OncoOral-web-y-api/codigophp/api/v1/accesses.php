<?php
require_once __DIR__ . '/common.php';
api_method('GET');
$account = api_authenticated_user();
$query = db()->prepare("SELECT created_at FROM audit_log WHERE user_id = ? AND action = 'inicio_sesion' ORDER BY id DESC LIMIT 10");
$query->execute([$account['id']]);
api_ok(['accesses' => array_column($query->fetchAll(), 'created_at')]);
