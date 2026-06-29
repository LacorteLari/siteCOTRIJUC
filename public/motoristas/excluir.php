<?php
require_once __DIR__ . '/../../src/includes/helpers.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/cotrijuc-php/public/motoristas/');
$db = getDB();
$id = (int)($_POST['id'] ?? 0);
$db->prepare("DELETE FROM motoristas WHERE id=?")->execute([$id]);
flash('success', 'Motorista removido.');
redirect('/cotrijuc-php/public/motoristas/');