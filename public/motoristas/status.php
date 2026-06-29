<?php
require_once __DIR__ . '/../../src/includes/helpers.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/cotrijuc-php/public/motoristas/');
$db     = getDB();
$id     = (int)($_POST['id'] ?? 0);
$status = in_array($_POST['status'] ?? '', ['online','offline']) ? $_POST['status'] : 'offline';
$db->prepare("UPDATE motoristas SET status=? WHERE id=?")->execute([$status, $id]);
redirect('/cotrijuc-php/public/motoristas/');