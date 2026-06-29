<?php
require_once __DIR__ . '/../../src/includes/helpers.php';

$mobile = ($_GET['mobile'] ?? '0') === '1';
$erros  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d      = $_POST;
    $mobile = ($_POST['mobile'] ?? '0') === '1';

    if (empty(trim($d['nome'] ?? '')))     $erros[] = 'Nome é obrigatório';
    if (empty(trim($d['telefone'] ?? ''))) $erros[] = 'Telefone é obrigatório';
    if (empty(trim($d['cidade'] ?? '')))   $erros[] = 'Cidade é obrigatória';

    if (empty($erros)) {
        $db = getDB();
        try {
            $stmt = $db->prepare("
                INSERT INTO motoristas (nome, telefone, cpf, cidade, status)
                VALUES (?,?,?,?,'online')
            ");
            $stmt->execute([
                trim($d['nome']),
                trim($d['telefone']),
                trim($d['cpf'] ?? '') ?: null,
                trim($d['cidade']),
            ]);
            $newId = (int)$db->lastInsertId();

            if (!empty($d['placa']) && !empty($d['tipo_caminhao']) && !empty($d['capacidade'])) {
                $db->prepare("
                    INSERT INTO caminhoes (placa, tipo, capacidade, motorista_id, empresa, cidade, distancia_km, status)
                    VALUES (?,?,?,?,?,?,0,'disponivel')
                ")->execute([
                    strtoupper(trim($d['placa'])),
                    $d['tipo_caminhao'],
                    $d['capacidade'],
                    $newId,
                    trim($d['empresa'] ?? 'Terceirizado') ?: 'Terceirizado',
                    trim($d['cidade']),
                ]);
            }

            $db->prepare("INSERT INTO historico (tipo, descricao, referencia_id) VALUES ('motorista',?,?)")
               ->execute([trim($d['nome']) . ' cadastrado via ' . ($mobile ? 'celular' : 'web'), $newId]);

            if ($mobile) {
                $nome = htmlspecialchars(trim($d['nome']), ENT_QUOTES, 'UTF-8');
                ?><!DOCTYPE html>
<html lang="pt-BR">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Cadastro realizado!</title>
<link rel="stylesheet" href="/cotrijuc-php/public/css/style.css">
</head><body style="display:flex;align-items:center;justify-content:center;min-height:100vh;background:var(--green-light)">
<div style="background:#fff;border-radius:16px;padding:32px;max-width:380px;text-align:center;border:1px solid var(--gray-200)">
  <div style="font-size:48px;margin-bottom:12px">✅</div>
  <h2 style="color:var(--green-dark);margin-bottom:8px">Cadastro realizado!</h2>
  <p style="color:var(--gray-500)">Olá, <strong><?= $nome ?></strong>!<br>Seu cadastro foi registrado com sucesso.<br>Em breve você receberá cargas disponíveis.</p>
</div>
</body></html>
                <?php exit;
            }

            flash('success', "Motorista {$d['nome']} cadastrado com sucesso!");
            redirect('/cotrijuc-php/public/motoristas/');

        } catch (\PDOException $e) {
            $erros[] = 'Telefone já cadastrado ou erro ao salvar.';
        }
    }
}

$title = 'Cadastro de Motorista';
ob_start();

if ($mobile): ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cadastro de Motorista — Cotrijuc</title>
  <link rel="stylesheet" href="/cotrijuc-php/public/css/style.css">
