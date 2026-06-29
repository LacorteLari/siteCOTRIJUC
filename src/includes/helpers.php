<?php
// src/includes/helpers.php

require_once __DIR__ . '/db.php';

session_start();

// ── Flash messages ────────────────────────────────────────────────
function flash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash(): ?array {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// ── Redirect ──────────────────────────────────────────────────────
function redirect(string $path): void {
    header('Location: ' . $path);
    exit;
}

// ── h() — HTML escape ─────────────────────────────────────────────
function h(mixed $v): string {
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ── Badge helper ─────────────────────────────────────────────────
function statusBadge(string $status): string {
    $map = [
        'aguardando' => ['amber',  'Aguardando'],
        'em_rota'    => ['blue',   'Em rota'],
        'entregue'   => ['green',  'Entregue'],
        'cancelada'  => ['red',    'Cancelada'],
        'disponivel' => ['green',  'Disponível'],
        'manutencao' => ['amber',  'Manutenção'],
        'online'     => ['green',  'Online'],
        'offline'    => ['gray',   'Offline'],
        'enviada'    => ['blue',   'Enviada'],
        'aceita'     => ['green',  'Aceita'],
        'expirada'   => ['gray',   'Expirada'],
    ];
    [$color, $label] = $map[$status] ?? ['gray', $status];
    return '<span class="badge badge-' . $color . '">' . h($label) . '</span>';
}

// ── Gerar próximo código de carga ─────────────────────────────────
function nextCargaCodigo(): string {
    $db   = getDB();
    $last = $db->query("SELECT codigo FROM cargas ORDER BY id DESC LIMIT 1")->fetch();
    $n    = $last ? (int)substr($last['codigo'], 4) + 1 : 44;
    return 'CRG-' . str_pad($n, 4, '0', STR_PAD_LEFT);
}

// ── Date helpers ──────────────────────────────────────────────────
function fmtDate(?string $d): string {
    if (!$d) return '—';
    return date('d/m/Y', strtotime($d));
}

function fmtDateTime(?string $d): string {
    if (!$d) return '—';
    return date('d/m/Y H:i', strtotime($d));
}
