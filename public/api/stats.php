<?php
require_once __DIR__ . '/../../src/includes/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$db = getDB();

$stats = [
    'caminhoes' => [
        'total'      => (int)$db->query("SELECT COUNT(*) FROM caminhoes")->fetchColumn(),
        'disponiveis'=> (int)$db->query("SELECT COUNT(*) FROM caminhoes WHERE status='disponivel'")->fetchColumn(),
        'em_rota'    => (int)$db->query("SELECT COUNT(*) FROM caminhoes WHERE status='em_rota'")->fetchColumn(),
        'manutencao' => (int)$db->query("SELECT COUNT(*) FROM caminhoes WHERE status='manutencao'")->fetchColumn(),
    ],
    'motoristas' => [
        'total'  => (int)$db->query("SELECT COUNT(*) FROM motoristas")->fetchColumn(),
        'online' => (int)$db->query("SELECT COUNT(*) FROM motoristas WHERE status='online'")->fetchColumn(),
        'offline'=> (int)$db->query("SELECT COUNT(*) FROM motoristas WHERE status='offline'")->fetchColumn(),
    ],
    'cargas' => [
        'total'      => (int)$db->query("SELECT COUNT(*) FROM cargas")->fetchColumn(),
        'aguardando' => (int)$db->query("SELECT COUNT(*) FROM cargas WHERE status='aguardando'")->fetchColumn(),
        'em_rota'    => (int)$db->query("SELECT COUNT(*) FROM cargas WHERE status='em_rota'")->fetchColumn(),
        'entregues'  => (int)$db->query("SELECT COUNT(*) FROM cargas WHERE status='entregue'")->fetchColumn(),
        'canceladas' => (int)$db->query("SELECT COUNT(*) FROM cargas WHERE status='cancelada'")->fetchColumn(),
        'hoje'       => (int)$db->query("SELECT COUNT(*) FROM cargas WHERE DATE(criado_em)=CURDATE()")->fetchColumn(),
    ],
    'cargas_ativas' => $db->query("
        SELECT c.codigo, c.produto, c.status, c.local_coleta, c.local_entrega,
               m.nome AS motorista, cam.placa
        FROM cargas c
        LEFT JOIN motoristas m   ON c.motorista_id = m.id
        LEFT JOIN caminhoes  cam ON c.caminhao_id   = cam.id
        WHERE c.status IN ('em_rota','aguardando')
        ORDER BY c.criado_em DESC LIMIT 10
    ")->fetchAll(),
    'gerado_em' => date('c'),
];

echo json_encode($stats, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
