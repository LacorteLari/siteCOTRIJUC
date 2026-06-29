<?php
require_once __DIR__ . '/../../src/includes/helpers.php';

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

// ── Actions ───────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'notificar') {
        $stmt2 = $db->prepare("SELECT * FROM cargas WHERE id=?"); $stmt2->execute([$id]);
        $carga = $stmt2->fetch();

        $sql = "SELECT c.*, m.id AS mid, m.nome FROM caminhoes c
                JOIN motoristas m ON c.motorista_id = m.id
                WHERE c.status = 'disponivel' AND m.status = 'online'";
        if ($carga['tipo_veiculo']) $sql .= " AND c.tipo = " . $db->quote($carga['tipo_veiculo']);
        $caminhoes = $db->query($sql)->fetchAll();

        $ins = $db->prepare("INSERT IGNORE INTO notificacoes (carga_id, motorista_id, status) VALUES (?,?,'enviada')");
        foreach ($caminhoes as $c) {
            $ins->execute([$id, $c['mid']]);
        }
        $n = count($caminhoes);
        $db->prepare("INSERT INTO historico (tipo, descricao, referencia_id) VALUES ('notificacao',?,?)")
           ->execute(["$n motorista(s) notificado(s) para carga {$carga['codigo']}", $id]);
        flash('success', "$n motorista(s) notificado(s)!");

    } elseif ($action === 'aceitar') {
        $stmt = $db->prepare("SELECT * FROM cargas WHERE id=?"); $stmt->execute([$id]);
        $carga = $stmt->fetch();
        $mid   = (int)$_POST['motorista_id'];

        if (!$carga || $carga['status'] !== 'aguardando') {
            flash('error', 'Carga não disponível para aceite.');
        } else {
            $sc = $db->prepare("SELECT * FROM caminhoes WHERE motorista_id=? AND status='disponivel'");
            $sc->execute([$mid]); $cam = $sc->fetch();
            if (!$cam) {
                flash('error', 'Motorista sem caminhão disponível.');
            } else {
                $db->prepare("UPDATE cargas SET status='em_rota', motorista_id=?, caminhao_id=?, aceito_em=NOW() WHERE id=?")->execute([$mid, $cam['id'], $id]);
                $db->prepare("UPDATE caminhoes SET status='em_rota' WHERE id=?")->execute([$cam['id']]);
                $db->prepare("UPDATE notificacoes SET status='aceita', respondido_em=NOW() WHERE carga_id=? AND motorista_id=?")->execute([$id, $mid]);
                $db->prepare("UPDATE notificacoes SET status='expirada' WHERE carga_id=? AND motorista_id!=?")->execute([$id, $mid]);
                $sm = $db->prepare("SELECT nome FROM motoristas WHERE id=?"); $sm->execute([$mid]);
                $mot = $sm->fetch();
                $db->prepare("INSERT INTO historico (tipo, descricao, referencia_id) VALUES ('carga',?,?)")
                   ->execute(["Carga {$carga['codigo']} aceita por {$mot['nome']}", $id]);
                flash('success', "Carga aceita por {$mot['nome']}!");
            }
        }

    } elseif ($action === 'entregar') {
        $stmt = $db->prepare("SELECT * FROM cargas WHERE id=?"); $stmt->execute([$id]);
        $carga = $stmt->fetch();
        $db->prepare("UPDATE cargas SET status='entregue', entregue_em=NOW() WHERE id=?")->execute([$id]);
        if ($carga['caminhao_id']) $db->prepare("UPDATE caminhoes SET status='disponivel' WHERE id=?")->execute([$carga['caminhao_id']]);
        $db->prepare("INSERT INTO historico (tipo, descricao, referencia_id) VALUES ('carga',?,?)")
           ->execute(["Carga {$carga['codigo']} entregue com sucesso", $id]);
        flash('success', "Carga {$carga['codigo']} marcada como entregue!");

    } elseif ($action === 'cancelar') {
        $stmt = $db->prepare("SELECT * FROM cargas WHERE id=?"); $stmt->execute([$id]);
        $carga = $stmt->fetch();
        if ($carga && $carga['caminhao_id']) {
            $db->prepare("UPDATE caminhoes SET status='disponivel' WHERE id=?")->execute([$carga['caminhao_id']]);
        }
        $db->prepare("UPDATE cargas SET status='cancelada', motorista_id=NULL, caminhao_id=NULL WHERE id=?")->execute([$id]);
        flash('success', 'Carga cancelada.');
    }

    redirect("/cargas/detalhe.php?id=$id");
}

