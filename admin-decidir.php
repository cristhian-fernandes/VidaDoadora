<?php
include 'painel_base.php';

if (!$eh_admin) {
  header('Location: painel.php');
  exit;
}

$filtros = ['pendente', 'aprovado', 'rejeitado', 'suspenso', 'todos'];
$volta   = campo('status');
if (!in_array($volta, $filtros, true)) $volta = 'pendente';
$destino = 'admin-requisicoes.php' . ($volta === 'pendente' ? '' : '?status=' . $volta);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  header('Location: ' . $destino);
  exit;
}

if (!csrf_ok()) {
  $_SESSION['erro_admin'] = 'Não foi possível confirmar a ação. Atualize a página e tente de novo.';
} else {
  [$ok, $msg] = decidir_hemocentro($con, (int) campo('id'), campo('acao'), campo('motivo'));
  $_SESSION[$ok ? 'aviso_admin' : 'erro_admin'] = $msg;
}

header('Location: ' . $destino);
exit;