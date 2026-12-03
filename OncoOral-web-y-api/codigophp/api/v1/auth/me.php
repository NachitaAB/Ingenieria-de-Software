<?php
require_once dirname(__DIR__) . '/common.php';
api_method('GET');
$user = api_authenticated_user();
api_ok(['user' => api_public_user($user)]);
