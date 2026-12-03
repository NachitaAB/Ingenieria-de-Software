<?php
require_once dirname(__DIR__) . '/common.php';
api_method('GET');
$account = api_authenticated_user();
$query = db()->prepare('SELECT id FROM evaluations WHERE user_id = ? ORDER BY id DESC LIMIT 100');
$query->execute([$account['id']]);
$items = [];
foreach ($query->fetchAll(PDO::FETCH_COLUMN) as $id) $items[] = api_evaluation((int)$account['id'], (int)$id);
api_ok(['evaluations' => $items]);
