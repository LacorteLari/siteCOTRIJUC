<?php
require_once __DIR__ . '/../src/includes/helpers.php';

$db = getDB();

$stats = [
    'totalCaminhoes'   => $db->query("SELECT COUNT(*) FROM caminhoes WHERE status != 'offline'")->fetchColumn(),
    'disponiveis'      => $db->query("SELECT COUNT(*) FROM caminhoes WHERE status = 'disponivel'")->fetchColumn(),
    'emRota'           => $db->query("SELECT COUNT(*) FROM caminhoes WHERE status = 'em_rota'")->fetchColumn(),
    'motoristasOnline' => $db->query("SELECT COUNT(*) FROM motoristas WHERE status = 'online'")->fetchColumn(),
    'cargasHoje'       => $db->query("SELECT COUNT(*) FROM cargas WHERE DATE(criado_em) = CURDATE()")->fetchColumn(),
    'cargasPendentes'  => $db->query("SELECT COUNT(*) FROM cargas WHERE status = 'aguardando'")->fetchColumn(),
    'entreguesHoje'    => $db->query("SELECT COUNT(*) FROM cargas WHERE status = 'entregue' AND DATE(entregue_em) = CURDATE()")->fetchColumn(),
];

$cargasAtivas = $db->query("
    SELECT c.*, m.nome AS motorista_nome, cam.placa
    FROM cargas c
    LEFT JOIN motoristas m   ON c.motorista_id = m.id
    LEFT JOIN caminhoes  cam ON c.caminhao_id   = cam.id
    WHERE c.status IN ('em_rota','aguardando')
    ORDER BY c.criado_em DESC LIMIT 5
")->fetchAll();

$historico = $db->query("
    SELECT * FROM historico ORDER BY criado_em DESC LIMIT 6
")->fetchAll();

$title = 'Dashboard';
ob_start();
?>
<!-- Métricas -->
<div class="grid4 mb-4">
  <div class="metric-card">
    <div class="metric-label">Caminhões ativos</div>
    <div class="metric-value green"><?= h($stats['totalCaminhoes']) ?></div>
    <div class="metric-sub"><?= h($stats['disponiveis']) ?> disponíveis · <?= h($stats['emRota']) ?> em rota</div>
  </div>
  <div class="metric-card">
    <div class="metric-label">Cargas hoje</div>
    <div class="metric-value"><?= h($stats['cargasHoje'] ?? 0) ?></div>
    <div class="metric-sub"><?= h($stats['cargasPendentes']) ?> pendentes de aceite</div>
  </div>
  <div class="metric-card">
    <div class="metric-label">Motoristas online</div>
    <div class="metric-value blue"><?= h($stats['motoristasOnline']) ?></div>
    <div class="metric-sub">prontos para receber cargas</div>
  </div>
  <div class="metric-card">
    <div class="metric-label">Entregas hoje</div>
    <div class="metric-value amber"><?= h($stats['entreguesHoje'] ?? 0) ?></div>
    <div class="metric-sub">concluídas</div>
  </div>
</div>

<div class="grid2">
  <!-- Cargas ativas -->
  <div class="card">
    <div class="card-title">Cargas em andamento</div>
    <table class="table">
      <thead><tr><th>Código</th><th>Rota</th><th>Motorista</th><th>Status</th></tr></thead>
      <tbody>
      <?php if (empty($cargasAtivas)): ?>
        <tr><td colspan="4" class="empty">Nenhuma carga ativa</td></tr>
      <?php else: ?>
        <?php foreach ($cargasAtivas as $c): ?>
        <tr>
          <td><a href="/cotrijuc-php/public/cargas/detalhe.php?id=<?= $c['id'] ?>" class="link"><?= h($c['codigo']) ?></a></td>
          <td class="rota-cell"><?= h(explode(' - ', $c['local_coleta'])[1] ?? $c['local_coleta']) ?> → <?= h($c['local_entrega']) ?></td>
          <td><?= h($c['motorista_nome'] ?? '—') ?></td>
          <td><?= statusBadge($c['status']) ?></td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
    <div style="margin-top:12px"><a href="/cotrijuc-php/public/cargas/" class="link-more">Ver todas as cargas →</a></div>
  </div>

  <!-- Histórico -->
  <div class="card">
    <div class="card-title">Histórico recente</div>
    <div class="timeline">
      <?php if (empty($historico)): ?>
        <p class="empty">Sem registros</p>
      <?php else: ?>
        <?php foreach ($historico as $h2): ?>
        <div class="timeline-item">
          <div class="timeline-icon <?= $h2['tipo']==='carga'?'green':($h2['tipo']==='motorista'?'blue':'amber') ?>">
            <i class="ti ti-<?= $h2['tipo']==='carga'?'package':($h2['tipo']==='motorista'?'user':'bell') ?>"></i>
          </div>
          <div>
            <div class="timeline-text"><?= h($h2['descricao']) ?></div>
            <div class="timeline-time"><?= fmtDateTime($h2['criado_em']) ?></div>
          </div>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Acesso rápido -->
<div class="card mt-4">
  <div class="card-title">Acesso rápido</div>
  <div class="quick-actions">
    <a href="/cotrijuc-php/public/cargas/nova.php" class="quick-btn"><i class="ti ti-package"></i><span>Nova carga</span></a>
    <a href="/cotrijuc-php/public/caminhoes/novo.php" class="quick-btn"><i class="ti ti-truck"></i><span>Cadastrar caminhão</span></a>
    <a href="/cotrijuc-php/public/motoristas/cadastro.php" class="quick-btn"><i class="ti ti-user-plus"></i><span>Cadastrar motorista</span></a>
    <a href="/cotrijuc-php/public/motoristas/cadastro.php?mobile=1" target="_blank" class="quick-btn highlight"><i class="ti ti-device-mobile"></i><span>Link celular motorista</span></a>
    <a href="/cotrijuc-php/public/caminhoes/?raio=150" class="quick-btn"><i class="ti ti-map-pin"></i><span>Caminhões 150km</span></a>
    <a href="/cotrijuc-php/public/api/stats.php" target="_blank" class="quick-btn"><i class="ti ti-code"></i><span>API JSON</span></a>
  </div>
</div>

<?php
$body = ob_get_clean();
require __DIR__ . '/../src/includes/layout.php';