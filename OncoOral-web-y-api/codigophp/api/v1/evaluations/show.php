<?php
require_once dirname(__DIR__) . '/common.php';
api_method('GET');
$account = api_authenticated_user();
$idInput = $_GET['id'] ?? '';
$id = is_string($idInput) && ctype_digit($idInput) ? (int)$idInput : 0;
api_ok(['evaluation' => api_evaluation((int)$account['id'], $id)]);
