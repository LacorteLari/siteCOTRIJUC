<?php
require_once __DIR__ . '/../../src/includes/helpers.php';

$db     = getDB();
$filtro = $_GET['status'] ?? 'todas';

if ($filtro !== 'todas') {
    $stmt = $db->prepare("
        SELECT c.*, m.nome AS motorista_nome, cam.placa
        FROM cargas c
        LEFT JOIN motoristas m   ON c.motorista_id = m.id
        LEFT JOIN caminhoes  cam ON c.caminhao_id   = cam.id
        WHERE c.status = ?
        ORDER BY c.criado_em DESC
    ");
    $stmt->execute([$filtro]);
} else {
    $stmt = $db->query("
        SELECT c.*, m.nome AS motorista_nome, cam.placa
        FROM cargas c
        LEFT JOIN motoristas m   ON c.motorista_id = m.id
        LEFT JOIN caminhoes  cam ON c.caminhao_id   = cam.id
        ORDER BY c.criado_em DESC
    ");
}
$cargas = $stmt->fetchAll();

$tabs = [
    'todas'      => 'Todas',
    'aguardando' => 'Aguardando',
    'em_rota'    => 'Em rota',
    'entregue'   => 'Entregues',
    'cancelada'  => 'Canceladas',
];

$title = 'Cargas';
ob_start();
?>
<div class="filter-bar mb-4">
  <div class="filter-tabs">
    <?php foreach ($tabs as $k => $v): ?>
      <a href="/cotrijuc-php/public/cargas/?status=<?= $k ?>" class="filter-tab <?= $filtro===$k?'active':'' ?>"><?= h($v) ?></a>
    <?php endforeach; ?>
  </div>
  <span class="result-info"><?= count($cargas) ?> registro(s)</span>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>Código</th><th>Produto</th><th>Rota</th>
          <th>Prazo</th><th>Prioridade</th><th>Motorista</th>
          <th>Caminhão</th><th>Status</th><th></th>
        </tr>
      </thead>
      <tbody>
      <?php if (empty($cargas)): ?>
        <tr><td colspan="9" class="empty">Nenhuma carga encontrada</td></tr>
      <?php else: ?>
        <?php foreach ($cargas as $c): ?>
        <tr>
          <td><a href="/cotrijuc-php/public/cargas/detalhe.php?id=<?= $c['id'] ?>" class="link"><?= h($c['codigo']) ?></a></td>
          <td><?= h($c['produto']) ?> <span class="muted"><?= h($c['peso']) ?>t</span></td>
          <td class="rota-cell"><?= h($c['local_coleta']) ?> → <?= h($c['local_entrega']) ?></td>
          <td><?= fmtDate($c['prazo']) ?></td>
          <td><?= $c['prioridade']==='Urgente'?'<span class="badge badge-red">Urgente</span>':'<span class="badge badge-gray">Normal</span>' ?></td>
          <td><?= h($c['motorista_nome'] ?? '—') ?></td>
          <td><?= h($c['placa'] ?? '—') ?></td>
          <td><?= statusBadge($c['status']) ?></td>
          <td>
            <a href="/cotrijuc-php/public/cargas/detalhe.php?id=<?= $c['id'] ?>" class="btn btn-sm">Ver</a>
          </td>
        </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php
$body = ob_get_clean();
require __DIR__ . '/../../src/includes/layout.php';