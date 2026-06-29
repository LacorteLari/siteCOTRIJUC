<?php
require_once __DIR__ . '/../../src/includes/helpers.php';

$db  = getDB();
$id  = (int)($_GET['id'] ?? 0);
$editando = $id > 0;

$caminhao = null;
if ($editando) {
    $stmt = $db->prepare("SELECT * FROM caminhoes WHERE id=?");
    $stmt->execute([$id]);
    $caminhao = $stmt->fetch();
    if (!$caminhao) redirect('/cotrijuc-php/public/caminhoes/');
}

$motoristas = $db->query("SELECT * FROM motoristas ORDER BY nome")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d = $_POST;
    try {
        if ($editando) {
            $db->prepare("
                UPDATE caminhoes SET modelo=?, tipo=?, capacidade=?, volume=?,
                  motorista_id=?, empresa=?, cidade=?, distancia_km=?, status=?
                WHERE id=?
            ")->execute([
                $d['modelo'], $d['tipo'], $d['capacidade'],
                $d['volume'] ?: null,
                $d['motorista_id'] ?: null,
                $d['empresa'], $d['cidade'],
                $d['distancia_km'] ?: 0,
                $d['status'],
                $id,
            ]);
            flash('success', "Caminhão atualizado!");
        } else {
            $placa = strtoupper(trim($d['placa']));
            $db->prepare("
                INSERT INTO caminhoes
                  (placa, modelo, tipo, capacidade, volume, motorista_id, empresa, cidade, distancia_km, status)
                VALUES (?,?,?,?,?,?,?,?,?,'disponivel')
            ")->execute([
                $placa, $d['modelo'], $d['tipo'], $d['capacidade'],
                $d['volume'] ?: null,
                $d['motorista_id'] ?: null,
                $d['empresa'], $d['cidade'],
                $d['distancia_km'] ?: 0,
            ]);
            $db->prepare("INSERT INTO historico (tipo, descricao) VALUES ('caminhao', ?)")
               ->execute(["Caminhão $placa cadastrado"]);
            flash('success', "Caminhão $placa cadastrado!");
        }
    } catch (\PDOException $e) {
        flash('error', 'Placa já cadastrada ou erro ao salvar.');
    }
    redirect('/cotrijuc-php/public/caminhoes/');
}

$title = $editando ? 'Editar Caminhão' : 'Novo Caminhão';
ob_start();
?>
<div class="card" style="max-width:680px">
  <div class="card-title"><?= h($title) ?></div>
  <form method="post" class="form-grid">
    <?php if (!$editando): ?>
    <div class="form-group">
      <label>Placa *</label>
      <input type="text" name="placa" required placeholder="ABC-1234" maxlength="10"
             value="<?= h($caminhao['placa'] ?? '') ?>">
    </div>
    <?php endif; ?>

    <div class="form-row">
      <div class="form-group">
        <label>Modelo *</label>
        <input type="text" name="modelo" required placeholder="Volvo FH 500"
               value="<?= h($caminhao['modelo'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Tipo *</label>
        <select name="tipo" required>
          <?php foreach (['Graneleiro','Carreta','Truck','Bitrem','Refrigerado','Baú'] as $t): ?>
            <option value="<?= $t ?>" <?= ($caminhao['tipo'] ?? '')===$t?'selected':'' ?>><?= $t ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label>Capacidade (toneladas) *</label>
        <input type="number" name="capacidade" step="0.1" min="1" required
               value="<?= h($caminhao['capacidade'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Volume (m³)</label>
        <input type="number" name="volume" step="0.1" min="0"
               value="<?= h($caminhao['volume'] ?? '') ?>">
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label>Empresa</label>
        <input type="text" name="empresa" placeholder="Cotrijuc / Terceirizado"
               value="<?= h($caminhao['empresa'] ?? 'Terceirizado') ?>">
      </div>
      <div class="form-group">
        <label>Motorista</label>
        <select name="motorista_id">
          <option value="">— nenhum —</option>
          <?php foreach ($motoristas as $m): ?>
            <option value="<?= $m['id'] ?>" <?= ($caminhao['motorista_id'] ?? '')==$m['id']?'selected':'' ?>><?= h($m['nome']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label>Cidade atual</label>
        <input type="text" name="cidade" placeholder="Tupanciretã"
               value="<?= h($caminhao['cidade'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Distância da base (km)</label>
        <input type="number" name="distancia_km" min="0"
               value="<?= h($caminhao['distancia_km'] ?? 0) ?>">
      </div>
    </div>

    <?php if ($editando): ?>
    <div class="form-group">
      <label>Status</label>
      <select name="status">
        <?php foreach (['disponivel'=>'Disponível','em_rota'=>'Em rota','manutencao'=>'Manutenção'] as $k=>$v): ?>
          <option value="<?= $k ?>" <?= ($caminhao['status']??'')===$k?'selected':'' ?>><?= $v ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php endif; ?>

    <div class="form-actions">
      <a href="/cotrijuc-php/public/caminhoes/" class="btn">Cancelar</a>
      <button type="submit" class="btn btn-primary">
        <i class="ti ti-check"></i> <?= $editando ? 'Salvar alterações' : 'Cadastrar' ?>
      </button>
    </div>
  </form>
</div>

<?php
$body = ob_get_clean();
require __DIR__ . '/../../src/includes/layout.php';