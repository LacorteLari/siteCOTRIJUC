<?php
// editar.php — redireciona para novo.php com ?id=
require_once __DIR__ . '/../../src/includes/helpers.php';
$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect('/cotrijuc-php/public/caminhoes/');
redirect("/cotrijuc-php/public/caminhoes/novo.php?id=$id");