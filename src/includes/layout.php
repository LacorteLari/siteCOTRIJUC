<?php
// src/includes/layout.php
// Usage: require layout, define $title and $body
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($title ?? 'Cotrijuc') ?> — Cotrijuc Logística</title>
  <link rel="stylesheet" href="/cotrijuc-php/public/css/style.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@2.44.0/tabler-icons.min.css">
</head>
<body>
<div class="app-wrapper">

  <aside class="sidebar">
    <div class="logo">
      <span class="logo-icon">🌾</span>
      <div>
        <div class="logo-title">Cotrijuc</div>
        <div class="logo-sub">Plataforma Logística</div>
      </div>
    </div>
    <nav>
    <a href="/cotrijuc-php/public/" class="nav-item <?= ($title==='Dashboard')?'active':'' ?>">
        <i class="ti ti-layout-dashboard"></i> Dashboard
      </a>
      <a href="/cotrijuc-php/public/cargas/" class="nav-item <?= str_contains($title??'','Carga')?'active':'' ?>">
        <i class="ti ti-package"></i> Cargas
      </a>
      <a href="/cotrijuc-php/public/caminhoes/" class="nav-item <?= str_contains($title??'','Caminhão')||str_contains($title??'','Caminhões')?'active':'' ?>">
        <i class="ti ti-truck"></i> Caminhões
      </a>
      <a href="/cotrijuc-php/public/motoristas/" class="nav-item <?= str_contains($title??'','Motorista')?'active':'' ?>">
        <i class="ti ti-users"></i> Motoristas
      </a>
      <div class="nav-divider"></div>
      <a href="/cotrijuc-php/public/motoristas/cadastro.php?mobile=1" class="nav-item" target="_blank">
        <i class="ti ti-device-mobile"></i> App Motorista
      </a>
      <a href="/cotrijuc-php/public/api/stats.php" class="nav-item" target="_blank">
        <i class="ti ti-code"></i> API JSON
      </a>
    </nav>
  </aside>

  <div class="main-area">
    <header class="topbar">
      <h1 class="page-title"><?= h($title ?? '') ?></h1>
      <div class="topbar-actions">
        <?= $topbarActions ?? '' ?>
        <a href="/cargas/nova.php" class="btn btn-primary btn-sm">
          <i class="ti ti-plus"></i> Nova carga
        </a>
      </div>
    </header>

    <main class="content">
      <?php $flash = getFlash(); if ($flash): ?>
        <div class="alert alert-<?= $flash['type']==='success'?'success':'danger' ?>">
          <i class="ti ti-<?= $flash['type']==='success'?'circle-check':'alert-circle' ?>"></i>
          <?= h($flash['msg']) ?>
        </div>
      <?php endif; ?>

      <?= $body ?? '' ?>
    </main>
  </div>
</div>
<script src="/cotrijuc-php/public/js/main.js"></script>
</body>
</html>