</head>
<body style="background:var(--gray-100);min-height:100vh;padding:20px">
<div style="max-width:420px;margin:0 auto">
  <div style="text-align:center;margin-bottom:24px">
    <div style="font-size:36px">🌾</div>
    <h2 style="font-size:18px;font-weight:700;color:var(--gray-900)">Cotrijuc Logística</h2>
    <p style="color:var(--gray-500);font-size:13px">Cadastro de Motorista</p>
  </div>
  <?php if (!empty($erros)): ?>
  <div class="alert alert-danger" style="margin-bottom:16px">
    <?php foreach ($erros as $e): ?><div>• <?= h($e) ?></div><?php endforeach; ?>
  </div>
  <?php endif; ?>
  <div class="card">
    <form method="post" class="form-grid">
      <input type="hidden" name="mobile" value="1">
      <div class="form-group"><label>Nome completo *</label><input type="text" name="nome" required autocomplete="name" value="<?= h($_POST['nome'] ?? '') ?>"></div>
      <div class="form-group"><label>Telefone / WhatsApp *</label><input type="tel" name="telefone" required placeholder="(55) 99999-9999" value="<?= h($_POST['telefone'] ?? '') ?>"></div>
      <div class="form-group"><label>CPF</label><input type="text" name="cpf" placeholder="000.000.000-00" value="<?= h($_POST['cpf'] ?? '') ?>"></div>
      <div class="form-group"><label>Cidade *</label><input type="text" name="cidade" required value="<?= h($_POST['cidade'] ?? '') ?>"></div>
      <div style="border-top:1px solid var(--gray-200);padding-top:16px;margin-top:4px">
        <div style="font-size:13px;font-weight:600;margin-bottom:12px;color:var(--gray-700)">Dados do caminhão (opcional)</div>
        <div class="form-group"><label>Placa</label><input type="text" name="placa" placeholder="ABC-1234" value="<?= h($_POST['placa'] ?? '') ?>"></div>
        <div class="form-group"><label>Tipo</label>
          <select name="tipo_caminhao">
            <option value="">—</option>
            <?php foreach (['Graneleiro','Carreta','Truck','Bitrem','Refrigerado','Baú'] as $t): ?>
              <option value="<?= $t ?>" <?= ($_POST['tipo_caminhao']??'')===$t?'selected':'' ?>><?= $t ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>Capacidade (toneladas)</label><input type="number" name="capacidade" step="0.1" min="1" value="<?= h($_POST['capacidade'] ?? '') ?>"></div>
        <div class="form-group"><label>Empresa / Proprietário</label><input type="text" name="empresa" placeholder="Terceirizado" value="<?= h($_POST['empresa'] ?? '') ?>"></div>
      </div>
      <button type="submit" class="btn btn-primary w-full" style="margin-top:8px">Cadastrar</button>
    </form>
  </div>
</div>
</body></html>
<?php
$body = ob_get_clean();
echo $body;
exit;
endif;
?>
<div class="card" style="max-width:680px">
  <div class="card-title">Dados do motorista</div>
  <?php if (!empty($erros)): ?>
    <div class="alert alert-danger mb-4">
      <?php foreach ($erros as $e): ?><div>• <?= h($e) ?></div><?php endforeach; ?>
    </div>
  <?php endif; ?>
  <form method="post" class="form-grid">
    <input type="hidden" name="mobile" value="0">
    <div class="form-row">
      <div class="form-group"><label>Nome completo *</label><input type="text" name="nome" required value="<?= h($_POST['nome'] ?? '') ?>"></div>
      <div class="form-group"><label>Telefone *</label><input type="tel" name="telefone" required placeholder="(55) 99999-9999" value="<?= h($_POST['telefone'] ?? '') ?>"></div>
    </div>
    <div class="form-row">
      <div class="form-group"><label>CPF</label><input type="text" name="cpf" placeholder="000.000.000-00" value="<?= h($_POST['cpf'] ?? '') ?>"></div>
      <div class="form-group"><label>Cidade *</label><input type="text" name="cidade" required value="<?= h($_POST['cidade'] ?? '') ?>"></div>
    </div>
    <div style="border-top:1px solid var(--gray-200);padding-top:16px;margin-bottom:4px">
      <div style="font-size:13px;font-weight:600;margin-bottom:12px;color:var(--gray-700)">Caminhão (opcional)</div>
    </div>
    <div class="form-row">
      <div class="form-group"><label>Placa</label><input type="text" name="placa" placeholder="ABC-1234" value="<?= h($_POST['placa'] ?? '') ?>"></div>
      <div class="form-group"><label>Tipo</label>
        <select name="tipo_caminhao">
          <option value="">—</option>
          <?php foreach (['Graneleiro','Carreta','Truck','Bitrem','Refrigerado','Baú'] as $t): ?>
            <option value="<?= $t ?>" <?= ($_POST['tipo_caminhao']??'')===$t?'selected':'' ?>><?= $t ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group"><label>Capacidade (t)</label><input type="number" name="capacidade" step="0.1" min="1" value="<?= h($_POST['capacidade'] ?? '') ?>"></div>
      <div class="form-group"><label>Empresa</label><input type="text" name="empresa" placeholder="Terceirizado" value="<?= h($_POST['empresa'] ?? '') ?>"></div>
    </div>
    <div class="form-actions">
      <a href="/cotrijuc-php/public/motoristas/" class="btn">Cancelar</a>
      <button type="submit" class="btn btn-primary"><i class="ti ti-check"></i> Cadastrar motorista</button>
    </div>
  </form>
</div>

<?php
$body = ob_get_clean();
require __DIR__ . '/../../src/includes/layout.php';