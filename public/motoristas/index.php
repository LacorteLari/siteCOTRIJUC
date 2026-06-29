<?php
require_once __DIR__ . '/../../src/includes/helpers.php';

$db = getDB();
$motoristas = $db->query("
    SELECT m.*, c.placa, c.tipo AS cam_tipo, c.capacidade, c.status AS cam_status
    FROM motoristas m
    LEFT JOIN caminhoes c ON c.motorista_id = m.id
    ORDER BY m.status DESC, m.nome ASC
")->fetchAll();

$title = 'Motoristas';
$topbarActions = '<a href="/cotrijuc-php/public/motoristas/cadastro.php" class="btn btn-sm"><i class="ti ti-user-plus"></i> Cadastrar motorista</a>';
ob_start();
?>
<div class="card">
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr><th>Nome</th><th>Telefone</th><th>CPF</th><th>Cidade</th><th>Caminhão</th><th>Status</th><th></th></tr>
      </thead>
      <tbody>
      <?php if (empty($motoristas)): ?>
        <tr><td colspan="7" class="empty">Nenhum motorista cadastrado</td></tr>
      <?php else: ?>
        <?php foreach ($motoristas as $m): ?>
        <tr>
          <td><strong><?= h($m['nome']) ?></strong></td>
          <td><?= h($m['telefone']) ?></td>
          <td><?= h($m['cpf'] ?? '—') ?></td>
          <td><?= h($m['cidade']) ?></td>
          <td>
            <?php if ($m['placa']): ?>
              <strong><?= h($m['placa']) ?></strong>
              <div style="font-size:11px;color:var(--gray-500)"><?= h($m['cam_tipo']) ?> · <?= h($m['capacidade']) ?>t</div>
            <?php else: ?>
              <span class="muted">—</span>
            <?php endif; ?>
          </td>
          <td><?= statusBadge($m['status']) ?></td>
          <td class="actions-cell">
            <form method="post" action="/cotrijuc-php/public/motoristas/status.php" style="display:inline">
              <input type="hidden" name="id" value="<?= $m['id'] ?>">
              <input type="hidden" name="status" value="<?= $m['status']==='online'?'offline':'online' ?>">
              <button class="btn btn-xs <?= $m['status']==='online'?'btn-amber':'btn-green' ?>">
                <?= $m['status']==='online'?'Desconectar':'Conectar' ?>
              </button>
            </form>
            <form method="post" action="/cotrijuc-php/public/motoristas/excluir.php" style="display:inline" onsubmit="return confirm('Excluir motorista?')">
              <input type="hidden" name="id" value="<?= $m['id'] ?>">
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