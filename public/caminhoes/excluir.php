<?php
require_once __DIR__ . '/../../src/includes/helpers.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/cotrijuc-php/public/caminhoes/');
$db = getDB();
$id = (int)($_POST['id'] ?? 0);
$db->prepare("DELETE FROM caminhoes WHERE id=?")->execute([$id]);
flash('success', 'Caminhão removido.');
redirect('/cotrijuc-php/public/caminhoes/');