// ── Load ──────────────────────────────────────────────────────────
$stmt = $db->prepare("
    SELECT c.*, m.nome AS motorista_nome, m.telefone AS motorista_tel,
           cam.placa, cam.modelo, cam.tipo AS cam_tipo
    FROM cargas c
    LEFT JOIN motoristas m   ON c.motorista_id = m.id
    LEFT JOIN caminhoes  cam ON c.caminhao_id   = cam.id
    WHERE c.id = ?
");
$stmt->execute([$id]);
$carga = $stmt->fetch();
if (!$carga) { redirect('/cargas/'); }

$stmt2 = $db->prepare("
    SELECT n.*, m.nome, m.telefone FROM notificacoes n
    JOIN motoristas m ON n.motorista_id = m.id
    WHERE n.carga_id = ? ORDER BY n.enviado_em DESC
");
$stmt2->execute([$id]);
$notificacoes = $stmt2->fetchAll();

// Motoristas disponíveis (para aceite)
$disponiveis = $db->query("
    SELECT m.* FROM motoristas m
    JOIN caminhoes c ON c.motorista_id = m.id
    WHERE m.status='online' AND c.status='disponivel'
")->fetchAll();

$title = "Carga {$carga['codigo']}";
ob_start();
?>
<div class="grid2">
  <!-- Detalhes -->
  <div class="card">
    <div class="card-title">Informações da carga</div>
    <div class="detail-list">
      <div class="detail-row"><span>Código</span><strong><?= h($carga['codigo']) ?></strong></div>
      <div class="detail-row"><span>Status</span><?= statusBadge($carga['status']) ?></div>
      <div class="detail-row"><span>Produto</span><?= h($carga['produto']) ?></div>
      <div class="detail-row"><span>Peso</span><?= h($carga['peso']) ?> t</div>
      <div class="detail-row"><span>Quantidade</span><?= $carga['quantidade'] ? h($carga['quantidade']).' sacas' : '—' ?></div>
      <div class="detail-row"><span>Coleta</span><?= h($carga['local_coleta']) ?></div>
      <div class="detail-row"><span>Entrega</span><?= h($carga['local_entrega']) ?></div>
      <div class="detail-row"><span>Distância</span><?= $carga['distancia_km'] ? h($carga['distancia_km']).' km' : '—' ?></div>
      <div class="detail-row"><span>Prazo</span><?= fmtDate($carga['prazo']) ?></div>
      <div class="detail-row"><span>Prioridade</span><?= $carga['prioridade']==='Urgente'?'<span class="badge badge-red">Urgente</span>':'Normal' ?></div>
      <div class="detail-row"><span>Tipo de veículo</span><?= h($carga['tipo_veiculo'] ?? '—') ?></div>
      <div class="detail-row"><span>Motorista</span><?= h($carga['motorista_nome'] ?? '—') ?></div>
      <div class="detail-row"><span>Caminhão</span><?= h($carga['placa'] ?? '—') ?> <?= h($carga['modelo'] ?? '') ?></div>
      <div class="detail-row"><span>Cadastrado em</span><?= fmtDateTime($carga['criado_em']) ?></div>
      <?php if ($carga['aceito_em']): ?>
      <div class="detail-row"><span>Aceito em</span><?= fmtDateTime($carga['aceito_em']) ?></div>
      <?php endif; ?>
      <?php if ($carga['entregue_em']): ?>
      <div class="detail-row"><span>Entregue em</span><?= fmtDateTime($carga['entregue_em']) ?></div>
      <?php endif; ?>
    </div>

    <!-- Ações -->
    <div class="form-actions mt-4" style="flex-wrap:wrap;gap:8px;">
      <a href="/cargas/" class="btn"><i class="ti ti-arrow-left"></i> Voltar</a>

      <?php if ($carga['status'] === 'aguardando'): ?>
        <form method="post" style="display:inline">
          <input type="hidden" name="action" value="notificar">
          <button class="btn btn-amber"><i class="ti ti-bell"></i> Notificar motoristas</button>
        </form>

        <?php if (!empty($disponiveis)): ?>
        <form method="post" style="display:inline;display:flex;gap:6px;align-items:center">
          <input type="hidden" name="action" value="aceitar">
          <select name="motorista_id" class="select-inline" required>
            <option value="">Selecionar motorista…</option>
            <?php foreach ($disponiveis as $m): ?>
              <option value="<?= $m['id'] ?>"><?= h($m['nome']) ?></option>
            <?php endforeach; ?>
          </select>
          <button class="btn btn-green"><i class="ti ti-check"></i> Aceitar carga</button>
        </form>
        <?php endif; ?>

        <form method="post" style="display:inline" onsubmit="return confirm('Cancelar esta carga?')">
          <input type="hidden" name="action" value="cancelar">
          <button class="btn btn-danger"><i class="ti ti-x"></i> Cancelar</button>
        </form>
      <?php endif; ?>

      <?php if ($carga['status'] === 'em_rota'): ?>
        <form method="post" style="display:inline" onsubmit="return confirm('Marcar como entregue?')">
          <input type="hidden" name="action" value="entregar">
          <button class="btn btn-primary"><i class="ti ti-truck"></i> Marcar entregue</button>
        </form>
        <form method="post" style="display:inline" onsubmit="return confirm('Cancelar esta carga?')">
          <input type="hidden" name="action" value="cancelar">
          <button class="btn btn-danger"><i class="ti ti-x"></i> Cancelar</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <!-- Notificações -->
  <div class="card">
    <div class="card-title">Notificações enviadas</div>
    <?php if (empty($notificacoes)): ?>
      <p class="empty">Nenhuma notificação enviada</p>
    <?php else: ?>
    <table class="table">
      <thead><tr><th>Motorista</th><th>Telefone</th><th>Status</th><th>Enviado</th></tr></thead>
      <tbody>
        <?php foreach ($notificacoes as $n): ?>
        <tr>
          <td><?= h($n['nome']) ?></td>
          <td><?= h($n['telefone']) ?></td>
          <td><?= statusBadge($n['status']) ?></td>
          <td><?= fmtDateTime($n['enviado_em']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<?php
$body = ob_get_clean();
require __DIR__ . '/../../src/includes/layout.php';
