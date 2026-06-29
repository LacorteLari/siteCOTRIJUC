<?php
require_once __DIR__ . '/../../src/includes/helpers.php';

$db    = getDB();
$raio  = (int)($_GET['raio'] ?? 150);
$filtro = $_GET['status'] ?? 'todos';

$sql    = "SELECT c.*, m.nome AS motorista_nome, m.telefone AS motorista_tel, m.status AS motorista_status
           FROM caminhoes c
           LEFT JOIN motoristas m ON c.motorista_id = m.id
           WHERE c.distancia_km <= ?";
$params = [$raio];

if ($filtro !== 'todos') {
    $sql .= ' AND c.status = ?';
    $params[] = $filtro;
}
$sql .= ' ORDER BY c.distancia_km ASC, c.status ASC';

$stmt = $db->prepare($sql);
$stmt->execute($params);
$caminhoes = $stmt->fetchAll();

$motoristas = $db->query("SELECT * FROM motoristas ORDER BY nome")->fetchAll();

$title = 'Caminhões';
$topbarActions = '<a href="/cotrijuc-php/public/caminhoes/novo.php" class="btn btn-sm"><i class="ti ti-plus"></i> Novo caminhão</a>';
ob_start();
?>
<div class="filter-bar mb-4">
  <div class="filter-tabs">
    <?php foreach (['todos'=>'Todos','disponivel'=>'Disponível','em_rota'=>'Em rota','manutencao'=>'Manutenção'] as $k=>$v): ?>
      <a href="/cotrijuc-php/public/caminhoes/?raio=<?= $raio ?>&status=<?= $k ?>" class="filter-tab <?= $filtro===$k?'active':'' ?>"><?= h($v) ?></a>
    <?php endforeach; ?>
  </div>
  <form method="get" style="display:flex;align-items:center;gap:8px;">
    <input type="hidden" name="status" value="<?= h($filtro) ?>">
    <label style="font-size:13px;color:var(--gray-500)">Raio:</label>
    <select name="raio" onchange="this.form.submit()" class="select-inline">
      <?php foreach ([50,100,150,200,300,500] as $r): ?>
        <option value="<?= $r ?>" <?= $raio===$r?'selected':'' ?>><?= $r ?> km</option>
      <?php endforeach; ?>
    </select>
  </form>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr><th>Placa</th><th>Modelo</th><th>Tipo</th><th>Cap.(t)</th><th>Empresa</th><th>Cidade</th><th>Dist. km</th><th>Motorista</th><th>Status</th><th></th></tr>
      </thead>
      <tbody>
      <?php if (empty($caminhoes)): ?>
        <tr><td colspan="10" class="empty">Nenhum caminhão encontrado</td></tr>
      <?php else: ?>
        <?php foreach ($caminhoes as $c): ?>
        <tr>
          <td><strong><?= h($c['placa']) ?></strong></td>
          <td><?= h($c['modelo']) ?></td>
          <td><?= h($c['tipo']) ?></td>
          <td><?= h($c['capacidade']) ?></td>
          <td><?= h($c['empresa']) ?></td>
          <td><?= h($c['cidade']) ?></td>
          <td><?= h($c['distancia_km']) ?></td>
          <td>
            <?php if ($c['motorista_nome']): ?>
              <?= h($c['motorista_nome']) ?>
              <div style="font-size:11px;color:var(--gray-500)"><?= h($c['motorista_tel']) ?></div>
            <?php else: ?>
              <span class="muted">—</span>
            <?php endif; ?>
          </td>
          <td><?= statusBadge($c['status']) ?></td>
          <td class="actions-cell">
            <a href="/cotrijuc-php/public/caminhoes/editar.php?id=<?= $c['id'] ?>" class="btn btn-xs">Editar</a>
            <form method="post" action="/cotrijuc-php/public/caminhoes/excluir.php" style="display:inline" onsubmit="return confirm('Excluir caminhão?')">
              <input type="hidden" name="id" value="<?= $c['id'] ?>">
              <button class="btn btn-xs btn-danger">Excluir</button>
            </form>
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