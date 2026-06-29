<?php
require_once __DIR__ . '/../../src/includes/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    $d  = $_POST;

    $codigo = nextCargaCodigo();

    $db->prepare("
        INSERT INTO cargas
          (codigo, produto, peso, quantidade, local_coleta, local_entrega,
           distancia_km, prazo, prioridade, tipo_veiculo, status)
        VALUES (?,?,?,?,?,?,?,?,?,?,'aguardando')
    ")->execute([
        $codigo,
        trim($d['produto']),
        $d['peso'],
        $d['quantidade'] ?: null,
        trim($d['local_coleta']),
        trim($d['local_entrega']),
        $d['distancia_km'] ?: null,
        $d['prazo'] ?: null,
        $d['prioridade'] ?? 'Normal',
        $d['tipo_veiculo'] ?: null,
    ]);

    $db->prepare("INSERT INTO historico (tipo, descricao) VALUES ('carga', ?)")
       ->execute(["Carga $codigo cadastrada: {$d['local_coleta']} → {$d['local_entrega']}"]);

    flash('success', "Carga $codigo cadastrada com sucesso!");
    redirect('/cotrijuc-php/public/cargas/');
}

$title = 'Nova Carga';
ob_start();
?>
<div class="card" style="max-width:680px">
  <div class="card-title">Dados da carga</div>
  <form method="post" class="form-grid">
    <div class="form-row">
      <div class="form-group">
        <label>Produto *</label>
        <input type="text" name="produto" required placeholder="Ex: Soja, Milho, Trigo…">
      </div>
      <div class="form-group">
        <label>Peso (toneladas) *</label>
        <input type="number" name="peso" step="0.1" min="0.1" required placeholder="28">
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label>Quantidade (sacas)</label>
        <input type="number" name="quantidade" placeholder="1400">
      </div>
      <div class="form-group">
        <label>Distância (km)</label>
        <input type="number" name="distancia_km" placeholder="385">
      </div>
    </div>
    <div class="form-group">
      <label>Local de coleta *</label>
      <input type="text" name="local_coleta" required placeholder="Silo Central - Tupanciretã">
    </div>
    <div class="form-group">
      <label>Local de entrega *</label>
      <input type="text" name="local_entrega" required placeholder="Porto Alegre">
    </div>
    <div class="form-row">
      <div class="form-group">
        <label>Prazo</label>
        <input type="date" name="prazo">
      </div>
      <div class="form-group">
        <label>Prioridade</label>
        <select name="prioridade">
          <option value="Normal">Normal</option>
          <option value="Urgente">Urgente</option>
        </select>
      </div>
    </div>
    <div class="form-group">
      <label>Tipo de veículo</label>
      <select name="tipo_veiculo">
        <option value="">— qualquer —</option>
        <?php foreach (['Graneleiro','Carreta','Truck','Bitrem','Refrigerado','Baú'] as $t): ?>
          <option value="<?= $t ?>"><?= $t ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-actions">
      <a href="/cotrijuc-php/public/cargas/" class="btn">Cancelar</a>
      <button type="submit" class="btn btn-primary"><i class="ti ti-check"></i> Cadastrar carga</button>
    </div>
  </form>
</div>

<?php
$body = ob_get_clean();
require __DIR__ . '/../../src/includes/layout.php';